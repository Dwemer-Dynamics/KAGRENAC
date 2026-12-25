// Talks HTTP to the server and checks everything it answers.

#include "ai_client.h"

#include <algorithm>
#include <cstdio>
#include <fstream>
#include <iterator>
#include <random>

#include <nlohmann/json.hpp>

#include "win_http.h"

using nlohmann::json;

namespace {

constexpr int kProtocol = 2;
constexpr size_t kMaxReplyBytes = 20'000'000;      // enough for the voice of a long line
constexpr std::uintmax_t kMaxSpeechBytes = 10'485'760;  // the server's own limit

// Reads a text field, or "" when it is missing or something else.
std::string textField(const json& object, const char* key)
{
    auto field = object.find(key);
    return field != object.end() && field->is_string() ? field->get<std::string>() : std::string();
}

// Starts a message to the server with the fields every message has.
json message(const char* type, const std::string& requestId, const std::string& sessionId)
{
    return {{"protocol", kProtocol}, {"type", type}, {"request_id", requestId}, {"session_id", sessionId}};
}

// Adds the game's clock, if the game has one.
void addTimes(json& body, const DialogueRequest& request)
{
    if (request.gameTime) {
        body["game_time"] = *request.gameTime;
    }
    if (request.sessionTime) {
        body["session_time"] = *request.sessionTime;
    }
}

// Writes JSON. Bytes from the game that are not valid UTF-8 become a replacement character instead of an exception.
std::string toBody(const json& value)
{
    return value.dump(-1, ' ', false, json::error_handler_t::replace);
}

// Tells whether these bytes start like a WAV file: "RIFF", a size, "WAVE".
bool isWav(const std::string& bytes)
{
    return bytes.size() >= 12 && bytes.compare(0, 4, "RIFF") == 0 && bytes.compare(8, 4, "WAVE") == 0;
}

// Reads an answer. Returns why it is not a good one, or "".
std::string readAnswer(int status, const std::string& body, json& answer)
{
    answer = json::parse(body, nullptr, false);
    if (!answer.is_object()) {
        return "HTTP " + std::to_string(status) + " without an answer from the server. Is server_url right?";
    }
    if (status < 200 || status > 299 || answer.value("ok", json(false)) != true) {
        json error = answer.value("error", json::object());
        return "HTTP " + std::to_string(status) + " "
            + (error.is_object() ? textField(error, "code") + ": " + textField(error, "message") : std::string());
    }
    if (answer.value("protocol", json(0)) != kProtocol) {
        return "The server speaks another protocol version. Update the older side.";
    }
    return "";
}

}  // namespace

std::string newId(const std::string& prefix)
{
    std::random_device random;
    char digits[33];
    std::snprintf(digits, sizeof(digits), "%08x%08x%08x", random(), random(), random());
    return prefix + "-" + digits;
}

AiClient::AiClient(Config config) : config_(std::move(config)), session_(openHttpSession()) {}

AiClient::~AiClient()
{
    if (session_) {
        WinHttpCloseHandle(session_);
    }
}

void AiClient::finishWithin(std::chrono::seconds time)
{
    end_ = std::chrono::steady_clock::now() + time;
}

