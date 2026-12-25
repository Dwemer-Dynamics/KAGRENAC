#pragma once
// The boundary between the AI client and your game. Write one class that implements GameAdapter with your engine's own
// functions; nothing else in this folder needs to know the engine. console_game.h is the pretend game used for tests.

#include <filesystem>
#include <map>
#include <optional>
#include <string>
#include <vector>

// Short facts about the game, such as "location": "Market Square". At most 40, each up to 500 characters.
using Facts = std::map<std::string, std::string>;

// Who the player is talking to at one moment.
struct GameContext {
    std::string playerName;
    std::string npcId;  // the same for this NPC in every save and session; empty when nobody can be talked to
    std::string npcName;
    // Tells two loaded copies of the same NPC apart, such as an engine handle or a load counter.
    unsigned long long npcInstance = 0;
    Facts facts;
    // What this NPC can do right now. The server never answers with anything else.
    std::vector<std::string> offeredActions;
};

// Every method is called on the game's main thread, from DialogueRuntime::tick() or from your own calls.
class GameAdapter {
public:
    virtual ~GameAdapter() = default;

    // Reads the player, the NPC being talked to and a few facts about the scene.
    virtual GameContext readContext() = 0;

    // Returns the game's own clock as a number that only grows within a save, such as minutes since the start.
    // After an older save is loaded, the server forgets what happened later than this. Empty when the game has no clock and
    // while no save is loaded.
    virtual std::optional<long long> gameTime() = 0;

    // Tells whether the NPC in this context is still loaded and still the same copy. An NPC that left never gets an
    // old line or action.
    virtual bool isSameNpc(const GameContext& context) = 0;

    // Shows what the NPC says.
    virtual void showSubtitle(const std::string& speaker, const std::string& text) = 0;

    // Shows a short status or error to the player.
    virtual void showMessage(const std::string& text) = 0;

    // Starts playing a WAV file on the NPC. The file is deleted once isVoicePlaying() is false again.
    virtual void playVoice(const GameContext& context, const std::filesystem::path& wavFile) = 0;

    // Tells whether the voice started last is still playing. The next line waits for it.
    virtual bool isVoicePlaying() = 0;

    // Stops the voice, because the player interrupted, left or loaded a save.
    virtual void stopVoice() = 0;
};
