#pragma once
// A pretend game in a console window, to try the server without any game. Two made-up NPCs stand in a town. It is also
// the shortest complete example of a GameAdapter.

#include <chrono>
#include <fstream>
#include <iostream>
#include <map>

#include "game_adapter.h"

class ConsoleGame : public GameAdapter {
public:
    GameContext readContext() override
    {
        const Npc& npc = npcs_.at(facing_);
        GameContext context;
        context.playerName = "Traveler";
        if (npc.loaded) {
            context.npcId = facing_;
            context.npcName = npc.name;
            context.npcInstance = npc.instance;
            context.facts = snapshot(facing_);
            context.offeredActions = {"wave"};
        }
        return context;
    }

    std::optional<long long> gameTime() override
    {
        // The real clock, so an NPC still knows you the next time you start this program.
        auto now = std::chrono::system_clock::now().time_since_epoch();
        return std::chrono::duration_cast<std::chrono::seconds>(now).count();
    }

    bool isSameNpc(const GameContext& context) override
    {
        auto npc = npcs_.find(context.npcId);
        return npc != npcs_.end() && npc->second.loaded && npc->second.instance == context.npcInstance;
    }

    void showSubtitle(const std::string& speaker, const std::string& text) override
    {
        std::cout << "[" << speaker << "] " << text << std::endl;
    }

    void showMessage(const std::string& text) override { std::cout << "* " << text << std::endl; }

    // Plays nothing; it only waits as long as the voice would take.
    void playVoice(const GameContext& context, const std::filesystem::path& wavFile) override
    {
        std::ifstream file(wavFile, std::ios::binary);
        unsigned char header[32] = {};
        file.read(reinterpret_cast<char*>(header), sizeof(header));
        unsigned bytesPerSecond = header[28] | header[29] << 8 | header[30] << 16 | static_cast<unsigned>(header[31]) << 24;
        std::error_code failed;
        long long size = static_cast<long long>(std::filesystem::file_size(wavFile, failed));
        long long length = bytesPerSecond > 0 && !failed ? size * 1000 / bytesPerSecond : 0;
        voiceUntil_ = Clock::now() + std::chrono::milliseconds(length);
        showMessage(context.npcName + " speaks for " + std::to_string(length) + " ms.");
    }

    bool isVoicePlaying() override { return Clock::now() < voiceUntil_; }

    void stopVoice() override { voiceUntil_ = Clock::now(); }

    // What an NPC looks like right now. Also answers the server's "npc.snapshot" question.
    Facts snapshot(const std::string& npcId) const
    {
        const Npc& npc = npcs_.at(npcId);
        return {{"location", npc.location}, {"last_gesture", npc.waved ? "waved at the player" : "none"}};
    }

    // Tells whether an NPC with this id is loaded.
    bool isLoaded(const std::string& npcId) const
    {
        auto npc = npcs_.find(npcId);
        return npc != npcs_.end() && npc->second.loaded;
    }

    void wave(const std::string& npcId)
    {
        Npc& npc = npcs_.at(npcId);
        npc.waved = true;
        showMessage(npc.name + " waves.");
    }

    // Turns the player to another NPC. Returns false when there is no such NPC.
    bool face(const std::string& npcId)
    {
        if (npcs_.count(npcId) == 0) {
            return false;
        }
        facing_ = npcId;
        showMessage("You face " + npcs_.at(npcId).name + ".");
        return true;
    }

    // Lets the NPC the player faces leave, or come back as a new copy.
    void setLoaded(bool loaded)
    {
        Npc& npc = npcs_.at(facing_);
        npc.instance += loaded && !npc.loaded ? 1 : 0;
        npc.loaded = loaded;
        showMessage(npc.name + (loaded ? " is here." : " is gone."));
    }

private:
    using Clock = std::chrono::steady_clock;

    struct Npc {
        std::string name;
        std::string location;
        bool loaded = true;
        bool waved = false;
        unsigned long long instance = 1;
    };

    std::map<std::string, Npc> npcs_{{"npc_guide", {"Guide", "Market Square"}}, {"npc_scout", {"Scout", "North Gate"}}};
    std::string facing_ = "npc_guide";
    Clock::time_point voiceUntil_;
};
