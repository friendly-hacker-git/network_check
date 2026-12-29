#!/usr/bin/env bash
# Made with Open Code (AI) for the world
# Full, self-contained web test: seeds demo data, runs monitor ticks,
# starts the web server and checks every endpoint + export. Cleans the
# data folder up again at the end. Run from anywhere: bash tests/web-test.sh
set -u
cd "$(dirname "$0")/.."
ROOT="$PWD"
PORT=8145
TMP=/tmp/opencode/nc-web
rm -rf "$TMP"; mkdir -p "$TMP"

cleanup_data() {
  rm -rf "$ROOT/data/logs" "$ROOT/data/monitor-config.json" "$ROOT/data/monitor-state.json" \
         "$ROOT/data/heartbeat" "$ROOT/data/monitor.log" "$ROOT/data/restart-request" "$ROOT/data/monitor.lock"
}

echo "== seed demo configuration + history =="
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
for ($d = 5; $d >= 1; $d--) {
    $ts = time() - $d * 86400;
    $day = date("Y-m-d", $ts);
    foreach (array("test-nas", "test-printer") as $slug) {
        $lines = array();
        for ($i = 0; $i < 24; $i++) {
            $roll = mt_rand(1, 100);
            $kind = $roll > 95 ? "out" : ($roll > 85 ? "bad" : "ok");
            $min = mt_rand(10, 400) / 10; $max = $min + mt_rand(5, 250) / 10;
            if ($kind === "out") { $min = 0; $max = 0; }
            $loss = $kind === "out" ? 100 : ($kind === "bad" ? 20 : 0);
            $recv = $kind === "out" ? 0 : ($kind === "bad" ? 4 : 5);
            $r = array("min"=>$min,"max"=>$max,"loss"=>$loss,"lost"=>5-$recv,"sent"=>5,"recv"=>$recv);
            $lines[] = nc_ping_line($r, $slug === "test-nas" ? "192.168.0.50" : "printer.example.com",
                                    $slug === "test-nas" ? "Test NAS" : "Test Printer", $kind);
        }
        @mkdir("data/logs/ping/$slug", 0777, true);
        file_put_contents("data/logs/ping/$slug/$day.txt", implode("\n", $lines) . "\n");
    }
    $st = array();
    for ($i = 0; $i < 2; $i++) {
        $st[] = nc_speedtest_line(array("ok"=>true,"download"=>mt_rand(20000,80000)/100,"upload"=>mt_rand(5000,30000)/100,"ping"=>mt_rand(8,30),"server"=>"Fake ISP - Town"));
    }
    if ($d === 2) { $st[] = nc_speedtest_line(array("ok"=>false,"error"=>"connection timeout")); }
    @mkdir("data/logs/speedtest", 0777, true);
    file_put_contents("data/logs/speedtest/$day.txt", implode("\n", $st) . "\n");
}
echo "seeded\n";
' "$ROOT/data" || exit 1

php "Network Check/scripts/monitor.php" --once --simulate --run-now >/dev/null 2>&1
php "Network Check/scripts/monitor.php" --once --simulate --run-now >/dev/null 2>&1

# Robustness: if the seed landed exactly on a minute boundary, the
# speedtest entry minute may already be over - re-seed the time and tick
# once more (max one retry, keeps the test deterministic).
if [ ! -f "$ROOT/data/logs/speedtest/$(date +%F).txt" ]; then
  php -r '
  putenv("NETWORK_CHECK_DATA=" . $argv[1]);
  require "Network Check/scripts/lib.php";
  $cfg = nc_load_config();
  if (count($cfg["speedtest"]["entries"]) > 0) {
      $cfg["speedtest"]["entries"][0]["time"] = date("H:i");
      nc_save_config($cfg);
  }
  ' "$ROOT/data" 2>/dev/null
  php "Network Check/scripts/monitor.php" --once --simulate --run-now >/dev/null 2>&1
fi

echo "== start web server (router) =="
php -S 127.0.0.1:$PORT -t "$ROOT" "$ROOT/router.php" >/dev/null 2>&1 &
SRV=$!
sleep 1