// Sends one request below api/ and reads the whole answer.
AiClient::Reply AiClient::send(const wchar_t* method, const std::string& path, const std::string& contentType,
                               const std::string& body) const
{
    Reply reply;
    // WinHTTP limits each phase of a call; the deadline is checked while the answer arrives.
    auto now = std::chrono::steady_clock::now();
    auto deadline = std::min(now + std::chrono::seconds(config_.timeoutSeconds), end_.load());
    int timeoutMs = static_cast<int>(std::chrono::duration_cast<std::chrono::milliseconds>(deadline - now).count());
    if (timeoutMs <= 0) {
        reply.error = "The game is closing.";
        return reply;
    }
    HttpAddress address;
    if (!address.parse(config_.serverUrl + "/api/" + path)) {
        reply.error = "server_url is not an http address.";
        return reply;
    }
    HttpHandle connection(session_ ? WinHttpConnect(session_, address.host.c_str(), address.port, 0) : nullptr);
    HttpHandle request(connection.get()
                           ? WinHttpOpenRequest(connection.get(), method, address.path.c_str(), nullptr, WINHTTP_NO_REFERER,
                                                WINHTTP_DEFAULT_ACCEPT_TYPES, address.secure ? WINHTTP_FLAG_SECURE : 0)
                           : nullptr);
    if (!limitRequest(request.get(), timeoutMs)) {
        reply.error = "The request could not be prepared (WinHTTP error " + std::to_string(GetLastError()) + ").";
        return reply;
    }

    std::wstring headers = L"Authorization: Bearer " + toWide(config_.token) + L"\r\n";
    if (!contentType.empty()) {
        headers += L"Content-Type: " + toWide(contentType) + L"\r\n";
    }
    DWORD size = static_cast<DWORD>(body.size());
    void* data = body.empty() ? WINHTTP_NO_REQUEST_DATA : const_cast<char*>(body.data());
    if (!WinHttpSendRequest(request.get(), headers.c_str(), static_cast<DWORD>(-1), data, size, size, 0)
        || !WinHttpReceiveResponse(request.get(), nullptr)) {
        DWORD code = GetLastError();
        reply.error = code == ERROR_WINHTTP_TIMEOUT ? "The server did not answer in time."
                                                    : "The server can not be reached (WinHTTP error " + std::to_string(code) + ").";
        return reply;
    }

    DWORD status = 0;
    DWORD statusSize = sizeof(status);
    WinHttpQueryHeaders(request.get(), WINHTTP_QUERY_STATUS_CODE | WINHTTP_QUERY_FLAG_NUMBER, WINHTTP_HEADER_NAME_BY_INDEX,
                        &status, &statusSize, WINHTTP_NO_HEADER_INDEX);
    reply.status = static_cast<int>(status);
    char buffer[16384];
    DWORD read = 0;
    do {
        if (!WinHttpReadData(request.get(), buffer, sizeof(buffer), &read)) {
            reply.error = "The answer broke off (WinHTTP error " + std::to_string(GetLastError()) + ").";
        } else if (reply.body.size() + read > kMaxReplyBytes) {
            reply.error = "The answer is too large.";
        } else if (std::chrono::steady_clock::now() > deadline) {
            reply.error = "The server did not answer in time.";
        } else {
            reply.body.append(buffer, read);
        }
    } while (read > 0 && reply.error.empty());
    return reply;
}

std::string AiClient::health(std::string& version) const
{
    Reply reply = send(L"GET", "health.php", "", "");
    json answer;
    std::string error = reply.error.empty() ? readAnswer(reply.status, reply.body, answer) : reply.error;
    json protocols = answer.is_object() ? answer.value("protocols", json::array()) : json::array();
    if (error.empty() && std::find(protocols.begin(), protocols.end(), json(kProtocol)) == protocols.end()) {
        error = "The server speaks another protocol version. Update the older side.";
    }
    version = error.empty() ? textField(answer, "server_version") : "";
    return error;
}

std::string AiClient::requestDialogue(const DialogueRequest& request) const
{
    json body = message("dialogue.request", request.requestId, request.sessionId);
    body["npc"] = {{"id", request.context.npcId}, {"name", request.context.npcName}};
    body["player"] = {{"name", request.context.playerName}};
    body["input_mode"] = request.inputMode;
    body["text"] = request.text;
    body["context"] = request.context.facts;
    body["capabilities"] = {{"offered_actions", request.context.offeredActions}, {"rpc_methods", request.rpcMethods}};
    addTimes(body, request);
    Reply reply = send(L"POST", "v1/dialogue/request", "application/json", toBody(body));
    json answer;
    return reply.error.empty() ? readAnswer(reply.status, reply.body, answer) : reply.error;
}

std::string AiClient::waiting(const std::string& sessionId, std::vector<WaitingLine>& lines) const
{
    Reply reply = send(L"GET", "v1/messages?session_id=" + sessionId, "", "");
    json answer;
    std::string error = reply.error.empty() ? readAnswer(reply.status, reply.body, answer) : reply.error;
    if (!error.empty()) {
        return error;
    }
    for (const json& item : answer.value("messages", json::array())) {
        if (item.is_object() && item.value("message_id", json()).is_number_integer()) {
            lines.push_back({item["message_id"].get<long long>(), textField(item, "request_id")});
        }
    }
    return "";
}

