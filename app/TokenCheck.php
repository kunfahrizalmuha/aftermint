<?php
// Survival report for any Solana token: status, lifespan, conditional odds from its launchpad's census
// curve, holders, security flags and a price chart.

class TokenCheck
{
    /**
     * Holder count over time: the detailed last 7 days, daily points before that, and the live count from
     * /info as the final point so the chart ends where the "Holders" figure says. At most about 180 points.
     */
    private static function holderHistory($res, $live, $now)
    {
        $fine = array();
        if (!empty($res['holders7']['ok'])) {
            foreach ($res['holders7']['data']['data']['attributes']['token_holders_list'] as $h) {
                $fine[] = array(am_ts($h[0]), (int) $h[1]);
            }
        }
        $daily = array();
        if (!empty($res['holders']['ok'])) {
            foreach ($res['holders']['data']['data']['attributes']['token_holders_list'] as $h) {
                $daily[] = array(am_ts($h[0]), (int) $h[1]);
            }
        }
        usort($fine, function ($x, $y) {
            return $x[0] - $y[0];
        });
        usort($daily, function ($x, $y) {
            return $x[0] - $y[0];
        });
        $start = $fine ? $fine[0][0] : PHP_INT_MAX;
        $out = array();
        foreach ($daily as $p) {
            if ($p[0] < $start) {
                $out[] = $p;
            }
        }
        // Thin the detailed series to about 150 points, always keeping the newest one.
        $step = max(1, (int) ceil(count($fine) / 150));
        foreach ($fine as $i => $p) {
            if ($i % $step === 0 || $i === count($fine) - 1) {
                $out[] = $p;
            }
        }
        if ($live !== null && $live > 0) {
            $last = end($out);
            if (!$last || $now - $last[0] > 300) {
                $out[] = array($now, $live);
            } else {
                $out[count($out) - 1][1] = $live;
            }
        }
        return array_values($out);
    }

    public static function run($addr)
    {
        return Cache::remember('token_' . $addr, 120, function () use ($addr) {
            return TokenCheck::build($addr);
        });
    }

