// Runs the conversation. Background jobs only talk to the server; everything they find out comes back through the
// inbox, so the game and the state below are touched on the game thread alone.

#include "dialogue_runtime.h"

#include <algorithm>

#include <nlohmann/json.hpp>

using nlohmann::json;
using std::chrono::milliseconds;
using std::chrono::seconds;

namespace {

constexpr seconds kGiveUpAfter{120};        // no news about a reply for this long
constexpr seconds kPollWithDoorbell{10};    // a safety net, should a ring get lost
constexpr seconds kPollWithoutDoorbell{1};
constexpr seconds kLastCalls{3};            // for everything that still waits when the game closes

// The folder for voice files, which are deleted after they were played.
std::filesystem::path voiceFolder()
{
    std::error_code failed;
    return std::filesystem::temp_directory_path(failed) / "example-mod";
}

// How long a player needs to read a line.
milliseconds readingTime(const std::string& text)
{
    if (text.empty()) {
        return milliseconds(0);
    }
    // Every UTF-8 character has exactly one byte that does not continue another.
    auto characters = std::count_if(text.begin(), text.end(), [](char c) { return (c & 0xC0) != 0x80; });
    return milliseconds(std::clamp<long long>(1000 + 50 * static_cast<long long>(characters), 1500, 12000));
}

void deleteVoice(const std::filesystem::path& voice)
{
    std::error_code failed;
    if (!voice.empty()) {
        std::filesystem::remove(voice, failed);
    }
}

}  // namespace

DialogueRuntime::DialogueRuntime(const Config& config, GameAdapter& game)
    : game_(game),
      client_(config),
      rpc_([this](std::string text) { doorbell_.send(std::move(text)); }),
      doorbell_(
          config, [this](const std::string& text) { onDoorbellText(text); },
          // Rings may have been missed while the connection was down.
          [this] { post([this] { nextPoll_ = Clock::now(); }); })
{
}

DialogueRuntime::~DialogueRuntime()
{
    shutdown();
}

void DialogueRuntime::setActionHandler(const std::string& action, ActionHandler handler)
{
    actionHandlers_[action] = std::move(handler);
}

RpcDispatcher& DialogueRuntime::rpc()
{
    return rpc_;
}

void DialogueRuntime::start()
{
    // Voices left behind by a crash.
    std::error_code failed;
    std::filesystem::remove_all(voiceFolder(), failed);
    beginSession();
    outbox_.push([this] {
        std::string version;
        std::string error = client_.health(version);
        if (!error.empty()) {
            post([this, error] { game_.showMessage("The AI server is not connected. " + error); });
        }
    });
    doorbell_.start();
}

void DialogueRuntime::beginSession()
{
    drop(false);
    if (!sessionId_.empty()) {
        outbox_.push([this, session = sessionId_] { client_.cancel(session, ""); });
    }
    sessionId_ = newId("load");
    sessionTime_ = game_.gameTime();
}

bool DialogueRuntime::say(const std::string& text, const std::string& inputMode)
{
    GameContext context = game_.readContext();
    if (context.npcId.empty()) {
        game_.showMessage("There is nobody to talk to.");
        return false;
    }
    // The server itself ends an older reply of the same NPC.
    drop(exchange_ && exchange_->context.npcId != context.npcId);
    Exchange next;

    DialogueRequest request;
    request.requestId = newId("say");
    request.sessionId = sessionId_;
    request.inputMode = inputMode;
    request.text = text;
    request.gameTime = game_.gameTime();
    request.sessionTime = sessionTime_;
    request.context = context;
    request.rpcMethods = rpc_.methods();
    bool queued = outbox_.push([this, request, wanted = next.wanted] {
        if (!*wanted) {
            return;
        }
        std::string error = client_.requestDialogue(request);
        if (!error.empty()) {
            post([this, error, id = request.requestId] {
                if (exchange_ && exchange_->requestId == id) {
                    // After a timeout the server may be working on it, or still on the reply before it.
                    cancel("No answer. " + error);
                }
            });
        }
    });
    if (!queued) {
        game_.showMessage("Too much is waiting for the server. Try again in a moment.");
        return false;
    }
    next.requestId = request.requestId;
    next.context = std::move(context);
    next.lastNews = Clock::now();
    exchange_ = std::move(next);
    nextPoll_ = Clock::now() + kPollWithoutDoorbell;
    return true;
}

