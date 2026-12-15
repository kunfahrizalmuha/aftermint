<?php
// Early read: a first look at every launch window about two hours after it closes, so a launch day has a note
// while it is still happening. Megafilter alone gives launch counts by launchpad and hour, trades and traders in
// the first hours, and volume. The census replaces these numbers with final ones three days later.

class Early
{
    const AGE = 7200;            // a window is read once its end is two hours old
    const BACKFILL = 252000;     // first run reaches back 70 hours, up to where the final census takes over
    // Early rows are kept six days. Pages switch to the census once a day has 90 of its 96 windows measured, about
    // four days after the day starts, and a census window can no longer be read after about six days anyway. Ten
    // days kept some 160,000 rows (about 45 MB) that nothing read, on a 0.5 GB volume.
    const KEEP = 518400;

    public static function due()
    {
        $now = time();
        $newest = (int) (floor(($now - self::AGE - Census::SLICE) / Census::SLICE) * Census::SLICE);
        $oldest = max(Census::start(), (int) (ceil(($now - self::BACKFILL) / Census::SLICE) * Census::SLICE));
        $st = Db::pdo()->prepare('SELECT start_ts FROM early_slices WHERE start_ts BETWEEN ? AND ?');
        $st->execute(array($oldest, $newest));
        $have = array();
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $s) {
            $have[(int) $s] = true;
        }
        $out = array();
        for ($s = $newest; $s >= $oldest; $s -= Census::SLICE) {
            if (!isset($have[$s])) {
                $out[] = $s;
            }
        }
        return $out;
    }

    /** Reads due windows, newest first, until the time budget is spent. Returns the number of windows read. */
    public static function run($census, $budget)
    {
        $fh = fopen(AM_DATA . '/early.lock', 'c');
        if (!$fh || !flock($fh, LOCK_EX | LOCK_NB)) {
            return 0;
        }
        $t0 = time();
        $done = 0;
        $pdo = Db::pdo();
        $ins = $pdo->prepare('INSERT OR REPLACE INTO early (pool, address, lp, slice_ts, created_ts, measured_ts, name, symbol, image, tx_total, tx_h1, traders_total, vol_total, fdv, reserve)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach (self::due() as $start) {
            if (time() - $t0 > $budget) {
                break;
            }
            try {
                list($pools, $calls, $tokens) = $census->fetchSlicePools($start, true);
            } catch (Throwable $ex) {
                am_log('early window ' . gmdate('Y-m-d H:i', $start) . ' failed: ' . $ex->getMessage());
                continue;
            }
            $now = time();
            $pdo->beginTransaction();
            foreach ($pools as $p) {
                $a = $p['attributes'];
                $lp = Launchpads::byDex($p['relationships']['dex']['data']['id']);
                if (!$lp) {
                    continue;
                }
                $bid = $p['relationships']['base_token']['data']['id'];
                $t = isset($tokens[$bid]) ? $tokens[$bid] : array();
                $tx = $a['transactions'];
                $ins->execute(array(
                    $a['address'],
                    preg_replace('/^solana_/', '', $bid),
                    $lp,
                    $start,
                    am_ts($a['pool_created_at']),
                    $now,
                    isset($t['name']) ? $t['name'] : preg_replace('/\s*\/.*$/', '', $a['name']),
                    isset($t['symbol']) ? $t['symbol'] : null,
                    !empty($t['image_url']) && $t['image_url'] !== 'missing.png' ? $t['image_url'] : null,
                    (int) $tx['h24']['buys'] + (int) $tx['h24']['sells'],
                    (int) $tx['h1']['buys'] + (int) $tx['h1']['sells'],
                    isset($tx['h24']['unique_traders']) ? (int) $tx['h24']['unique_traders'] : null,
                    am_num($a['volume_usd']['h24']),
                    am_num($a['fdv_usd']),
                    am_num($a['reserve_in_usd']),
                ));
            }
            $pdo->prepare('INSERT OR REPLACE INTO early_slices (start_ts, measured_ts, pools, calls) VALUES (?, ?, ?, ?)')
                ->execute(array($start, $now, count($pools), $calls));
            $pdo->commit();
            $done++;
            am_log(sprintf('early %s: %d pools, %d calls', gmdate('Y-m-d H:i', $start), count($pools), $calls));
        }
        if ($done) {
            $pdo->exec('DELETE FROM early WHERE created_ts < ' . (time() - self::KEEP));
            $pdo->exec('DELETE FROM early_slices WHERE start_ts < ' . (time() - self::KEEP));
            Cache::put('early_days', null);
        }
        flock($fh, LOCK_UN);
        fclose($fh);
        return $done;
    }

    /** Days (Y-m-d) with early data and how many windows each has. */
    public static function days()
    {
        $c = Cache::get('early_days', 120);
        if (is_array($c)) {
            return $c;
        }
        $out = array();
        foreach (Db::pdo()->query('SELECT start_ts FROM early_slices')->fetchAll(PDO::FETCH_COLUMN) as $s) {
            $d = gmdate('Y-m-d', (int) $s);
            $out[$d] = (isset($out[$d]) ? $out[$d] : 0) + 1;
        }
        ksort($out);
        Cache::put('early_days', $out);
        return $out;
    }

    /** The early read of one UTC day: counts, first-hours activity, launchpads, hours and the most traded launches. */
    public static function day($date)
    {
        $c = Cache::get('early_day_' . $date, 120);
        if (is_array($c)) {
            return $c;
        }
        $from = strtotime($date . ' 00:00:00 UTC');
        $to = $from + 86400;
        $pdo = Db::pdo();
        $sl = $pdo->prepare('SELECT COUNT(*) AS n, MIN(start_ts) AS a, MAX(start_ts) AS b, MIN(measured_ts) AS m0, MAX(measured_ts) AS m1 FROM early_slices WHERE start_ts >= ? AND start_ts < ?');
        $sl->execute(array($from, $to));
        $slices = $sl->fetch(PDO::FETCH_ASSOC);
        if (!$slices || !(int) $slices['n']) {
            return null;
        }

        $st = $pdo->prepare('SELECT lp, created_ts, measured_ts, tx_total, tx_h1, traders_total, vol_total FROM early WHERE created_ts >= ? AND created_ts < ?');
        $st->execute(array($from, $to));
        $n = 0;
        $lps = array();
        $hours = array_fill(0, 24, 0);
        // Windows read around two hours old give comparable first-hours numbers.
        $young = 0;
        $second = 0;
        $busy = 0;
        $quiet = 0;
        $volTotal = 0.0;
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $n++;
            $lp = (int) $r['lp'];
            if (!isset($lps[$lp])) {
                $lps[$lp] = array('n' => 0, 'young' => 0, 'second' => 0, 'busy' => 0);
            }
            $lps[$lp]['n']++;
            $hours[(int) gmdate('G', (int) $r['created_ts'])]++;
            $age = (int) $r['measured_ts'] - (int) $r['created_ts'];
            if ($age >= 3600 && $age <= 4 * 3600) {
                $young++;
                $lps[$lp]['young']++;
                if ((int) $r['tx_h1'] > 0) {
                    $second++;
                    $lps[$lp]['second']++;
                }
                if ((int) $r['traders_total'] >= 50) {
                    $busy++;
                    $lps[$lp]['busy']++;
                }
                if ((int) $r['tx_total'] <= 2) {
                    $quiet++;
                }
                $volTotal += (float) $r['vol_total'];
            }
        }
        uasort($lps, function ($x, $y) {
            return $y['n'] - $x['n'];
        });
        $top = $pdo->prepare('SELECT address, lp, name, symbol, image, created_ts, measured_ts, vol_total, traders_total, fdv FROM early
            WHERE created_ts >= ? AND created_ts < ? ORDER BY vol_total DESC LIMIT 10');
        $top->execute(array($from, $to));
        $tops = array();
        foreach ($top->fetchAll(PDO::FETCH_ASSOC) as $t) {
            $tops[] = array(
                'address' => $t['address'], 'lp' => (int) $t['lp'], 'name' => Display::safeName($t['name']), 'symbol' => Display::safeSymbol($t['symbol'], $t['name']),
                'image' => Display::safeName($t['name']) === Display::HIDDEN ? null : $t['image'],
                'created' => (int) $t['created_ts'], 'age_checked' => (int) $t['measured_ts'] - (int) $t['created_ts'],
                'vol' => $t['vol_total'] !== null ? (float) $t['vol_total'] : null, 'traders' => $t['traders_total'] !== null ? (int) $t['traders_total'] : null,
                'fdv' => $t['fdv'] !== null ? (float) $t['fdv'] : null,
            );
        }
        $out = array(
            'date' => $date,
            'windows' => (int) $slices['n'],
            'first_window' => (int) $slices['a'],
            'last_window' => (int) $slices['b'] + Census::SLICE,
            'read_from' => (int) $slices['m0'],
            'read_to' => (int) $slices['m1'],
            'n' => $n,
            'young' => $young,
            'second_hour' => $young ? $second / $young : null,
            'busy' => $young ? $busy / $young : null,
            'quiet' => $young ? $quiet / $young : null,
            'vol_young' => $volTotal,
            'lp' => $lps,
            'hours' => $hours,
            'top' => $tops,
            'final_on' => $to + Census::MIN_AGE,
        );
        Cache::put('early_day_' . $date, $out);
        return $out;
    }

    /** Plain sentences for an early note. Every clause is computed from the early read of that day. */
    public static function paragraphs($e)
    {
        $long = gmdate('F j', strtotime($e['date']));
        $isToday = $e['date'] === gmdate('Y-m-d');
        $p = array();
        $span = gmdate('H:i', $e['first_window']) . ' to ' . gmdate('H:i', $e['last_window']) . ' UTC';
        $p[] = ($isToday ? 'So far today, ' : 'On ' . $long . ', ') . fmt_int($e['n']) . ' tokens launched on the Solana launchpads Aftermint tracks (launches from ' . $span . ', ' . $e['windows'] . ' of 96 fifteen-minute windows read).';
        $parts = array();
        foreach (array_slice($e['lp'], 0, 3, true) as $id => $s) {
            $parts[] = Launchpads::name($id) . ' ' . fmt_int($s['n']) . ' (' . fmt_pct($e['n'] ? $s['n'] / $e['n'] : 0) . ')';
        }
        if ($parts) {
            $p[] = 'Busiest launchpads: ' . implode(', ', $parts) . '.';
        }
        if ($e['young'] >= 100) {
            $p[] = 'Read about two hours after launch, ' . fmt_pct($e['second_hour']) . ' of tokens were still trading on their launch pool in their second hour and ' . fmt_pct($e['quiet']) . ' had two trades or fewer in total. ' . fmt_pct($e['busy']) . ' drew 50 or more different traders.';
        }
        $p[] = 'These are early numbers. The final census for ' . $long . ' measures every token three days after launch and lands on ' . gmdate('F j, H:i', $e['final_on']) . ' UTC.';
        return $p;
    }

    public static function thread($e, $url)
    {
        $d = gmdate('M j', strtotime($e['date']));
        $isToday = $e['date'] === gmdate('Y-m-d');
        $posts = array();
        $first = ($isToday ? 'Solana launchpads so far today (' . $d . '): ' : $d . ' on Solana launchpads, early read: ') . fmt_int($e['n']) . ' new tokens.';
        if ($e['young'] >= 100) {
            $first .= ' Two hours after launch, only ' . fmt_pct($e['second_hour']) . ' still traded on their launch pool.';
        }
        $posts[] = $first;
        $lines = array();
        foreach (array_slice($e['lp'], 0, 4, true) as $id => $s) {
            $lines[] = Launchpads::name($id) . ': ' . fmt_int($s['n']) . ' launches';
        }
        if ($lines) {
            $posts[] = "By launchpad:\n" . implode("\n", $lines);
        }
        if ($e['top']) {
            $t = $e['top'][0];
            $posts[] = 'Most traded launch: ' . Display::safeName($t['name']) . ($t['symbol'] ? ' ($' . Display::safeSymbol($t['symbol'], $t['name']) . ')' : '') . ', ' . fmt_usd($t['vol']) . ' of volume in the 24 hours before it was checked.';
        }
        $posts[] = 'Early read, final census in three days: ' . $url . "\nData provided by Coingecko.";
        return $posts;
    }
}
