<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   NETWORK CHECK - SHARED LIBRARY
   ============================================================================
   Used by the web UI (index.php, settings) and by the background monitor
   (scripts/monitor.php). Contains:

     - where the data files live (project root / data/)
     - loading and saving the monitor configuration (targets, speedtest
       schedule, retention) with a file lock
     - pause windows ("no ping" exceptions per target)
     - running pings and parsing the results
     - writing the ping protocols (one file per target per day) in the
       EXACT line format defined for this project
     - running the Ookla Speedtest CLI and writing its own protocol
     - parsing the protocols back into numbers for the statistics
     - listing / reading / filtering the protocols for the export
     - a tiny ZIP writer (no PHP extension needed)

   Ping protocol line format (fixed, spaces matter):
     ok:      "    Latency: Minimum = X ms, Maximum = Y ms | Packet loss: [N% loss] lost = A, sent = B, received = C | Ping target = <target>, <name>"
     bad:     same line, but starting with "-   "
     outage:  same line, but starting with "!   "
   Pause filler line (once per pause interval):
     "<--- Ping pause --->"
   ============================================================================ */

/* ------------------------------------------------------------------ */
/*  Time zone                                                          */
/* ------------------------------------------------------------------ */
/*  Ping times and protocols must match the clock of the Linux machine, */
/*  so the system time zone wins over a PHP default of "UTC". Override */
/*  with the environment variable NETWORK_CHECK_TZ (e.g. Europe/Berlin). */

function nc_timezone_init() {
    $candidates = array();

    $env = getenv('NETWORK_CHECK_TZ');
    if (is_string($env) && $env !== '') {
        $candidates[] = $env;
    }

    $system = @file_get_contents('/etc/timezone');
    if (is_string($system) && trim($system) !== '') {
        $candidates[] = trim($system);
    }

    $local = @readlink('/etc/localtime');
    if (is_string($local) && preg_match('#zoneinfo/(.+)$#', $local, $m)) {
        $candidates[] = $m[1];
    }

    $valid = timezone_identifiers_list();
    foreach ($candidates as $tz) {
        if (in_array($tz, $valid, true)) {
            date_default_timezone_set($tz);
            return;
        }
    }
}

nc_timezone_init();

/* How long a missed ping/speedtest may still run after restart. */
define('NC_GRACE_SECONDS', 600);

/* ------------------------------------------------------------------ */
/*  Paths                                                              */
/* ------------------------------------------------------------------ */

function nc_data_dir() {
    /* scripts/ -> app folder -> project root -> data/
       The environment variable NETWORK_CHECK_DATA can point the tests (or a
       second instance) to a different data folder. */
    $override = getenv('NETWORK_CHECK_DATA');
    if (is_string($override) && $override !== '') {
        return rtrim($override, '/');
    }
    return dirname(__DIR__, 2) . '/data';
}
function nc_logs_dir() {
    return nc_data_dir() . '/logs';
}
function nc_ping_logs_dir() {
    return nc_logs_dir() . '/ping';
}
function nc_speedtest_logs_dir() {
    return nc_logs_dir() . '/speedtest';
}
function nc_config_file() {
    return nc_data_dir() . '/monitor-config.json';
}
function nc_state_file() {
    return nc_data_dir() . '/monitor-state.json';
}
function nc_lock_file() {
    return nc_data_dir() . '/monitor.lock';
}
function nc_heartbeat_file() {
    return nc_data_dir() . '/heartbeat';
}

/* Creates the data folder structure on first use. */
function nc_ensure_data() {
    foreach (array(nc_data_dir(), nc_ping_logs_dir(), nc_speedtest_logs_dir()) as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
    }
}

/* Small helper: write JSON atomically (temp file + rename). */
function nc_write_json($path, $value) {
    $json = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) { return false; }
    $tmp = $path . '.tmp';
    $ok = @file_put_contents($tmp, $json . "\n", LOCK_EX);
    if ($ok === false) { return false; }
    @chmod($tmp, 0600);
    return @rename($tmp, $path);
}

/* Runs a callback while holding the shared monitor lock. */
function nc_with_lock($callback) {
    nc_ensure_data();
    $fh = @fopen(nc_lock_file(), 'c');
    if (!$fh) {
        throw new RuntimeException('Cannot open the monitor lock file.');
    }
    @chmod(nc_lock_file(), 0600);
    @flock($fh, LOCK_EX);
    try {
        return $callback();
    } finally {
        @flock($fh, LOCK_UN);
        @fclose($fh);
    }
}

/* ------------------------------------------------------------------ */
/*  Configuration (targets + speedtest + retention)                    */
/* ------------------------------------------------------------------ */
/*  Stored as JSON in data/monitor-config.json, written by the settings
    page ("Targets" / "Speedtest" / "Server" tabs). */

/* The report e-mail is sent once per day (interval = 1 day). Protocols are
   deleted after retention_days, so the e-mail interval must NEVER be longer
   than the protocol retention. Keeping the retention at >= this interval
   guarantees that every report still finds the protocols it refers to.
   Should the sending interval ever become configurable, raise this value and
   the retention clamp below will follow automatically. */
if (!defined('NC_EMAIL_INTERVAL_DAYS')) {
    define('NC_EMAIL_INTERVAL_DAYS', 1);
}

function nc_email_interval_days() {
    return NC_EMAIL_INTERVAL_DAYS;
}

/* Clamp the protocol retention and make sure it never drops below the
   e-mail interval. Used in BOTH the loader and the settings save handler so
   a too-short retention is corrected automatically and cannot be entered. */
function nc_clean_retention_days($days) {
    $days = (int)$days;
    if ($days < 1)    { $days = 1; }
    if ($days > 3650) { $days = 3650; }
    return max($days, nc_email_interval_days());
}

function nc_default_config() {
    return array(
        'targets'   => array(),
        'speedtest' => array('enabled' => true, 'entries' => array()),
        'retention_days' => 90,
        'slow_ms'   => 200,
        'ping_count' => 5,
        'email'     => array(
            'enabled'     => false,
            'host'        => '',
            'port'        => 587,
            'encryption'  => 'auto',   /* auto | ssl | starttls | none */
            'user'        => '',
            'pass'        => '',
            'from'        => '',
            'recipient'   => '',
            'subject'     => 'Network Check report',
            'daily_time'  => '20:00',
        ),
    );
}

/* Cleans and returns the e-mail part of the configuration. */
function nc_clean_email($e) {
    $d = nc_default_config();
    $mail = $d['email'];
    if (!is_array($e)) { return $mail; }
    foreach (array('host', 'user', 'pass', 'from', 'recipient', 'subject') as $k) {
        if (isset($e[$k])) { $mail[$k] = trim((string)$e[$k]); }
    }
    if (isset($e['port'])) {
        $p = (int)$e['port'];
        $mail['port'] = ($p >= 1 && $p <= 65535) ? $p : 587;
    }
    if (isset($e['encryption']) && in_array($e['encryption'], array('auto', 'ssl', 'starttls', 'none'), true)) {
        $mail['encryption'] = $e['encryption'];
    }
    if (isset($e['daily_time']) && preg_match('/^\d{2}:\d{2}$/', trim((string)$e['daily_time']))) {
        $mail['daily_time'] = trim((string)$e['daily_time']);
    }
    $mail['enabled'] = !empty($e['enabled']) && $mail['host'] !== '' && $mail['recipient'] !== '';
    return $mail;
}

