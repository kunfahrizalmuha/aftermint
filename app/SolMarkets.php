<?php

/**
 * Where SOL trades: every SOL market Coingecko tracks (/coins/solana/tickers with depth), centralized exchanges and
 * DEXes, by volume, quote currency, bid-ask spread and the dollars it takes to move the price 2% up or down.
 */
class SolMarkets
{
    public static function data()
    {
        return Cache::remember('solmarkets_v1', 1800, function () {
            return SolMarkets::build();
        });
    }

    public static function build()
    {
        $cg = CoinGecko::instance();
        $reqs = array();
        for ($p = 1; $p <= 3; $p++) {
            $reqs['p' . $p] = array('/coins/solana/tickers', array('depth' => 'true', 'order' => 'volume_desc', 'page' => $p));
        }
        $res = $cg->many($reqs, 3);
        $rows = array();
        foreach ($res as $r) {
            if (!$r['ok'] || empty($r['data']['tickers'])) {
                continue;
            }
            foreach ($r['data']['tickers'] as $t) {
                if (!empty($t['is_anomaly']) || !empty($t['is_stale'])) {
                    continue;
                }
                $vol = isset($t['converted_volume']['usd']) ? (float) $t['converted_volume']['usd'] : 0.0;
                if ($vol <= 0) {
                    continue;
                }
                $base = (string) $t['base'];
                $target = (string) $t['target'];
                // DEX markets name tokens by their mint address and link to a token page.
                $dex = strlen($base) >= 32 || strlen($target) >= 32 || !empty($t['token_info_url']);
                $quote = $dex ? self::quoteName($t) : strtoupper($target);
                $rows[] = array('venue' => (string) $t['market']['name'], 'venue_id' => (string) $t['market']['identifier'], 'dex' => $dex, 'quote' => $quote,
                    'vol' => $vol, 'spread' => isset($t['bid_ask_spread_percentage']) && $t['bid_ask_spread_percentage'] !== null ? (float) $t['bid_ask_spread_percentage'] : null,
                    'up2' => isset($t['cost_to_move_up_usd']) && $t['cost_to_move_up_usd'] !== null ? (float) $t['cost_to_move_up_usd'] : null,
                    'down2' => isset($t['cost_to_move_down_usd']) && $t['cost_to_move_down_usd'] !== null ? (float) $t['cost_to_move_down_usd'] : null,
                    'price' => isset($t['converted_last']['usd']) ? (float) $t['converted_last']['usd'] : null,
                    'trust' => isset($t['trust_score']) ? $t['trust_score'] : null);
            }
        }
        if (!$rows) {
            throw new ApiError('No SOL tickers', 0);
        }
        $tot = 0.0;
        $cex = 0.0;
        $venues = array();
        $quotes = array();
        $spreads = array();
        $depth = 0.0;
        foreach ($rows as $r) {
            $tot += $r['vol'];
            if (!$r['dex']) {
                $cex += $r['vol'];
            }
            $k = $r['venue'];
            if (!isset($venues[$k])) {
                $venues[$k] = array('venue' => $k, 'dex' => $r['dex'], 'vol' => 0.0, 'pairs' => 0, 'up2' => 0.0, 'down2' => 0.0, 'spread_w' => 0.0, 'spread_v' => 0.0);
            }
            $venues[$k]['vol'] += $r['vol'];
            $venues[$k]['pairs']++;
            $venues[$k]['up2'] += (float) $r['up2'];
            $venues[$k]['down2'] += (float) $r['down2'];
            if ($r['spread'] !== null) {
                $venues[$k]['spread_w'] += $r['spread'] * $r['vol'];
                $venues[$k]['spread_v'] += $r['vol'];
                $spreads[] = $r['spread'];
            }
            $q = $r['quote'];
            $quotes[$q] = (isset($quotes[$q]) ? $quotes[$q] : 0) + $r['vol'];
            if (!$r['dex']) {
                $depth += (float) $r['up2'] + (float) $r['down2'];
            }
        }
        foreach ($venues as &$v) {
            $v['spread'] = $v['spread_v'] > 0 ? $v['spread_w'] / $v['spread_v'] : null;
            $v['share'] = $tot > 0 ? $v['vol'] / $tot : null;
            unset($v['spread_w'], $v['spread_v']);
        }
        unset($v);
        uasort($venues, function ($a, $b) {
            return $b['vol'] < $a['vol'] ? -1 : 1;
        });
        arsort($quotes);
        $qs = array();
        foreach ($quotes as $q => $v) {
            $qs[] = array('quote' => $q, 'vol' => $v, 'share' => $tot > 0 ? $v / $tot : null);
        }
        // Onchain: SOL against stablecoins in the busiest Solana pools.
        $dexVol = 0.0;
        $dexPools = array();
        try {
            $pl = Pools::data();
            foreach ($pl['rows'] as $p) {
                $b = strtoupper($p['base']['symbol']);
                $q = strtoupper($p['quote']);
                $isSol = ($b === 'SOL' || $b === 'WSOL') && strpos($q, 'USD') !== false;
                $isSol = $isSol || (($q === 'SOL' || $q === 'WSOL') && strpos($b, 'USD') !== false);
                if ($isSol) {
                    $dexVol += $p['vol'];
                    $k = $p['dex_name'];
                    $dexPools[$k] = (isset($dexPools[$k]) ? $dexPools[$k] : 0) + $p['vol'];
                }
            }
        } catch (Throwable $ex) {
            $dexVol = 0.0;
        }
        arsort($dexPools);
        // Volume for each dollar of order book depth: real books carry volume with depth behind it.
        foreach ($venues as &$v) {
            $d = $v['up2'] + $v['down2'];
            $v['vol_per_depth'] = $d > 0 ? $v['vol'] / $d : null;
        }
        unset($v);
        $vpd = array();
        foreach ($venues as $v) {
            if ($v['vol_per_depth'] !== null) {
                $vpd[] = $v['vol_per_depth'];
            }
        }
        Snapshot::put('solmarkets', array('vol' => round($tot), 'dex' => round($dexVol), 'depth' => round($depth)));
        return array(
            'updated' => time(),
            'markets' => count($rows),
            'total' => $tot,
            'cex_share' => $tot > 0 ? $cex / $tot : null,
            'venues' => array_values($venues),
            'cex_total' => $cex,
            'quotes' => $qs,
            'median_spread' => Snapshot::median($spreads),
            'depth' => $depth,
            'dex_vol' => $dexVol,
            'dex_pools' => $dexPools,
            'median_vpd' => Snapshot::median($vpd),
        );
    }

    private static function quoteName($t)
    {
        $target = (string) $t['target'];
        $map = array('EPjFWdd5AufqSSqeM2qN1xzybapC8G4wEGGkZwyTDt1v' => 'USDC', 'Es9vMFrzaCERmJfrF4H2FYD4KCoNkY11McCe8BenwNYB' => 'USDT', 'So11111111111111111111111111111111111111112' => 'SOL');
        if (isset($map[$target])) {
            return $map[$target];
        }
        if (!empty($t['target_coin_id'])) {
            return strtoupper(str_replace('-', ' ', (string) $t['target_coin_id']));
        }
        return strlen($target) >= 32 ? 'Other token' : strtoupper($target);
    }
}
