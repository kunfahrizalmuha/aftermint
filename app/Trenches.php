<?php
// The live launch board: three columns of tokens moving right now, read from Coingecko onchain data, each
// card carrying a census base rate. Columns are cached separately so a busy page costs a few calls a minute.
//   new        newest pools on tracked launchpads
//   almost     active launchpad tokens with 40% or more of their bonding curve filled
//   graduated  tokens that just migrated from a launchpad to an AMM pool (confirmed by launchpad_details)

class Trenches
{
    const GRAD_DEXES = 'pumpswap,meteora-damm-v2,raydium';

    private static $destNames = array('pumpswap' => 'PumpSwap', 'meteora-damm-v2' => 'Meteora DAMM v2', 'raydium' => 'Raydium');

    public static function ttl()
    {
        $t = array('new' => 30, 'almost' => 90, 'graduated' => 90);
        if (CoinGecko::webBudgetTight()) {
            foreach ($t as $k => $v) {
                $t[$k] = $v * 4;
            }
        }
        return $t;
    }

    /** All three columns. Serves cached columns as they are and refreshes the expired ones in one round. */
    public static function data($only = null)
    {
        $ttl = self::ttl();
        if ($only) {
            $ttl = array_intersect_key($ttl, array_flip($only));
        }
        $out = array();
        $stale = array();
        foreach ($ttl as $col => $t) {
            $d = Cache::read('tr_' . $col);
            if ($d && time() - $d['t'] <= $t) {
                $out[$col] = $d['v'];
            } else {
                $stale[$col] = $d;
            }
        }
        if ($stale) {
            $fresh = array();
            try {
                $fresh = self::fetch(array_keys($stale));
            } catch (Throwable $ex) {
                am_log('trenches fetch failed: ' . $ex->getMessage());
            }
            foreach ($stale as $col => $old) {
                if (isset($fresh[$col])) {
                    Cache::put('tr_' . $col, $fresh[$col]);
                    $out[$col] = $fresh[$col];
                } elseif ($old) {
                    $v = $old['v'];
                    $v['stale'] = true;
                    $out[$col] = $v;
                } else {
                    $out[$col] = array('fetched' => null, 'cards' => array(), 'error' => true);
                }
            }
        }
        return array('now' => time(), 'ttl' => $ttl, 'columns' => $out);
    }

