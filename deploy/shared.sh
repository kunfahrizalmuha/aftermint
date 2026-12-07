#!/usr/bin/env bash
# Aftermint on shared PHP hosting without root or a credit card (for example serv00.com).
# The host serves the folder, cron runs the collector, and Telegram reaches the bot by webhook,
# so nothing has to stay running.
#
#   tar xzf aftermint-server.tgz
#   bash aftermint/deploy/shared.sh <web folder> <public https address>
#   bash aftermint/deploy/shared.sh ~/domains/NAME.serv00.net/public_html https://NAME.serv00.net
#
# Run it again with a new bundle to update the code: the site keeps its own database and .env.
# Add --fresh-data as a third argument to replace the database with the one in the bundle.

set -eu

WEB="${1:-}"
URL="${2:-}"
FRESH=0
[ "${3:-}" = "--fresh-data" ] && FRESH=1
SRC="$(cd "$(dirname "$0")/.." && pwd)"
say() { printf '\n== %s\n' "$1"; }
warn() { printf '!! %s\n' "$1"; }

if [ -z "$WEB" ] || [ -z "$URL" ]; then
  echo "Usage: bash $0 <web folder> <public https address>"
  echo "  e.g. bash $0 ~/domains/NAME.serv00.net/public_html https://NAME.serv00.net"
  exit 1
fi
URL="${URL%/}"
case "$URL" in
  https://*) ;;
  *) echo "The address must start with https:// (Telegram and wallets need it)."; exit 1 ;;
esac
if [ ! -f "$SRC/index.php" ] || [ ! -d "$SRC/app" ]; then
  echo "Run this from the unpacked bundle: bash aftermint/deploy/shared.sh ..."
  exit 1
fi
mkdir -p "$WEB"
WEB="$(cd "$WEB" && pwd)"
if [ "$WEB" = "$SRC" ]; then
  echo "Give the web folder, not the unpacked bundle."
  exit 1
fi

PHP="$(command -v php || true)"
[ -n "$PHP" ] || { echo "php was not found on this host."; exit 1; }
say "PHP $("$PHP" -r 'echo PHP_VERSION;' 2>/dev/null | tail -n 1)"
for ext in pdo_sqlite curl mbstring json openssl; do
  "$PHP" -m | grep -qi "^$ext\$" || { echo "PHP extension $ext is missing on this host."; exit 1; }
done

# 1. Code. data/ and .env already in the web folder are kept.
say "Copying Aftermint to $WEB"
if [ -f "$WEB/index.html" ] && [ ! -f "$WEB/index.php" ]; then
  mv "$WEB/index.html" "$WEB/index.html.host-default"
fi
if command -v rsync >/dev/null 2>&1; then
  rsync -a --exclude=/data/ --exclude=/.env "$SRC/" "$WEB/"
else
  (cd "$SRC" && tar cf - --exclude ./data --exclude ./.env .) | (cd "$WEB" && tar xf -)
fi
mkdir -p "$WEB/data/cache"
[ -f "$WEB/.env" ] || cp "$SRC/.env" "$WEB/.env"
if [ -f "$SRC/data/aftermint.sqlite" ] && { [ "$FRESH" -eq 1 ] || [ ! -f "$WEB/data/aftermint.sqlite" ]; }; then
  say "Loading the census database from the bundle"
  rm -f "$WEB/data/aftermint.sqlite-wal" "$WEB/data/aftermint.sqlite-shm"
  cp "$SRC/data/aftermint.sqlite" "$WEB/data/aftermint.sqlite"
  [ -d "$SRC/data/cache" ] && cp -R "$SRC/data/cache/." "$WEB/data/cache/"
fi
# A random CRON_SECRET if it is still the example value, and AM_SCHEDULER=1: cron runs the collector, so page
# views never do collector work.
"$PHP" -r '$f = $argv[1]; $t = (string) file_get_contents($f);
  if (!preg_match("/^CRON_SECRET=(?!change-me).{16,}$/m", $t)) {
    $s = "CRON_SECRET=" . bin2hex(random_bytes(24));
    $t = preg_match("/^CRON_SECRET=.*$/m", $t) ? preg_replace("/^CRON_SECRET=.*$/m", $s, $t) : rtrim($t, "\n") . "\n" . $s . "\n";
  }
  if (!preg_match("/^AM_SCHEDULER=1$/m", $t)) { $t = rtrim($t, "\n") . "\nAM_SCHEDULER=1\n"; }
  file_put_contents($f, $t);' "$WEB/.env"
