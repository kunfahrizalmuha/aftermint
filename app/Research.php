<?php

/**
 * Research datasets built on the Solana token universe (Sectors, from Coingecko /coins/markets):
 * risk and beta against SOL, distance from all-time high, holder growth, the screener table and the heatmap.
 */
class Research
{
    /** The universe, sorted by market cap, with SOL itself kept apart. */
    private static function universe()
    {
        $s = Sectors::data();
        if (!$s || empty($s['rows'])) {
            return null;
        }
        $rows = $s['rows'];
        usort($rows, function ($a, $b) {
            return $b['mcap'] < $a['mcap'] ? -1 : ($b['mcap'] > $a['mcap'] ? 1 : 0);
        });
        return array($s, $rows);
    }

    private static function sector($s, $k)
    {
        return isset($s['sectors'][$k]) ? $s['sectors'][$k] : array('name' => 'Other', 'color' => 'var(--dead)');
    }

    // ------------------------------------------------------------------ risk and beta

    /**
     * Beta, correlation and volatility of each token against SOL, from the 7 day sparkline (a price every 4 hours,
     * 42 returns). Beta 2 means the token tends to move twice as much as SOL; correlation says how closely.
     */
    public static function risk()
    {
        $u = self::universe();
        if (!$u) {
            return null;
        }
        list($s, $rows) = $u;
        if (empty($s['sol']['spark'])) {
            return null;
        }
        $sol = self::returns($s['sol']['spark']);
        $solR7 = end($s['sol']['spark']) / $s['sol']['spark'][0] - 1;
        $out = array();
        foreach ($rows as $r) {
            if (empty($r['spark']) || count($r['spark']) < 40 || $r['mcap'] < 5e6) {
                continue;
            }
            $ret = self::returns($r['spark']);
            $n = min(count($ret), count($sol));
            if ($n < 30) {
                continue;
            }
            $a = array_slice($ret, -$n);
            $b = array_slice($sol, -$n);
            $ma = array_sum($a) / $n;
            $mb = array_sum($b) / $n;
            $cov = 0.0;
            $va = 0.0;
            $vb = 0.0;
            for ($i = 0; $i < $n; $i++) {
                $cov += ($a[$i] - $ma) * ($b[$i] - $mb);
                $va += ($a[$i] - $ma) * ($a[$i] - $ma);
                $vb += ($b[$i] - $mb) * ($b[$i] - $mb);
            }
            if ($vb <= 0 || $va <= 0) {
                continue;
            }
            $beta = $cov / $vb;
            $corr = $cov / sqrt($va * $vb);
            $sec = self::sector($s, $r['sector']);
            $out[] = array('id' => $r['id'], 'symbol' => $r['symbol'], 'name' => $r['name'], 'image' => $r['image'], 'sector' => $r['sector'], 'sector_name' => $sec['name'], 'color' => $sec['color'],
                'mcap' => $r['mcap'], 'beta' => $beta, 'corr' => $corr, 'vol_day' => sqrt($va / ($n - 1)) * sqrt(6),
                'r7' => end($r['spark']) / $r['spark'][0] - 1);
        }
        if (!$out) {
            return null;
        }
        $betas = array_map(function ($x) { return $x['beta']; }, $out);
        $corrs = array_map(function ($x) { return $x['corr']; }, $out);
        $hi = $out;
        usort($hi, function ($a, $b) { return $b['beta'] < $a['beta'] ? -1 : 1; });
        $lo = array_values(array_filter($out, function ($x) { return $x['corr'] < 0.3; }));
        usort($lo, function ($a, $b) { return $a['corr'] < $b['corr'] ? -1 : 1; });
        $bySec = array();
        foreach ($out as $x) {
            $bySec[$x['sector']][] = $x['beta'];
        }
        $sec = array();
        foreach ($bySec as $k => $bs) {
            $sx = self::sector($s, $k);
            $sec[] = array('name' => $sx['name'], 'color' => $sx['color'], 'n' => count($bs), 'median' => Snapshot::median($bs));
        }
        usort($sec, function ($a, $b) { return $b['median'] < $a['median'] ? -1 : 1; });
        $solVol = 0.0;
        $mb = array_sum($sol) / count($sol);
        foreach ($sol as $x) {
            $solVol += ($x - $mb) * ($x - $mb);
        }
        return array('updated' => $s['updated'], 'rows' => $out, 'median_beta' => Snapshot::median($betas), 'median_corr' => Snapshot::median($corrs),
            'tight' => count(array_filter($corrs, function ($c) { return $c >= 0.7; })), 'loose' => count($lo), 'high' => array_slice($hi, 0, 10), 'low_corr' => array_slice($lo, 0, 10),
            'sectors' => $sec, 'sol_r7' => $solR7, 'sol_vol_day' => sqrt($solVol / (count($sol) - 1)) * sqrt(6));
    }