    private static function fetch($cols)
    {
        $cg = CoinGecko::instance();
        $cg->timeout = 10;
        $cg->tries = 2;
        $lpDexes = Launchpads::dexList();
        $reqs = array();
        // Enough pages that every column fills a full-height panel: about 60 new, 40 almost, 40 graduated.
        if (in_array('new', $cols, true)) {
            foreach (array(1, 2, 3) as $pg) {
                $reqs['new:' . $pg] = array('/onchain/pools/megafilter', array('networks' => 'solana', 'dexes' => $lpDexes, 'sort' => 'pool_created_at_desc', 'pool_created_hour_max' => 1, 'include' => 'base_token', 'page' => $pg));
            }
        }
        if (in_array('almost', $cols, true)) {
            foreach (array(1, 2, 3) as $pg) {
                $reqs['almost:t' . $pg] = array('/onchain/pools/megafilter', array('networks' => 'solana', 'dexes' => $lpDexes, 'sort' => 'h1_trending', 'pool_created_hour_max' => 24, 'tx_count_min' => 10, 'tx_count_duration' => '1h', 'include' => 'base_token', 'page' => $pg));
            }
            foreach (array(1, 2) as $pg) {
                $reqs['almost:f' . $pg] = array('/onchain/pools/megafilter', array('networks' => 'solana', 'dexes' => $lpDexes, 'sort' => 'fdv_usd_desc', 'pool_created_hour_max' => 24, 'tx_count_min' => 5, 'tx_count_duration' => '1h', 'reserve_in_usd_min' => 500, 'include' => 'base_token', 'page' => $pg));
            }
        }
        if (in_array('graduated', $cols, true)) {
            foreach (array(1, 2, 3, 4, 5) as $pg) {
                $reqs['graduated:' . $pg] = array('/onchain/pools/megafilter', array('networks' => 'solana', 'dexes' => self::GRAD_DEXES, 'sort' => 'pool_created_at_desc', 'pool_created_hour_max' => 24, 'reserve_in_usd_min' => 500, 'include' => 'base_token', 'page' => $pg));
            }
        }
        $res = $cg->many($reqs, 4);

        $pools = array();
        $addrs = array();
        foreach ($res as $key => $r) {
            $col = substr($key, 0, strpos($key, ':'));
            if (!$r['ok']) {
                continue;
            }
            $tokens = array();
            if (!empty($r['data']['included'])) {
                foreach ($r['data']['included'] as $inc) {
                    if ($inc['type'] === 'token') {
                        $tokens[$inc['id']] = $inc['attributes'];
                    }
                }
            }
            foreach ($r['data']['data'] as $p) {
                $bid = $p['relationships']['base_token']['data']['id'];
                $addr = preg_replace('/^solana_/', '', $bid);
                if (isset($pools[$col][$addr])) {
                    continue;
                }
                $pools[$col][$addr] = array('pool' => $p, 'token' => isset($tokens[$bid]) ? $tokens[$bid] : array());
                $addrs[$addr] = true;
            }
        }
        if (!$pools) {
            throw new Exception('no column answered');
        }

        // Bonding curve progress, graduation and last trade for every token on the board.
        $details = array();
        $chunks = array_chunk(array_keys($addrs), 30);
        $mreq = array();
        foreach ($chunks as $i => $c) {
            $mreq['m' . $i] = array('/onchain/networks/solana/tokens/multi/' . implode(',', $c), array('include_inactive_source' => 'true'));
        }
        if ($mreq) {
            foreach ($cg->many($mreq, 4) as $r) {
                if ($r['ok']) {
                    foreach ($r['data']['data'] as $t) {
                        $details[$t['attributes']['address']] = $t['attributes'];
                    }
                }
            }
        }

        $now = time();
        $out = array();
        foreach ($pools as $col => $list) {
            $cards = array();
            foreach ($list as $addr => $x) {
                $card = self::card($col, $addr, $x['pool'], $x['token'], isset($details[$addr]) ? $details[$addr] : null, $now);
                if ($card) {
                    $cards[] = $card;
                }
            }
            if ($col === 'almost') {
                usort($cards, function ($a, $b) {
                    return $b['grad_pct'] < $a['grad_pct'] ? -1 : ($b['grad_pct'] > $a['grad_pct'] ? 1 : 0);
                });
            } else {
                usort($cards, function ($a, $b) {
                    return $b['created'] - $a['created'];
                });
            }
            $out[$col] = array('fetched' => $now, 'cards' => array_slice($cards, 0, $col === 'new' ? 60 : 50));
        }
        self::recordSightings($out, $now);
        return $out;
    }

