<?php

/**
 * The 200 busiest Solana pools of the last 24 hours (Coingecko /onchain/networks/solana/pools, sorted by volume).
 * Feeds two pages: DEX share (which DEXes carry the volume and liquidity) and the volume check (how much of the
 * volume looks organic: unique traders, trades per trader, volume per trader, volume against liquidity).
 */
class Pools
{
    const TTL = 1200;
    const PAGES = 10;

    /** Pairs between these are "majors": SOL, stablecoins, liquid staking and wrapped BTC/ETH. Arbitrage bots trade them all day by design. */
    public static $MAJORS = array('SOL', 'WSOL', 'USDC', 'USDT', 'PYUSD', 'USDS', 'USD1', 'USDG', 'EURC', 'USDH', 'FDUSD', 'JITOSOL', 'MSOL', 'BSOL', 'JUPSOL', 'INF',
        'BNSOL', 'DSOL', 'HSOL', 'VSOL', 'STSOL', 'LST', 'CASH', 'AUSD', 'FRAX', 'CBBTC', 'WBTC', 'ZBTC', 'TBTC', 'WETH', 'ETH', 'XBTC', 'SOLVBTC', 'USDE', 'SUSDE');

    public static function data()
    {
        return Cache::remember('pools_v1', self::TTL, function () {
            return Pools::build();
        });
    }