    public static function build($addr)
    {
        $cg = CoinGecko::instance();
        $base = '/onchain/networks/solana/tokens/' . $addr;
        $res = $cg->many(array(
            'token' => array($base, array('include' => 'top_pools', 'include_inactive_source' => 'true')),
            'info' => array($base . '/info', array()),
            'pools' => array($base . '/pools', array('include' => 'dex', 'page' => 1)),
            'holders' => array($base . '/holders_chart', array('days' => 30)),
            // days=30 gives one point per day; days=7 gives a point every few minutes for the last week.
            'holders7' => array($base . '/holders_chart', array('days' => 7)),
        ), 4);

        if (!$res['token']['ok']) {
            if ($res['token']['status'] === 404) {
                return array('error' => 'not_found', 'message' => 'Coingecko has no Solana token at this address. If it is a wallet, open the wallet check instead.');
            }
            throw new ApiError('token data unavailable: ' . $res['token']['error'], $res['token']['status']);
        }

        $t = $res['token']['data']['data']['attributes'];
        $info = $res['info']['ok'] ? $res['info']['data']['data']['attributes'] : array();
        $now = time();

        // Census record, when the token was launched on a tracked launchpad after the census began.
        $st = Db::pdo()->prepare('SELECT lp, created_ts, slice_ts, observed_ts, last_trade_ts FROM tokens WHERE address = ?');
        $st->execute(array($addr));
        $census = $st->fetch();
        $st->closeCursor();

        // The pool a graduated token migrated into, from Coingecko's launchpad details.
        $dest = self::destination($t);

        // Launch time and launchpad: census first, then the earliest pool Coingecko returns.
        $pools = array();
        $launchPool = null;
        $topPool = null;
        if ($res['pools']['ok']) {
            foreach ($res['pools']['data']['data'] as $p) {
                $a = $p['attributes'];
                $dex = $p['relationships']['dex']['data']['id'];
                $row = self::poolRow($p, $addr, $dest) + array('name' => $a['name']);
                $pools[] = $row;
                if ($topPool === null) {
                    $topPool = $row;
                }
                if ($launchPool === null || ($row['created'] && $row['created'] < $launchPool['created'])) {
                    $launchPool = $row;
                }
            }
        }
        $lpId = $census ? (int) $census['lp'] : 0;
        $created = $census ? (int) $census['created_ts'] : ($launchPool ? $launchPool['created'] : null);
        if (!$lpId) {
            foreach ($pools as $p) {
                if ($p['lp'] && (!$created || abs($p['created'] - $created) < 120 || $p['created'] <= $created)) {
                    $lpId = $p['lp'];
                    break;
                }
            }
        }

        $last = isset($t['last_trade_timestamp']) && $t['last_trade_timestamp'] !== null ? (int) $t['last_trade_timestamp'] : null;
        if ($last === null && $topPool && $topPool['tx24'] > 0) {
            $last = $now;
        }
        $alive = $last !== null && ($now - $last) < Census::DEAD_AFTER;
        $age = $created ? max(0, $now - $created) : null;
        $lifespan = ($created && $last) ? max(0, $last - $created) : null;
        $lpd = isset($t['launchpad_details']) && is_array($t['launchpad_details']) ? $t['launchpad_details'] : array();

        // Odds from the census curve of the same launchpad, or of all launchpads.
        $board = Stats::board();
        $curve = null;
        $curveName = 'Solana launchpad';
        if ($board && empty($board['empty'])) {
            $r = $board['ranges']['all'];
            if ($lpId && isset($r['lp'][$lpId]) && $r['lp'][$lpId]['n'] >= 200) {
                $curve = $r['lp'][$lpId]['curve'];
                $curveName = Launchpads::name($lpId);
            } else {
                $curve = $r['all']['curve'];
            }
        }
        $odds = array();
        $outlived = null;
        if ($curve && $lifespan !== null) {
            $sNow = Stats::at($curve, max(1, $lifespan));
            // "Outlived 0%" says nothing: under 1% (a token seconds old, or one that died at once) the figure is left out.
            if ($sNow !== null && 1 - $sNow >= 0.01) {
                $outlived = 1 - $sNow;
            }
            if ($alive && $sNow) {
                foreach (array('1 more day' => 86400, '7 more days' => 7 * 86400) as $label => $dt) {
                    $sLater = Stats::at($curve, $lifespan + $dt);
                    $odds[] = array('label' => 'Still trading after ' . $label, 'p' => $sLater === null ? null : min(1, $sLater / $sNow));
                }
                if ($lifespan < 30 * 86400) {
                    $s30 = Stats::at($curve, 30 * 86400);
                    $odds[] = array('label' => 'Still trading at day 30', 'p' => $s30 === null ? null : min(1, $s30 / $sNow));
                }
            }
        }

        // Verdict sentence.
        if (!$created) {
            $verdict = $alive ? 'Trading. Coingecko has no launch time for this token, so survival odds are not available.' : 'No trades in the last 24 hours.';
        } elseif (!$alive) {
            $verdict = 'Dead. Its last trade was ' . ($last ? fmt_ago($last, $now) : 'never recorded') . ($lifespan !== null ? ', ' . fmt_dur_whole($lifespan) . ' after launch' : '') . '.';
            if ($outlived !== null) {
                $verdict .= ' That is longer than ' . fmt_pct_whole($outlived) . ' of ' . $curveName . ' tokens lasted.';
            }
        } else {
            $verdict = 'Trading, ' . fmt_dur_whole($age) . ' after launch.';
            if ($outlived !== null) {
                $verdict .= ' It has already outlived ' . fmt_pct_whole($outlived) . ' of ' . $curveName . ' tokens.';
            }
        }

        // Holders and security.
        $holders = isset($info['holders']) ? $info['holders'] : array();
        $hist = self::holderHistory($res, isset($holders['count']) ? (int) $holders['count'] : null, $now);
        $top10 = isset($holders['distribution_percentage']['top_10']) ? am_num($holders['distribution_percentage']['top_10']) : null;

        $flags = array();
        if (Display::lookalike(isset($t['name']) ? $t['name'] : '', isset($t['symbol']) ? $t['symbol'] : '')) {
            $flags[] = array('label' => 'Name or symbol', 'value' => 'Lookalike letters', 'ok' => false);
        }
        if (isset($info['mint_authority'])) {
            $flags[] = array('label' => 'Mint authority', 'value' => $info['mint_authority'] === 'no' ? 'Revoked' : 'Active', 'ok' => $info['mint_authority'] === 'no');
        }
        if (isset($info['freeze_authority'])) {
            $flags[] = array('label' => 'Freeze authority', 'value' => $info['freeze_authority'] === 'no' ? 'Revoked' : 'Active', 'ok' => $info['freeze_authority'] === 'no');
        }
        if ($top10 !== null) {
            $flags[] = array('label' => 'Top 10 holders own', 'value' => fmt_pct_whole($top10 / 100), 'ok' => $top10 < 30);
        }
        if (isset($info['developer_holding_percentage']) && $info['developer_holding_percentage'] !== null) {
            $dev = am_num($info['developer_holding_percentage']);
            $flags[] = array('label' => 'Creator holds', 'value' => fmt_pct_whole($dev / 100), 'ok' => $dev < 5);
        }
        if (isset($info['is_honeypot']) && $info['is_honeypot'] !== 'unknown') {
            $flags[] = array('label' => 'Honeypot check', 'value' => $info['is_honeypot'] === 'yes' ? 'Flagged' : 'Passed', 'ok' => $info['is_honeypot'] !== 'yes');
        }

        // Price, FDV and chart from where the token trades now (the migrated pool once it graduated).
        $m = self::market($addr, $t, $pools, $age, 30, $topPool);
        $mk = $m['mk'];
        $chart = $m['chart'];
        $chartPool = $m['pool'];
        $chartFrame = array(0, 0, 0, $m['frame']);
        $mig = $m['migration'];
        if ($mig && $mig['reserve'] < Flow::MIN_RESERVE) {
            $flags[] = array('label' => 'Pool after graduation', 'value' => fmt_usd($mig['reserve']) . ' of liquidity', 'ok' => false);
            if ($mig['drop'] !== null && $mig['drop'] < -0.5) {
                $verdict .= ' The pool it graduated into now holds only ' . fmt_usd($mig['reserve']) . ' of liquidity, and its price is ' . fmt_pct(-$mig['drop'], 2) . ' below its last price on the bonding curve: the liquidity is gone.';
            }
        }

        $name = isset($t['name']) ? $t['name'] : '';
        $out = array(
            'address' => $addr,
            'name' => Display::safeName($name),
            'symbol' => Display::safeSymbol(isset($t['symbol']) ? $t['symbol'] : '', $name),
            'image' => !empty($t['image_url']) && $t['image_url'] !== 'missing.png' && Display::safeName($name) !== Display::HIDDEN ? $t['image_url'] : null,
            'coingecko_id' => isset($t['coingecko_coin_id']) ? $t['coingecko_coin_id'] : null,
            'launchpad' => $lpId ? array('id' => $lpId, 'name' => Launchpads::name($lpId), 'slug' => Launchpads::get($lpId)['slug']) : null,
            'in_census' => (bool) $census,
            'created' => $created,
            'age' => $age,
            'last_trade' => $last,
            'lifespan' => $lifespan,
            'alive' => $alive,
            'verdict' => $verdict,
            'curve_name' => $curveName,
            'outlived' => $outlived,
            'odds' => $odds,
            'graduated' => !empty($lpd['completed']),
            'graduation_pct' => isset($lpd['graduation_percentage']) ? am_num($lpd['graduation_percentage']) : null,
            'graduated_at' => !empty($lpd['completed_at']) ? am_ts($lpd['completed_at']) : null,
            'price' => $mk['price'],
            'fdv' => $mk['fdv'],
            'market_cap' => $mk['market_cap'],
            'price_source' => $mk['price_source'],
            'price_gap' => $mk['price_gap'],
            'liquidity' => am_num($t['total_reserve_in_usd']),
            'vol24' => isset($t['volume_usd']['h24']) ? am_num($t['volume_usd']['h24']) : null,
            'holders' => isset($holders['count']) ? (int) $holders['count'] : null,
            'holders_history' => $hist,
            'top10' => $top10,
            'gt_score' => isset($info['gt_score']) ? am_num($info['gt_score']) : null,
            'flags' => $flags,
            'pools' => array_map(function ($p) use ($name) {
                // A pool is named after the token ("XXX / SOL"): hidden with the token's name, and filtered on its own.
                if (Display::safeName($name) === Display::HIDDEN || Display::offensive($p['name'])) {
                    $p['name'] = 'Pool ' . am_short_addr($p['address'], 4, 4);
                }
                return $p;
            }, array_slice($pools, 0, 6)),
            'chart' => $chart,
            // Tokens in circulation by Coingecko's own numbers (FDV / price), so the chart can show market cap.
            'supply' => $mk['supply'],
            'chart_pool' => $chartPool ? $chartPool['address'] : null,
            'chart_pool_dex' => $chartPool ? $chartPool['dex'] : null,
            'chart_frame' => $chartFrame[3],
            'migration' => $mig,
            'twitter' => isset($info['twitter_handle']) ? $info['twitter_handle'] : null,
            'website' => isset($info['websites'][0]) ? $info['websites'][0] : null,
            'developer' => !empty($info['developer_address']) ? $info['developer_address'] : null,
            'dev_holding' => isset($info['developer_holding_percentage']) && $info['developer_holding_percentage'] !== null ? am_num($info['developer_holding_percentage']) / 100 : null,
            'fetched' => $now,
        );
        $out['risk'] = Risk::token($out);
        return $out;
    }

