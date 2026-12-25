cmake_minimum_required(VERSION 3.20)
# The client release version. Change only this when you release your client (--version shows it).
project(ExampleModClient VERSION 0.1.0 LANGUAGES CXX)

set(CMAKE_CXX_STANDARD 17)
set(CMAKE_CXX_STANDARD_REQUIRED ON)

if(NOT WIN32)
    message(FATAL_ERROR "ExampleModClient uses WinHTTP and only builds on Windows.")
endif()

# The part your game plugin links: settings, server connection and the dialogue runtime. It knows no game.
add_library(ExampleModClientCore STATIC
    src/ai_client.cpp
    src/config.cpp
    src/dialogue_runtime.cpp
    src/doorbell.cpp
    src/rpc_dispatcher.cpp
)
target_include_directories(ExampleModClientCore PUBLIC src third_party)
target_compile_definitions(ExampleModClientCore PUBLIC CLIENT_VERSION="${PROJECT_VERSION}")
# These stay private, so a plugin's own <windows.h> and engine SDK keep their settings.
target_compile_definitions(ExampleModClientCore PRIVATE UNICODE _UNICODE WIN32_LEAN_AND_MEAN NOMINMAX)
target_link_libraries(ExampleModClientCore PUBLIC winhttp)

# A pretend game in a console window, to try the server without any game.
add_executable(ExampleModClient src/main.cpp)
target_link_libraries(ExampleModClient PRIVATE ExampleModClientCore)
target_compile_definitions(ExampleModClient PRIVATE UNICODE _UNICODE WIN32_LEAN_AND_MEAN NOMINMAX)
if(MSVC)
    target_compile_options(ExampleModClientCore PRIVATE /W4 /utf-8 /permissive-)
    target_compile_options(ExampleModClient PRIVATE /W4 /utf-8 /permissive-)
endif()

# Your private config.json goes next to the program too.
add_custom_command(TARGET ExampleModClient POST_BUILD
    COMMAND ${CMAKE_COMMAND} -E copy_if_different
        ${CMAKE_CURRENT_SOURCE_DIR}/config.default.json $<TARGET_FILE_DIR:ExampleModClient>
)