function nc_load_config() {
    nc_ensure_data();
    $raw = @file_get_contents(nc_config_file());
    $data = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($data)) { $data = array(); }

    $cfg = nc_default_config();
    if (isset($data['retention_days'])) { $cfg['retention_days'] = nc_clean_retention_days($data['retention_days']); }
    if (isset($data['slow_ms']))        { $cfg['slow_ms'] = max(1, (int)$data['slow_ms']); }
    if (isset($data['ping_count']))     { $cfg['ping_count'] = min(50, max(1, (int)$data['ping_count'])); }
    if (isset($data['speedtest']) && is_array($data['speedtest'])) {
        $cfg['speedtest']['enabled'] = !isset($data['speedtest']['enabled']) || !empty($data['speedtest']['enabled']);
        if (isset($data['speedtest']['entries']) && is_array($data['speedtest']['entries'])) {
            foreach ($data['speedtest']['entries'] as $e) {
                if (!is_array($e)) { continue; }
                $cfg['speedtest']['entries'][] = array(
                    'id'    => isset($e['id']) && $e['id'] !== '' ? (string)$e['id'] : nc_new_id('st'),
                    'days'  => nc_clean_days($e),
                    'time'  => nc_clean_time(isset($e['time']) ? $e['time'] : ''),
                    'enabled' => !isset($e['enabled']) || !empty($e['enabled']),
                );
            }
        }
    }
    if (isset($data['email']) && is_array($data['email'])) {
        $cfg['email'] = nc_clean_email($data['email']);
    } elseif (isset($data['email']) && is_array($data['email']) === false) {
        $cfg['email'] = nc_clean_email(array());
    }
    if (isset($data['targets']) && is_array($data['targets'])) {
        foreach ($data['targets'] as $t) {
            if (!is_array($t)) { continue; }
            $target = isset($t['target']) ? trim((string)$t['target']) : '';
            if ($target === '') { continue; }
            $cfg['targets'][] = array(
                'id'       => isset($t['id']) && $t['id'] !== '' ? (string)$t['id'] : nc_new_id('t'),
                'name'     => isset($t['name']) ? trim((string)$t['name']) : $target,
                'target'   => $target,
                'interval' => max(10, (int)(isset($t['interval']) ? $t['interval'] : 60)),
                'pauses'   => nc_clean_pauses(isset($t['pauses']) ? $t['pauses'] : array()),
                'enabled'  => !isset($t['enabled']) || !empty($t['enabled']),
            );
        }
    }
    return $cfg;
}

function nc_save_config($cfg) {
    nc_ensure_data();
    return nc_write_json(nc_config_file(), $cfg);
}

function nc_clean_days($entry) {
    $days = isset($entry['days']) && is_array($entry['days']) ? $entry['days'] : array();
    $out = array();
    foreach ($days as $d) {
        $d = (int)$d;
        if ($d >= 1 && $d <= 7 && !in_array($d, $out, true)) { $out[] = $d; }
    }
    sort($out);
    return $out;
}

function nc_clean_time($time) {
    return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$time) ? (string)$time : '12:00';
}

function nc_clean_pauses($pauses) {
    $out = array();
    if (!is_array($pauses)) { return $out; }
    foreach ($pauses as $p) {
        if (!is_array($p)) { continue; }
        $days = nc_clean_days($p);
        if (count($days) === 0) { continue; }
        $from = nc_clean_time(isset($p['from']) ? $p['from'] : '');
        $to   = nc_clean_time(isset($p['to']) ? $p['to'] : '');
        if ($from === $to) { continue; }
        $out[] = array('days' => $days, 'from' => $from, 'to' => $to);
    }
    return $out;
}

function nc_new_id($prefix) {
    return $prefix . '-' . substr(bin2hex(random_bytes(5)), 0, 8);
}

/* ------------------------------------------------------------------ */
/*  Pause windows                                                      */
/* ------------------------------------------------------------------ */
/*  A pause is active when the current weekday is listed and the current
    time lies inside the window. Windows may cross midnight
    ("22:00" to "06:00"). The end time itself is NOT part of the pause. */

function nc_in_pause($pauses, $ts) {
    $day = (int)date('N', $ts);          /* 1 = Monday ... 7 = Sunday */
    $hm  = date('H:i', $ts);
    foreach ($pauses as $p) {
        if (!in_array($day, $p['days'], true)) { continue; }
        if ($p['from'] < $p['to']) {
            if ($hm >= $p['from'] && $hm < $p['to']) { return true; }
        } else {
            /* overnight window */
            if ($hm >= $p['from'] || $hm < $p['to']) { return true; }
        }
    }
    return false;
}

/* ------------------------------------------------------------------ */
/*  File names for the protocols                                       */
/* ------------------------------------------------------------------ */

/* "NAS Erdgeschoss" -> "nas-erdgeschoss". Slugs are unique across all
   targets: the FIRST target with a name keeps the clean slug, later
   collisions get "-2", "-3", ... (in target order, so the result is
   always the same, no matter who asks). */
function nc_slug_map($cfg) {
    $map = array();      /* target id => slug */
    $byName = array();   /* target name => slug */
    $used = array();
    foreach ($cfg['targets'] as $t) {
        $base = strtolower(trim((string)$t['name']));
        $base = preg_replace('/[^a-z0-9]+/', '-', $base);
        $base = trim($base, '-');
        if ($base === '') { $base = 'target'; }
        if (strlen($base) > 40) { $base = substr($base, 0, 40); }

        $slug = $base;
        $i = 2;
        while (in_array($slug, $used, true)) {
            $slug = $base . '-' . $i;
            $i++;
        }
        $used[] = $slug;
        $map[$t['id']] = $slug;
        if (!isset($byName[$t['name']])) { $byName[$t['name']] = $slug; }
    }
    return array('byId' => $map, 'byName' => $byName);
}

function nc_slug($name, $cfg) {
    $slugs = nc_slug_map($cfg);
    if (isset($slugs['byName'][$name])) {
        return $slugs['byName'][$name];
    }
    /* name not in the configuration any more (old protocol folder):
       derive the slug directly, without uniqueness suffix. */
    $slug = strtolower(trim((string)$name));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    if ($slug === '') { $slug = 'target'; }
    if (strlen($slug) > 40) { $slug = substr($slug, 0, 40); }
    return $slug;
}

function nc_ping_log_file($slug, $ts = null) {
    $day = date('Y-m-d', $ts === null ? time() : $ts);
    return nc_ping_logs_dir() . '/' . $slug . '/' . $day . '.txt';
}

function nc_speedtest_log_file($ts = null) {
    $day = date('Y-m-d', $ts === null ? time() : $ts);
    return nc_speedtest_logs_dir() . '/' . $day . '.txt';
}

/* ------------------------------------------------------------------ */
/*  Running pings                                                      */
/* ------------------------------------------------------------------ */

