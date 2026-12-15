<?php

/**
 * Why it moved: for the day's biggest Solana movers, the reasons the data can actually show, each with its numbers.
 * Coingecko's AI Coin Insights is not open to this key, so nothing here is written by a model or guessed: the market
 * part comes from the token's beta to SOL, the sector part from the sector's day, then trading against the sector's
 * usual turnover, trending, listing age, all-time highs, large onchain trades and pool buy pressure.
 */
class Why
{
    const TTL = 600;

    private static function c($k)
    {
        $d = Cache::read($k);
        return $d ? $d['v'] : null;
    }

    private static function pct($x, $digits = 0)
    {
        $v = round($x * 100, $digits);
        return ($v > 0 ? '+' : ($v < 0 ? '-' : '')) . number_format(abs($v), $digits) . '%';
    }

    public static function data()
    {
        return Cache::remember('why_v1', self::TTL, function () {
            return Why::build();
        });
    }

    public static function build()
    {
        $r = self::c('recap_v3');
        $sec = Sectors::cached();
        if (!$r || !$sec) {
            return null;
        }
        $rows = array();
        foreach ($sec['rows'] as $x) {
            $rows[$x['id']] = $x;
        }
        $risk = array();
        try {
            $rk = Research::risk();
            foreach ($rk['rows'] as $x) {
                $risk[$x['id']] = $x;
            }
        } catch (Throwable $ex) {
            $risk = array();
        }
        $sol = isset($sec['sol']['ch24']) ? $sec['sol']['ch24'] / 100 : ($r['sol'] ? $r['sol']['ch24'] / 100 : null);
        // Typical turnover (24 h volume / market cap) per sector: the yardstick for "unusually busy".
        $turn = array();
        foreach ($rows as $x) {
            if ($x['mcap'] > 0 && $x['vol'] > 0) {
                $turn[$x['sector']][] = $x['vol'] / $x['mcap'];
            }
        }
        $medTurn = array();
        foreach ($turn as $k => $v) {
            sort($v);
            $medTurn[$k] = $v[(int) floor((count($v) - 1) / 2)];
        }
        $trending = array();
        $tr = self::c('trending_v1');
        if ($tr) {
            foreach ($tr['coins'] as $x) {
                $trending[$x['id']] = (int) $x['rank'];
            }
        }
        $listed = array();
        $li = self::c('listings_v1');
        if ($li && !empty($li['solana'])) {
            foreach ($li['solana'] as $x) {
                $listed[$x['id']] = (int) $x['listed'];
            }
        }
        $pools = array();
        $pl = self::c('pools_v1');
        if ($pl) {
            foreach ($pl['rows'] as $p) {
                $addr = isset($p['base']['address']) ? $p['base']['address'] : null;
                if ($addr && (!isset($pools[$addr]) || $p['vol'] > $pools[$addr]['vol'])) {
                    $pools[$addr] = $p;
                }
            }
        }
        $mints = CoinIndex::solAddresses();
        $now = time();

        $movers = array();
        foreach (array('gainers' => 1, 'losers' => -1) as $side => $dir) {
            foreach (array_slice($r[$side], 0, 5) as $c) {
                $movers[] = array('side' => $side, 'c' => $c);
            }
        }
        $out = array();
        foreach ($movers as $m) {
            $c = $m['c'];
            $id = $c['id'];
            $ch = $c['ch24'] / 100;
            $row = isset($rows[$id]) ? $rows[$id] : null;
            $reasons = array();

            // 1. The market's part, from beta to SOL.
            if ($sol !== null && isset($risk[$id]) && $risk[$id]['beta'] !== null) {
                $beta = $risk[$id]['beta'];
                $exp = $beta * $sol;
                $own = $ch - $exp;
                if (abs($exp) >= 0.5 * abs($ch) && $exp * $ch > 0) {
                    $reasons[] = array('kind' => 'market', 'w' => 3, 'short' => 'mostly the market',
                        'text' => 'Mostly the market: SOL moved ' . self::pct($sol, 1) . ', and this token usually moves ' . number_format($beta, 2) . 'x as much as SOL, which accounts for ' . self::pct($exp) . ' of its ' . self::pct($ch) . '.');
                } else {
                    $reasons[] = array('kind' => 'own', 'w' => 4, 'short' => 'its own move',
                        'text' => 'Its own move: with SOL at ' . self::pct($sol, 1) . ' and a beta of ' . number_format($beta, 2) . ', the market explains ' . self::pct($exp) . '; the other ' . self::pct($own) . ' is the token itself.');
                }
            } elseif ($sol !== null) {
                $reasons[] = array('kind' => 'own', 'w' => 2, 'short' => 'against SOL',
                    'text' => 'SOL moved ' . self::pct($sol, 1) . ' over the same 24 hours, so this move is ' . (abs($ch) > abs($sol) * 2 ? 'far bigger than the market\'s.' : 'in line with the market.'));
            }

            // 2. Its sector's day.
            if ($row && isset($sec['sectors'][$row['sector']])) {
                $s = $sec['sectors'][$row['sector']];
                if ($s['ret24'] !== null) {
                    if ($s['ret24'] * $ch > 0 && abs($s['ret24']) >= 0.04) {
                        // "Other moved too" reads as a typo, so the catch-all group is named by what it is.
                        $reasons[] = array('kind' => 'sector', 'w' => 2, 'short' => $s['name'] === 'Other' ? 'similar coins moved too' : 'the ' . $s['name'] . ' sector moved too',
                            'text' => 'Its sector moved with it: ' . $s['name'] . ' was ' . self::pct($s['ret24']) . ' over 24 hours.');
                    } else {
                        $reasons[] = array('kind' => 'sector', 'w' => 2, 'short' => 'against its sector',
                            'text' => 'Not a sector move: ' . $s['name'] . ' as a whole was ' . self::pct($s['ret24']) . '.');
                    }
                }
            }

            // 3. Trading against the sector's usual turnover.
            if ($c['mcap'] > 0 && $c['vol'] > 0 && $row && isset($medTurn[$row['sector']]) && $medTurn[$row['sector']] > 0) {
                $k = ($c['vol'] / $c['mcap']) / $medTurn[$row['sector']];
                if ($k >= 2) {
                    $reasons[] = array('kind' => 'volume', 'w' => 3, 'short' => 'heavy trading',
                        'text' => 'Heavy trading: ' . fmt_usd($c['vol']) . ' traded on a ' . fmt_usd($c['mcap']) . ' market cap, ' . number_format($k, 1) . 'x the usual turnover in its sector.');
                } elseif ($k <= 0.5) {
                    $reasons[] = array('kind' => 'volume', 'w' => 2, 'short' => 'thin trading',
                        'text' => 'Thin trading: only ' . fmt_usd($c['vol']) . ' traded, half or less of its sector\'s usual turnover, so a few orders can move the price.');
                }
            }

            // 4. Attention: trending on Coingecko, freshly listed.
            if (isset($trending[$id])) {
                $reasons[] = array('kind' => 'trending', 'w' => 3, 'short' => 'trending',
                    'text' => 'Trending on Coingecko right now, number ' . $trending[$id] . ' in searches.');
            }
            if (isset($listed[$id]) && $now - $listed[$id] < 30 * 86400) {
                $days = max(1, (int) round(($now - $listed[$id]) / 86400));
                $reasons[] = array('kind' => 'listing', 'w' => 2, 'short' => 'new listing',
                    'text' => 'A new listing: added to Coingecko ' . $days . ' day' . ($days === 1 ? '' : 's') . ' ago, when prices swing hardest.');
            }

            // 5. Where it sits against its all-time high.
            if ($row && $row['ath_date'] && $now - (int) $row['ath_date'] < 2 * 86400 && $ch > 0) {
                $reasons[] = array('kind' => 'ath', 'w' => 3, 'short' => 'new high',
                    'text' => 'A new all-time high in the last two days: no holders above it waiting to sell.');
            } elseif ($row && $row['ath_chg'] !== null && $row['ath_chg'] <= -85 && $ch > 0) {
                $reasons[] = array('kind' => 'ath', 'w' => 1, 'short' => 'bounce from a deep low',
                    'text' => 'A bounce from deep down: still ' . round(-$row['ath_chg']) . '% below its all-time high.');
            }

            // 6. Onchain: large trades and pool buy pressure.
            $mint = isset($mints[$id]) ? $mints[$id] : null;
            if ($mint && isset($pools[$mint]) && $pools[$mint]['txs'] > 0) {
                $p = $pools[$mint];
                $bs = $p['buys'] / $p['txs'];
                if ($bs >= 0.58 || $bs <= 0.42) {
                    $reasons[] = array('kind' => 'pool', 'w' => 2, 'short' => $bs >= 0.5 ? 'buyers in its pool' : 'sellers in its pool',
                        'text' => round($bs * 100) . '% of trades in its busiest pool (' . $p['dex_name'] . ', ' . $p['name'] . ') were buys, from ' . fmt_int($p['buyers']) . ' buyers and ' . fmt_int($p['sellers']) . ' sellers.');
                }
            }
            if ($mint) {
                try {
                    // Trades of $1,000 or more (the largest size the trades feed filters on), over the span it returns.
                    $f = Flow::trades($mint, 1000);
                    $w = $f['window'];
                    if ($w['trades'] >= 3 && $w['seconds'] > 0) {
                        $net = $w['net_usd'];
                        $span = Statements::words($w['seconds']);
                        $lean = ($w['buy_usd'] + $w['sell_usd']) > 0 ? $w['buy_usd'] / ($w['buy_usd'] + $w['sell_usd']) : 0.5;
                        $reasons[] = array('kind' => 'whales', 'w' => ($lean >= 0.62 || $lean <= 0.38) ? 3 : 1, 'short' => $lean >= 0.5 ? 'bigger buyers' : 'bigger sellers',
                            'text' => 'Trades of $1,000 or more over the last ' . $span . ': ' . fmt_int($w['trades']) . ' of them, ' . fmt_usd($w['buy_usd']) . ' bought and ' . fmt_usd($w['sell_usd']) . ' sold, net ' . ($net >= 0 ? '+' : '-') . fmt_usd(abs($net)) . '.');
                    }
                } catch (Throwable $ex) {
                    am_log('why trades ' . $id . ': ' . $ex->getMessage());
                }
            }

            usort($reasons, function ($a, $b) {
                return $b['w'] - $a['w'];
            });
            $short = array_map(function ($x) { return $x['short']; }, array_slice($reasons, 0, 3));
            $out[] = array(
                'id' => $id, 'symbol' => Display::safeSymbol($c['symbol'], $c['name']), 'name' => Display::safeName($c['name']), 'image' => $c['image'], 'side' => $m['side'],
                'price' => $c['price'], 'mcap' => $c['mcap'], 'vol' => $c['vol'], 'ch24' => $ch,
                'sector' => $row && isset($sec['sectors'][$row['sector']]) ? $sec['sectors'][$row['sector']]['name'] : null,
                'mint' => $mint,
                'summary' => $short ? ucfirst(implode(', ', $short)) . '.' : 'Not enough data to say why.',
                // The same phrases mid-sentence: sector names keep their capitals.
                'summary_lc' => $short ? implode(', ', $short) : 'not enough data to say why',
                'reasons' => $reasons,
            );
        }
        return array('updated' => time(), 'sol' => $sol, 'movers' => $out, 'source' => 'Data provided by Coingecko: markets, categories, trending, onchain pools and trades. No model writes these reasons.');
    }
}
