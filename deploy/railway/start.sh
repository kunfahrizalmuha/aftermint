#!/usr/bin/env bash
# Starts Aftermint in one container (Railway or any Docker host):
#   1. first boot: fills the empty volume at /app/data with the census seed from the image
#   2. writes /app/.env from the service variables (secrets never live in the image)
#   3. runs the Telegram bot and the census collector every 15 minutes in the background (Railway Free has no cron)
#   4. keeps the volume small: cache older than 3 days (or past 20,000 files) and long logs are trimmed, and the collector pauses
#      if the data folder nears VOLUME_LIMIT_MB (default 480, for a 0.5 GB volume)
#   5. runs Apache in the foreground on $PORT
set -u

APP="${APP_DIR:-/app}"
DATA=$APP/data
SEED=$APP/deploy/railway/seed
PORT="${PORT:-8080}"
LIMIT_MB="${VOLUME_LIMIT_MB:-480}"
log() { echo "[start $(date -u +%H:%M:%S)] $*"; }

# 1. Seed the volume once.
mkdir -p "$DATA"
if [ ! -s "$DATA/aftermint.sqlite" ] && { [ -f "$SEED/aftermint.sqlite.xz" ] || [ -f "$SEED/aftermint.sqlite.gz" ]; }; then
  log "empty volume: loading the census seed"
  if [ -f "$SEED/aftermint.sqlite.xz" ]; then
    xz -dc "$SEED/aftermint.sqlite.xz" > "$DATA/aftermint.sqlite.tmp"
  else
    gzip -dc "$SEED/aftermint.sqlite.gz" > "$DATA/aftermint.sqlite.tmp"
  fi
  mv "$DATA/aftermint.sqlite.tmp" "$DATA/aftermint.sqlite"
  # The seed leaves out the early read rows to stay small: the first collector cycle reads the last 70 hours again.
  touch "$DATA/.needs-early"
  if [ -f "$SEED/cache.tar.gz" ]; then
    tar -xzf "$SEED/cache.tar.gz" -C "$DATA" || log "cache seed skipped"
  fi
fi
mkdir -p "$DATA/cache/cg"
if [ "$(id -u)" -eq 0 ]; then chown -R www-data:www-data "$DATA"; fi

# 2. Settings: the service variables, written where the app reads them.
if [ -z "${APP_URL:-}" ] && [ -n "${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
  APP_URL="https://$RAILWAY_PUBLIC_DOMAIN"
fi
: > "$APP/.env"
for k in COINGECKO_API_KEY COINGECKO_PLAN CRON_SECRET SOLANA_RPC_URL SOLANA_RPC_FALLBACKS APP_URL WEB_DAILY_CALLS WEB_HARD_DAILY_CALLS WEB_VISITOR_DAILY_CALLS CENSUS_START \
         ANTHROPIC_API_KEY ANTHROPIC_MODEL AGENT_MODE AGENT_DAILY_LLM_CALLS \
         TELEGRAM_BOT_TOKEN TELEGRAM_BOT_NAME TELEGRAM_WEBHOOK_SECRET; do
  if [ -n "${!k:-}" ]; then
    printf '%s=%s\n' "$k" "${!k}" >> "$APP/.env"
  fi
done
if [ "$(id -u)" -eq 0 ]; then chown root:www-data "$APP/.env"; fi
# The collector runs on its own schedule below, so page views never run collector work (/api/tick).
printf 'AM_SCHEDULER=1\n' >> "$APP/.env"
# Railway's edge puts the visitor's address in X-Real-IP (and overwrites whatever a client sends there); the last
# entry of X-Forwarded-For is the edge server itself. Rate limits count visitors by that header.
if [ -n "${TRUSTED_IP_HEADER:-}" ]; then
  printf 'TRUSTED_IP_HEADER=%s\n' "$TRUSTED_IP_HEADER" >> "$APP/.env"
elif [ -n "${RAILWAY_ENVIRONMENT:-}${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
  printf 'TRUSTED_IP_HEADER=X-Real-IP\n' >> "$APP/.env"
fi
chmod 640 "$APP/.env"
log "settings written, APP_URL=${APP_URL:-<from request>}"

as_www() { if [ "$(id -u)" -eq 0 ]; then runuser -u www-data -- "$@"; else "$@"; fi; }
used_mb() { du -sm "$DATA" 2>/dev/null | cut -f1; }

# 3a. Telegram bot, restarted if it ever stops.
if [ -n "${TELEGRAM_BOT_TOKEN:-}" ]; then
  (
    while true; do
      as_www php "$APP/bin/telegram.php"
      log "bot stopped, restarting in 5 s"
      sleep 5
    done
  ) &
fi

# 3b. Collector every 15 minutes, on the quarter hour.
(
  sleep 20
  if [ -f "$DATA/.needs-early" ]; then
    log "first boot: reading the last 70 hours of launches again (early read)"
    as_www php "$APP/bin/collect.php" --early --budget=1500 >> "$DATA/cron.log" 2>&1 && rm -f "$DATA/.needs-early"
  fi
  while true; do
    mb="$(used_mb)"
    if [ "${mb:-0}" -ge "$LIMIT_MB" ]; then
      echo "[$(date -u '+%Y-%m-%d %H:%M')] collector paused: data folder uses ${mb} MB of ${LIMIT_MB}" >> "$DATA/cron.log"
    else
      as_www php "$APP/bin/collect.php" --budget=540 >> "$DATA/cron.log" 2>&1
    fi
    now="$(date +%s)"
    sleep $(( 900 - now % 900 + 5 ))
  done
) &

# 4. Housekeeping once an hour.
(
  while true; do
    find "$DATA/cache" -type f -mtime +3 -delete 2>/dev/null
    # A burst of one-off lookups can still leave many small files: past 20,000, the oldest go first.
    n="$(find "$DATA/cache" -type f 2>/dev/null | wc -l)"
    if [ "${n:-0}" -gt 20000 ]; then
      find "$DATA/cache" -type f -printf '%T@ %p
' | sort -n | head -n $(( n - 15000 )) | cut -d' ' -f2- | xargs -r -d '
' rm -f
      log "cache trimmed from $n files"
    fi
    for f in "$DATA/cron.log" "$DATA/collector.log"; do
      if [ -f "$f" ] && [ "$(stat -c %s "$f")" -gt 5000000 ]; then
        tail -c 1000000 "$f" > "$f.tmp" && cat "$f.tmp" > "$f" && rm -f "$f.tmp"
      fi
    done
    log "data folder: $(used_mb) MB of ${LIMIT_MB}"
    sleep 3600
  done
) &

# 5. Apache on $PORT, in the foreground.
if [ -w /etc/apache2/ports.conf ]; then
  sed -ri "s/^Listen [0-9]+$/Listen ${PORT}/" /etc/apache2/ports.conf
  sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
  # mod_php needs the prefork MPM, and Apache refuses to start with two MPMs loaded.
  for m in mpm_event mpm_worker; do
    rm -f "/etc/apache2/mods-enabled/$m.load" "/etc/apache2/mods-enabled/$m.conf"
  done
  if [ ! -e /etc/apache2/mods-enabled/mpm_prefork.load ]; then
    a2enmod -q mpm_prefork
  fi
  apache2ctl -t 2>&1 | sed 's/^/[apache config] /'
fi
log "Apache on port $PORT"
exec apache2-foreground
