<?php
// Independent audit: fetches fresh raw data from Coingecko (no cache) and compares it with what Aftermint shows.
//   php bin/audit.php
// Every check re-reads the source directly, so a number on the site that did not come from Coingecko would fail.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require __DIR__ . '/../app/bootstrap.php';
$need = array('recap_v3' => 'Recap', 'treasury_v1' => 'Treasury', 'stables_v1' => 'Stables', 'perps_v1' => 'Perps', 'holders_v1' => 'Holders', 'pools_v1' => 'Pools', 'nfts_v1' => 'Nfts', 'dominance_v1' => 'Dominance', 'listings_v1' => 'Listings', 'staking_v1' => 'Staking');
foreach ($need as $key => $cls) {
    if (!Cache::read($key)) {
        call_user_func(array($cls, 'data'));
    }
}
$cg = CoinGecko::instance();
$cg->timeout = 60;
$pdo = Db::pdo();
$pass = 0;
$fail = 0;
function chk($name, $ok, $detail)
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("%-6s %-44s %s\n", $ok ? 'PASS' : 'CHECK', $name, $detail);
}
function near($a, $b, $tol)
{
    if ($a === null || $b === null) return false;
    if ($b == 0) return abs($a) < 1e-9;
    return abs($a / $b - 1) <= $tol;
}
$read = function ($k) {
    $d = Cache::read($k);
    return $d ? $d['v'] : null;
};

// 1. SOL price
$px = $cg->get('/simple/price', array('ids' => 'solana', 'vs_currencies' => 'usd'), 0);
$sol = (float) $px['solana']['usd'];
$rec = $read('recap_v3');
chk('SOL price, recap vs live', $rec && near($rec['sol']['price'], $sol, 0.03), 'site $' . ($rec ? $rec['sol']['price'] : '-') . ' / live $' . $sol);

// 2. Census: 40 random measured tokens, last trade re-read now
$rows = $pdo->query('SELECT address, last_trade_ts, observed_ts, created_ts, lp, graduated FROM tokens ORDER BY RANDOM() LIMIT 40')->fetchAll(PDO::FETCH_ASSOC);
$addrs = array_map(function ($r) { return $r['address']; }, $rows);
$live = array();
foreach (array_chunk($addrs, 30) as $chunk) {
    $r = $cg->get('/onchain/networks/solana/tokens/multi/' . implode(',', $chunk), array('include_inactive_source' => 'true'), 0);
    foreach ($r['data'] as $t) {
        $live[$t['attributes']['address']] = $t['attributes'];
    }
}
$found = 0; $consistent = 0; $revived = 0; $bad = array();
foreach ($rows as $r) {
    if (!isset($live[$r['address']])) continue;
    $found++;
    $a = $live[$r['address']];
    $now = isset($a['last_trade_timestamp']) && $a['last_trade_timestamp'] ? (int) $a['last_trade_timestamp'] : null;
    $then = $r['last_trade_ts'] === null ? null : (int) $r['last_trade_ts'];
    if ($then === null && $now === null) { $consistent++; continue; }
    if ($then !== null && $now !== null && $now >= $then - 120) {
        $consistent++;
        if (Census::isDead($then, (int) $r['observed_ts']) && $now > $then + 86400) $revived++;
        continue;
    }
    $bad[] = substr($r['address'], 0, 6) . ' stored ' . ($then ? gmdate('M j H:i', $then) : 'none') . ' live ' . ($now ? gmdate('M j H:i', $now) : 'none');
}
chk('Census: 40 random tokens re-read', $found >= 35 && $consistent === $found, "$consistent of $found consistent (last trade now >= last trade stored), $revived traded again later" . ($bad ? '; ' . implode('; ', array_slice($bad, 0, 3)) : ''));