/* Extracts the pingable host from an IP or URL. */
function nc_ping_host($target) {
    $t = trim($target);
    if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $t)) {
        $h = parse_url($t, PHP_URL_HOST);
        if (is_string($h) && $h !== '') { return $h; }
    }
    if (preg_match('#^([^/\s]+)#', $t, $m)) { return $m[1]; }
    return $t;
}

/* Runs one ping. Returns the parsed result array. */
function nc_run_ping($target, $count, $timeoutPerReply = 2) {
    $host = nc_ping_host($target);
    $cmd = array('ping', '-c', (string)(int)$count, '-W', (string)(int)$timeoutPerReply, '--', $host);
    $raw = nc_exec($cmd, 30);

    $sent = (int)$count;
    $recv = 0;
    if (preg_match('/(\d+) packets transmitted, (\d+)(?: packets)? received/i', $raw, $m)) {
        $sent = max(1, (int)$m[1]);
        $recv = (int)$m[2];
    }
    $lost = max(0, $sent - $recv);
    $loss = $sent > 0 ? (int)round($lost * 100 / $sent) : 100;

    $min = 0.0;
    $max = 0.0;
    if (preg_match('/rtt min\/avg\/max\/mdev = ([\d.]+)\/[\d.]+\/([\d.]+)\//', $raw, $m)) {
        $min = (float)$m[1];
        $max = (float)$m[2];
    }

    return array(
        'host' => $host,
        'sent' => $sent,
        'recv' => $recv,
        'lost' => $lost,
        'loss' => $loss,
        'min'  => $min,
        'max'  => $max,
        'raw'  => $raw,
        'ok'   => $loss < 100,
    );
}

/* Classifies a result: "ok", "bad" (bad or slow) or "out" (100% loss). */
function nc_classify($result, $slowMs) {
    if ($result['loss'] >= 100) { return 'out'; }
    if ($result['loss'] > 0 || $result['max'] > $slowMs) { return 'bad'; }
    return 'ok';
}

/* Builds the protocol line - the EXACT format of this project.
   Every line starts with a timestamp (user decision 2026-11-04: "add
   timestamps to ALL protocols"), followed by the classification prefix.
   With 100% loss the latency fields show 99.99 ms (user decision
   2026-11-04: "write 99.99 ms on principle"). */
function nc_ping_line($result, $target, $name, $kind) {
    $min = number_format($result['min'], 1, '.', '');
    $max = number_format($result['max'], 1, '.', '');
    if ($kind === 'out') {
        $min = '99.99';
        $max = '99.99';
    }
    $prefix = '    ';
    if ($kind === 'bad')    { $prefix = '-   '; }
    if ($kind === 'out')    { $prefix = '!   '; }
    return date('Y-m-d H:i:s') . ' | ' . $prefix . 'Latency: Minimum = ' . $min . ' ms, Maximum = ' . $max . ' ms'
        . ' | Packet loss: [' . $result['loss'] . '% loss]'
        . ' lost = ' . $result['lost'] . ', sent = ' . $result['sent']
        . ', received = ' . $result['recv']
        . ' | Ping target = ' . $target . ', ' . $name;
}

define('NC_PAUSE_LINE', '<--- Ping pause --->');

/* Appends one line to a log file (creates folders/files on demand). */
function nc_append_log($path, $line) {
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $fh = @fopen($path, 'a');
    if (!$fh) { return false; }
    @flock($fh, LOCK_EX);
    fwrite($fh, $line . "\n");
    @flock($fh, LOCK_UN);
    fclose($fh);
    return true;
}

/* ------------------------------------------------------------------ */
/*  Ookla Speedtest CLI                                                */
/* ------------------------------------------------------------------ */

function nc_speedtest_bin() {
    $out = nc_exec(array('which', 'speedtest'), 10);
    $bin = trim($out);
    if ($bin !== '' && is_executable($bin)) { return $bin; }
    return null;
}

function nc_speedtest_available() {
    return nc_speedtest_bin() !== null;
}

/* Runs the Ookla CLI in JSON mode. Returns an array or null on failure. */
function nc_run_speedtest() {
    $bin = nc_speedtest_bin();
    if ($bin === null) { return array('ok' => false, 'error' => 'speedtest CLI not installed'); }
    $raw = nc_exec(array($bin, '-f', 'json', '--accept-license', '--accept-gdpr'), 180);

    $data = null;
    if (preg_match('/\{.*\}/s', $raw, $m)) {
        $data = json_decode($m[0], true);
    }
    if (!is_array($data)) {
        return array('ok' => false, 'error' => 'unparsable speedtest output');
    }
    if (isset($data['type']) && $data['type'] === 'log') {
        return array('ok' => false, 'error' => 'speedtest returned only log messages');
    }

    $down = isset($data['download']['bandwidth']) ? (float)$data['download']['bandwidth'] * 8 / 1000000 : 0.0;
    $up   = isset($data['upload']['bandwidth'])   ? (float)$data['upload']['bandwidth']   * 8 / 1000000 : 0.0;
    $ping = isset($data['ping']['latency'])       ? (float)$data['ping']['latency'] : 0.0;

    $server = '';
    if (isset($data['server']['name'])) { $server .= $data['server']['name']; }
    if (isset($data['server']['location'])) { $server .= ($server !== '' ? ' - ' : '') . $data['server']['location']; }

    return array(
        'ok'       => true,
        'download' => $down,
        'upload'   => $up,
        'ping'     => $ping,
        'server'   => $server,
    );
}

/* Builds one line of the speedtest protocol. */
function nc_speedtest_line($result) {
    $stamp = date('Y-m-d H:i:s');
    if (!empty($result['ok'])) {
        return $stamp . ' | Download = ' . number_format($result['download'], 2, '.', '')
            . ' Mbps | Upload = ' . number_format($result['upload'], 2, '.', '')
            . ' Mbps | Ping = ' . number_format($result['ping'], 1, '.', '')
            . ' ms | Server = ' . $result['server'];
    }
    return '! ' . $stamp . ' | Speedtest failed: ' . (isset($result['error']) ? $result['error'] : 'unknown error');
}

/* ------------------------------------------------------------------ */
/*  Generic command runner (no shell, array arguments).                */
/* ------------------------------------------------------------------ */

