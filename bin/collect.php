<?php
// Census collector. Run it every 15 minutes (Windows Task Scheduler or cron):
//   php bin/collect.php            one normal cycle (10 minute budget)
//   php bin/collect.php --backfill long run that measures every due window up to CENSUS_MAX_AGE_HOURS
//   php bin/collect.php --stats    only rebuild the aggregates
//   php bin/collect.php --slices=2 measure at most two windows (useful for testing)
//   php bin/collect.php --early    only the early read of recent windows (first run backfills 70 hours)

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require __DIR__ . '/../app/bootstrap.php';

@set_time_limit(0);
@ini_set('memory_limit', '1024M');

$opts = getopt('', array('backfill', 'stats', 'early', 'slices:', 'budget:'));

if (!CoinGecko::instance()->configured()) {
    fwrite(STDERR, "COINGECKO_API_KEY is not set. Copy .env.example to .env first.\n");
    exit(1);
}

if (isset($opts['stats'])) {
    $t = microtime(true);
    $b = Stats::rebuild();
    printf("stats rebuilt in %.1fs, %d tokens\n", microtime(true) - $t, isset($b['coverage']['tokens']) ? $b['coverage']['tokens'] : 0);
    exit(0);
}

if (isset($opts['early'])) {
    $t = microtime(true);
    $n = Early::run(new Census(), isset($opts['budget']) ? (int) $opts['budget'] : 3600);
    printf("early read: %d windows in %.0fs, %d still due
", $n, microtime(true) - $t, count(Early::due()));
    exit(0);
}

$budget = isset($opts['budget']) ? (int) $opts['budget'] : (isset($opts['backfill']) ? 7200 : 600);
$max = isset($opts['slices']) ? (int) $opts['slices'] : 1000;

$census = new Census();
$summary = $census->run($budget, $max);
echo json_encode($summary), "\n";

// Market pages: sector rotation every 6 hours, treasury companies every 12 hours.
foreach (array('Sectors', 'Treasury') as $cls) {
    try {
        if (call_user_func(array($cls, 'stale'))) {
            call_user_func(array($cls, 'data'), true);
            echo $cls, " refreshed\n";
        }
    } catch (Throwable $ex) {
        fwrite(STDERR, $cls . ' refresh failed: ' . $ex->getMessage() . "\n");
    }
}
// Pools (20 min), NFTs (1 h), season index and supply (with the sectors): each keeps a daily snapshot.
foreach (array('Pools', 'Nfts', 'Season', 'Supply', 'Recap', 'Trending', 'Stables', 'Staking', 'Perps', 'SolMarkets', 'Dominance', 'Listings', 'Holders') as $cls) {
    if ($cls === 'Holders') {
        try {
            Research::holderGrowth();
        } catch (Throwable $ex) {
            fwrite(STDERR, 'holder growth refresh failed: ' . $ex->getMessage() . "\n");
        }
    }
    try {
        call_user_func(array($cls, 'data'));
    } catch (Throwable $ex) {
        fwrite(STDERR, $cls . ' refresh failed: ' . $ex->getMessage() . "\n");
    }
}
// RWA, chains, narratives, treasury league, SOL today and the mood index (each cached; RWA, chains and mood keep daily snapshots).
echo 'explore: ', implode(', ', Explore::refresh()), "\n";
// What changed today (kept per day), survivor holders for the latest final day, and the Telegram bot.
foreach (array(array('Changes', 'data'), array('Survivors', 'data'), array('Alerts', 'tick')) as $f) {
    try {
        $r = call_user_func($f);
        echo strtolower($f[0]), ': ', is_array($r) && isset($r['items']) ? count($r['items']) . ' changes' : (is_array($r) && isset($r['wallets']) ? count($r['wallets']) . ' wallets' : json_encode($r)), "\n";
    } catch (Throwable $ex) {
        fwrite(STDERR, $f[0] . ' failed: ' . $ex->getMessage() . "\n");
    }
}
