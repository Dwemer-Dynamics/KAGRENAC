#pragma once
// The HTTP half of docs/protocol.md: one method per server address. Every call blocks, so call it from a background thread;
// DialogueRuntime does that for you. Methods return why they failed, or "". Nothing is ever retried by itself.

#include <atomic>
#include <chrono>
#include <filesystem>
#include <optional>
#include <string>
#include <vector>

#include "config.h"
#include "game_adapter.h"

// What the player said, or what happened, and who should answer. An event for recordEvent() needs no requestId, inputMode
// or rpcMethods.
struct DialogueRequest {
    std::string requestId;
    std::string sessionId;
    std::string inputMode;  // text, voice or event
    std::string text;
    std::optional<long long> gameTime;
    std::optional<long long> sessionTime;  // the game's clock when the session began
    GameContext context;
    std::vector<std::string> rpcMethods;  // questions this client can answer
};

// One line of a reply, as the server hands it over.
struct DialogueLine {
    long long messageId = 0;
    std::string requestId;
    std::string sessionId;
    std::string text;
    std::string audio;  // address of the voice; empty for a line without one
    std::string error;  // why there is no reply; empty when all is well
    int index = 0;      // position in the reply, from 0
    std::vector<std::string> actions;
    bool last = false;
};

// A line that waits on the server.
struct WaitingLine {
    long long messageId = 0;
    std::string requestId;
};

class AiClient {
public:
    explicit AiClient(Config config);
    AiClient(const AiClient&) = delete;
    AiClient& operator=(const AiClient&) = delete;
    ~AiClient();

    // Call this when the game closes: all calls from now on, together, may take this long. Later ones fail at once.
    void finishWithin(std::chrono::seconds time);

    // Checks that the server is ready and speaks this client's protocol. Fills in the server's version.
    std::string health(std::string& version) const;

    // Sends what was said. The reply comes later, as lines.
    std::string requestDialogue(const DialogueRequest& request) const;

    // Lists the lines that wait for a session.
    std::string waiting(const std::string& sessionId, std::vector<WaitingLine>& lines) const;

    // Fetches one line. The server hands each line over only once.
    std::string fetchLine(const std::string& sessionId, long long messageId, DialogueLine& line) const;

    // Downloads the voice of a fetched line into a WAV file.
    std::string fetchVoice(const DialogueLine& line, const std::filesystem::path& wavFile) const;

    // Reports what happened to a fetched line: started, finished, interrupted or skipped.
    std::string reportSpoken(const std::string& sessionId, long long messageId, const std::string& status,
                             std::optional<long long> gameTime) const;

    // Cancels the replies of one NPC, or of the whole session when npcId is empty.
    std::string cancel(const std::string& sessionId, const std::string& npcId) const;

    // Stores something that happened, without an answer. Without an NPC, every NPC knows about it.
    std::string recordEvent(const DialogueRequest& event) const;

    // Turns a WAV recording of at most 10 MB into text.
    std::string transcribe(const std::filesystem::path& wavFile, std::string& text) const;

private:
    struct Reply {
        int status = 0;
        std::string body;
        std::string error;
    };

    Reply send(const wchar_t* method, const std::string& path, const std::string& contentType,
               const std::string& body) const;

    Config config_;
    std::atomic<std::chrono::steady_clock::time_point> end_{std::chrono::steady_clock::time_point::max()};
    void* session_;  // WinHTTP session; it keeps connections open between calls
};

// Makes an id such as "say-1f3a..." that is never used twice.
std::string newId(const std::string& prefix);