    private static function returns($pts)
    {
        $out = array();
        for ($i = 1; $i < count($pts); $i++) {
            if ($pts[$i - 1] > 0 && $pts[$i] > 0) {
                $out[] = log($pts[$i] / $pts[$i - 1]);
            }
        }
        return $out;
    }

    // ------------------------------------------------------------------ road to ATH

    public static function drawdowns()
    {
        $u = self::universe();
        if (!$u) {
            return null;
        }
        list($s, $rows) = $u;
        $out = array();
        $buckets = array(
            'a' => array('label' => 'Within 25% of the high', 'n' => 0, 'mcap' => 0.0),
            'b' => array('label' => '25 to 50% below', 'n' => 0, 'mcap' => 0.0),
            'c' => array('label' => '50 to 75% below', 'n' => 0, 'mcap' => 0.0),
            'd' => array('label' => '75 to 90% below', 'n' => 0, 'mcap' => 0.0),
            'e' => array('label' => 'More than 90% below', 'n' => 0, 'mcap' => 0.0),
        );
        $bySec = array();
        $recent = 0;
        foreach ($rows as $r) {
            if ($r['ath_chg'] === null || $r['mcap'] < 1e6) {
                continue;
            }
            $dd = $r['ath_chg'] / 100;
            $k = $dd > -0.25 ? 'a' : ($dd > -0.5 ? 'b' : ($dd > -0.75 ? 'c' : ($dd > -0.9 ? 'd' : 'e')));
            $buckets[$k]['n']++;
            $buckets[$k]['mcap'] += $r['mcap'];
            $sec = self::sector($s, $r['sector']);
            $bySec[$r['sector']][] = $dd;
            if (!empty($r['ath_date']) && $r['ath_date'] > time() - 30 * 86400) {
                $recent++;
            }
            $out[] = array('id' => $r['id'], 'symbol' => $r['symbol'], 'name' => $r['name'], 'image' => $r['image'], 'sector' => $r['sector'], 'sector_name' => $sec['name'], 'color' => $sec['color'],
                'mcap' => $r['mcap'], 'dd' => $dd, 'need' => $dd > -0.9999 ? 1 / (1 + $dd) - 1 : null, 'ath' => isset($r['ath']) ? $r['ath'] : null, 'ath_date' => isset($r['ath_date']) ? $r['ath_date'] : null);
        }
        $sec = array();
        foreach ($bySec as $k => $xs) {
            $sx = self::sector($s, $k);
            $sec[] = array('name' => $sx['name'], 'color' => $sx['color'], 'n' => count($xs), 'median' => Snapshot::median($xs));
        }
        usort($sec, function ($a, $b) { return $b['median'] < $a['median'] ? -1 : 1; });
        $big = array_values(array_filter($out, function ($x) { return $x['mcap'] >= 5e6; }));
        $near = $big;
        usort($near, function ($a, $b) { return $b['dd'] < $a['dd'] ? -1 : 1; });
        $deep = array_reverse($near);
        $dds = array_map(function ($x) { return $x['dd']; }, $out);
        $mcW = 0.0;
        $mcT = 0.0;
        foreach ($out as $x) {
            $mcW += $x['mcap'] * $x['dd'];
            $mcT += $x['mcap'];
        }
        return array('updated' => $s['updated'], 'tokens' => count($out), 'median' => Snapshot::median($dds), 'weighted' => $mcT > 0 ? $mcW / $mcT : null,
            'recent_ath' => $recent, 'buckets' => $buckets, 'sectors' => $sec, 'near' => array_slice($near, 0, 12), 'deep' => array_slice($deep, 0, 12),
            'sol' => $s['sol']);
    }

    // ------------------------------------------------------------------ holder growth

    /**
     * Holder count change over 7 and 30 days for the 40 largest Solana tokens, against their price change.
     * Holders up while the price falls reads as accumulation; holders down while the price rises as distribution.
     */
    public static function holderGrowth()
    {
        return Cache::remember('holdergrowth_v1', 43200, function () {
            return Research::buildHolderGrowth();
        });
    }

