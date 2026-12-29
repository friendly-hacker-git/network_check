<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   SETTINGS  (Network Check)
   ============================================================================
   Only users with settings permission may open this page (see
   settings/php-auth-config.php, managed in the "Users" tab).

   Five tabs:
     - Ping targets : what is pinged, at which interval, with which pause
                      windows (exceptions without pings)
     - Speedtest    : at which days/times the Ookla CLI measures
     - Server       : network port, protocol retention, slow threshold,
                      packets per ping
     - Users         : login accounts + who may open the settings
     - Translation  : automatic UI translation service

   The target/speedtest/retention values are stored in
   data/monitor-config.json (read by the background monitor). Port and
   users are plain PHP config files, so they stay readable by hand.
   ============================================================================ */

require __DIR__ . '/../scripts/php-auth.php';
php_auth_guard_settings();

require __DIR__ . '/../scripts/autotranslate/i18n.php';
require __DIR__ . '/../scripts/lib.php';

/* ------------------------------------------------------------------ */
/*  Helpers                                                            */
/* ------------------------------------------------------------------ */

/* Builds the printed PHP file for the TRANSLATION settings. */
function render_translation_php($engine, $url) {
    $out  = "<?php\n";
    $out .= "/* ============================================================================\n";
    $out .= "   Made with Open Code (AI) for the world\n";
    $out .= "   TRANSLATION ENGINE CONFIG - written by the settings page (settings/index.php)\n";
    $out .= "   ============================================================================ */\n";
    $out .= "/* \$TRANSLATION_ENGINE decides which service translates the UI texts:\n";
    $out .= "      'auto'            -> LibreTranslate if reachable, otherwise\n";
    $out .= "                           MyMemory, then Google Cloud Translate\n";
    $out .= "      'mymemory'        -> always MyMemory (free web service)\n";
    $out .= "      'libretranslate'  -> always the own LibreTranslate server\n";
    $out .= "                           (\$LIBRETRANSLATE_URL)\n";
    $out .= "      'google'          -> always Google Cloud Translate\n";
    $out .= "      'none'            -> no translation (always English)\n";
    $out .= " */\n\n";
    $out .= "\$TRANSLATION_ENGINE = " . var_export($engine, true) . ";\n";
    $out .= "\n";
    $out .= "\$LIBRETRANSLATE_URL = " . var_export($url, true) . ";\n";
    return $out;
}

/* Paths of the config files. */
function auth_config_path() {
    return __DIR__ . '/php-auth-config.php';
}
function server_config_path() {
    return __DIR__ . '/server-config.php';
}

/* Reads the current users and settings permissions. */
function load_auth_config() {
    $AUTH_USERS = array();
    $AUTH_SETTINGS_USERS = array();
    if (is_file(auth_config_path())) {
        include auth_config_path();
    }
    $users = is_array($AUTH_USERS) ? $AUTH_USERS : array();
    $settingsUsers = is_array($AUTH_SETTINGS_USERS) ? $AUTH_SETTINGS_USERS : array();
    return array($users, $settingsUsers);
}

/* Builds the printed PHP file for the USER settings. */
/* Reads the login-bypass flag (true = page opens without any login). */
function load_login_bypass() {
    $AUTH_BYPASS = false;
    if (is_file(auth_config_path())) {
        include auth_config_path();
    }
    return !empty($AUTH_BYPASS);
}

function render_auth_php($users, $settingsUsers, $bypass) {
    $out  = "<?php\n";
    $out .= "/* Made with Open Code (AI) for the world */\n";
    $out .= "/* ============================================================================\n";
    $out .= "   LOGIN CREDENTIALS (written by the settings page, \"Users\" tab)\n";
    $out .= "   \$AUTH_USERS          USERNAME => PASSWORD\n";
    $out .= "   \$AUTH_SETTINGS_USERS users who may open the settings page\n";
    $out .= "   ============================================================================ */\n\n";
    $out .= "\$AUTH_USERS = " . var_export($users, true) . ";\n\n";
    $out .= "\$AUTH_SETTINGS_USERS = " . var_export($settingsUsers, true) . ";\n\n";
    $out .= "/* Login shown (false, default) or bypassed (true = the whole page\n";
    $out .= "   opens without any login - \"Users\" tab). */\n";
    $out .= "\$AUTH_BYPASS = " . (!empty($bypass) ? 'true' : 'false') . ";\n";
    return $out;
}

/* Reads the saved port of the built-in PHP server. */
function load_server_port() {
    $SERVER_PORT = 8087;
    if (is_file(server_config_path())) {
        include server_config_path();
    }
    $port = (int)$SERVER_PORT;
    return ($port >= 1 && $port <= 65535) ? $port : 8087;
}

/* Builds the printed PHP file for the SERVER settings. */
function render_server_php($port) {
    $out  = "<?php\n";
    $out .= "/* Made with Open Code (AI) for the world */\n";
    $out .= "/* ============================================================================\n";
    $out .= "   SERVER PORT (written by the settings page, \"Server\" tab)\n";
    $out .= "   ============================================================================\n";
    $out .= "   The start-server.sh supervisor reads this value and restarts the\n";
    $out .= "   built-in PHP server on the new port when this file changes.\n";
    $out .= "   ============================================================================ */\n\n";
    $out .= "\$SERVER_PORT = " . (int)$port . ";\n";
    return $out;
}

/* Saves text to a file. Returns an error message or '' on success. */
function save_file($path, $content) {
    if (!is_writable($path) && !is_writable(dirname($path))) {
        return 'The file is not writable: ' . basename($path)
             . ' (check file permissions / chmod).';
    }
    $ok = @file_put_contents($path, $content, LOCK_EX);
    if ($ok === false) {
        return 'Could not write the file: ' . basename($path);
    }
    return '';
}

/* Is this port free? The currently used port is always accepted. */
function port_is_available($port) {
    $current = isset($_SERVER['SERVER_PORT']) ? (int)$_SERVER['SERVER_PORT'] : 0;
    if ($port === $current) { return true; }

    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_server('tcp://0.0.0.0:' . $port, $errno, $errstr);
    if ($socket === false) { return false; }
    fclose($socket);
    return true;
}

/* Can this PHP process bind ports below 1024? */
function settings_is_root() {
    if (function_exists('posix_geteuid')) {
        return posix_geteuid() === 0;
    }
    return null;
}

/* Address that opens this settings page on the new port. */
function settings_url_for_port($port) {
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $hostname = $host;
    if (preg_match('/^\[(.+)\](?::\d+)?$/', $host, $m)) {
        $hostname = '[' . $m[1] . ']';
    } elseif (preg_match('/^([^:]+)(?::\d+)?$/', $host, $m)) {
        $hostname = $m[1];
    }

    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https' : 'http';
    $portPart = '';
    if (($scheme === 'http' && $port !== 80) || ($scheme === 'https' && $port !== 443)) {
        $portPart = ':' . $port;
    }

    $path = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/';
    return $scheme . '://' . $hostname . $portPart . $path . '?tab=server&saved=1';
}

/* ------------------------------------------------------------------ */
/*  Handle POST                                                        */
/* ------------------------------------------------------------------ */

$msg = '';
$msgType = '';
$restartUrl = '';
$formTab = 'targets';

