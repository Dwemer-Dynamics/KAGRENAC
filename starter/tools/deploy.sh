#!/usr/bin/env bash
# Linux side of `tools\mod.ps1 deploy`: installs or updates this mod through DwemerDistro at exactly one commit.
#
# Usage, as root: deploy.sh <mod id> <commit> <bundle> <sha256 of the bundle>
#
# DwemerDistro does the real work (packages, database, private config, web rules, services, backup). This script hands it
# the commit and checks the result. It prints no config, token or database output.
# Exit codes: 0 = running at that commit; 1 = nothing was changed; 3 = changed, but not finished.
set -euo pipefail
umask 077
cd /

PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
CORE=ddistro_custom_mod
APP_USER=dwemer
APP_HOME=/home/dwemer
# A browser must never open these. The paths are below the mod's folder.
PRIVATE_PATHS=(.git/HEAD AGENTS.md client/CMakeLists.txt docs/README.md tools/deploy.sh server/dwemer-mod.json
    server/config/config.inc.php server/bin/migrate.php server/core/entities server/composer.json server/vendor/autoload.php)

changed=0
say() { printf '[%s] %s\n' "$1" "$2"; }
fail() {
    say FAIL "$1"
    [ "$changed" = 1 ] || { say INFO "Nothing was changed."; exit 1; }
    say INFO "The mod's folder was changed. Deploy again after fixing the cause. Backups: /var/lib/dwemerdistro-custom-mods/backups/$id/"
    exit 3
}

# Runs Git as dwemer, without anybody's Git settings, hooks or passwords.
app_git() {
    runuser -u "$APP_USER" -- env -i PATH="$PATH" HOME="$APP_HOME" LANG=C.UTF-8 GIT_CONFIG_NOSYSTEM=1 \
        GIT_CONFIG_GLOBAL=/dev/null GIT_TERMINAL_PROMPT=0 git -c core.hooksPath=/dev/null -c protocol.file.allow=always "$@"
}

# Runs DwemerDistro's command and shows only its result lines; the others can hold database output.
core() {
    local out status=0
    out="$("$CORE" "$@" 2>&1)" || status=$?
    grep -E '^\[(OK|FAIL)\] [[:print:]]{1,300}$' <<< "$out" || true
    return "$status"
}

# Prints one field of what DwemerDistro knows about this mod, or nothing when it is not installed.
installed() {
    "$CORE" status "$id" --json 2>/dev/null | python3 -c '
import json, sys
try: document = json.load(sys.stdin)
except ValueError: sys.exit()
print(document.get("mods", [document])[0].get(sys.argv[1]) or "")' "$1" 2>/dev/null || true
}

