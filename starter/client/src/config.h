#pragma once
// Client settings. config.default.json is read first; your private config.json, which holds the token, overrides it.

#include <filesystem>
#include <string>

struct Config {
    // The server's folder as this PC reaches it. Another PC, a VM or WSL all work.
    std::string serverUrl = "http://127.0.0.1:19000/ExampleModServer/server";
    // Normally empty: the doorbell is then at <server_url>/api/v1/ws. Set it only for a server without the web proxy.
    std::string doorbellUrl;
    std::string token;
    int timeoutSeconds = 15;
};

// Reads one settings file into config. A missing file changes nothing. Returns why the file can not be used, or "".
std::string loadConfigFile(const std::filesystem::path& path, Config& config);
