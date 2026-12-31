<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   I18N / LANGUAGE SYSTEM  (Network Check)
   ============================================================================
   Every visible text lives in this ONE file ("translation strings").

   How it works:
     1. The browser's language is read from "Accept-Language".
     2. English (en) and German (de) are maintained by hand in the two
        tables $I18N_EN and $I18N_DE below.
     3. Every other language is translated automatically – through a
        translation engine that you choose in the settings page
        ("Translation engine" tab):
           - "Automatic"          : LibreTranslate if reachable, otherwise
                                    MyMemory, then Google Cloud Translate.
           - "Only MyMemory"      : always MyMemory (free web service).
           - "Only LibreTranslate": always your own LibreTranslate server
                                    (the URL is stored in translation-config.php).
           - "Only Google Cloud Translate": always the Google web service.
           - "No Translation"     : the interface always stays English – fastest
                                    and most friendly to the server.
        The result is cached in the folder "i18n-cache/<lang>.php", so every
        language is translated only once (first time it is requested).
     4. If the automatic translation fails, everything falls back to English
        (= the "No Translation" behaviour).

   The string table below contains the main page (reboot / shutdown) and the
   settings page. Add new keys here when you add more pages (English first,
   then German).

Use in the pages:   require .../scripts/autotranslate/i18n.php;
                        echo t('page.settings.title');
   ============================================================================ */

/* ------------------------------------------------------------------ */
/*  English strings (the base – also used as the fallback language).   */
/* ------------------------------------------------------------------ */

