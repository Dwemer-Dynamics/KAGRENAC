#pragma once
// The WebSocket half of docs/protocol.md: keeps one connection to the server open and hands every text message to the owner.
// It opens the connection again by itself. The server rings here when a line is ready and asks its questions here.

#include <atomic>
#include <condition_variable>
#include <functional>
#include <mutex>
#include <string>
#include <thread>

#include "config.h"
#include "work_queue.h"

class Doorbell {
public:
    using TextHandler = std::function<void(const std::string& text)>;

    // onText and onConnected are called on the doorbell's own thread.
    Doorbell(Config config, TextHandler onText, std::function<void()> onConnected);
    Doorbell(const Doorbell&) = delete;
    Doorbell& operator=(const Doorbell&) = delete;
    ~Doorbell();

    // Opens the connection in the background.
    void start();

    // Closes the connection and ends the threads.
    void stop();

    // Tells whether the server can ring right now.
    bool connected() const;

    // Sends one text message in the background. It is dropped when the connection is down.
    void send(std::string text);

private:
    void run();
    void* open(void* session);
    void receive(void* socket);

    Config config_;
    TextHandler onText_;
    std::function<void()> onConnected_;
    std::mutex mutex_;  // guards socket_ and stopping_
    std::condition_variable changed_;
    void* socket_ = nullptr;
    bool stopping_ = false;
    std::atomic<bool> connected_{false};
    WorkQueue sending_{32};
    std::thread thread_;
};
