<?php

/**
 * Solana Season Index: of the 50 largest tokens whose home chain is Solana (SOL, stablecoins and staking tokens
 * left out), the share that beat SOL over the last 7, 30 and 200 days. 75 or more: token season. 25 or less:
 * SOL season. Built from the sector universe (Coingecko /coins/markets), no extra calls.
 */
class Season
{
    const N = 50;

    /** Cached for 10 minutes, and rebuilt when the sector universe changes. */
    public static function data()
    {
        $s = Sectors::cached();
        if (!$s) {
            return null;
        }
        $hit = Cache::get('season_v1', 600);
        if (is_array($hit) && isset($hit['updated']) && $hit['updated'] == $s['updated']) {
            return $hit;
        }
        $v = self::build();
        if ($v) {
            Cache::put('season_v1', $v);
        }
        return $v;
    }

    public static function build()
    {
        $s = Sectors::cached();
        if (!$s || empty($s['rows']) || empty($s['sol'])) {
            return null;
        }
        $sol = $s['sol'];
        $rows = $s['rows'];
        usort($rows, function ($a, $b) {
            return $b['mcap'] < $a['mcap'] ? -1 : ($b['mcap'] > $a['mcap'] ? 1 : 0);
        });
        $top = array_slice($rows, 0, self::N);

        $win = array();
        foreach (array('ch7' => 7, 'ch30' => 30, 'ch200' => 200) as $f => $days) {
            if (!isset($sol[$f]) || $sol[$f] === null) {
                $win[$days] = null;
                continue;
            }
            $n = 0;
            $beat = 0;
            $rel = array();
            foreach ($top as $r) {
                if (!isset($r[$f]) || $r[$f] === null) {
                    continue;
                }
                $n++;
                $x = (1 + $r[$f] / 100) / (1 + $sol[$f] / 100) - 1;
                $rel[] = $x;
                if ($x > 0) {
                    $beat++;
                }
            }
            $win[$days] = $n ? array('index' => (int) round($beat / $n * 100), 'beat' => $beat, 'n' => $n, 'sol' => $sol[$f] / 100,
                'median_rel' => Snapshot::median($rel), 'label' => self::label($beat / $n * 100)) : null;
        }

        // Relative performance against SOL over 30 days, every token in the top 50.
        $rel30 = array();
        foreach ($top as $r) {
            if ($r['ch30'] === null || $sol['ch30'] === null) {
                continue;
            }
            $rel30[] = array('id' => $r['id'], 'symbol' => $r['symbol'], 'name' => $r['name'], 'image' => $r['image'], 'sector' => $r['sector'],
                'mcap' => $r['mcap'], 'ch30' => $r['ch30'] / 100, 'rel' => (1 + $r['ch30'] / 100) / (1 + $sol['ch30'] / 100) - 1,
                'ch7' => $r['ch7'] === null ? null : $r['ch7'] / 100, 'ath' => $r['ath_chg'] === null ? null : $r['ath_chg'] / 100);
        }
        usort($rel30, function ($a, $b) {
            return $b['rel'] < $a['rel'] ? -1 : ($b['rel'] > $a['rel'] ? 1 : 0);
        });

        // By sector, among the top 50.
        $bySec = array();
        foreach ($rel30 as $r) {
            $k = $r['sector'];
            if (!isset($bySec[$k])) {
                $bySec[$k] = array('key' => $k, 'name' => isset($s['sectors'][$k]) ? $s['sectors'][$k]['name'] : $k, 'color' => isset($s['sectors'][$k]) ? $s['sectors'][$k]['color'] : 'var(--dead)', 'n' => 0, 'beat' => 0);
            }
            $bySec[$k]['n']++;
            if ($r['rel'] > 0) {
                $bySec[$k]['beat']++;
            }
        }
        uasort($bySec, function ($a, $b) {
            return $b['n'] - $a['n'];
        });

        // Equal-weight basket of the top 50 against SOL over 7 days, from the 4 hour sparklines.
        $series = array();
        $count = 0;
        $len = 0;
        foreach ($top as $r) {
            if (!empty($r['spark']) && count($r['spark']) >= 40 && $r['spark'][0] > 0) {
                $len = $len ? min($len, count($r['spark'])) : count($r['spark']);
            }
        }
        $basket = array();
        if ($len && !empty($sol['spark']) && count($sol['spark']) >= $len) {
            $sum = array_fill(0, $len, 0.0);
            foreach ($top as $r) {
                if (empty($r['spark']) || count($r['spark']) < $len || $r['spark'][0] <= 0) {
                    continue;
                }
                $count++;
                for ($i = 0; $i < $len; $i++) {
                    $sum[$i] += $r['spark'][$i] / $r['spark'][0] * 100;
                }
            }
            $t0 = $s['updated'] - 7 * 86400;
            $step = 7 * 86400 / max(1, $len - 1);
            for ($i = 0; $i < $len; $i++) {
                $basket[] = array((int) round($t0 + $i * $step), round($sum[$i] / max(1, $count), 2), round($sol['spark'][$i] / $sol['spark'][0] * 100, 2));
            }
        }

        $out = array(
            'updated' => $s['updated'],
            'n' => count($top),
            'sol' => array('price' => $sol['price'], 'ch7' => $sol['ch7'] / 100, 'ch30' => $sol['ch30'] / 100, 'ch200' => $sol['ch200'] === null ? null : $sol['ch200'] / 100),
            'windows' => $win,
            'ranking' => $rel30,
            'sectors' => array_values($bySec),
            'basket' => $basket,
            'basket_n' => $count,
        );
        $today = array('i7' => $win[7] ? $win[7]['index'] : null, 'i30' => $win[30] ? $win[30]['index'] : null, 'i200' => $win[200] ? $win[200]['index'] : null);
        Snapshot::put('season', $today);
        $out['history'] = Snapshot::history('season');
        $out['note'] = self::note($out);
        return $out;
    }

    public static function label($i)
    {
        if ($i >= 75) {
            return 'Token season';
        }
        if ($i <= 25) {
            return 'SOL season';
        }
        return 'No clear season';
    }

    private static function note($d)
    {
        $w = $d['windows'][30];
        if (!$w) {
            return array();
        }
        $p = array();
        $p[] = $w['beat'] . ' of the ' . $w['n'] . ' largest Solana tokens beat SOL over the last 30 days, a season index of ' . $w['index'] . ': ' . strtolower($w['label']) . '. '
            . 'SOL itself is ' . self::chg($d['sol']['ch30']) . ' over the month.';
        if ($d['windows'][7]) {
            $w7 = $d['windows'][7];
            $p[] = 'Over 7 days the index reads ' . $w7['index'] . ' (' . $w7['beat'] . ' of ' . $w7['n'] . '), ' . ($w7['index'] > $w['index'] ? 'stronger than the month, so tokens are catching up with SOL lately.' : ($w7['index'] < $w['index'] ? 'weaker than the month, so SOL has held up better lately.' : 'the same as the month.'));
        }
        if ($d['ranking']) {
            $best = $d['ranking'][0];
            $worst = $d['ranking'][count($d['ranking']) - 1];
            $p[] = 'Best against SOL: ' . $best['symbol'] . ', ' . self::chg($best['rel']) . ' relative to SOL. Worst: ' . $worst['symbol'] . ', ' . self::chg($worst['rel']) . '.';
        }
        return $p;
    }

    public static function chg($x)
    {
        if ($x === null) {
            return 'flat';
        }
        $v = round(abs($x) * 100);
        return ($x >= 0 ? 'up ' : 'down ') . ($v < 1 ? 'less than 1' : $v) . '%';
    }
}