$I18N_EN = array(

    /* Branding line (is translated on purpose – see AGENTS.md decision). */
    'brand.tagline'             => 'Made with Open Code (AI) for the world',

    /* Original author credit (Network Check) */
    'nc.original'               => 'Original by @marcempunkt',

    /* Shared / all pages */
    'noscript.1'                => 'JavaScript seems to be disabled in your browser.',
    'noscript.2'                => 'You must enable JavaScript to use all functions on this website.',
    'header.back'               => 'Back',
    'header.settings.title'     => 'Settings',
    'header.theme'              => 'Switch color scheme',

    /* Main page (index.php) */
    'page.nc.title'             => 'Network Check Dashboard',
    'nc.subtitle'               => 'Watch your network: permanent pings with per-target intervals and pauses, plus Ookla speedtests.',
    'nc.security'               => 'Password protected – change the default login under Settings → Users. Only run this on a trusted home network and never expose it directly to the internet.',
    'day.1'                     => 'Mon',
    'day.2'                     => 'Tue',
    'day.3'                     => 'Wed',
    'day.4'                     => 'Thu',
    'day.5'                     => 'Fri',
    'day.6'                     => 'Sat',
    'day.7'                     => 'Sun',

    /* Status cards + monitor */
    'nc.status.heading'         => 'Current status',
    'nc.status.no.targets'      => 'No ping targets configured yet. Add them under Settings → Ping targets.',
    'nc.status.ok'              => 'OK',
    'nc.status.bad'             => 'Bad / slow',
    'nc.status.out'             => 'No connection',
    'nc.status.pause'           => 'Ping pause',
    'nc.status.disabled'        => 'Disabled',
    'nc.status.never'           => 'Waiting for the first ping',
    'nc.status.last'            => 'Last ping %time%: %kind% · min %min% ms / max %max% ms · %loss% % loss',
    'nc.monitor.running'        => 'Monitor is running',
    'nc.monitor.stopped'        => 'Monitor is NOT running',
    'nc.monitor.warn'           => 'The background monitor is not running. Pings and speedtests will not execute. Start the tool with start-server.sh (it starts both).',

    /* Speedtest availability */
    'nc.speedtest.heading'      => 'Speedtest (Ookla CLI)',
    'nc.speedtest.installed'    => 'The Ookla Speedtest CLI is installed. Measurements run at the configured times.',
    'nc.speedtest.missing'      => 'The external tool “Speedtest by Ookla” is not installed. This feature is skipped until you install it.',
    'nc.speedtest.help'         => 'Install the Ookla CLI step by step',

    /* Charts */
    'nc.charts.heading'         => 'Statistics',
    'nc.charts.ping'            => 'Ping results',
    'nc.charts.ping.latency'    => 'Latency (min / max, average per day)',
    'nc.charts.ping.loss'       => 'Packet loss (average per day)',
    'nc.charts.speedtest'       => 'Speedtest results',
    'nc.charts.speedtest.rate'  => 'Download / upload (average per day)',
    'nc.charts.range'           => 'Time frame',
    'nc.charts.range.all'       => 'All available protocols',
    'nc.charts.range.30'        => 'Last 30 days',
    'nc.charts.range.7'         => 'Last 7 days',
    'nc.charts.range.1'         => 'Today',
    'nc.charts.empty'           => 'No protocols in the selected time frame.',
    'nc.charts.ms'              => 'ms',
    'nc.charts.mbps'            => 'Mbps',
    'nc.charts.pct'             => '%',

    /* Protocol list + viewer + export */
    'nc.logs.heading'           => 'Protocols',
    'nc.logs.hint'              => 'Select one or more protocols. One selected protocol downloads as .txt, several as .zip.',
    'nc.logs.view'              => 'View',
    'nc.logs.none'              => 'No protocols available yet.',
    'nc.logs.export.full'       => 'Export full protocols',
    'nc.logs.export.error'      => 'Export error protocols (bad or dead)',
    'nc.logs.export.outage'     => 'Export outage protocols (100% loss only)',
    'nc.logs.viewing'           => 'Protocol: %id%',
    'nc.logs.stats'             => 'Entries: %ok% ok · %bad% bad · %out% outage · %pause% pause lines',
    'nc.logs.close'             => 'Close',
    'nc.export.empty'           => 'Nothing to export: no protocol is selected.',

    /* Messages */
    'err.csrf'                  => 'Security check failed. Please try again.',
    'err.notfound'              => 'Entry not found.',
    'status.ok'                 => 'OK',
    'status.error'              => 'Error',

    /* Login + header */
    'header.logout'             => 'Logout',

    /* Login page (scripts/login.php) */
    'login.title'               => 'Network Check',
    'login.subtitle'            => 'Sign in to watch your network.',
    'login.username'            => 'Username',
    'login.password'            => 'Password',
    'login.submit'              => 'Sign in',
    'login.failed'              => 'Wrong username or password.',

    /* Settings page (settings/index.php) */
    'page.settings.title'       => 'Settings',
    'sett.tab.users'            => 'Users',
    'sett.tab.server'           => 'Server',
    'sett.tab.translation'      => 'Translation engine',
    'sett.tab.targets'          => 'Ping targets',
    'sett.tab.speedtest'        => 'Speedtest',
    'target.add'                => 'Add target',
    'target.name'               => 'Name (alias)',
    'target.host'               => 'IP address / URL',
    'target.interval'           => 'Interval (seconds)',
    'target.pauses'             => 'Ping pauses (exceptions)',
    'target.pause.add'          => 'Add pause',
    'target.pause.days'         => 'Days',
    'target.pause.from'         => 'From',
    'target.pause.to'           => 'To',
    'target.pause.hint'         => 'During a pause no pings are sent. The protocol gets the filler line "<--- Ping-Pause --->" once per pause interval.',
    'target.enabled'            => 'Active',
    'target.delete'             => 'Delete target',
    'target.delete.confirm'     => 'Really delete this target? Its protocols stay on disk.',
    'target.empty'              => 'No targets yet.',
    'btn.save.targets'          => 'Save targets',
    'msg.targets_saved'         => 'Targets saved.',
    'err.target.host'           => 'Please enter an IP address or URL.',
    'err.target.name'           => 'Please enter a name.',
    'err.target.duplicate'      => 'This name is already in use.',
    'st.enabled'                => 'Run speedtests',
    'st.add'                    => 'Add speedtest time',
    'st.days'                   => 'Days',
    'st.time'                   => 'Time',
    'st.delete'                 => 'Delete',
    'st.empty'                  => 'No speedtest times configured yet.',
    'btn.save.speedtest'        => 'Save speedtest times',
    'msg.speedtest_saved'       => 'Speedtest times saved.',
    'err.speedtest.time'        => 'Please enter a valid time (HH:MM).',
    'err.speedtest.days'        => 'Please select at least one weekday.',
    'server.retention'          => 'Protocol retention (days)',
    'server.retention.desc'     => 'Protocol files older than this many days are deleted automatically (checked once per hour).',
    'server.slow'               => 'Slow threshold (ms)',
    'server.slow.desc'          => 'Pings whose maximum latency is above this value count as "bad or slow".',
    'server.pingcount'          => 'Packets per ping',
    'server.pingcount.desc'     => 'Number of ICMP packets sent per measurement.',

    /* Users tab */
    'user.add'                  => 'Add user',
    'user.delete'               => 'Delete user',
    'user.name'                 => 'Username',
    'user.password'             => 'Password',
    'user.password.keep'        => 'Leave empty to keep the current password',
    'user.settings'             => 'May open the settings page',
    'user.hint'                 => 'The last remaining user always keeps settings access. Passwords are stored in settings/php-auth-config.php.',
        /* Login shown / bypassed (Users tab) */
    'login.mode.title'       => 'Login',
    'login.mode.shown'       => 'Show login',
    'login.mode.shown.desc'  => 'Default. Every visit asks for the login first.',
    'login.mode.bypass'      => 'Bypass login',
    'login.mode.bypass.desc' => 'No login: page AND settings open directly.',
    'login.mode.note'        => 'Only for a trusted home network.',

'btn.save.users'            => 'Save users',
    'msg.users_saved'           => 'Users saved.',
    'err.user.empty'            => 'Please enter a username.',
    'err.user.duplicate'        => 'Usernames must be unique.',
    'err.user.password'         => 'Please enter a password for the new user.',
    'err.user.settings'         => 'At least one user must be allowed to open the settings page.',

    /* Server tab */
    'server.port'               => 'Network port',
    'server.port.desc'          => 'Port of the built-in web server. Default: 8087.',
    'server.port.restart'       => 'Saving restarts the server automatically and opens the page on the new port.',
    'server.port.admin'         => 'Ports below 1024 need administrator rights',
    'server.root.yes'           => 'yes, this server runs with administrator rights.',
    'server.root.no'            => 'no, use a port of 1024 or higher.',
    'server.root.unknown'       => 'unknown.',
    'server.open_new'           => 'Open the page on the new port',
    'btn.save.server'           => 'Save server settings',
    'msg.server_saved'          => 'Server settings saved. The server restarts now.',
    'msg.server_unchanged'      => 'The port is unchanged.',
    'err.port.range'            => 'Please enter a port between 1 and 65535.',
    'err.port.used'             => 'This port is already in use.',
    'err.port.root'             => 'Ports below 1024 need administrator rights.',

    /* Dashboard banners (24h warnings) + statistics overlay */
    'nc.warn.dead'              => 'Complete failures (dead packets) in a row: {0} ({1})',
    'nc.warn.weak'              => 'Weak measurements in a row: {0} ({1})',
    'nc.warn.ongoing'           => ' - still ongoing',
    'nc.stats.all'              => 'All statistics',
    'nc.stats.title'            => 'Statistics overview - ping & speedtest separately',
    'nc.stats.close'            => 'Close',
    'nc.stats.loading'          => 'Loading statistics ...',
    'nc.stats.ping'            => 'Ping',
    'nc.stats.speed'           => 'Speedtest',
    'nc.mail.error'             => 'Sending the daily report e-mail failed: {0}',
    'nc.push.ok'                => 'Test e-mail sent successfully.',
    'nc.push.fail'              => 'The test e-mail could not be sent: {0}',
    'nc.push.off'               => 'E-mail settings saved (report disabled - no test mail was sent).',
    'nc.push.nohost'            => 'E-mail settings saved (no mail server set - no test mail was sent).',

    /* E-Mail tab */
    'sett.tab.email'            => 'E-Mail',
    'mail.enabled'              => 'Send the daily report e-mail',
    'mail.enabled.desc'         => 'Once per day the dashboard statistics and the complete protocol files of the day are sent as an e-mail (uncompressed ZIP).',
    'mail.host'                 => 'Mail server (SMTP)',
    'mail.host.desc'            => 'e.g. smtp.example.com',
    'mail.port'                 => 'Port',
    'mail.encryption'           => 'Encryption',
    'mail.enc.auto'             => 'Automatic (STARTTLS when the server offers it)',
    'mail.enc.ssl'              => 'SSL directly (usually port 465)',
    'mail.enc.starttls'         => 'STARTTLS (usually port 587)',
    'mail.enc.none'             => 'None (plain connection, only for testing)',
    'mail.user'                 => 'Username (empty = no login)',
    'mail.pass'                 => 'Password',
    'mail.from'                 => 'Sender address',
    'mail.from.desc'            => 'e.g. networkcheck@home.lan - must be accepted by the mail server',
    'mail.recipient'            => 'Recipient',
    'mail.recipient.desc'       => 'The daily report is sent to this address.',
    'mail.subject'              => 'Subject',
    'mail.subject.desc'         => 'The date is appended automatically.',
    'mail.daily'                => 'Send time',
    'mail.daily.desc'           => 'Every day at this time (HH:MM) the background monitor sends the report.',
    'mail.retention.note'       => 'The report is sent daily, so its interval (1 day) never exceeds the protocol retention. When the retention is reduced, this stays valid automatically.',
    'btn.save.email'            => 'Save & send test e-mail',
    'err.mail.host'             => 'Please enter the mail server.',
    'err.mail.recipient'        => 'Please enter the recipient address.',
    'err.mail.time'             => 'Please enter the send time as HH:MM.',
    'btn.save.translation'      => 'Save translation settings',
    'msg.translation_saved'     => 'Translation settings saved.',

    /* Translation engine tab */
    'tr.auto.label'             => 'Automatic (recommended)',
    'tr.auto.desc'              => 'Use LibreTranslate if it is available, otherwise MyMemory, then Google Cloud Translate.',
    'tr.choose'                 => 'Choose a translation service:',
    'tr.mymemory.label'         => 'Only MyMemory',
    'tr.mymemory.desc'          => 'Always use the free MyMemory web service.',
    'tr.libretranslate.label'   => 'Only LibreTranslate',
    'tr.libretranslate.desc'    => 'Always use your own LibreTranslate server.',
    'tr.google.label'           => 'Only Google Cloud Translate',
    'tr.google.desc'            => 'Always use the Google Cloud Translate web service.',
    'tr.none.label'             => 'No Translation',
    'tr.none.desc'              => 'Only english. Resource friendly and very fast.',
    'tr.url.label'              => 'LibreTranslate address (URL)',
    'tr.status.none'            => 'no auto translation active',
    'tr.status.error'           => 'Error! No service available!',
    'tr.status.auto'            => 'Currently used: %service%',
    'tr.status.reachable'       => '%service% is reachable.',
    'tr.service.libre'          => 'LibreTranslate',
    'tr.service.mymemory'       => 'MyMemory',
    'tr.service.google'         => 'Google Cloud Translate',
    'tr.help.title'             => 'Which translation service is right for you?',
    'tr.help.operation'         => 'Operation',
    'tr.help.limit'             => 'Limit',
    'tr.help.privacy'           => 'Privacy',
    'tr.help.quality'           => 'Quality',
    'tr.help.languages'         => 'Languages',
    'tr.help.operation.mymemory'    => 'External web service (runs on the Internet)',
    'tr.help.operation.libre'       => 'Self-hosted (runs on your own server / device)',
    'tr.help.operation.google'      => 'External web service (run by Google)',
    'tr.help.limit.mymemory'        => 'Anonymously about 5000 characters per day, then the page falls back to English',
    'tr.help.limit.libre'           => 'No limits',
    'tr.help.limit.google'          => 'No strict limits (same free interface as the Google Translate widget)',
    'tr.help.privacy.mymemory'      => 'The small UI texts are sent to a public service',
    'tr.help.privacy.libre'         => 'Everything stays on your own machine',
    'tr.help.privacy.google'        => 'The small UI texts go to Google servers',
    'tr.help.quality.mymemory'      => 'Good, sometimes clumsy on longer sentences',
    'tr.help.quality.libre'         => 'Good (Argos Translate), depends on the language pair',
    'tr.help.quality.google'        => 'Very good, natural translations',
    'tr.help.languages.mymemory'    => 'Almost every language in the world',
    'tr.help.languages.libre'       => 'Only the language pairs you installed',
    'tr.help.languages.google'      => 'Almost every language in the world',
    'tr.help.none.note'          => 'No Translation: the interface always stays English. No external service is contacted.',
);

