# Network Check

Made with Open Code (AI) for the world

> **Status: Early Alpha, Testing needed, Bug reports welcome, Commits appreciated**


*This Program has* **NO COPYRIGHT** *protection and is* **FREE TO USE** *for*
*everyone!*
*Feel free to use it however you want!*

*But think of: Supporting* **this original** *and committing code to it for*
*making it better will make* **EVERYBODY** *profit.*
*To copy and improve this program just for yourself is fine too but egoistic.*



Network Check is a small Linux web app that watches your network
permanently for checking its quality and identtification of problems:

- **Pings** any number of targets (IP addresses or URLs) at a configurable
  interval per target, with a name (alias) for each. Selected targets can
  have **pause windows** (fixed days + times) in which no pings are sent -
  the protocol gets the filler line `<--- Ping pause --->` exactly once per
  pause interval.
- **Speedtests** with the official Ookla CLI (`speedtest`) at fixed times on
  fixed days. If the tool is not installed, the feature is skipped and the
  UI shows step-by-step installation instructions instead.
- Everything is written into **plain text protocols** (one file per target
  per day, one per day for speedtests), viewable in the web UI, with a
  configurable **retention** time.
- The main page shows **statistics charts** (ping latency and packet loss
  per target, speedtest download/upload) over all available protocols or a
  selected time frame.
- Protocols can be **selected in a list and exported**: as complete
  protocols, as error protocols (bad or dead connections) or as outage
  protocols (100% loss only). One selected file downloads as `.txt`,
  several as `.zip`.
- **Dashboard banners (24 h)**: more than 10 weak measurements in a row
  show a yellow banner, complete failures (dead packets) a red banner above
  it - each with the affected targets and the time period. Mail sending
  problems show a persistent red banner until the next successful send.
- **"All statistics" overlay**: one click opens all results at a glance -
  one latency and one loss chart per ping target plus the speedtest chart,
  ping and speedtest strictly separated.
- **Daily report e-mail** (settings, "E-Mail" tab): once per day the
  statistics as embedded SVG images (with descriptions in the text), the
  day's complete protocols as an **uncompressed ZIP** and the key numbers
  as text. Any SMTP server (SSL / STARTTLS / plain, AUTH LOGIN), free
  subject line, configurable send time. Saving sends a **test e-mail**
  right away; the result appears as a push banner on the dashboard that
  stays until reload or dismissed with the x button.

No root rights are needed: pings, the Ookla CLI and ports above 1024 all
work as a normal user. Because of that, the project follows the normal
"web edition" structure of the WoL/Power-Scheduler family (no system
packages, no permanent privileges).

## Requirements

- Linux with PHP 7.4 or newer (php-cli), standard modules only.
- PHP modules **`php-mbstring`** and **`php-mysql`**.
- `ping` (iputils-ping, preinstalled almost everywhere).
- Optional: the Ookla Speedtest CLI (see below).

## Start

```sh
./start-server.sh
```

This starts BOTH the web server and the background monitor. Default port:
**8087** (managed in Settings → Server; `NETWORK_CHECK_PORT=x ./start-server.sh`
overrides it once). The UI is password protected; the default login is
`admin` / `admin` (standard login per project norm) - change it under Settings → Users.

Open `http://<this-machine>:8087/`. The root page redirects to the
"Network Check" app folder.

## Login

- Default: `admin` / `admin` (Settings → Users changes it).
- Every user may open the main page; only users with the settings
  permission may open the settings page. The last remaining user always
  keeps settings access.

## Configuration (Settings)

Six tabs:

| Tab | Contents |
| --- | --- |
| **Ping targets** | One row per target: alias, IP/URL, interval (seconds), active flag, and any number of pause windows (weekday checkboxes + from/to time; windows may cross midnight). |
| **Speedtest** | Global on/off, plus rows of "day checkboxes + time" for the measurements. Shows whether the Ookla CLI is installed. |
| **Server** | Network port, protocol retention (days), slow threshold (ms), packets per ping. |
| **E-Mail** | Daily report e-mail: SMTP server, port, encryption, login, sender, recipient, subject, send time. Saving sends a test e-mail immediately. |
| **Users** | Login accounts and settings permission. |
| **Translation engine** | The standard automatic UI translation (EN + DE built in, every other language via LibreTranslate / MyMemory / Google Cloud Translate, fallback English). |

The target/speedtest/retention configuration is stored in
`data/monitor-config.json` (read by the background monitor); port and users
are plain PHP files in `Network Check/settings/`.

## The ping protocol format

One file per target per day: `data/logs/ping/<alias>/<YYYY-MM-DD>.txt`.
The line format is fixed (leading spaces matter):

```text
2026-11-04 08:15:02 |     Latency: Minimum = 3.2 ms, Maximum = 12.8 ms | Packet loss: [0% loss] lost = 0, sent = 5, received = 5 | Ping target = 192.168.0.1, Router
```

- Every line starts with a timestamp (`YYYY-MM-DD HH:MM:SS | `).
- OK (no loss, not slow): the classification prefix is **four spaces**.
- Bad or slow (packet loss > 0% or maximum latency above the slow
  threshold): the classification prefix is `-   `.
- 100% loss / unreachable: the classification prefix is `!   ` (the
  latency fields show **99.99 ms** in that case).

