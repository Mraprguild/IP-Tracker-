# MRAPRGUILD IP Tracker Pro v2.0.0

A redesigned PHP terminal utility for approximate geolocation of **public IP addresses**. Supports Termux, Debian and Ubuntu, IPv4 and IPv6, a colorful interactive menu, JSON export, validation, and HTTPS lookups.

> IP geolocation cannot identify a person's exact GPS location, home address, or live movements. Use for authorized network diagnostics and respect the lookup provider's terms.

## Termux installation

Install Termux from F-Droid, then run:

```sh
pkg update
pkg install git php -y
git clone https://github.com/Mraprguild/IP-Tracker-.git
cd IP-Tracker-
sh install
ip-tracer start
```

Termux's `PREFIX` is automatically used. No `sudo` or root required.

## Debian / Ubuntu installation

```sh
sudo apt update
sudo apt install git php-cli php-curl -y
git clone https://github.com/Mraprguild/IP-Tracker-.git
cd IP-Tracker-
sudo sh install
ip-tracer --help
```

## Commands

| Command | Purpose |
| --- | --- |
| `ip-tracer start` | Neon terminal menu |
| `ip-tracer -m` | Your public IP information |
| `ip-tracer -t 8.8.8.8` | Query IPv4 |
| `ip-tracer -t 2001:4860:4860::8888` | Query IPv6 |
| `ip-tracer -t 8.8.8.8 --json` | JSON output |
| `trace -m` | Alias for `ip-tracer -m` |
| `ip-tracer --version` | Show version |
| `ip-tracer update` | Fetch updated source and reinstall |

### UI preview

```text
  ╔══════════════════════════════════════════════════╗
  ║  ◆ MRAPRGUILD  /  IP TRACKER PRO              ║
  ║  ◈ Network Intelligence Terminal        v2.0.0 ║
  ╚══════════════════════════════════════════════════╝

  [1]  Track IP address
  [2]  Detect my public IP
  [3]  Help & commands
  [4]  About
  [0]  Exit

  MRAPRGUILD >
```

## Testing

```sh
php -l tracker.php
php tests/test.php
sh -n install ip-tracer trace update.sh
```

## Implementation

The new CLI calls `https://ipwho.is/` using PHP cURL with TLS certificate verification, connection and response timeouts, and parses JSON safely. No insecure PHP `unserialize()` of remote responses. Provider availability, pricing, quotas and commercial permissions are governed by its current terms. HTTPS access is required. Older scripts remain in `modules/` for historical reference; the new installer and commands use `tracker.php`.

## Upgrade from old installations

Run `sh install` inside the current repository. This installs the new commands into `$PREFIX/bin` and the PHP CLI in `$PREFIX/share/mraprguild-ip-tracker`. Legacy installations under `/usr/share/IP-Tracer` are not deleted automatically.

## Version history

**v2.0.0** — New CLI, modern terminal UI, HTTPS API, IPv6 support, input validation, JSON mode, robust installer/updater, CI and tests.
