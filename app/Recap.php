<?php

/**
 * Daily market recap: SOL, the biggest Solana movers, where volume went, sector moves, today's launches and fresh
 * graduations, and the treasury companies. Feeds the recap page, its 60 second video and its X thread.
 * Every line comes from Coingecko data read in the last few minutes, or from the census and the early read.
 */
class Recap
{
    public static function data()
    {
        return Cache::remember('recap_v3', 600, function () {
            return Recap::build();
        });
    }

    /** What the page and the API show: the cached build plus a thread written for this host. */
    public static function view()
    {
        $d = self::data();
        $d['thread'] = self::thread($d);
        return $d;
    }

    public static function build()
    {
        $cg = CoinGecko::instance();
        $ctx = array();
        try {
            $ctx = Market::context();
        } catch (Throwable $ex) {
            $ctx = array();
        }

        // Solana tokens right now: two pages of the Solana Ecosystem category, home chain Solana only.
        $home = Cache::get('coin_home_v1', 7 * 86400);
        if (!is_array($home)) {
            $s = Sectors::data();
            $home = Cache::get('coin_home_v1', 7 * 86400);
            if (!is_array($home)) {
                $home = array();
            }
        }
        $res = $cg->many(array(
            'p1' => array('/coins/markets', array('vs_currency' => 'usd', 'category' => 'solana-ecosystem', 'order' => 'market_cap_desc', 'per_page' => 250, 'page' => 1, 'price_change_percentage' => '24h')),
            'p2' => array('/coins/markets', array('vs_currency' => 'usd', 'category' => 'solana-ecosystem', 'order' => 'market_cap_desc', 'per_page' => 250, 'page' => 2, 'price_change_percentage' => '24h')),
        ), 2);
        $meta = Cache::get('coin_meta_v1', 365 * 86400);
        $coins = array();
        $sol = null;
        foreach ($res as $r) {
            if (!$r['ok']) {
                continue;
            }
            foreach ($r['data'] as $c) {
                if ($c['id'] === 'solana') {
                    $sol = $c;
                    continue;
                }
                if (!isset($home[$c['id']]) || preg_match('/USD/i', (string) $c['symbol'])) {
                    continue;
                }
                if (is_array($meta) && isset($meta[$c['id']]) && preg_match(Sectors::EXCLUDE, implode('; ', $meta[$c['id']]['c']))) {
                    continue; // staking receipts and stablecoins move with SOL or the dollar
                }
                $ch = isset($c['price_change_percentage_24h_in_currency']) ? $c['price_change_percentage_24h_in_currency'] : null;
                $coins[] = array('id' => $c['id'], 'symbol' => strtoupper(Display::safeSymbol((string) $c['symbol'], (string) $c['name'])), 'name' => Display::safeName((string) $c['name']), 'image' => (string) $c['image'],
                    'price' => (float) $c['current_price'], 'mcap' => (float) $c['market_cap'], 'vol' => (float) $c['total_volume'],
                    'ch24' => $ch === null ? null : (float) $ch);
            }
        }
        $liquid = array_values(array_filter($coins, function ($c) {
            return $c['mcap'] >= 5e6 && $c['vol'] >= 250000 && $c['ch24'] !== null;
        }));
        $up = $liquid;
        usort($up, function ($a, $b) {
            return $b['ch24'] < $a['ch24'] ? -1 : ($b['ch24'] > $a['ch24'] ? 1 : 0);
        });
        $down = array_values(array_filter(array_reverse($up), function ($c) {
            return $c['ch24'] < 0;
        }));
        $up = array_values(array_filter($up, function ($c) {
            return $c['ch24'] > 0;
        }));
        $byVol = $coins;
        usort($byVol, function ($a, $b) {
            return $b['vol'] < $a['vol'] ? -1 : ($b['vol'] > $a['vol'] ? 1 : 0);
        });
        $totalVol = 0.0;
        foreach ($coins as $c) {
            $totalVol += $c['vol'];
        }

        // Sectors over the last day.
        $sectors = array();
        $sd = Sectors::cached();
        if ($sd) {
            foreach ($sd['sectors'] as $k => $s) {
                if ($k === 'other' || $s['ret24'] === null) {
                    continue;
                }
                $sectors[] = array('key' => $k, 'name' => $s['name'], 'color' => $s['color'], 'ret24' => $s['ret24'],
                    'share_change' => $s['share']['d1'] === null ? null : $s['share']['now'] - $s['share']['d1'], 'share' => $s['share']['now']);
            }
            usort($sectors, function ($a, $b) {
                return $b['ret24'] < $a['ret24'] ? -1 : 1;
            });
        }

        // Launches today (early read) and yesterday for comparison.
        $today = gmdate('Y-m-d');
        $launch = null;
        $e = Early::day($today);
        $ey = Early::day(gmdate('Y-m-d', time() - 86400));
        if ($e) {
            $topLaunch = null;
            foreach ($e['top'] as $t) {
                if (!Display::lookalike($t['name'], $t['symbol']) && Display::safeName($t['name']) !== 'Name hidden (offensive)') {
                    $topLaunch = $t;
                    break;
                }
            }
            $hoursIn = max(1, ($e['last_window'] - strtotime($today . ' UTC')) / 3600);
            $launch = array('n' => $e['n'], 'hours' => round($hoursIn, 1), 'second_hour' => $e['second_hour'], 'busy' => $e['busy'],
                'per_hour' => $e['n'] / $hoursIn, 'yesterday' => $ey ? $ey['n'] : null,
                'yesterday_per_hour' => $ey && $ey['windows'] ? $ey['n'] / ($ey['windows'] / 4) : null,
                'top' => $topLaunch ? array('name' => Display::safeName($topLaunch['name']), 'symbol' => Display::safeSymbol($topLaunch['symbol'], $topLaunch['name']), 'address' => $topLaunch['address'], 'vol' => $topLaunch['vol'], 'traders' => $topLaunch['traders']) : null);
        }

        // Graduations: the full count of the latest complete census day, plus the newest graduation pools
        // (the live board reads the newest 100 pools on graduation DEXes, so that list covers the last hours only).
        $grads = null;
        $board = Stats::board();
        if ($board && empty($board['empty'])) {
            $days = $board['daily'];
            krsort($days);
            foreach ($days as $d => $v) {
                if ($v['all']['slices'] >= 96) {
                    $grads = array('day' => $d, 'n' => (int) $v['all']['grad'], 'launches' => (int) $v['all']['n'], 'rate' => $v['all']['grad_rate'], 'top' => array(), 'recent' => 0, 'window_h' => null);
                    break;
                }
            }
        }
        try {
            $tr = Trenches::data(array('graduated'));
            $cards = isset($tr['columns']['graduated']['cards']) ? $tr['columns']['graduated']['cards'] : array();
            $cards = array_values(array_filter($cards, function ($c) {
                return empty($c['lookalike']) && $c['name'] !== 'Name hidden (offensive)';
            }));
            $oldest = null;
            foreach ($cards as $c) {
                $g = $c['graduated_at'] ? $c['graduated_at'] : $c['created'];
                $oldest = $oldest === null ? $g : min($oldest, $g);
            }
            usort($cards, function ($a, $b) {
                return $b['vol_h24'] < $a['vol_h24'] ? -1 : 1;
            });
            if ($grads === null) {
                $grads = array('day' => null, 'n' => null, 'launches' => null, 'rate' => null);
            }
            $grads['recent'] = count($cards);
            $grads['window_h'] = $oldest ? max(1, (int) ceil((time() - $oldest) / 3600)) : null;
            $grads['top'] = array_map(function ($c) {
                return array('name' => $c['name'], 'symbol' => $c['symbol'], 'address' => $c['address'], 'vol24' => $c['vol_h24'], 'fdv' => $c['fdv'], 'dest' => $c['dest']);
            }, array_slice($cards, 0, 4));
        } catch (Throwable $ex) {
            // keep the census count
        }

        // Treasury companies.
        $tre = Treasury::cached();
        $treasury = $tre ? array('companies' => count(array_filter($tre['companies'], function ($c) {
            return $c['holdings'] > 0;
        })), 'holdings' => $tre['total_holdings'], 'under' => $tre['under'], 'known' => $tre['known'], 'avg_cost' => $tre['avg_cost'], 'below_nav' => $tre['below_nav']) : null;

        $solOut = null;
        if (isset($ctx['sol'])) {
            $solOut = array('price' => (float) $ctx['sol']['usd'], 'ch24' => $ctx['sol']['change24h'] !== null ? (float) $ctx['sol']['change24h'] : null);
        } elseif ($sol) {
            $solOut = array('price' => (float) $sol['current_price'], 'ch24' => isset($sol['price_change_percentage_24h_in_currency']) ? (float) $sol['price_change_percentage_24h_in_currency'] : null);
        }
        if ($sol && $solOut) {
            $solOut['vol24'] = (float) $sol['total_volume'];
            $solOut['mcap'] = (float) $sol['market_cap'];
        }

        $trending = array();
        if (!empty($ctx['trending'])) {
            foreach (array_slice($ctx['trending'], 0, 5) as $t) {
                $trending[] = array('name' => $t['name'], 'symbol' => $t['symbol'], 'address' => $t['address'], 'vol24' => $t['vol24'], 'change24h' => $t['change24h']);
            }
        }

        $out = array(
            'updated' => time(),
            'date' => $today,
            'sol' => $solOut,
            'gainers' => array_slice($up, 0, 5),
            'losers' => array_slice($down, 0, 5),
            'volume' => array('total' => $totalVol, 'coins' => count($coins), 'leaders' => array_slice($byVol, 0, 5)),
            'sectors' => $sectors,
            'launches' => $launch,
            'graduations' => $grads,
            'trending' => $trending,
            'treasury' => $treasury,
        );
        return $out;
    }