/* ------------------------------------------------------------------ */
/*  German strings (maintained by hand).                               */
/* ------------------------------------------------------------------ */

$I18N_DE = array(

    'brand.tagline'             => 'Mit Open Code (KI) für die Welt gebaut',

    /* Original-Autor (Network Check) */
    'nc.original'               => 'Original von @marcempunkt',

    'noscript.1'                => 'JavaScript scheint in deinem Browser deaktiviert zu sein.',
    'noscript.2'                => 'Du musst JavaScript aktivieren, um alle Funktionen dieser Website zu nutzen.',
    'header.back'               => 'Zurück',
    'header.settings.title'     => 'Einstellungen',
    'header.theme'              => 'Farbschema wechseln',

    'page.nc.title'             => 'Network Check Dashboard',
    'nc.subtitle'               => 'Netzwerk beobachten: dauerhafte Pings mit eigenem Intervall und Pausen je Ziel, dazu Ookla-Speedtests.',
    'nc.security'               => 'Passwortgeschützt – den Standard-Login unter Einstellungen → Benutzer ändern. Nur in einem vertrauenswürdigen Heimnetz betreiben und niemals direkt ins Internet stellen.',
    'day.1'                     => 'Mo',
    'day.2'                     => 'Di',
    'day.3'                     => 'Mi',
    'day.4'                     => 'Do',
    'day.5'                     => 'Fr',
    'day.6'                     => 'Sa',
    'day.7'                     => 'So',

    /* Status cards + monitor */
    'nc.status.heading'         => 'Aktueller Status',
    'nc.status.no.targets'      => 'Noch keine Ping-Ziele eingerichtet. Lege sie unter Einstellungen → Ping-Ziele an.',
    'nc.status.ok'              => 'OK',
    'nc.status.bad'             => 'Schlecht / langsam',
    'nc.status.out'             => 'Keine Verbindung',
    'nc.status.pause'           => 'Ping-Pause',
    'nc.status.disabled'        => 'Deaktiviert',
    'nc.status.never'           => 'Warte auf den ersten Ping',
    'nc.status.last'            => 'Letzter Ping %time%: %kind% · min %min% ms / max %max% ms · %loss% % Verlust',
    'nc.monitor.running'        => 'Monitor läuft',
    'nc.monitor.stopped'        => 'Monitor läuft NICHT',
    'nc.monitor.warn'           => 'Der Hintergrund-Monitor läuft nicht. Pings und Speedtests werden nicht ausgeführt. Starte das Tool mit start-server.sh (startet beides).',

    /* Speedtest availability */
    'nc.speedtest.heading'      => 'Speedtest (Ookla CLI)',
    'nc.speedtest.installed'    => 'Die Ookla-Speedtest-CLI ist installiert. Messungen laufen zu den festgelegten Zeiten.',
    'nc.speedtest.missing'      => 'Das externe Tool „Speedtest von Ookla“ ist nicht installiert. Dieses Feature entfällt so lange.',
    'nc.speedtest.help'         => 'Ookla-CLI Schritt für Schritt installieren',

    /* Charts */
    'nc.charts.heading'         => 'Statistik',
    'nc.charts.ping'            => 'Ping-Ergebnisse',
    'nc.charts.ping.latency'    => 'Latenz (min / max, Tagesmittel)',
    'nc.charts.ping.loss'       => 'Paketverlust (Tagesmittel)',
    'nc.charts.speedtest'       => 'Speedtest-Ergebnisse',
    'nc.charts.speedtest.rate'  => 'Download / Upload (Tagesmittel)',
    'nc.charts.range'           => 'Zeitraum',
    'nc.charts.range.all'       => 'Alle verfügbaren Protokolle',
    'nc.charts.range.30'        => 'Letzte 30 Tage',
    'nc.charts.range.7'         => 'Letzte 7 Tage',
    'nc.charts.range.1'         => 'Heute',
    'nc.charts.empty'           => 'Keine Protokolle im gewählten Zeitraum.',
    'nc.charts.ms'              => 'ms',
    'nc.charts.mbps'            => 'Mbit/s',
    'nc.charts.pct'             => '%',

    /* Protocol list + viewer + export */
    'nc.logs.heading'           => 'Protokolle',
    'nc.logs.hint'              => 'Wähle ein oder mehrere Protokolle. Ein ausgewähltes Protokoll wird als .txt geladen, mehrere als .zip.',
    'nc.logs.view'              => 'Ansehen',
    'nc.logs.none'              => 'Noch keine Protokolle vorhanden.',
    'nc.logs.export.full'       => 'Vollständige Protokolle exportieren',
    'nc.logs.export.error'      => 'Fehlerprotokolle exportieren (schlecht oder tot)',
    'nc.logs.export.outage'     => 'Ausfallprotokolle exportieren (nur 100 % Verlust)',
    'nc.logs.viewing'           => 'Protokoll: %id%',
    'nc.logs.stats'             => 'Einträge: %ok% ok · %bad% schlecht · %out% Ausfall · %pause% Pausen-Zeilen',
    'nc.logs.close'             => 'Schließen',
    'nc.export.empty'           => 'Nichts zu exportieren: kein Protokoll ausgewählt.',

    /* Messages */
    'err.csrf'                  => 'Sicherheitsprüfung fehlgeschlagen. Bitte erneut versuchen.',
    'err.notfound'              => 'Eintrag nicht gefunden.',
    'status.ok'                 => 'OK',
    'status.error'              => 'Fehler',

    /* Login + header */
    'header.logout'             => 'Abmelden',

    'login.title'               => 'Network Check',
    'login.subtitle'            => 'Sign in to watch your network.',
    'login.username'            => 'Benutzername',
    'login.password'            => 'Passwort',
    'login.submit'              => 'Anmelden',
    'login.failed'              => 'Benutzername oder Passwort ist falsch.',

    'page.settings.title'       => 'Einstellungen',
    'sett.tab.users'            => 'Benutzer',
    'sett.tab.server'           => 'Server',
    'sett.tab.translation'      => 'Übersetzungs-Engine',
    'sett.tab.targets'          => 'Ping-Ziele',
    'sett.tab.speedtest'        => 'Speedtest',
    'target.add'                => 'Ziel hinzufügen',
    'target.name'               => 'Name (Alias)',
    'target.host'               => 'IP-Adresse / URL',
    'target.interval'           => 'Intervall (Sekunden)',
    'target.pauses'             => 'Ping-Pausen (Ausnahmen)',
    'target.pause.add'          => 'Pause hinzufügen',
    'target.pause.days'         => 'Tage',
    'target.pause.from'         => 'Von',
    'target.pause.to'           => 'Bis',
    'target.pause.hint'         => 'Während einer Pause werden keine Pings gesendet. Das Protokoll erhält die Füllzeile "<--- Ping-Pause --->" einmal je Pausen-Intervall.',
    'target.enabled'            => 'Aktiv',
    'target.delete'             => 'Ziel löschen',
    'target.delete.confirm'     => 'Dieses Ziel wirklich löschen? Die Protokolle bleiben erhalten.',
    'target.empty'              => 'Noch keine Ziele.',
    'btn.save.targets'          => 'Ziele speichern',
    'msg.targets_saved'         => 'Ziele gespeichert.',
    'err.target.host'           => 'Bitte eine IP-Adresse oder URL eingeben.',
    'err.target.name'           => 'Bitte einen Namen eingeben.',
    'err.target.duplicate'      => 'Dieser Name ist bereits vergeben.',
    'st.enabled'                => 'Speedtests durchführen',
    'st.add'                    => 'Speedtest-Zeit hinzufügen',
    'st.days'                   => 'Tage',
    'st.time'                   => 'Uhrzeit',
    'st.delete'                 => 'Löschen',
    'st.empty'                  => 'Noch keine Speedtest-Zeiten eingerichtet.',
    'btn.save.speedtest'        => 'Speedtest-Zeiten speichern',
    'msg.speedtest_saved'       => 'Speedtest-Zeiten gespeichert.',
    'err.speedtest.time'        => 'Bitte eine gültige Uhrzeit eingeben (HH:MM).',
    'err.speedtest.days'        => 'Bitte mindestens einen Wochentag wählen.',
    'server.retention'          => 'Protokoll-Aufbewahrung (Tage)',
    'server.retention.desc'     => 'Ältere Protokolldateien als diese Anzahl Tage werden automatisch gelöscht (Prüfung einmal pro Stunde).',
    'server.slow'               => 'Langsam-Schwelle (ms)',
    'server.slow.desc'          => 'Pings, deren maximale Latenz darüber liegt, gelten als "schlecht oder langsam".',
    'server.pingcount'          => 'Pakete pro Ping',
    'server.pingcount.desc'     => 'Anzahl der ICMP-Pakete je Messung.',

    'user.add'                  => 'Benutzer hinzufügen',
    'user.delete'               => 'Benutzer löschen',
    'user.name'                 => 'Benutzername',
    'user.password'             => 'Passwort',
    'user.password.keep'        => 'Leer lassen, um das aktuelle Passwort zu behalten',
    'user.settings'             => 'Darf die Einstellungen öffnen',
    'user.hint'                 => 'Der letzte verbleibende Benutzer behält immer den Einstellungszugriff. Passwörter stehen in settings/php-auth-config.php.',
        /* Login anzeigen / umgehen (Benutzer-Tab) */
    'login.mode.title'       => 'Anmeldung',
    'login.mode.shown'       => 'Anmeldung anzeigen',
    'login.mode.shown.desc'  => 'Standard. Jeder Besuch fragt zuerst nach der Anmeldung.',
    'login.mode.bypass'      => 'Anmeldung umgehen',
    'login.mode.bypass.desc' => 'Keine Anmeldung: Seite UND Einstellungen öffnen direkt.',
    'login.mode.note'        => 'Nur für ein vertrautes Heimnetz.',

'btn.save.users'            => 'Benutzer speichern',
    'msg.users_saved'           => 'Benutzer gespeichert.',
    'err.user.empty'            => 'Bitte einen Benutzernamen eingeben.',
    'err.user.duplicate'        => 'Benutzernamen müssen eindeutig sein.',
    'err.user.password'         => 'Bitte ein Passwort für den neuen Benutzer eingeben.',
    'err.user.settings'         => 'Mindestens ein Benutzer muss die Einstellungen öffnen dürfen.',

    'server.port'               => 'Netzwerk-Port',
    'server.port.desc'          => 'Port des eingebauten Webservers. Standard: 8087.',
    'server.port.restart'       => 'Beim Speichern startet der Server automatisch neu und öffnet die Seite auf dem neuen Port.',
    'server.port.admin'         => 'Ports unter 1024 brauchen Administratorrechte',
    'server.root.yes'           => 'ja, dieser Server läuft mit Administratorrechten.',
    'server.root.no'            => 'nein, bitte einen Port ab 1024 verwenden.',
    'server.root.unknown'       => 'unbekannt.',
    'server.open_new'           => 'Seite auf dem neuen Port öffnen',
    'btn.save.server'           => 'Servereinstellungen speichern',
    'msg.server_saved'          => 'Servereinstellungen gespeichert. Der Server startet jetzt neu.',
    'msg.server_unchanged'      => 'Der Port ist unverändert.',
    'err.port.range'            => 'Bitte einen Port zwischen 1 und 65535 eingeben.',
    'err.port.used'             => 'Dieser Port wird bereits verwendet.',
    'err.port.root'             => 'Ports unter 1024 brauchen Administratorrechte.',

    /* Dashboard-Banner (24h-Warnungen) + Statistik-Overlay */
    'nc.warn.dead'              => 'Komplettausf&auml;lle (tote Pakete) in Folge: {0} ({1})',
    'nc.warn.weak'              => 'Schwache Messungen in Folge: {0} ({1})',
    'nc.warn.ongoing'           => ' - l&auml;uft noch',
    'nc.stats.all'              => 'Alle Statistiken',
    'nc.stats.title'            => 'Statistik-&Uuml;bersicht – Ping & Speedtest getrennt',
    'nc.stats.close'            => 'Schlie&szlig;en',
    'nc.stats.loading'          => 'Statistiken werden geladen ...',
    'nc.stats.ping'             => 'Ping',
    'nc.stats.speed'            => 'Speedtest',
    'nc.mail.error'             => 'Der t&auml;gliche Bericht konnte nicht gesendet werden: {0}',
    'nc.push.ok'                => 'Test-E-Mail erfolgreich gesendet.',
    'nc.push.fail'              => 'Die Test-E-Mail konnte nicht gesendet werden: {0}',
    'nc.push.off'               => 'E-Mail-Einstellungen gespeichert (Bericht deaktiviert – keine Testmail gesendet).',
    'nc.push.nohost'            => 'E-Mail-Einstellungen gespeichert (kein Mailserver angegeben – keine Testmail gesendet).',

    /* E-Mail-Tab */
    'sett.tab.email'            => 'E-Mail',
    'mail.enabled'              => 'T&auml;glichen Bericht per E-Mail senden',
    'mail.enabled.desc'         => 'Einmal t&auml;glich werden die Dashboard-Statistiken und die vollst&auml;ndigen Protokolldateien des Tages als E-Mail gesendet (unkomprimiertes ZIP).',
    'mail.host'                 => 'Mailserver (SMTP)',
    'mail.host.desc'            => 'z.B. smtp.example.com',
    'mail.port'                 => 'Port',
    'mail.encryption'           => 'Verschl&uuml;sselung',
    'mail.enc.auto'             => 'Automatisch (STARTTLS, wenn der Server es anbietet)',
    'mail.enc.ssl'              => 'SSL direkt (&uuml;blicherweise Port 465)',
    'mail.enc.starttls'         => 'STARTTLS (&uuml;blicherweise Port 587)',
    'mail.enc.none'             => 'Keine (unverschl&uuml;sselt, nur zum Testen)',
    'mail.user'                 => 'Benutzername (leer = keine Anmeldung)',
    'mail.pass'                 => 'Passwort',
    'mail.from'                 => 'Absender-Adresse',
    'mail.from.desc'            => 'z.B. networkcheck@home.lan – muss der Mailserver akzeptieren',
    'mail.recipient'            => 'Empf&auml;nger',
    'mail.recipient.desc'       => 'An diese Adresse geht der t&auml;gliche Bericht.',
    'mail.subject'              => 'Betreff',
    'mail.subject.desc'         => 'Das Datum wird automatisch angeh&auml;ngt.',
    'mail.daily'                => 'Sendezeit',
    'mail.daily.desc'           => 'Jeden Tag um diese Zeit (HH:MM) sendet der Hintergrund-Monitor den Bericht.',
    'mail.retention.note'       => 'Der Bericht wird t&auml;glich gesendet, sein Intervall (1 Tag) &uuml;berschreitet die Protokoll-Aufbewahrung daher nie. Wird die Aufbewahrung verk&uuml;rzt, bleibt das automatisch g&uuml;ltig.',
    'btn.save.email'            => 'Speichern & Test-E-Mail senden',
    'err.mail.host'             => 'Bitte den Mailserver angeben.',
    'err.mail.recipient'        => 'Bitte die Empf&auml;nger-Adresse angeben.',
    'err.mail.time'             => 'Bitte die Sendezeit als HH:MM angeben.',
    'btn.save.translation'      => 'Übersetzungseinstellungen speichern',
    'msg.translation_saved'     => 'Übersetzungseinstellungen gespeichert.',

    'tr.auto.label'             => 'Automatisch (empfohlen)',
    'tr.auto.desc'              => 'LibreTranslate nutzen, falls verfügbar, sonst MyMemory, dann Google Cloud Translate.',
    'tr.choose'                 => 'Übersetzungsdienst wählen:',
    'tr.mymemory.label'         => 'Nur MyMemory',
    'tr.mymemory.desc'          => 'Immer den kostenlosen MyMemory-Webdienst nutzen.',
    'tr.libretranslate.label'   => 'Nur LibreTranslate',
    'tr.libretranslate.desc'    => 'Immer den eigenen LibreTranslate-Server nutzen.',
    'tr.google.label'           => 'Nur Google Cloud Translate',
    'tr.google.desc'            => 'Immer den Google-Cloud-Translate-Webdienst nutzen.',
    'tr.none.label'             => 'Keine Übersetzung',
    'tr.none.desc'              => 'Nur Englisch. Ressourcenschonend und sehr schnell.',
    'tr.url.label'              => 'LibreTranslate-Adresse (URL)',
    'tr.status.none'            => 'keine automatische Übersetzung aktiv',
    'tr.status.error'           => 'Fehler! Kein Dienst verfügbar!',
    'tr.status.auto'            => 'Aktuell genutzt: %service%',
    'tr.status.reachable'       => '%service% ist erreichbar.',
    'tr.service.libre'          => 'LibreTranslate',
    'tr.service.mymemory'       => 'MyMemory',
    'tr.service.google'         => 'Google Cloud Translate',
    'tr.help.title'             => 'Welcher Übersetzungsdienst passt zu dir?',
    'tr.help.operation'         => 'Betrieb',
    'tr.help.limit'             => 'Limit',
    'tr.help.privacy'           => 'Datenschutz',
    'tr.help.quality'           => 'Qualität',
    'tr.help.languages'         => 'Anzahl Sprachen',
    'tr.help.operation.mymemory'   => 'Externer Webdienst (läuft im Internet)',
    'tr.help.operation.libre'      => 'Selbst betrieben (läuft auf deinem eigenen Server / Gerät)',
    'tr.help.operation.google'     => 'Externer Webdienst (läuft bei Google)',
    'tr.help.limit.mymemory'       => 'Anonym ca. 5000 Zeichen pro Tag, danach fällt die Seite auf Englisch zurück',
    'tr.help.limit.libre'          => 'Keine Limits',
    'tr.help.limit.google'         => 'Keine strengen Limits (gleiche freie Schnittstelle wie das Google-Translate-Widget)',
    'tr.help.privacy.mymemory'     => 'Die kleinen UI-Texte werden an einen öffentlichen Dienst gesendet',
    'tr.help.privacy.libre'        => 'Alles bleibt auf deiner eigenen Maschine',
    'tr.help.privacy.google'       => 'Die kleinen UI-Texte gehen an Google-Server',
    'tr.help.quality.mymemory'     => 'Gut, bei längeren Sätzen manchmal holprig',
    'tr.help.quality.libre'        => 'Gut (Argos Translate), abhängig vom Sprachpaar',
    'tr.help.quality.google'       => 'Sehr gut, natürliche Übersetzungen',
    'tr.help.languages.mymemory'   => 'Fast jede Sprache der Welt',
    'tr.help.languages.libre'      => 'Nur die Sprachpaare, die du installiert hast',
    'tr.help.languages.google'     => 'Fast jede Sprache der Welt',
    'tr.help.none.note'          => 'Keine Übersetzung: Die Oberfläche bleibt englisch. Es wird kein externer Dienst kontaktiert.',
);

