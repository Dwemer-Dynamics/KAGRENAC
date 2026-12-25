// The console program: a pretend game around the same DialogueRuntime a real plugin uses.
//
//   ExampleModClient.exe                    talk in the console
//   ExampleModClient.exe --say "Hello"      say one thing, show the reply and exit
//   ExampleModClient.exe --health           check the server and exit
//   ExampleModClient.exe --version          print the version and exit
//   add --config my.json to use another private settings file

#include <deque>
#include <iostream>
#include <memory>
#include <mutex>
#include <string>
#include <thread>

#include "config.h"
#include "console_game.h"
#include "dialogue_runtime.h"
#include "win_http.h"

namespace {

// Lines the player typed, on their way from the reading thread to the game loop.
struct TypedLines {
    std::mutex mutex;
    std::deque<std::string> lines;
    bool ended = false;
};

std::string toUtf8(const std::wstring& wide)
{
    int size = WideCharToMultiByte(CP_UTF8, 0, wide.data(), static_cast<int>(wide.size()), nullptr, 0, nullptr, nullptr);
    std::string text(static_cast<size_t>(size), '\0');
    WideCharToMultiByte(CP_UTF8, 0, wide.data(), static_cast<int>(wide.size()), text.data(), size, nullptr, nullptr);
    return text;
}

// Reads one line the player typed or a script piped in. Returns false at the end. Only ReadConsoleW reads every letter of
// a console window correctly.
bool readLine(std::string& line)
{
    HANDLE input = GetStdHandle(STD_INPUT_HANDLE);
    DWORD mode = 0;
    if (!GetConsoleMode(input, &mode)) {
        return static_cast<bool>(std::getline(std::cin, line));
    }
    std::wstring typed;
    while (typed.empty() || typed.back() != L'\n') {
        wchar_t buffer[512];
        DWORD read = 0;
        if (!ReadConsoleW(input, buffer, 512, &read, nullptr) || read == 0) {
            return false;
        }
        typed.append(buffer, read);
    }
    typed.pop_back();
    line = toUtf8(typed);
    // Ctrl+Z at the start of a line ends the input.
    return line.empty() || line[0] != '\x1a';
}

// Connects the pretend game's one action and its two answers. A plugin does the same with its engine's functions.
void connectGame(DialogueRuntime& runtime, ConsoleGame& game)
{
    runtime.setActionHandler("wave", [&game](const GameContext& context) { game.wave(context.npcId); });
    runtime.rpc().add("npc.snapshot", [&game](const nlohmann::json& params) -> RpcAnswer {
        nlohmann::json id = params.is_object() ? params.value("npc_id", nlohmann::json()) : nlohmann::json();
        if (!id.is_string()) {
            return {{}, "bad_params"};
        }
        if (!game.isLoaded(id.get<std::string>())) {
            return {{}, "not_found"};
        }
        return {game.snapshot(id.get<std::string>()), ""};
    });
    runtime.rpc().add("player.snapshot", [](const nlohmann::json&) -> RpcAnswer {
        return {{{"health", "100"}, {"carries", "a lantern"}}, ""};
    });
}

// Does what one typed line asks for.
void handleLine(DialogueRuntime& runtime, ConsoleGame& game, const std::string& line)
{
    size_t space = line.find(' ');
    std::string command = line.substr(0, space);
    std::string rest = space == std::string::npos ? "" : line.substr(space + 1);
    if (line[0] != '/') {
        runtime.say(line);
    } else if (command == "/cancel") {
        if (!runtime.cancel("Cancelled.")) {
            game.showMessage("Nothing to cancel.");
        }
    } else if (command == "/npc") {
        if (!game.face("npc_" + rest)) {
            game.showMessage("Use /npc guide or /npc scout.");
        }
    } else if (command == "/unload" || command == "/load") {
        game.setLoaded(command == "/load");
    } else if (command == "/reload") {
        runtime.beginSession();
        game.showMessage("A save was loaded.");
    } else if (command == "/event" && !rest.empty()) {
        runtime.gameEvent(rest);
    } else if (command == "/react" && !rest.empty()) {
        runtime.say(rest, "event");
    } else if (command == "/transcribe" && !rest.empty()) {
        // Not u8path(), which throws when piped input is not UTF-8.
        bool started = runtime.transcribe(toWide(rest), [&game](const std::string& error, const std::string& text) {
            game.showMessage(error.empty() ? "Heard: " + text + " (Type it to send it.)" : error);
        });
        if (!started) {
            game.showMessage("The last recording is still being worked on.");
        }
    } else {
        game.showMessage("Commands: /npc guide|scout  /cancel  /unload  /load  /reload  /event <text>  /react <text>  "
                         "/transcribe <file.wav>  /quit");
    }
}

// The game loop: 30 frames per second until /quit, or until the input ends and the last reply is over.
void play(DialogueRuntime& runtime, ConsoleGame& game)
{
    game.showMessage("Type to talk. /help lists the commands.");
    auto typed = std::make_shared<TypedLines>();
    // Reading blocks, so it has its own thread. It shares the list because it may outlive this function.
    std::thread([typed] {
        std::string line;
        while (readLine(line)) {
            std::lock_guard<std::mutex> lock(typed->mutex);
            typed->lines.push_back(line);
        }
        std::lock_guard<std::mutex> lock(typed->mutex);
        typed->ended = true;
    }).detach();

    while (true) {
        std::deque<std::string> lines;
        bool ended = false;
        {
            std::lock_guard<std::mutex> lock(typed->mutex);
            lines.swap(typed->lines);
            ended = typed->ended;
        }
        for (std::string& line : lines) {
            if (!line.empty() && line.back() == '\r') {
                line.pop_back();
            }
            if (line == "/quit") {
                return;
            }
            if (!line.empty()) {
                handleLine(runtime, game, line);
            }
        }
        runtime.tick();
        if (ended && !runtime.busy()) {
            return;
        }
        std::this_thread::sleep_for(std::chrono::milliseconds(33));
    }
}

}  // namespace