bool DialogueRuntime::cancel(const std::string& message)
{
    if (!exchange_) {
        return false;
    }
    drop(true);
    if (!message.empty()) {
        game_.showMessage(message);
    }
    return true;
}

void DialogueRuntime::gameEvent(const std::string& text, bool onlyThisNpc)
{
    DialogueRequest event;
    event.sessionId = sessionId_;
    event.text = text;
    event.gameTime = game_.gameTime();
    event.sessionTime = sessionTime_;
    event.context = game_.readContext();
    if (!onlyThisNpc) {
        event.context.npcId.clear();
    }
    bool queued = outbox_.push([this, event] {
        std::string error = client_.recordEvent(event);
        post([this, error] {
            --eventsOnTheirWay_;
            if (!error.empty()) {
                game_.showMessage("The event was not saved. " + error);
            }
        });
    });
    if (queued) {
        ++eventsOnTheirWay_;
    } else {
        game_.showMessage("The event was not saved. Too much is waiting for the server.");
    }
}

bool DialogueRuntime::transcribe(const std::filesystem::path& wavFile, TranscriptHandler handler)
{
    if (transcribing_) {
        return false;
    }
    transcribing_ = speech_.push([this, wavFile, handler = std::move(handler)] {
        std::string text;
        std::string error = client_.transcribe(wavFile, text);
        post([this, handler, error, text] {
            transcribing_ = false;
            handler(error, text);
        });
    });
    return transcribing_;
}

void DialogueRuntime::tick()
{
    std::vector<std::function<void()>> work;
    {
        std::lock_guard<std::mutex> lock(inboxMutex_);
        work.swap(inbox_);
    }
    for (const auto& item : work) {
        item();
    }
    rpc_.run();
    if (!exchange_) {
        return;
    }
    if (!game_.isSameNpc(exchange_->context)) {
        cancel("");
        return;
    }
    if (exchange_->playing) {
        if (Clock::now() < exchange_->readUntil || game_.isVoicePlaying()) {
            return;
        }
        ReadyLine done = std::move(*exchange_->playing);
        exchange_->playing.reset();
        report(done.line, "finished");
        deleteVoice(done.voice);
        exchange_->lastNews = Clock::now();
        if (done.line.last) {
            exchange_.reset();
            return;
        }
    }
    if (exchange_->ready.count(exchange_->next) > 0) {
        playNext();
    } else if (Clock::now() - exchange_->lastNews > kGiveUpAfter) {
        cancel("No answer came.");
    } else if (Clock::now() >= nextPoll_) {
        pollWaiting();
    }
}

bool DialogueRuntime::busy() const
{
    return exchange_.has_value() || transcribing_ || eventsOnTheirWay_ > 0;
}

void DialogueRuntime::shutdown()
{
    if (stopped_) {
        return;
    }
    stopped_ = true;
    drop(false);
    if (!sessionId_.empty()) {
        outbox_.push([this] { client_.cancel(sessionId_, ""); });
    }
    // First tell all of them, then wait for all of them, so the waits do not add up.
    client_.finishWithin(kLastCalls);
    speech_.close();
    outbox_.close();
    doorbell_.stop();
    speech_.stop();
    outbox_.stop();
}

// Hands work from a background thread to the next tick().
void DialogueRuntime::post(std::function<void()> work)
{
    std::lock_guard<std::mutex> lock(inboxMutex_);
    inbox_.push_back(std::move(work));
}

// Reads one message from the server. Runs on the doorbell's thread.
void DialogueRuntime::onDoorbellText(const std::string& text)
{
    json message = json::parse(text, nullptr, false);
    if (!message.is_object()) {
        return;
    }
    json type = message.value("type", json());
    json id = message.value("message_id", json());
    json request = message.value("request_id", json());
    if (type == "rpc.request") {
        rpc_.receive(message);
    } else if (type == "message_available" && id.is_number_integer() && request.is_string()) {
        post([this, id = id.get<long long>(), request = request.get<std::string>()] { fetch(id, request); });
    }
}