/* ------------------------------------------------------------------ */
/*  Language detection (from the browser's "Accept-Language" header).  */
/* ------------------------------------------------------------------ */

function i18n_lang() {
    $header = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';
    if ($header === '') { return 'en'; }

    $best   = 'en';
    $bestQ  = 0.0;

    foreach (explode(',', $header) as $part) {
        $part = trim($part);
        if ($part === '') { continue; }

        $bits = explode(';', $part);
        $tag  = strtolower(trim($bits[0]));
        $q    = 1.0;

        if (isset($bits[1])) {
            $qbit = trim($bits[1]);
            if (stripos($qbit, 'q=') === 0) {
                $q = floatval(substr($qbit, 2));
            }
        }
        if ($tag === '*') { continue; }

        /* Reduce "de-DE", "pt-BR", ... to the main language ("de", "pt"). */
        $lang = (strlen($tag) >= 2) ? substr($tag, 0, 2) : $tag;

        if ($q > $bestQ) { $bestQ = $q; $best = $lang; }
    }

    return ($best !== '') ? $best : 'en';
}

/* ------------------------------------------------------------------ */
/*  Translation engine selection (from the settings page).             */
/* ------------------------------------------------------------------ */

/* $reload = true re-reads the config file and refreshes the cache. The
   settings page calls this right after it saved a new engine, so the page
   shows the freshly saved value immediately (not a cached old one). */