    public static function build()
    {
        $cg = CoinGecko::instance();
        $reqs = array();
        for ($p = 1; $p <= self::PAGES; $p++) {
            $reqs['p' . $p] = array('/onchain/networks/solana/pools', array('sort' => 'h24_volume_usd_desc', 'page' => $p, 'include' => 'base_token,quote_token,dex'));
        }
        $res = $cg->many($reqs, 5);
        $tokens = array();
        $dexNames = array();
        $pools = array();
        foreach ($res as $r) {
            if (!$r['ok'] || empty($r['data']['data'])) {
                continue;
            }
            if (!empty($r['data']['included'])) {
                foreach ($r['data']['included'] as $inc) {
                    if ($inc['type'] === 'token') {
                        $tokens[$inc['id']] = $inc['attributes'];
                    } elseif ($inc['type'] === 'dex') {
                        $dexNames[$inc['id']] = $inc['attributes']['name'];
                    }
                }
            }
            foreach ($r['data']['data'] as $p) {
                $pools[$p['id']] = $p;
            }
        }
        if (!$pools) {
            throw new ApiError('No Solana pools returned', 0);
        }

        $rows = array();
        foreach ($pools as $p) {
            $a = $p['attributes'];
            $bid = $p['relationships']['base_token']['data']['id'];
            $qid = $p['relationships']['quote_token']['data']['id'];
            $dex = $p['relationships']['dex']['data']['id'];
            $bt = isset($tokens[$bid]) ? $tokens[$bid] : array();
            $qt = isset($tokens[$qid]) ? $tokens[$qid] : array();
            $bs = mb_strtoupper(isset($bt['symbol']) ? $bt['symbol'] : preg_replace('/\s*\/.*$/', '', $a['name']));
            $qs = mb_strtoupper(isset($qt['symbol']) ? $qt['symbol'] : '');
            $vol = am_num($a['volume_usd']['h24']);
            $tx = $a['transactions']['h24'];
            $txs = (int) $tx['buys'] + (int) $tx['sells'];
            $traders = isset($tx['unique_traders']) ? (int) $tx['unique_traders'] : max((int) $tx['buyers'], (int) $tx['sellers']);
            $reserve = am_num($a['reserve_in_usd']);
            $major = self::isMajor($bs) && self::isMajor($qs);
            $bn = isset($bt['name']) ? $bt['name'] : $bs;
            $bsSafe = Display::safeSymbol($bs, $bn);
            $qsSafe = Display::safeSymbol($qs);
            $row = array(
                'pool' => $a['address'], 'name' => ($bsSafe !== '' ? $bsSafe : 'Hidden') . ' / ' . ($qsSafe !== '' ? $qsSafe : 'Hidden'), 'dex' => $dex, 'dex_name' => isset($dexNames[$dex]) ? $dexNames[$dex] : $dex,
                'base' => array('address' => preg_replace('/^solana_/', '', $bid), 'symbol' => Display::safeSymbol(isset($bt['symbol']) ? $bt['symbol'] : $bs, isset($bt['name']) ? $bt['name'] : $bs),
                    'name' => Display::safeName(isset($bt['name']) ? $bt['name'] : $bs), 'image' => isset($bt['image_url']) && $bt['image_url'] !== 'missing.png' && $bsSafe !== '' ? $bt['image_url'] : null),
                'quote' => $qs,
                'major' => $major,
                'vol' => $vol, 'reserve' => $reserve, 'txs' => $txs, 'buys' => (int) $tx['buys'], 'traders' => $traders,
                'buyers' => (int) $tx['buyers'], 'sellers' => (int) $tx['sellers'],
                'change24' => am_num($a['price_change_percentage']['h24']),
                'created' => am_ts($a['pool_created_at']),
                'fdv' => am_num($a['fdv_usd']),
                'avg_trade' => $txs ? $vol / $txs : null,
                'per_trader' => $traders ? $vol / $traders : null,
                'tpt' => $traders ? $txs / $traders : null,
                // Coingecko reports near-zero liquidity for some busy pools; turnover is only computed above $10,000.
                'turnover' => $reserve >= 10000 ? $vol / $reserve : null,
                'liq_missing' => $reserve < 1000,
                'lookalike' => Display::lookalike(isset($bt['name']) ? $bt['name'] : '', isset($bt['symbol']) ? $bt['symbol'] : $bs),
            );
            $row['flags'] = $major ? array() : self::flags($row);
            $strong = in_array('lookalike', $row['flags'], true) || in_array('tiny', $row['flags'], true);
            $row['verdict'] = $major ? 'major' : ($strong || count($row['flags']) >= 2 ? 'suspect' : (count($row['flags']) === 1 ? 'watch' : 'organic'));
            $rows[] = $row;
        }
        usort($rows, function ($a, $b) {
            return $b['vol'] < $a['vol'] ? -1 : ($b['vol'] > $a['vol'] ? 1 : 0);
        });

        // DEX table.
        $dexes = array();
        $tot = array('vol' => 0.0, 'reserve' => 0.0, 'txs' => 0, 'token_vol' => 0.0, 'major_vol' => 0.0);
        foreach ($rows as $r) {
            $k = $r['dex'];
            if (!isset($dexes[$k])) {
                $dexes[$k] = array('dex' => $k, 'name' => $r['dex_name'], 'pools' => 0, 'vol' => 0.0, 'reserve' => 0.0, 'txs' => 0, 'traders' => 0,
                    'major_vol' => 0.0, 'token_vol' => 0.0, 'suspect_vol' => 0.0, 'new_pools' => 0, 'top' => null);
            }
            $d = &$dexes[$k];
            $d['pools']++;
            $d['vol'] += $r['vol'];
            $d['reserve'] += $r['reserve'];
            $d['txs'] += $r['txs'];
            $d['traders'] += $r['traders'];
            $d[$r['major'] ? 'major_vol' : 'token_vol'] += $r['vol'];
            if ($r['verdict'] === 'suspect') {
                $d['suspect_vol'] += $r['vol'];
            }
            if ($r['created'] && $r['created'] > time() - 86400) {
                $d['new_pools']++;
            }
            if ($d['top'] === null) {
                $d['top'] = array('name' => $r['name'], 'vol' => $r['vol']);
            }
            unset($d);
            $tot['vol'] += $r['vol'];
            $tot['reserve'] += $r['reserve'];
            $tot['txs'] += $r['txs'];
            $tot[$r['major'] ? 'major_vol' : 'token_vol'] += $r['vol'];
        }
        foreach ($dexes as &$d) {
            $d['vol_share'] = $tot['vol'] > 0 ? $d['vol'] / $tot['vol'] : null;
            $d['liq_share'] = $tot['reserve'] > 0 ? $d['reserve'] / $tot['reserve'] : null;
            $d['avg_trade'] = $d['txs'] ? $d['vol'] / $d['txs'] : null;
            $d['turnover'] = $d['reserve'] > 0 ? $d['vol'] / $d['reserve'] : null;
        }
        unset($d);
        uasort($dexes, function ($a, $b) {
            return $b['vol'] < $a['vol'] ? -1 : 1;
        });

        // Volume check over token pools (majors judged apart).
        $verd = array('organic' => array('n' => 0, 'vol' => 0.0), 'watch' => array('n' => 0, 'vol' => 0.0), 'suspect' => array('n' => 0, 'vol' => 0.0), 'major' => array('n' => 0, 'vol' => 0.0));
        $flagCount = array('lookalike' => 0, 'tiny' => 0, 'few' => 0, 'churn' => 0, 'turnover' => 0);
        $band = 0;
        $tokenPools = 0;
        $liqMissing = 0;
        foreach ($rows as $r) {
            $verd[$r['verdict']]['n']++;
            $verd[$r['verdict']]['vol'] += $r['vol'];
            foreach ($r['flags'] as $f) {
                $flagCount[$f]++;
            }
            if (!$r['major']) {
                $tokenPools++;
                if ($r['traders'] >= 1900 && $r['traders'] <= 2100) {
                    $band++;
                }
                if ($r['liq_missing']) {
                    $liqMissing++;
                }
            }
        }

        $out = array(
            'updated' => time(),
            'pools' => count($rows),
            'total' => $tot,
            'dexes' => array_values($dexes),
            'verdicts' => $verd,
            'flag_counts' => $flagCount,
            'token_pools' => $tokenPools,
            'band_2000' => $band,
            'liq_missing' => $liqMissing,
            'rows' => $rows,
            'min_vol' => $rows ? end($rows)['vol'] : null,
        );
        $snapDex = array();
        foreach (array_slice($out['dexes'], 0, 8) as $d) {
            $snapDex[$d['dex']] = round($d['vol_share'], 4);
        }
        Snapshot::put('dexes', array('vol' => round($tot['vol']), 'share' => $snapDex));
        Snapshot::put('volume', array('token_vol' => round($tot['token_vol']), 'suspect_share' => $tot['token_vol'] > 0 ? round($verd['suspect']['vol'] / $tot['token_vol'], 4) : null));
        return $out;
    }