cleanup() { kill $SRV 2>/dev/null; cleanup_data; }
trap cleanup EXIT

BASE="http://127.0.0.1:$PORT"
JAR="$TMP/cookies.txt"
TODAY=$(date +%F)
FAIL=0

say()  { echo "-- $1"; }
ok()   { echo "PASS  $1"; }
bad()  { echo "FAIL  $1"; FAIL=1; }

say "root redirect"
code=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/")
[ "$code" = "200" ] && ok "root 200" || bad "root: $code"

say "data blocked"
code=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/data/monitor-config.json")
[ "$code" = "403" ] && ok "data/ 403" || bad "data/: $code"

say "app redirects to login when not logged in"
code=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/Network%20Check/")
[ "$code" = "302" ] && ok "app 302" || bad "app: $code"

say "login page"
code=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/Network%20Check/scripts/login.php")
[ "$code" = "200" ] && ok "login 200" || bad "login: $code"

say "wrong password"
curl -s -c "$JAR" -d "user=admin&pass=wrong" "$BASE/Network%20Check/scripts/login.php" -o /dev/null
page=$(curl -s -b "$JAR" -o /dev/null -w "%{http_code}" "$BASE/Network%20Check/")
[ "$page" = "302" ] && ok "wrong password rejected" || bad "wrong password accepted: $page"

say "login"
curl -s -c "$JAR" -d "user=admin&pass=admin" "$BASE/Network%20Check/scripts/login.php" -o /dev/null
code=$(curl -s -b "$JAR" -o /dev/null -w "%{http_code}" "$BASE/Network%20Check/")
[ "$code" = "200" ] && ok "login works" || bad "login failed: $code"

say "main page contains all sections"
html=$(curl -s -b "$JAR" "$BASE/Network%20Check/")
for marker in "status-cards" "chart-ping-latency" "chart-ping-loss" "chart-speedtest" "logs-list" "export-form" "log-viewer"; do
  echo "$html" | grep -q "id=\"$marker\"" && ok "page has #$marker" || bad "missing #$marker"
done
echo "$html" | grep -q "Ookla" && ok "speedtest install help present (CLI missing here)" || bad "no install help"

say "status endpoint"
st=$(curl -s -b "$JAR" "$BASE/Network%20Check/scripts/status.php")
echo "$st" | grep -q '"ok":true' && ok "status ok" || bad "status: $st"
echo "$st" | grep -q '"Test NAS"' && ok "status lists Test NAS" || bad "status targets"
echo "$st" | grep -q '"inPause":true' && ok "printer in pause" || bad "pause state"

say "logs list"
ll=$(curl -s -b "$JAR" "$BASE/Network%20Check/scripts/logs-api.php?action=list")
n=$(echo "$ll" | php -r '$d=json_decode(stream_get_contents(STDIN),true); echo count($d["logs"]);')
[ "$n" -ge 12 ] && ok "logs list has $n entries" || bad "logs list: $n"
echo "$ll" | grep -q "speedtest..$TODAY" && ok "speedtest log listed" || bad "speedtest log missing"

say "log view + stats"
lv=$(curl -s -b "$JAR" "$BASE/Network%20Check/scripts/logs-api.php?action=view&id=ping/test-nas/$TODAY")
echo "$lv" | php -r '$d=json_decode(stream_get_contents(STDIN),true); if(!$d["ok"]){exit(1);} $s=$d["stats"]; exit($s["ok"]>=2 && $s["pause"]==0 ? 0 : 1);' \
  && ok "view returns lines + stats" || bad "view failed"
lv2=$(curl -s -b "$JAR" "$BASE/Network%20Check/scripts/logs-api.php?action=view&id=ping/test-printer/$TODAY")
echo "$lv2" | grep -q '"pause":1' && ok "pause counted in stats" || bad "pause stats"

say "bad id rejected"
code=$(curl -s -b "$JAR" -o /dev/null -w "%{http_code}" "$BASE/Network%20Check/scripts/logs-api.php?action=view&id=../../secrets")
[ "$code" = "404" ] && ok "path traversal blocked" || bad "traversal: $code"

