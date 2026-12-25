#pragma once
// One background thread that runs jobs in the order they were added. Server calls go through it, so the game thread
// never waits for the network and the server sees a report before the request that follows it.

#include <condition_variable>
#include <deque>
#include <functional>
#include <mutex>
#include <thread>

class WorkQueue {
public:
    using Job = std::function<void()>;

    // Starts the thread. "limit" is how many jobs may wait; more are refused instead of piling up.
    explicit WorkQueue(size_t limit) : limit_(limit), thread_([this] { run(); }) {}
    WorkQueue(const WorkQueue&) = delete;
    WorkQueue& operator=(const WorkQueue&) = delete;
    ~WorkQueue() { stop(); }

    // Adds a job. Returns false when too many wait or the queue was stopped.
    bool push(Job job)
    {
        std::lock_guard<std::mutex> lock(mutex_);
        if (stopping_ || jobs_.size() >= limit_) {
            return false;
        }
        jobs_.push_back(std::move(job));
        wake_.notify_one();
        return true;
    }

    // Takes no more jobs. The thread ends after the waiting ones.
    void close()
    {
        std::lock_guard<std::mutex> lock(mutex_);
        stopping_ = true;
        wake_.notify_one();
    }

    // Closes the queue and waits until its jobs are done.
    void stop()
    {
        close();
        if (thread_.joinable()) {
            thread_.join();
        }
    }

private:
    // The thread: runs jobs until stopped and empty.
    void run()
    {
        std::unique_lock<std::mutex> lock(mutex_);
        while (true) {
            wake_.wait(lock, [this] { return stopping_ || !jobs_.empty(); });
            if (jobs_.empty()) {
                return;
            }
            Job job = std::move(jobs_.front());
            jobs_.pop_front();
            lock.unlock();
            try {
                job();
            } catch (...) {
                // An exception in a thread would end the whole game. Jobs report their own failures.
            }
            job = nullptr;
            lock.lock();
        }
    }

    const size_t limit_;
    std::mutex mutex_;
    std::condition_variable wake_;
    std::deque<Job> jobs_;
    bool stopping_ = false;
    std::thread thread_;  // last, so everything it uses exists when it starts
};
