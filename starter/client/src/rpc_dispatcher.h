#pragma once
// Answers the server's questions about the game, such as "npc.snapshot". Add a method with add(); it always runs on the
// game thread, so it may use the engine. Answer from what the game already knows: a question is due within 1.5 seconds.

#include <chrono>
#include <deque>
#include <functional>
#include <map>
#include <mutex>
#include <string>
#include <vector>

#include <nlohmann/json.hpp>

#include "game_adapter.h"

// What a method answers: facts, or one of the error codes bad_params, not_found, not_in_game and internal_error.
struct RpcAnswer {
    Facts facts;
    std::string error;
};

class RpcDispatcher {
public:
    using Handler = std::function<RpcAnswer(const nlohmann::json& params)>;

    // "send" passes one finished answer to the server. It may be called from any thread.
    explicit RpcDispatcher(std::function<void(std::string)> send);

    // Adds a method. Add them all before DialogueRuntime::start().
    void add(const std::string& method, Handler handler);

    // Returns the names of all methods; the server only asks for these.
    std::vector<std::string> methods() const;

    // Takes one rpc.request message. Called on the doorbell's thread.
    void receive(const nlohmann::json& request);

    // Answers waiting questions. Called on the game thread, once per frame.
    void run();

private:
    struct Question {
        long long id;
        std::string method;
        nlohmann::json params;
        std::chrono::steady_clock::time_point due;
    };

    void answer(long long id, const RpcAnswer& answer);

    std::function<void(std::string)> send_;
    std::map<std::string, Handler> handlers_;
    std::mutex mutex_;  // guards questions_
    std::deque<Question> questions_;
};