    private static function card($col, $addr, $p, $t, $d, $now)
    {
        $a = $p['attributes'];
        $dex = $p['relationships']['dex']['data']['id'];
        $rawName = isset($t['name']) ? $t['name'] : preg_replace('/\s*\/.*$/', '', $a['name']);
        $name = Display::safeName($rawName);
        $lpd = $d && isset($d['launchpad_details']) ? $d['launchpad_details'] : null;
        $gradPct = $lpd && isset($lpd['graduation_percentage']) ? (float) $lpd['graduation_percentage'] : null;
        $completed = $lpd && !empty($lpd['completed']);
        $completedAt = $lpd && !empty($lpd['completed_at']) ? am_ts($lpd['completed_at']) : null;
        $created = am_ts($a['pool_created_at']);

        if ($col === 'almost' && ($completed || $gradPct === null || $gradPct < 40 || $gradPct >= 100)) {
            return null;
        }
        if ($col === 'graduated') {
            // Only a migration pool counts: the token's launchpad says it completed and moved into this pool.
            $dest = $lpd && isset($lpd['migrated_destination_pool_address']) ? $lpd['migrated_destination_pool_address'] : null;
            if (!$completed || $dest !== $a['address']) {
                return null;
            }
        }

        $lp = Launchpads::byDex($dex);
        if (!$lp && $col === 'graduated') {
            $lp = self::lpFromAddress($addr, $dex);
        }
        $tx = $a['transactions'];
        $age = max(0, $now - $created);

        $odds = null;
        if ($col === 'new') {
            $p1 = Odds::keep($lp, $age, 86400);
            if ($p1 !== null) {
                $odds = array('p' => $p1, 'short' => 'lasted a day', 'text' => fmt_pct($p1) . ' of ' . Odds::curveName($lp) . ' tokens still trading at this age were still trading a day later.');
            }
        } elseif ($col === 'almost') {
            $g = Odds::gradGiven($lp, $gradPct);
            if ($g) {
                $odds = array('p' => $g['p'], 'short' => 'graduated', 'text' => fmt_pct($g['p']) . ' of ' . $g['scope'] . ' tokens this board saw at ' . $g['stage'] . '% or more of the curve graduated within a day (' . fmt_int($g['n']) . ' tracked).');
            } else {
                // Until the board's own tracking has 30 resolved tokens, show what happens after graduation.
                $g2 = Odds::graduates();
                if ($g2) {
                    $odds = array('p' => $g2['alive_rate'], 'short' => 'of graduates lasted 3 days', 'text' => 'If it graduates: ' . fmt_pct($g2['alive_rate']) . ' of ' . fmt_int($g2['n']) . ' graduates in the census still traded three days after launch. Graduation odds for this stage appear once Aftermint has tracked 30 tokens past it.');
                }
            }
        } else {
            $g = Odds::graduates();
            if ($g) {
                $odds = array('p' => $g['alive_rate'], 'short' => 'lasted 3 days', 'text' => fmt_pct($g['alive_rate']) . ' of ' . fmt_int($g['n']) . ' graduates in the census still traded three days after launch.');
            }
        }
        if ($odds && Odds::upperBound($lp)) {
            $odds['text'] .= ' Upper bound: many of this launchpad\'s lifespans end in batch trades.';
        }

        return array(
            'address' => $addr,
            'pool' => $a['address'],
            'name' => $name,
            'symbol' => Display::safeSymbol(isset($t['symbol']) ? $t['symbol'] : '', $rawName),
            'image' => !empty($t['image_url']) && $t['image_url'] !== 'missing.png' && $name !== 'Name hidden (offensive)' ? $t['image_url'] : null,
            'lp' => $lp ? (int) $lp : null,
            'lp_name' => $lp ? Launchpads::name($lp) : null,
            'color' => $lp ? Display::lpColor($lp) : 'var(--dead)',
            'dex' => $dex,
            'dest' => isset(self::$destNames[$dex]) ? self::$destNames[$dex] : null,
            'created' => $created,
            'graduated_at' => $completedAt,
            'fdv' => am_num($a['fdv_usd']),
            'liquidity' => am_num($a['reserve_in_usd']),
            'vol_h1' => am_num($a['volume_usd']['h1']),
            'vol_h24' => am_num($a['volume_usd']['h24']),
            'buys_h1' => (int) $tx['h1']['buys'],
            'sells_h1' => (int) $tx['h1']['sells'],
            'tx_m5' => (int) $tx['m5']['buys'] + (int) $tx['m5']['sells'],
            'traders_h1' => isset($tx['h1']['unique_traders']) ? (int) $tx['h1']['unique_traders'] : null,
            'change_h1' => am_num($a['price_change_percentage']['h1']),
            'grad_pct' => $gradPct,
            'last_trade' => $d && !empty($d['last_trade_timestamp']) ? (int) $d['last_trade_timestamp'] : null,
            'odds' => $odds,
            'lookalike' => Display::lookalike($rawName, isset($t['symbol']) ? $t['symbol'] : ''),
        );
    }

