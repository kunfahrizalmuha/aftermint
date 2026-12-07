<?php

/**
 * Solana treasury company risk tracker. Public companies that hold SOL on their balance sheet: how much, at what
 * average cost, how far SOL can fall before each one is under water, whether the stock trades below the SOL it
 * holds (mNAV under 1), and every purchase or sale with its source filing.
 *
 * Cost basis: the total entry value Coingecko reports when it has one. Otherwise it is rebuilt from the company's
 * transaction history: each purchase at its reported dollar value, or, when a filing gives no dollar value, at the
 * SOL daily price on the filing date (marked as estimated). Sales reduce cost at the running average.
 */
class Treasury
{
    const TTL = 43200; // 12 hours

    public static function cached()
    {
        $d = Cache::read('treasury_v1');
        return $d ? $d['v'] : null;
    }

    public static function stale()
    {
        $d = Cache::read('treasury_v1');
        return !$d || (time() - $d['t']) > self::TTL;
    }

    public static function data($force = false)
    {
        $d = Cache::read('treasury_v1');
        if (!$force && $d && (time() - $d['t']) <= self::TTL) {
            return $d['v'];
        }
        $lock = @fopen(Cache::file('treasury.lock'), 'c');
        if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) {
            return $d ? $d['v'] : null;
        }
        try {
            $v = self::build();
            Cache::put('treasury_v1', $v);
            return $v;
        } catch (Exception $ex) {
            am_log('treasury build failed: ' . $ex->getMessage());
            if ($d) {
                $old = $d['v'];
                $old['_stale'] = true;
                return $old;
            }
            throw $ex;
        } finally {
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

    private static function build()
    {
        $cg = CoinGecko::instance();
        $base = $cg->many(array(
            'list' => array('/companies/public_treasury/solana', array()),
            'ent1' => array('/entities/list', array('entity_type' => 'company', 'per_page' => 250, 'page' => 1)),
            'ent2' => array('/entities/list', array('entity_type' => 'company', 'per_page' => 250, 'page' => 2)),
            'sol' => array('/coins/solana/market_chart', array('vs_currency' => 'usd', 'days' => 'max', 'interval' => 'daily')),
        ), 4);
        if (!$base['list']['ok']) {
            throw new ApiError('Treasury list failed: ' . $base['list']['error'], $base['list']['status']);
        }
        $list = $base['list']['data'];

        // Daily SOL closes, by UTC day.
        $daily = array();
        if ($base['sol']['ok'] && isset($base['sol']['data']['prices'])) {
            foreach ($base['sol']['data']['prices'] as $p) {
                $daily[gmdate('Y-m-d', (int) ($p[0] / 1000))] = (float) $p[1];
            }
        }
        ksort($daily);

        // Entity ids by ticker.
        $ids = array();
        foreach (array('ent1', 'ent2') as $k) {
            if ($base[$k]['ok'] && is_array($base[$k]['data'])) {
                foreach ($base[$k]['data'] as $e) {
                    $ids[strtoupper((string) $e['symbol'])] = $e['id'];
                    $ids['name:' . strtolower((string) $e['name'])] = $e['id'];
                }
            }
        }

        $holdTotal = 0.0;
        $valTotal = 0.0;
        foreach ($list['companies'] as $c) {
            $holdTotal += (float) $c['total_holdings'];
            $valTotal += (float) $c['total_current_value_usd'];
        }
        $price = $holdTotal > 0 ? $valTotal / $holdTotal : (end($daily) ?: 0);

        // Details (mNAV) and transaction history for each company, in parallel.
        $reqs = array();
        foreach ($list['companies'] as $i => $c) {
            $id = self::idFor($c, $ids);
            if ($id) {
                $reqs['d' . $i] = array('/public_treasury/' . $id, array());
                $reqs['t' . $i] = array('/public_treasury/' . $id . '/transaction_history', array('per_page' => 250, 'page' => 1));
            }
        }
        $res = $reqs ? $cg->many($reqs, 8) : array();

        $rows = array();
        foreach ($list['companies'] as $i => $c) {
            $id = self::idFor($c, $ids);
            $det = isset($res['d' . $i]) && $res['d' . $i]['ok'] ? $res['d' . $i]['data'] : null;
            $txs = array();
            if (isset($res['t' . $i]) && $res['t' . $i]['ok'] && isset($res['t' . $i]['data']['transactions'])) {
                foreach ($res['t' . $i]['data']['transactions'] as $t) {
                    if (isset($t['coin_id']) && $t['coin_id'] !== 'solana') {
                        continue;
                    }
                    $txs[] = $t;
                }
            }
            $rows[] = self::company($c, $id, $det, $txs, $daily, $price);
        }
        usort($rows, function ($a, $b) {
            return $b['holdings'] < $a['holdings'] ? -1 : ($b['holdings'] > $a['holdings'] ? 1 : 0);
        });

        // What if SOL moves: how many companies, and how much SOL, would be under water.
        $ladder = array();
        foreach (array(-0.3, 0, 0.5, 1.0, 1.5, 2.0, 3.0) as $m) {
            $px = $price * (1 + $m);
            $n = 0;
            $sol = 0.0;
            foreach ($rows as $r) {
                if ($r['avg_cost'] !== null && $px < $r['avg_cost']) {
                    $n++;
                    $sol += $r['holdings'];
                }
            }
            $ladder[] = array('move' => $m, 'price' => $px, 'under' => $n, 'sol_under' => $sol);
        }

        $known = array_values(array_filter($rows, function ($r) {
            return $r['avg_cost'] !== null;
        }));
        $cost = 0.0;
        $held = 0.0;
        foreach ($known as $r) {
            $cost += $r['avg_cost'] * $r['holdings'];
            $held += $r['holdings'];
        }
        $series = array();
        $cut = gmdate('Y-m-d', time() - 400 * 86400);
        foreach ($daily as $d => $p) {
            if ($d >= $cut) {
                $series[] = array(strtotime($d . ' UTC'), round($p, 2));
            }
        }

        return array(
            'updated' => time(),
            'price' => $price,
            'sol_series' => $series,
            'total_holdings' => (float) $list['total_holdings'],
            'total_value' => (float) $list['total_value_usd'],
            'supply_share' => isset($list['market_cap_dominance']) ? (float) $list['market_cap_dominance'] / 100 : null,
            'companies' => $rows,
            'known' => count($known),
            'avg_cost' => $held > 0 ? $cost / $held : null,
            'under' => count(array_filter($known, function ($r) {
                return $r['pnl_pct'] < 0;
            })),
            'below_nav' => count(array_filter($rows, function ($r) {
                return $r['mnav'] !== null && $r['mnav'] < 1;
            })),
            'ladder' => $ladder,
        );
    }

    private static function idFor($c, $ids)
    {
        $sym = strtoupper((string) $c['symbol']);
        if (isset($ids[$sym])) {
            return $ids[$sym];
        }
        $nk = 'name:' . strtolower((string) $c['name']);
        return isset($ids[$nk]) ? $ids[$nk] : null;
    }

    private static function priceOn($daily, $ts)
    {
        $d = gmdate('Y-m-d', $ts);
        if (isset($daily[$d])) {
            return $daily[$d];
        }
        $best = null;
        foreach ($daily as $k => $p) {
            if ($k > $d) {
                break;
            }
            $best = $p;
        }
        return $best;
    }

    private static function company($c, $id, $det, $txs, $daily, $price)
    {
        $holdings = (float) $c['total_holdings'];
        $value = (float) $c['total_current_value_usd'];
        $entry = isset($c['total_entry_value_usd']) ? (float) $c['total_entry_value_usd'] : 0.0;

        // Oldest first for the running average.
        usort($txs, function ($a, $b) {
            return $a['date'] - $b['date'];
        });
        $units = 0.0;
        $cost = 0.0;
        $estimated = 0;
        $timeline = array();
        $sold = 0.0;
        $lastSell = null;
        foreach ($txs as $t) {
            $ts = (int) ($t['date'] / 1000);
            $chg = (float) $t['holding_net_change'];
            $usd = isset($t['transaction_value_usd']) ? (float) $t['transaction_value_usd'] : 0.0;
            $est = false;
            if ($usd <= 0 && $chg != 0) {
                $px = self::priceOn($daily, $ts);
                $usd = $px !== null ? abs($chg) * $px : 0.0;
                $est = true;
            }
            if ($chg > 0) {
                $cost += $usd;
                $units += $chg;
                $estimated += $est ? 1 : 0;
            } elseif ($chg < 0) {
                $avg = $units > 0 ? $cost / $units : 0;
                $cost -= $avg * min(abs($chg), $units);
                $units = max(0, $units + $chg);
                $sold += abs($chg);
                $lastSell = $ts;
            }
            $timeline[] = array('ts' => $ts, 'change' => $chg, 'balance' => isset($t['holding_balance']) ? (float) $t['holding_balance'] : null,
                'usd' => round($usd), 'estimated' => $est, 'per_sol' => $chg != 0 && $usd > 0 ? $usd / abs($chg) : null,
                'source' => isset($t['source_url']) ? (string) $t['source_url'] : '');
        }

        $avg = null;
        $basis = 'unknown';
        if ($entry > 0 && $holdings > 0) {
            $avg = $entry / $holdings;
            $basis = 'reported';
        } elseif ($units > 0 && $holdings > 0 && $units / $holdings >= 0.8) {
            $avg = $cost / $units;
            $basis = $estimated > 0 ? 'estimated' : 'filings';
        }
        $mnav = $det && isset($det['m_nav']) && $det['m_nav'] !== null ? (float) $det['m_nav'] : null;

        $pnlPct = $avg ? $price / $avg - 1 : null;
        // Stress, from three public facts. High: under water and either the stock trades below its SOL (pressure to
        // sell SOL to buy back shares) or it has already sold SOL recently. Watch: under water. Low: in profit.
        $signals = array();
        $under = $pnlPct !== null && $pnlPct < 0;
        if ($under) {
            $signals[] = 'under water';
        }
        if ($mnav !== null && $mnav < 1) {
            $signals[] = 'stock below its SOL';
        }
        if ($lastSell !== null && $lastSell > time() - 180 * 86400) {
            $signals[] = 'sold SOL in the last 6 months';
        }
        if ($holdings <= 0) {
            $level = 'exited';
        } elseif ($avg === null) {
            $level = 'unknown';
        } elseif ($under && count($signals) >= 2) {
            $level = 'high';
        } elseif ($under) {
            $level = 'watch';
        } else {
            $level = 'low';
        }

        $chart = array();
        foreach ($timeline as $t) {
            if ($t['balance'] !== null) {
                $chart[] = array($t['ts'], $t['balance']);
            }
        }
        return array(
            'id' => $id,
            'name' => (string) $c['name'],
            'symbol' => (string) $c['symbol'],
            'country' => (string) $c['country'],
            'holdings' => $holdings,
            'value' => $value,
            'supply_share' => isset($c['percentage_of_total_supply']) ? (float) $c['percentage_of_total_supply'] / 100 : null,
            'avg_cost' => $avg,
            'basis' => $basis,
            'cost' => $avg ? $avg * $holdings : null,
            'pnl' => $avg ? ($price - $avg) * $holdings : null,
            'pnl_pct' => $pnlPct,
            // How far SOL can fall before the holding is under water (negative: already under, by this much).
            'cushion' => $avg ? 1 - $avg / $price : null,
            'mnav' => $mnav,
            'per_share' => $det && isset($det['holdings'][0]['amount_per_share']) ? (float) $det['holdings'][0]['amount_per_share'] : null,
            'site' => $det && !empty($det['website_url']) ? (string) $det['website_url'] : '',
            'sold' => $sold,
            'last_sell' => $lastSell,
            'signals' => $signals,
            'level' => $level,
            'timeline' => array_reverse($timeline),
            'chart' => $chart,
        );
    }
}
