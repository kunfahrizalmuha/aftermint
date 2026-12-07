#!/usr/bin/env bash
# Packs the current census for the first Railway boot, into deploy/railway/seed/ (git-ignored; uploaded by
# "railway up --no-gitignore"). Run it right before deploying.
#   aftermint.sqlite.xz   a consistent copy of the database without the early read rows (about 16 MB instead of
#                         53 MB): the first collector cycle on the server reads the last 70 hours again
#   cache.tar.gz          the cache, so the first page views do not wait for Coingecko
set -euo pipefail
cd "$(dirname "$0")/../.."
SEED=deploy/railway/seed
mkdir -p "$SEED"
rm -f "$SEED"/aftermint.sqlite* "$SEED/cache.tar.gz"
php bin/export.php --to="$SEED/aftermint.sqlite"
php -r '$p = new PDO("sqlite:" . $argv[1]); $p->exec("DELETE FROM early"); $p->exec("DELETE FROM early_slices"); $p->exec("VACUUM"); echo "early read rows removed from the seed\n";' "$SEED/aftermint.sqlite"
xz -9e -T0 "$SEED/aftermint.sqlite"
tar -czf "$SEED/cache.tar.gz" -C data cache
ls -la "$SEED"
