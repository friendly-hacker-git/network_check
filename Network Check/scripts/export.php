<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   PROTOCOL EXPORT ENDPOINT
   ============================================================================
   Called by the export buttons of the main page. Requires:
     - a valid login session
     - a valid CSRF token from the main page

   POST parameters:
     files[]   protocol ids ("ping/<slug>/<date>", "speedtest/<date>")
     mode      "full" | "error" | "outage"

   One selected protocol  -> downloaded as .txt
   More than one          -> downloaded as .zip (built without any PHP zip
                             extension; the files are stored uncompressed)
   ============================================================================ */

require __DIR__ . '/php-auth.php';
php_auth_guard();

require __DIR__ . '/lib.php';

function export_die($message, $code = 400) {
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    export_die('This endpoint only accepts POST.', 405);
}

if (empty($_SESSION['nc_csrf']) || !hash_equals($_SESSION['nc_csrf'], isset($_POST['csrf']) ? (string)$_POST['csrf'] : '')) {
    export_die('Invalid CSRF token.', 403);
}

$mode = isset($_POST['mode']) ? (string)$_POST['mode'] : 'full';
if (!in_array($mode, array('full', 'error', 'outage'), true)) {
    export_die('Unknown export mode.');
}

$files = isset($_POST['files']) && is_array($_POST['files']) ? $_POST['files'] : array();
if (count($files) === 0) {
    export_die('No protocol selected.');
}

/* Resolve every id and filter its lines. */
$entries = array();
foreach ($files as $id) {
    $path = nc_log_path((string)$id);
    if ($path === null) { continue; }
    $lines = nc_read_lines($path);
    $filtered = nc_filter_lines($lines, $mode);
    $entries[] = array(
        'id'    => (string)$id,
        'name'  => str_replace('/', '__', (string)$id) . ($mode === 'full' ? '.txt' : '-' . $mode . '.txt'),
        'lines' => $filtered,
        'empty' => count($filtered) === 0,
    );
}
if (count($entries) === 0) {
    export_die('No existing protocol among the selected ids.', 404);
}

$stamp = date('Y-m-d_His');

/* ----- single file: plain text download ----- */
if (count($entries) === 1) {
    $e = $entries[0];
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $e['name'] . '"');
    echo implode("\n", $e['lines']) . "\n";
    exit;
}

/* ----- multiple files: zip download ----- */
$zip = new nc_ZipWriter();
$readme = "Network Check protocol export\n"
    . "Export mode: " . $mode . "\n"
    . "Created: " . date('Y-m-d H:i:s') . "\n"
    . "Protocols: " . count($entries) . "\n"
    . "(Protocols without matching entries in this mode are listed as empty.)\n\n";
foreach ($entries as $e) {
    $readme .= ($e['empty'] ? '[no matching entries] ' : '[' . count($e['lines']) . ' entries] ') . $e['id'] . "\n";
    $zip->addFile($e['name'], implode("\n", $e['lines']) . "\n");
}
$zip->addFile('README.txt', $readme);

$data = $zip->finish();
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="network-check-protocols-' . $stamp . '.zip"');
header('Content-Length: ' . strlen($data));
echo $data;