    /** Remembers tokens seen at 50%+ of the curve and tokens seen graduating, for the graduation odds. */
    private static function recordSightings($out, $now)
    {
        try {
            $pdo = Db::pdo();
            $up = $pdo->prepare('INSERT INTO sightings (address, lp, first_seen, last_seen, max_pct) VALUES (?, ?, ?, ?, ?)
                ON CONFLICT(address) DO UPDATE SET last_seen = excluded.last_seen, max_pct = MAX(max_pct, excluded.max_pct)');
            $grad = $pdo->prepare('UPDATE sightings SET graduated_ts = ?, resolved_ts = COALESCE(resolved_ts, ?) WHERE address = ? AND graduated_ts IS NULL');
            $pdo->beginTransaction();
            if (isset($out['almost'])) {
                foreach ($out['almost']['cards'] as $c) {
                    if ($c['grad_pct'] >= 50) {
                        $up->execute(array($c['address'], $c['lp'], $now, $now, $c['grad_pct']));
                    }
                }
            }
            if (isset($out['graduated'])) {
                foreach ($out['graduated']['cards'] as $c) {
                    $g = $c['graduated_at'] ? $c['graduated_at'] : $now;
                    $grad->execute(array($g, $now, $c['address']));
                }
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            am_log('sightings: ' . $ex->getMessage());
        }
    }

    /**
     * Collector step: sightings older than a day get their final answer from tokens/multi
     * (graduated within 24 h of first being seen, or not).
     */
    public static function resolveSightings($maxCalls = 4)
    {
        $pdo = Db::pdo();
        $rows = $pdo->query('SELECT address, first_seen FROM sightings WHERE resolved_ts IS NULL AND first_seen < ' . (time() - 86400) . ' ORDER BY first_seen LIMIT ' . (30 * $maxCalls))->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            return 0;
        }
        $seen = array();
        foreach ($rows as $r) {
            $seen[$r['address']] = (int) $r['first_seen'];
        }
        $reqs = array();
        foreach (array_chunk(array_keys($seen), 30) as $i => $c) {
            $reqs['s' . $i] = array('/onchain/networks/solana/tokens/multi/' . implode(',', $c), array('include_inactive_source' => 'true'));
        }
        $now = time();
        $st = $pdo->prepare('UPDATE sightings SET graduated_ts = ?, resolved_ts = ? WHERE address = ?');
        $n = 0;
        foreach (CoinGecko::instance()->many($reqs, 4) as $r) {
            if (!$r['ok']) {
                continue;
            }
            foreach ($r['data']['data'] as $t) {
                $a = $t['attributes'];
                $lpd = isset($a['launchpad_details']) ? $a['launchpad_details'] : null;
                $at = $lpd && !empty($lpd['completed']) && !empty($lpd['completed_at']) ? am_ts($lpd['completed_at']) : null;
                $first = isset($seen[$a['address']]) ? $seen[$a['address']] : $now;
                $st->execute(array($at !== null && $at <= $first + 86400 ? $at : null, $now, $a['address']));
                $n++;
            }
        }
        return $n;
    }

    /** Vanity suffixes the big launchpads give their mint addresses, then the usual destination of each DEX. */
    private static function lpFromAddress($addr, $dex)
    {
        if (substr($addr, -4) === 'pump') {
            return 1;
        }
        if (substr($addr, -4) === 'bonk') {
            return 4;
        }
        if (substr($addr, -4) === 'BAGS') {
            return 3;
        }
        if ($dex === 'pumpswap') {
            return 1;
        }
        return null;
    }
}