[ "$(id -u)" -eq 0 ] && [ $# -eq 4 ] || { echo "Usage, as root: deploy.sh <mod id> <commit> <bundle> <sha256>"; exit 1; }
id=$1 commit=$2 bundle=$3 checksum=$4
[[ $id =~ ^[a-z][a-z0-9-]{1,30}[a-z0-9]$ && $id != *--* ]] || fail "The mod id is not valid."
[[ $commit =~ ^[0-9a-f]{40}$ && $checksum =~ ^[0-9a-f]{64}$ && -f $bundle ]] || fail "The commit or the bundle is not valid."
for tool in "$CORE" git python3 runuser ss; do
    command -v "$tool" >/dev/null || fail "$tool is missing. Is this DwemerDistro? If yes, click Update Distro and try again."
done
grep -q DWEMER_MOD_WS_PORT "$(command -v "$CORE")" || fail "This DwemerDistro is too old for the mod. Click Update Distro, then deploy again."
php_ver="$(runuser -u "$APP_USER" -- php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;' 2>/dev/null || true)"
[ "$(runuser -u "$APP_USER" -- php -r 'echo PHP_VERSION_ID >= 80400 ? 1 : 0;' 2>/dev/null || echo 0)" = 1 ] ||
    fail "This mod needs PHP 8.4 (Debian 13); this distro runs PHP ${php_ver:-unknown}. Run the Debian 13 upgrade in the Launcher's OS maintenance."

# 1. Take the commit out of the bundle into a private repository that only this mod uses.
work="$(mktemp -d /tmp/mod-deploy.XXXXXXXX)"
trap 'rm -rf -- "$work"' EXIT
cp -- "$bundle" "$work/source.bundle"
[ "$(sha256sum < "$work/source.bundle" | cut -d' ' -f1)" = "$checksum" ] || fail "The bundle changed on its way into WSL."
chown -R "$APP_USER:" "$work"
source=$APP_HOME/.local/share/kagrenac/$id/source.git
repository="$(installed repository)"
[ -z "$repository" ] || [ "$repository" = "$source" ] ||
    fail "This mod was installed from $repository. Push the commit there and update it in DwemerDistro, or remove the mod there first."
runuser -u "$APP_USER" -- mkdir -p "${source%/*}"
[ -d "$source" ] || app_git init --quiet --bare "$source"
app_git -C "$source" fetch --quiet --no-tags "$work/source.bundle" "+HEAD:refs/incoming" || fail "The bundle could not be read."
[ "$(app_git -C "$source" rev-parse refs/incoming)" = "$commit" ] || fail "The bundle does not hold commit $commit."
mapfile -t manifest < <(app_git -C "$source" show "$commit:server/dwemer-mod.json" | python3 -c '
import json, sys
m = json.load(sys.stdin)
print(m["id"]); print((m.get("branches") or {}).get("default", "main")); print(m["setup"]["config_path"]); print(m["schema_version"])')
[ "${manifest[0]:-}" = "$id" ] && [ ${#manifest[@]} -eq 4 ] || fail "server/dwemer-mod.json of that commit does not belong to $id."
[ "${manifest[3]}" = 1 ] || fail "This commit is a release (schema_version 2 in server/dwemer-mod.json). Deploy your main branch."
branch=${manifest[1]}
! app_git -C "$source" cat-file -e "$commit:server/${manifest[2]}" 2>/dev/null || fail "The commit holds the private config. Remove it first."
previous="$(installed commit)"
[ -z "$previous" ] || app_git -C "$source" merge-base --is-ancestor "$previous" "$commit" ||
    fail "The commit does not build on the installed one ($previous)."
app_git -C "$source" update-ref "refs/heads/$branch" "$commit"
app_git -C "$source" symbolic-ref HEAD "refs/heads/$branch"

# 2. Let DwemerDistro install or update. It closes the private folders to browsers before it places any file.
if [ -z "$repository" ]; then
    say INFO "Installing $id. The first time takes a few minutes."
    core install --local-source "$source" --expect-commit "$commit" || { [ -z "$(installed folder)" ] || changed=1; fail "The install did not finish."; }
fi
changed=1
if [ "$(installed commit)" != "$commit" ] || [ "$(installed state)" != ready ]; then
    say INFO "Updating $id."
    core update "$id" --expect-commit "$commit" || fail "The update did not finish."
fi

# 3. Check what a browser and the game see.
[ "$(installed state)" = ready ] && [ "$(installed commit)" = "$commit" ] || fail "DwemerDistro does not report $id as ready at $commit."
health="$(installed health_url)" dashboard="$(installed dashboard_url)"
ports="$(ss -Hltnp | awk '/"apache2"/ { n = split($4, a, ":"); print a[n] }' | sort -un)"
python3 - "$health" "$ports" "${PRIVATE_PATHS[@]}" <<'PY' || fail "The web check failed."
import json, sys, urllib.error, urllib.parse, urllib.request
health, ports, private = sys.argv[1], sys.argv[2].split(), sys.argv[3:]
opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
def get(url):
    try:
        with opener.open(url, timeout=10) as reply: return reply.status, reply.read(65536)
    except urllib.error.HTTPError as error: return error.code, b""
    except OSError: return 0, b""
address = urllib.parse.urlsplit(health)
folder = address.path.split("/server/")[0]
status, body = get(health)
problems = [] if status == 200 and json.loads(body).get("ok") is True else [f"{health} answered {status}, not ok."]
for port in ports:
    for path in private:
        url = f"http://127.0.0.1:{port}{folder}/{path}"
        status = get(url)[0]
        # Another site on this computer may not know the folder at all; the mod's own must refuse.
        if status != 403 and (int(port) == address.port or status not in (0, 404)):
            problems.append(f"{url} answered {status}, not 403.")
for problem in problems: print(f"[FAIL] {problem}")
sys.exit(1 if problems else 0)
PY
say OK "$id runs at $commit."
say OK "Dashboard: $dashboard"
