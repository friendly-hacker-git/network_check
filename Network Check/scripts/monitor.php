<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   NETWORK CHECK - BACKGROUND MONITOR
   ============================================================================
   Started by "start-server.sh" together with the web server. Every 20
   seconds it checks:

     - which ping target is due (interval since its last ping),
     - whether the target is inside a pause window (no pings there; the
       protocol gets the filler line "<--- Ping pause --->" ONCE per pause
       interval),
     - whether a configured speedtest time is due (Ookla CLI, if installed),
     - once per hour: delete protocols older than the retention setting.

   It needs NO root rights: ping, the speedtest CLI and ports above 1024
   work as a normal user.

   Manual / test runs:

       php scripts/monitor.php --once            one tick, then exit
       php scripts/monitor.php --once --simulate simulated results (no real
                                                   pings / speedtests - good
                                                   for filling protocols)
       php scripts/monitor.php --verbose         print every tick

   Options:
       --once       one tick, then exit (cron mode)
       --simulate   do not really ping / speedtest; write plausible results
       --run-now    ping every enabled target once NOW (ignores intervals)
       --verbose    print actions to the terminal
   ============================================================================ */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("This script can only be started from the command line.\n");
}

require __DIR__ . '/lib.php';

set_time_limit(0);
ignore_user_abort(true);

$once     = in_array('--once', $argv, true);
$simulate = in_array('--simulate', $argv, true);
$runNow   = in_array('--run-now', $argv, true);
$verbose  = in_array('--verbose', $argv, true);

nc_ensure_data();

echo "Network Check monitor started at " . date('Y-m-d H:i:s')
   . " (timezone: " . date_default_timezone_get() . ")\n";

$running = true;

/* Stop cleanly on Ctrl+C / kill when the pcntl extension is available. */
if (function_exists('pcntl_signal') && function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    $stop = function () use (&$running) { $running = false; };
    pcntl_signal(SIGTERM, $stop);
    pcntl_signal(SIGINT, $stop);
}

do {
    @touch(nc_heartbeat_file());

    try {
        $actions = nc_monitor_tick($simulate, $runNow);
        if ($verbose && count($actions) > 0) {
            foreach ($actions as $a) {
                echo date('Y-m-d H:i:s') . '  ' . $a . "\n";
            }
        }
    } catch (Throwable $e) {
        fwrite(STDERR, date('Y-m-d H:i:s') . ' monitor error: ' . $e->getMessage() . "\n");
    }

    if ($once) { break; }
    sleep(20);
} while ($running);

echo "Network Check monitor stopped at " . date('Y-m-d H:i:s') . "\n";

/* -------------------------------------------------------------------------- */

