<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   STATISTICS ENDPOINT (JSON)
   ============================================================================
   Called by the main page for the charts.

     target=<id>              ping series of one target (required for ping)
     range=all|30|7|1         time frame: all available / 30 / 7 / 1 days

   Returns per-day series (see lib.php: nc_ping_stats / nc_speedtest_stats).
   The ping protocols contain no times per line (their format is fixed),
   so the statistics are aggregated per day - exactly what the protocols
   can tell.
   ============================================================================ */

require __DIR__ . '/php-auth.php';
php_auth_guard();

require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');

function stats_json($ok, $payload) {
    echo json_encode(array_merge(array('ok' => $ok), $payload));
    exit;
}

$range = isset($_GET['range']) ? (string)$_GET['range'] : 'all';
$daysMap = array('1' => 1, '7' => 7, '30' => 30);
$daysBack = isset($daysMap[$range]) ? $daysMap[$range] : null;

$fromDay = '1970-01-01';
$toDay   = date('Y-m-d');
if ($daysBack !== null) {
    $fromDay = date('Y-m-d', time() - ($daysBack - 1) * 86400);
}

$cfg = nc_load_config();

/* ----- ping series for one target ----- */
$targetId = isset($_GET['target']) ? (string)$_GET['target'] : '';
if ($targetId !== '') {
    $target = null;
    foreach ($cfg['targets'] as $t) {
        if ($t['id'] === $targetId) { $target = $t; break; }
    }
    if ($target === null) {
        http_response_code(404);
        stats_json(false, array('message' => 'Target not found.'));
    }
    $slug = nc_slug($target['name'], $cfg);
    stats_json(true, array(
        'kind'    => 'ping',
        'target'  => array('id' => $target['id'], 'name' => $target['name'], 'target' => $target['target']),
        'range'   => $range,
        'series'  => nc_ping_stats($slug, $fromDay, $toDay),
    ));
}

/* ----- speedtest series (own chart) ----- */
stats_json(true, array(
    'kind'   => 'speedtest',
    'range'  => $range,
    'series' => nc_speedtest_stats($fromDay, $toDay),
));