chmod 640 "$WEB/.env"

# 2. Public address, used by share links, Blinks and the bot's buttons.
"$PHP" -r '$f = $argv[1]; $u = $argv[2]; $t = (string) file_get_contents($f);
  $t = preg_match("/^APP_URL=.*$/m", $t) ? preg_replace("/^APP_URL=.*$/m", "APP_URL=" . $u, $t) : rtrim($t, "\n") . "\nAPP_URL=" . $u . "\n";
  file_put_contents($f, $t);' "$WEB/.env" "$URL"

# 3. Check from the outside: the site answers, and the keys and the database are NOT downloadable.
say "Checking $URL from the internet"
status() {
  if command -v curl >/dev/null 2>&1; then
    curl -s -o /dev/null -w '%{http_code}' --max-time 30 "$1" || true
    return
  fi
  "$PHP" -r '$c = stream_context_create(array("http" => array("ignore_errors" => true, "timeout" => 30)));
    @file_get_contents($argv[1], false, $c);
    $s = "000";
    foreach (isset($http_response_header) ? $http_response_header : array() as $h) {
        if (preg_match("#^HTTP/\S+ (\d{3})#", $h, $m)) { $s = $m[1]; }
    }
    echo $s;' "$1" 2>/dev/null | tail -n 1
}
home="$(status "$URL/")"
page="$(status "$URL/how-it-works")"
envc="$(status "$URL/.env")"
dbc="$(status "$URL/data/aftermint.sqlite")"
echo "home $home, a page $page, .env $envc, database $dbc"
if [ "$envc" = "200" ] || [ "$dbc" = "200" ]; then
  warn "DANGER: .env or the database can be downloaded. This host ignores .htaccess."
  warn "Removing $WEB/.env now so the keys are not exposed. Do not use this host for Aftermint."
  rm -f "$WEB/.env"
  exit 1
fi
if [ "$home" != "200" ] || [ "$page" != "200" ]; then
  warn "The site does not answer 200 yet."
  [ "$home" = "000" ] && warn "No answer at all: is HTTPS (Let's Encrypt) turned on for this site in the host's panel?"
  [ "$home" = "500" ] && warn "Error 500: the host may refuse the 'Options -Indexes' line. Delete the first line of $WEB/.htaccess and run this again."
  [ "$home" = "200" ] && warn "Only the home page works: rewriting (.htaccess) is off on this host."
  exit 1
fi

# 4. Collector every 15 minutes through the user's crontab (alerts and the daily digest ride along).
say "Scheduling the collector every 15 minutes"
LINE="*/15 * * * * cd $WEB && $PHP bin/collect.php --budget=540 >> $WEB/data/cron.log 2>&1"
CLEAN="0 4 * * 0 : > $WEB/data/cron.log"
( crontab -l 2>/dev/null | grep -v 'bin/collect.php' | grep -v 'data/cron.log$' || true; echo "$LINE"; echo "$CLEAN" ) | crontab -
crontab -l | grep 'bin/collect.php'

# 5. Telegram by webhook: nothing to keep running.
if grep -Eq '^TELEGRAM_BOT_TOKEN=.+' "$WEB/.env"; then
  say "Pointing the Telegram bot at $URL"
  "$PHP" "$WEB/bin/telegram.php" --webhook
  "$PHP" "$WEB/bin/telegram.php" --status
else
  warn "No TELEGRAM_BOT_TOKEN in .env, so the bot stays off."
fi

cat <<EOF

Aftermint is live at $URL

  Collector log   tail -n 50 $WEB/data/cron.log
  Bot delivery    php $WEB/bin/telegram.php --status
  Settings        $WEB/.env

Do not run "php bin/telegram.php" (the loop) anywhere else now: it switches the bot back to polling.
EOF