    /**
     * The pool to chart: most volume in the last 24 hours, then most trades. The first pool Coingecko lists can be a
     * near-empty pool with a broken price (a $2 pool created after migration), so the list order is not trusted.
     */
    public static function chartPool($pools, $fallback = null)
    {
        // Where it trades now: last hour first (a launch pool keeps its 24 hour volume after the token migrates), then 24 hours.
        // Near-empty pools (a few dollars of liquidity, a price thousands of times off, volume blown up by bots) are
        // skipped whenever a real pool exists.
        $key = function ($p) { return array($p['vol1'], $p['tx1'], $p['vol24'], $p['tx24']); };
        $best = null;
        $hasReal = false;
        foreach ($pools as $p) {
            $hasReal = $hasReal || !empty($p['real']);
        }
        foreach ($pools as $p) {
            if ($hasReal && empty($p['real'])) {
                continue;
            }
            if ($best === null || $key($p) > $key($best)) {
                $best = $p;
            }
        }
        return $best && ($best['vol24'] > 0 || $best['tx24'] > 0) ? $best : ($fallback ?: $best);
    }

    /** One pool, with this token's price in it (the token can be the base or the quote of the pair). */
    public static function poolRow($p, $addr, $dest = null)
    {
        $a = $p['attributes'];
        $isBase = isset($p['relationships']['base_token']['data']['id']) && $p['relationships']['base_token']['data']['id'] === 'solana_' . $addr;
        $px = $isBase ? (isset($a['base_token_price_usd']) ? am_num($a['base_token_price_usd']) : null) : (isset($a['quote_token_price_usd']) ? am_num($a['quote_token_price_usd']) : null);
        $dex = $p['relationships']['dex']['data']['id'];
        $reserve = (float) am_num($a['reserve_in_usd']);
        $lp = Launchpads::byDex($dex);
        return array(
            'address' => $a['address'],
            'dex' => $dex,
            'lp' => $lp,
            'reserve' => $reserve,
            // A pool counts when it holds real money, is a launchpad bonding curve (Coingecko reports curves with no
            // reserve) or is the pool the launchpad migrated the token into (that one is the market, however empty).
            'real' => $reserve >= Flow::MIN_RESERVE || $lp > 0 || ($dest !== null && $a['address'] === $dest),
            'dest' => $dest !== null && $a['address'] === $dest,
            'created' => am_ts($a['pool_created_at']),
            'vol1' => isset($a['volume_usd']['h1']) ? (float) am_num($a['volume_usd']['h1']) : 0.0,
            'tx1' => isset($a['transactions']['h1']) ? $a['transactions']['h1']['buys'] + $a['transactions']['h1']['sells'] : 0,
            'vol24' => (float) am_num($a['volume_usd']['h24']),
            'tx24' => $a['transactions']['h24']['buys'] + $a['transactions']['h24']['sells'],
            'price' => $px,
        );
    }

