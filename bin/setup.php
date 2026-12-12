<?php
// One-command setup. From the project folder:
//   php bin/setup.php --key=YOUR_COINGECKO_KEY     checks, writes .env, creates the database, loads a first sample of data
//   php bin/setup.php                              same, with the key already in .env
//   php bin/setup.php --full                       loads the whole census window instead of a sample (about 30 minutes)
//   php bin/setup.php --check                      only the checks, no data

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
@set_time_limit(0);
@ini_set('memory_limit', '1024M');

$root = dirname(__DIR__);
$opts = getopt('', array('key:', 'full', 'check'));
$failed = 0;

function step($title)
{
    echo "\n" . $title . "\n";
}

function check($label, $ok, $detail = '')
{
    global $failed;
    echo ($ok ? '  [ok]   ' : '  [fail] ') . $label . ($detail !== '' ? ' (' . $detail . ')' : '') . "\n";
    if (!$ok) {
        $failed++;
    }
    return $ok;
}

echo "Aftermint setup\n===============\n";

step('1. PHP');
check('PHP 7.2 or newer', version_compare(PHP_VERSION, '7.2.0', '>='), PHP_VERSION);
foreach (array('curl', 'pdo_sqlite', 'mbstring', 'openssl', 'json') as $ext) {
    check('extension ' . $ext, extension_loaded($ext));
}

step('2. Settings file');
$env = $root . '/.env';
if (!is_file($env)) {
    $tpl = @file_get_contents($root . '/.env.example');
    if ($tpl === false) {
        check('.env.example found', false);
    } else {
        $secret = bin2hex(function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16));
        $tpl = preg_replace('/^CRON_SECRET=.*$/m', 'CRON_SECRET=' . $secret, $tpl);
        check('.env created from .env.example', @file_put_contents($env, $tpl) !== false);
    }
} else {
    check('.env exists', true);
}
if (isset($opts['key']) && is_file($env)) {
    $key = trim($opts['key']);
    $txt = file_get_contents($env);
    $txt = preg_match('/^COINGECKO_API_KEY=.*$/m', $txt) ? preg_replace('/^COINGECKO_API_KEY=.*$/m', 'COINGECKO_API_KEY=' . $key, $txt) : $txt . "\nCOINGECKO_API_KEY=" . $key . "\n";
    if (strpos($key, 'CG-') === 0 && !preg_match('/^COINGECKO_PLAN=/m', $txt)) {
        $txt .= "COINGECKO_PLAN=pro\n";
    }
    check('Coingecko key written to .env (never commit this file)', @file_put_contents($env, $txt) !== false);
}

step('3. Data folder');
foreach (array('data', 'data/cache', 'data/cache/cg') as $d) {
    if (!is_dir($root . '/' . $d)) {
        @mkdir($root . '/' . $d, 0775, true);
    }
}
$probe = $root . '/data/.write-test';
check('data/ is writable', @file_put_contents($probe, 'ok') !== false);
@unlink($probe);

if ($failed) {
    echo "\nFix the items marked [fail] and run this again.\n";
    exit(1);
}

require $root . '/app/bootstrap.php';

step('4. Database');
try {
    $pdo = Db::pdo();
    check('SQLite database ready', true, 'data/aftermint.sqlite');
} catch (Throwable $ex) {
    check('SQLite database ready', false, $ex->getMessage());
    exit(1);
}