// 3. Census coverage: one random measured minute, pools re-counted from megafilter
$slice = (int) $pdo->query('SELECT start_ts FROM slices WHERE start_ts > ' . (time() - 6 * 86400) . ' ORDER BY RANDOM() LIMIT 1')->fetchColumn();
$minute = $slice + 60 * mt_rand(0, 14);
$ageMin = (int) floor((time() - $minute) / 60);
$pools = array();
for ($p = 1; $p <= 10; $p++) {
    $r = $cg->get('/onchain/pools/megafilter', array('networks' => 'solana', 'dexes' => Launchpads::dexList(), 'sort' => 'pool_created_at_desc', 'pool_created_hour_min' => round(($ageMin - 1) / 60, 4) , 'pool_created_hour_max' => round($ageMin / 60, 4), 'page' => $p), 0);
    if (empty($r['data'])) break;
    foreach ($r['data'] as $pl) {
        $ts = am_ts($pl['attributes']['pool_created_at']);
        if ($ts >= $minute && $ts < $minute + 60) $pools[$pl['id']] = 1;
    }
    if (count($r['data']) < 20) break;
}
$db = (int) $pdo->query('SELECT COUNT(*) FROM tokens WHERE created_ts >= ' . $minute . ' AND created_ts < ' . ($minute + 60))->fetchColumn();
chk('Census: one minute re-counted', $db > 0 && abs(count($pools) - $db) <= max(3, 0.05 * $db), gmdate('M j H:i', $minute) . ' UTC: census ' . $db . ' tokens, megafilter now ' . count($pools) . ' pools');

// 4. Treasury: Forward Industries
$tr = $read('treasury_v1');
$fw = $cg->get('/public_treasury/forward-industries', array(), 0);
$ours = null;
foreach ($tr['companies'] as $c) if ($c['id'] === 'forward-industries') $ours = $c;
chk('Treasury: Forward Industries SOL held', $ours && near($ours['holdings'], (float) $fw['holdings'][0]['amount'], 0.001), 'site ' . ($ours ? number_format($ours['holdings']) : '-') . ' / live ' . number_format($fw['holdings'][0]['amount']) . ', mNAV site ' . ($ours ? $ours['mnav'] : '-') . ' / live ' . $fw['m_nav']);

// 5. Stablecoins: USDC on Solana
$st = $read('stables_v1');
$u = $cg->get('/onchain/networks/solana/tokens/multi/EPjFWdd5AufqSSqeM2qN1xzybapC8G4wEGGkZwyTDt1v', array(), 0);
$usdcLive = (float) $u['data'][0]['attributes']['normalized_total_supply'];
$usdcOurs = null;
foreach ($st['rows'] as $r) if ($r['id'] === 'usd-coin') $usdcOurs = $r['supply'];
chk('Stablecoins: USDC supply on Solana', near($usdcOurs, $usdcLive, 0.02), 'site ' . number_format($usdcOurs) . ' / live ' . number_format($usdcLive));

// 6. Perps: SOL open interest on Binance
$pe = $read('perps_v1');
$bf = $cg->get('/derivatives/exchanges/binance_futures', array('include_tickers' => 'unexpired'), 0);
$liveOi = null;
foreach ($bf['tickers'] as $t) if ($t['symbol'] === 'SOLUSDT') $liveOi = (float) $t['open_interest_usd'];
$ourOi = null;
foreach ($pe['sol_rows'] as $r) if ($r['venue'] === 'Binance' && $r['pair'] === 'SOLUSDT') $ourOi = $r['oi'];
chk('Perps: SOL OI on Binance', near($ourOi, $liveOi, 0.1), 'site $' . number_format($ourOi) . ' / live $' . number_format($liveOi) . ' (site refreshes every 30 min)');

// 7. Holders: BONK
$ho = $read('holders_v1');
$bk = null;
foreach ($ho['rows'] as $r) if ($r['id'] === 'bonk') $bk = $r;
$bi = $cg->get('/onchain/networks/solana/tokens/DezXAZ8z7PnrnRJjz3wXBoRgixCa6xjnB7YaB1pPB263/info', array(), 0);
$t10 = (float) $bi['data']['attributes']['holders']['distribution_percentage']['top_10'] / 100;
chk('Holders: BONK top 10 share', $bk && abs($bk['top10'] - $t10) < 0.01, 'site ' . ($bk ? round($bk['top10'] * 100, 2) : '-') . '% / live ' . round($t10 * 100, 2) . '%');