    /**
     * Price, FDV and market cap from the pool the token trades in. Coingecko's token-level price can come from a
     * near-empty pool with a broken price; when the busiest pool disagrees by more than half, the busiest pool wins
     * and FDV and market cap are rescaled by the same factor (both are price times a token count).
     */
    public static function marketFrom($t, $pool, $migrated = false)
    {
        $tp = isset($t['price_usd']) ? am_num($t['price_usd']) : null;
        $fdv = isset($t['fdv_usd']) ? am_num($t['fdv_usd']) : null;
        $mc = isset($t['market_cap_usd']) ? am_num($t['market_cap_usd']) : null;
        $supply = isset($t['normalized_total_supply']) && am_num($t['normalized_total_supply']) ? am_num($t['normalized_total_supply']) : ($fdv && $tp ? $fdv / $tp : null);
        $pp = $pool && $pool['price'] ? $pool['price'] : null;
        if (!$pp) {
            return array('price' => $tp, 'fdv' => $fdv, 'market_cap' => $mc, 'supply' => $supply, 'price_source' => 'token', 'price_gap' => null);
        }
        // The busiest pool sets the price, so price, FDV and chart always come from one place. The note on the page
        // ("price from its busiest pool") only shows when Coingecko's token price disagrees by more than half.
        $k = $tp ? $pp / $tp : null;
        $far = !$k || $k > 1.5 || $k < 1 / 1.5;
        return array('price' => $pp, 'fdv' => $supply ? $pp * $supply : ($fdv && $k ? $fdv * $k : null), 'market_cap' => $mc && $k ? $mc * $k : null,
            'supply' => $supply, 'price_source' => $migrated ? 'migrated' : ($far ? 'pool' : 'token'), 'price_gap' => $k);
    }