function nc_exec($cmd, $timeoutSec = 30) {
    $descriptors = array(
        0 => array('pipe', 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w'),
    );
    $proc = @proc_open($cmd, $descriptors, $pipes);
    if (!is_resource($proc)) { return ''; }

    fwrite($pipes[0], '');
    fclose($pipes[0]);

    $out = '';
    $err = '';
    $deadline = time() + (int)$timeoutSec;
    while (true) {
        $r = array($pipes[1], $pipes[2]);
        $w = null;
        $e = null;
        $n = @stream_select($r, $w, $e, 1);
        if ($n === false) { break; }
        foreach ($r as $pipe) {
            $chunk = @fread($pipe, 8192);
            if (is_string($chunk) && $chunk !== '') {
                if ($pipe === $pipes[1]) { $out .= $chunk; } else { $err .= $chunk; }
            }
        }
        $status = @proc_get_status($proc);
        if (!$status || !$status['running']) { break; }
        if (time() > $deadline) {
            @proc_terminate($proc);
            break;
        }
    }
    /* drain the rest */
    while (!feof($pipes[1])) { $chunk = @fread($pipes[1], 8192); if (!is_string($chunk) || $chunk === '') break; $out .= $chunk; }
    while (!feof($pipes[2])) { $chunk = @fread($pipes[2], 8192); if (!is_string($chunk) || $chunk === '') break; $err .= $chunk; }
    fclose($pipes[1]);
    fclose($pipes[2]);
    @proc_close($proc);

    return $out . "\n" . $err;
}

/* ------------------------------------------------------------------ */
/*  Monitor state (last ping per target, pause marker, speedtest runs)  */
/* ------------------------------------------------------------------ */

function nc_load_state() {
    nc_ensure_data();
    $raw = @file_get_contents(nc_state_file());
    $data = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        $data = array('targets' => array(), 'speedtest_done' => array());
    }
    if (!isset($data['targets']) || !is_array($data['targets']))      { $data['targets'] = array(); }
    if (!isset($data['speedtest_done']) || !is_array($data['speedtest_done'])) { $data['speedtest_done'] = array(); }
    if (!isset($data['email_done']) || !is_array($data['email_done'])) { $data['email_done'] = array(); }
    /* email markers only matter for today */
    $today = date('Y-m-d');
    foreach ($data['email_done'] as $k => $v) {
        if (substr((string)$k, -10) !== $today) { unset($data['email_done'][$k]); }
    }
    if (!isset($data['email_last_error'])) { $data['email_last_error'] = ''; }
    return $data;
}

function nc_save_state($state) {
    return nc_write_json(nc_state_file(), $state);
}

/* ------------------------------------------------------------------ */
/*  Protocol parsing (for statistics and filtered export)              */
/* ------------------------------------------------------------------ */

const NC_PING_LINE_REGEX = '/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}) \| (    |-   |!   )Latency: Minimum = ([\d.]+) ms, Maximum = ([\d.]+) ms \| Packet loss: \[(\d+)% loss\] lost = (\d+), sent = (\d+), received = (\d+) \| Ping target = (.*)$/';

/* Returns null for pause lines / unknown lines. */
function nc_parse_ping_line($line) {
    if ($line === NC_PAUSE_LINE) { return array('kind' => 'pause'); }
    if (!preg_match(NC_PING_LINE_REGEX, $line, $m)) { return null; }
    $prefix = $m[2];
    $kind = 'ok';
    if ($prefix === '-   ') { $kind = 'bad'; }
    if ($prefix === '!   ') { $kind = 'out'; }

    /* Ping target = <target>, <name>  -> split at the FIRST comma */
    $tail = $m[9];
    $target = $tail;
    $name = '';
    $comma = strpos($tail, ',');
    if ($comma !== false) {
        $target = substr($tail, 0, $comma);
        $name = ltrim(substr($tail, $comma + 1));
    }

    return array(
        'kind'   => $kind,
        'ts'     => $m[1],
        'min'    => (float)$m[3],
        'max'    => (float)$m[4],
        'loss'   => (int)$m[5],
        'lost'   => (int)$m[6],
        'sent'   => (int)$m[7],
        'recv'   => (int)$m[8],
        'target' => $target,
        'name'   => $name,
    );
}

/* Parses one speedtest protocol line. */
function nc_parse_speedtest_line($line) {
    if (preg_match('/^! (.*)$/', $line, $m)) {
        return array('kind' => 'error', 'text' => $m[1]);
    }
    if (preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}) \| Download = ([\d.]+) Mbps \| Upload = ([\d.]+) Mbps \| Ping = ([\d.]+) ms \| Server = (.*)$/', $line, $m)) {
        return array(
            'kind'     => 'ok',
            'stamp'    => $m[1],
            'download' => (float)$m[2],
            'upload'   => (float)$m[3],
            'ping'     => (float)$m[4],
            'server'   => $m[5],
        );
    }
    return null;
}

/* ------------------------------------------------------------------ */
/*  Statistics (from the protocol files)                                */
/* ------------------------------------------------------------------ */

/* Ping series per day for one target slug:
   date, avgMin, avgMax, lossPercent, ok, bad, out, pings */
function nc_ping_stats($slug, $fromDay, $toDay) {
    $dir = nc_ping_logs_dir() . '/' . $slug;
    $series = array();
    if (!is_dir($dir)) { return $series; }

    $days = nc_day_range($fromDay, $toDay);
    foreach ($days as $day) {
        $file = $dir . '/' . $day . '.txt';
        if (!is_file($file)) { continue; }
        $sumMin = 0.0; $sumMax = 0.0; $n = 0;
        $sent = 0; $lost = 0; $ok = 0; $bad = 0; $out = 0;
        foreach (nc_read_lines($file) as $line) {
            $p = nc_parse_ping_line($line);
            if ($p === null || $p['kind'] === 'pause') { continue; }
            $n++;
            if ($p['kind'] !== 'out') { $sumMin += $p['min']; $sumMax += $p['max']; }
            $sent += $p['sent']; $lost += $p['lost'];
            if ($p['kind'] === 'ok') { $ok++; }
            elseif ($p['kind'] === 'bad') { $bad++; }
            else { $out++; }
        }
        if ($n === 0) { continue; }
        $series[] = array(
            'date' => $day,
            'avgMin'   => $n > 0 && ($ok + $bad) > 0 ? round($sumMin / ($ok + $bad), 1) : 0,
            'avgMax'   => $n > 0 && ($ok + $bad) > 0 ? round($sumMax / ($ok + $bad), 1) : 0,
            'lossPct'  => $sent > 0 ? round($lost * 100 / $sent, 1) : 100,
            'ok' => $ok, 'bad' => $bad, 'out' => $out, 'pings' => $n,
        );
    }
    return $series;
}

/* Speedtest series per day: date, avgDown, avgUp, avgPing, runs, errors */
function nc_speedtest_stats($fromDay, $toDay) {
    $dir = nc_speedtest_logs_dir();
    $series = array();
    if (!is_dir($dir)) { return $series; }

    $days = nc_day_range($fromDay, $toDay);
    foreach ($days as $day) {
        $file = $dir . '/' . $day . '.txt';
        if (!is_file($file)) { continue; }
        $down = 0.0; $up = 0.0; $ping = 0.0; $runs = 0; $errors = 0;
        foreach (nc_read_lines($file) as $line) {
            $p = nc_parse_speedtest_line($line);
            if ($p === null) { continue; }
            if ($p['kind'] === 'error') { $errors++; continue; }
            $runs++;
            $down += $p['download']; $up += $p['upload']; $ping += $p['ping'];
        }
        if ($runs === 0 && $errors === 0) { continue; }
        $series[] = array(
            'date'    => $day,
            'avgDown' => $runs > 0 ? round($down / $runs, 2) : 0,
            'avgUp'   => $runs > 0 ? round($up / $runs, 2) : 0,
            'avgPing' => $runs > 0 ? round($ping / $runs, 1) : 0,
            'runs'    => $runs,
            'errors'  => $errors,
        );
    }
    return $series;
}

