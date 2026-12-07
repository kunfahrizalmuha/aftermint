#!/usr/bin/env bash
# Aftermint on one small Linux server: the website, the census collector (every 15 minutes)
# and the Telegram bot (always on). For a fresh Ubuntu 22.04 / 24.04 or Debian 12 VM, such as
# the free Google Cloud e2-micro or an Oracle Cloud Always Free VM.
#
# First install, in the folder where aftermint-server.tgz was uploaded:
#   tar xzf aftermint-server.tgz
#   sudo bash aftermint/deploy/setup.sh your-name.duckdns.org
#
# Update the code later: upload a new bundle and run the same two lines.
# The server keeps its own database and .env. Add --fresh-data to replace the database
# with the one inside the bundle.

set -euo pipefail

DOMAIN=""
FRESH=0
for a in "$@"; do
  case "$a" in
    --fresh-data) FRESH=1 ;;
    -*) echo "Unknown option: $a"; exit 1 ;;
    *) DOMAIN="$(printf '%s' "$a" | tr 'A-Z' 'a-z' | sed -E 's#^https?://##; s#/.*$##')" ;;
  esac
done

APP=/var/www/aftermint
SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
say() { printf '\n\033[1;32m== %s\033[0m\n' "$1"; }
warn() { printf '\033[1;33m!! %s\033[0m\n' "$1"; }

if [ "$(id -u)" -ne 0 ]; then
  echo "Run it with sudo: sudo bash $0 $*"
  exit 1
fi
if [ ! -f "$SRC/index.php" ] || [ ! -d "$SRC/app" ]; then
  echo "Run this from the unpacked bundle: sudo bash aftermint/deploy/setup.sh your-domain"
  exit 1
fi

# 0. A VPS that already serves other websites: stop before changing anything, so they keep working.
#    (This script turns off Apache's stock site and tunes Apache for a 1 GB machine; fine on an empty VM only.)
others=""
if command -v ss >/dev/null 2>&1; then
  for p in $(ss -ltnpH '( sport = :80 or sport = :443 )' 2>/dev/null | grep -oE 'users:\(\("[^"]+"' | cut -d'"' -f2 | sort -u); do
    [ "$p" = "apache2" ] || others="$others $p(port 80/443)"
  done
