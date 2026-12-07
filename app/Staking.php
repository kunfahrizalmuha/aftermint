<?php

/**
 * Liquid staking on Solana: every Solana liquid staking token Coingecko lists, its market share, the SOL it holds
 * (market cap / SOL price), its exchange rate to SOL, and an implied yield: how much its price grew against SOL over
 * the last year (or 200 days, annualized). A token that only tracks SOL plus rewards grows at its staking yield, so the
 * implied yield is a cross-check from market prices, noisy when a token trades at a premium or discount.
 */
class Staking
{
    public static function data()
    {
        return Cache::remember('staking_v1', 3600, function () {
            return Staking::build();
        });
    }

    public static function build()
    {
        $cg = CoinGecko::instance();
        $res = $cg->many(array(
            'lst' => array('/coins/markets', array('vs_currency' => 'usd', 'category' => 'liquid-staking-tokens', 'order' => 'market_cap_desc', 'per_page' => 250, 'page' => 1, 'price_change_percentage' => '30d,200d,1y')),
            'sol' => array('/coins/markets', array('vs_currency' => 'usd', 'ids' => 'solana', 'price_change_percentage' => '30d,200d,1y')),
        ), 2);
        if (!$res['lst']['ok'] || !$res['sol']['ok'] || empty($res['sol']['data'][0])) {
            throw new ApiError('Staking markets failed', 0);
        }
        $sol = $res['sol']['data'][0];
        $sp = (float) $sol['current_price'];
        $sch = function ($k) use ($sol) {
            return isset($sol[$k]) && $sol[$k] !== null ? (float) $sol[$k] / 100 : null;
        };
        $s200 = $sch('price_change_percentage_200d_in_currency');
        $s1y = $sch('price_change_percentage_1y_in_currency');
        $addr = CoinIndex::solAddresses();
        $rows = array();
        $totSol = 0.0;
        foreach ($res['lst']['data'] as $c) {
            $p = (float) $c['current_price'];
            if (!isset($addr[$c['id']]) || $sp <= 0 || $p <= 0) {
                continue;
            }
            $ratio = $p / $sp;
            if ($ratio < 0.98 || $ratio > 1.6 || (float) $c['market_cap'] < 1e6) {
                continue; // not a SOL staking token
            }
            $apy = function ($ch, $sch, $days) {
                if ($ch === null || $sch === null) {
                    return null;
                }
                $r = (1 + $ch) / (1 + $sch) - 1;
                return pow(1 + $r, 365 / $days) - 1;
            };
            $cc = function ($k) use ($c) {
                return isset($c[$k]) && $c[$k] !== null ? (float) $c[$k] / 100 : null;
            };
            $y1 = $apy($cc('price_change_percentage_1y_in_currency'), $s1y, 365);
            $y200 = $apy($cc('price_change_percentage_200d_in_currency'), $s200, 200);
            $solHeld = (float) $c['market_cap'] / $sp;
            $rows[] = array('id' => $c['id'], 'symbol' => (string) $c['symbol'], 'name' => (string) $c['name'], 'image' => (string) $c['image'],
                'mcap' => (float) $c['market_cap'], 'sol_held' => $solHeld, 'ratio' => $ratio, 'vol' => (float) $c['total_volume'],
                'apy' => $y1 !== null ? $y1 : $y200, 'apy_window' => $y1 !== null ? '1 year' : ($y200 !== null ? '200 days' : null));
            $totSol += $solHeld;
        }
        usort($rows, function ($a, $b) {
            return $b['sol_held'] < $a['sol_held'] ? -1 : 1;
        });
        $apys = array();
        foreach ($rows as &$r) {
            $r['share'] = $totSol > 0 ? $r['sol_held'] / $totSol : null;
            $r['noisy'] = $r['apy'] === null || $r['apy'] < 0 || $r['apy'] > 0.2;
            if (!$r['noisy'] && $r['sol_held'] >= 100000) {
                $apys[] = $r['apy'];
            }
        }
        unset($r);
        $circ = isset($sol['circulating_supply']) ? (float) $sol['circulating_supply'] : null;
        Snapshot::put('staking', array('sol' => round($totSol), 'lsts' => count($rows)));
        return array(
            'updated' => time(),
            'sol_price' => $sp,
            'sol_circ' => $circ,
            'total_sol' => $totSol,
            'share_of_supply' => $circ ? $totSol / $circ : null,
            'median_apy' => Snapshot::median($apys),
            'rows' => $rows,
            'history' => Snapshot::history('staking', 120),
        );
    }
}
