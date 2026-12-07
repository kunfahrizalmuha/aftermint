<?php

/**
 * SOL against the whole market: SOL's share of total crypto market cap over a year (/global/market_cap_chart and
 * SOL's market cap history), and the SOL/BTC and SOL/ETH price ratios from /coins/{id}/market_chart.
 */
class Dominance
{
    public static function data()
    {
        return Cache::remember('dominance_v1', 10800, function () {
            return Dominance::build();
        });
    }

    public static function build()
    {
        $cg = CoinGecko::instance();
        $chart = array('vs_currency' => 'usd', 'days' => 365, 'interval' => 'daily');
        $res = $cg->many(array(
            'g' => array('/global', array()),
            'gc' => array('/global/market_cap_chart', array('vs_currency' => 'usd', 'days' => 365)),
            'sol' => array('/coins/solana/market_chart', $chart),
            'btc' => array('/coins/bitcoin/market_chart', $chart),
            'eth' => array('/coins/ethereum/market_chart', $chart),
        ), 5);
        if (!$res['g']['ok'] || !$res['sol']['ok']) {
            throw new ApiError('Global data failed', 0);
        }
        $g = $res['g']['data']['data'];
        $byDay = function ($pts) {
            $out = array();
            foreach ($pts as $p) {
                $out[gmdate('Y-m-d', (int) ($p[0] / 1000))] = (float) $p[1];
            }
            return $out;
        };
        $total = $res['gc']['ok'] && !empty($res['gc']['data']['market_cap_chart']['market_cap']) ? $byDay($res['gc']['data']['market_cap_chart']['market_cap']) : array();
        $solMc = $byDay($res['sol']['data']['market_caps']);
        $solPx = $byDay($res['sol']['data']['prices']);
        $btcPx = $res['btc']['ok'] ? $byDay($res['btc']['data']['prices']) : array();
        $ethPx = $res['eth']['ok'] ? $byDay($res['eth']['data']['prices']) : array();
        $dom = array();
        $rb = array();
        $re = array();
        foreach ($solPx as $d => $px) {
            $ts = strtotime($d . ' UTC');
            if (isset($total[$d], $solMc[$d]) && $total[$d] > 0) {
                $dom[] = array($ts, $solMc[$d] / $total[$d] * 100);
            }
            if (isset($btcPx[$d]) && $btcPx[$d] > 0) {
                $rb[] = array($ts, $px / $btcPx[$d]);
            }
            if (isset($ethPx[$d]) && $ethPx[$d] > 0) {
                $re[] = array($ts, $px / $ethPx[$d]);
            }
        }
        $ago = function ($series, $days) {
            if (!$series) {
                return null;
            }
            $target = time() - $days * 86400;
            $best = null;
            foreach ($series as $p) {
                if ($best === null || abs($p[0] - $target) < abs($best[0] - $target)) {
                    $best = $p;
                }
            }
            return $best ? $best[1] : null;
        };
        $now = isset($g['market_cap_percentage']['sol']) ? (float) $g['market_cap_percentage']['sol'] : ($dom ? end($dom)[1] : null);
        $chg = function ($series, $now, $days) use ($ago) {
            $then = $ago($series, $days);
            return $then && $now !== null ? $now / $then - 1 : null;
        };
        $rbNow = $rb ? end($rb)[1] : null;
        $reNow = $re ? end($re)[1] : null;
        $out = array(
            'updated' => time(),
            'total_mcap' => isset($g['total_market_cap']['usd']) ? (float) $g['total_market_cap']['usd'] : null,
            'total_ch24' => isset($g['market_cap_change_percentage_24h_usd']) ? (float) $g['market_cap_change_percentage_24h_usd'] / 100 : null,
            'dom' => array('sol' => $now, 'btc' => isset($g['market_cap_percentage']['btc']) ? (float) $g['market_cap_percentage']['btc'] : null, 'eth' => isset($g['market_cap_percentage']['eth']) ? (float) $g['market_cap_percentage']['eth'] : null),
            'dom_ago' => array('30' => $ago($dom, 30), '90' => $ago($dom, 90), '365' => $ago($dom, 365), 'max' => $dom ? max(array_map(function ($p) { return $p[1]; }, $dom)) : null),
            'sol_btc' => array('now' => $rbNow, 'ch30' => $chg($rb, $rbNow, 30), 'ch90' => $chg($rb, $rbNow, 90), 'ch365' => $chg($rb, $rbNow, 365)),
            'sol_eth' => array('now' => $reNow, 'ch30' => $chg($re, $reNow, 30), 'ch90' => $chg($re, $reNow, 90), 'ch365' => $chg($re, $reNow, 365)),
            'series' => array('dom' => $dom, 'sol_btc' => $rb, 'sol_eth' => $re),
            'top' => isset($g['market_cap_percentage']) ? array_slice($g['market_cap_percentage'], 0, 10, true) : array(),
            'coins' => isset($g['active_cryptocurrencies']) ? (int) $g['active_cryptocurrencies'] : null,
        );
        Snapshot::put('dominance', array('sol' => $now, 'sol_btc' => $rbNow));
        return $out;
    }
}