/* CSRF token for every settings form (same session key as the main page). */
if (empty($_SESSION['nc_csrf'])) {
    $_SESSION['nc_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['nc_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf']) || !hash_equals($csrf, (string)$_POST['csrf'])) {
        $msg = t('err.csrf');
        $msgType = 'error';
        $action = '';
    } else {
        $action = isset($_POST['action']) ? (string)$_POST['action'] : '';
    }

    /* ---------------- Targets tab ---------------- */
    if ($action === 'save_targets') {
        $formTab = 'targets';
        $cfg = nc_load_config();

        $names     = isset($_POST['t_name']) && is_array($_POST['t_name']) ? array_values($_POST['t_name']) : array();
        $hosts     = isset($_POST['t_host']) && is_array($_POST['t_host']) ? array_values($_POST['t_host']) : array();
        $intervals = isset($_POST['t_interval']) && is_array($_POST['t_interval']) ? array_values($_POST['t_interval']) : array();
        $ids       = isset($_POST['t_id']) && is_array($_POST['t_id']) ? array_values($_POST['t_id']) : array();
        $rowIdxs   = isset($_POST['t_rowidx']) && is_array($_POST['t_rowidx']) ? array_values($_POST['t_rowidx']) : array();
        $enabled   = isset($_POST['t_enabled']) && is_array($_POST['t_enabled']) ? $_POST['t_enabled'] : array();
        $pauseIn   = isset($_POST['tp']) && is_array($_POST['tp']) ? $_POST['tp'] : array();

        $newTargets = array();
        $error = '';
        $seenNames = array();

        foreach ($names as $i => $rawName) {
            $name = trim((string)$rawName);
            $host = trim(isset($hosts[$i]) ? (string)$hosts[$i] : '');
            $interval = (int)(isset($intervals[$i]) ? $intervals[$i] : 60);
            $id = isset($ids[$i]) && $ids[$i] !== '' ? (string)$ids[$i] : '';
            $rowIdx = isset($rowIdxs[$i]) ? (string)$rowIdxs[$i] : (string)$i;

            if ($name === '' && $host === '') { continue; }
            if ($name === '') { $error = t('err.target.name'); break; }
            if ($host === '') { $error = t('err.target.host'); break; }
            if (isset($seenNames[$name])) { $error = t('err.target.duplicate'); break; }
            $seenNames[$name] = true;
            if ($interval < 10) { $interval = 10; }

            $pauses = array();
            if (isset($pauseIn[$rowIdx]) && is_array($pauseIn[$rowIdx])) {
                foreach ($pauseIn[$rowIdx] as $p) {
                    if (!is_array($p)) { continue; }
                    $pauses[] = array(
                        'days' => isset($p['days']) && is_array($p['days']) ? $p['days'] : array(),
                        'from' => isset($p['from']) ? (string)$p['from'] : '',
                        'to'   => isset($p['to'])   ? (string)$p['to']   : '',
                    );
                }
            }

            $newTargets[] = array(
                'id'       => $id,
                'name'     => $name,
                'target'   => $host,
                'interval' => $interval,
                'pauses'   => nc_clean_pauses($pauses),
                'enabled'  => in_array($rowIdx, $enabled, true),
            );
        }

        if ($error === '') {
            /* keep stable ids for unchanged rows, new ids for new rows */
            $oldIds = array();
            foreach ($cfg['targets'] as $ot) { $oldIds[$ot['name']] = $ot['id']; }
            foreach ($newTargets as $k => $nt) {
                if ($nt['id'] === '') {
                    $newTargets[$k]['id'] = isset($oldIds[$nt['name']]) ? $oldIds[$nt['name']] : nc_new_id('t');
                }
            }
            $cfg['targets'] = $newTargets;
            if (nc_save_config($cfg)) {
                $msg = t('msg.targets_saved');
                $msgType = 'ok';
            } else {
                $msg = 'Could not write data/monitor-config.json';
                $msgType = 'error';
            }
        } else {
            $msg = $error;
            $msgType = 'error';
        }
    }

    /* ---------------- Speedtest tab ---------------- */
    if ($action === 'save_speedtest') {
        $formTab = 'speedtest';
        $cfg = nc_load_config();

        $timeIn = isset($_POST['se']) && is_array($_POST['se']) ? $_POST['se'] : array();
        $enabled = !empty($_POST['st_enabled']);

        $entries = array();
        foreach ($timeIn as $e) {
            if (!is_array($e)) { continue; }
            $time = isset($e['time']) ? (string)$e['time'] : '';
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) { continue; }
            $days = isset($e['days']) && is_array($e['days']) ? $e['days'] : array();
            $clean = nc_clean_days(array('days' => $days));
            if (count($clean) === 0) { continue; }
            $entries[] = array(
                'id' => isset($e['id']) && $e['id'] !== '' ? (string)$e['id'] : nc_new_id('st'),
                'days' => $clean,
                'time' => $time,
                'enabled' => true,
            );
        }

        $cfg['speedtest'] = array('enabled' => $enabled, 'entries' => $entries);
        if (nc_save_config($cfg)) {
            $msg = t('msg.speedtest_saved');
            $msgType = 'ok';
        } else {
            $msg = 'Could not write data/monitor-config.json';
            $msgType = 'error';
        }
    }

    /* ---------------- Server tab (port + retention etc.) ---------------- */
    if ($action === 'save_server') {
        $formTab = 'server';
        $rawPort = isset($_POST['server_port']) ? trim((string)$_POST['server_port']) : '';
        $newPort = preg_match('/^\d{1,5}$/', $rawPort) ? (int)$rawPort : 0;
        $currentPort = load_server_port();
        $error = '';

        if ($newPort < 1 || $newPort > 65535) {
            $error = t('err.port.range');
        } elseif ($newPort !== $currentPort && !port_is_available($newPort)) {
            $error = t('err.port.used');
        } elseif ($newPort !== $currentPort && $newPort < 1024 && settings_is_root() === false) {
            $error = t('err.port.root');
        }

        /* Retention / slow threshold / packets per ping go into the
           monitor configuration (data/monitor-config.json). */
        $retention = isset($_POST['retention_days']) ? (int)$_POST['retention_days'] : 90;
        $slowMs    = isset($_POST['slow_ms']) ? (int)$_POST['slow_ms'] : 200;
        $pingCount = isset($_POST['ping_count']) ? (int)$_POST['ping_count'] : 5;
        /* Never allow the protocol retention to fall below the e-mail
           interval (currently 1 day = daily report). */
        $retention = nc_clean_retention_days($retention);
        if ($slowMs < 1)       { $slowMs = 1; }
        if ($slowMs > 5000)    { $slowMs = 5000; }
        if ($pingCount < 1)    { $pingCount = 1; }
        if ($pingCount > 50)   { $pingCount = 50; }

        if ($error !== '') {
            $msg = $error;
            $msgType = 'error';
        } else {
            $cfg = nc_load_config();
            $cfg['retention_days'] = $retention;
            $cfg['slow_ms'] = $slowMs;
            $cfg['ping_count'] = $pingCount;
            if (!nc_save_config($cfg)) {
                $msg = 'Could not write data/monitor-config.json';
                $msgType = 'error';
            } elseif ($newPort === $currentPort) {
                $msg = t('msg.server_unchanged');
                $msgType = 'ok';
            } else {
                $err = save_file(server_config_path(), render_server_php($newPort));
                if ($err !== '') {
                    $msg = $err;
                    $msgType = 'error';
                } else {
                    $restartUrl = settings_url_for_port($newPort);
                    $msg = t('msg.server_saved');
                    $msgType = 'ok';

                    /* The supervisor watches this file and restarts the PHP
                       server. Write it after the response was sent. */
                    $restartFile = dirname(__DIR__, 2) . '/data/restart-request';
                    register_shutdown_function(function () use ($restartFile) {
                        $dir = dirname($restartFile);
                        if (!is_dir($dir)) { @mkdir($dir, 0770, true); }
                        @file_put_contents($restartFile, (string)time(), LOCK_EX);
                    });
                }
            }
        }
    }

    /* ---------------- E-Mail tab (daily report) ---------------- */
    if ($action === 'save_email') {
        $formTab = 'email';
        $email = array(
            'enabled'    => isset($_POST['mail_enabled']),
            'host'       => isset($_POST['mail_host']) ? trim((string)$_POST['mail_host']) : '',
            'port'       => isset($_POST['mail_port']) ? trim((string)$_POST['mail_port']) : '587',
            'encryption' => isset($_POST['mail_encryption']) ? (string)$_POST['mail_encryption'] : 'auto',
            'user'       => isset($_POST['mail_user']) ? trim((string)$_POST['mail_user']) : '',
            'pass'       => isset($_POST['mail_pass']) ? (string)$_POST['mail_pass'] : '',
            'from'       => isset($_POST['mail_from']) ? trim((string)$_POST['mail_from']) : '',
            'recipient'  => isset($_POST['mail_recipient']) ? trim((string)$_POST['mail_recipient']) : '',
            'subject'    => isset($_POST['mail_subject']) ? trim((string)$_POST['mail_subject']) : 'Network Check report',
            'daily_time' => isset($_POST['mail_daily']) ? trim((string)$_POST['mail_daily']) : '20:00',
        );

        /* Validation (only when the report is switched on). */
        if ($email['enabled'] && $email['host'] === '') {
            $msg = t('err.mail.host');
            $msgType = 'error';
        } elseif ($email['enabled'] && $email['recipient'] === '') {
            $msg = t('err.mail.recipient');
            $msgType = 'error';
        } elseif ($email['enabled'] && !preg_match('/^\d{2}:\d{2}$/', $email['daily_time'])) {
            $msg = t('err.mail.time');
            $msgType = 'error';
        } else {
            $cfg = nc_load_config();
            $cfg['email'] = nc_clean_email($email);
            if (!nc_save_config($cfg)) {
                $msg = 'Could not write data/monitor-config.json';
                $msgType = 'error';
            } else {
                /* Saved. Now the test mail (requirement: after every save).
                   The result is shown as a push banner ON THE DASHBOARD. */
                if (empty($cfg['email']['enabled'])) {
                    header('Location: ../index.php?push=off');
                    exit;
                }
                if ($cfg['email']['host'] === '') {
                    header('Location: ../index.php?push=nohost');
                    exit;
                }
                $mailErr = '';
                $test = array(
                    'to'      => $cfg['email']['recipient'],
                    'from'    => $cfg['email']['from'],
                    'subject' => $cfg['email']['subject'] . ' - test',
                    'text'    => "This is a test mail from Network Check.\r\nIf you can read this, the daily report e-mail works.",
                    'attach'  => array(),
                );
                if (nc_smtp_send($test, $mailErr)) {
                    header('Location: ../index.php?push=ok');
                    exit;
                }
                header('Location: ../index.php?push=fail&err=' . rawurlencode($mailErr));
                exit;
            }
        }
    }

    /* ---------------- Users tab ---------------- */
    if ($action === 'save_users') {
        $formTab = 'users';
        list($oldUsers, $oldSettingsUsers) = load_auth_config();

        $names     = isset($_POST['user_name']) && is_array($_POST['user_name']) ? $_POST['user_name'] : array();
        $passwords = isset($_POST['user_pass']) && is_array($_POST['user_pass']) ? $_POST['user_pass'] : array();
        $allowed   = isset($_POST['user_settings']) && is_array($_POST['user_settings']) ? $_POST['user_settings'] : array();

        $newUsers = array();
        $newSettingsUsers = array();
        $error = '';
        $seen = array();

        foreach ($names as $i => $rawName) {
            $name = trim((string)$rawName);
            $pass = isset($passwords[$i]) ? (string)$passwords[$i] : '';

            if ($name === '') {
                $error = t('err.user.empty');
                break;
            }
            if (isset($seen[$name])) {
                $error = t('err.user.duplicate');
                break;
            }
            $seen[$name] = true;

            /* An empty password on an existing row keeps the old password. */
            if ($pass === '' && isset($oldUsers[$name])) {
                $pass = (string)$oldUsers[$name];
            }
            if ($pass === '') {
                $error = t('err.user.password');
                break;
            }

            $newUsers[$name] = $pass;
            if (in_array($name, $allowed, true)) {
                $newSettingsUsers[$name] = 1;
            }
        }

        if ($error === '' && count($newUsers) === 0) {
            $error = t('err.user.empty');
        }
        if ($error === '' && count($newUsers) === 1) {
            /* The only user always keeps settings access. */
            $only = key($newUsers);
            $newSettingsUsers = array($only => 1);
        }
        if ($error === '' && count($newSettingsUsers) === 0) {
            $error = t('err.user.settings');
        }

        if ($error !== '') {
            $msg = $error;
            $msgType = 'error';
        } else {
            $err = save_file(auth_config_path(), render_auth_php($newUsers, $newSettingsUsers, isset($_POST['login_mode']) && $_POST['login_mode'] === 'bypass'));
            if ($err !== '') {
                $msg = $err;
                $msgType = 'error';
            } else {
                $msg = t('msg.users_saved');
                $msgType = 'ok';
            }
        }
    }

    /* ---------------- Translation tab ---------------- */
    if ($action === 'save_translation') {
        $formTab = 'translation';
        $engine = isset($_POST['translation_engine']) ? $_POST['translation_engine'] : '';
        if (!in_array($engine, array('auto', 'none', 'mymemory', 'libretranslate', 'google'), true)) {
            $engine = 'auto';
        }

        $url = isset($_POST['libretranslate_url']) ? trim((string)$_POST['libretranslate_url']) : '';

        /* "Only LibreTranslate" needs a server address. If it is empty,
           the current server (this page) with port 5000 is used. */
        if ($engine === 'libretranslate' && $url === '') {
            $url = i18n_default_lt_url();
        }
        /* Add the missing "http://" so the address always works. */
        if ($url !== '' && stripos($url, '://') === false) {
            $url = 'http://' . $url;
        }

        /* Invalidate the LibreTranslate availability check (session cache). */
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        unset($_SESSION['i18n_lt_ok']);

        $err = save_file(__DIR__ . '/translation-config.php', render_translation_php($engine, $url));
        if ($err !== '') {
            $msg = $err;
            $msgType = 'error';
        } else {
            /* The engine config is cached per request. Reload it NOW so the
               page below immediately shows the freshly saved engine. */
            i18n_translation_config(true);
            $msg = t('msg.translation_saved');
            $msgType = 'ok';
        }
    }
}

