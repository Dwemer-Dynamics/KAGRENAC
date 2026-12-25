// Reads the settings files and refuses values that could not work.

#include "config.h"

#include <algorithm>
#include <fstream>

#include <nlohmann/json.hpp>

namespace {

// Addresses are joined with "/api/...", so a slash at the end would double.
void trimSlashes(std::string& url)
{
    while (!url.empty() && url.back() == '/') {
        url.pop_back();
    }
}

}  // namespace

std::string loadConfigFile(const std::filesystem::path& path, Config& config)
{
    std::ifstream file(path, std::ios::binary);
    if (!file) {
        return "";
    }
    nlohmann::json json = nlohmann::json::parse(file, nullptr, false);
    if (!json.is_object()) {
        return path.u8string() + " is not a JSON object.";
    }
    try {
        config.serverUrl = json.value("server_url", config.serverUrl);
        config.doorbellUrl = json.value("doorbell_url", config.doorbellUrl);
        config.token = json.value("token", config.token);
        config.timeoutSeconds = json.value("timeout_seconds", config.timeoutSeconds);
    } catch (const nlohmann::json::exception&) {
        return path.u8string() + " has a setting of the wrong type.";
    }
    trimSlashes(config.serverUrl);
    trimSlashes(config.doorbellUrl);
    if (config.timeoutSeconds < 1 || config.timeoutSeconds > 60) {
        return path.u8string() + ": timeout_seconds must be 1 to 60.";
    }
    // The token goes into a header line, so nothing in it may start a new line.
    if (!std::all_of(config.token.begin(), config.token.end(), [](char c) { return c > ' ' && c < 0x7F; })) {
        return path.u8string() + ": token contains characters that are not allowed.";
    }
    return "";
}