/* All day strings between two dates (inclusive), ascending. */
function nc_day_range($fromDay, $toDay) {
    $from = strtotime($fromDay . ' 00:00:00');
    $to   = strtotime($toDay . ' 00:00:00');
    if ($from === false || $to === false || $to < $from) { return array(); }
    $out = array();
    for ($ts = $from; $ts <= $to; $ts += 86400) {
        $out[] = date('Y-m-d', $ts);
    }
    return $out;
}

function nc_read_lines($path) {
    $raw = @file_get_contents($path);
    if ($raw === false) { return array(); }
    $lines = explode("\n", $raw);
    $out = array();
    foreach ($lines as $l) {
        if (rtrim($l, "\r") !== '') { $out[] = rtrim($l, "\r"); }
    }
    return $out;
}

/* ------------------------------------------------------------------ */
/*  Protocol list + filtered export                                    */
/* ------------------------------------------------------------------ */

/* Lists every available protocol file, newest first.
   id format: "ping/<slug>/<YYYY-MM-DD>" or "speedtest/<YYYY-MM-DD>". */
function nc_list_logs($cfg = null) {
    if ($cfg === null) { $cfg = nc_load_config(); }
    $out = array();

    foreach (glob(nc_ping_logs_dir() . '/*/*.txt', GLOB_NOSORT) as $file) {
        $slug = basename(dirname($file));
        $day  = substr(basename($file, '.txt'), 0, 10);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) { continue; }
        $name = $slug;
        foreach ($cfg['targets'] as $t) {
            if (nc_slug($t['name'], $cfg) === $slug) { $name = $t['name']; break; }
        }
        $out[] = array(
            'id'     => 'ping/' . $slug . '/' . $day,
            'kind'   => 'ping',
            'slug'   => $slug,
            'name'   => $name,
            'date'   => $day,
            'size'   => filesize($file),
            'lines'  => count(nc_read_lines($file)),
            'path'   => $file,
        );
    }

    foreach (glob(nc_speedtest_logs_dir() . '/*.txt', GLOB_NOSORT) as $file) {
        $day = substr(basename($file, '.txt'), 0, 10);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) { continue; }
        $out[] = array(
            'id'     => 'speedtest/' . $day,
            'kind'   => 'speedtest',
            'slug'   => 'speedtest',
            'name'   => 'Speedtest (Ookla CLI)',
            'date'   => $day,
            'size'   => filesize($file),
            'lines'  => count(nc_read_lines($file)),
            'path'   => $file,
        );
    }

    usort($out, function ($a, $b) {
        if ($a['date'] === $b['date']) { return strcmp($a['id'], $b['id']); }
        return $b['date'] <=> $a['date'];
    });
    return $out;
}

/* Resolves a log id to its file path (rejects anything unexpected). */
function nc_log_path($id) {
    if (!is_string($id)) { return null; }
    if (preg_match('#^ping/([a-z0-9-]{1,40})/(\d{4}-\d{2}-\d{2})$#', $id, $m)) {
        $path = nc_ping_logs_dir() . '/' . $m[1] . '/' . $m[2] . '.txt';
        return is_file($path) ? $path : null;
    }
    if (preg_match('#^speedtest/(\d{4}-\d{2}-\d{2})$#', $id, $m)) {
        $path = nc_speedtest_logs_dir() . '/' . $m[1] . '.txt';
        return is_file($path) ? $path : null;
    }
    return null;
}

/* Filter modes for the export. Lines are FILTERED BY PARSED KIND, not by
   raw prefix sniffing, so the classification stays correct no matter what
   stands in front of a line (timestamps, prefixes).
     full    : everything, including pause filler lines
     error   : bad or dead connections (ping "bad"/"out", speedtest errors)
     outage  : only 100% loss entries (ping "out", speedtest errors) */
function nc_filter_lines($lines, $mode) {
    if ($mode === 'full') { return $lines; }
    $out = array();
    foreach ($lines as $line) {
        $p = nc_parse_ping_line($line);
        if ($p !== null) {
            if ($p['kind'] === 'pause') { continue; }
            if ($mode === 'outage') {
                if ($p['kind'] === 'out') { $out[] = $line; }
            } elseif ($mode === 'error') {
                if ($p['kind'] === 'bad' || $p['kind'] === 'out') { $out[] = $line; }
            }
            continue;
        }
        $s = nc_parse_speedtest_line($line);
        if ($s !== null && $s['kind'] === 'error') {
            $out[] = $line;
        }
    }
    return $out;
}

/* ------------------------------------------------------------------ */
/*  Retention: delete protocol files older than the configured days.   */
/* ------------------------------------------------------------------ */

function nc_apply_retention($days) {
    $days = max(1, (int)$days);
    $limitTs = time() - $days * 86400;
    $limitDay = date('Y-m-d', $limitTs);
    $deleted = 0;

    foreach (glob(nc_ping_logs_dir() . '/*/*.txt', GLOB_NOSORT) as $file) {
        $day = substr(basename($file, '.txt'), 0, 10);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) && $day < $limitDay) {
            if (@unlink($file)) { $deleted++; }
        }
    }
    foreach (glob(nc_speedtest_logs_dir() . '/*.txt', GLOB_NOSORT) as $file) {
        $day = substr(basename($file, '.txt'), 0, 10);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) && $day < $limitDay) {
            if (@unlink($file)) { $deleted++; }
        }
    }
    return $deleted;
}

/* ------------------------------------------------------------------ */
/*  Minimal ZIP writer (method "store", no PHP zip extension needed)   */
/* ------------------------------------------------------------------ */

class nc_ZipWriter {
    private $entries = array();

    public function addFile($name, $data) {
        $this->entries[] = array('name' => $name, 'data' => $data);
    }

    private static function dosTime($ts = null) {
        if ($ts === null) { $ts = time(); }
        return array(
            ((date('Y', $ts) - 1980) << 9) | ((int)date('n', $ts) << 5) | (int)date('j', $ts),
            ((int)date('G', $ts) << 11) | ((int)date('i', $ts) << 5) | ((int)date('s', $ts) >> 1),
        );
    }

    public function finish() {
        $out = '';
        $central = '';
        $offset = 0;
        $count = count($this->entries);

        foreach ($this->entries as $e) {
            $name = $e['name'];
            $data = $e['data'];
            $crc = crc32($data);
            $size = strlen($data);
            list($dtime, $ddate) = self::dosTime();
            $namelen = strlen($name);

            /* local file header: version, flag, method(store), time, date,
               crc, size, size, name length, extra length */
            $local  = "PK\x03\x04" . pack('vvvvvVVVvv',
                20, 0, 0, $dtime, $ddate, $crc, $size, $size, $namelen, 0);
            $local .= $name . $data;
            $out .= $local;

            /* central directory header */
            $central .= "PK\x01\x02" . pack('vvvvvvVVVvvvvvVV',
                20, 20, 0, 0, $dtime, $ddate, $crc, $size, $size,
                $namelen, 0, 0, 0, 0, 0, $offset);
            $central .= $name;

            $offset += strlen($local);
        }

        $out .= $central;
        /* end of central directory: disk, disk, entries, entries,
           central size, central offset, comment length */
        $out .= "PK\x05\x06" . pack('vvvvVVv', 0, 0, $count, $count, strlen($central), $offset, 0);
        return $out;
    }
}