$tab = isset($_GET['tab']) ? (string)$_GET['tab'] : $formTab;
if (!in_array($tab, array('targets', 'speedtest', 'server', 'email', 'users', 'translation'), true)) {
    $tab = 'targets';
}

/* ------------------------------------------------------------------ */
/*  Load the current values for display                                */
/* ------------------------------------------------------------------ */

$trCfg    = i18n_translation_config();
$trEngine = $trCfg['engine'];
$trUrl    = $trCfg['url'];

$trStatus   = i18n_service_status();
$trServices = array(
    'libretranslate' => t('tr.service.libre'),
    'mymemory'       => t('tr.service.mymemory'),
    'google'         => t('tr.service.google'),
);
$trReach = array();
foreach (array('libretranslate', 'mymemory', 'google') as $svc) {
    $trReach[$svc] = i18n_service_reachable($svc);
}

/* ----- Monitor configuration + users + server values ----- */
$ncConfig     = nc_load_config();
$stAvailable  = nc_speedtest_available();
list($authUsers, $authSettingsUsers) = load_auth_config();
$serverPort = load_server_port();
$serverIsRoot = settings_is_root();
$emailCfg = $ncConfig['email'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['saved'])) {
    $msg = t('msg.server_saved');
    $msgType = 'ok';
    $tab = 'server';
}

/* Translated texts for the JavaScript tab logic. */
$js_settings = array(
    'userNeedOne'     => t('err.user.empty'),
    'restartUrl'      => $restartUrl,
    'targetDelete'    => t('target.delete.confirm'),
    'pauseAdd'        => t('target.pause.add'),
    'pauseDelete'     => t('st.delete'),
    'dayNames'        => array(
        1 => t('day.1'), 2 => t('day.2'), 3 => t('day.3'), 4 => t('day.4'),
        5 => t('day.5'), 6 => t('day.6'), 7 => t('day.7'),
    ),
);

/* Translated texts for the JavaScript part (translation status bar). */
$js_i18n = array(
    'trStatusNone'      => t('tr.status.none'),
    'trStatusError'     => t('tr.status.error'),
    'trStatusAuto'      => t('tr.status.auto'),
    'trStatusReachable' => t('tr.status.reachable'),
    'trReach'           => $trReach,
    'trServices'        => $trServices,
);

/* Server-rendered day checkboxes (used by targets + speedtest rows). */
function nc_day_checks($nameBase, $selected, $idBase) {
    $out = '';
    for ($d = 1; $d <= 7; $d++) {
        $id = $idBase . '-' . $d;
        $checked = in_array($d, $selected, true) ? ' checked' : '';
        $out .= '<label class="day-check" for="' . $id . '">'
            . '<input type="checkbox" id="' . $id . '" name="' . $nameBase . '[]" value="' . $d . '"' . $checked . ' />'
            . t('day.' . $d) . '</label>';
    }
    return $out;
}
?>
<!DOCTYPE html>
<!-- Made with Open Code (AI) for the world -->
<html lang="<?php echo i18n_html_lang(); ?>" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <base />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo t('page.settings.title'); ?></title>

  <!-- Applies the saved color scheme BEFORE the page is drawn. -->
  <script type="text/javascript">
    (function(){
      var theme = localStorage.getItem('theme');
      if (!theme) {
        theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) ? 'light' : 'dark';
      }
      document.documentElement.setAttribute('data-theme', theme);
    })();
  </script>

  <!-- Favicon block -->
  <link rel="shortcut icon" href="../../systemdata/images/Favicon/favicon.ico">
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon.png" sizes="32x32">
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon128.png" sizes="128x128">
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon192.png" sizes="192x192">
  <link rel="apple-touch-icon" sizes="180x180" href="../../systemdata/images/Favicon/apple-touch-icon.png">
  <meta name="theme-color" content="#000000">
  <!-- End favicon block -->

  <!-- Made with Open Code (AI) for the world -->

  <!-- CSS stuff -->
  <link rel="stylesheet" href="../../systemdata/css/base.layout.css?v=4" type="text/css" media="all" />
</head>