std::string AiClient::fetchLine(const std::string& sessionId, long long messageId, DialogueLine& line) const
{
    Reply reply = send(L"GET", "v1/messages/" + std::to_string(messageId) + "?session_id=" + sessionId, "", "");
    json answer;
    std::string error = reply.error.empty() ? readAnswer(reply.status, reply.body, answer) : reply.error;
    if (!error.empty()) {
        return error;
    }
    line.messageId = messageId;
    line.requestId = textField(answer, "request_id");
    line.sessionId = textField(answer, "session_id");
    line.text = textField(answer, "text");
    line.audio = textField(answer, "audio");
    if (json failed = answer.value("error", json()); failed.is_object()) {
        line.error = textField(failed, "code") + ": " + textField(failed, "message");
    }
    if (json segment = answer.value("segment", json()); segment.is_object()) {
        json index = segment.value("index", json());
        line.index = index.is_number_integer() ? index.get<int>() : 0;
        // Only the last line knows how many there are.
        line.last = segment.value("count", json()).is_number_integer();
    }
    for (const json& action : answer.value("actions", json::array())) {
        if (action.is_object()) {
            line.actions.push_back(textField(action, "name"));
        }
    }
    return "";
}

std::string AiClient::fetchVoice(const DialogueLine& line, const std::filesystem::path& wavFile) const
{
    Reply reply = send(L"GET", line.audio, "", "");
    if (!reply.error.empty()) {
        return reply.error;
    }
    if (reply.status != 200 || !isWav(reply.body)) {
        return "HTTP " + std::to_string(reply.status) + " without a WAV file.";
    }
    std::error_code failed;
    std::filesystem::create_directories(wavFile.parent_path(), failed);
    std::ofstream file(wavFile, std::ios::binary);
    file.write(reply.body.data(), static_cast<std::streamsize>(reply.body.size()));
    file.close();
    return file ? "" : "The WAV file could not be written.";
}

std::string AiClient::reportSpoken(const std::string& sessionId, long long messageId, const std::string& status,
                                   std::optional<long long> gameTime) const
{
    json body = message("dialogue.spoken", newId("spoken"), sessionId);
    body["message_id"] = messageId;
    body["status"] = status;
    if (gameTime) {
        body["game_time"] = *gameTime;
    }
    Reply reply = send(L"POST", "v1/dialogue/spoken", "application/json", toBody(body));
    json answer;
    return reply.error.empty() ? readAnswer(reply.status, reply.body, answer) : reply.error;
}

std::string AiClient::cancel(const std::string& sessionId, const std::string& npcId) const
{
    json body = message("dialogue.cancel", newId("cancel"), sessionId);
    // Here request_id would name the one reply to cancel, so this message has none.
    body.erase("request_id");
    if (!npcId.empty()) {
        body["npc_id"] = npcId;
    }
    Reply reply = send(L"POST", "v1/dialogue/cancel", "application/json", toBody(body));
    json answer;
    return reply.error.empty() ? readAnswer(reply.status, reply.body, answer) : reply.error;
}

std::string AiClient::recordEvent(const DialogueRequest& event) const
{
    json body = message("game.event", newId("event"), event.sessionId);
    body["player"] = {{"name", event.context.playerName}};
    body["text"] = event.text;
    if (!event.context.npcId.empty()) {
        body["npc"] = {{"id", event.context.npcId}, {"name", event.context.npcName}};
    }
    addTimes(body, event);
    Reply reply = send(L"POST", "v1/events/record", "application/json", toBody(body));
    json answer;
    return reply.error.empty() ? readAnswer(reply.status, reply.body, answer) : reply.error;
}

std::string AiClient::transcribe(const std::filesystem::path& wavFile, std::string& text) const
{
    std::error_code failed;
    if (std::filesystem::file_size(wavFile, failed) > kMaxSpeechBytes || failed) {
        return "The recording is missing or larger than 10 MB.";
    }
    std::ifstream file(wavFile, std::ios::binary);
    std::string bytes((std::istreambuf_iterator<char>(file)), std::istreambuf_iterator<char>());
    if (!isWav(bytes)) {
        return "The recording is not a WAV file.";
    }
    Reply reply = send(L"POST", "v1/speech/transcribe", "audio/wav", bytes);
    json answer;
    std::string error = reply.error.empty() ? readAnswer(reply.status, reply.body, answer) : reply.error;
    text = error.empty() ? textField(answer, "text") : "";
    return error.empty() && text.empty() ? "No speech was recognized." : error;
}
