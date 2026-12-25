#pragma once
// Small helpers around WinHTTP, shared by the HTTP client and the doorbell. Include it only from .cpp files, so
// <windows.h> never reaches your plugin.

#include <cctype>
#include <string>

#include <windows.h>
#include <winhttp.h>

// Closes a WinHTTP handle when it goes out of scope.
class HttpHandle {
public:
    explicit HttpHandle(HINTERNET handle = nullptr) : handle_(handle) {}
    HttpHandle(const HttpHandle&) = delete;
    HttpHandle& operator=(const HttpHandle&) = delete;
    ~HttpHandle()
    {
        if (handle_) {
            WinHttpCloseHandle(handle_);
        }
    }
    HINTERNET get() const { return handle_; }

private:
    HINTERNET handle_;
};

// Converts UTF-8 text for Windows functions.
inline std::wstring toWide(const std::string& text)
{
    int size = MultiByteToWideChar(CP_UTF8, 0, text.data(), static_cast<int>(text.size()), nullptr, 0);
    std::wstring wide(static_cast<size_t>(size), L'\0');
    MultiByteToWideChar(CP_UTF8, 0, text.data(), static_cast<int>(text.size()), wide.data(), size);
    return wide;
}

// An http or https address split into the parts WinHTTP needs.
struct HttpAddress {
    std::wstring host;
    std::wstring path;
    INTERNET_PORT port = 0;
    bool secure = false;

    // Splits a URL. Returns false when it is not an http, https, ws or wss address.
    bool parse(const std::string& url)
    {
        std::string normalized = url;
        auto startsWith = [](const std::string& value, const char* prefix) {
            for (size_t i = 0; prefix[i] != '\0'; ++i) {
                if (i >= value.size() || std::tolower(static_cast<unsigned char>(value[i])) != prefix[i]) {
                    return false;
                }
            }
            return true;
        };
        if (startsWith(normalized, "ws://")) {
            normalized.replace(0, 2, "http");
        } else if (startsWith(normalized, "wss://")) {
            normalized.replace(0, 3, "https");
        }
        std::wstring wide = toWide(normalized);
        URL_COMPONENTS parts{};
        parts.dwStructSize = sizeof(parts);
        parts.dwHostNameLength = static_cast<DWORD>(-1);
        parts.dwUrlPathLength = static_cast<DWORD>(-1);
        parts.dwExtraInfoLength = static_cast<DWORD>(-1);
        if (!WinHttpCrackUrl(wide.c_str(), 0, 0, &parts)) {
            return false;
        }
        host.assign(parts.lpszHostName, parts.dwHostNameLength);
        path.assign(parts.lpszUrlPath, parts.dwUrlPathLength + parts.dwExtraInfoLength);
        port = parts.nPort;
        secure = parts.nScheme == INTERNET_SCHEME_HTTPS;
        return true;
    }
};

// Opens a WinHTTP session under this client's name.
inline HINTERNET openHttpSession()
{
    return WinHttpOpen(L"ExampleModClient/" CLIENT_VERSION, WINHTTP_ACCESS_TYPE_DEFAULT_PROXY, WINHTTP_NO_PROXY_NAME,
                       WINHTTP_NO_PROXY_BYPASS, 0);
}

// Prepares one request: a limit for each phase, and no redirects, so the token never goes to another address.
inline bool limitRequest(HINTERNET request, int timeoutMs)
{
    DWORD waitMs = static_cast<DWORD>(timeoutMs);
    DWORD noRedirects = WINHTTP_OPTION_REDIRECT_POLICY_NEVER;
    return request && WinHttpSetTimeouts(request, timeoutMs, timeoutMs, timeoutMs, timeoutMs)
        && WinHttpSetOption(request, WINHTTP_OPTION_RECEIVE_RESPONSE_TIMEOUT, &waitMs, sizeof(waitMs))
        && WinHttpSetOption(request, WINHTTP_OPTION_REDIRECT_POLICY, &noRedirects, sizeof(noRedirects));
}