    /** Candle size for a token of this age, so a young token gets enough points: [timeframe, aggregate, limit, label]. */
    public static function frame($age)
    {
        $age = $age === null ? 90 * 86400 : $age;
        if ($age < 3 * 3600) {
            return array('minute', 1, (int) min(300, ceil($age / 60) + 5), '1 minute candles');
        }
        if ($age < 12 * 3600) {
            return array('minute', 5, (int) min(160, ceil($age / 300) + 5), '5 minute candles');
        }
        if ($age < 2 * 86400) {
            return array('minute', 15, 192, '15 minute candles');
        }
        if ($age < 10 * 86400) {
            return array('hour', 1, 240, 'hourly candles');
        }
        if ($age < 45 * 86400) {
            return array('hour', 4, 180, '4 hour candles');
        }
        return array('day', 1, 180, 'daily candles');
    }

    /** Close and volume per candle for this token in one pool, oldest first. */
    public static function candles($addr, $pool, $age, $ttl = 30)
    {
        $tf = self::frame($age);
        try {
            $o = CoinGecko::instance()->get('/onchain/networks/solana/pools/' . $pool . '/ohlcv/' . $tf[0], array('aggregate' => $tf[1], 'limit' => $tf[2], 'currency' => 'usd', 'token' => $addr), $ttl);
        } catch (Throwable $ex) {
            return array();
        }
        $chart = array();
        foreach (isset($o['data']['attributes']['ohlcv_list']) ? $o['data']['attributes']['ohlcv_list'] : array() as $c) {
            $chart[] = array((int) $c[0], (float) $c[4], (float) $c[5]);
        }
        usort($chart, function ($x, $y) {
            return $x[0] - $y[0];
        });
        return $chart;
    }