step('5. Coingecko');
$cg = CoinGecko::instance();
if (!check('API key set', $cg->configured(), 'COINGECKO_API_KEY in .env' . (am_env('COINGECKO_API_KEY') ? ' is still the example value' : ' is empty'))) {
    echo "\nAdd your Coingecko key (Analyst plan or higher, it starts with CG-): php bin/setup.php --key=YOUR_KEY\n";
    echo "No key? Everything runs on the live site: https://aftermint-production.up.railway.app\n";
    exit(1);
}
try {
    $cg->get('/ping', array(), 0);
    check('key accepted', true);
} catch (Throwable $ex) {
    check('key accepted', false, $ex->getMessage());
    echo "\nCoingecko refused the key. Aftermint needs a Pro API key (Analyst plan or higher): php bin/setup.php --key=YOUR_KEY\n";
    exit(1);
}
try {
    $mf = $cg->get('/onchain/pools/megafilter', array('networks' => 'solana', 'dexes' => 'pump-fun', 'sort' => 'pool_created_at_desc', 'page' => 1), 0);
    check('onchain megafilter available (Analyst plan)', isset($mf['data']));
} catch (Throwable $ex) {
    check('onchain megafilter available (Analyst plan)', false, 'the census needs an Analyst or higher key');
    exit(1);
}

if (isset($opts['check'])) {
    echo "\nAll checks passed.\n";
    exit(0);
}

step(isset($opts['full']) ? '6. Loading the whole census window (about 30 minutes)' : '6. Loading a first sample (about 5 minutes)');
$t = microtime(true);
$census = new Census();
// The sample: 12 census windows, then one early read of the last few hours (enough for today's note), then the
// market pages. The census run leaves the early read to this script, so it happens once, not twice.
$sum = isset($opts['full']) ? $census->run(7200, 1000) : $census->run(300, 12, false);
printf("  census: %s\n", json_encode($sum));
$n = Early::run(new Census(), isset($opts['full']) ? 3600 : 150);
printf("  early read of the last hours: %d windows\n", $n);
Stats::rebuild();
echo "  survival board rebuilt\n";
$retry = array();
foreach (array('Sectors' => 'sector rotation', 'Treasury' => 'treasury companies', 'Season' => 'season index', 'Supply' => 'supply overhang', 'Pools' => 'DEX share and volume check', 'Nfts' => 'NFT pulse', 'Recap' => 'daily recap', 'Trending' => 'trending study', 'Stables' => 'stablecoins', 'Staking' => 'liquid staking', 'Perps' => 'perps and funding', 'SolMarkets' => 'where SOL trades', 'Dominance' => 'SOL vs the market', 'Listings' => 'new listings', 'Holders' => 'holder concentration') as $cls => $label) {
    try {
        if ($cls === 'Sectors' || $cls === 'Treasury') {
            call_user_func(array($cls, 'data'), true);
        } else {
            call_user_func(array($cls, 'data'));
        }
        echo '  ' . $label . " built\n";
    } catch (Throwable $ex) {
        $retry[$cls] = $label;
        echo '  ' . $label . ': ' . $ex->getMessage() . ", trying again after the others\n";
    }
}
// Coingecko limits calls per minute, so a page refused in the burst above usually works a little later.
if (!empty($retry)) {
    sleep(20);
    foreach ($retry as $cls => $label) {
        try {
            call_user_func(array($cls, 'data'), true);
            echo '  ' . $label . " built\n";
        } catch (Throwable $ex) {
            echo '  ' . $label . ' failed: ' . $ex->getMessage() . " (it retries on the next collector run)\n";
        }
    }
}
printf("  done in %.0f s, %d Coingecko calls\n", microtime(true) - $t, $cg->calls);

echo "\nNext steps\n";
echo "  1. Point your web server at this folder (Apache with mod_rewrite, or: php -S 127.0.0.1:8000 index.php for a quick look).\n";
echo "  2. Run the collector every 15 minutes:\n";
echo "       cron:     */15 * * * * php " . $root . "/bin/collect.php\n";
echo "       Windows:  schtasks /Create /SC MINUTE /MO 15 /TN \"Aftermint collector\" /TR \"php " . str_replace('/', '\\', $root) . "\\bin\\collect.php\"\n";
if (!isset($opts['full'])) {
    echo "  3. For the full census history: php bin/collect.php --backfill && php bin/collect.php --early\n";
}
echo "\nData provided by Coingecko.\n";