function i18n_translation_config($reload = false) {
    static $cfg = null;
    if ($cfg !== null && !$reload) { return $cfg; }

    $engine = 'auto';
    $url    = '';
    $file   = __DIR__ . '/../../settings/translation-config.php';

    if (file_exists($file)) {
        include $file;

        if (isset($TRANSLATION_ENGINE) && in_array($TRANSLATION_ENGINE, array('auto', 'none', 'mymemory', 'libretranslate', 'google'), true)) {
            $engine = $TRANSLATION_ENGINE;
        }
        if (isset($LIBRETRANSLATE_URL)) {
            $url = trim((string)$LIBRETRANSLATE_URL);
        }
    }

    $cfg = array('engine' => $engine, 'url' => $url);
    return $cfg;
}

/* Returns a usable URL with a scheme ("http://" is added if missing). */
function i18n_full_url($url) {
    $url = trim((string)$url);
    if ($url === '') { return ''; }
    if (stripos($url, '://') === false) { $url = 'http://' . $url; }
    return rtrim($url, '/');
}

/* The current host is pre-filled as the default LibreTranslate address */
/* (the common setup: LibreTranslate and this page run on the same box). */
function i18n_default_lt_url() {
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    /* Strip a possible port like ":8080" from the host. */
    $host = preg_replace('/:\d+$/', '', $host);
    return 'http://' . $host . ':5000';
}

