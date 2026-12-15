<?php
// Survival statistics over the census.
//
// Lifespan L = last trade time minus launch time. A token is an "event" (dead) once it has gone 24 hours
// without a trade; tokens still trading are censored at their latest trade. The survival curve S(t) is a
// Kaplan-Meier estimate on a log-spaced time grid. Because every token is observed at 72 hours or older,
// S(t) for t up to 48 hours is an exact share; beyond that the estimator accounts for censoring.

class Stats
{
    const MIN_AT_RISK = 10;

    private static $grid = null;

    public static function grid()
    {
        if (self::$grid !== null) {
            return self::$grid;
        }
        $pts = array();
        for ($t = 10.0; $t <= 31 * 86400; $t *= 1.12) {
            $pts[] = (int) round($t);
        }
        foreach (array(60, 120, 300, 600, 900, 1800, 3600, 7200, 10800, 21600, 43200, 86400, 172800, 259200, 345600, 432000, 518400, 604800, 1209600, 2592000) as $c) {
            $pts[] = $c;
        }
        $pts = array_values(array_unique($pts));
        sort($pts);
        return self::$grid = $pts;
    }

    private static function binOf($L)
    {
        $g = self::grid();
        $lo = 0;
        $hi = count($g);
        while ($lo < $hi) {
            $mid = ($lo + $hi) >> 1;
            if ($g[$mid] >= $L) {
                $hi = $mid;
            } else {
                $lo = $mid + 1;
            }
        }
        return $lo; // count($g) means beyond the grid
    }

    private static function acc()
    {
        $nb = count(self::grid()) + 1;
        return array(
            'n' => 0, 'd' => array_fill(0, $nb, 0), 'c' => array_fill(0, $nb, 0),
            'grad' => 0, 'alive' => 0, 'meaningful' => 0, 'gradTimes' => array(),
            'sampledChecked' => 0, 'revived' => 0, 'p25' => 0, 'p50' => 0, 'p75' => 0,
        );
    }

    private static function add(&$a, $L, $dead, $row)
    {
        $a['n']++;
        $b = self::binOf($L);
        if ($dead) {
            $a['d'][$b]++;
        } else {
            $a['c'][$b]++;
            $a['alive']++;
            if ($row['vol24'] !== null && (float) $row['vol24'] >= 1000) {
                $a['meaningful']++;
            }
        }
        if (isset($row['reserve3']) && $row['reserve3'] !== null && (float) $row['reserve3'] >= 1000) {
            $a['liquid'] = (isset($a['liquid']) ? $a['liquid'] : 0) + 1;
        }
        $pct = (int) $row['graduated'] === 1 ? 100.0 : ($row['grad_pct'] === null ? 0.0 : (float) $row['grad_pct']);
        if ($pct >= 25) {
            $a['p25']++;
        }
        if ($pct >= 50) {
            $a['p50']++;
        }
        if ($pct >= 75) {
            $a['p75']++;
        }
        if ((int) $row['graduated'] === 1) {
            $a['grad']++;
            if ($row['grad_ts'] !== null && (int) $row['grad_ts'] >= (int) $row['created_ts']) {
                $a['gradTimes'][] = (int) $row['grad_ts'] - (int) $row['created_ts'];
            }
        }
        if ((int) $row['sampled'] === 1 && (int) $row['checks'] > 0) {
            $a['sampledChecked']++;
            if ((int) $row['revived'] === 1) {
                $a['revived']++;
            }
        }
    }

    /** Kaplan-Meier curve: list of [t_seconds, S, at_risk]. Stops when fewer than MIN_AT_RISK remain. */
    public static function curve($a)
    {
        $g = self::grid();
        $atRisk = $a['n'];
        $S = 1.0;
        $out = array(array(0, 1.0, $atRisk));
        if ($atRisk === 0) {
            return $out;
        }
        foreach ($g as $k => $t) {
            if ($atRisk > 0) {
                $S *= (1 - $a['d'][$k] / $atRisk);
            }
            $atRisk -= $a['d'][$k] + $a['c'][$k];
            $out[] = array($t, round($S, 6), $atRisk);
            // Every census token is watched for at least 72 hours, so up to that age the curve is an exact count
            // and stays valid however few tokens remain. Past it, censoring starts and the curve stops below 10.
            if ($atRisk <= 0 || ($t >= Census::MIN_AGE && $atRisk < self::MIN_AT_RISK)) {
                break;
            }
        }
        return $out;
    }

