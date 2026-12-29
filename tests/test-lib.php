<?php
/* Made with Open Code (AI) for the world */
/* Unit tests for the Network Check core library. Run: php tests/test-lib.php */

/* Isolated data dir for this test run (set BEFORE requiring lib.php). */
$testData = sys_get_temp_dir() . '/nctest-' . bin2hex(random_bytes(4));
putenv('NETWORK_CHECK_DATA=' . $testData);

require __DIR__ . '/../Network Check/scripts/lib.php';

$passed = 0;
$failed = 0;
function check($name, $cond) {
    global $passed, $failed;
    if ($cond) { $passed++; echo "PASS  $name\n"; }
    else { $failed++; echo "FAIL  $name\n"; }
}

/* ---- 1. ping line format: EXACT, byte by byte ---- */
$ts = date('Y-m-d H:i:s');
$r = array('min' => 12.34, 'max' => 45.67, 'loss' => 0, 'lost' => 0, 'sent' => 5, 'recv' => 5, 'ok' => true);
$line = nc_ping_line($r, '192.168.0.1', 'NAS', 'ok');
$expected = $ts . ' |     Latency: Minimum = 12.3 ms, Maximum = 45.7 ms | Packet loss: [0% loss] lost = 0, sent = 5, received = 5 | Ping target = 192.168.0.1, NAS';
check('ok line matches the exact format (with timestamp)', $line === $expected);

$r2 = array('min' => 120.0, 'max' => 640.0, 'loss' => 20, 'lost' => 1, 'sent' => 5, 'recv' => 4, 'ok' => true);
$line2 = nc_ping_line($r2, 'example.com', 'Web-Server', 'bad');
$expected2 = $ts . ' | -   Latency: Minimum = 120.0 ms, Maximum = 640.0 ms | Packet loss: [20% loss] lost = 1, sent = 5, received = 4 | Ping target = example.com, Web-Server';
check('bad line matches the exact format', $line2 === $expected2);

$r3 = array('min' => 0.0, 'max' => 0.0, 'loss' => 100, 'lost' => 5, 'sent' => 5, 'recv' => 0, 'ok' => false);
$line3 = nc_ping_line($r3, '10.0.0.9', 'Drucker', 'out');
$expected3 = $ts . ' | !   Latency: Minimum = 99.99 ms, Maximum = 99.99 ms | Packet loss: [100% loss] lost = 5, sent = 5, received = 0 | Ping target = 10.0.0.9, Drucker';
check('outage line: 99.99 ms + exact format', $line3 === $expected3);

check('pause filler line is exact', NC_PAUSE_LINE === '<--- Ping pause --->');

/* ---- 2. round trip: parse the built lines back ---- */
$p = nc_parse_ping_line($line);
check('parse: kind ok', $p['kind'] === 'ok');
check('parse: timestamp', $p['ts'] === $ts);
check('parse: min/max', abs($p['min'] - 12.3) < 0.001 && abs($p['max'] - 45.7) < 0.001);
check('parse: counts', $p['sent'] === 5 && $p['recv'] === 5 && $p['lost'] === 0);
check('parse: target + name', $p['target'] === '192.168.0.1' && $p['name'] === 'NAS');

$p2 = nc_parse_ping_line($line2);
check('parse: kind bad', $p2['kind'] === 'bad');
check('parse: loss percent', $p2['loss'] === 20);

$p3 = nc_parse_ping_line($line3);
check('parse: kind out', $p3['kind'] === 'out');

$pp = nc_parse_ping_line(NC_PAUSE_LINE);
check('parse: pause line', $pp['kind'] === 'pause');
check('parse: unknown line is null', nc_parse_ping_line('some random output') === null);

/* alias containing a comma still parses (split at FIRST comma) */
$r4 = array('min' => 5.0, 'max' => 9.0, 'loss' => 0, 'lost' => 0, 'sent' => 5, 'recv' => 5, 'ok' => true);
$line4 = nc_ping_line($r4, '192.168.0.2', 'NAS, Keller', 'ok');
$p4 = nc_parse_ping_line($line4);
check('parse: comma in alias survives', $p4['target'] === '192.168.0.2' && $p4['name'] === 'NAS, Keller');

/* ---- 3. speedtest lines ---- */
$st = nc_speedtest_line(array('ok' => true, 'download' => 234.567, 'upload' => 45.234, 'ping' => 12.34, 'server' => 'ISP - Town'));
$stp = nc_parse_speedtest_line($st);
check('speedtest line parses back', $stp['kind'] === 'ok' && abs($stp['download'] - 234.57) < 0.01 && $stp['server'] === 'ISP - Town');
$ste = nc_speedtest_line(array('ok' => false, 'error' => 'no network'));
check('speedtest error line starts with "! "', strpos($ste, '! ') === 0);
$step_ = nc_parse_speedtest_line($ste);
check('speedtest error line parses', $step_['kind'] === 'error');

