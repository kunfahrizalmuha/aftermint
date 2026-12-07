<?php

/**
 * Perpetual futures on SOL and Solana tokens across the largest derivatives venues on Coingecko
 * (/derivatives/exchanges/{id}?include_tickers=unexpired): open interest, volume, funding rates, basis, and open
 * interest against market cap (how much leverage sits on a token relative to its size).
 */
class Perps
{
    public static $VENUES = array('binance_futures' => 'Binance', 'bybit' => 'Bybit', 'okex_swap' => 'OKX', 'hyperliquid' => 'Hyperliquid', 'gate_futures' => 'Gate', 'mxc_futures' => 'MEXC');

    public static function data()
    {
        return Cache::remember('perps_v1', 1800, function () {
            return Perps::build();
        });
    }

    public static function build()
    {
        $cg = CoinGecko::instance();
        $old = $cg->timeout;
        $cg->timeout = max($old, 40);
        $reqs = array();
        foreach (self::$VENUES as $id => $name) {
            $reqs[$id] = array('/derivatives/exchanges/' . $id, array('include_tickers' => 'unexpired'));
        }
        $res = $cg->many($reqs, 3);
        $cg->timeout = $old;

        $s = Sectors::cached();
        $uni = array('solana' => array('symbol' => 'SOL', 'name' => 'Solana', 'image' => $s && $s['sol'] ? $s['sol']['image'] : null, 'mcap' => $s && $s['sol'] ? $s['sol']['mcap'] : null, 'sector' => null));
        if ($s) {
            foreach ($s['rows'] as $r) {
                $uni[$r['id']] = array('symbol' => $r['symbol'], 'name' => $r['name'], 'image' => $r['image'], 'mcap' => $r['mcap'], 'sector' => $r['sector']);
            }
        }
        $coins = array();
        $solRows = array();
        $venuesOk = 0;
        foreach ($res as $vid => $r) {
            if (!$r['ok'] || empty($r['data']['tickers'])) {
                continue;
            }
            $venuesOk++;
            foreach ($r['data']['tickers'] as $t) {
                if (empty($t['coin_id']) || !isset($uni[$t['coin_id']]) || $t['contract_type'] !== 'perpetual') {
                    continue;
                }
                $oi = isset($t['open_interest_usd']) ? (float) $t['open_interest_usd'] : 0.0;
                $vol = isset($t['converted_volume']['usd']) ? (float) $t['converted_volume']['usd'] : 0.0;
                $fr = isset($t['funding_rate']) && $t['funding_rate'] !== null ? (float) $t['funding_rate'] : null;
                $basis = isset($t['index_basis_percentage']) ? (float) $t['index_basis_percentage'] : null;
                $k = $t['coin_id'];
                if (!isset($coins[$k])) {
                    $coins[$k] = array('id' => $k, 'oi' => 0.0, 'vol' => 0.0, 'fw' => 0.0, 'fwo' => 0.0, 'venues' => array(), 'pairs' => 0) + $uni[$k];
                }
                $coins[$k]['oi'] += $oi;
                $coins[$k]['vol'] += $vol;
                $coins[$k]['pairs']++;
                $coins[$k]['venues'][self::$VENUES[$vid]] = true;
                if ($fr !== null && $oi > 0) {
                    $coins[$k]['fw'] += $fr * $oi;
                    $coins[$k]['fwo'] += $oi;
                }
                if ($k === 'solana') {
                    $solRows[] = array('venue' => self::$VENUES[$vid], 'pair' => (string) $t['symbol'], 'oi' => $oi, 'vol' => $vol, 'funding' => $fr, 'basis' => $basis, 'last' => isset($t['last']) ? (float) $t['last'] : null);
                }
            }
        }
        if (!$venuesOk) {
            throw new ApiError('No derivatives venue answered', 0);
        }
        $list = array();
        $totOi = 0.0;
        $neg = 0;
        foreach ($coins as $c) {
            $c['funding'] = $c['fwo'] > 0 ? $c['fw'] / $c['fwo'] : null;
            $c['oi_mcap'] = $c['mcap'] ? $c['oi'] / $c['mcap'] : null;
            $c['venues'] = array_keys($c['venues']);
            unset($c['fw'], $c['fwo']);
            if ($c['oi'] < 1e5) {
                continue;
            }
            if ($c['funding'] !== null && $c['funding'] < 0) {
                $neg++;
            }
            $totOi += $c['oi'];
            $list[] = $c;
        }
        usort($list, function ($a, $b) {
            return $b['oi'] < $a['oi'] ? -1 : 1;
        });
        usort($solRows, function ($a, $b) {
            return $b['oi'] < $a['oi'] ? -1 : 1;
        });
        $sol = isset($coins['solana']) ? $coins['solana'] : null;
        Snapshot::put('perps', array('sol_oi' => $sol ? round($sol['oi']) : null, 'sol_funding' => $sol && $sol['fwo'] > 0 ? $sol['fw'] / $sol['fwo'] : null, 'total_oi' => round($totOi)));
        return array(
            'updated' => time(),
            'venues' => array_values(self::$VENUES),
            'venues_ok' => $venuesOk,
            'total_oi' => $totOi,
            'coins' => $list,
            'negative' => $neg,
            'sol_rows' => $solRows,
            'history' => Snapshot::history('perps', 120),
        );
    }
}