    /** S(t) from a curve, or null when t is beyond what the data supports. */
    public static function at($curve, $t)
    {
        $val = null;
        foreach ($curve as $p) {
            if ($p[0] <= $t) {
                $val = $p[1];
            } else {
                return $val;
            }
        }
        $last = end($curve);
        if ($last && $last[1] <= 0) {
            return 0.0; // every token had already stopped trading
        }
        if ($last && $last[2] <= 0 && $t <= Census::MIN_AGE) {
            // The last tokens left the sample as "still trading when measured", which happens at 72 hours or
            // later, so they were all still trading at any age up to 72 hours.
            return $last[1];
        }
        return ($last && $last[0] >= $t) ? $val : null;
    }

    /** Median lifespan (seconds), interpolated on a log time scale. */
    public static function median($curve)
    {
        $prev = null;
        foreach ($curve as $p) {
            if ($p[1] <= 0.5) {
                if ($prev === null || $prev[0] <= 0) {
                    return (float) $p[0];
                }
                $s0 = $prev[1];
                $s1 = $p[1];
                $f = $s0 === $s1 ? 1 : ($s0 - 0.5) / ($s0 - $s1);
                return exp(log($prev[0]) + $f * (log($p[0]) - log($prev[0])));
            }
            $prev = $p;
        }
        return null;
    }

    private static function med($arr)
    {
        if (!$arr) {
            return null;
        }
        sort($arr);
        $n = count($arr);
        return $n % 2 ? $arr[($n - 1) / 2] : ($arr[$n / 2 - 1] + $arr[$n / 2]) / 2;
    }

    /** Wilson score interval for a share, as [low, high]. */
    public static function wilson($k, $n, $z = 1.96)
    {
        if ($n <= 0) {
            return array(null, null);
        }
        $p = $k / $n;
        $den = 1 + $z * $z / $n;
        $c = ($p + $z * $z / (2 * $n)) / $den;
        $h = $z * sqrt($p * (1 - $p) / $n + $z * $z / (4 * $n * $n)) / $den;
        return array(max(0, $c - $h), min(1, $c + $h));
    }

    private static function summarize($a, $withCurve = true)
    {
        $curve = self::curve($a);
        $out = array(
            'n' => $a['n'],
            'half_life' => $a['n'] ? self::median($curve) : null,
            's1m' => self::at($curve, 60),
            's5m' => self::at($curve, 300),
            's1h' => self::at($curve, 3600),
            's24h' => self::at($curve, 86400),
            's72h' => self::at($curve, 259200),
            's7d' => self::at($curve, 604800),
            's30d' => self::at($curve, 2592000),
            'grad' => $a['grad'],
            'grad_rate' => $a['n'] ? $a['grad'] / $a['n'] : null,
            'grad_median' => self::med($a['gradTimes']),
            'alive' => $a['alive'],
            'alive_rate' => $a['n'] ? $a['alive'] / $a['n'] : null,
            'meaningful' => $a['meaningful'],
            'meaningful_rate' => $a['n'] ? $a['meaningful'] / $a['n'] : null,
            'liquid' => isset($a['liquid']) ? $a['liquid'] : 0,
            'liquid_rate' => $a['n'] ? (isset($a['liquid']) ? $a['liquid'] : 0) / $a['n'] : null,
            'revival_checked' => $a['sampledChecked'],
            'revived' => $a['revived'],
            'p25' => $a['p25'],
            'p50' => $a['p50'],
            'p75' => $a['p75'],
        );
        // When more than half are still trading at the end of what the data covers, the half-life is a lower
        // bound: "over 3 days", not unknown.
        $last = end($curve);
        $out['half_life_over'] = ($out['half_life'] === null && $a['n'] && $last && $last[1] > 0.5) ? (int) $last[0] : null;
        if ($withCurve) {
            $out['curve'] = $curve;
        }
        return $out;
    }