// Fetches a line of the running reply, and its voice, in the background.
void DialogueRuntime::fetch(long long messageId, const std::string& requestId)
{
    if (!exchange_ || exchange_->requestId != requestId || !exchange_->asked.insert(messageId).second) {
        return;
    }
    bool queued = outbox_.push([this, messageId, requestId, session = sessionId_, wanted = exchange_->wanted] {
        if (!*wanted) {
            return;
        }
        ReadyLine fetched;
        std::string error = client_.fetchLine(session, messageId, fetched.line);
        std::string voiceError;
        if (error.empty() && !fetched.line.audio.empty()) {
            fetched.voice = voiceFolder() / (std::to_string(messageId) + ".wav");
            voiceError = client_.fetchVoice(fetched.line, fetched.voice);
            if (!voiceError.empty()) {
                deleteVoice(fetched.voice);
                fetched.voice.clear();
            }
        }
        post([this, requestId, error, voiceError, fetched] {
            if (!exchange_ || exchange_->requestId != requestId) {
                if (error.empty()) {
                    report(fetched.line, "skipped");
                    deleteVoice(fetched.voice);
                }
                return;
            }
            if (!error.empty()) {
                // The server hands a line over once, so this one is lost and the reply has a hole.
                drop(true);
                game_.showMessage("The answer was lost. " + error);
                return;
            }
            if (!voiceError.empty()) {
                game_.showMessage("This line has no voice. " + voiceError);
            }
            exchange_->lastNews = Clock::now();
            exchange_->ready[fetched.line.index] = fetched;
        });
    });
    if (!queued) {
        // The next poll finds it again.
        exchange_->asked.erase(messageId);
    }
}

// Asks the server which lines wait, in case the doorbell is down or a ring got lost.
void DialogueRuntime::pollWaiting()
{
    if (polling_) {
        return;
    }
    nextPoll_ = Clock::now() + (doorbell_.connected() ? kPollWithDoorbell : kPollWithoutDoorbell);
    polling_ = outbox_.push([this, session = sessionId_] {
        std::vector<WaitingLine> lines;
        client_.waiting(session, lines);  // a failure is no news; the next poll tries again
        post([this, lines] {
            polling_ = false;
            for (const WaitingLine& line : lines) {
                fetch(line.messageId, line.requestId);
            }
        });
    });
}

// Shows and speaks the next line. The last line also brings the actions.
void DialogueRuntime::playNext()
{
    auto found = exchange_->ready.find(exchange_->next);
    ReadyLine ready = std::move(found->second);
    exchange_->ready.erase(found);
    ++exchange_->next;

    if (!ready.line.error.empty()) {
        deleteVoice(ready.voice);
        fail("No answer. " + ready.line.error);
        return;
    }
    // A copy: a handler of yours may end or replace the exchange.
    const GameContext context = exchange_->context;
    const std::vector<std::string> actions = ready.line.last ? ready.line.actions : std::vector<std::string>();
    if (!ready.line.text.empty()) {
        game_.showSubtitle(context.npcName, ready.line.text);
    }
    if (!ready.voice.empty()) {
        game_.playVoice(context, ready.voice);
    }
    report(ready.line, "started");
    exchange_->readUntil = Clock::now() + readingTime(ready.line.text);
    exchange_->playing = std::move(ready);

    for (const std::string& action : actions) {
        auto handler = actionHandlers_.find(action);
        bool offered = std::find(context.offeredActions.begin(), context.offeredActions.end(), action)
            != context.offeredActions.end();
        if (offered && handler != actionHandlers_.end()) {
            handler->second(context);
        }
    }
}

// Tells the server what the player heard. Only heard lines become part of the NPC's memory.
void DialogueRuntime::report(const DialogueLine& line, const std::string& status)
{
    outbox_.push([this, session = line.sessionId, id = line.messageId, status, time = game_.gameTime()] {
        client_.reportSpoken(session, id, status, time);
    });
}

// Forgets the running reply: stops the voice and reports what was and was not heard.
void DialogueRuntime::drop(bool cancelOnServer)
{
    if (!exchange_) {
        return;
    }
    Exchange old = std::move(*exchange_);
    exchange_.reset();
    *old.wanted = false;
    if (old.playing) {
        game_.stopVoice();
        report(old.playing->line, "interrupted");
        deleteVoice(old.playing->voice);
    }
    for (const auto& [position, waiting] : old.ready) {
        report(waiting.line, "skipped");
        deleteVoice(waiting.voice);
    }
    if (cancelOnServer) {
        outbox_.push([this, session = sessionId_, npc = old.context.npcId] { client_.cancel(session, npc); });
    }
}

// Ends the running reply because of an error, and shows it. Nothing is sent again by itself.
void DialogueRuntime::fail(const std::string& message)
{
    drop(false);
    game_.showMessage(message);
}