    public static function buildHolderGrowth()
    {
        $u = self::universe();
        if (!$u) {
            throw new ApiError('Universe not ready', 0);
        }
        list($s, $rows) = $u;
        $addr = CoinIndex::solAddresses();
        $pick = array();
        foreach ($rows as $r) {
            if (isset($addr[$r['id']]) && count($pick) < 40) {
                $pick[$r['id']] = $r + array('mint' => $addr[$r['id']]);
            }
        }
        $reqs = array();
        foreach ($pick as $id => $r) {
            $reqs[$id] = array('/onchain/networks/solana/tokens/' . $r['mint'] . '/holders_chart', array('days' => 30));
        }
        $out = array();
        foreach (CoinGecko::instance()->many($reqs, 8) as $id => $res) {
            if (!$res['ok'] || empty($res['data']['data']['attributes']['token_holders_list'])) {
                continue;
            }
            $list = $res['data']['data']['attributes']['token_holders_list'];
            $pts = array();
            foreach ($list as $p) {
                $pts[] = array(strtotime($p[0]), (int) $p[1]);
            }
            if (count($pts) < 5) {
                continue;
            }
            $last = end($pts);
            $first = $pts[0];
            $wk = null;
            foreach ($pts as $p) {
                if ($p[0] <= $last[0] - 7 * 86400) {
                    $wk = $p;
                }
            }
            $r = $pick[$id];
            $sec = self::sector($s, $r['sector']);
            $g30 = $first[1] > 0 ? $last[1] / $first[1] - 1 : null;
            $g7 = $wk && $wk[1] > 0 ? $last[1] / $wk[1] - 1 : null;
            $p30 = $r['ch30'] === null ? null : $r['ch30'] / 100;
            $quad = $g30 === null || $p30 === null ? null : ($g30 >= 0 ? ($p30 >= 0 ? 'momentum' : 'accumulation') : ($p30 >= 0 ? 'distribution' : 'exit'));
            $out[] = array('id' => $id, 'symbol' => $r['symbol'], 'name' => $r['name'], 'image' => $r['image'], 'sector_name' => $sec['name'], 'color' => $sec['color'], 'mcap' => $r['mcap'],
                'holders' => $last[1], 'g7' => $g7, 'g30' => $g30, 'p7' => $r['ch7'] === null ? null : $r['ch7'] / 100, 'p30' => $p30, 'quad' => $quad,
                'days' => round(($last[0] - $first[0]) / 86400), 'series' => array_map(function ($p) { return array($p[0], $p[1]); }, $pts));
        }
        if (!$out) {
            throw new ApiError('No holder history', 0);
        }
        usort($out, function ($a, $b) { return $b['g30'] < $a['g30'] ? -1 : 1; });
        $q = array('accumulation' => 0, 'momentum' => 0, 'distribution' => 0, 'exit' => 0);
        $g = array();
        foreach ($out as $x) {
            if ($x['quad']) {
                $q[$x['quad']]++;
            }
            if ($x['g30'] !== null) {
                $g[] = $x['g30'];
            }
        }
        Snapshot::put('holdergrowth', array('median_g30' => Snapshot::median($g), 'q' => $q));
        return array('updated' => time(), 'rows' => $out, 'quads' => $q, 'median_g30' => Snapshot::median($g));
    }

    // ------------------------------------------------------------------ screener

    /** One row per token with every metric Aftermint has for it. */
    public static function screener()
    {
        $u = self::universe();
        if (!$u) {
            return null;
        }
        list($s, $rows) = $u;
        $beta = array();
        $risk = self::risk();
        if ($risk) {
            foreach ($risk['rows'] as $x) {
                $beta[$x['id']] = $x['beta'];
            }
        }
        $top10 = array();
        $h = Cache::read('holders_v1');
        if ($h) {
            foreach ($h['v']['rows'] as $x) {
                $top10[$x['id']] = $x['top10'];
            }
        }
        $oi = array();
        $p = Cache::read('perps_v1');
        if ($p) {
            foreach ($p['v']['coins'] as $x) {
                $oi[$x['id']] = $x['oi'];
            }
        }
        $sol30 = isset($s['sol']['ch30']) && $s['sol']['ch30'] !== null ? $s['sol']['ch30'] / 100 : null;
        $out = array();
        foreach ($rows as $r) {
            $cap = $r['max'] ? $r['max'] : $r['total'];
            $sec = self::sector($s, $r['sector']);
            $out[] = array(
                'id' => $r['id'], 'symbol' => $r['symbol'], 'name' => $r['name'], 'image' => $r['image'], 'sector' => $sec['name'], 'color' => $sec['color'],
                'price' => $r['price'], 'mcap' => round($r['mcap']), 'fdv' => $r['fdv'] ? round($r['fdv']) : null, 'vol' => round($r['vol']),
                'ch24' => $r['ch24'] === null ? null : round($r['ch24'] / 100, 4), 'ch7' => $r['ch7'] === null ? null : round($r['ch7'] / 100, 4), 'ch30' => $r['ch30'] === null ? null : round($r['ch30'] / 100, 4),
                'vs_sol30' => $r['ch30'] !== null && $sol30 !== null ? round((1 + $r['ch30'] / 100) / (1 + $sol30) - 1, 4) : null,
                'float' => $r['circ'] && $cap ? round(min(1, $r['circ'] / $cap), 4) : null,
                'turnover' => $r['mcap'] > 0 ? round($r['vol'] / $r['mcap'], 4) : null,
                'ath' => $r['ath_chg'] === null ? null : round($r['ath_chg'] / 100, 4),
                'beta' => isset($beta[$r['id']]) ? round($beta[$r['id']], 2) : null,
                'top10' => isset($top10[$r['id']]) ? round($top10[$r['id']], 4) : null,
                'oi' => isset($oi[$r['id']]) ? round($oi[$r['id']]) : null,
            );
        }
        return array('updated' => $s['updated'], 'rows' => $out, 'sectors' => array_values(array_unique(array_map(function ($x) { return $x['sector']; }, $out))), 'sol30' => $sol30);
    }