    /**
     * Leaves out candles whose close jumps more than 1,000 times above the last believable close. No real trade in these
     * pools moves a price that far within one candle, but such prints do appear in some new pools' candles at the source
     * (one graduated token showed a $1.7B value for 60 hours on $7 of hourly volume). A real rise, even a huge one, passes
     * step by step. Returns array(chart, how many candles were left out).
     */
    public static function believable($chart)
    {
        $out = array();
        $last = null;
        $dropped = 0;
        $gap = false;
        foreach ($chart as $c) {
            if ($last !== null && $last > 0 && $c[1] > $last * 1000) {
                $dropped++;
                $gap = true;
                continue;
            }
            if ($gap) {
                // The line breaks here instead of drawing a straight line across the candles left out.
                $c = array($c[0], $c[1], isset($c[2]) ? $c[2] : 0, 1);
                $gap = false;
            }
            $out[] = $c;
            if ($c[1] > 0) {
                $last = $c[1];
            }
        }
        return array($out, $dropped);
    }

    /**
     * A token younger than about two hours with fewer than three candles gets a line through every trade instead:
     * Coingecko's latest trades (time and price of each), so a five minute old token still has a real chart.
     */
    public static function ticksIfYoung($addr, $chart, $age)
    {
        if (count($chart) >= 3 || $age === null || $age > 2 * 3600) {
            return null;
        }
        try {
            $t = Flow::trades($addr, 0, true);
        } catch (Throwable $ex) {
            return null;
        }
        return count($t['ticks']) >= 2 ? $t['ticks'] : null;
    }

    /** The pool a graduated launchpad token migrated into, or null. */
    public static function destination($t)
    {
        $l = isset($t['launchpad_details']) && is_array($t['launchpad_details']) ? $t['launchpad_details'] : array();
        return !empty($l['completed']) && !empty($l['migrated_destination_pool_address']) ? (string) $l['migrated_destination_pool_address'] : null;
    }