fi
if [ -d /etc/apache2/sites-enabled ]; then
  for f in /etc/apache2/sites-enabled/*; do
    [ -e "$f" ] || continue
    case "$(basename "$f")" in
      000-default.conf | aftermint.conf | aftermint-le-ssl.conf) ;;
      *) others="$others apache-site:$(basename "$f")" ;;
    esac
  done
fi
if [ -d /var/www/html ]; then
  for f in /var/www/html/* /var/www/html/.[!.]*; do
    [ -e "$f" ] || continue
    case "$(basename "$f")" in
      index.nginx-debian.html) ;;
      index.html) grep -qi 'default page' "$f" || others="$others /var/www/html" ;;
      *) others="$others /var/www/html"; break ;;
    esac
  done
fi
if [ -n "$others" ]; then
  echo "This server already hosts something else:$others"
  echo "Stopped before changing anything, so it keeps working."
  echo "Show this message to Claude: Aftermint will be set up next to it instead."
  exit 1
fi

# 1. Swap: the free VMs have 1 GB of memory, swap keeps package installs and peaks safe.
if [ "$(swapon --show --noheadings | wc -l)" -eq 0 ]; then
  say "Adding 1 GB of swap"
  fallocate -l 1G /swapfile
  chmod 600 /swapfile
  mkswap /swapfile >/dev/null
  swapon /swapfile
  grep -q '^/swapfile ' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

# 2. Packages.
say "Installing Apache, PHP, SQLite and Let's Encrypt (takes a few minutes)"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y -q
apt-get install -y -q apache2 libapache2-mod-php php-cli php-sqlite3 php-curl php-mbstring \
  sqlite3 rsync cron curl certbot python3-certbot-apache >/dev/null
php -r 'exit(version_compare(PHP_VERSION, "7.2.0", ">=") ? 0 : 1);' || { echo "PHP is too old."; exit 1; }
for ext in pdo_sqlite curl mbstring; do
  php -m | grep -qi "^$ext\$" || { echo "PHP extension $ext is missing."; exit 1; }
done
php -m | grep -qi '^sodium$' || warn "PHP sodium is missing: the survivors page skips one address check."

# 3. Domain. Without one, use <ip>.sslip.io (works at once, HTTPS may be refused there).
if [ -z "$DOMAIN" ]; then
  IP="$(curl -fsS --max-time 8 https://api.ipify.org || true)"
  if [ -z "$IP" ]; then
    echo "Give the domain: sudo bash $0 your-name.duckdns.org"
    exit 1
  fi
  DOMAIN="$(printf '%s' "$IP" | tr '.' '-').sslip.io"
  warn "No domain given, using $DOMAIN. A free DuckDNS name is nicer: see need_this.txt."
fi
if ! printf '%s' "$DOMAIN" | grep -Eq '^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$'; then
  echo "That does not look like a domain: $DOMAIN"
  exit 1
fi

# 4. Code to /var/www/aftermint. data/ and .env on the server are kept.
say "Copying Aftermint to $APP"
mkdir -p "$APP/data"
if [ "$SRC" != "$APP" ]; then
  rsync -a --delete --exclude=/data/ --exclude=/.env "$SRC/" "$APP/"
  if [ ! -f "$APP/.env" ] && [ -f "$SRC/.env" ]; then
    cp "$SRC/.env" "$APP/.env"
  fi
  if [ -f "$SRC/data/aftermint.sqlite" ] && { [ "$FRESH" -eq 1 ] || [ ! -f "$APP/data/aftermint.sqlite" ]; }; then
    say "Loading the census database from the bundle"
    systemctl stop aftermint-bot 2>/dev/null || true
    rm -f "$APP/data/aftermint.sqlite-wal" "$APP/data/aftermint.sqlite-shm"
    cp "$SRC/data/aftermint.sqlite" "$APP/data/aftermint.sqlite"
    if [ -d "$SRC/data/cache" ]; then
      mkdir -p "$APP/data/cache"
      cp -a "$SRC/data/cache/." "$APP/data/cache/"
    fi
  fi
fi
if [ ! -f "$APP/.env" ]; then
  cp "$APP/.env.example" "$APP/.env"
  warn "No .env in the bundle: copied .env.example. Put your Coingecko key in $APP/.env, then run this again."
fi
# Code belongs to root and is read-only for the web server; only data/ is writable.
find "$APP" -path "$APP/data" -prune -o -exec chown root:root {} + -exec chmod u+rwX,go+rX,go-w {} +
chown -R www-data:www-data "$APP/data"
# A random CRON_SECRET if it is still the example value, and AM_SCHEDULER=1: cron runs the collector, so page
# views never do collector work.
php -r '$f = $argv[1]; $t = (string) file_get_contents($f);
  if (!preg_match("/^CRON_SECRET=(?!change-me).{16,}$/m", $t)) {
    $s = "CRON_SECRET=" . bin2hex(random_bytes(24));
    $t = preg_match("/^CRON_SECRET=.*$/m", $t) ? preg_replace("/^CRON_SECRET=.*$/m", $s, $t) : rtrim($t, "\n") . "\n" . $s . "\n";
  }
  if (!preg_match("/^AM_SCHEDULER=1$/m", $t)) { $t = rtrim($t, "\n") . "\nAM_SCHEDULER=1\n"; }
  file_put_contents($f, $t);' "$APP/.env"
chown root:www-data "$APP/.env"
chmod 640 "$APP/.env"

# 5. Apache: the site's .htaccess does the routing, so it needs AllowOverride All.
say "Configuring Apache for $DOMAIN"
cat > /etc/apache2/sites-available/aftermint.conf <<EOF
<VirtualHost *:80>
    ServerName $DOMAIN
    DocumentRoot $APP
    <Directory $APP>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/aftermint-error.log
    CustomLog \${APACHE_LOG_DIR}/aftermint-access.log combined
</VirtualHost>
EOF
cat > /etc/apache2/conf-available/aftermint-tuning.conf <<'EOF'
# Sized for a 1 GB VM: enough for a demo crowd, never enough to run out of memory.
<IfModule mpm_prefork_module>
    MaxRequestWorkers 24
</IfModule>
ServerTokens Prod
ServerSignature Off
EOF
for ini in /etc/php/*/apache2/conf.d /etc/php/*/cli/conf.d; do
  [ -d "$ini" ] && printf 'expose_php = Off\n' > "$ini/99-aftermint.ini"
done
a2enmod -q rewrite headers deflate mime >/dev/null
a2enconf -q aftermint-tuning >/dev/null
a2dissite -q 000-default >/dev/null 2>&1 || true
a2ensite -q aftermint >/dev/null
apache2ctl configtest
systemctl restart apache2

# 6. Firewall inside the VM. Oracle images reject 80 and 443 by default; Google's do not.
if command -v ufw >/dev/null 2>&1 && ufw status 2>/dev/null | grep -q 'Status: active'; then
  ufw allow 80/tcp >/dev/null
  ufw allow 443/tcp >/dev/null
fi
if command -v iptables >/dev/null 2>&1 && iptables -S INPUT 2>/dev/null | grep -q -- '-j REJECT'; then
  for p in 443 80; do
    iptables -C INPUT -p tcp --dport "$p" -j ACCEPT 2>/dev/null || iptables -I INPUT 1 -p tcp --dport "$p" -j ACCEPT
  done
  if command -v netfilter-persistent >/dev/null 2>&1; then
    netfilter-persistent save >/dev/null 2>&1 || true
  fi
fi

code="$(curl -s -o /dev/null -w '%{http_code}' -H "Host: $DOMAIN" http://127.0.0.1/ || true)"
if [ "$code" != "200" ]; then
  warn "The home page answered $code inside the server. Check: sudo tail -n 30 /var/log/apache2/aftermint-error.log"
fi

# 7. HTTPS from Let's Encrypt (free, renews itself). The domain must already point at this server.
say "Getting a free HTTPS certificate for $DOMAIN"
SCHEME=http
if certbot --apache -d "$DOMAIN" --non-interactive --agree-tos --register-unsafely-without-email \
     --redirect --keep-until-expiring >/tmp/aftermint-certbot.log 2>&1; then
  SCHEME=https
else
  warn "No certificate yet (details: /tmp/aftermint-certbot.log). Usual cause: the domain does not point at this server's IP yet, or ports 80/443 are closed in the cloud firewall. Fix that, then run this script again."
fi

# 8. The public address, used for share links, Blinks and the bot's buttons.
if grep -q '^APP_URL=' "$APP/.env"; then
  sed -i "s#^APP_URL=.*#APP_URL=$SCHEME://$DOMAIN#" "$APP/.env"
else
  printf '\nAPP_URL=%s://%s\n' "$SCHEME" "$DOMAIN" >> "$APP/.env"
fi

# 9. Census collector: one cycle every 15 minutes, as the www-data user that owns data/.
say "Scheduling the collector every 15 minutes"
cat > /etc/cron.d/aftermint <<EOF
# Aftermint census collector. Logs: $APP/data/cron.log (emptied every Sunday).
*/15 * * * * www-data cd $APP && /usr/bin/php bin/collect.php --budget=540 >> $APP/data/cron.log 2>&1
0 4 * * 0 www-data : > $APP/data/cron.log
EOF
chmod 644 /etc/cron.d/aftermint
systemctl enable --now cron >/dev/null 2>&1 || true