say "stats endpoint (ping)"
sp=$(curl -s -b "$JAR" "$BASE/Network%20Check/scripts/stats.php?target=t-1&range=all")
echo "$sp" | php -r '$d=json_decode(stream_get_contents(STDIN),true); exit($d["ok"] && count($d["series"])===6 ? 0 : 1);' \
  && ok "ping series: 6 days" || bad "ping series"

say "stats endpoint (speedtest, range 7)"
ss=$(curl -s -b "$JAR" "$BASE/Network%20Check/scripts/stats.php?range=7")
echo "$ss" | php -r '$d=json_decode(stream_get_contents(STDIN),true); $errs=0; foreach($d["series"] as $s){ if($s["errors"]>0){$errs+=$s["errors"];} } exit($d["ok"] && count($d["series"])===6 && $errs===1 ? 0 : 1);' \
  && ok "speedtest series + error counted" || bad "speedtest series"

say "export without CSRF is rejected"
code=$(curl -s -b "$JAR" -o /dev/null -w "%{http_code}" -d "files[]=ping/test-nas/$TODAY&mode=full" "$BASE/Network%20Check/scripts/export.php")
[ "$code" = "403" ] && ok "CSRF enforced" || bad "CSRF missing: $code"

say "export single file as txt"
CSRF=$(curl -s -b "$JAR" "$BASE/Network%20Check/" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
curl -s -b "$JAR" -d "csrf=$CSRF&mode=full&files[]=ping/test-nas/$TODAY" "$BASE/Network%20Check/scripts/export.php" -o "$TMP/single.txt" -D "$TMP/h1.txt"
grep -qi 'attachment; filename="ping__test-nas__'"$TODAY"'.txt"' "$TMP/h1.txt" && ok "txt download header" || bad "txt header"
grep -q ' |     Latency:' "$TMP/single.txt" && ok "txt contains full protocol" || bad "txt content"

say "export multiple as zip (error mode)"
curl -s -b "$JAR" -d "csrf=$CSRF&mode=error&files[]=ping/test-nas/$TODAY&files[]=ping/test-nas/$(date -d '-2 days' +%F)&files[]=speedtest/$TODAY" \
  "$BASE/Network%20Check/scripts/export.php" -o "$TMP/multi.zip" -D "$TMP/h2.txt"
grep -qi 'application/zip' "$TMP/h2.txt" && ok "zip content type" || bad "zip type"
python3 - "$TMP/multi.zip" <<'EOF' && ok "zip valid + only error lines" || bad "zip content"
import sys, zipfile
z = zipfile.ZipFile(sys.argv[1])
assert z.testzip() is None
names = z.namelist()
assert "README.txt" in names, names
# ping/test-nas/TODAY has no error lines -> empty file; the -2 day file must contain only '-   ' lines
import re
for n in names:
    if n.endswith(".txt") and "error" in n:
        for line in z.read(n).decode().splitlines():
            if line:
                assert " | -   Latency" in line or " | !   Latency" in line or " | ! " in line or line.startswith(("-   ", "!   ", "! ")), (n, line)
print("zip ok:", len(names), "entries")
EOF

say "export outage mode (only 100% lines)"
curl -s -b "$JAR" -d "csrf=$CSRF&mode=outage&files[]=ping/test-printer/$(date -d '-3 days' +%F)" \
  "$BASE/Network%20Check/scripts/export.php" -o "$TMP/outage.txt"
python3 - "$TMP/outage.txt" <<'EOF' && ok "outage file only '!   ' lines" || bad "outage content"
import sys
lines = [l for l in open(sys.argv[1]).read().splitlines() if l]
assert lines and all("!   Latency" in l for l in lines), lines[:2]
print(len(lines), "outage lines")
EOF

echo ""
if [ $FAIL = 0 ]; then echo "ALL WEB TESTS PASSED"; else echo "SOME TESTS FAILED"; fi
exit $FAIL