    /**
     * Where the token trades now and its chart since launch. A graduated token trades in the pool it migrated into, so
     * that pool sets the price, and the chart joins the bonding curve's candles (before graduation) to the new pool's
     * (after): a collapse at migration shows as a cliff, the way it happened.
     */
    public static function market($addr, $t, $pools, $age, $ttl = 30, $fallback = null)
    {
        $dest = self::destination($t);
        $l = isset($t['launchpad_details']) && is_array($t['launchpad_details']) ? $t['launchpad_details'] : array();
        $doneAt = !empty($l['completed_at']) ? am_ts($l['completed_at']) : null;
        $destPool = null;
        $curve = null;
        foreach ($pools as $p) {
            if ($dest && $p['address'] === $dest) {
                $destPool = $p;
            }
            if ($p['lp'] > 0 && ($curve === null || $p['created'] < $curve['created'])) {
                $curve = $p;
            }
        }
        $frame = self::frame($age);
        $migration = null;
        if ($destPool) {
            $mk = self::marketFrom($t, $destPool, true);
            $chart = array();
            if ($curve && $curve['address'] !== $destPool['address']) {
                foreach (self::candles($addr, $curve['address'], $age, $ttl) as $c) {
                    if (!$doneAt || $c[0] < $doneAt) {
                        $chart[] = $c;
                    }
                }
            }
            foreach (self::candles($addr, $destPool['address'], $age, $ttl) as $c) {
                if (!$doneAt || $c[0] >= $doneAt - 60) {
                    $chart[] = $c;
                }
            }
            usort($chart, function ($x, $y) { return $x[0] - $y[0]; });
            $curvePrice = $curve && $curve['price'] ? $curve['price'] : null;
            $migration = array('pool' => $destPool['address'], 'dex' => $destPool['dex'], 'at' => $doneAt, 'reserve' => $destPool['reserve'],
                'curve_price' => $curvePrice, 'price' => $destPool['price'], 'drop' => $curvePrice && $destPool['price'] ? $destPool['price'] / $curvePrice - 1 : null);
            $pool = $destPool;
        } else {
            $pool = self::chartPool($pools, $fallback);
            $mk = self::marketFrom($t, $pool);
            $chart = $pool ? self::candles($addr, $pool['address'], $age, $ttl) : array();
        }
        $label = $frame[3] . ($migration && $curve ? ', bonding curve then the pool it graduated into' : '');
        list($chart, $dropped) = self::believable($chart);
        if ($dropped) {
            $label .= '. ' . $dropped . ' candle' . ($dropped === 1 ? '' : 's') . ' left out: the price jumped over 1,000 times in one step, a glitch in the source data, not a real trade';
        }
        $ticked = self::ticksIfYoung($addr, $chart, $age);
        if ($ticked) {
            $chart = $ticked;
            $label = 'every trade';
            $lastPx = $ticked[count($ticked) - 1][1];
            if ($lastPx > 0) {
                $k = $mk['price'] ? $lastPx / $mk['price'] : null;
                $mk['fdv'] = $mk['supply'] ? $lastPx * $mk['supply'] : ($mk['fdv'] && $k ? $mk['fdv'] * $k : $mk['fdv']);
                $mk['market_cap'] = $mk['market_cap'] && $k ? $mk['market_cap'] * $k : $mk['market_cap'];
                $mk['price'] = $lastPx;
                $mk['price_source'] = 'last trade';
            }
        }
        return array('mk' => $mk, 'chart' => $chart, 'pool' => $pool, 'frame' => $label, 'migration' => $migration);
    }

    /** Live chart refresh for the token page: the chart pool again, then fresh candles. */
    public static function liveChart($addr)
    {
        if (!am_is_solana_address($addr)) {
            throw new ToolError('Give a Solana token address.');
        }
        return Cache::remember('tchart_' . $addr, 30, function () use ($addr) {
            $cg = CoinGecko::instance();
            $res = $cg->many(array(
                'token' => array('/onchain/networks/solana/tokens/' . $addr, array('include_inactive_source' => 'true')),
                'pools' => array('/onchain/networks/solana/tokens/' . $addr . '/pools', array('include' => 'dex', 'page' => 1)),
            ), 2);
            $t = $res['token']['ok'] ? $res['token']['data']['data']['attributes'] : array();
            $dest = self::destination($t);
            $pools = array();
            $created = null;
            if ($res['pools']['ok']) {
                foreach ($res['pools']['data']['data'] as $p) {
                    $a = $p['attributes'];
                    $row = self::poolRow($p, $addr, $dest);
                    $pools[] = $row;
                    if ($row['created'] && ($created === null || $row['created'] < $created)) {
                        $created = $row['created'];
                    }
                }
            }
            $st = Db::pdo()->prepare('SELECT created_ts FROM tokens WHERE address = ?');
            $st->execute(array($addr));
            $c = $st->fetchColumn();
            $st->closeCursor();
            if ($c) {
                $created = (int) $c;
            }
            $age = $created ? max(0, time() - $created) : null;
            $m = self::market($addr, $t, $pools, $age, 20);
            $mk = $m['mk'];
            $pool = $m['pool'];
            return array('address' => $addr, 'fetched' => time(), 'chart' => $m['chart'], 'migration' => $m['migration'],
                'chart_pool' => $pool ? $pool['address'] : null, 'chart_pool_dex' => $pool ? $pool['dex'] : null, 'chart_frame' => $m['frame'],
                'price' => $mk['price'], 'supply' => $mk['supply'], 'market_cap' => $mk['market_cap'], 'fdv' => $mk['fdv'], 'price_source' => $mk['price_source'],
                'vol24' => isset($t['volume_usd']['h24']) ? am_num($t['volume_usd']['h24']) : null);
        });
    }
}