    /**
     * Wash trading signals for a token pool. Signals, not proof:
     * few: under 500 wallets traded it and each moved $20,000 or more on average;
     * churn: 60 or more trades per wallet in a day (bots trading with themselves or each other);
     * turnover: volume of 100 times the pool's liquidity or more in a day (liquidity of $10,000 or more);
     * tiny: $1M or more of volume from fewer than 50 wallets; lookalike: the token imitates another with letters
     * from other alphabets. Either of the last two alone marks a pool as suspect.
     */
    public static function flags($r)
    {
        $f = array();
        if (!empty($r['lookalike'])) {
            $f[] = 'lookalike';
        }
        if ($r['traders'] < 50 && $r['vol'] >= 1e6) {
            $f[] = 'tiny';
        }
        if ($r['traders'] < 500 && $r['per_trader'] !== null && $r['per_trader'] >= 20000) {
            $f[] = 'few';
        }
        if ($r['tpt'] !== null && $r['tpt'] >= 60) {
            $f[] = 'churn';
        }
        if ($r['turnover'] !== null && $r['turnover'] >= 100) {
            $f[] = 'turnover';
        }
        return $f;
    }

    /** SOL, stablecoins (anything with USD in the symbol), liquid staking SOL and wrapped BTC/ETH. */
    public static function isMajor($sym)
    {
        return in_array($sym, self::$MAJORS, true) || strpos($sym, 'USD') !== false || (bool) preg_match('/^[A-Z]{0,6}SOL$/', $sym);
    }

    public static function flagText()
    {
        return array(
            'lookalike' => array('Lookalike token', 'Its name or symbol imitates another token with letters from other alphabets.'),
            'tiny' => array('Handful of wallets', '$1M or more of volume from fewer than 50 wallets.'),
            'few' => array('Few wallets', 'Under 500 wallets traded it and each moved $20,000 or more on average.'),
            'churn' => array('Bot churn', '60 or more trades per wallet in a day.'),
            'turnover' => array('High turnover', 'Traded 100 times its own liquidity or more in a day.'),
        );
    }
}
