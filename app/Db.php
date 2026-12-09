<?php
// SQLite storage for the census. One file, no server, WAL mode so the web app can read while the
// collector writes.

class Db
{
    private static $pdo = null;

    public static function pdo()
    {
        if (self::$pdo === null) {
            $path = AM_DATA . '/aftermint.sqlite';
            $pdo = new PDO('sqlite:' . $path);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA journal_mode=WAL');
            $pdo->exec('PRAGMA synchronous=NORMAL');
            $pdo->exec('PRAGMA busy_timeout=8000');
            $pdo->exec('PRAGMA temp_store=MEMORY');
            // Keep the -wal file small after each checkpoint (matters on small disks such as a 0.5 GB volume).
            $pdo->exec('PRAGMA journal_size_limit=16777216');
            self::$pdo = $pdo;
            self::migrate();
        }
        return self::$pdo;
    }

    private static function migrate()
    {
        $p = self::$pdo;
        $p->exec('CREATE TABLE IF NOT EXISTS slices (
            start_ts INTEGER PRIMARY KEY,
            measured_ts INTEGER NOT NULL,
            pools INTEGER NOT NULL,
            tokens INTEGER NOT NULL,
            calls INTEGER NOT NULL DEFAULT 0
        )');
        $p->exec('CREATE TABLE IF NOT EXISTS tokens (
            address TEXT PRIMARY KEY,
            lp INTEGER NOT NULL,
            slice_ts INTEGER NOT NULL,
            created_ts INTEGER NOT NULL,
            pool TEXT,
            name TEXT,
            symbol TEXT,
            image TEXT,
            theme INTEGER NOT NULL DEFAULT 0,
            last_trade_ts INTEGER,
            observed_ts INTEGER NOT NULL,
            graduated INTEGER NOT NULL DEFAULT 0,
            grad_ts INTEGER,
            grad_pct REAL,
            vol24 REAL,
            reserve REAL,
            fdv REAL,
            next_check_ts INTEGER,
            checks INTEGER NOT NULL DEFAULT 0,
            revived INTEGER NOT NULL DEFAULT 0,
            sampled INTEGER NOT NULL DEFAULT 0
        )');
        $cols = array();
        foreach ($p->query('PRAGMA table_info(tokens)')->fetchAll() as $c) {
            $cols[$c['name']] = true;
        }
        if (!isset($cols['reserve3'])) {
            // Liquidity when first measured (day 3). Re-checks overwrite "reserve"; this one never changes.
            $p->exec('ALTER TABLE tokens ADD COLUMN reserve3 REAL');
            $p->exec('UPDATE tokens SET reserve3 = CASE WHEN last_trade_ts IS NOT NULL AND observed_ts - last_trade_ts < 86400 THEN reserve ELSE 0 END WHERE checks = 0');
        }
        if (!isset($cols['swept'])) {
            // 1 when the token's last trade fell inside a batch of trades across many old tokens (see Stats::sweeps).
            $p->exec('ALTER TABLE tokens ADD COLUMN swept INTEGER NOT NULL DEFAULT 0');
        }
        $p->exec('CREATE INDEX IF NOT EXISTS ix_tokens_created ON tokens(created_ts)');
        $p->exec('CREATE INDEX IF NOT EXISTS ix_tokens_lp_created ON tokens(lp, created_ts)');
        $p->exec('CREATE INDEX IF NOT EXISTS ix_tokens_next ON tokens(next_check_ts)');
        // Search by symbol or by the start of a name without reading the whole table.
        $p->exec('CREATE INDEX IF NOT EXISTS ix_tokens_symbol ON tokens(symbol COLLATE NOCASE, vol24)');
        $p->exec('CREATE INDEX IF NOT EXISTS ix_tokens_name ON tokens(name COLLATE NOCASE)');
        $p->exec('CREATE TABLE IF NOT EXISTS meta (k TEXT PRIMARY KEY, v TEXT)');
        // Rate limit counters (am_rate): one row per visitor and bucket.
        $p->exec('CREATE TABLE IF NOT EXISTS rl (k TEXT PRIMARY KEY, n INTEGER NOT NULL, until INTEGER NOT NULL)');
        // One row per re-check: the token's state at day 7, 14 or 30 after launch.
        $p->exec('CREATE TABLE IF NOT EXISTS checks_log (
            address TEXT NOT NULL,
            day INTEGER NOT NULL,
            observed_ts INTEGER NOT NULL,
            last_trade_ts INTEGER,
            reserve REAL,
            vol24 REAL,
            PRIMARY KEY (address, day)
        )');
        // Every coin seen on Coingecko's trending list: first time seen, its price then, and 24 and 72 hours later.
        $p->exec('CREATE TABLE IF NOT EXISTS trending_log (
            coin_id TEXT PRIMARY KEY,
            symbol TEXT, name TEXT, thumb TEXT,
            first_ts INTEGER NOT NULL, last_ts INTEGER NOT NULL, seen INTEGER NOT NULL DEFAULT 1,
            best_rank INTEGER, price0 REAL, mcap_rank INTEGER, solana INTEGER DEFAULT 0,
            p24 REAL, p72 REAL
        )');
        // One summary per day per market page (season index, DEX share, volume check, supply, NFTs), so history is measured.
        $p->exec('CREATE TABLE IF NOT EXISTS snapshots (
            date TEXT NOT NULL,
            kind TEXT NOT NULL,
            data TEXT NOT NULL,
            PRIMARY KEY (date, kind)
        )');
        // Daily market share of each Solana sector (narrative rotation tracker).
        $p->exec('CREATE TABLE IF NOT EXISTS sector_snapshots (
            date TEXT NOT NULL,
            sector TEXT NOT NULL,
            mcap REAL,
            share REAL,
            coins INTEGER,
            PRIMARY KEY (date, sector)
        )');
        // Live board sightings: tokens seen at 50%+ of their bonding curve, resolved 24 h later.
        $p->exec('CREATE TABLE IF NOT EXISTS sightings (
            address TEXT PRIMARY KEY,
            lp INTEGER,
            first_seen INTEGER NOT NULL,
            last_seen INTEGER NOT NULL,
            max_pct REAL NOT NULL,
            graduated_ts INTEGER,
            resolved_ts INTEGER
        )');
        $p->exec('CREATE INDEX IF NOT EXISTS ix_sightings_open ON sightings(resolved_ts, first_seen)');
        // Early read: every launch measured about two hours after its window, from megafilter alone.
        $p->exec('CREATE TABLE IF NOT EXISTS early (
            pool TEXT PRIMARY KEY,
            address TEXT NOT NULL,
            lp INTEGER NOT NULL,
            slice_ts INTEGER NOT NULL,
            created_ts INTEGER NOT NULL,
            measured_ts INTEGER NOT NULL,
            name TEXT,
            symbol TEXT,
            image TEXT,
            tx_total INTEGER,
            tx_h1 INTEGER,
            traders_total INTEGER,
            vol_total REAL,
            fdv REAL,
            reserve REAL
        )');
        $p->exec('CREATE INDEX IF NOT EXISTS ix_early_created ON early(created_ts)');
        $p->exec('CREATE TABLE IF NOT EXISTS early_slices (start_ts INTEGER PRIMARY KEY, measured_ts INTEGER NOT NULL, pools INTEGER NOT NULL, calls INTEGER NOT NULL)');
        $p->exec('CREATE TABLE IF NOT EXISTS runs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            started_ts INTEGER NOT NULL,
            finished_ts INTEGER,
            calls INTEGER NOT NULL DEFAULT 0,
            slices INTEGER NOT NULL DEFAULT 0,
            rechecks INTEGER NOT NULL DEFAULT 0,
            note TEXT
        )');
    }

    public static function meta($k, $default = null)
    {
        $st = self::pdo()->prepare('SELECT v FROM meta WHERE k = ?');
        $st->execute(array($k));
        $v = $st->fetchColumn();
        return $v === false ? $default : $v;
    }

    public static function setMeta($k, $v)
    {
        $st = self::pdo()->prepare('REPLACE INTO meta (k, v) VALUES (?, ?)');
        $st->execute(array($k, (string) $v));
    }

    public static function exists()
    {
        return is_file(AM_DATA . '/aftermint.sqlite');
    }
}