/* Is LibreTranslate reachable? The check result is cached in the session */
/* for a few minutes so it is not run on every single page view. */
function i18n_lt_available() {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    $now   = time();
    $c     = isset($_SESSION['i18n_lt_ok']) ? $_SESSION['i18n_lt_ok'] : null;
    /* "OK" stays cached 30 minutes (the check is slow when the service
       throttles); a FAILURE is re-checked after only 2 minutes, so a
       temporary spike is not reported as an ongoing outage for long
       (the "no service available" message). */
    $ttl   = ($c && !empty($c['ok'])) ? 1800 : 20;
    if ($c && ($now - $c['t']) < $ttl) {
        return !empty($c['ok']);
    }

    $cfg = i18n_translation_config();
    $url = i18n_full_url($cfg['url']);
    if ($url === '') { $url = 'http://localhost:5000'; }

    /* LibreTranslate answers on "/languages" with a JSON list. */
    $res  = i18n_http_get($url . '/languages');
    $ok   = false;
    if ($res['ok']) {
        $j = json_decode($res['body'], true);
        $ok = is_array($j);
    }

    $_SESSION['i18n_lt_ok'] = array('t' => $now, 'ok' => $ok);
    return $ok;
}

/* Is MyMemory reachable? Same caching trick: a tiny real query also proves
   that the service really answers. Result is cached in the session. */
