<?php

/**
 * What changed today: notable moves found by comparing today's datasets with the day before (or the last two final
 * census days). Each item says what changed, by how much, and links to the page with the numbers. Items are kept in
 * the `changes` table per UTC day, so the feed builds a history. Thresholds are fixed and listed in rules().
 */
class Changes
{
    const TTL = 1800;

    private static function c($k)
    {
        $d = Cache::read($k);
        return $d ? $d['v'] : null;
    }

    private static function pct($x, $d = 0)
    {
        $v = round($x * 100, $d);
        return ($v > 0 ? '+' : ($v < 0 ? '-' : '')) . number_format(abs($v), $d) . '%';
    }

    private static function pts($x)
    {
        $v = round($x * 100, 1);
        return ($v > 0 ? '+' : ($v < 0 ? '-' : '')) . number_format(abs($v), 1) . ' points';
    }

    /** The thresholds, shown on the page so readers know what counts as a change. */
    public static function rules()
    {
        return array(
            'Launch half-life, launches or graduation rate between the last two final census days: 15% or more.',
            'One launchpad\'s half-life between those days: 1.5x or more, with 300+ launches on both days.',
            'Today\'s launch pace against yesterday\'s: 20% or more, once three hours are in.',
            'A sector\'s share of Solana token market cap in a day: 0.5 points or more; a sector\'s day: 8% or more.',
            'Season index (30 days): 5 points or more. Market mood: 5 points or more.',
            'SOL\'s own move, net of the market: 3% or more.',
            'A stablecoin with $10M+ on Solana: 0.5% or more below its peg. Stablecoins on Solana: 0.5% or more in a day.',
            'Liquid staked SOL: 1% or more in a day. Perps open interest: 10% or more; SOL funding changing sign.',
            'DEX share of the busiest pools: 2 points or more. Share of volume that looks washed: 3 points or more.',
            'Solana\'s share of DEX volume across six chains: 1 point or more.',
            'Treasury companies under water or below their SOL: any change in the count.',
            'The biggest Solana mover of the day, with the reason the data shows.',
        );
    }

    public static function data()
    {
        $d = Cache::remember('changes_v1', self::TTL, function () {
            return Changes::build();
        });
        if (is_array($d) && !empty($d['items'])) {
            self::persist($d);
        }
        return $d;
    }

    private static function table()
    {
        static $done = false;
        if (!$done) {
            Db::pdo()->exec('CREATE TABLE IF NOT EXISTS changes (date TEXT NOT NULL, key TEXT NOT NULL, score REAL, data TEXT, PRIMARY KEY (date, key))');
            $done = true;
        }
    }

    private static function persist($d)
    {
        try {
            self::table();
            $st = Db::pdo()->prepare('INSERT OR REPLACE INTO changes (date, key, score, data) VALUES (?, ?, ?, ?)');
            $date = gmdate('Y-m-d', $d['updated']);
            foreach ($d['items'] as $it) {
                $st->execute(array($date, $it['key'], $it['score'], json_encode($it, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)));
            }
        } catch (Throwable $ex) {
            am_log('changes persist: ' . $ex->getMessage());
        }
    }

