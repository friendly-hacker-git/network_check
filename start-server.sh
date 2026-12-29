#!/usr/bin/env bash
# Made with Open Code (AI) for the world
# ============================================================================
#  NETWORK CHECK - START SCRIPT
# ============================================================================
#  Start the web UI and the background monitor with ONE command:
#
#      ./start-server.sh
#
#  No root rights are needed: pings, the Ookla Speedtest CLI and network
#  ports above 1024 all work as a normal user. (Only ports below 1024
#  would need root.)
#
#  The network port lives in
#      Network Check/settings/server-config.php
#  and is managed in the settings page ("Server" tab). The supervisor below
#  watches for data/restart-request and restarts ONLY the web server on the
#  newly saved port; the background monitor keeps running.
#
#  The default port is 8087. The web UI is password protected, but should
#  still only run on a trusted home network / behind a firewall.
# ============================================================================

# ---------------------------------------------------------------------------
#  DEFAULTS - the saved port from the settings page wins.
# ---------------------------------------------------------------------------

DEFAULT_PORT=8087
HOST="0.0.0.0"

# Optional one-time override for local testing, e.g.:
#     NETWORK_CHECK_PORT=8098 ./start-server.sh
ENV_PORT="${NETWORK_CHECK_PORT:-}"

# ---------------------------------------------------------------------------
#  Nothing below normally needs to be changed.
# ---------------------------------------------------------------------------

PHP_BIN="php"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="$SCRIPT_DIR/Network Check"
DATA_DIR="$SCRIPT_DIR/data"
ROUTER="$SCRIPT_DIR/router.php"
CONFIG_FILE="$APP_DIR/settings/server-config.php"
RESTART_FILE="$DATA_DIR/restart-request"

read_config_port() {
    local port
    port="$("$PHP_BIN" -r '
        $file = $argv[1];
        $SERVER_PORT = 8087;
        if (is_file($file)) { include $file; }
        $port = (int)$SERVER_PORT;
        if ($port < 1 || $port > 65535) { $port = 8087; }
        echo $port;
    ' "$CONFIG_FILE" 2>/dev/null)"
    if [ -z "$port" ]; then
        port="$DEFAULT_PORT"
    fi
    echo "$port"
}

valid_port() {
    case "$1" in
        ''|*[!0-9]*) return 1 ;;
    esac
    [ "$1" -ge 1 ] && [ "$1" -le 65535 ]
}

if ! command -v "$PHP_BIN" >/dev/null 2>&1; then
    echo "ERROR: PHP was not found. Install PHP 7.4 or newer (php-cli)."
    exit 1
fi

if [ ! -f "$APP_DIR/index.php" ]; then
    echo "ERROR: Could not find $APP_DIR/index.php"
    exit 1
fi

if [ ! -f "$ROUTER" ]; then
    echo "ERROR: Could not find $ROUTER"
    exit 1
fi

if [ -n "$ENV_PORT" ] && valid_port "$ENV_PORT"; then
    PORT="$ENV_PORT"
else
    PORT="$(read_config_port)"
fi

if ! valid_port "$PORT"; then
    PORT="$DEFAULT_PORT"
fi

# Data files are private (router.php and .htaccess block /data/).
mkdir -p "$DATA_DIR"
chmod 700 "$DATA_DIR" 2>/dev/null
umask 0077

# A stale restart request must not trigger a restart at startup.
rm -f "$RESTART_FILE"

echo "============================================================"
echo " Network Check"
echo " Web UI:    http://<this-machine>:$PORT/"
echo " Local:     http://127.0.0.1:$PORT/"
echo " Port:      $PORT  (Settings -> Server)"
echo " Data:      $DATA_DIR (logs + configuration)"
echo " Root:      not required"
echo "============================================================"

# Start the background monitor ONCE (pings every configured interval,
# speedtests at the configured times, retention cleanup once per hour).
"$PHP_BIN" "$APP_DIR/scripts/monitor.php" >> "$DATA_DIR/monitor.log" 2>&1 &
MONITOR_PID=$!

SERVER_PID=""

cleanup() {
    if [ -n "${SERVER_PID:-}" ] && kill -0 "$SERVER_PID" 2>/dev/null; then
        kill "$SERVER_PID" 2>/dev/null
        wait "$SERVER_PID" 2>/dev/null
    fi
    if [ -n "${MONITOR_PID:-}" ] && kill -0 "$MONITOR_PID" 2>/dev/null; then
        kill "$MONITOR_PID" 2>/dev/null
        wait "$MONITOR_PID" 2>/dev/null
    fi
}
trap cleanup EXIT
trap 'exit 0' INT TERM

# The built-in PHP server serves the whole project folder (shared
# "systemdata" + the app). router.php blocks the private "data" folder.
# The root index.html redirects to the "Network Check" app.
while true; do
    if [ "$PORT" -lt 1024 ] && [ "$(id -u)" -ne 0 ]; then
        echo "ERROR: Port $PORT needs root. Choose a port >= 1024 in"
        echo "       Settings -> Server (or run this script with sudo)."
        exit 1
    fi

    RESTARTING=0
    "$PHP_BIN" -S "$HOST:$PORT" -t "$SCRIPT_DIR" "$ROUTER" &
    SERVER_PID=$!

    # Watch the server. A restart request changes only the web server.
    while kill -0 "$SERVER_PID" 2>/dev/null; do
        if [ -f "$RESTART_FILE" ]; then
            rm -f "$RESTART_FILE"
            NEW_PORT="$(read_config_port)"
            if ! valid_port "$NEW_PORT"; then
                NEW_PORT="$PORT"
            fi

            kill "$SERVER_PID" 2>/dev/null
            wait "$SERVER_PID" 2>/dev/null

            echo "Restarting web server: port $PORT -> $NEW_PORT"
            PORT="$NEW_PORT"
            RESTARTING=1
            break
        fi
        sleep 1
    done

    # A restart request continues the loop; an unexpected server stop ends it.
    if [ "$RESTARTING" -eq 1 ]; then
        continue
    fi
    break
done

wait "$SERVER_PID" 2>/dev/null
