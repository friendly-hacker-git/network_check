#!/usr/bin/env bash
# Made with Open Code (AI) for the world
# Integration test for Network Check (run from the project root).
set -u
cd "$(dirname "$0")/.."
ROOT="$PWD"
PORT=8145
TMP=/tmp/opencode/nc-int
rm -rf "$TMP"; mkdir -p "$TMP"

cleanup_data() {
  rm -rf "$ROOT/data/logs" "$ROOT/data/monitor-config.json" "$ROOT/data/monitor-state.json" \
         "$ROOT/data/heartbeat" "$ROOT/data/monitor.log" "$ROOT/data/monitor.lock"
}
trap cleanup_data EXIT

echo "== 1. seed a test configuration =="
php -r '
putenv("NETWORK_CHECK_DATA=" . $argv[1]);
require "Network Check/scripts/lib.php";
$cfg = nc_default_config();
$cfg["targets"] = array(
  array("id" => "t-1", "name" => "Test NAS", "target" => "192.168.0.50", "interval" => 60, "enabled" => true, "pauses" => array()),
  array("id" => "t-2", "name" => "Test Printer", "target" => "https://printer.example.com", "interval" => 60, "enabled" => true,
        "pauses" => array(array("days" => array(1,2,3,4,5,6,7), "from" => "00:00", "to" => "23:59"))),
);
$cfg["speedtest"] = array("enabled" => true, "entries" => array(array("id" => "st-1", "days" => array(1,2,3,4,5,6,7), "time" => date("H:i"), "enabled" => true)));
nc_save_config($cfg);
echo "config written\n";
' "$ROOT/data"

echo "== 2. monitor tick 1 (simulate + run-now) =="
php "Network Check/scripts/monitor.php" --once --simulate --run-now --verbose

echo "== 3. monitor tick 2 (pause must NOT write a second filler / speedtest must not repeat) =="
php "Network Check/scripts/monitor.php" --once --simulate --run-now --verbose

echo "== 4. files produced =="
find data/logs -type f | sort

echo "== 5. ping log content (Test NAS) =="
cat "data/logs/ping/test-nas/$(date +%F).txt"

echo "== 6. pause filler count for Test Printer (must be exactly 1) =="
grep -c '^<--- Ping pause --->$' "data/logs/ping/test-printer/$(date +%F).txt"

echo "== 7. speedtest log (must contain exactly 1 result line) =="
cat "data/logs/speedtest/$(date +%F).txt"