    private static function signed($pct)
    {
        if ($pct === null) {
            return 'flat';
        }
        $v = round($pct);
        return ($v > 0 ? '+' : ($v < 0 ? "-" : '')) . abs($v) . '%';
    }

    /** The recap as an X thread. Posts stay under 280 characters. */
    public static function thread($d)
    {
        $s = function ($x) {
            return Recap::signedPublic($x);
        };
        $date = gmdate('M j', $d['updated']);
        $t = array();
        $head = 'Solana today, ' . $date . ($d['sol'] ? "\n\nSOL " . fmt_usd($d['sol']['price']) . ' (' . self::signed($d['sol']['ch24']) . ' 24h)' : '');
        if ($d['launches']) {
            $head .= "\n" . fmt_int($d['launches']['n']) . ' tokens launched on Solana launchpads so far today';
        }
        if ($d['graduations'] && $d['graduations']['n'] !== null) {
            $head .= "\n" . fmt_int($d['graduations']['n']) . ' graduated on ' . gmdate('M j', strtotime($d['graduations']['day'] . ' UTC')) . ', the last full census day';
        }
        $t[] = $head . "\n\nThe 60 second recap:";
        if ($d['gainers'] || $d['losers']) {
            $lines = array();
            foreach (array_slice($d['gainers'], 0, 4) as $c) {
                $lines[] = '$' . $c['symbol'] . ' ' . self::signed($c['ch24']);
            }
            $low = array();
            foreach (array_slice($d['losers'], 0, 3) as $c) {
                $low[] = '$' . $c['symbol'] . ' ' . self::signed($c['ch24']);
            }
            $t[] = "Biggest Solana movers (24h, $5M+ market cap):\n\nUp: " . implode(', ', $lines) . ($low ? "\nDown: " . implode(', ', $low) : '');
        }
        if ($d['volume']['leaders']) {
            $lines = array();
            foreach (array_slice($d['volume']['leaders'], 0, 4) as $c) {
                $lines[] = '$' . $c['symbol'] . ' ' . fmt_usd($c['vol']);
            }
            $t[] = 'Where the volume went: ' . fmt_usd($d['volume']['total']) . ' across ' . fmt_int($d['volume']['coins']) . " Solana tokens.\n\n" . implode("\n", $lines);
        }
        if ($d['sectors']) {
            $best = $d['sectors'][0];
            $worst = $d['sectors'][count($d['sectors']) - 1];
            $t[] = 'Sectors over the day: ' . $best['name'] . ' led (' . self::signed($best['ret24'] * 100) . '), ' . $worst['name'] . ' lagged (' . self::signed($worst['ret24'] * 100) . ').';
        }
        if ($d['launches'] && $d['launches']['second_hour'] !== null) {
            $l = $d['launches'];
            $t[] = 'Launches: ' . fmt_int($l['n']) . ' so far today, about ' . fmt_int(round($l['per_hour'])) . ' an hour. ' . fmt_pct($l['second_hour']) . ' still traded in their second hour.'
                . ($d['graduations'] && $d['graduations']['top'] ? ' Top fresh graduate by volume: $' . $d['graduations']['top'][0]['symbol'] . ' (' . fmt_usd($d['graduations']['top'][0]['vol24']) . ').' : '');
        }
        if ($d['treasury']) {
            $tr = $d['treasury'];
            $t[] = 'Treasury check: ' . round($tr['holdings'] / 1e6, 1) . 'M SOL sit with ' . $tr['companies'] . ' public companies. Average cost ' . fmt_usd_whole($tr['avg_cost']) . ', so ' . $tr['under'] . ' of ' . $tr['known'] . ' are under water at today\'s price.';
        }
        $t[] = 'Full recap, video and data: ' . am_abs('/recap') . "\n\nData: @coingecko";
        return array_map(function ($x) {
            return mb_strlen($x) > 280 ? mb_substr($x, 0, 277) . '...' : $x;
        }, $t);
    }

    public static function signedPublic($pct)
    {
        return self::signed($pct);
    }
}
