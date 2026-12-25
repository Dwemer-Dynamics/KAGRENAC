#!/usr/bin/env bash
# Starts, stops and checks this server's long-running processes:
#   notify-server      rings the game when a line is ready
#   worker-supervisor  runs the background jobs
#
# Usage: bin/services.sh start|stop|restart|status
# DwemerDistro runs it with start and stop. Starting twice is harmless. Output goes to ~/.example-mod-services/.
set -u

SERVER_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
RUN_DIR="$HOME/.example-mod-services"
SERVICES=(notify-server worker-supervisor)

mkdir -p "$RUN_DIR"
cd "$SERVER_DIR" || exit 1

# Prints the process id when the service runs. The id alone is not enough: another program may have it by now.
pid_of() {
    local pid
    pid="$(cat "$RUN_DIR/$1.pid" 2>/dev/null)" || return 1
    grep -qz "^$SERVER_DIR/bin/$1.php$" "/proc/$pid/cmdline" 2>/dev/null || return 1
    echo "$pid"
}

start_one() {
    local pid log="$RUN_DIR/$1.log"
    if pid="$(pid_of "$1")"; then
        echo "$1 is already running (pid $pid)"
        return 0
    fi
    # Keep one older log, so it never fills the disk.
    if [ -f "$log" ] && [ "$(stat -c %s "$log")" -gt 5000000 ]; then
        mv -f "$log" "$log.old"
    fi
    # Its own session, so closing the window that started it does not end it.
    setsid nohup php -d log_errors=1 -d error_log= "$SERVER_DIR/bin/$1.php" >>"$log" 2>&1 </dev/null &
    echo $! >"$RUN_DIR/$1.pid"
    sleep 1
    if pid="$(pid_of "$1")"; then
        echo "$1 started (pid $pid)"
    else
        echo "$1 did not start. Last lines of $log:"
        tail -n 10 "$log"
        return 1
    fi
}

stop_one() {
    local pid
    if ! pid="$(pid_of "$1")"; then
        echo "$1 is not running"
        rm -f "$RUN_DIR/$1.pid"
        return 0
    fi
    kill -TERM "$pid"
    for _ in $(seq 1 50); do
        kill -0 "$pid" 2>/dev/null || break
        sleep 0.2
    done
    kill -KILL "$pid" 2>/dev/null
    rm -f "$RUN_DIR/$1.pid"
    echo "$1 stopped"
}

result=0
case "${1:-}" in
    start) for name in "${SERVICES[@]}"; do start_one "$name" || result=1; done ;;
    stop) for name in "${SERVICES[@]}"; do stop_one "$name"; done ;;
    restart)
        for name in "${SERVICES[@]}"; do stop_one "$name"; done
        for name in "${SERVICES[@]}"; do start_one "$name" || result=1; done
        ;;
    status)
        for name in "${SERVICES[@]}"; do
            if pid="$(pid_of "$name")"; then
                echo "$name is running (pid $pid)"
            else
                echo "$name is stopped"
                result=1
            fi
        done
        ;;
    *)
        echo "Usage: bin/services.sh start|stop|restart|status"
        result=2
        ;;
esac
exit "$result"
