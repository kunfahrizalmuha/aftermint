<?php

/**
 * Supply overhang: how much of each Solana token's supply is not circulating yet. Float = circulating supply /
 * max supply (or total supply when there is no max). Locked value = fully diluted valuation minus market cap, at
 * today's price. From the sector universe (Coingecko /coins/markets), no extra calls.
 */
class Supply
{
    /** Cached for 10 minutes, and rebuilt when the sector universe changes. */
    public static function data()
    {
        $s = Sectors::cached();
        if (!$s) {
            return null;
        }
        $hit = Cache::get('supply_v1', 600);
        if (is_array($hit) && isset($hit['updated']) && $hit['updated'] == $s['updated']) {
            return $hit;
        }
        $v = self::build();
        if ($v) {
            Cache::put('supply_v1', $v);
        }
        return $v;
    }

    public static function build()
    {
        $s = Sectors::cached();
        if (!$s || empty($s['rows'])) {
            return null;
        }
        $rows = array();
        $mcapAll = 0.0;
        $fdvAll = 0.0;
        $noMax = 0;
        $buckets = array(
            'b1' => array('label' => 'Under 25% circulating', 'n' => 0, 'mcap' => 0.0, 'locked' => 0.0),
            'b2' => array('label' => '25 to 50%', 'n' => 0, 'mcap' => 0.0, 'locked' => 0.0),
            'b3' => array('label' => '50 to 75%', 'n' => 0, 'mcap' => 0.0, 'locked' => 0.0),
            'b4' => array('label' => '75 to 99%', 'n' => 0, 'mcap' => 0.0, 'locked' => 0.0),
            'b5' => array('label' => 'Fully circulating', 'n' => 0, 'mcap' => 0.0, 'locked' => 0.0),
        );
        $bySec = array();
        foreach ($s['rows'] as $r) {
            $cap = $r['max'] ? $r['max'] : $r['total'];
            if (!$r['circ'] || !$cap || $r['mcap'] <= 0) {
                continue;
            }
            $float = min(1, $r['circ'] / $cap);
            $fdv = $r['fdv'] ? max($r['fdv'], $r['mcap']) : $r['mcap'] / max($float, 1e-9);
            $locked = max(0, $fdv - $r['mcap']);
            if (!$r['max']) {
                $noMax++;
            }
            $mcapAll += $r['mcap'];
            $fdvAll += $fdv;
            $b = $float >= 0.99 ? 'b5' : ($float >= 0.75 ? 'b4' : ($float >= 0.5 ? 'b3' : ($float >= 0.25 ? 'b2' : 'b1')));
            $buckets[$b]['n']++;
            $buckets[$b]['mcap'] += $r['mcap'];
            $buckets[$b]['locked'] += $locked;
            $k = $r['sector'];
            if (!isset($bySec[$k])) {
                $bySec[$k] = array('key' => $k, 'name' => isset($s['sectors'][$k]) ? $s['sectors'][$k]['name'] : $k, 'color' => isset($s['sectors'][$k]) ? $s['sectors'][$k]['color'] : 'var(--dead)', 'n' => 0, 'mcap' => 0.0, 'fdv' => 0.0);
            }
            $bySec[$k]['n']++;
            $bySec[$k]['mcap'] += $r['mcap'];
            $bySec[$k]['fdv'] += $fdv;
            $rows[] = array('id' => $r['id'], 'symbol' => $r['symbol'], 'name' => $r['name'], 'image' => $r['image'], 'sector' => $r['sector'],
                'mcap' => $r['mcap'], 'fdv' => $fdv, 'locked' => $locked, 'float' => $float, 'capped' => (bool) $r['max'],
                'ch30' => $r['ch30'] === null ? null : $r['ch30'] / 100);
        }
        if (!$rows) {
            return null;
        }
        foreach ($bySec as &$x) {
            $x['float'] = $x['fdv'] > 0 ? $x['mcap'] / $x['fdv'] : null;
            $x['locked'] = $x['fdv'] - $x['mcap'];
        }
        unset($x);
        uasort($bySec, function ($a, $b) {
            return $b['locked'] < $a['locked'] ? -1 : 1;
        });

        $byLocked = $rows;
        usort($byLocked, function ($a, $b) {
            return $b['locked'] < $a['locked'] ? -1 : ($b['locked'] > $a['locked'] ? 1 : 0);
        });
        $lowFloat = array_values(array_filter($rows, function ($r) {
            return $r['mcap'] >= 10e6 && $r['float'] < 0.99;
        }));
        usort($lowFloat, function ($a, $b) {
            return $a['float'] < $b['float'] ? -1 : ($a['float'] > $b['float'] ? 1 : 0);
        });
        // Do low-float tokens trade worse? Median 30 day change by float bucket (tokens with $10M+ market cap).
        $perf = array();
        foreach (array('low' => array(0, 0.5), 'mid' => array(0.5, 0.99), 'full' => array(0.99, 2)) as $k => $rng) {
            $xs = array();
            foreach ($rows as $r) {
                if ($r['mcap'] >= 10e6 && $r['ch30'] !== null && $r['float'] >= $rng[0] && $r['float'] < $rng[1]) {
                    $xs[] = $r['ch30'];
                }
            }
            $perf[$k] = array('n' => count($xs), 'median_ch30' => Snapshot::median($xs));
        }

        $out = array(
            'updated' => $s['updated'],
            'tokens' => count($rows),
            'mcap' => $mcapAll,
            'fdv' => $fdvAll,
            'locked' => $fdvAll - $mcapAll,
            'float' => $fdvAll > 0 ? $mcapAll / $fdvAll : null,
            'no_max' => $noMax,
            'buckets' => $buckets,
            'sectors' => array_values($bySec),
            'top_locked' => array_slice($byLocked, 0, 12),
            'low_float' => array_slice($lowFloat, 0, 12),
            'perf' => $perf,
        );
        Snapshot::put('supply', array('locked' => round($out['locked']), 'float' => $out['float'], 'tokens' => $out['tokens']));
        $out['note'] = self::note($out);
        return $out;
    }

    private static function note($d)
    {
        $p = array();
        $p[] = 'The ' . fmt_int($d['tokens']) . ' Solana tokens tracked are worth ' . fmt_usd($d['mcap']) . ' at today\'s prices, but ' . fmt_usd($d['fdv'])
            . ' if every token that can exist were circulating. ' . fmt_usd($d['locked']) . ', or ' . fmt_pct(1 - $d['float']) . ' of fully diluted value, is still to come.';
        if ($d['top_locked']) {
            $t = $d['top_locked'][0];
            $p[] = 'The biggest overhang is ' . $t['symbol'] . ': ' . fmt_usd($t['locked']) . ' not yet circulating, with ' . fmt_pct($t['float']) . ' of its supply out.';
        }
        $l = $d['perf']['low'];
        $f = $d['perf']['full'];
        if ($l['n'] >= 5 && $f['n'] >= 5 && $l['median_ch30'] !== null && $f['median_ch30'] !== null) {
            $p[] = 'Over 30 days, the median token with less than half its supply out moved ' . Season::chg($l['median_ch30']) . ', against ' . Season::chg($f['median_ch30']) . ' for fully circulating tokens ($10M+ market cap, ' . $l['n'] . ' and ' . $f['n'] . ' tokens).';
        }
        return $p;
    }
}