/* One monitor tick. Returns log lines for --verbose. */
function nc_monitor_tick($simulate, $runNow) {
    return nc_with_lock(function () use ($simulate, $runNow) {
        $actions = array();
        $cfg   = nc_load_config();
        $state = nc_load_state();
        $now   = time();

        /* ---------------- ping targets ---------------- */
        foreach ($cfg['targets'] as $i => $t) {
            if (empty($t['enabled'])) { continue; }
            $id = $t['id'];
            $last = isset($state['targets'][$id]['last_ping']) ? (int)$state['targets'][$id]['last_ping'] : 0;

            $due = $runNow || ($last === 0) || ($now - $last) >= (int)$t['interval'];
            if (!$due) { continue; }

            $slug = nc_slug($t['name'], $cfg);

            if (nc_in_pause($t['pauses'], $now)) {
                /* Inside a pause: NO ping. Write the filler line once per
                   pause interval, then remember that this pause is marked. */
                if (empty($state['targets'][$id]['pause_marked'])) {
                    nc_append_log(nc_ping_log_file($slug, $now), NC_PAUSE_LINE);
                    $state['targets'][$id]['pause_marked'] = true;
                    $actions[] = "pause started for '" . $t['name'] . "' (filler line written)";
                }
                /* last_ping moves on so no backlog builds up after the pause */
                $state['targets'][$id]['last_ping'] = $now;
                nc_save_state($state);
                continue;
            }

            if (!empty($state['targets'][$id]['pause_marked'])) {
                $state['targets'][$id]['pause_marked'] = false;
            }

            if ($simulate) {
                $result = nc_simulate_ping($t);
            } else {
                $result = nc_run_ping($t['target'], $cfg['ping_count']);
            }
            $kind = nc_classify($result, $cfg['slow_ms']);
            $line = nc_ping_line($result, $t['target'], $t['name'], $kind);
            nc_append_log(nc_ping_log_file($slug, $now), $line);

            $state['targets'][$id] = array(
                'last_ping' => $now,
                'pause_marked' => false,
                'last' => array(
                    'kind' => $kind,
                    'min'  => round($result['min'], 1),
                    'max'  => round($result['max'], 1),
                    'loss' => $result['loss'],
                    'sent' => $result['sent'],
                    'recv' => $result['recv'],
                    'ts'   => $now,
                ),
            );
            $actions[] = "ping '" . $t['name'] . "' -> " . $kind
                . " (loss " . $result['loss'] . "%, max " . $result['max'] . " ms)";
        }

        /* ---------------- speedtest ---------------- */
        if (!empty($cfg['speedtest']['enabled']) && count($cfg['speedtest']['entries']) > 0) {
            $stAvailable = $simulate || nc_speedtest_available();
            foreach ($cfg['speedtest']['entries'] as $e) {
                if (empty($e['enabled'])) { continue; }
                if (!in_array((int)date('N', $now), $e['days'], true)) { continue; }
                if (date('H:i', $now) !== $e['time']) { continue; }

                $key = $e['id'] . '-' . date('Y-m-d', $now);
                if (isset($state['speedtest_done'][$key])) { continue; }

                if (!$stAvailable) {
                    /* Tool not installed: the feature is skipped; the UI
                       shows the installation instructions. */
                    $state['speedtest_done'][$key] = 'skipped';
                    nc_save_state($state);
                    $actions[] = 'speedtest due but CLI is not installed - skipped';
                    continue;
                }

                $result = $simulate ? nc_simulate_speedtest() : nc_run_speedtest();
                nc_append_log(nc_speedtest_log_file($now), nc_speedtest_line($result));
                $state['speedtest_done'][$key] = !empty($result['ok']) ? 'ok' : 'failed';
                $actions[] = 'speedtest ' . (!empty($result['ok']) ? 'ok' : 'failed');
            }
            nc_save_state($state);
        }

        /* ---------------- retention (once per hour) ---------------- */
        $lastRetention = isset($state['retention_run']) ? (int)$state['retention_run'] : 0;
        if ($now - $lastRetention > 3600) {
            $deleted = nc_apply_retention($cfg['retention_days']);
            $state['retention_run'] = $now;

            /* speedtest markers only matter for today - drop the old ones */
            $today = date('Y-m-d', $now);
            foreach ($state['speedtest_done'] as $k => $v) {
                if (substr($k, -10) !== $today) { unset($state['speedtest_done'][$k]); }
            }

            nc_save_state($state);
            if ($deleted > 0) {
                $actions[] = 'retention: deleted ' . $deleted . ' old protocol file(s)';
            }
        }

        /* ---------------- daily report e-mail ---------------- */
        /* Sent once per day at the configured time (settings, "E-Mail"
           tab). The result is stored in the state: the dashboard shows a
           red banner as long as the last attempt failed. */
        if (!empty($cfg['email']['enabled']) && $cfg['email']['host'] !== '') {
            $mailKey = 'mail-' . date('Y-m-d', $now);
            $alreadySent = isset($state['email_done'][$mailKey]);
            if (!$alreadySent && date('H:i', $now) === $cfg['email']['daily_time']) {
                $mailErr = '';
                if (nc_send_daily_report($cfg, $now, $mailErr)) {
                    $state['email_done'][$mailKey] = 'ok';
                    unset($state['email_last_error']);
                    $actions[] = 'daily report e-mail sent to ' . $cfg['email']['recipient'];
                } else {
                    /* No "done" marker on failure: the tick retries during
                       the remaining seconds of the send minute. The error
                       stays in the state until a send succeeds. */
                    $state['email_last_error'] = $mailErr;
                    $actions[] = 'daily report e-mail FAILED: ' . $mailErr;
                }
                nc_save_state($state);
            }
        }

        return $actions;
    });
}

/* Plausible fake results for --simulate (no network traffic). */
function nc_simulate_ping($t) {
    $sent = 5;
    $roll = mt_rand(1, 100);
    $loss = 0;
    if ($roll > 92)      { $loss = 100; }
    elseif ($roll > 80)  { $loss = 20; }
    $recv = $sent - (int)round($sent * $loss / 100);
    $min = $loss === 100 ? 0.0 : (float)mt_rand(5, 80) / 10.0;
    $max = $loss === 100 ? 0.0 : $min + (float)mt_rand(1, 60) / 10.0;
    return array(
        'host' => nc_ping_host($t['target']), 'sent' => $sent, 'recv' => $recv,
        'lost' => $sent - $recv, 'loss' => $loss, 'min' => $min, 'max' => $max,
        'raw' => '', 'ok' => $loss < 100,
    );
}

function nc_simulate_speedtest() {
    return array(
        'ok' => true,
        'download' => (float)mt_rand(15000, 90000) / 100.0,
        'upload'   => (float)mt_rand(5000, 40000) / 100.0,
        'ping'     => (float)mt_rand(5, 40),
        'server'   => 'Simulated Server - Nowhere',
    );
}
