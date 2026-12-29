<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   PROTOCOL LIST + VIEWER ENDPOINT (JSON)
   ============================================================================
   Called by the main page.

     action=list              -> every available protocol file (newest first)
     action=view&id=...       -> the content of one protocol
                                 (id: "ping/<slug>/<date>" or "speedtest/<date>")
   ============================================================================ */

require __DIR__ . '/php-auth.php';
php_auth_guard();

require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');

function logs_json($ok, $payload) {
    echo json_encode(array_merge(array('ok' => $ok), $payload));
    exit;
}

$action = isset($_GET['action']) ? (string)$_GET['action'] : 'list';

if ($action === 'list') {
    $list = array();
    foreach (nc_list_logs() as $e) {
        $list[] = array(
            'id'    => $e['id'],
            'kind'  => $e['kind'],
            'name'  => $e['name'],
            'date'  => $e['date'],
            'lines' => $e['lines'],
            'size'  => $e['size'],
        );
    }
    logs_json(true, array('logs' => $list));
}

if ($action === 'view') {
    $id = isset($_GET['id']) ? (string)$_GET['id'] : '';
    $path = nc_log_path($id);
    if ($path === null) {
        http_response_code(404);
        logs_json(false, array('message' => 'Protocol not found.'));
    }
    $lines = nc_read_lines($path);
    $kind = strpos($id, 'speedtest/') === 0 ? 'speedtest' : 'ping';
    $stats = array('ok' => 0, 'bad' => 0, 'out' => 0, 'pause' => 0);
    if ($kind === 'ping') {
        foreach ($lines as $line) {
            $p = nc_parse_ping_line($line);
            if ($p === null) { continue; }
            if ($p['kind'] === 'pause') { $stats['pause']++; }
            elseif (isset($stats[$p['kind']])) { $stats[$p['kind']]++; }
        }
    }
    logs_json(true, array('id' => $id, 'kind' => $kind, 'lines' => $lines, 'stats' => $stats));
}

http_response_code(400);
logs_json(false, array('message' => 'Unknown action.'));