    /** Recompute every aggregate the pages use and store it in the cache as "board". */
    public static function rebuild()
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');
        $pdo = Db::pdo();
        $cov = $pdo->query('SELECT MIN(start_ts) AS first_ts, MAX(start_ts) AS last_ts, COUNT(*) AS slices, SUM(tokens) AS tokens, SUM(calls) AS calls FROM slices')->fetch();
        if (!$cov || !$cov['slices']) {
            $board = array('generated' => time(), 'empty' => true);
            Cache::put('board', $board);
            return $board;
        }
        $end = (int) $cov['last_ts'] + Census::SLICE;
        $first = (int) $cov['first_ts'];
        // The finding uses the latest complete UTC launch day; fall back to the newest 24 hours.
        $dayStart = (int) (floor($end / 86400) * 86400) - ($end % 86400 === 0 ? 0 : 86400);
        if ($end % 86400 === 0) {
            $dayStart = $end - 86400;
        }
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM slices WHERE start_ts >= ? AND start_ts < ?');
        $cnt->execute(array($dayStart, $dayStart + 86400));
        $dayCount = (int) $cnt->fetchColumn();
        // A statement left mid-result keeps a read snapshot open; the sweep write below would then be
        // refused ("database is locked") whenever the bot or the web app wrote in between.
        $cnt->closeCursor();
        if ($dayCount < 90) {
            $dayStart = $end - 86400;
        }
        $dayEnd = $dayStart + 86400;
        $ranges = array(
            'day' => array($dayStart, $dayEnd),
            'week' => array(max($first, $dayEnd - 7 * 86400), $dayEnd),
            'all' => array((int) $cov['first_ts'], $end),
        );
        // Every UTC day the census touches gets its own range, so any date can be picked on any page.
        for ($d = (int) (floor($first / 86400) * 86400); $d < $end; $d += 86400) {
            $ranges['d:' . gmdate('Y-m-d', $d)] = array($d, $d + 86400);
        }

        $acc = array();
        $hours = array();
        $hoursLp = array();
        $days = array();
        foreach ($ranges as $rk => $r) {
            $acc[$rk] = array('all' => self::acc(), 'lp' => array(), 'theme' => array(), 'grad' => array(0 => self::acc(), 1 => self::acc()));
            $hours[$rk] = array_fill(0, 24, array('n' => 0, 'l5m' => 0, 'l1h' => 0, 'grad' => 0));
            $hoursLp[$rk] = array();
        }

        // Launchpads where most tokens migrate within seconds by configuration; graduation there says
        // nothing about demand, so they stay out of the graduate versus non-graduate comparison.
        $instant = array();
        foreach (Launchpads::all() as $id => $lpInfo) {
            if (!empty($lpInfo['instant_grad'])) {
                $instant[$id] = true;
            }
        }

        $sweeps = self::sweeps($pdo);
        $low = array('all' => self::acc(), 'lp' => array());