    /** Earlier days from the table, newest first: date => items. */
    public static function history($days = 14)
    {
        try {
            self::table();
            $st = Db::pdo()->prepare('SELECT date, data FROM changes WHERE date >= ? AND date < ? ORDER BY date DESC, score DESC');
            $st->execute(array(gmdate('Y-m-d', time() - $days * 86400), gmdate('Y-m-d')));
            $out = array();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $out[$r['date']][] = json_decode($r['data'], true);
            }
            return $out;
        } catch (Throwable $ex) {
            return array();
        }
    }

    /** Latest and previous snapshot of a kind: [prevDate, prev, lastDate, last] or null. */
    private static function lastTwo($kind)
    {
        $h = Snapshot::history($kind, 10);
        if (count($h) < 2) {
            return null;
        }
        $keys = array_keys($h);
        $a = $keys[count($keys) - 2];
        $b = $keys[count($keys) - 1];
        return array($a, $h[$a], $b, $h[$b]);
    }

    public static function build()
    {
        $items = array();
        $add = function ($key, $topic, $score, $title, $text, $page, $tone, $asof) use (&$items) {
            $items[] = array('key' => $key, 'topic' => $topic, 'score' => round($score, 2), 'title' => $title, 'text' => $text, 'page' => $page, 'tone' => $tone, 'asof' => (int) $asof);
        };
        $now = time();
        $safe = function ($f) {
            try {
                call_user_func($f);
            } catch (Throwable $ex) {
                am_log('changes: ' . $ex->getMessage());
            }
        };

        // Launch census: the last two final days.
        $safe(function () use ($add) {
            $b = Stats::board();
            if (!$b || !empty($b['empty'])) {
                return;
            }
            $days = array();
            foreach ($b['daily'] as $d => $v) {
                if ($v['all']['slices'] >= 90) {
                    $days[$d] = $v;
                }
            }
            if (count($days) < 2) {
                return;
            }
            $k = array_keys($days);
            $d1 = $k[count($k) - 2];
            $d2 = $k[count($k) - 1];
            $a = $days[$d1]['all'];
            $z = $days[$d2]['all'];
            $l1 = gmdate('M j', strtotime($d1 . ' UTC'));
            $l2 = gmdate('M j', strtotime($d2 . ' UTC'));
            $at = (int) $b['generated'];
            if ($a['half_life'] && $z['half_life']) {
                $r = $z['half_life'] / $a['half_life'];
                if (abs($r - 1) >= 0.15) {
                    $add('census_hl', 'launches', abs(log($r)) * 10, 'Launch half-life ' . ($r > 1 ? 'longer' : 'shorter'),
                        'Half of the tokens launched on ' . $l2 . ' stopped trading within ' . Statements::words($z['half_life']) . ', against ' . Statements::words($a['half_life']) . ' on ' . $l1 . '.', '/survival', $r > 1 ? 'up' : 'down', $at);
                }
            }
            if ($a['n'] > 0) {
                $r = $z['n'] / $a['n'];
                if (abs($r - 1) >= 0.15) {
                    $add('census_n', 'launches', abs(log($r)) * 8, 'Launches ' . ($r > 1 ? 'up' : 'down') . ' ' . self::pct(abs($r - 1)),
                        fmt_int($z['n']) . ' tokens launched on Solana launchpads on ' . $l2 . ', against ' . fmt_int($a['n']) . ' on ' . $l1 . '.', '/survival', $r > 1 ? 'up' : 'down', $at);
                }
            }
            if ($a['grad_rate'] > 0) {
                $r = $z['grad_rate'] / $a['grad_rate'];
                if (abs($r - 1) >= 0.15) {
                    $add('census_grad', 'launches', abs(log($r)) * 8, 'Graduation rate ' . ($r > 1 ? 'up' : 'down'),
                        Statements::share($z['grad_rate']) . ' of ' . $l2 . '\'s launches graduated from the bonding curve, against ' . Statements::share($a['grad_rate']) . ' on ' . $l1 . '.', '/survival', $r > 1 ? 'up' : 'down', $at);
                }
            }
            foreach ($days[$d2]['lp'] as $id => $s) {
                if (!isset($days[$d1]['lp'][$id])) {
                    continue;
                }
                $p = $days[$d1]['lp'][$id];
                if ($s['n'] >= 300 && $p['n'] >= 300 && $s['half_life'] && $p['half_life']) {
                    $r = $s['half_life'] / $p['half_life'];
                    if ($r >= 1.5 || $r <= 1 / 1.5) {
                        $add('lp_hl_' . $id, 'launches', abs(log($r)) * 6, Launchpads::name($id) . ' tokens lasting ' . ($r > 1 ? 'longer' : 'less'),
                            'Half-life on ' . Launchpads::name($id) . ': ' . Statements::words($s['half_life']) . ' on ' . $l2 . ', ' . Statements::words($p['half_life']) . ' on ' . $l1 . ' (' . fmt_int($s['n']) . ' launches).', '/launchpads', $r > 1 ? 'up' : 'down', $at);
                    }
                }
            }
        });

        // Today's launch pace against yesterday's.
        $safe(function () use ($add, $now) {
            $today = gmdate('Y-m-d', $now);
            $yday = gmdate('Y-m-d', $now - 86400);
            $e = Early::day($today);
            $y = Early::day($yday);
            if (!$e || !$y || $e['n'] < 100 || $y['n'] < 1000) {
                return;
            }
            $hours = ($e['last_window'] + 900 - strtotime($today . ' UTC')) / 3600;
            if ($hours < 3) {
                return;
            }
            $yHours = max(1, min(24, ($y['last_window'] + 900 - strtotime($yday . ' UTC')) / 3600));
            $r = ($e['n'] / $hours) / ($y['n'] / $yHours);
            if (abs($r - 1) >= 0.2) {
                $add('pace', 'launches', abs(log($r)) * 8, 'Launch pace ' . ($r > 1 ? 'up' : 'down') . ' ' . self::pct(abs($r - 1)),
                    'About ' . fmt_int(round($e['n'] / $hours)) . ' tokens an hour are launching today, against ' . fmt_int(round($y['n'] / $yHours)) . ' an hour yesterday.', '/daily', $r > 1 ? 'up' : 'down', $e['read_to']);
            }
        });

        // Sectors.
        $safe(function () use ($add) {
            $sec = Sectors::cached();
            if (!$sec) {
                return;
            }
            $list = array();
            foreach ($sec['sectors'] as $k => $s) {
                if ($s['share']['d1'] !== null) {
                    $d = $s['share']['now'] - $s['share']['d1'];
                    if (abs($d) >= 0.005) {
                        $list[] = array($k, $s, $d);
                    }
                }
                if ($s['ret24'] !== null && abs($s['ret24']) >= 0.08) {
                    $add('sector_day_' . $k, 'market', abs($s['ret24']) * 20, $s['name'] . ' ' . self::pct($s['ret24']) . ' today',
                        'Solana tokens in ' . $s['name'] . ' moved ' . self::pct($s['ret24']) . ' in 24 hours, against ' . self::pct($sec['ret24']) . ' for all Solana tokens.', '/sector/' . $k, $s['ret24'] > 0 ? 'up' : 'down', $sec['updated']);
                }
            }
            usort($list, function ($a, $b) {
                return abs($b[2]) < abs($a[2]) ? -1 : 1;
            });
            foreach (array_slice($list, 0, 2) as $x) {
                $add('sector_share_' . $x[0], 'market', abs($x[2]) * 400, $x[1]['name'] . ' ' . ($x[2] > 0 ? 'took' : 'gave up') . ' share',
                    $x[1]['name'] . ' is now ' . Statements::share($x[1]['share']['now']) . ' of Solana token market cap, ' . self::pts($x[2]) . ' in a day.', '/sectors', $x[2] > 0 ? 'up' : 'down', $sec['updated']);
            }
        });

        // Season index and mood.
        $safe(function () use ($add) {
            $s = self::lastTwo('season');
            if ($s && isset($s[1]['i30'], $s[3]['i30'])) {
                $d = $s[3]['i30'] - $s[1]['i30'];
                if (abs($d) >= 5) {
                    $add('season', 'market', abs($d) / 2, 'Season index ' . ($d > 0 ? 'up' : 'down') . ' ' . abs($d) . ' points',
                        'The Solana season index (30 days) reads ' . $s[3]['i30'] . ', from ' . $s[1]['i30'] . ': ' . ($d > 0 ? 'more' : 'fewer') . ' of the 50 largest Solana tokens are beating SOL.', '/season', $d > 0 ? 'up' : 'down', strtotime($s[2] . ' UTC'));
                }
            }
            $m = self::lastTwo('mood');
            if ($m && isset($m[1]['score'], $m[3]['score'])) {
                $d = $m[3]['score'] - $m[1]['score'];
                if (abs($d) >= 5) {
                    $add('mood', 'market', abs($d) / 2, 'Market mood ' . ($d > 0 ? 'warmer' : 'cooler'),
                        'Solana market mood reads ' . round($m[3]['score']) . ' of 100, from ' . round($m[1]['score']) . ' the day before.', '/mood', $d > 0 ? 'up' : 'down', strtotime($m[2] . ' UTC'));
                }
            }
        });

        // SOL's own move.
        $safe(function () use ($add) {
            $t = self::c('today_v1');
            if ($t && $t['own'] !== null && abs($t['own']) >= 0.03) {
                $add('sol_own', 'market', abs($t['own']) * 60, 'SOL ' . ($t['own'] > 0 ? 'outran' : 'lagged') . ' the market',
                    'SOL moved ' . self::pct($t['sol'], 1) . ' in 24 hours while the market moved ' . self::pct($t['market'], 1) . ': SOL\'s own part was ' . self::pct($t['own'], 1) . '.', '/today', $t['own'] > 0 ? 'up' : 'down', $t['updated']);
            }
        });

        // Stablecoins: pegs and supply on Solana.
        $safe(function () use ($add) {
            $st = self::c('stables_v1');
            if (!$st) {
                return;
            }
            foreach ($st['rows'] as $r) {
                // Below the peg only: yield-bearing dollars (reUSD and the like) trade above $1 by design.
                if ($r['usd'] >= 1e7 && $r['peg'] !== null && $r['peg'] <= -0.005) {
                    $add('peg_' . $r['id'], 'onchain', abs($r['peg']) * 400, $r['symbol'] . ' below its peg',
                        $r['symbol'] . ' trades at $' . number_format($r['price'], 4) . ', ' . self::pct($r['peg'], 2) . ' from $1, with ' . fmt_usd($r['usd']) . ' of it on Solana.', '/stablecoins', 'down', $st['updated']);
                }
            }
            $s = self::lastTwo('stables');
            if ($s && $s[1]['total'] > 0) {
                $r = $s[3]['total'] / $s[1]['total'] - 1;
                if (abs($r) >= 0.005) {
                    $add('stables_total', 'onchain', abs($r) * 400, 'Stablecoins on Solana ' . self::pct($r, 1),
                        fmt_usd($s[3]['total']) . ' of stablecoins live on Solana, ' . ($r > 0 ? 'up' : 'down') . ' ' . fmt_usd(abs($s[3]['total'] - $s[1]['total'])) . ' in a day.', '/stablecoins', $r > 0 ? 'up' : 'down', $st['updated']);
                }
            }
        });

        // Staking, perps, DEX share, wash share, chains.
        $safe(function () use ($add) {
            $s = self::lastTwo('staking');
            if ($s && $s[1]['sol'] > 0) {
                $r = $s[3]['sol'] / $s[1]['sol'] - 1;
                if (abs($r) >= 0.01) {
                    $add('staking', 'onchain', abs($r) * 200, 'Liquid staking ' . self::pct($r, 1),
                        round($s[3]['sol'] / 1e6, 2) . 'M SOL sits in liquid staking tokens, from ' . round($s[1]['sol'] / 1e6, 2) . 'M a day earlier.', '/staking', $r > 0 ? 'up' : 'down', strtotime($s[2] . ' UTC'));
                }
            }
            $p = self::lastTwo('perps');
            if ($p) {
                if ($p[1]['total_oi'] > 0) {
                    $r = $p[3]['total_oi'] / $p[1]['total_oi'] - 1;
                    if (abs($r) >= 0.1) {
                        $add('oi', 'capital', abs($r) * 30, 'Open interest ' . self::pct($r),
                            'Open interest on SOL and Solana token perps is ' . fmt_usd($p[3]['total_oi']) . ', from ' . fmt_usd($p[1]['total_oi']) . ' a day earlier.', '/perps', $r > 0 ? 'up' : 'down', strtotime($p[2] . ' UTC'));
                    }
                }
                if ($p[1]['sol_funding'] !== null && $p[3]['sol_funding'] !== null && ($p[1]['sol_funding'] < 0) !== ($p[3]['sol_funding'] < 0)) {
                    $neg = $p[3]['sol_funding'] < 0;
                    $add('sol_funding', 'capital', 4, 'SOL funding turned ' . ($neg ? 'negative' : 'positive'),
                        $neg ? 'On SOL perps, shorts now pay longs: traders lean bearish.' : 'On SOL perps, longs now pay shorts again: traders lean bullish.', '/perps', $neg ? 'down' : 'up', strtotime($p[2] . ' UTC'));
                }
            }
            $d = self::lastTwo('dexes');
            if ($d && !empty($d[3]['share'])) {
                $names = array();
                $pl = self::c('pools_v1');
                if ($pl) {
                    foreach ($pl['dexes'] as $x) {
                        $names[$x['dex']] = $x['name'];
                    }
                }
                foreach ($d[3]['share'] as $k => $v) {
                    $old = isset($d[1]['share'][$k]) ? $d[1]['share'][$k] : 0;
                    if (abs($v - $old) >= 0.02) {
                        $nm = isset($names[$k]) ? $names[$k] : $k;
                        $add('dex_' . $k, 'onchain', abs($v - $old) * 150, $nm . ' ' . ($v > $old ? 'gained' : 'lost') . ' DEX share',
                            $nm . ' carried ' . Statements::share($v) . ' of the volume in Solana\'s busiest pools, ' . self::pts($v - $old) . ' in a day.', '/dexes', $v > $old ? 'up' : 'down', strtotime($d[2] . ' UTC'));
                    }
                }
            }
            $v = self::lastTwo('volume');
            if ($v && isset($v[1]['suspect_share'], $v[3]['suspect_share'])) {
                $x = $v[3]['suspect_share'] - $v[1]['suspect_share'];
                if (abs($x) >= 0.03) {
                    $add('wash', 'onchain', abs($x) * 100, 'Wash-like volume ' . ($x > 0 ? 'up' : 'down'),
                        Statements::share($v[3]['suspect_share']) . ' of token volume in Solana\'s busiest pools looks like wash trading, ' . self::pts($x) . ' in a day.', '/volume', $x > 0 ? 'down' : 'up', strtotime($v[2] . ' UTC'));
                }
            }
            $c = self::lastTwo('chains');
            if ($c && isset($c[1]['sol_share'], $c[3]['sol_share'])) {
                $x = $c[3]['sol_share'] - $c[1]['sol_share'];
                if (abs($x) >= 0.01) {
                    $add('chains', 'onchain', abs($x) * 200, 'Solana ' . ($x > 0 ? 'gained' : 'lost') . ' DEX share across chains',
                        'Solana carries ' . Statements::share($c[3]['sol_share']) . ' of the volume in the busiest pools of six chains, ' . self::pts($x) . ' in a day.', '/chains', $x > 0 ? 'up' : 'down', strtotime($c[2] . ' UTC'));
                }
            }
        });

        // Treasury companies: recorded daily here, compared with the day before.
        $safe(function () use ($add) {
            $tr = self::c('treasury_v1');
            if (!$tr || !$tr['known']) {
                return;
            }
            Snapshot::put('treasury', array('under' => (int) $tr['under'], 'below_nav' => (int) $tr['below_nav'], 'known' => (int) $tr['known'], 'price' => round($tr['price'], 2)));
            $t = self::lastTwo('treasury');
            if (!$t) {
                return;
            }
            foreach (array('under' => 'under water', 'below_nav' => 'worth less than their SOL') as $k => $what) {
                $x = $t[3][$k] - $t[1][$k];
                if ($x !== 0) {
                    $add('treasury_' . $k, 'capital', 3 + abs($x), ($x > 0 ? 'More' : 'Fewer') . ' SOL treasury companies ' . $what,
                        $t[3][$k] . ' of ' . $t[3]['known'] . ' public companies holding SOL are ' . $what . ', from ' . $t[1][$k] . ' the day before.', '/treasuries', $x > 0 ? 'down' : 'up', strtotime($t[2] . ' UTC'));
                }
            }
        });

        // The day's biggest mover, with its reason.
        $safe(function () use ($add) {
            $w = Why::data();
            if (!$w || empty($w['movers'])) {
                return;
            }
            $best = null;
            foreach ($w['movers'] as $m) {
                if ($best === null || abs($m['ch24']) > abs($best['ch24'])) {
                    $best = $m;
                }
            }
            $add('mover', 'market', min(10, abs($best['ch24']) * 10), ($best['symbol'] !== '' ? Display::cashtag($best['symbol']) : $best['name']) . ' ' . self::pct($best['ch24']) . ' in 24 hours',
                'The biggest Solana move among tokens worth $5M or more. Why, from the data: ' . $best['summary_lc'] . '.', '/why', $best['ch24'] > 0 ? 'up' : 'down', $w['updated']);
        });

        usort($items, function ($a, $b) {
            return $b['score'] < $a['score'] ? -1 : 1;
        });
        return array('updated' => time(), 'items' => array_slice($items, 0, 24), 'rules' => self::rules(), 'source' => 'Data provided by Coingecko. Compared day over day by Aftermint.');
    }
}