Pause filler (once per pause interval, no other lines while paused - the
filler itself carries no timestamp):

```text
<--- Ping pause --->
```

The speedtest protocol lives in `data/logs/speedtest/<YYYY-MM-DD>.txt`:

```text
2026-11-04 08:15:02 | Download = 379.82 Mbps | Upload = 45.23 Mbps | Ping = 12.3 ms | Server = ISP - Town
! 2026-11-04 20:15:04 | Speedtest failed: connection timeout
```

## Statistics

The charts on the main page are built from the protocol files:

- **Ping** (per target, selectable): average minimum/maximum latency per
  day and packet loss per day.
- **Speedtest**: average download/upload per day.

The protocols carry a timestamp per line; the charts aggregate them
**per day** so long ranges stay readable. Time frames: all available
protocols, last 30 days, last 7 days or today.

## Export

Select protocols in the list (multi-select), then choose:

| Mode | Contents |
| --- | --- |
| **Full protocols** | Every line. |
| **Error protocols** | Only bad or dead connections (lines starting with `-   ` or `!   `). |
| **Outage protocols** | Only 100% loss entries (lines starting with `!   `). |

One selected protocol downloads as `.txt`; several as `.zip` (built without
any PHP zip extension). Speedtest protocols export the same way (their
failed lines count as error/outage entries).

## Speedtest CLI (Ookla)

The tool is NOT installed by this project. When it is missing, the feature
is skipped and the UI shows the installation help. Official ways:

```sh
# Debian / Ubuntu / Raspberry Pi OS
curl -s https://install.speedtest.net/app/cli/install.deb.sh | sudo bash
sudo apt-get install speedtest

# Fedora / RHEL / CentOS
curl -s https://install.speedtest.net/app/cli/install.rpm.sh | sudo bash
sudo dnf install speedtest

# any Linux: official binaries
https://install.speedtest.net/app/cli/
```

Details: <https://www.speedtest.net/apps/cli>

## The background monitor

`Network Check/scripts/monitor.php` is started by `start-server.sh` and
checks every 20 seconds:

- which target is due (interval since its last ping),
- whether it is inside a pause window (filler line once, no pings),
- whether a configured speedtest time is due (minute-exact, runs once),
- once per hour: delete protocols older than the retention setting.

Manual runs:

```sh
php Network\ Check/scripts/monitor.php --once                # one tick (cron mode)
php Network\ Check/scripts/monitor.php --once --run-now      # ping every target NOW
php Network\ Check/scripts/monitor.php --once --simulate --run-now   # fake results, no network
```

## Security notes

- The UI is password protected (sessions, CSRF tokens for every export and
  settings action). Use it on a trusted home network only.
- The `data/` folder (configuration, state, protocols) is blocked by
  `router.php` (built-in server) and `data/.htaccess` (Apache).
- Export and settings endpoints re-check the session and the CSRF token.
- No root rights, no listening services besides the web UI itself.

## Tests

```sh
php tests/test-lib.php        # 45 unit tests: line format, parsing, pauses, zip, retention
bash tests/integration.sh     # monitor ticks: pause filler once, exact log format
bash tests/web-test.sh        # 30 web tests: login, endpoints, stats, export txt/zip
```

The web test seeds its own demo data and cleans it up afterwards.

## Folder structure

```
Network Check/
├── index.html                 # Redirect to the "Network Check" app
├── start-server.sh            # Starts web server + background monitor
├── router.php                 # Blocks /data/ for the built-in PHP server
├── Network Check/
│   ├── index.php              # Main page: status cards, charts, protocols, export
│   ├── scripts/
│   │   ├── lib.php            # Core: config, pauses, ping/speedtest, protocols, zip
│   │   ├── monitor.php        # Background monitor (daemon)
│   │   ├── status.php         # JSON: live target states
│   │   ├── stats.php          # JSON: chart series
│   │   ├── logs-api.php       # JSON: protocol list + viewer
│   │   ├── export.php         # txt / zip download (CSRF)
│   │   ├── php-auth.php / login.php / logout.php
│   │   └── autotranslate/     # Standard translation system (EN + DE + services)
│   └── settings/index.php     # Tabs: targets / speedtest / server / users / translation
├── systemdata/                # Shared CSS chain, images, php-info.php
├── data/                      # Config + state + protocols (blocked from the web)
├── project_infos/             # README, LICENSE, standalone preview
└── tests/                     # test-lib.php, integration.sh, web-test.sh
```

## The "Made with Open Code (AI)" standard

Projects by author Open Code (AI) with co-author @FriendlyHacker follow this
self-imposed standardized norm and are therefore easily combinable:

- everything is written in English,
- every file starts with the line `Made with Open Code (AI) for the world`,
- the project ships under CC0 1.0 unless stated otherwise,
- web UIs share one CSS layout system and the automatic translation standard,
- non-web tools share the same packaging, documentation and preview structure,
- a `project_infos/` folder contains README, license and a static preview,
- the work is released without copyright reservations.

## Credits

- **Original author** of the first draft this tool family is based on:
  **@marcempunkt**.
- This project was written from scratch by Open Code (AI) with co-author
  @FriendlyHacker.

## License

Network Check is released into the public domain under **CC0 1.0
Universal**. See `LICENSE` for the full text.