    // ------------------------------------------------------------------ heatmap (squarified treemap)

    /** Rectangles for a treemap: items array(key, value) laid out inside x, y, w, h. */
    public static function treemap($items, $x, $y, $w, $h)
    {
        $items = array_values(array_filter($items, function ($i) { return $i['value'] > 0; }));
        usort($items, function ($a, $b) { return $b['value'] < $a['value'] ? -1 : 1; });
        $total = 0.0;
        foreach ($items as $i) {
            $total += $i['value'];
        }
        if ($total <= 0) {
            return array();
        }
        $scale = $w * $h / $total;
        foreach ($items as &$i) {
            $i['area'] = $i['value'] * $scale;
        }
        unset($i);
        $out = array();
        $row = array();
        $rect = array($x, $y, $w, $h);
        $worst = function ($row, $side) {
            $sum = 0.0;
            $mx = 0.0;
            $mn = INF;
            foreach ($row as $r) {
                $sum += $r['area'];
                $mx = max($mx, $r['area']);
                $mn = min($mn, $r['area']);
            }
            if ($sum <= 0 || $mn <= 0) {
                return INF;
            }
            $s2 = $side * $side;
            return max($s2 * $mx / ($sum * $sum), ($sum * $sum) / ($s2 * $mn));
        };
        $layout = function ($row, &$rect) use (&$out) {
            $sum = 0.0;
            foreach ($row as $r) {
                $sum += $r['area'];
            }
            list($rx, $ry, $rw, $rh) = $rect;
            if ($rw >= $rh) {
                $cw = $rh > 0 ? $sum / $rh : 0;
                $cy = $ry;
                foreach ($row as $r) {
                    $hh = $cw > 0 ? $r['area'] / $cw : 0;
                    $out[] = $r + array('x' => $rx, 'y' => $cy, 'w' => $cw, 'h' => $hh);
                    $cy += $hh;
                }
                $rect = array($rx + $cw, $ry, $rw - $cw, $rh);
            } else {
                $ch = $rw > 0 ? $sum / $rw : 0;
                $cx = $rx;
                foreach ($row as $r) {
                    $ww = $ch > 0 ? $r['area'] / $ch : 0;
                    $out[] = $r + array('x' => $cx, 'y' => $ry, 'w' => $ww, 'h' => $ch);
                    $cx += $ww;
                }
                $rect = array($rx, $ry + $ch, $rw, $rh - $ch);
            }
        };
        foreach ($items as $it) {
            $side = min($rect[2], $rect[3]);
            $test = array_merge($row, array($it));
            if (!$row || $worst($test, $side) <= $worst($row, $side)) {
                $row = $test;
            } else {
                $layout($row, $rect);
                $row = array($it);
            }
        }
        if ($row) {
            $layout($row, $rect);
        }
        return $out;
    }

    /** Heatmap data: sectors sized by market cap, the largest tokens inside, and the rest grouped as "others". */
    public static function heatmap()
    {
        $u = self::universe();
        if (!$u) {
            return null;
        }
        list($s, $rows) = $u;
        $groups = array();
        foreach ($rows as $i => $r) {
            $groups[$r['sector']][] = $r;
        }
        return array('updated' => $s['updated'], 'groups' => $groups, 'sectors' => $s['sectors'], 'sol' => $s['sol'], 'mcap' => $s['mcap'], 'coins' => $s['coins']);
    }
}
