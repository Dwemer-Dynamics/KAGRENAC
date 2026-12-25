#pragma once
// The whole life of a conversation on the game's side: sends what the player says, fetches the lines as they become
// ready, shows and plays them one after the other, runs actions, and tells the server what was really heard.
//
// Call every method from the game's main thread, and tick() once per frame. No call waits for the network, except
// shutdown().

#include <atomic>
#include <chrono>
#include <filesystem>
#include <functional>
#include <map>
#include <memory>
#include <mutex>
#include <optional>
#include <set>
#include <string>
#include <vector>

#include "ai_client.h"
#include "config.h"
#include "doorbell.h"
#include "game_adapter.h"
#include "rpc_dispatcher.h"
#include "work_queue.h"

class DialogueRuntime {
public:
    using ActionHandler = std::function<void(const GameContext& context)>;
    using TranscriptHandler = std::function<void(const std::string& error, const std::string& text)>;

    // The game must outlive the runtime.
    DialogueRuntime(const Config& config, GameAdapter& game);
    DialogueRuntime(const DialogueRuntime&) = delete;
    DialogueRuntime& operator=(const DialogueRuntime&) = delete;
    ~DialogueRuntime();

    // Says how to carry out one action. An action without a handler never runs. Set them before start().
    void setActionHandler(const std::string& action, ActionHandler handler);

    // The server's questions about the game. Add your answers before start().
    RpcDispatcher& rpc();

    // Opens the doorbell and starts the first session. The player is told when the server is not ready.
    void start();

    // Call this once a save is fully loaded or a new game began, when gameTime() already gives the save's own time.
    // Drops everything from before; the NPCs forget what happened after that save was made.
    void beginSession();

    // Says something to the NPC the player faces. A running reply is interrupted. inputMode is "text", "voice", or
    // "event" when the text describes something the NPC should react to. Returns false when nothing was sent; keep the
    // player's text then.
    bool say(const std::string& text, const std::string& inputMode = "text");

    // Ends the running reply and shows the message, if there is one. Returns false when nothing was running.
    bool cancel(const std::string& message);

    // Tells the server what happened, without expecting an answer. Every NPC knows about it, or only the one the player
    // faces.
    void gameEvent(const std::string& text, bool onlyThisNpc = false);

    // Turns a recording into text for the player to check and send. Never sends it by itself. Returns false while
    // another recording is being worked on.
    bool transcribe(const std::filesystem::path& wavFile, TranscriptHandler handler);

    // Does the work of one frame.
    void tick();

    // Tells whether a reply is awaited or being spoken, or an event or recording is still on its way.
    bool busy() const;

    // Ends everything after a last few seconds for reports and events that still wait. It also waits for a server call
    // that is already running, so call it when the game closes, never from DllMain.
    void shutdown();

private:
    using Clock = std::chrono::steady_clock;

    // A fetched line and its voice file, if it has one.
    struct ReadyLine {
        DialogueLine line;
        std::filesystem::path voice;
    };

    // One request and everything that belongs to its reply.
    struct Exchange {
        std::string requestId;
        GameContext context;
        // False once nobody waits for the reply. Shared with the background jobs, which then skip their work.
        std::shared_ptr<std::atomic<bool>> wanted = std::make_shared<std::atomic<bool>>(true);
        std::set<long long> asked;        // lines already being fetched, so none is fetched twice
        std::map<int, ReadyLine> ready;   // by position in the reply
        int next = 0;                     // position of the line to play next
        std::optional<ReadyLine> playing;
        Clock::time_point readUntil;      // the line stays at least this long
        Clock::time_point lastNews;
    };

    void post(std::function<void()> work);
    void onDoorbellText(const std::string& text);
    void fetch(long long messageId, const std::string& requestId);
    void pollWaiting();
    void playNext();
    void report(const DialogueLine& line, const std::string& status);
    void drop(bool cancelOnServer);
    void fail(const std::string& message);

    GameAdapter& game_;
    AiClient client_;
    std::map<std::string, ActionHandler> actionHandlers_;
    std::string sessionId_;
    std::optional<long long> sessionTime_;  // the game's clock when the session began
    std::optional<Exchange> exchange_;
    Clock::time_point nextPoll_;
    bool polling_ = false;
    bool transcribing_ = false;
    int eventsOnTheirWay_ = 0;
    bool stopped_ = false;

    std::mutex inboxMutex_;
    std::vector<std::function<void()>> inbox_;  // results of background work, for the next tick()

    RpcDispatcher rpc_;
    // Last, so the threads end before anything they use.
    Doorbell doorbell_;
    WorkQueue outbox_{64};
    WorkQueue speech_{1};
};