function i18n_mymemory_available() {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    $now   = time();
    $c     = isset($_SESSION['i18n_mm_ok']) ? $_SESSION['i18n_mm_ok'] : null;
    $ttl   = ($c && !empty($c['ok'])) ? 1800 : 20;
    if ($c && ($now - $c['t']) < $ttl) {
        return !empty($c['ok']);
    }

    $url = 'https://api.mymemory.translated.net/get?q=Hello&langpair=en|de';
    $res = i18n_http_get($url);
    $ok  = false;
    if ($res['ok']) {
        $j  = json_decode($res['body'], true);
        $ok = isset($j['responseData']['translatedText']);
    }

    $_SESSION['i18n_mm_ok'] = array('t' => $now, 'ok' => $ok);
    return $ok;
}

/* Is Google Cloud Translate reachable? Cache in the session like the
   other two checks. A tiny query also proves the endpoint really works. */
function i18n_google_available() {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    $now   = time();
    $c     = isset($_SESSION['i18n_gg_ok']) ? $_SESSION['i18n_gg_ok'] : null;
    $ttl   = ($c && !empty($c['ok'])) ? 1800 : 20;
    if ($c && ($now - $c['t']) < $ttl) {
        return !empty($c['ok']);
    }

    $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=de&dt=t&q=Hello';
    $res = i18n_http_get($url);
    $ok  = false;
    if ($res['ok']) {
        $j  = json_decode($res['body'], true);
        $ok = is_array($j) && isset($j[0][0][0]);
    }

    $_SESSION['i18n_gg_ok'] = array('t' => $now, 'ok' => $ok);
    return $ok;
}

/* Is a single engine reachable? Central helper used by the status bar. */
function i18n_service_reachable($svc) {
    if ($svc === 'libretranslate') { return i18n_lt_available(); }
    if ($svc === 'mymemory')       { return i18n_mymemory_available(); }
    if ($svc === 'google')         { return i18n_google_available(); }
    return false;
}

/* Status for the translation-tab status bar:
     mode    – the configured engine (auto / libretranslate / mymemory /
               google / none)
     service – which service is currently in use (null on error / none)
     error   – true when no service is available and the page falls back
               to English                                           */
function i18n_service_status() {
    $cfg   = i18n_translation_config();
    $mode  = $cfg['engine'];

    /* "No Translation": nothing is active. */
    if ($mode === 'none') {
        return array('mode' => 'none', 'service' => null, 'error' => false);
    }

    /* "Automatic": show the first reachable service of the fallback chain. */
    if ($mode === 'auto') {
        foreach (array('libretranslate', 'mymemory', 'google') as $svc) {
            if (i18n_service_reachable($svc)) {
                return array('mode' => 'auto', 'service' => $svc, 'error' => false);
            }
        }
        return array('mode' => 'auto', 'service' => null, 'error' => true);
    }

    /* Fixed mode: show whether exactly THIS service is reachable. */
    $ok = i18n_service_reachable($mode);
    return array('mode' => $mode, 'service' => $ok ? $mode : null, 'error' => !$ok);
}

/* Decides which engine to use for the automatic translations. */
function i18n_detect_engine() {
    $cfg = i18n_translation_config();

    if ($cfg['engine'] === 'none')          { return 'none'; }
    if ($cfg['engine'] === 'mymemory')      { return 'mymemory'; }
    if ($cfg['engine'] === 'libretranslate'){ return 'libretranslate'; }
    if ($cfg['engine'] === 'google')        { return 'google'; }

    /* "auto" (default): LibreTranslate if reachable, otherwise MyMemory.
       If none of the engines can be reached, the pages automatically fall
       back to "none" (English only – see i18n_translate_one + i18n_strings). */
    return i18n_lt_available() ? 'libretranslate' : 'mymemory';
}

/* ------------------------------------------------------------------ */
/*  Small HTTP helpers (try cURL, fall back to file_get_contents).     */
/* ------------------------------------------------------------------ */

function i18n_http_get($url) {
    /* One retry on failure (standard fix 2026-11-28, first applied in
       Open Code Contingent; applied here during the 2026-12-31 test
       round): single DNS hiccups of MyMemory made one failed request
       look like a complete outage. A failed GET is repeated once
       after ~150 ms - two attempts in total. */
    $res = i18n_http_get_once($url);
    if (!empty($res['ok'])) { return $res; }
    usleep(150000);
    return i18n_http_get_once($url);
}

function i18n_http_get_once($url) {
    /* A browser-like user agent: some services answer politely only to
       a recognisable client (Google returns HTTP 429 to curl without
       one, even from browsers it stays stricter). */
    $ua = 'Mozilla/5.0 (X11; Linux x86_64) Gecko/20100101 Firefox/128.0';
    /* 20 sec per request. MyMemory is fast when it wants to be, but it
       also throttles and then needs 15 sec and more – a shorter limit
       cuts the answer off and wrongly reports "no service available".
       A dead service fails fast via the 3 sec connect timeout, and
       failures are re-checked after just 20 seconds (see the
       *_available functions). */
    $to = 20;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $to,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT      => $ua,
        ));
        $body    = curl_exec($ch);
        $status  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err     = curl_error($ch);
        curl_close($ch);
        return array('ok' => ($err === '' && $status >= 200 && $status < 300), 'body' => $body === false ? '' : $body);
    }

    $ctx = stream_context_create(array('http' => array(
        'method'        => 'GET',
        'header'        => 'User-Agent: ' . $ua . "\r\n",
        'timeout'       => $to,
        'ignore_errors' => true,
    )));
    $body = @file_get_contents($url, false, $ctx);
    return array('ok'  => ($body !== false),
                 'body'=> ($body === false ? '' : $body));
}