        $st = $pdo->query('SELECT lp, created_ts, last_trade_ts, observed_ts, graduated, grad_ts, grad_pct, vol24, theme, sampled, checks, revived, swept, reserve3 FROM tokens');
        $dayFloor = $end - 45 * 86400;
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $created = (int) $row['created_ts'];
            $last = $row['last_trade_ts'] === null ? null : (int) $row['last_trade_ts'];
            $obs = (int) $row['observed_ts'];
            $L = $last === null ? 0 : max(0, $last - $created);
            $dead = Census::isDead($last, $obs);
            $lp = (int) $row['lp'];
            $th = (int) $row['theme'];
            $hr = (int) gmdate('G', $created);
            $g = (int) $row['graduated'] === 1 ? 1 : 0;
            // Lower bound: a token whose last trade came in a batch may have died any time before it.
            $sw = (int) $row['swept'] === 1;
            self::add($low['all'], $sw ? 0 : $L, $sw ? true : $dead, $row);
            if (!isset($low['lp'][$lp])) {
                $low['lp'][$lp] = self::acc();
            }
            self::add($low['lp'][$lp], $sw ? 0 : $L, $sw ? true : $dead, $row);
            foreach ($ranges as $rk => $r) {
                if ($created < $r[0] || $created >= $r[1]) {
                    continue;
                }
                self::add($acc[$rk]['all'], $L, $dead, $row);
                if (!isset($acc[$rk]['lp'][$lp])) {
                    $acc[$rk]['lp'][$lp] = self::acc();
                }
                self::add($acc[$rk]['lp'][$lp], $L, $dead, $row);
                if (!isset($acc[$rk]['theme'][$th])) {
                    $acc[$rk]['theme'][$th] = self::acc();
                }
                self::add($acc[$rk]['theme'][$th], $L, $dead, $row);
                if (!isset($instant[$lp])) {
                    self::add($acc[$rk]['grad'][$g], $L, $dead, $row);
                }
                $h = &$hours[$rk][$hr];
                $h['n']++;
                if ($L > 300) {
                    $h['l5m']++;
                }
                if ($L > 3600) {
                    $h['l1h']++;
                }
                $h['grad'] += $g;
                unset($h);
                if (!isset($hoursLp[$rk][$lp])) {
                    $hoursLp[$rk][$lp] = array_fill(0, 24, array('n' => 0, 'l5m' => 0, 'l1h' => 0, 'grad' => 0));
                }
                $hoursLp[$rk][$lp][$hr]['n']++;
                if ($L > 300) {
                    $hoursLp[$rk][$lp][$hr]['l5m']++;
                }
                if ($L > 3600) {
                    $hoursLp[$rk][$lp][$hr]['l1h']++;
                }
                $hoursLp[$rk][$lp][$hr]['grad'] += $g;
            }
            if ($created >= $dayFloor) {
                $dk = gmdate('Y-m-d', $created);
                if (!isset($days[$dk])) {
                    $days[$dk] = array('all' => self::acc(), 'lp' => array());
                }
                self::add($days[$dk]['all'], $L, $dead, $row);
                if (!isset($days[$dk]['lp'][$lp])) {
                    $days[$dk]['lp'][$lp] = self::acc();
                }
                self::add($days[$dk]['lp'][$lp], $L, $dead, $row);
            }
        }

        $board = array(
            'generated' => time(),
            'coverage' => array(
                'first_ts' => (int) $cov['first_ts'],
                'end_ts' => $end,
                'slices' => (int) $cov['slices'],
                'tokens' => (int) $cov['tokens'],
                'calls' => (int) $cov['calls'],
            ),
            'ranges' => array(),
            'daily' => array(),
        );

        $slicesIn = $pdo->prepare('SELECT COUNT(*) FROM slices WHERE start_ts >= ? AND start_ts < ?');
        foreach ($ranges as $rk => $r) {
            $slicesIn->execute(array($r[0], $r[1]));
            $have = (int) $slicesIn->fetchColumn();
            $slicesIn->closeCursor();
            $lpOut = array();
            foreach ($acc[$rk]['lp'] as $id => $a) {
                $s = self::summarize($a);
                $s['id'] = $id;
                $lpOut[$id] = $s;
            }
            uasort($lpOut, function ($x, $y) {
                return $y['n'] - $x['n'];
            });
            $thOut = array();
            foreach ($acc[$rk]['theme'] as $id => $a) {
                $s = self::summarize($a, true);
                $s['id'] = $id;
                $thOut[$id] = $s;
            }
            uasort($thOut, function ($x, $y) {
                return $y['n'] - $x['n'];
            });
            $built = array(
                'from' => $r[0],
                'to' => $r[1],
                'slices' => $have,
                'slices_expected' => (int) (($r[1] - $r[0]) / Census::SLICE),
                'all' => self::summarize($acc[$rk]['all']),
                'lp' => $lpOut,
                'theme' => $thOut,
                'grad' => array(
                    'yes' => self::summarize($acc[$rk]['grad'][1]),
                    'no' => self::summarize($acc[$rk]['grad'][0]),
                ),
                'hours' => $hours[$rk],
                'hours_lp' => $hoursLp[$rk],
                'survivors' => $rk === 'all' ? array() : self::survivors($r[0], $r[1]),
            );
            if (substr($rk, 0, 2) === 'd:') {
                $date = substr($rk, 2);
                Cache::put('board_day_' . $date, $built);
                $board['days'][$date] = array('date' => $date, 'slices' => $have, 'n' => $built['all']['n'], 'half_life' => $built['all']['half_life']);
            } else {
                $board['ranges'][$rk] = $built;
            }
        }
        if (!empty($board['days'])) {
            ksort($board['days']);
        }

        $lowHl = array('all' => null, 'lp' => array());
        $c = self::curve($low['all']);
        $lowHl['all'] = $low['all']['n'] ? self::median($c) : null;
        foreach ($low['lp'] as $id => $a) {
            $lowHl['lp'][$id] = $a['n'] ? self::median(self::curve($a)) : null;
        }
        $sweeps['half_life_low'] = $lowHl;
        $board['sweeps'] = $sweeps;

        ksort($days);
        foreach ($days as $dk => $d) {
            $lpOut = array();
            foreach ($d['lp'] as $id => $a) {
                $s = self::summarize($a, false);
                $s['id'] = $id;
                $lpOut[$id] = $s;
            }
            $all = self::summarize($d['all'], false);
            $dayStart = strtotime($dk . ' 00:00:00 UTC');
            $slicesIn->execute(array($dayStart, $dayStart + 86400));
            $all['slices'] = (int) $slicesIn->fetchColumn();
            $slicesIn->closeCursor();
            $board['daily'][$dk] = array('all' => $all, 'lp' => $lpOut);
        }

        Cache::put('board', $board);
        return $board;
    }

    /**
     * Finds batch trades: ten-minute windows in which far more tokens of one launchpad made their final
     * trade, an hour or more after launch, than chance allows. Organic deaths are spread out; a batch
     * that touches hundreds of tokens of different ages at once is an automated sweep or a fee claim.
     * Flags those tokens (tokens.swept) and returns the events.
     */
    public static function sweeps($pdo)
    {
        $rows = $pdo->query('SELECT lp, last_trade_ts / 600 AS b, COUNT(*) AS c, MIN(created_ts) AS mn, MAX(created_ts) AS mx
            FROM tokens WHERE last_trade_ts IS NOT NULL AND last_trade_ts - created_ts > 3600 GROUP BY lp, b')->fetchAll(PDO::FETCH_ASSOC);
        $byLp = array();
        foreach ($rows as $r) {
            $byLp[(int) $r['lp']][(int) $r['b']] = $r;
        }
        $events = array();
        $flag = array();
        foreach ($byLp as $lp => $buckets) {
            $keys = array_keys($buckets);
            $b0 = min($keys);
            $b1 = max($keys);
            $series = array();
            for ($b = $b0; $b <= $b1; $b++) {
                $series[$b] = isset($buckets[$b]) ? (int) $buckets[$b]['c'] : 0;
            }
            foreach ($buckets as $b => $r) {
                $c = (int) $r['c'];
                if ($c < 30) {
                    continue;
                }
                // Baseline: median of the surrounding six hours on each side, this window left out.
                $near = array();
                for ($k = $b - 36; $k <= $b + 36; $k++) {
                    if ($k !== $b && isset($series[$k])) {
                        $near[] = $series[$k];
                    }
                }
                sort($near);
                $m = $near ? $near[(int) floor(count($near) / 2)] : 0;
                $threshold = max(30, $m + 8 * sqrt(max(1, $m)) + 20);
                if ($c >= $threshold && (int) $r['mx'] - (int) $r['mn'] >= 21600) {
                    $flag[] = array($lp, $b);
                    $events[] = array('ts' => $b * 600, 'lp' => $lp, 'n' => $c, 'baseline' => $m);
                }
            }
        }
        $pdo->beginTransaction();
        try {
            $pdo->exec('UPDATE tokens SET swept = 0 WHERE swept = 1');
            $up = $pdo->prepare('UPDATE tokens SET swept = 1 WHERE lp = ? AND last_trade_ts >= ? AND last_trade_ts < ? AND last_trade_ts - created_ts > 3600');
            foreach ($flag as $f) {
                $up->execute(array($f[0], $f[1] * 600, $f[1] * 600 + 600));
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack(); // never leave the shared connection inside a failed transaction
            throw $ex;
        }
        usort($events, function ($x, $y) {
            return $y['n'] - $x['n'];
        });
        $perLp = array();
        foreach ($pdo->query('SELECT lp, COUNT(*) AS c FROM tokens WHERE swept = 1 GROUP BY lp')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $perLp[(int) $r['lp']] = (int) $r['c'];
        }
        return array('events' => array_slice($events, 0, 40), 'count' => count($events), 'lp' => $perLp, 'tokens' => array_sum($perLp));
    }

    /** Tokens from a launch range still trading when measured, biggest 24h volume first. */
    public static function survivors($from, $to, $limit = 12)
    {
        $st = Db::pdo()->prepare('SELECT address, lp, name, symbol, image, created_ts, last_trade_ts, observed_ts, vol24, fdv, reserve, graduated, theme
            FROM tokens WHERE created_ts >= ? AND created_ts < ? AND last_trade_ts IS NOT NULL AND last_trade_ts >= observed_ts - 86400
            ORDER BY vol24 DESC LIMIT ' . ((int) $limit * 3));
        $st->execute(array($from, $to));
        $out = array();
        foreach ($st->fetchAll() as $r) {
            if (count($out) >= $limit) {
                break;
            }
            if (Display::lookalike($r['name'], $r['symbol'])) {
                continue; // imitations of known tokens with wash volume are not survivors worth showing
            }
            $out[] = array(
                'address' => $r['address'], 'lp' => (int) $r['lp'], 'name' => Display::safeName($r['name']), 'symbol' => Display::safeSymbol($r['symbol'], $r['name']),
                'image' => Display::safeName($r['name']) === Display::HIDDEN ? null : $r['image'], 'created' => (int) $r['created_ts'], 'last_trade' => (int) $r['last_trade_ts'],
                'observed' => (int) $r['observed_ts'], 'vol24' => $r['vol24'] !== null ? (float) $r['vol24'] : null,
                'fdv' => $r['fdv'] !== null ? (float) $r['fdv'] : null, 'graduated' => (int) $r['graduated'],
            );
        }
        return $out;
    }

    /**
     * Real tokens behind the "picture 100 tokens" squares: for each fate group, as many tokens of that launch day
     * as the group has squares (random within the group), plus the top tokens by volume for the smallest group.
     */
    public static function fateSample($from, $to, $counts)
    {
        // v2: names passed through the 2.5.7 offensive-name filter, so samples cached before it are not reused.
        $key = 'fate2_' . (int) $from . '_' . substr(md5(json_encode($counts)), 0, 8);
        $hit = Cache::get($key, 21600);
        if (is_array($hit)) {
            return $hit;
        }
        $dead = '(last_trade_ts IS NULL OR last_trade_ts < observed_ts - 86400)';
        $life = '(COALESCE(last_trade_ts, created_ts) - created_ts)';
        $conds = array(
            'f1' => $dead . ' AND ' . $life . ' <= 60',
            'f2' => $dead . ' AND ' . $life . ' > 60 AND ' . $life . ' <= 3600',
            'f3' => $dead . ' AND ' . $life . ' > 3600 AND ' . $life . ' <= 86400',
            'f4' => $dead . ' AND ' . $life . ' > 86400',
            'f5' => 'NOT ' . $dead . ' AND (vol24 IS NULL OR vol24 < 1000)',
            'f6' => 'NOT ' . $dead . ' AND vol24 >= 1000',
        );
        $pdo = Db::pdo();
        $out = array();
        foreach ($conds as $k => $w) {
            $want = max(isset($counts[$k]) ? (int) $counts[$k] : 0, 8);
            $n = $want * 2;
            $order = $k === 'f6' ? 'vol24 DESC' : 'RANDOM()';
            $st = $pdo->prepare('SELECT address, lp, name, symbol, image, created_ts, last_trade_ts, observed_ts, vol24, graduated FROM tokens
                WHERE created_ts >= ? AND created_ts < ? AND ' . $w . ' ORDER BY ' . $order . ' LIMIT ' . $n);
            $st->execute(array($from, $to));
            $rows = array();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if (count($rows) >= $want) {
                    break;
                }
                if (Display::lookalike($r['name'], $r['symbol'])) {
                    continue;
                }
                $name = Display::safeName($r['name']);
                $hidden = $name === 'Name hidden (offensive)';
                $rows[] = array(
                    'address' => $r['address'],
                    'name' => $name,
                    'symbol' => Display::safeSymbol($r['symbol'], $r['name']),
                    'image' => $hidden ? null : $r['image'],
                    'lp' => Launchpads::name((int) $r['lp']),
                    'life' => $r['last_trade_ts'] === null ? 0 : max(0, (int) $r['last_trade_ts'] - (int) $r['created_ts']),
                    'alive' => $k === 'f5' || $k === 'f6',
                    'vol' => $r['vol24'] !== null ? round((float) $r['vol24']) : null,
                    'grad' => (int) $r['graduated'] === 1,
                    'created' => (int) $r['created_ts'],
                );
            }
            $out[$k] = $rows;
        }
        Cache::put($key, $out);
        return $out;
    }

    /**
     * Real liquidity (still trading and at least $1,000 in pools) at day 3, 7 and 30 after launch, for tokens
     * launched in [from, to). Day 7 and 30 come from re-checks; a day is "pending" until its launches are old
     * enough and most re-checks are in.
     */
    public static function liquidity($from, $to, $lpId = 0)
    {
        $key = 'liq_' . (int) $from . '_' . (int) $to . '_' . (int) $lpId;
        $hit = Cache::get($key, 900);
        if (is_array($hit)) {
            return $hit;
        }
        $pdo = Db::pdo();
        $lpSql = $lpId ? ' AND t.lp = ' . (int) $lpId : '';
        $st = $pdo->prepare('SELECT COUNT(*) AS n, SUM(CASE WHEN t.reserve3 >= 1000 THEN 1 ELSE 0 END) AS l3 FROM tokens t WHERE t.created_ts >= ? AND t.created_ts < ?' . $lpSql);
        $st->execute(array($from, $to));
        $r = $st->fetch(PDO::FETCH_ASSOC);
        $n = (int) $r['n'];
        $out = array('n' => $n, 'day3' => $n ? (int) $r['l3'] / $n : null, 'liquid3' => (int) $r['l3']);
        foreach (array(7, 30) as $d) {
            // Launches at least d days old (plus a day for the collector to catch up).
            $cut = min((int) $to, time() - ($d + 1) * 86400);
            $out['day' . $d] = null;
            $out['n' . $d] = 0;
            $out['first' . $d] = (int) $from + ($d + 1) * 86400;
            if ($cut <= $from) {
                continue;
            }
            $q = $pdo->prepare('SELECT COUNT(*) AS n,
                SUM(CASE WHEN t.reserve3 > 0 THEN 1 ELSE 0 END) AS followed,
                SUM(CASE WHEN t.reserve3 > 0 AND c.address IS NOT NULL THEN 1 ELSE 0 END) AS checked,
                SUM(CASE WHEN c.reserve >= 1000 AND c.last_trade_ts IS NOT NULL AND c.observed_ts - c.last_trade_ts < 86400 THEN 1 ELSE 0 END) AS liquid
                FROM tokens t LEFT JOIN checks_log c ON c.address = t.address AND c.day = ' . (int) $d . '
                WHERE t.created_ts >= ? AND t.created_ts < ?' . $lpSql);
            $q->execute(array($from, $cut));
            $x = $q->fetch(PDO::FETCH_ASSOC);
            // Only publish once at least 95% of the tokens still trading at day 3 have their re-check in.
            if ((int) $x['n'] >= 100 && (int) $x['followed'] > 0 && (int) $x['checked'] / (int) $x['followed'] >= 0.95) {
                $out['day' . $d] = (int) $x['liquid'] / (int) $x['n'];
                $out['n' . $d] = (int) $x['n'];
            }
        }
        Cache::put($key, $out);
        return $out;
    }

    /** A census day as a range (same shape as board ranges), or null when the census has no window that day. */
    public static function dayRange($date)
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
            return null;
        }
        $d = Cache::read('board_day_' . $date);
        return $d && !empty($d['v']['slices']) ? $d['v'] : null;
    }

    public static function board()
    {
        $d = Cache::read('board');
        return $d ? $d['v'] : null;
    }
}
