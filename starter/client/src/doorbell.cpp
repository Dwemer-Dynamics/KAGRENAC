// Holds the WebSocket: connects, reads, answers and connects again after a failure.

#include "doorbell.h"

#include <algorithm>
#include <chrono>

#include "win_http.h"

namespace {

constexpr size_t kMaxTextBytes = 1'048'576;
constexpr std::chrono::seconds kLongestPause{15};
constexpr int kLongestConnect = 5;  // seconds for each phase; the game may have to wait for it when it closes

}  // namespace

Doorbell::Doorbell(Config config, TextHandler onText, std::function<void()> onConnected)
    : config_(std::move(config)), onText_(std::move(onText)), onConnected_(std::move(onConnected))
{
    if (config_.doorbellUrl.empty()) {
        config_.doorbellUrl = config_.serverUrl + "/api/v1/ws";
    }
}

Doorbell::~Doorbell()
{
    stop();
}

void Doorbell::start()
{
    thread_ = std::thread([this] { run(); });
}

void Doorbell::stop()
{
    sending_.stop();
    if (!thread_.joinable()) {
        return;
    }
    {
        std::unique_lock<std::mutex> lock(mutex_);
        stopping_ = true;
        changed_.notify_all();
        if (socket_) {
            // The server answers a goodbye by closing the connection, which ends the read.
            WinHttpWebSocketShutdown(socket_, WINHTTP_WEB_SOCKET_SUCCESS_CLOSE_STATUS, nullptr, 0);
            if (!changed_.wait_for(lock, std::chrono::seconds(2), [this] { return socket_ == nullptr; })) {
                // The server is gone without a word. Closing the handle ends the read.
                WinHttpCloseHandle(socket_);
                socket_ = nullptr;
            }
        }
    }
    thread_.join();
}

bool Doorbell::connected() const
{
    return connected_;
}

void Doorbell::send(std::string text)
{
    sending_.push([this, text = std::move(text)] {
        std::lock_guard<std::mutex> lock(mutex_);
        if (socket_) {
            WinHttpWebSocketSend(socket_, WINHTTP_WEB_SOCKET_UTF8_MESSAGE_BUFFER_TYPE, const_cast<char*>(text.data()),
                                 static_cast<DWORD>(text.size()));
        }
    });
}

// The thread: connects, reads until the connection ends, waits a little longer after each failure.
void Doorbell::run()
{
    HttpHandle session(openHttpSession());
    std::chrono::seconds pause{1};
    std::unique_lock<std::mutex> lock(mutex_);
    while (!stopping_) {
        lock.unlock();
        void* socket = open(session.get());
        lock.lock();
        if (socket && stopping_) {
            WinHttpCloseHandle(socket);
            return;
        }
        if (socket) {
            socket_ = socket;
            connected_ = true;
            lock.unlock();
            onConnected_();
            auto since = std::chrono::steady_clock::now();
            receive(socket);
            lock.lock();
            connected_ = false;
            if (socket_) {
                WinHttpCloseHandle(socket_);
                socket_ = nullptr;
            }
            changed_.notify_all();
            // A connection that held for a while was a good one, so the next failure starts small again.
            if (std::chrono::steady_clock::now() - since > kLongestPause) {
                pause = std::chrono::seconds(1);
            }
        }
        changed_.wait_for(lock, pause, [this] { return stopping_; });
        pause = std::min(pause * 2, kLongestPause);
    }
}

// Opens one connection. Returns its handle, or null when the server is not reachable or refuses.
void* Doorbell::open(void* session)
{
    HttpAddress address;
    if (!address.parse(config_.doorbellUrl)) {
        return nullptr;
    }
    HttpHandle connection(session ? WinHttpConnect(session, address.host.c_str(), address.port, 0) : nullptr);
    HttpHandle request(connection.get()
                           ? WinHttpOpenRequest(connection.get(), L"GET", address.path.c_str(), nullptr, WINHTTP_NO_REFERER,
                                                WINHTTP_DEFAULT_ACCEPT_TYPES, address.secure ? WINHTTP_FLAG_SECURE : 0)
                           : nullptr);
    std::wstring headers = L"Authorization: Bearer " + toWide(config_.token) + L"\r\n";
    DWORD status = 0;
    DWORD statusSize = sizeof(status);
    if (!limitRequest(request.get(), std::min(config_.timeoutSeconds, kLongestConnect) * 1000)
        || !WinHttpSetOption(request.get(), WINHTTP_OPTION_UPGRADE_TO_WEB_SOCKET, nullptr, 0)
        || !WinHttpSendRequest(request.get(), headers.c_str(), static_cast<DWORD>(-1), WINHTTP_NO_REQUEST_DATA, 0, 0, 0)
        || !WinHttpReceiveResponse(request.get(), nullptr)
        || !WinHttpQueryHeaders(request.get(), WINHTTP_QUERY_STATUS_CODE | WINHTTP_QUERY_FLAG_NUMBER,
                                WINHTTP_HEADER_NAME_BY_INDEX, &status, &statusSize, WINHTTP_NO_HEADER_INDEX)
        || status != 101) {
        return nullptr;
    }
    HINTERNET socket = WinHttpWebSocketCompleteUpgrade(request.get(), 0);
    if (socket) {
        // The bell may be silent for hours. The server's pings show that the connection still works.
        DWORD noLimit = 0;
        WinHttpSetOption(socket, WINHTTP_OPTION_RECEIVE_TIMEOUT, &noLimit, sizeof(noLimit));
    }
    return socket;
}

// Reads messages until the connection ends.
void Doorbell::receive(void* socket)
{
    std::string text;
    char buffer[8192];
    while (true) {
        DWORD read = 0;
        WINHTTP_WEB_SOCKET_BUFFER_TYPE type{};
        if (WinHttpWebSocketReceive(socket, buffer, sizeof(buffer), &read, &type) != NO_ERROR
            || type == WINHTTP_WEB_SOCKET_CLOSE_BUFFER_TYPE || text.size() + read > kMaxTextBytes) {
            return;
        }
        text.append(buffer, read);
        if (type == WINHTTP_WEB_SOCKET_UTF8_MESSAGE_BUFFER_TYPE) {
            onText_(text);
            text.clear();
        }
    }
}