/* ---- 4. pause windows ---- */
$pauses = array(array('days' => array(1, 2, 3, 4, 5), 'from' => '22:00', 'to' => '06:00'));
/* Wednesday 23:30 -> inside the overnight pause */
check('pause: overnight 23:30 active', nc_in_pause($pauses, strtotime('2026-11-04 23:30')) === true);
/* Wednesday 03:00 -> still inside (after midnight) */
check('pause: overnight 03:00 active', nc_in_pause($pauses, strtotime('2026-11-04 03:00')) === true);
/* Wednesday 12:00 -> outside */
check('pause: midday not active', nc_in_pause($pauses, strtotime('2026-11-04 12:00')) === false);
/* Saturday 23:30 -> day not listed */
check('pause: Saturday not active', nc_in_pause($pauses, strtotime('2026-11-07 23:30')) === false);
/* End time itself is NOT part of the pause */
$pauses2 = array(array('days' => array(3), 'from' => '08:00', 'to' => '12:00'));
check('pause: end time excluded', nc_in_pause($pauses2, strtotime('2026-11-04 12:00')) === false);
check('pause: just before end active', nc_in_pause($pauses2, strtotime('2026-11-04 11:59')) === true);

/* ---- 5. classification ---- */
check('classify: 0% loss, fast = ok', nc_classify(array('loss' => 0, 'max' => 30), 200) === 'ok');
check('classify: 0% loss, slow = bad', nc_classify(array('loss' => 0, 'max' => 250), 200) === 'bad');
check('classify: partial loss = bad', nc_classify(array('loss' => 20, 'max' => 30), 200) === 'bad');
check('classify: 100% loss = out', nc_classify(array('loss' => 100, 'max' => 0), 200) === 'out');

/* ---- 6. host extraction ---- */
check('host: plain IP', nc_ping_host('192.168.0.1') === '192.168.0.1');
check('host: hostname', nc_ping_host('example.com') === 'example.com');
check('host: URL with scheme', nc_ping_host('https://example.com/path') === 'example.com');
check('host: URL without scheme', nc_ping_host('example.com/page') === 'example.com');

/* ---- 7. slug + file paths ---- */
$cfg = nc_default_config();
$cfg['targets'] = array(
    array('id' => 't-1', 'name' => 'NAS Erdgeschoss', 'target' => '192.168.0.1', 'interval' => 60, 'pauses' => array(), 'enabled' => true),
    array('id' => 't-2', 'name' => 'NAS Erdgeschoss!', 'target' => '192.168.0.2', 'interval' => 60, 'pauses' => array(), 'enabled' => true),
);
check('slug: lowercase + dashes', nc_slug('NAS Erdgeschoss', $cfg) === 'nas-erdgeschoss');
check('slug: unique for near-duplicates', nc_slug('NAS Erdgeschoss!', $cfg) === 'nas-erdgeschoss-2');

/* ---- 8. config cleaning (write + read back = the real cleaning path) ---- */
$cfg2 = nc_default_config();
$cfg2['targets'] = array(
    array('name' => 'X', 'target' => '1.2.3.4', 'interval' => 5, 'pauses' => array(array('days' => array(9), 'from' => '1:00', 'to' => '2:00'))),
);
$cfg2['retention_days'] = 0;
$cfg2['ping_count'] = 999;
nc_save_config($cfg2);
$clean = nc_load_config();
check('clean: interval min 10', $clean['targets'][0]['interval'] === 10);
check('clean: retention min 1', $clean['retention_days'] === 1);
check('clean: ping_count max 50', $clean['ping_count'] === 50);
check('clean: invalid pause dropped', count($clean['targets'][0]['pauses']) === 0);
check('clean: e-mail interval is 1 day', nc_email_interval_days() === 1);
check('clean: retention never below e-mail interval', nc_clean_retention_days(0) === 1);
check('clean: retention keeps valid value', nc_clean_retention_days(30) === 30);
check('clean: retention upper bound', nc_clean_retention_days(99999) === 3650);

/* ---- 9. filter modes ---- */
$sample = array($line, $line2, $line3, NC_PAUSE_LINE, $ste);
check('filter: full keeps everything', count(nc_filter_lines($sample, 'full')) === 5);
$fErr = nc_filter_lines($sample, 'error');
check('filter: error = bad + out + speedtest-error', count($fErr) === 3 && in_array($line2, $fErr, true) && in_array($line3, $fErr, true) && in_array($ste, $fErr, true));
$fOut = nc_filter_lines($sample, 'outage');
check('filter: outage = 100%% lines only', count($fOut) === 2 && in_array($line3, $fOut, true) && in_array($ste, $fOut, true));

/* ---- 10. zip writer produces a valid zip ---- */
$zip = new nc_ZipWriter();
$zip->addFile('a/ping.txt', "line1\nline2\n");
$zip->addFile('b speed.txt', "x");
$blob = $zip->finish();
$tmp = tempnam(sys_get_temp_dir(), 'nczip') . '.zip';
file_put_contents($tmp, $blob);
$zipData = shell_exec('python3 -c ' . escapeshellarg(
    'import zipfile,sys; z=zipfile.ZipFile(sys.argv[1]); print("OK" if z.testzip() is None else "BAD"); print(",".join(z.namelist())); print(z.read("a/ping.txt").decode())'
    . ' ') . ' ' . escapeshellarg($tmp));
check('zip: valid structure (python check)', strpos($zipData, 'OK') === 0);
check('zip: both entries inside', strpos($zipData, 'a/ping.txt,b speed.txt') !== false);
check('zip: content readable', strpos($zipData, 'line1') !== false);
unlink($tmp);

/* ---- 11. day range ---- */
$range = nc_day_range('2026-11-01', '2026-11-04');
check('day range: 4 days', count($range) === 4 && $range[0] === '2026-11-01' && $range[3] === '2026-11-04');
check('day range: invalid is empty', count(nc_day_range('2026-11-04', '2026-11-01')) === 0);

echo "\nResult: $passed passed, $failed failed\n";
exit($failed > 0 ? 1 : 0);