/* ------------------------------------------------------------------ */
/*  24h streak warnings (dashboard banners)                           */
/* ------------------------------------------------------------------ */
/*  Looks at the last 24 hours of every enabled target and records the */
/*  streaks that matter for the dashboard banners:                     */
/*    - more than 10 WEAK measurements in a row (kind "bad")  -> yellow */
/*    - more than 10 DEAD measurements in a row (kind "out") -> red    */
/*  One measurement covers ping_count packets, so "packets in a row"   */
/*  is measured as consecutive protocol lines (the finest granularity  */
/*  the protocols have). A pause line or a good line ends both runs.   */
/*  Returns array('weak' => [...], 'dead' => [...]) with one entry per */
/*  affected target: name, from, to (H:i), ongoing (bool), count.      */

const NC_STREAK_LIMIT = 10;

function nc_streak_warnings($cfg, $hours = 24) {
    $out = array('weak' => array(), 'dead' => array());
    $now = time();
    $fromTs = $now - $hours * 3600;

    foreach ($cfg['targets'] as $t) {
        if (empty($t['enabled'])) { continue; }
        $slug = nc_slug($t['name'], $cfg);

        /* Collect the protocol lines of the days that overlap the window. */
        $lines = array();
        for ($d = 0; $d <= 1; $d++) {
            $ts = $now - $d * 86400;
            $file = nc_ping_log_file($slug, $ts);
            if (!is_file($file)) { continue; }
            foreach (nc_read_lines($file) as $line) {
                $parsed = nc_parse_ping_line($line);
                if ($parsed === null) { continue; }
                if (strtotime($parsed['ts']) < $fromTs) { continue; }
                $lines[] = $parsed;
            }
        }
        if (count($lines) === 0) { continue; }

        /* Walk chronologically and track both streak runs. */
        $runs = array('bad' => 0, 'out' => 0);
        $best = array('bad' => null, 'out' => null);
        $runFrom = array();
        foreach ($lines as $l) {
            $kind = $l['kind'];
            if ($kind === 'ok') {
                $runs['bad'] = 0; $runs['out'] = 0;
                continue;
            }
            if (!isset($runFrom[$kind])) { $runFrom[$kind] = $l['ts']; }
            $runs[$kind]++;
            $other = $kind === 'bad' ? 'out' : 'bad';
            $runs[$other] = 0;
            unset($runFrom[$other]);
            if ($runs[$kind] > NC_STREAK_LIMIT) {
                $best[$kind] = array('count' => $runs[$kind], 'from' => $runFrom[$kind], 'to' => $l['ts']);
            }
        }

        foreach (array('bad' => 'weak', 'out' => 'dead') as $kind => $label) {
            if ($best[$kind] === null) { continue; }
            $out[$label][] = array(
                'name'     => $t['name'],
                'count'    => $best[$kind]['count'],
                'from'     => date('H:i', strtotime($best[$kind]['from'])),
                'to'       => date('H:i', strtotime($best[$kind]['to'])),
                'date'     => date('Y-m-d', strtotime($best[$kind]['from'])),
                'ongoing'  => $runs[$kind] > NC_STREAK_LIMIT,
            );
        }
    }
    return $out;
}

/* ------------------------------------------------------------------ */
/*  SMTP client (no PHP mailer extension needed)                      */
/* ------------------------------------------------------------------ */
/*  Sends one mail through the configured SMTP server. Supports plain  */
/*  connections, SSL (port 465 style) and STARTTLS, plus AUTH LOGIN.   */
/*  $mail = array(                                                     */
/*     'to'        => 'a@b.c',                                         */
/*     'from'      => 'noreply@home.lan',                              */
/*     'subject'   => '...',                                           */
/*     'text'      => 'plain text body (UTF-8)',                       */
/*     'attach'    => array(                                           */
/*         array('name' => 'stats.svg', 'mime' => 'image/svg+xml',     */
/*               'data' => '...', 'inline' => true, 'cid' => 'stat1'), */
/*         array('name' => 'report.zip', 'mime' => 'application/zip',  */
/*               'data' => '...', 'inline' => false),                  */
/*     ),                                                              */
/*  )                                                                  */
/*  Returns true on success; $err gets a readable error otherwise.     */

function nc_smtp_read($fp, &$err) {
    $data = '';
    while (($line = fgets($fp, 1024)) !== false) {
        $data .= $line;
        if (strlen($line) < 4 || $line[3] !== '-') { break; }
    }
    $code = (int)substr($data, 0, 3);
    return array($code, $data);
}

function nc_smtp_cmd($fp, $cmd, $expect, &$err) {
    fwrite($fp, $cmd . "\r\n");
    list($code, $data) = nc_smtp_read($fp, $err);
    if ($code !== $expect && ($expect !== 250 || $code !== 235)) {
        $err = 'SMTP "' . substr($cmd, 0, 12) . '" failed: ' . trim($data);
        return false;
    }
    return true;
}