# 10. Telegram bot: always on, restarted if it ever stops.
cat > /etc/systemd/system/aftermint-bot.service <<EOF
[Unit]
Description=Aftermint Telegram bot
After=network-online.target
Wants=network-online.target

[Service]
User=www-data
Group=www-data
WorkingDirectory=$APP
ExecStart=/usr/bin/php $APP/bin/telegram.php
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
if grep -Eq '^TELEGRAM_BOT_TOKEN=.+' "$APP/.env"; then
  say "Starting the Telegram bot"
  systemctl enable aftermint-bot >/dev/null 2>&1
  systemctl restart aftermint-bot
else
  warn "No TELEGRAM_BOT_TOKEN in .env, so the bot is not started."
fi

# 11. Final checks.
say "Checking"
sudo -u www-data php "$APP/bin/setup.php" --check || warn "Some checks failed, see above."
sleep 3
if systemctl is-active --quiet aftermint-bot; then echo "Telegram bot: running"; fi
pub="$(curl -s -o /dev/null -w '%{http_code}' --max-time 15 "$SCHEME://$DOMAIN/" || true)"
echo "Public home page: $pub"

cat <<EOF

Aftermint is live at $SCHEME://$DOMAIN

  Website errors   sudo tail -n 50 /var/log/apache2/aftermint-error.log
  Collector        sudo tail -n 50 $APP/data/cron.log
  Telegram bot     sudo journalctl -u aftermint-bot -n 50
  Settings         sudo nano $APP/.env   (then: sudo systemctl restart aftermint-bot)

EOF