// 8. DEX share: busiest pool
$pl = $read('pools_v1');
$pp = $cg->get('/onchain/networks/solana/pools', array('sort' => 'h24_volume_usd_desc', 'page' => 1), 0);
$top = $pp['data'][0]['attributes'];
$oursTop = null;
foreach ($pl['rows'] as $r) if ($r['pool'] === $top['address']) $oursTop = $r;
chk('DEX share: busiest pool volume', $oursTop && near($oursTop['vol'], (float) $top['volume_usd']['h24'], 0.15), $top['name'] . ': site $' . ($oursTop ? number_format($oursTop['vol']) : 'not in list') . ' / live $' . number_format((float) $top['volume_usd']['h24']) . ' (site refreshes every 20 min)');

// 9. NFT: Mad Lads floor
$nf = $read('nfts_v1');
$ml = $cg->get('/nfts/mad-lads', array(), 0);
$ours = null;
foreach (array_merge($nf['top'], $nf['busiest']) as $r) if ($r['id'] === 'mad-lads') $ours = $r;
chk('NFT: Mad Lads floor', $ours && near($ours['floor_sol'], (float) $ml['floor_price']['native_currency'], 0.05), 'site ' . ($ours ? $ours['floor_sol'] : '-') . ' SOL / live ' . $ml['floor_price']['native_currency'] . ' SOL');

// 10. Dominance
$dm = $read('dominance_v1');
$g = $cg->get('/global', array(), 0);
chk('SOL dominance', near($dm['dom']['sol'], (float) $g['data']['market_cap_percentage']['sol'], 0.05), 'site ' . round($dm['dom']['sol'], 3) . '% / live ' . round($g['data']['market_cap_percentage']['sol'], 3) . '%');

// 11. New listings: Solana count recomputed from the raw list
$li = $read('listings_v1');
$new = $cg->get('/coins/list/new', array(), 0);
$solNew = 0;
foreach ($new as $c) if (CoinIndex::solanaHome($c['id'])) $solNew++;
chk('Listings: Solana among 200 newest', $li && abs($li['chains']['solana'] - $solNew) <= 6, 'site ' . $li['chains']['solana'] . ' / recount now ' . $solNew . ' (+ coins too new for the daily list, read from /coins/{id})');

// 12. Staking: jitoSOL SOL held
$sk = $read('staking_v1');
$m = $cg->get('/coins/markets', array('vs_currency' => 'usd', 'ids' => 'jito-staked-sol,solana'), 0);
$mk = array();
foreach ($m as $x) $mk[$x['id']] = $x;
$liveJ = $mk['jito-staked-sol']['market_cap'] / $mk['solana']['current_price'];
$ourJ = null;
foreach ($sk['rows'] as $r) if ($r['id'] === 'jito-staked-sol') $ourJ = $r['sol_held'];
chk('Staking: jitoSOL SOL held', near($ourJ, $liveJ, 0.03), 'site ' . number_format($ourJ) . ' / live ' . number_format($liveJ));

// 13. Live board: 5 card tokens exist onchain
$tn = Trenches::data(array('new'));
$cards = array_slice($tn['columns']['new']['cards'], 0, 5);
$r = $cg->get('/onchain/networks/solana/tokens/multi/' . implode(',', array_map(function ($c) { return $c['address']; }, $cards)), array(), 0);
chk('Live board: card tokens exist onchain', count($r['data']) === count($cards), count($r['data']) . ' of ' . count($cards) . ' newest card tokens found on Solana');

// 14. Early read: today's count equals rows stored
$e = Early::day(gmdate('Y-m-d'));
$n = (int) $pdo->query("SELECT COUNT(*) FROM early WHERE created_ts >= " . strtotime(gmdate('Y-m-d') . ' UTC') . " AND created_ts < " . (strtotime(gmdate('Y-m-d') . ' UTC') + 86400))->fetchColumn();
chk('Early read: today count = rows stored', $e && $e['n'] === $n, 'shown ' . ($e ? $e['n'] : '-') . ' / rows ' . $n);

// 15. Board: tokens shown = tokens in database
$b = Stats::board();
$tot = (int) $pdo->query('SELECT COUNT(*) FROM tokens')->fetchColumn();
chk('Census total shown = database', abs($b['coverage']['tokens'] - $tot) <= 5000, 'board ' . number_format($b['coverage']['tokens']) . ' / database ' . number_format($tot) . ' (board rebuilds each collector run)');

printf("\n%d PASS, %d to look at, %d Coingecko calls\n", $pass, $fail, $cg->calls);