function nc_smtp_send($mail, &$err) {
    $err = '';
    $cfg = nc_load_config();
    $e = $cfg['email'];

    $host = $e['host'];
    $port = (int)$e['port'];
    $encryption = $e['encryption'];

    /* Connect: SSL directly or plain first (STARTTLS later). */
    $remote = ($encryption === 'ssl') ? 'ssl://' . $host : $host;
    $ctx = stream_context_create(array('ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true)));
    $fp = @stream_socket_client($remote . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if ($fp === false) {
        $err = 'Could not connect to ' . $host . ':' . $port . ' (' . $errstr . ')';
        return false;
    }
    stream_set_timeout($fp, 15);

    list($code, $data) = nc_smtp_read($fp, $err);
    if ($code !== 220) { $err = 'No SMTP greeting: ' . trim($data); fclose($fp); return false; }

    $myHost = 'network-check.local';
    if (!nc_smtp_cmd($fp, 'EHLO ' . $myHost, 250, $err)) { fclose($fp); return false; }

    /* STARTTLS when wanted (auto: only when the server offers it). */
    if ($encryption === 'starttls' || $encryption === 'auto') {
        fwrite($fp, "EHLO " . $myHost . "\r\n");
        $cap = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $cap .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') { break; }
        }
        $offersTls = stripos($cap, 'STARTTLS') !== false;
        if ($encryption === 'starttls' && !$offersTls) {
            $err = 'The server does not offer STARTTLS.';
            fclose($fp); return false;
        }
        if ($offersTls) {
            if (!nc_smtp_cmd($fp, 'STARTTLS', 220, $err)) { fclose($fp); return false; }
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                $err = 'STARTTLS negotiation failed.';
                fclose($fp); return false;
            }
            if (!nc_smtp_cmd($fp, 'EHLO ' . $myHost, 250, $err)) { fclose($fp); return false; }
        }
    }

    /* AUTH LOGIN (only when credentials are configured). */
    if ($e['user'] !== '') {
        if (!nc_smtp_cmd($fp, 'AUTH LOGIN', 334, $err)) { fclose($fp); return false; }
        if (!nc_smtp_cmd($fp, base64_encode($e['user']), 334, $err)) { fclose($fp); return false; }
        fwrite($fp, base64_encode($e['pass']) . "\r\n");
        list($code, $data) = nc_smtp_read($fp, $err);
        if ($code !== 235) {
            $err = 'SMTP login failed: ' . trim($data);
            fclose($fp); return false;
        }
    }

    $from = $mail['from'] !== '' ? $mail['from'] : $e['from'];
    if ($from === '') { $err = 'No sender address configured.'; fclose($fp); return false; }

    if (!nc_smtp_cmd($fp, 'MAIL FROM:<' . $from . '>', 250, $err)) { fclose($fp); return false; }
    if (!nc_smtp_cmd($fp, 'RCPT TO:<' . $mail['to'] . '>', 250, $err)) { fclose($fp); return false; }
    if (!nc_smtp_cmd($fp, 'DATA', 354, $err)) { fclose($fp); return false; }

    /* ---- build the MIME body ---- */
    $boundary = '=_nc_' . md5(uniqid('', true));
    $subjectEnc = '=?UTF-8?B?' . base64_encode($mail['subject']) . '?=';
    $headers = ''
        . 'From: ' . $from . "\r\n"
        . 'To: ' . $mail['to'] . "\r\n"
        . 'Subject: ' . $subjectEnc . "\r\n"
        . 'Date: ' . date('r') . "\r\n"
        . 'Message-ID: <' . md5(uniqid('', true)) . '@network-check.local>' . "\r\n"
        . 'MIME-Version: 1.0' . "\r\n"
        . 'Content-Type: multipart/mixed; boundary="' . $boundary . '"' . "\r\n";
    $body = '';
    foreach ($mail['attach'] as $a) {
        $disp = !empty($a['inline']) && !empty($a['cid'])
              ? 'inline; filename="' . $a['name'] . "\"\r\nContent-ID: <" . $a['cid'] . '>'
              : 'attachment; filename="' . $a['name'] . '"';
        $body .= '--' . $boundary . "\r\n"
              . 'Content-Type: ' . $a['mime'] . '; name="' . $a['name'] . '"' . "\r\n"
              . 'Content-Transfer-Encoding: base64' . "\r\n"
              . 'Content-Disposition: ' . $disp . "\r\n\r\n"
              . chunk_split(base64_encode($a['data']), 76, "\r\n");
    }
    $body .= '--' . $boundary . "\r\n"
          . 'Content-Type: text/plain; charset=UTF-8' . "\r\n"
          . 'Content-Transfer-Encoding: base64' . "\r\n\r\n"
          . chunk_split(base64_encode($mail['text']), 76, "\r\n");
    $body .= '--' . $boundary . "--\r\n";

    $msg = $headers . "\r\n" . $body;
    /* dot-stuffing: a BODY line starting with a dot gets a second dot.
       The final "." terminator is appended AFTER the stuffing so it is
       never doubled (otherwise the server waits forever). */
    $msg = preg_replace('/^\./m', '..', $msg);
    $msg .= "\r\n.";
    fwrite($fp, $msg . "\r\n");
    list($code, $data) = nc_smtp_read($fp, $err);
    if ($code !== 250) {
        $err = 'Sending the mail failed: ' . trim($data);
        fclose($fp); return false;
    }
    fwrite($fp, "QUIT\r\n");
    fclose($fp);
    return true;
}

/* ------------------------------------------------------------------ */
/*  Server-side SVG charts (for the daily report mail)                */
/* ------------------------------------------------------------------ */
/*  Plain line charts as SVG strings with a white background, so they  */
/*  stay readable in every mail client. $series = array(               */
/*     array('label' => 'min', 'color' => '#4da3ff',                   */
/*           'points' => array(array('x' => '11-08', 'y' => 12.3)))))  */

function nc_svg_line_chart($title, $series, $unit, $w = 620, $h = 230) {
    $bg = '#ffffff'; $fg = '#222222'; $muted = '#888888'; $grid = '#dddddd';
    $L = 46; $R = 10; $T = 26; $B = 26;

    $all = array();
    foreach ($series as $s) { foreach ($s['points'] as $p) { $all[] = $p['y']; } }
    if (count($all) === 0) { return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="60"><rect width="100%" height="100%" fill="' . $bg . '"/><text x="8" y="24" font-size="13" fill="' . $fg . '">' . htmlspecialchars($title, ENT_QUOTES) . ': no data</text></svg>'; }
    $minY = min($all); $maxY = max($all);
    if ($minY > 0) { $minY = 0; }
    if ($maxY == $minY) { $maxY = $minY + 1; }
    $pad = ($maxY - $minY) * 0.08;
    $minY = max(0, $minY - $pad); $maxY = $maxY + $pad;

    $n = 0;
    foreach ($series as $s) { $n = max($n, count($s['points'])); }
    if ($n < 2) { $n = 2; }

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
    $svg .= '<rect width="100%" height="100%" fill="' . $bg . '"/>';
    $svg .= '<text x="8" y="16" font-size="13" font-weight="bold" fill="' . $fg . '">' . htmlspecialchars($title, ENT_QUOTES) . '</text>';

    for ($g = 0; $g <= 4; $g++) {
        $gy = $minY + ($maxY - $minY) * $g / 4;
        $yy = $T + (1 - ($gy - $minY) / ($maxY - $minY)) * ($h - $T - $B);
        $svg .= '<line x1="' . $L . '" y1="' . $yy . '" x2="' . ($w - $R) . '" y2="' . $yy . '" stroke="' . $grid . '" stroke-width="1"/>';
        $svg .= '<text x="' . ($L - 6) . '" y="' . ($yy + 4) . '" text-anchor="end" font-size="10" fill="' . $muted . '">' . (round($gy * 10) / 10) . '</text>';
    }
    $labelPts = array();
    foreach ($series as $s) { if (count($s['points']) > count($labelPts)) { $labelPts = $s['points']; } }
    foreach (array(0, (int)floor((count($labelPts) - 1) / 2), count($labelPts) - 1) as $i) {
        if (!isset($labelPts[$i])) { continue; }
        $x = $L + ($n === 1 ? 0 : $i / ($n - 1) * ($w - $L - $R));
        $svg .= '<text x="' . $x . '" y="' . ($h - 8) . '" text-anchor="middle" font-size="10" fill="' . $muted . '">' . htmlspecialchars($labelPts[$i]['x'], ENT_QUOTES) . '</text>';
    }
    foreach ($series as $s) {
        if (count($s['points']) === 0) { continue; }
        $d = '';
        foreach ($s['points'] as $i => $p) {
            $x = $L + ($n === 1 ? 0 : $i / ($n - 1) * ($w - $L - $R));
            $y = $T + (1 - ($p['y'] - $minY) / ($maxY - $minY)) * ($h - $T - $B);
            $d .= ($i === 0 ? 'M' : 'L') . round($x, 1) . ' ' . round($y, 1) . ' ';
        }
        $svg .= '<path d="' . $d . '" fill="none" stroke="' . $s['color'] . '" stroke-width="2"/>';
    }
    $lx = $L;
    foreach ($series as $s) {
        $svg .= '<rect x="' . $lx . '" y="' . ($h - 2) . '" width="10" height="4" fill="' . $s['color'] . '"/>';
        $lx += 14;
        $svg .= '<text x="' . $lx . '" y="' . ($h + 3) . '" font-size="10" fill="' . $fg . '">' . htmlspecialchars($s['label'], ENT_QUOTES) . '</text>';
        $lx += 6 + strlen($s['label']) * 6;
    }
    $svg .= '<text x="' . ($w - 8) . '" y="16" text-anchor="end" font-size="10" fill="' . $muted . '">' . htmlspecialchars($unit, ENT_QUOTES) . '</text>';
    $svg .= '</svg>';
    return $svg;
}

/* ------------------------------------------------------------------ */
/*  Daily report e-mail (text + SVG statistics + ZIP with protocols)  */
/* ------------------------------------------------------------------ */

/* Builds subject, text body, SVG attachments and the protocol ZIP for
   one day. $ts = timestamp of the report day (the mail covers the last
   7 days in the charts, the protocols of the single day in the ZIP). */
function nc_build_daily_report($cfg, $ts) {
    $day = date('Y-m-d', $ts);
    $fromDay = date('Y-m-d', $ts - 6 * 86400);

    /* ---- text body (English: built by the background monitor which
            has no browser session, so the English fallback applies) ---- */
    $text = 'Network Check - daily report - ' . $day . "\r\n\r\n";

    $attach = array();
    $cid = 0;

    /* ---- ping statistics per target (charts + descriptions) ---- */
    foreach ($cfg['targets'] as $t) {
        if (empty($t['enabled'])) { continue; }
        $slug = nc_slug($t['name'], $cfg);
        $series = nc_ping_stats($slug, $fromDay, $day);
        $minPts = array(); $maxPts = array(); $lossPts = array();
        foreach ($series as $d) {
            $minPts[] = array('x' => date('d.m', strtotime($d['date'])), 'y' => (float)$d['avgMin']);
            $maxPts[] = array('x' => date('d.m', strtotime($d['date'])), 'y' => (float)$d['avgMax']);
            $lossPts[] = array('x' => date('d.m', strtotime($d['date'])), 'y' => (float)$d['lossPct']);
        }
        $attach[] = array(
            'name' => 'ping-latency-' . $slug . '.svg', 'mime' => 'image/svg+xml',
            'data' => nc_svg_line_chart('Ping latency: ' . $t['name'] . ' (7 days)',
                array(array('label' => 'min', 'color' => '#4da3ff', 'points' => $minPts),
                      array('label' => 'max', 'color' => '#f5b50a', 'points' => $maxPts)), 'ms'),
            'inline' => true, 'cid' => 'ping' . ($cid++),
        );
        $attach[] = array(
            'name' => 'ping-loss-' . $slug . '.svg', 'mime' => 'image/svg+xml',
            'data' => nc_svg_line_chart('Packet loss: ' . $t['name'] . ' (7 days)',
                array(array('label' => 'loss', 'color' => '#c23b3b', 'points' => $lossPts)), '%'),
            'inline' => true, 'cid' => 'loss' . ($cid++),
        );

        /* text description for the report day */
        $today = null;
        foreach ($series as $d) { if ($d['date'] === $day) { $today = $d; break; } }
        if ($today !== null) {
            $text .= 'Ping "' . $t['name'] . '" (' . $t['target'] . ")\r\n";
            $text .= '  avg min ' . $today['avgMin'] . ' ms / avg max ' . $today['avgMax'] . ' ms, loss ' . $today['lossPct']
                   . '% - ' . $today['ok'] . ' ok, ' . $today['bad'] . ' weak, ' . $today['out'] . ' down' . "\r\n";
        } else {
            $text .= 'Ping "' . $t['name'] . '" (' . $t['target'] . "): no measurements on " . $day . "\r\n";
        }
    }

    /* ---- speedtest (chart + description) ---- */
    $st = nc_speedtest_stats($fromDay, $day);
    $downPts = array(); $upPts = array();
    foreach ($st as $d) {
        $downPts[] = array('x' => date('d.m', strtotime($d['date'])), 'y' => (float)$d['avgDown']);
        $upPts[]   = array('x' => date('d.m', strtotime($d['date'])), 'y' => (float)$d['avgUp']);
    }
    if (count($st) > 0) {
        $attach[] = array(
            'name' => 'speedtest.svg', 'mime' => 'image/svg+xml',
            'data' => nc_svg_line_chart('Speedtest (7 days)',
                array(array('label' => 'down', 'color' => '#2cc05a', 'points' => $downPts),
                      array('label' => 'up', 'color' => '#7c3aed', 'points' => $upPts)), 'Mbps'),
            'inline' => true, 'cid' => 'st' . ($cid++),
        );
        $todaySt = null;
        foreach ($st as $d) { if ($d['date'] === $day) { $todaySt = $d; break; } }
        if ($todaySt !== null) {
            $text .= 'Speedtest: avg ' . $todaySt['avgDown'] . ' Mbps down / ' . $todaySt['avgUp']
                   . ' Mbps up, ' . $todaySt['runs'] . " run(s)\r\n";
        }
    } else {
        $text .= "Speedtest: no runs in the last 7 days.\r\n";
    }

    /* ---- ZIP with the FULL protocols of the day (uncompressed) ---- */
    $zip = new nc_ZipWriter();
    $zipCount = 0;
    foreach ($cfg['targets'] as $t) {
        $slug = nc_slug($t['name'], $cfg);
        $file = nc_ping_log_file($slug, $ts);
        if (is_file($file)) {
            $zip->addFile('ping-' . $slug . '-' . $day . '.txt', implode("\n", nc_read_lines($file)) . "\n");
            $zipCount++;
        }
    }
    $stFile = nc_speedtest_log_file($ts);
    if (is_file($stFile)) {
        $zip->addFile('speedtest-' . $day . '.txt', implode("\n", nc_read_lines($stFile)) . "\n");
        $zipCount++;
    }
    $text .= "\r\nAttached: statistics as SVG images (see above) and the complete\r\n"
           . 'protocol files of ' . $day . ' as an uncompressed ZIP (' . $zipCount . " file(s)).\r\n"
           . "The ZIP contains the full protocols of every target.\r\n";

    $attach[] = array(
        'name' => 'protocols-' . $day . '.zip', 'mime' => 'application/zip',
        'data' => $zip->finish(), 'inline' => false,
    );

    return array(
        'subject' => $cfg['email']['subject'] . ' - ' . $day,
        'text'    => $text,
        'attach'  => $attach,
    );
}

/* Sends the daily report (called by the monitor). Returns true on
   success; $err gets the error message otherwise. */
function nc_send_daily_report($cfg, $ts, &$err) {
    $err = '';
    if (empty($cfg['email']['enabled'])) { $err = 'e-mail report is disabled'; return false; }
    $report = nc_build_daily_report($cfg, $ts);
    $mail = array(
        'to'      => $cfg['email']['recipient'],
        'from'    => $cfg['email']['from'],
        'subject' => $report['subject'],
        'text'    => $report['text'],
        'attach'  => $report['attach'],
    );
    return nc_smtp_send($mail, $err);
}
