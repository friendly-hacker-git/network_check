<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   NETWORK CHECK - MAIN PAGE
   ============================================================================
   Shows:

     - the current status of every ping target (live, updated every 8 s),
     - whether the Ookla Speedtest CLI is installed (with a step-by-step
       installation help when it is missing),
     - the statistics as charts: ping latency and packet loss per target,
       speedtest download/upload - each over the whole available protocol
       history or over a selected time frame,
     - the protocol list with multi-select, viewer and export
       (full protocols / error protocols / outage protocols; one selected
       file downloads as .txt, several as .zip).

   The pings themselves are done by the background monitor
   (scripts/monitor.php), NOT by this page.
   ============================================================================ */

require __DIR__ . '/scripts/php-auth.php';
php_auth_guard();

require __DIR__ . '/scripts/autotranslate/i18n.php';
require __DIR__ . '/scripts/lib.php';

/* Session: CSRF token for the export endpoint. */
if (empty($_SESSION['nc_csrf'])) {
    $_SESSION['nc_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['nc_csrf'];

$cfg           = nc_load_config();
$speedtestAvail = nc_speedtest_available();
$monitorAlive  = is_file(nc_heartbeat_file()) && (time() - filemtime(nc_heartbeat_file())) < 90;

/* Strings the JavaScript part needs (same pattern as the other projects). */
/* Push notification after saving the e-mail settings: the settings page
   redirects here with ?push=... The banner stays until the page is
   reloaded or dismissed with the x button. */
$pushBanner = '';
$pushParam = isset($_GET['push']) ? (string)$_GET['push'] : '';
$pushError = '';
if ($pushParam === 'fail' && isset($_GET['err']) && (string)$_GET['err'] !== '') {
    $pushError = (string)$_GET['err'];
}
if ($pushParam === 'ok')       { $pushBanner = t('nc.push.ok'); }
elseif ($pushParam === 'fail') { $pushBanner = t('nc.push.fail', array('{0}' => $pushError)); }
elseif ($pushParam === 'off')  { $pushBanner = t('nc.push.off'); }
elseif ($pushParam === 'nohost') { $pushBanner = t('nc.push.nohost'); }

$jsStrings = array(
    'warnDead'   => t('nc.warn.dead', array('{0}' => '%t%', '{1}' => '%p%')),
    'warnWeak'   => t('nc.warn.weak', array('{0}' => '%t%', '{1}' => '%p%')),
    'warnOngoing'=> t('nc.warn.ongoing'),
    'mailError'  => t('nc.mail.error', array('{0}' => '%e%')),
    'statsAll'   => t('nc.stats.all'),
    'statsTitle' => t('nc.stats.title'),
    'statsClose' => t('nc.stats.close'),
    'statsLoading' => t('nc.stats.loading'),
    'statsPing'  => t('nc.stats.ping'),
    'statsSpeed' => t('nc.stats.speed'),
    'ok'        => t('nc.status.ok'),
    'bad'       => t('nc.status.bad'),
    'out'       => t('nc.status.out'),
    'pause'     => t('nc.status.pause'),
    'disabled'  => t('nc.status.disabled'),
    'never'     => t('nc.status.never'),
    'noTargets' => t('nc.status.no.targets'),
    'last'      => t('nc.status.last', array('%time%' => '%time%', '%kind%' => '%kind%', '%min%' => '%min%', '%max%' => '%max%', '%loss%' => '%loss%')),
    'chartsEmpty' => t('nc.charts.empty'),
    'logsNone'  => t('nc.logs.none'),
    'view'      => t('nc.logs.view'),
    'viewing'   => t('nc.logs.viewing', array('%id%' => '%id%')),
    'statsLine' => t('nc.logs.stats', array('%ok%' => '%ok%', '%bad%' => '%bad%', '%out%' => '%out%', '%pause%' => '%pause%')),
    'close'     => t('nc.logs.close'),
    'exportEmpty' => t('nc.export.empty'),
    'ms'        => t('nc.charts.ms'),
    'mbps'      => t('nc.charts.mbps'),
    'pct'       => t('nc.charts.pct'),
    'err'       => t('status.error'),
);
?>
<!DOCTYPE html>
<html lang="<?php echo i18n_html_lang(); ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo t('page.nc.title'); ?></title>

  <!-- Setzt das gespeicherte Farbschema, BEVOR die Seite gezeichnet wird. -->
  <script type="text/javascript">
    (function(){
      var theme = localStorage.getItem('theme');
      if (!theme) {
        theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) ? 'light' : 'dark';
      }
      document.documentElement.setAttribute('data-theme', theme);
    })();
  </script>

  <link rel="shortcut icon" href="../systemdata/images/Favicon/favicon.ico">
  <link rel="icon" type="image/png" href="../systemdata/images/Favicon/favicon.png" sizes="32x32">
  <link rel="icon" type="image/png" href="../systemdata/images/Favicon/favicon128.png" sizes="128x128">
  <link rel="icon" type="image/png" href="../systemdata/images/Favicon/favicon192.png" sizes="192x192">
  <link rel="apple-touch-icon" sizes="180x180" href="../systemdata/images/Favicon/apple-touch-icon.png">
  <meta name="theme-color" content="#000000">

  <!-- Made with Open Code (AI) for the world -->

  <link rel="stylesheet" href="../systemdata/css/base.layout.css?v=4" type="text/css" media="all" />
</head>

<body class="no-js tmpl-index html-default layout-1col_3 lang-<?php echo i18n_html_lang(); ?> page-network">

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

    <!-- Header: logout left, centered title, gear + theme right -->
    <header class="page-header status-header">
      <div class="header-left">
        <?php if (!php_auth_bypass()): ?>
        <a href="scripts/logout.php" class="logout-btn" title="<?php echo t('header.logout'); ?>">&larr; <?php echo t('header.logout'); ?></a>
        <?php endif; ?>
      </div>
      <h1 class="page-title status-title"><?php echo t('page.nc.title'); ?></h1>
      <div class="header-actions">
        <?php if (php_auth_can_settings()): ?>
        <a href="settings/index.php" class="theme-toggle settings-btn" aria-label="<?php echo t('header.settings.title'); ?>" title="<?php echo t('header.settings.title'); ?>">
          <img class="theme-icon" src="../systemdata/images/Buttons_etc/gear.svg" alt="" />
        </a>
        <?php endif; ?>
        <button type="button" id="theme-toggle" class="theme-toggle" aria-label="<?php echo t('header.theme'); ?>">
          <img class="theme-icon theme-moon" src="../systemdata/images/Buttons_etc/moon.svg" alt="" />
          <img class="theme-icon theme-sun"  src="../systemdata/images/Buttons_etc/sun.svg"  alt="" />
        </button>
      </div>
    </header>

    <div class="item-page">

      <p class="page-subtitle"><?php echo t('nc.subtitle'); ?></p>
      <p class="nc-security"><?php echo t('nc.security'); ?></p>

      <div class="nc-statusbar">
        <span class="nc-status <?php echo $monitorAlive ? 'is-ok' : 'is-error'; ?>">
          <span class="nc-dot"></span>
          <?php echo $monitorAlive ? t('nc.monitor.running') : t('nc.monitor.stopped'); ?>
        </span>
        <span class="nc-status <?php echo $speedtestAvail ? 'is-ok' : 'is-warn'; ?>">
          <span class="nc-dot"></span>
          <?php echo t('nc.speedtest.heading'); ?>: <?php echo $speedtestAvail ? t('status.ok') : t('status.error'); ?>
        </span>
      </div>

      <?php if ($pushBanner !== '') { ?>
        <div class="nc-push" id="push-banner" role="status">
          <span><?php echo htmlspecialchars($pushBanner, ENT_QUOTES, 'UTF-8'); ?></span>
          <button type="button" class="nc-push-close" aria-label="x">&times;</button>
        </div>
      <?php } ?>

      <!-- 24h warning banners (filled by JS from the status data):
           red "dead" banner ABOVE the yellow "weak" banner -->
      <div id="warn-banners"></div>

      <?php if (!$monitorAlive) { ?>
        <div class="notice error"><?php echo t('nc.monitor.warn'); ?></div>
      <?php } ?>

      <?php if (!$speedtestAvail) { ?>
        <div class="notice warn"><?php echo t('nc.speedtest.missing'); ?></div>
        <details class="nc-sthelp">
          <summary><?php echo t('nc.speedtest.help'); ?></summary>
          <ol>
            <li>Debian / Ubuntu / Raspberry Pi OS:
              <pre>curl -s https://install.speedtest.net/app/cli/install.deb.sh | sudo bash
sudo apt-get install speedtest</pre>
            </li>
            <li>Fedora / RHEL / CentOS:
              <pre>curl -s https://install.speedtest.net/app/cli/install.rpm.sh | sudo bash
sudo dnf install speedtest</pre>
            </li>
            <li>Arch Linux (AUR, e.g. with yay):
              <pre>yay -S speedtest</pre>
            </li>
            <li>Any other Linux (official binary from Ookla):
              <pre>https://install.speedtest.net/app/cli/</pre>
            </li>
            <li>Test it:  <pre>speedtest --version</pre></li>
            <li><a href="https://www.speedtest.net/apps/cli" target="_blank" rel="noopener">https://www.speedtest.net/apps/cli</a></li>
          </ol>
        </details>
      <?php } ?>

      <!-- ============ Current status (live cards, filled by JS) ============ -->
      <section class="nc-section">
        <h2 class="nc-heading"><?php echo t('nc.status.heading'); ?></h2>
        <div id="status-cards" class="nc-cards" data-loading="true">
          <span class="nc-loading">&hellip;</span>
        </div>
      </section>

      <!-- ============ Statistics (charts, filled by JS) ============ -->
      <section class="nc-section">
        <h2 class="nc-heading"><?php echo t('nc.charts.heading'); ?></h2>
        <div class="nc-chart-top">
          <button type="button" id="stats-overlay-open" class="nc-btn"><?php echo t('nc.stats.all'); ?></button>
        </div>

        <div class="nc-chart-controls">
          <label class="nc-ctl" for="chart-target">
            <span><?php echo t('nc.charts.ping'); ?></span>
            <select id="chart-target"></select>
          </label>
          <label class="nc-ctl" for="chart-range">
            <span><?php echo t('nc.charts.range'); ?></span>
            <select id="chart-range">
              <option value="all"><?php echo t('nc.charts.range.all'); ?></option>
              <option value="30"><?php echo t('nc.charts.range.30'); ?></option>
              <option value="7"><?php echo t('nc.charts.range.7'); ?></option>
              <option value="1"><?php echo t('nc.charts.range.1'); ?></option>
            </select>
          </label>
        </div>

        <div class="nc-chart-box">
          <h3><?php echo t('nc.charts.ping.latency'); ?></h3>
          <div id="chart-ping-latency" class="nc-chart"></div>
        </div>
        <div class="nc-chart-box">
          <h3><?php echo t('nc.charts.ping.loss'); ?></h3>
          <div id="chart-ping-loss" class="nc-chart"></div>
        </div>
        <div class="nc-chart-box">
          <h3><?php echo t('nc.charts.speedtest.rate'); ?></h3>
          <div id="chart-speedtest" class="nc-chart"></div>
        </div>
      </section>

      <!-- ============ Protocols: list, viewer, export ============ -->
      <section class="nc-section">
        <h2 class="nc-heading"><?php echo t('nc.logs.heading'); ?></h2>
        <p class="nc-hint"><?php echo t('nc.logs.hint'); ?></p>

        <div id="logs-list" class="nc-logs" data-loading="true">
          <span class="nc-loading">&hellip;</span>
        </div>

        <div class="nc-export-row">
          <form id="export-form" method="post" action="scripts/export.php">
            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
            <input type="hidden" name="mode" id="export-mode" value="full" />
            <div id="export-files"></div>
            <button type="button" class="nc-btn" data-mode="full"><?php echo t('nc.logs.export.full'); ?></button>
            <button type="button" class="nc-btn" data-mode="error"><?php echo t('nc.logs.export.error'); ?></button>
            <button type="button" class="nc-btn" data-mode="outage"><?php echo t('nc.logs.export.outage'); ?></button>
          </form>
        </div>

        <div id="log-viewer" class="nc-viewer" hidden>
          <div class="nc-viewer-head">
            <strong id="log-viewer-title"></strong>
            <span id="log-viewer-stats" class="nc-muted"></span>
            <button type="button" id="log-viewer-close" class="nc-btn">&times; <?php echo t('nc.logs.close'); ?></button>
          </div>
          <pre id="log-viewer-content" class="nc-viewer-content"></pre>
        </div>
      </section>

      <footer class="page-footer">
        &copy; <span id="copyright-year">2026</span> &middot; Open Code &middot; <?php echo t('nc.original'); ?> &middot; <?php echo t('brand.tagline'); ?>
      </footer>

    </div>
  </div>
  </div>
    <div class="ym-ie-clearing">&nbsp;</div>
    </div>
  </div>
  </div>

  <!-- Statistics overlay: ALL results at a glance (ping & speedtest
       separately), opened with the "All statistics" button -->
  <div id="stats-overlay" class="nc-overlay" hidden>
    <div class="nc-overlay-box">
      <div class="nc-overlay-head">
        <strong><?php echo t('nc.stats.title'); ?></strong>
        <button type="button" id="stats-overlay-close" class="nc-btn">&times; <?php echo t('nc.stats.close'); ?></button>
      </div>
      <div id="stats-overlay-body" class="nc-overlay-body"><span class="nc-loading">&hellip;</span></div>
    </div>
  </div>

  <div class="corner-watermark"><?php echo t('brand.tagline'); ?></div>

  <!-- Theme switch (dark / light) -->
  <script type="text/javascript">
    (function(){
      var btn = document.getElementById('theme-toggle');
      btn.addEventListener('click', function(){
        var html = document.documentElement;
        var next = (html.getAttribute('data-theme') === 'dark') ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
      });
      var y = document.getElementById('copyright-year');
      if (y) { y.textContent = new Date().getFullYear(); }
    })();
  </script>

  <!-- Everything dynamic: live status, charts, protocol list, export -->
  <script type="text/javascript">
    var I18N = <?php echo json_encode($jsStrings, JSON_UNESCAPED_UNICODE); ?>;
    var CSRF = <?php echo json_encode($csrf); ?>;
    (function(){
      'use strict';

      function esc(s) {
        return String(s).replace(/[&<>"']/g, function(c){
          return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
      }

      /* ---------------- live status cards ---------------- */
      function kindClass(k) {
        if (k === 'ok')   { return 'is-ok'; }
        if (k === 'bad')  { return 'is-bad'; }
        if (k === 'out')  { return 'is-out'; }
        return 'is-muted';
      }
      function kindLabel(k) {
        if (k === 'ok')   { return I18N.ok; }
        if (k === 'bad')  { return I18N.bad; }
        if (k === 'out')  { return I18N.out; }
        return I18N.err;
      }

      var targetOptions = [];

      /* ---------------- 24h warning banners ----------------
         red "dead" banner ABOVE the yellow "weak" banner; both come
         from the status endpoint and refresh with every poll. */
      function renderWarnings(data) {
        var box = document.getElementById('warn-banners');
        if (!box) { return; }
        var html = '';
        if (data.emailEnabled && data.emailError) {
          html += '<div class="notice error">' + esc(I18N.mailError.replace('%e%', data.emailError)) + '</div>';
        }
        if (data.warnings && data.warnings.dead && data.warnings.dead.length) {
          var dead = data.warnings.dead.map(function(w){
            return esc(w.name) + ' (' + esc(w.date + ' ' + w.from + '-' + w.to) + (w.ongoing ? I18N.warnOngoing : '') + ')';
          }).join(', ');
          html += '<div class="notice error nc-warn-dead">' + esc(I18N.warnDead.replace('%t%', data.warnings.dead.length)) + ': ' + dead + '</div>';
        }
        if (data.warnings && data.warnings.weak && data.warnings.weak.length) {
          var weak = data.warnings.weak.map(function(w){
            return esc(w.name) + ' (' + esc(w.date + ' ' + w.from + '-' + w.to) + (w.ongoing ? I18N.warnOngoing : '') + ')';
          }).join(', ');
          html += '<div class="notice warn nc-warn-weak">' + esc(I18N.warnWeak.replace('%t%', data.warnings.weak.length)) + ': ' + weak + '</div>';
        }
        box.innerHTML = html;
      }

      function renderStatus(data) {
        renderWarnings(data);
        var box = document.getElementById('status-cards');
        if (!data.targets || data.targets.length === 0) {
          box.innerHTML = '<p class="nc-muted">' + esc(I18N.noTargets) + '</p>';
          return;
        }
        var html = '';
        targetOptions = data.targets;
        for (var i = 0; i < data.targets.length; i++) {
          var t = data.targets[i];
          var cls, label, detail;
          if (!t.enabled) {
            cls = 'is-muted'; label = I18N.disabled; detail = esc(t.name) + ' &middot; ' + esc(t.target);
          } else if (t.inPause) {
            cls = 'is-pause'; label = I18N.pause; detail = esc(t.name) + ' &middot; ' + esc(t.target);
          } else if (!t.last) {
            cls = 'is-muted'; label = I18N.never; detail = esc(t.name) + ' &middot; ' + esc(t.target);
          } else {
            cls = kindClass(t.last.kind);
            label = kindLabel(t.last.kind);
            detail = esc(t.name) + ' &middot; ' + esc(t.target);
          }
          html += '<div class="nc-card ' + cls + '">'
               +    '<span class="nc-dot"></span><strong>' + esc(label) + '</strong>'
               +    '<span class="nc-card-name">' + detail + '</span>';
          if (t.enabled && t.last) {
            html += '<span class="nc-card-meta">'
                 +  esc(I18N.last
                        .replace('%time%', t.last.when)
                        .replace('%kind%', kindLabel(t.last.kind))
                        .replace('%min%', t.last.min)
                        .replace('%max%', t.last.max)
                        .replace('%loss%', t.last.loss))
                 +  '</span>';
          }
          html += '</div>';
        }
        box.innerHTML = html;
        fillTargetSelect();
      }

      function refreshStatus() {
        fetch('scripts/status.php', { credentials: 'same-origin' })
          .then(function(r){ return r.json(); })
          .then(renderStatus)
          .catch(function(){ /* next poll retries */ });
      }

      function fillTargetSelect() {
        var sel = document.getElementById('chart-target');
        if (!sel || !targetOptions.length) { return; }
        var current = sel.value;
        var opts = '';
        for (var i = 0; i < targetOptions.length; i++) {
          var t = targetOptions[i];
          opts += '<option value="' + esc(t.id) + '">' + esc(t.name) + '</option>';
        }
        sel.innerHTML = opts;
        if (current && targetOptions.some(function(t){ return t.id === current; })) {
          sel.value = current;
        } else {
          sel.value = targetOptions[0].id;
        }
      }

      /* ---------------- charts (plain SVG, no libraries) ---------------- */
      function chart(svgLines, w, h) {
        return '<svg viewBox="0 0 ' + w + ' ' + h + '" preserveAspectRatio="none" role="img">'
             + svgLines + '</svg>';
      }

      /* Draws a multi-series line chart into a container.
         series: [{label, color, points:[{x,y}]}] - x is only a LABEL (e.g. a
         date); the horizontal position comes from the point index, so the
         chart also works when the x values are not numbers.
         yUnit is shown as the axis label. */
      function drawLines(el, series, yUnit, yFrom0) {
        if (!series.length || !series.some(function(s){ return s.points.length > 1; })) {
          el.innerHTML = '<p class="nc-muted">' + esc(I18N.chartsEmpty) + '</p>';
          return;
        }
        var W = 640, H = 220, L = 44, R = 8, T = 10, B = 24;
        var all = [];
        series.forEach(function(s){ all = all.concat(s.points); });
        var minY = Infinity, maxY = -Infinity;
        all.forEach(function(p){
          if (p.y < minY) { minY = p.y; }
          if (p.y > maxY) { maxY = p.y; }
        });
        if (yFrom0 || minY > 0) { minY = Math.min(minY, 0); }
        if (maxY === minY) { maxY = minY + 1; }
        var pad = (maxY - minY) * 0.08;
        minY = Math.max(0, minY - pad); maxY = maxY + pad;

        /* the longest series defines the x scale (all series share the
           same day axis here) */
        var n = 0;
        series.forEach(function(s){ n = Math.max(n, s.points.length); });
        if (n < 2) { n = 2; }

        function px(i) { return L + (n === 1 ? 0 : i / (n - 1) * (W - L - R)); }
        function py(y) { return T + (1 - (y - minY) / (maxY - minY)) * (H - T - B); }

        var out = '';
        /* grid + y labels (4 steps) */
        for (var g = 0; g <= 4; g++) {
          var gy = minY + (maxY - minY) * g / 4;
          var yy = py(gy);
          out += '<line x1="' + L + '" y1="' + yy + '" x2="' + (W - R) + '" y2="' + yy + '"'
               + ' stroke="var(--border)" stroke-width="1"/>'
               + '<text x="' + (L - 6) + '" y="' + (yy + 4) + '" text-anchor="end" font-size="10" fill="var(--text-muted)">'
               + (Math.round(gy * 10) / 10) + '</text>';
        }
        /* x labels: first / middle / last of the longest series */
        var labelSeries = null;
        series.forEach(function(s){ if (!labelSeries || s.points.length > labelSeries.length) { labelSeries = s.points; } });
        [[0, 'start'], [Math.floor((labelSeries.length - 1) / 2), 'middle'], [labelSeries.length - 1, 'end']].forEach(function(x){
          if (!labelSeries[x[0]]) { return; }
          out += '<text x="' + px(x[0]) + '" y="' + (H - 8) + '" text-anchor="' + x[1] + '" font-size="10" fill="var(--text-muted)">'
               + esc(String(labelSeries[x[0]].x)) + '</text>';
        });
        /* series */
        series.forEach(function(s){
          if (s.points.length === 0) { return; }
          var d = '';
          s.points.forEach(function(p, i){
            d += (i === 0 ? 'M' : 'L') + px(i).toFixed(1) + ' ' + py(p.y).toFixed(1) + ' ';
          });
          out += '<path d="' + d + '" fill="none" stroke="' + s.color + '" stroke-width="2"/>';
        });
        /* legend */
        var lx = L;
        series.forEach(function(s){
          out += '<rect x="' + lx + '" y="2" width="10" height="4" fill="' + s.color + '"/>'
               + '<text x="' + (lx + 14) + '" y="8" font-size="10" fill="var(--text)">' + esc(s.label) + '</text>';
          lx += 24 + s.label.length * 6;
        });

        el.innerHTML = chart(out, W, H)
          + '<span class="nc-chart-unit">' + esc(yUnit) + '</span>';
      }

      function refreshCharts() {
        var tsel = document.getElementById('chart-target');
        var rsel = document.getElementById('chart-range');
        var tid = tsel ? tsel.value : '';
        var range = rsel ? rsel.value : 'all';

        if (tid) {
          fetch('scripts/stats.php?target=' + encodeURIComponent(tid) + '&range=' + encodeURIComponent(range), { credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(data){
              if (!data.ok || !data.series) { return; }
              var series = data.series.map(function(d){ return { x: d.date, y: d.avgMin }; });
              var series2 = data.series.map(function(d){ return { x: d.date, y: d.avgMax }; });
              drawLines(document.getElementById('chart-ping-latency'), [
                { label: 'min', color: '#4da3ff', points: series },
                { label: 'max', color: '#f5b50a', points: series2 }
              ], I18N.ms, true);
              var loss = data.series.map(function(d){ return { x: d.date, y: d.lossPct }; });
              drawLines(document.getElementById('chart-ping-loss'), [
                { label: I18N.pct, color: '#c23b3b', points: loss }
              ], I18N.pct, true);
            })
            .catch(function(){ /* ignore */ });
        }

        fetch('scripts/stats.php?range=' + encodeURIComponent(range), { credentials: 'same-origin' })
          .then(function(r){ return r.json(); })
          .then(function(data){
            if (!data.ok || !data.series) { return; }
            var down = data.series.map(function(d){ return { x: d.date, y: d.avgDown }; });
            var up   = data.series.map(function(d){ return { x: d.date, y: d.avgUp }; });
            drawLines(document.getElementById('chart-speedtest'), [
              { label: '\u2193', color: '#2cc05a', points: down },
              { label: '\u2191', color: '#7c3aed', points: up }
            ], I18N.mbps, false);
          })
          .catch(function(){ /* ignore */ });
      }

      /* ---------------- statistics overlay ----------------
         Shows ALL results at a glance: one latency + one loss chart per
         target (section "ping") and the speedtest chart (own section). */
      var overlayBusy = false;

      function overlayChartBox(title) {
        return '<div class="nc-chart-box"><h3>' + esc(title) + '</h3><div class="nc-chart"></div></div>';
      }

      function fillOverlayChart(box, series, unit, from0) {
        var el = box.querySelector('.nc-chart');
        if (el) { drawLines(el, series, unit, from0); }
      }

      function openStatsOverlay() {
        var ov = document.getElementById('stats-overlay');
        var body = document.getElementById('stats-overlay-body');
        if (!ov || !body || overlayBusy) { return; }
        overlayBusy = true;
        ov.hidden = false;
        body.innerHTML = '<span class="nc-loading">' + esc(I18N.statsLoading) + '</span>';

        var targets = targetOptions.slice();
        var speedDone = false;

        function tryFinish() {
          if (body.querySelectorAll('.nc-chart-box').length >= targets.length * 2 + 1) { overlayBusy = false; }
        }

        /* one block per target: latency + loss */
        targets.forEach(function(t){
          var box = document.createElement('div');
          box.className = 'nc-overlay-target';
          box.innerHTML = '<h4>' + esc(I18N.statsPing) + ': ' + esc(t.name) + '</h4>'
            + overlayChartBox(I18N.ms) + overlayChartBox(I18N.pct);
          body.appendChild(box);
          fetch('scripts/stats.php?target=' + encodeURIComponent(t.id) + '&range=30', { credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(data){
              if (!data.ok || !data.series) { return; }
              var s1 = data.series.map(function(d){ return { x: d.date, y: d.avgMin }; });
              var s2 = data.series.map(function(d){ return { x: d.date, y: d.avgMax }; });
              var s3 = data.series.map(function(d){ return { x: d.date, y: d.lossPct }; });
              fillOverlayChart(box.children[1], [
                { label: 'min', color: '#4da3ff', points: s1 },
                { label: 'max', color: '#f5b50a', points: s2 }
              ], I18N.ms, true);
              fillOverlayChart(box.children[2], [
                { label: I18N.pct, color: '#c23b3b', points: s3 }
              ], I18N.pct, true);
              tryFinish();
            })
            .catch(function(){ tryFinish(); });
        });

        /* speedtest in its own section at the end */
        var stBox = document.createElement('div');
        stBox.className = 'nc-overlay-target';
        stBox.innerHTML = '<h4>' + esc(I18N.statsSpeed) + '</h4>' + overlayChartBox(I18N.mbps);
        body.appendChild(stBox);
        fetch('scripts/stats.php?range=30', { credentials: 'same-origin' })
          .then(function(r){ return r.json(); })
          .then(function(data){
            if (!data.ok || !data.series) { return; }
            var down = data.series.map(function(d){ return { x: d.date, y: d.avgDown }; });
            var up   = data.series.map(function(d){ return { x: d.date, y: d.avgUp }; });
            fillOverlayChart(stBox.children[1], [
              { label: '\u2193', color: '#2cc05a', points: down },
              { label: '\u2191', color: '#7c3aed', points: up }
            ], I18N.mbps, false);
            tryFinish();
          })
          .catch(function(){ tryFinish(); });

        /* remove the loading text as soon as the first chart is in */
        var loading = body.querySelector('.nc-loading');
        if (loading) { loading.parentNode.removeChild(loading); }
      }

      function closeStatsOverlay() {
        var ov = document.getElementById('stats-overlay');
        var body = document.getElementById('stats-overlay-body');
        if (ov) { ov.hidden = true; }
        if (body) { body.innerHTML = '<span class="nc-loading">&hellip;</span>'; }
        overlayBusy = false;
      }

      var ovOpen = document.getElementById('stats-overlay-open');
      if (ovOpen) { ovOpen.addEventListener('click', openStatsOverlay); }
      var ovClose = document.getElementById('stats-overlay-close');
      if (ovClose) { ovClose.addEventListener('click', closeStatsOverlay); }
      var ovSelf = document.getElementById('stats-overlay');
      if (ovSelf) {
        ovSelf.addEventListener('click', function(e){
          if (e.target === ovSelf) { closeStatsOverlay(); }
        });
      }

      /* ---------------- push banner: dismiss with the x ---------------- */
      var pushClose = document.querySelector('#push-banner .nc-push-close');
      if (pushClose) {
        pushClose.addEventListener('click', function(){
          var b = document.getElementById('push-banner');
          if (b) { b.parentNode.removeChild(b); }
        });
      }

      /* ---------------- protocol list ---------------- */
      function renderLogs(data) {
        var box = document.getElementById('logs-list');
        if (!data.logs || data.logs.length === 0) {
          box.innerHTML = '<p class="nc-muted">' + esc(I18N.logsNone) + '</p>';
          return;
        }
        var html = '';
        for (var i = 0; i < data.logs.length; i++) {
          var lg = data.logs[i];
          var kindLabelTxt = lg.kind === 'ping' ? 'ping' : 'speedtest';
          html += '<label class="nc-log-row">'
               +    '<input type="checkbox" name="files[]" value="' + esc(lg.id) + '" />'
               +    '<span class="nc-log-kind">' + kindLabelTxt + '</span>'
               +    '<span class="nc-log-date">' + esc(lg.date) + '</span>'
               +    '<span class="nc-log-name">' + esc(lg.name) + '</span>'
               +    '<span class="nc-log-meta">' + lg.lines + '</span>'
               +    '<button type="button" class="nc-btn nc-log-view" data-id="' + esc(lg.id) + '">' + esc(I18N.view) + '</button>'
               +  '</label>';
        }
        box.innerHTML = html;

        var viewBtns = box.querySelectorAll('.nc-log-view');
        for (var v = 0; v < viewBtns.length; v++) {
          viewBtns[v].addEventListener('click', function(e){
            e.preventDefault();
            openLog(this.getAttribute('data-id'));
          });
        }
      }

      function refreshLogs() {
        fetch('scripts/logs-api.php?action=list', { credentials: 'same-origin' })
          .then(function(r){ return r.json(); })
          .then(renderLogs)
          .catch(function(){ /* ignore */ });
      }

      function openLog(id) {
        fetch('scripts/logs-api.php?action=view&id=' + encodeURIComponent(id), { credentials: 'same-origin' })
          .then(function(r){ return r.json(); })
          .then(function(data){
            if (!data.ok) { return; }
            var viewer = document.getElementById('log-viewer');
            document.getElementById('log-viewer-title').textContent =
              I18N.viewing.replace('%id%', data.id);
            if (data.kind === 'ping') {
              document.getElementById('log-viewer-stats').textContent =
                I18N.statsLine
                  .replace('%ok%', data.stats.ok)
                  .replace('%bad%', data.stats.bad)
                  .replace('%out%', data.stats.out)
                  .replace('%pause%', data.stats.pause);
            } else {
              document.getElementById('log-viewer-stats').textContent =
                data.lines.length + ' / ' + data.id;
            }
            document.getElementById('log-viewer-content').textContent =
              data.lines.join('\n');
            viewer.hidden = false;
            viewer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          })
          .catch(function(){ /* ignore */ });
      }

      document.getElementById('log-viewer-close').addEventListener('click', function(){
        document.getElementById('log-viewer').hidden = true;
      });

      /* ---------------- export (hidden form POST) ---------------- */
      var form = document.getElementById('export-form');
      var modeField = document.getElementById('export-mode');
      var filesBox = document.getElementById('export-files');
      var exportBtns = document.querySelectorAll('.nc-export-row .nc-btn');
      for (var b = 0; b < exportBtns.length; b++) {
        exportBtns[b].addEventListener('click', function(){
          var picked = document.querySelectorAll('#logs-list input[name="files[]"]:checked');
          if (picked.length === 0) {
            alert(I18N.exportEmpty);
            return;
          }
          modeField.value = this.getAttribute('data-mode');
          filesBox.innerHTML = '';
          for (var p = 0; p < picked.length; p++) {
            filesBox.innerHTML += '<input type="hidden" name="files[]" value="'
              + esc(picked[p].value) + '" />';
          }
          form.submit();
        });
      }

      /* ---------------- start + intervals ---------------- */
      document.getElementById('chart-target').addEventListener('change', refreshCharts);
      document.getElementById('chart-range').addEventListener('change', refreshCharts);

      refreshStatus();
      setInterval(refreshStatus, 8000);
      refreshLogs();
      /* charts start after the first status poll filled the target list */
      setTimeout(refreshCharts, 700);
      setInterval(refreshLogs, 60000);
    })();
  </script>

</body>
</html>
