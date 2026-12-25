// Queues the server's questions and answers them on the game thread.

#include "rpc_dispatcher.h"

using nlohmann::json;

namespace {

constexpr size_t kMaxWaiting = 16;  // the server asks no more than this at once
constexpr int kPerFrame = 4;        // so a burst of questions never costs a visible frame

}  // namespace

RpcDispatcher::RpcDispatcher(std::function<void(std::string)> send) : send_(std::move(send)) {}

void RpcDispatcher::add(const std::string& method, Handler handler)
{
    handlers_[method] = std::move(handler);
}

std::vector<std::string> RpcDispatcher::methods() const
{
    std::vector<std::string> names;
    for (const auto& [name, handler] : handlers_) {
        names.push_back(name);
    }
    return names;
}

void RpcDispatcher::receive(const json& request)
{
    json id = request.value("id", json());
    if (!id.is_number_integer()) {
        return;
    }
    json method = request.value("method", json());
    json timeout = request.value("timeout_ms", json());
    if (!method.is_string() || handlers_.count(method.get<std::string>()) == 0) {
        answer(id.get<long long>(), {{}, "unknown_method"});
        return;
    }
    std::chrono::milliseconds limit(timeout.is_number_integer() ? timeout.get<int>() : 1500);
    {
        std::lock_guard<std::mutex> lock(mutex_);
        if (questions_.size() < kMaxWaiting) {
            questions_.push_back({id.get<long long>(), method.get<std::string>(), request.value("params", json::object()),
                                  std::chrono::steady_clock::now() + limit});
            return;
        }
    }
    answer(id.get<long long>(), {{}, "busy"});
}

void RpcDispatcher::run()
{
    for (int count = 0; count < kPerFrame; ++count) {
        Question question;
        {
            std::lock_guard<std::mutex> lock(mutex_);
            if (questions_.empty()) {
                return;
            }
            question = std::move(questions_.front());
            questions_.pop_front();
        }
        // The server no longer waits for an overdue answer.
        if (std::chrono::steady_clock::now() > question.due) {
            continue;
        }
        RpcAnswer result;
        try {
            result = handlers_.at(question.method)(question.params);
        } catch (...) {
            result.error = "internal_error";
        }
        answer(question.id, result);
    }
}

// Sends one answer in the shape of docs/protocol.md.
void RpcDispatcher::answer(long long id, const RpcAnswer& answer)
{
    json reply = {{"type", "rpc.response"}, {"id", id}, {"ok", answer.error.empty()}};
    if (answer.error.empty()) {
        reply["result"] = answer.facts;
    } else {
        reply["error"] = {{"code", answer.error}};
    }
    send_(reply.dump(-1, ' ', false, json::error_handler_t::replace));
}
