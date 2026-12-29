<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   LIVE STATUS ENDPOINT (JSON)
   ============================================================================
   Called by the main page (every 8 seconds). Returns the current state of
   every ping target from the monitor state file, plus whether the Ookla
   Speedtest CLI is installed.
   ============================================================================ */

require __DIR__ . '/php-auth.php';
php_auth_guard();

require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');

$cfg   = nc_load_config();
$state = nc_load_state();
$now   = time();

$targets = array();
foreach ($cfg['targets'] as $t) {
    $id = $t['id'];
    $last = isset($state['targets'][$id]['last']) ? $state['targets'][$id]['last'] : null;
    $inPause = nc_in_pause($t['pauses'], $now);
    $entry = array(
        'id'       => $id,
        'name'     => $t['name'],
        'target'   => $t['target'],
        'interval' => (int)$t['interval'],
        'enabled'  => !empty($t['enabled']),
        'inPause'  => $inPause,
        'last'     => null,
    );
    if (is_array($last)) {
        $last['ago'] = $now - (int)$last['ts'];
        $last['when'] = date('H:i:s', (int)$last['ts']);
        $entry['last'] = $last;
    }
    $targets[] = $entry;
}

$heartbeatOk = false;
if (is_file(nc_heartbeat_file())) {
    $heartbeatOk = (time() - filemtime(nc_heartbeat_file())) < 90;
}

/* 24h streak warnings for the dashboard banners (red: dead, yellow: weak). */
$warnings = nc_streak_warnings($cfg, 24);

/* Daily e-mail state: a persistent error shows a red banner until the
   next successful send fixes it. */
$emailError = isset($state['email_last_error']) ? (string)$state['email_last_error'] : '';
$emailToday = '';
foreach (isset($state['email_done']) ? $state['email_done'] : array() as $k => $v) {
    if (substr((string)$k, -10) === date('Y-m-d', $now)) { $emailToday = (string)$v; break; }
}

echo json_encode(array(
    'ok'          => true,
    'time'        => date('Y-m-d H:i:s', $now),
    'monitor'     => $heartbeatOk,
    'speedtest'   => nc_speedtest_available(),
    'retentionDays' => (int)$cfg['retention_days'],
    'targets'     => $targets,
    'warnings'    => $warnings,
    'emailEnabled'  => !empty($cfg['email']['enabled']),
    'emailError'    => $emailError,
    'emailToday'    => $emailToday,
));