<body class="no-js tmpl-index html-default layout-1col_3 lang-<?php echo i18n_html_lang(); ?> page-settings">

  <script type="text/javascript">document.body.className=(document.body.className.replace(/(\s|^)no-js(\s|$)/, '$1$2') + ' js').replace(/^\s+|\s+$/g, "");</script>
  <a id="top" class="skiplink-anchor"></a>

  <noscript class="jswarn-global jsremove">
    <div>
      <strong><?php echo t('noscript.1'); ?></strong><br /><?php echo t('noscript.2'); ?>
    </div>
  </noscript>

  <div class="ym-column">
  <div class="ym-col3" role="main">
  <div class="ym-cbox ym-clearfix">
  <div class="ym-contain-fl">
    <a id="content" name="content" class="skiplink-anchor"></a>

    <!-- Header: centered title, back left, gear + theme switch right. -->
    <header class="page-header status-header">
      <div class="header-left">
        <a href="../" class="logout-btn back-btn" title="<?php echo t('header.back'); ?>">&larr; <?php echo t('header.back'); ?></a>
        <a href="../scripts/logout.php" class="logout-btn" title="<?php echo t('header.logout'); ?>"><?php echo t('header.logout'); ?></a>
      </div>
      <h1 class="page-title status-title"><?php echo t('page.settings.title'); ?></h1>
      <div class="header-actions">
        <a href="../index.php" class="theme-toggle settings-btn" aria-label="<?php echo t('page.nc.title'); ?>" title="<?php echo t('page.nc.title'); ?>">
          <img class="theme-icon" src="../../systemdata/images/Buttons_etc/gear.svg" alt="" />
        </a>
        <button type="button" id="theme-toggle" class="theme-toggle" aria-label="<?php echo t('header.theme'); ?>">
          <img class="theme-icon theme-moon" src="../../systemdata/images/Buttons_etc/moon.svg" alt="" />
          <img class="theme-icon theme-sun"  src="../../systemdata/images/Buttons_etc/sun.svg"  alt="" />
        </button>
      </div>
    </header>

    <div class="item-page settings-page">

      <?php if ($msg !== '') { ?>
        <div class="notice <?php echo $msgType; ?>"><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></div>
      <?php } ?>

      <?php if ($restartUrl !== '') { ?>
        <div class="notice ok">
          <a href="<?php echo htmlspecialchars($restartUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php echo t('server.open_new'); ?></a>
        </div>
      <?php } ?>

      <nav class="sett-tabs" role="tablist" aria-label="<?php echo t('page.settings.title'); ?>">
        <button type="button" class="sett-tab <?php echo $tab === 'targets' ? 'is-active' : ''; ?>" data-sett-tab="targets" role="tab" aria-selected="<?php echo $tab === 'targets' ? 'true' : 'false'; ?>"><?php echo t('sett.tab.targets'); ?></button>
        <button type="button" class="sett-tab <?php echo $tab === 'speedtest' ? 'is-active' : ''; ?>" data-sett-tab="speedtest" role="tab" aria-selected="<?php echo $tab === 'speedtest' ? 'true' : 'false'; ?>"><?php echo t('sett.tab.speedtest'); ?></button>
        <button type="button" class="sett-tab <?php echo $tab === 'server' ? 'is-active' : ''; ?>" data-sett-tab="server" role="tab" aria-selected="<?php echo $tab === 'server' ? 'true' : 'false'; ?>"><?php echo t('sett.tab.server'); ?></button>
        <button type="button" class="sett-tab <?php echo $tab === 'email' ? 'is-active' : ''; ?>" data-sett-tab="email" role="tab" aria-selected="<?php echo $tab === 'email' ? 'true' : 'false'; ?>"><?php echo t('sett.tab.email'); ?></button>
        <button type="button" class="sett-tab <?php echo $tab === 'users' ? 'is-active' : ''; ?>" data-sett-tab="users" role="tab" aria-selected="<?php echo $tab === 'users' ? 'true' : 'false'; ?>"><?php echo t('sett.tab.users'); ?></button>
        <button type="button" class="sett-tab <?php echo $tab === 'translation' ? 'is-active' : ''; ?>" data-sett-tab="translation" role="tab" aria-selected="<?php echo $tab === 'translation' ? 'true' : 'false'; ?>"><?php echo t('sett.tab.translation'); ?></button>
      </nav>

      <!-- ========================= PING TARGETS ========================= -->
      <section class="sett-panel <?php echo $tab === 'targets' ? 'is-active' : ''; ?>" data-sett-panel="targets">
        <form method="post" action="index.php?tab=targets" id="targets-form">
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
          <input type="hidden" name="action" value="save_targets" />

          <div class="sett-list" id="target-list">
            <?php
            $rowCounter = 0;
            foreach ($ncConfig['targets'] as $tgt):
                $rowIdx = (string)$rowCounter;
                $rowCounter++;
            ?>
            <div class="sett-row" data-target-row data-rowidx="<?php echo $rowIdx; ?>">
              <input type="hidden" name="t_rowidx[]" value="<?php echo $rowIdx; ?>" />
              <input type="hidden" name="t_id[]" value="<?php echo htmlspecialchars($tgt['id'], ENT_QUOTES, 'UTF-8'); ?>" />
              <div class="sett-row-head">
                <span class="row-title"><?php echo htmlspecialchars($tgt['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                <div class="row-actions">
                  <button type="button" class="icon-btn danger js-del-target" title="<?php echo t('target.delete'); ?>">
                    <img class="icon-delete" src="../../systemdata/images/Buttons_etc/trash.svg" alt="<?php echo t('target.delete'); ?>" />
                  </button>
                </div>
              </div>
              <div class="sett-row-body">
                <div class="field-grid">
                  <div class="field">
                    <label><?php echo t('target.name'); ?></label>
                    <input type="text" name="t_name[]" value="<?php echo htmlspecialchars($tgt['name'], ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off" />
                  </div>
                  <div class="field">
                    <label><?php echo t('target.host'); ?></label>
                    <input type="text" name="t_host[]" value="<?php echo htmlspecialchars($tgt['target'], ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off" />
                  </div>
                  <div class="field">
                    <label><?php echo t('target.interval'); ?></label>
                    <input type="number" name="t_interval[]" min="10" step="1" value="<?php echo (int)$tgt['interval']; ?>" />
                  </div>
                </div>
                <div class="field-check">
                  <input type="checkbox" name="t_enabled[]" id="te-<?php echo $rowIdx; ?>" value="<?php echo $rowIdx; ?>" <?php echo !empty($tgt['enabled']) ? 'checked' : ''; ?> />
                  <label for="te-<?php echo $rowIdx; ?>"><?php echo t('target.enabled'); ?></label>
                </div>

                <div class="nc-pauses">
                  <p class="sett-subtitle"><?php echo t('target.pauses'); ?></p>
                  <p class="sett-hint"><?php echo t('target.pause.hint'); ?></p>
                  <div class="nc-pause-list" data-pause-list>
                    <?php
                    $pCounter = 100;
                    foreach ($tgt['pauses'] as $pz):
                        $pIdx = (string)$pCounter;
                        $pCounter++;
                    ?>
                    <div class="nc-pause-row" data-pause-row>
                      <div class="nc-pause-days">
                        <?php echo nc_day_checks('tp[' . $rowIdx . '][' . $pIdx . '][days]', $pz['days'], 'tp-' . $rowIdx . '-' . $pIdx); ?>
                      </div>
                      <div class="nc-pause-times">
                        <label><?php echo t('target.pause.from'); ?>
                          <input type="time" name="tp[<?php echo $rowIdx; ?>][<?php echo $pIdx; ?>][from]" value="<?php echo htmlspecialchars($pz['from'], ENT_QUOTES, 'UTF-8'); ?>" />
                        </label>
                        <label><?php echo t('target.pause.to'); ?>
                          <input type="time" name="tp[<?php echo $rowIdx; ?>][<?php echo $pIdx; ?>][to]" value="<?php echo htmlspecialchars($pz['to'], ENT_QUOTES, 'UTF-8'); ?>" />
                        </label>
                        <button type="button" class="nc-btn js-del-pause">&times; <?php echo t('st.delete'); ?></button>
                      </div>
                    </div>
                    <?php endforeach; ?>
                  </div>
                  <button type="button" class="add-row js-add-pause">+ <?php echo t('target.pause.add'); ?></button>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
            <?php if (count($ncConfig['targets']) === 0) { ?>
              <p class="sett-hint" id="targets-empty"><?php echo t('target.empty'); ?></p>
            <?php } ?>
          </div>

          <button type="button" class="add-row" id="add-target" title="<?php echo t('target.add'); ?>">+ <?php echo t('target.add'); ?></button>

          <div class="save-bar">
            <input type="submit" value="<?php echo t('btn.save.targets'); ?>" />
          </div>
        </form>
      </section>

      <!-- ========================== SPEEDTEST ========================== -->
      <section class="sett-panel <?php echo $tab === 'speedtest' ? 'is-active' : ''; ?>" data-sett-panel="speedtest">
        <form method="post" action="index.php?tab=speedtest" id="speedtest-form">
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
          <input type="hidden" name="action" value="save_speedtest" />

          <div class="sett-list">
            <div class="sett-row">
              <div class="sett-row-body">
                <div class="sett-subtitle-row">
                  <label class="sett-subtitle"><?php echo t('nc.speedtest.heading'); ?></label>
                </div>
                <p class="sett-hint">
                  <?php echo $stAvailable ? t('nc.speedtest.installed') : t('nc.speedtest.missing'); ?>
                </p>
                <?php if (!$stAvailable) { ?>
                  <p class="sett-hint"><a href="https://www.speedtest.net/apps/cli" target="_blank" rel="noopener">https://www.speedtest.net/apps/cli</a></p>
                <?php } ?>
                <div class="field-check">
                  <input type="checkbox" name="st_enabled" id="st-enabled" <?php echo !empty($ncConfig['speedtest']['enabled']) ? 'checked' : ''; ?> />
                  <label for="st-enabled"><?php echo t('st.enabled'); ?></label>
                </div>

                <div id="st-list">
                  <?php
                  $stCounter = 0;
                  foreach ($ncConfig['speedtest']['entries'] as $e):
                      $eIdx = (string)(200 + $stCounter);
                      $stCounter++;
                  ?>
                  <div class="nc-st-row" data-st-row>
                    <input type="hidden" name="se[<?php echo $eIdx; ?>][id]" value="<?php echo htmlspecialchars($e['id'], ENT_QUOTES, 'UTF-8'); ?>" />
                    <div class="nc-pause-days">
                      <?php echo nc_day_checks('se[' . $eIdx . '][days]', $e['days'], 'se-' . $eIdx); ?>
                    </div>
                    <div class="nc-pause-times">
                      <label><?php echo t('st.time'); ?>
                        <input type="time" name="se[<?php echo $eIdx; ?>][time]" value="<?php echo htmlspecialchars($e['time'], ENT_QUOTES, 'UTF-8'); ?>" />
                      </label>
                      <button type="button" class="nc-btn js-del-st">&times; <?php echo t('st.delete'); ?></button>
                    </div>
                  </div>
                  <?php endforeach; ?>
                  <?php if (count($ncConfig['speedtest']['entries']) === 0) { ?>
                    <p class="sett-hint" id="st-empty"><?php echo t('st.empty'); ?></p>
                  <?php } ?>
                </div>
                <button type="button" class="add-row" id="add-st">+ <?php echo t('st.add'); ?></button>
              </div>
            </div>
          </div>

          <div class="save-bar">
            <input type="submit" value="<?php echo t('btn.save.speedtest'); ?>" />
          </div>
        </form>
      </section>

      <!-- ============================ SERVER ============================ -->
      <section class="sett-panel <?php echo $tab === 'server' ? 'is-active' : ''; ?>" data-sett-panel="server">
        <form method="post" action="index.php?tab=server" id="server-form">
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
          <input type="hidden" name="action" value="save_server" />

          <div class="sett-list">
            <div class="sett-row">
              <div class="sett-row-body">
                <div class="sett-subtitle-row">
                  <label class="sett-subtitle" for="server-port"><?php echo t('server.port'); ?></label>
                </div>
                <p class="sett-hint"><?php echo t('server.port.desc'); ?></p>
                <div class="field">
                  <label for="server-port"><?php echo t('server.port'); ?></label>
                  <input type="number" id="server-port" name="server_port" min="1" max="65535" value="<?php echo (int)$serverPort; ?>" />
                </div>
                <p class="sett-hint"><?php echo t('server.port.restart'); ?></p>
                <p class="sett-hint">
                  <?php echo t('server.port.admin'); ?>:
                  <?php
                  if ($serverIsRoot === true) {
                      echo t('server.root.yes');
                  } elseif ($serverIsRoot === false) {
                      echo t('server.root.no');
                  } else {
                      echo t('server.root.unknown');
                  }
                  ?>
                </p>
              </div>
            </div>

            <div class="sett-row">
              <div class="sett-row-body">
                <div class="sett-subtitle-row">
                  <label class="sett-subtitle" for="retention-days"><?php echo t('server.retention'); ?></label>
                </div>
                <p class="sett-hint"><?php echo t('server.retention.desc'); ?></p>
                <div class="field">
                  <label for="retention-days"><?php echo t('server.retention'); ?></label>
                  <input type="number" id="retention-days" name="retention_days" min="<?php echo (int)nc_email_interval_days(); ?>" max="3650" value="<?php echo (int)$ncConfig['retention_days']; ?>" />
                </div>
              </div>
            </div>

            <div class="sett-row">
              <div class="sett-row-body">
                <div class="sett-subtitle-row">
                  <label class="sett-subtitle" for="slow-ms"><?php echo t('server.slow'); ?></label>
                </div>
                <p class="sett-hint"><?php echo t('server.slow.desc'); ?></p>
                <div class="field">
                  <label for="slow-ms"><?php echo t('server.slow'); ?></label>
                  <input type="number" id="slow-ms" name="slow_ms" min="1" max="5000" value="<?php echo (int)$ncConfig['slow_ms']; ?>" />
                </div>
              </div>
            </div>

            <div class="sett-row">
              <div class="sett-row-body">
                <div class="sett-subtitle-row">
                  <label class="sett-subtitle" for="ping-count"><?php echo t('server.pingcount'); ?></label>
                </div>
                <p class="sett-hint"><?php echo t('server.pingcount.desc'); ?></p>
                <div class="field">
                  <label for="ping-count"><?php echo t('server.pingcount'); ?></label>
                  <input type="number" id="ping-count" name="ping_count" min="1" max="50" value="<?php echo (int)$ncConfig['ping_count']; ?>" />
                </div>
              </div>
            </div>
          </div>

          <div class="save-bar">
            <input type="submit" value="<?php echo t('btn.save.server'); ?>" />
          </div>
        </form>
      </section>

      <!-- ============================ E-MAIL ============================ -->
      <section class="sett-panel <?php echo $tab === 'email' ? 'is-active' : ''; ?>" data-sett-panel="email">
        <form method="post" action="index.php?tab=email" id="email-form">
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
          <input type="hidden" name="action" value="save_email" />

          <div class="sett-list">

            <div class="sett-row">
              <div class="sett-row-body">
                <div class="sett-subtitle-row">
                  <label class="sett-subtitle" for="mail-enabled"><?php echo t('mail.enabled'); ?></label>
                </div>
                <p class="sett-hint"><?php echo t('mail.enabled.desc'); ?></p>
                <label class="field-check">
                  <input type="checkbox" id="mail-enabled" name="mail_enabled" value="1" <?php echo !empty($emailCfg['enabled']) ? 'checked' : ''; ?> />
                  <?php echo t('mail.enabled'); ?>
                </label>
              </div>
            </div>

            <div class="sett-row">
              <div class="sett-row-body">
                <div class="sett-subtitle-row">
                  <label class="sett-subtitle" for="mail-host"><?php echo t('mail.host'); ?></label>
                </div>
                <p class="sett-hint"><?php echo t('mail.host.desc'); ?></p>
                <div class="field-grid">
                  <div class="field">
                    <label for="mail-host"><?php echo t('mail.host'); ?></label>
                    <input type="text" id="mail-host" name="mail_host" value="<?php echo htmlspecialchars($emailCfg['host'], ENT_QUOTES, 'UTF-8'); ?>" />
                  </div>
                  <div class="field">
                    <label for="mail-port"><?php echo t('mail.port'); ?></label>
                    <input type="number" id="mail-port" name="mail_port" min="1" max="65535" value="<?php echo (int)$emailCfg['port']; ?>" />
                  </div>
                </div>
                <div class="field">
                  <label for="mail-encryption"><?php echo t('mail.encryption'); ?></label>
                  <select id="mail-encryption" name="mail_encryption">
                    <?php
                    $encs = array('auto' => t('mail.enc.auto'), 'ssl' => t('mail.enc.ssl'), 'starttls' => t('mail.enc.starttls'), 'none' => t('mail.enc.none'));
                    foreach ($encs as $k => $label) {
                        echo '<option value="' . $k . '"' . ($emailCfg['encryption'] === $k ? ' selected' : '') . '>' . $label . '</option>';
                    }
                    ?>
                  </select>
                </div>
                <div class="field-grid">
                  <div class="field">
                    <label for="mail-user"><?php echo t('mail.user'); ?></label>
                    <input type="text" id="mail-user" name="mail_user" autocomplete="off" value="<?php echo htmlspecialchars($emailCfg['user'], ENT_QUOTES, 'UTF-8'); ?>" />
                  </div>
                  <div class="field">
                    <label for="mail-pass"><?php echo t('mail.pass'); ?></label>
                    <input type="password" id="mail-pass" name="mail_pass" autocomplete="new-password" value="<?php echo htmlspecialchars($emailCfg['pass'], ENT_QUOTES, 'UTF-8'); ?>" />
                  </div>
                </div>
              </div>
            </div>

            <div class="sett-row">
              <div class="sett-row-body">
                <div class="sett-subtitle-row">
                  <label class="sett-subtitle" for="mail-from"><?php echo t('mail.from'); ?></label>
                </div>
                <p class="sett-hint"><?php echo t('mail.from.desc'); ?></p>
                <div class="field-grid">
                  <div class="field">
                    <label for="mail-from"><?php echo t('mail.from'); ?></label>
                    <input type="text" id="mail-from" name="mail_from" value="<?php echo htmlspecialchars($emailCfg['from'], ENT_QUOTES, 'UTF-8'); ?>" />
                  </div>
                  <div class="field">
                    <label for="mail-recipient"><?php echo t('mail.recipient'); ?></label>
                    <input type="text" id="mail-recipient" name="mail_recipient" value="<?php echo htmlspecialchars($emailCfg['recipient'], ENT_QUOTES, 'UTF-8'); ?>" />
                  </div>
                </div>
                <p class="sett-hint"><?php echo t('mail.recipient.desc'); ?></p>
              </div>
            </div>

            <div class="sett-row">
              <div class="sett-row-body">
                <div class="sett-subtitle-row">
                  <label class="sett-subtitle" for="mail-subject"><?php echo t('mail.subject'); ?></label>
                </div>
                <p class="sett-hint"><?php echo t('mail.subject.desc'); ?></p>
                <div class="field-grid">
                  <div class="field">
                    <label for="mail-subject"><?php echo t('mail.subject'); ?></label>
                    <input type="text" id="mail-subject" name="mail_subject" value="<?php echo htmlspecialchars($emailCfg['subject'], ENT_QUOTES, 'UTF-8'); ?>" />
                  </div>
                  <div class="field">
                    <label for="mail-daily"><?php echo t('mail.daily'); ?></label>
                    <input type="text" id="mail-daily" name="mail_daily" placeholder="20:00" value="<?php echo htmlspecialchars($emailCfg['daily_time'], ENT_QUOTES, 'UTF-8'); ?>" />
                  </div>
                </div>
                <p class="sett-hint"><?php echo t('mail.daily.desc'); ?></p>
                <p class="sett-hint"><?php echo t('mail.retention.note'); ?></p>
              </div>
            </div>

          </div>

          <div class="save-bar">
            <input type="submit" value="<?php echo t('btn.save.email'); ?>" />
          </div>
        </form>
      </section>

      <!-- ============================ USERS ============================ -->
      <section class="sett-panel <?php echo $tab === 'users' ? 'is-active' : ''; ?>" data-sett-panel="users">
        <form method="post" action="index.php?tab=users" id="users-form">
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
          <input type="hidden" name="action" value="save_users" />

          <div class="sett-list" id="user-list">
            <?php foreach ($authUsers as $name => $pass) {
                $canSettings = isset($authSettingsUsers[$name]) || count($authUsers) === 1;
            ?>
            <div class="sett-row" data-user-row>
              <div class="sett-row-head">
                <span class="row-title" data-user-title><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></span>
                <div class="row-actions">
                  <button type="button" class="icon-btn danger js-del-user" title="<?php echo t('user.delete'); ?>" <?php echo count($authUsers) === 1 ? 'disabled' : ''; ?>>
                    <img class="icon-delete" src="../../systemdata/images/Buttons_etc/trash.svg" alt="<?php echo t('user.delete'); ?>" />
                  </button>
                </div>
              </div>
              <div class="sett-row-body">
                <div class="field-grid">
                  <div class="field">
                    <label><?php echo t('user.name'); ?></label>
                    <input type="text" name="user_name[]" value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off" />
                  </div>
                  <div class="field">
                    <label><?php echo t('user.password'); ?></label>
                    <input type="password" name="user_pass[]" value="" placeholder="<?php echo t('user.password.keep'); ?>" autocomplete="new-password" />
                  </div>
                </div>
                <div class="field-check">
                  <input type="checkbox" class="js-settings-check" name="user_settings[]" id="us-<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $canSettings ? 'checked' : ''; ?> <?php echo count($authUsers) === 1 ? 'disabled' : ''; ?> />
                  <label for="us-<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"><?php echo t('user.settings'); ?></label>
                </div>
              </div>
            </div>
            <?php } ?>
          </div>

          <button type="button" class="add-row" id="add-user" title="<?php echo t('user.add'); ?>">+</button>
          <p class="sett-hint"><?php echo t('user.hint'); ?></p>

          <div class="sett-subtitle-row" style="margin-top:.8rem">
            <label class="sett-subtitle"><?php echo t('login.mode.title'); ?></label>
          </div>
          <label class="tr-radio">
            <span>
              <input type="radio" name="login_mode" value="login" <?php echo !load_login_bypass() ? 'checked' : ''; ?> />
              <?php echo t('login.mode.shown'); ?>
            </span>
            <span class="tr-desc"><?php echo t('login.mode.shown.desc'); ?></span>
          </label>
          <label class="tr-radio">
            <span>
              <input type="radio" name="login_mode" value="bypass" <?php echo load_login_bypass() ? 'checked' : ''; ?> />
              <?php echo t('login.mode.bypass'); ?>
            </span>
            <span class="tr-desc"><?php echo t('login.mode.bypass.desc'); ?></span>
          </label>
          <p class="sett-hint"><?php echo t('login.mode.note'); ?></p>

          <div class="save-bar">
            <input type="submit" value="<?php echo t('btn.save.users'); ?>" />
          </div>
        </form>
      </section>

      <!-- ========================= TRANSLATION ========================= -->
      <section class="sett-panel <?php echo $tab === 'translation' ? 'is-active' : ''; ?>" data-sett-panel="translation">
      <form method="post" action="index.php?tab=translation" id="translation-form">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
        <input type="hidden" name="action" value="save_translation" />

        <div class="sett-list">

          <div class="sett-row">
            <div class="sett-row-body">

              <!-- The help "?" next to the section heading -->
              <div class="sett-subtitle-row">
                <label class="sett-subtitle"><?php echo t('sett.tab.translation'); ?></label>
                <span class="tr-help" tabindex="0" role="button" aria-label="<?php echo t('tr.help.title'); ?>">
                  ?
                  <span class="tr-tip">
                    <strong><?php echo t('tr.help.title'); ?></strong>
                    <table>
                      <tr>
                        <th></th>
                        <th>LibreTranslate</th>
                        <th>MyMemory</th>
                        <th>Google Cloud Translate</th>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.operation'); ?></td>
                        <td><?php echo t('tr.help.operation.libre'); ?></td>
                        <td><?php echo t('tr.help.operation.mymemory'); ?></td>
                        <td><?php echo t('tr.help.operation.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.limit'); ?></td>
                        <td><?php echo t('tr.help.limit.libre'); ?></td>
                        <td><?php echo t('tr.help.limit.mymemory'); ?></td>
                        <td><?php echo t('tr.help.limit.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.privacy'); ?></td>
                        <td><?php echo t('tr.help.privacy.libre'); ?></td>
                        <td><?php echo t('tr.help.privacy.mymemory'); ?></td>
                        <td><?php echo t('tr.help.privacy.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.quality'); ?></td>
                        <td><?php echo t('tr.help.quality.libre'); ?></td>
                        <td><?php echo t('tr.help.quality.mymemory'); ?></td>
                        <td><?php echo t('tr.help.quality.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.languages'); ?></td>
                        <td><?php echo t('tr.help.languages.libre'); ?></td>
                        <td><?php echo t('tr.help.languages.mymemory'); ?></td>
                        <td><?php echo t('tr.help.languages.google'); ?></td>
                      </tr>
                    </table>
                    <div class="tr-note"><?php echo t('tr.help.none.note'); ?></div>
                  </span>
                </span>
              </div>

              <!-- Service status bar -->
              <div class="tr-status <?php
                echo $trStatus['error'] ? 'is-error' : ($trStatus['mode'] === 'none' ? 'is-none' : 'is-ok');
              ?>" id="tr-status-bar">
                <?php
                if ($trStatus['mode'] === 'none') {
                    echo htmlspecialchars(t('tr.status.none'), ENT_QUOTES, 'UTF-8');
                } elseif ($trStatus['error']) {
                    echo htmlspecialchars(t('tr.status.error'), ENT_QUOTES, 'UTF-8');
                } elseif ($trStatus['mode'] === 'auto' && $trStatus['service']) {
                    echo htmlspecialchars(t('tr.status.auto', array('%service%' => $trServices[$trStatus['service']])), ENT_QUOTES, 'UTF-8');
                } elseif ($trStatus['service']) {
                    echo htmlspecialchars(t('tr.status.reachable', array('%service%' => $trServices[$trStatus['service']])), ENT_QUOTES, 'UTF-8');
                }
                ?>
              </div>

              <!-- LibreTranslate address -->
              <div class="tr-field tr-url-wrap" <?php echo ($trEngine === 'libretranslate' || $trEngine === 'auto') ? '' : 'hidden'; ?>>
                <label for="libretranslate-url"><?php echo t('tr.url.label'); ?></label>
                <?php
                $fieldUrl = $trUrl !== '' ? $trUrl : i18n_default_lt_url();
                ?>
                <input type="text" id="libretranslate-url" name="libretranslate_url"
                       value="<?php echo htmlspecialchars($fieldUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="<?php echo htmlspecialchars(i18n_default_lt_url(), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off" />
              </div>

              <div class="field field-gap">
                <label><?php echo t('tr.choose'); ?></label>
              </div>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="auto" <?php echo $trEngine === 'auto' ? 'checked' : ''; ?> />
                  <?php echo t('tr.auto.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.auto.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="libretranslate" <?php echo $trEngine === 'libretranslate' ? 'checked' : ''; ?> />
                  <?php echo t('tr.libretranslate.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.libretranslate.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="mymemory" <?php echo $trEngine === 'mymemory' ? 'checked' : ''; ?> />
                  <?php echo t('tr.mymemory.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.mymemory.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="google" <?php echo $trEngine === 'google' ? 'checked' : ''; ?> />
                  <?php echo t('tr.google.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.google.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="none" <?php echo $trEngine === 'none' ? 'checked' : ''; ?> />
                  <?php echo t('tr.none.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.none.desc'); ?></span>
              </label>

            </div>
          </div>

        </div>

        <div class="save-bar">
          <input type="submit" value="<?php echo t('btn.save.translation'); ?>" />
        </div>
      </form>
      </section>

    </div>

    <!-- Footer -->
    <footer class="page-footer">
      <?php echo t('nc.original'); ?> &middot; <?php echo t('brand.tagline'); ?>
    </footer>

  </div>
  </div>
  </div>
  </div>
  <!-- IE6 and IE7 column clearing to simulate equal height -->
  <div class="ym-ie-clearing">&nbsp;</div>

  <!-- Colour scheme switch script (dark / light) -->
  <script type="text/javascript">
    (function(){
      var btn = document.getElementById('theme-toggle');
      btn.addEventListener('click', function(){
        var html = document.documentElement;
        var next = (html.getAttribute('data-theme') === 'dark') ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
      });
    })();
  </script>

  <!-- Translation tab: show/hide the address field, status bar, "?" help. -->
  <script type="text/javascript">
    (function(){
      var $ = function(s, r){ return (r || document).querySelector(s); };
      var $$ = function(s, r){ return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

      var I18N = <?php echo json_encode($js_i18n); ?>;

      var trRadios = $$('input[name="translation_engine"]');
      var trUrlWrap = document.querySelector('.tr-url-wrap');
      var trStatusBar = document.getElementById('tr-status-bar');

      function syncTrStatus(){
        var checked = document.querySelector('input[name="translation_engine"]:checked');
        var val = checked ? checked.value : '';
        var brauchtUrl = (val === 'libretranslate' || val === 'auto');
        if (trUrlWrap) { trUrlWrap.hidden = !brauchtUrl; }

        if (!trStatusBar) { return; }
        if (val === 'none') {
          trStatusBar.className = 'tr-status is-none';
          trStatusBar.textContent = I18N.trStatusNone;
          return;
        }
        if (val === 'auto') {
          var chain = ['libretranslate', 'mymemory', 'google'];
          for (var i = 0; i < chain.length; i++) {
            if (I18N.trReach[chain[i]]) {
              trStatusBar.className = 'tr-status is-ok';
              trStatusBar.textContent = I18N.trStatusAuto.replace('%service%', I18N.trServices[chain[i]]);
              return;
            }
          }
          trStatusBar.className = 'tr-status is-error';
          trStatusBar.textContent = I18N.trStatusError;
          return;
        }
        if (I18N.trReach[val]) {
          trStatusBar.className = 'tr-status is-ok';
          trStatusBar.textContent = I18N.trStatusReachable.replace('%service%', I18N.trServices[val]);
        } else {
          trStatusBar.className = 'tr-status is-error';
          trStatusBar.textContent = I18N.trStatusError;
        }
      }
      trRadios.forEach(function(r){ r.addEventListener('change', syncTrStatus); });
      syncTrStatus();

      /* ----- Keep the "?" help tooltip at the mouse position ----- */
      $$('.tr-help').forEach(function(h){
        var tip = h.querySelector('.tr-tip');
        if (!tip) { return; }
        function place(e){
          var x = e.clientX, y = e.clientY;
          if (!x && !y) {
            var r = h.getBoundingClientRect();
            x = r.left + 10; y = r.top + 10;
          }
          var w  = tip.offsetWidth;
          var hh = tip.offsetHeight;
          var vw = window.innerWidth  || document.documentElement.clientWidth;
          var vh = window.innerHeight || document.documentElement.clientHeight;
          var left = x, top = y;
          if (left + w > vw) { left = Math.max(6, vw - w - 6); }
          if (top + hh > vh) { top  = Math.max(6, vh - hh - 6); }
          tip.style.left = left + 'px';
          tip.style.top  = top + 'px';
        }
        function reset(){
          tip.style.left = '';
          tip.style.top  = '';
        }
        h.addEventListener('mouseenter', function(e){ setTimeout(function(){ place(e); }, 0); });
        h.addEventListener('focus',      function(e){ setTimeout(function(){ place(e); }, 0); });
        h.addEventListener('mouseleave', reset);
        h.addEventListener('blur',       reset);
      });
    })();
  </script>

  <!-- Settings tabs + users list + targets/pauses + speedtest rows. -->
  <script type="text/javascript">
    (function(){
      var I18N = <?php echo json_encode($js_settings); ?>;
      var $  = function(s, r){ return (r || document).querySelector(s); };
      var $$ = function(s, r){ return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

      /* ----- Tabs ----- */
      var tabs = $$('.sett-tab');
      tabs.forEach(function(btn){
        btn.addEventListener('click', function(){
          var t = btn.getAttribute('data-sett-tab');
          tabs.forEach(function(b){
            b.classList.remove('is-active');
            b.setAttribute('aria-selected', 'false');
          });
          btn.classList.add('is-active');
          btn.setAttribute('aria-selected', 'true');
          $$('.sett-panel').forEach(function(p){ p.classList.remove('is-active'); });
          var panel = document.querySelector('[data-sett-panel="' + t + '"]');
          if (panel) { panel.classList.add('is-active'); }
          if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', 'index.php?tab=' + t);
          }
        });
      });

      /* ----- unique row indexes for the form arrays ----- */
      var nextRowIdx = <?php echo max(1, count($ncConfig['targets'])) * 10 + 10; ?>;
      var nextPauseIdx = 500;
      var nextStIdx = 900;

      function dayChecksHTML(nameBase, idBase) {
        var out = '';
        for (var d = 1; d <= 7; d++) {
          out += '<label class="day-check" for="' + idBase + '-' + d + '">'
              +  '<input type="checkbox" id="' + idBase + '-' + d + '" name="' + nameBase + '[]" value="' + d + '" />'
              +  I18N.dayNames[d] + '</label>';
        }
        return out;
      }

      /* ----- Ping targets: add / delete rows + pause sub-rows ----- */
      var targetList = document.getElementById('target-list');

      function bindPauseRow(row, rowIdx, pIdx) {
        row.querySelectorAll('.js-del-pause').forEach(function(btn){
          btn.addEventListener('click', function(){ row.remove(); });
        });
      }

      function addPauseRow(targetRow) {
        var rowIdx = targetRow.getAttribute('data-rowidx');
        var pIdx = nextPauseIdx++;
        var row = document.createElement('div');
        row.className = 'nc-pause-row';
        row.setAttribute('data-pause-row', '');
        row.innerHTML =
          '<div class="nc-pause-days">'
          + dayChecksHTML('tp[' + rowIdx + '][' + pIdx + '][days]', 'tp-' + rowIdx + '-' + pIdx)
          + '</div>'
          + '<div class="nc-pause-times">'
          + '<label>' + <?php echo json_encode(t('target.pause.from')); ?> + ' '
          + '<input type="time" name="tp[' + rowIdx + '][' + pIdx + '][from]" value="22:00" /></label>'
          + '<label>' + <?php echo json_encode(t('target.pause.to')); ?> + ' '
          + '<input type="time" name="tp[' + rowIdx + '][' + pIdx + '][to]" value="06:00" /></label>'
          + '<button type="button" class="nc-btn js-del-pause">&times; ' + <?php echo json_encode(t('st.delete')); ?> + '</button>'
          + '</div>';
        targetRow.querySelector('[data-pause-list]').appendChild(row);
        bindPauseRow(row, rowIdx, pIdx);
      }

      function bindTargetRow(row) {
        var title = row.querySelector('.row-title');
        var name  = row.querySelector('input[name="t_name[]"]');
        var del   = row.querySelector('.js-del-target');
        var addPz = row.querySelector('.js-add-pause');

        if (name && title) {
          name.addEventListener('input', function(){ title.textContent = name.value.trim(); });
        }
        if (del) {
          del.addEventListener('click', function(){
            if (!window.confirm(I18N.targetDelete)) { return; }
            row.remove();
            var empty = document.getElementById('targets-empty');
            if (empty && !$$('[data-target-row]').length) { empty.hidden = false; }
          });
        }
        if (addPz) {
          addPz.addEventListener('click', function(){ addPauseRow(row); });
        }
        $$('.js-del-pause', row).forEach(function(btn){
          btn.addEventListener('click', function(){ btn.closest('[data-pause-row]').remove(); });
        });
      }

      $$('[data-target-row]').forEach(bindTargetRow);
      var emptyTargets = document.getElementById('targets-empty');
      if (emptyTargets && $$('[data-target-row]').length) { emptyTargets.hidden = true; }

      var addTarget = document.getElementById('add-target');
      if (addTarget) {
        addTarget.addEventListener('click', function(){
          var rowIdx = nextRowIdx++;
          var row = document.createElement('div');
          row.className = 'sett-row';
          row.setAttribute('data-target-row', '');
          row.setAttribute('data-rowidx', String(rowIdx));
          row.innerHTML =
            '<input type="hidden" name="t_rowidx[]" value="' + rowIdx + '" />'
          + '<input type="hidden" name="t_id[]" value="" />'
          + '<div class="sett-row-head">'
          +   '<span class="row-title"></span>'
          +   '<div class="row-actions">'
          +     '<button type="button" class="icon-btn danger js-del-target" title="<?php echo t('target.delete'); ?>">'
          +       '<img class="icon-delete" src="../../systemdata/images/Buttons_etc/trash.svg" alt="" />'
          +     '</button>'
          +   '</div>'
          + '</div>'
          + '<div class="sett-row-body">'
          +   '<div class="field-grid">'
          +     '<div class="field"><label><?php echo t('target.name'); ?></label>'
          +       '<input type="text" name="t_name[]" value="" autocomplete="off" /></div>'
          +     '<div class="field"><label><?php echo t('target.host'); ?></label>'
          +       '<input type="text" name="t_host[]" value="" autocomplete="off" /></div>'
          +     '<div class="field"><label><?php echo t('target.interval'); ?></label>'
          +       '<input type="number" name="t_interval[]" min="10" step="1" value="60" /></div>'
          +   '</div>'
          +   '<div class="field-check">'
          +     '<input type="checkbox" name="t_enabled[]" id="te-' + rowIdx + '" value="' + rowIdx + '" checked />'
          +     '<label for="te-' + rowIdx + '"><?php echo t('target.enabled'); ?></label>'
          +   '</div>'
          +   '<div class="nc-pauses">'
          +     '<p class="sett-subtitle"><?php echo t('target.pauses'); ?></p>'
          +     '<p class="sett-hint"><?php echo t('target.pause.hint'); ?></p>'
          +     '<div class="nc-pause-list" data-pause-list></div>'
          +     '<button type="button" class="add-row js-add-pause">+ <?php echo t('target.pause.add'); ?></button>'
          +   '</div>'
          + '</div>';
          targetList.appendChild(row);
          bindTargetRow(row);
          var empty = document.getElementById('targets-empty');
          if (empty) { empty.hidden = true; }
          var first = row.querySelector('input[name="t_name[]"]');
          if (first) { first.focus(); }
        });
      }

      /* ----- Speedtest rows ----- */
      function bindStRow(row) {
        row.querySelectorAll('.js-del-st').forEach(function(btn){
          btn.addEventListener('click', function(){
            row.remove();
            if (!$$('[data-st-row]').length) {
              var empty = document.getElementById('st-empty');
              if (empty) { empty.hidden = false; }
            }
          });
        });
      }
      $$('[data-st-row]').forEach(bindStRow);
      var stEmpty = document.getElementById('st-empty');
      if (stEmpty && $$('[data-st-row]').length) { stEmpty.hidden = true; }

      var addSt = document.getElementById('add-st');
      if (addSt) {
        addSt.addEventListener('click', function(){
          var eIdx = nextStIdx++;
          var row = document.createElement('div');
          row.className = 'nc-st-row';
          row.setAttribute('data-st-row', '');
          row.innerHTML =
            '<input type="hidden" name="se[' + eIdx + '][id]" value="" />'
          + '<div class="nc-pause-days">'
          + dayChecksHTML('se[' + eIdx + '][days]', 'se-' + eIdx)
          + '</div>'
          + '<div class="nc-pause-times">'
          + '<label>' + <?php echo json_encode(t('st.time')); ?> + ' '
          + '<input type="time" name="se[' + eIdx + '][time]" value="12:00" /></label>'
          + '<button type="button" class="nc-btn js-del-st">&times; ' + <?php echo json_encode(t('st.delete')); ?> + '</button>'
          + '</div>';
          document.getElementById('st-list').appendChild(row);
          bindStRow(row);
          var empty = document.getElementById('st-empty');
          if (empty) { empty.hidden = true; }
        });
      }

      /* ----- Users: add / delete rows, keep checkbox value in sync ----- */
      var list = document.getElementById('user-list');
      var addBtn = document.getElementById('add-user');
      var counter = 0;

      function syncUserRows(){
        var rows = $$('[data-user-row]', list);
        var single = rows.length === 1;
        rows.forEach(function(row){
          var del = row.querySelector('.js-del-user');
          var cb  = row.querySelector('.js-settings-check');
          if (del) { del.disabled = single; }
          if (cb) {
            cb.disabled = single;
            if (single) { cb.checked = true; }
          }
        });
      }

      function bindUserRow(row){
        var name = row.querySelector('input[name="user_name[]"]');
        var cb   = row.querySelector('.js-settings-check');
        var del  = row.querySelector('.js-del-user');
        var title = row.querySelector('[data-user-title]');

        if (name && cb) {
          name.addEventListener('input', function(){
            var v = name.value.trim();
            cb.value = v;
            if (title) { title.textContent = v; }
          });
        }
        if (del) {
          del.addEventListener('click', function(){
            if ($$('[data-user-row]', list).length <= 1) { return; }
            row.remove();
            syncUserRows();
          });
        }
      }

      $$('[data-user-row]', list).forEach(bindUserRow);

      if (addBtn) {
        addBtn.addEventListener('click', function(){
          counter++;
          var id = 'us-new-' + counter;
          var row = document.createElement('div');
          row.className = 'sett-row';
          row.setAttribute('data-user-row', '');
          row.innerHTML =
            '<div class="sett-row-head">' +
              '<span class="row-title" data-user-title></span>' +
              '<div class="row-actions">' +
                '<button type="button" class="icon-btn danger js-del-user" title="<?php echo t('user.delete'); ?>">' +
                  '<img class="icon-delete" src="../../systemdata/images/Buttons_etc/trash.svg" alt="" />' +
                '</button>' +
              '</div>' +
            '</div>' +
            '<div class="sett-row-body">' +
              '<div class="field-grid">' +
                '<div class="field"><label><?php echo t('user.name'); ?></label>' +
                  '<input type="text" name="user_name[]" value="" autocomplete="off" /></div>' +
                '<div class="field"><label><?php echo t('user.password'); ?></label>' +
                  '<input type="password" name="user_pass[]" value="" autocomplete="new-password" /></div>' +
              '</div>' +
              '<div class="field-check">' +
                '<input type="checkbox" class="js-settings-check" name="user_settings[]" id="' + id + '" value="" />' +
                '<label for="' + id + '"><?php echo t('user.settings'); ?></label>' +
              '</div>' +
            '</div>';
          list.appendChild(row);
          bindUserRow(row);
          syncUserRows();
          var first = row.querySelector('input[name="user_name[]"]');
          if (first) { first.focus(); }
        });
      }

      syncUserRows();

      /* ----- Server: reload the page on the new port after a save ----- */
      if (I18N.restartUrl) {
        window.setTimeout(function(){
          window.location.href = I18N.restartUrl;
        }, 3000);
      }
    })();
  </script>

</body>
</html>