int wmain(int argc, wchar_t** argv)
{
    SetConsoleOutputCP(CP_UTF8);
    std::wstring programPath(32768, L'\0');
    programPath.resize(GetModuleFileNameW(nullptr, programPath.data(), static_cast<DWORD>(programPath.size())));
    std::filesystem::path folder = std::filesystem::path(programPath).parent_path();
    std::filesystem::path privateConfig = folder / "config.json";
    std::string say;
    bool health = false;
    for (int i = 1; i < argc; ++i) {
        std::string option = toUtf8(argv[i]);
        bool hasValue = i + 1 < argc;
        if (option == "--version") {
            std::cout << "ExampleModClient " CLIENT_VERSION " (protocol 2)\n";
            return 0;
        }
        if (option == "--health") {
            health = true;
        } else if (option == "--say" && hasValue) {
            say = toUtf8(argv[++i]);
        } else if (option == "--config" && hasValue) {
            privateConfig = argv[++i];
        } else {
            std::cerr << "Unknown option: " << option << "\n";
            return 2;
        }
    }

    Config config;
    for (const std::filesystem::path& path : {folder / "config.default.json", privateConfig}) {
        std::string error = loadConfigFile(path, config);
        if (!error.empty()) {
            std::cerr << error << "\n";
            return 2;
        }
    }
    if (health) {
        std::string version;
        std::string error = AiClient(config).health(version);
        std::cout << (error.empty() ? "The server is ready (version " + version + ")." : error) << "\n";
        return error.empty() ? 0 : 1;
    }

    ConsoleGame game;
    DialogueRuntime runtime(config, game);
    connectGame(runtime, game);
    runtime.start();
    if (say.empty()) {
        play(runtime, game);
    } else if (runtime.say(say)) {
        while (runtime.busy()) {
            runtime.tick();
            std::this_thread::sleep_for(std::chrono::milliseconds(33));
        }
    }
    runtime.shutdown();
    return 0;
}