function i18n_http_post_json($url, $payload) {
    $data = json_encode($payload);
    $ua   = 'Mozilla/5.0 (X11; Linux x86_64) Gecko/20100101 Firefox/128.0';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT      => $ua,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $data,
            CURLOPT_HTTPHEADER     => array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($data),
            ),
        ));
        $body   = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err    = curl_error($ch);
        curl_close($ch);
        return array('ok' => ($err === '' && $status >= 200 && $status < 300), 'body' => $body === false ? '' : $body);
    }

    $ctx = stream_context_create(array('http' => array(
        'method'        => 'POST',
        'header'        => "Content-Type: application/json\r\nUser-Agent: " . $ua . "\r\nContent-Length: " . strlen($data) . "\r\n",
        'content'       => $data,
        'timeout'       => 8,
        'ignore_errors' => true,
    )));
    $body = @file_get_contents($url, false, $ctx);
    return array('ok'  => ($body !== false),
                 'body'=> ($body === false ? '' : $body));
}

/* ------------------------------------------------------------------ */
/*  The two translation engines.                                       */
/*  (Always from English "en" into the target language.)               */
/* ------------------------------------------------------------------ */

function i18n_translate_libretranslate($text, $target, $ltUrl) {
    $res = i18n_http_post_json($ltUrl . '/translate', array(
        'q'      => $text,
        'source' => 'en',
        'target' => $target,
        'format' => 'text',
    ));
    if (!$res['ok']) { return null; }

    $j = json_decode($res['body'], true);
    if (isset($j['translatedText']) && $j['translatedText'] !== '') {
        return (string)$j['translatedText'];
    }
    return null;
}

function i18n_translate_mymemory($text, $target) {
    $url  = 'https://api.mymemory.translated.net/get'
          . '?q='  . rawurlencode($text)
          . '&langpair=en|' . rawurlencode($target);
    $res = i18n_http_get($url);
    if (!$res['ok']) { return null; }

    $j = json_decode($res['body'], true);
    /* MyMemory says "no result / limit reached": responseData is missing. */
    if (isset($j['responseData']['translatedText'])) {
        $t = trim((string)$j['responseData']['translatedText']);
        if ($t !== '') { return $t; }
    }
    return null;
}

/* Google Cloud Translate as the LAST fallback. It uses the same free
   interface as the Google Translate widget (no account, no API key). */
function i18n_translate_google($text, $target) {
    $url  = 'https://translate.googleapis.com/translate_a/single'
          . '?client=gtx&sl=en&tl=' . rawurlencode($target)
          . '&dt=t&q=' . rawurlencode($text);
    $res = i18n_http_get($url);
    if (!$res['ok']) { return null; }

    $j = json_decode($res['body'], true);
    /* The answer is nested: [[ ["translated", "original", ...], ... ], ... ]. */
    if (isset($j[0][0][0])) {
        $t = trim((string)$j[0][0][0]);
        if ($t !== '') { return $t; }
    }
    return null;
}

/* One text through the currently selected engine. */
/* Fallback chain so a translation almost always gets through:
   LibreTranslate -> MyMemory -> Google Cloud Translate.
   (MyMemory not available -> Google; see scripts/autotranslate/i18n.php.) */
function i18n_translate_one($text, $target) {
    $engine = i18n_detect_engine();
    $cfg    = i18n_translation_config();

    /* "No Translation": nothing to translate – the caller uses the English
       table directly (see i18n_strings). This is also the automatic fallback
       when every engine above failed. */
    if ($engine === 'none') { return null; }

    if ($engine === 'libretranslate') {
        $ltUrl = i18n_full_url($cfg['url']);
        if ($ltUrl === '') { $ltUrl = 'http://localhost:5000'; }
        $one = i18n_translate_libretranslate($text, $target, $ltUrl);
        if ($one !== null) { return $one; }
    }

    if ($engine !== 'google') {
        $one = i18n_translate_mymemory($text, $target);
        if ($one !== null) { return $one; }
    }

    return i18n_translate_google($text, $target);
}

/* ------------------------------------------------------------------ */
/*  Caching: one PHP file per language in "i18n-cache/".               */
/* ------------------------------------------------------------------ */

function i18n_cache_path($lang) {
    return __DIR__ . '/i18n-cache/' . preg_replace('/[^a-z0-9]/', '', $lang) . '.php';
}

function i18n_cache_write($lang, $strings) {
    $dir  = __DIR__ . '/i18n-cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $php  = "<?php\n/* Made with Open Code (AI) for the world - translation cache ($lang). */\nreturn " . var_export($strings, true) . ";\n";
    return @file_put_contents(i18n_cache_path($lang), $php, LOCK_EX) !== false;
}

/* ------------------------------------------------------------------ */
/*  The main lookup: return the translated table for the current page. */
/* ------------------------------------------------------------------ */

function i18n_strings() {
    static $cache = null;
    if ($cache !== null) { return $cache; }

    global $I18N_EN, $I18N_DE;

    $lang = i18n_lang();

    if ($lang === 'en') { return $cache = $I18N_EN; }
    if ($lang === 'de') { return $cache = $I18N_DE; }

    /* "No Translation" selected -> English only (fast, no external service).
       The same happens automatically in "auto" mode once every engine fails
       (the 3-failure rule below returns the English table = "none"). */
    if (i18n_detect_engine() === 'none') { return $cache = $I18N_EN; }

    /* 1st choice: a cached translation (if it already exists). */
    $path = i18n_cache_path($lang);
    if (file_exists($path)) {
        $loc = include $path;
        if (is_array($loc)) { return $cache = $loc; }
    }

    /* 2nd choice: translate all strings now (once per language). */
    $translated = array();
    $failures   = 0;

    foreach ($I18N_EN as $key => $enText) {
        $one = i18n_translate_one($enText, $lang);
        if ($one === null) {
            /* Give up early after a few failures -> English fallback. */
            $failures++;
            if ($failures >= 3) { return $cache = $I18N_EN; }
            $translated[$key] = $enText;
            continue;
        }
        $translated[$key] = $one;
    }

    i18n_cache_write($lang, $translated);
    return $cache = $translated;
}

/* The short translation helper used everywhere in the pages.          */
function t($key, $args = array()) {
    global $I18N_EN;
    $s = i18n_strings();

    $value = isset($s[$key]) ? $s[$key]
           : (isset($I18N_EN[$key]) ? $I18N_EN[$key] : $key);

    if (!empty($args)) {
        $value = strtr($value, $args);
    }
    return $value;
}

/* Returns the current language for the <html lang="..."> attribute.    */
function i18n_html_lang() {
    return i18n_lang();
}
