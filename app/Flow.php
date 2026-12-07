<?php

/**
 * Who holds a Solana token and who is trading it right now, from Coingecko's onchain API:
 * /onchain/networks/solana/tokens/{mint}/top_holders (the 25 largest wallets) and
 * /onchain/networks/solana/tokens/{mint}/trades (the latest trades across every pool of the token).
 * Short caches keep the pages live without spending an API call per visitor.
 */
class Flow
{
    const HOLDERS_TTL = 60;
    const TRADES_TTL = 8;
    const TOP = 25;
    const MIN_RESERVE = 500;

    /** Pools of a token keyed by address: which ones hold real money. Cached a minute. */
    public static function pools($mint)
    {
        return Cache::remember('tpools2_' . $mint, 60, function () use ($mint) {
            $res = CoinGecko::instance()->many(array(
                'pools' => array('/onchain/networks/solana/tokens/' . $mint . '/pools', array('include' => 'dex', 'page' => 1)),
                'token' => array('/onchain/networks/solana/tokens/' . $mint, array('include_inactive_source' => 'true')),
            ), 2);
            $dest = $res['token']['ok'] ? TokenCheck::destination($res['token']['data']['data']['attributes']) : null;
            $r = $res['pools']['ok'] ? $res['pools']['data'] : array();
            $out = array();
            foreach (isset($r['data']) ? $r['data'] : array() as $p) {
                $row = TokenCheck::poolRow($p, $mint, $dest);
                $out[$row['address']] = $row;
            }
            return $out;
        });
    }

    /** Minimum trade sizes a page can ask for, in USD. */
    public static $MINS = array(0, 10, 100, 1000);

    private static function check($mint)
    {
        if (!am_is_solana_address($mint)) {
            throw new ToolError('Give a Solana token address (mint).');
        }
    }

    public static function holders($mint)
    {
        self::check($mint);
        return Cache::remember('th_' . $mint, self::HOLDERS_TTL, function () use ($mint) {
            $r = CoinGecko::instance()->get('/onchain/networks/solana/tokens/' . $mint . '/top_holders', array('holders' => Flow::TOP, 'include_pnl_details' => 'true'), 0);
            $a = isset($r['data']['attributes']) ? $r['data']['attributes'] : array();
            $rows = array();
            $cum = 0.0;
            foreach (isset($a['holders']) ? $a['holders'] : array() as $h) {
                $pct = $h['percentage'] !== null ? (float) $h['percentage'] / 100 : null;
                $cum += (float) $pct;
                $rows[] = array(
                    'rank' => (int) $h['rank'],
                    'address' => (string) $h['address'],
                    'label' => $h['label'] !== null && $h['label'] !== '' ? (string) $h['label'] : null,
                    'amount' => $h['amount'] !== null ? (float) $h['amount'] : null,
                    'share' => $pct,
                    'cum_share' => $cum,
                    'value' => $h['value'] !== null ? (float) $h['value'] : null,
                    'avg_buy' => $h['average_buy_price_usd'] !== null ? (float) $h['average_buy_price_usd'] : null,
                    'pnl' => $h['unrealized_pnl_usd'] !== null ? (float) $h['unrealized_pnl_usd'] : null,
                    'pnl_pct' => $h['unrealized_pnl_percentage'] !== null ? (float) $h['unrealized_pnl_percentage'] / 100 : null,
                    'buys' => $h['total_buy_count'] !== null ? (int) $h['total_buy_count'] : null,
                    'sells' => $h['total_sell_count'] !== null ? (int) $h['total_sell_count'] : null,
                );
            }
            $top10 = 0.0;
            foreach (array_slice($rows, 0, 10) as $h) {
                $top10 += (float) $h['share'];
            }
            return array(
                'mint' => $mint,
                'fetched' => time(),
                'as_of' => isset($a['last_updated_at']) ? am_ts($a['last_updated_at']) : null,
                'holders' => $rows,
                'top10_share' => $rows ? $top10 : null,
                'top25_share' => $rows ? $cum : null,
                'source' => 'Data provided by Coingecko.',
            );
        });
    }

    /**
     * Latest trades of a token, newest first. Coingecko's "kind" is buy or sell of the pool's base token, so the side is
     * read again from the token's point of view: the token arriving in the trader's wallet is a buy, leaving it a sell.
     */
    public static function trades($mint, $min = 10, $withTicks = false)
    {
        self::check($mint);
        $min = in_array((int) $min, self::$MINS, true) ? (int) $min : 10;
        $out = Cache::remember('trades6_' . $mint . '_' . $min, self::TRADES_TTL, function () use ($mint, $min) {
            $q = $min > 0 ? array('trade_volume_in_usd_greater_than' => $min) : array();
            $r = CoinGecko::instance()->get('/onchain/networks/solana/tokens/' . $mint . '/trades', $q, 0);
            try {
                $pools = Flow::pools($mint);
            } catch (Exception $ex) {
                $pools = array();
            }
            $hasReal = false;
            foreach ($pools as $pl) {
                $hasReal = $hasReal || $pl['real'];
            }
            $thin = 0;
            $rows = array();
            $seen = array();
            $norm = function ($t, $poolAddr, $dex) use ($mint, $pools, $hasReal, &$thin, &$rows, &$seen) {
                $a = $t['attributes'];
                if (isset($seen[$t['id']])) {
                    return;
                }
                if ($a['to_token_address'] === $mint) {
                    $side = 'buy';
                    $amount = (float) $a['to_token_amount'];
                    $price = (float) $a['price_to_in_usd'];
                    $other = $a['from_token_address'];
                    $otherAmount = (float) $a['from_token_amount'];
                } elseif ($a['from_token_address'] === $mint) {
                    $side = 'sell';
                    $amount = (float) $a['from_token_amount'];
                    $price = (float) $a['price_from_in_usd'];
                    $other = $a['to_token_address'];
                    $otherAmount = (float) $a['to_token_amount'];
                } else {
                    return;
                }
                $poolAddr = isset($a['pool_address']) ? (string) $a['pool_address'] : $poolAddr;
                // A trade in a near-empty pool (when the token has a real one) carries a price that is not the market's.
                if ($hasReal && $poolAddr && isset($pools[$poolAddr]) && !$pools[$poolAddr]['real']) {
                    $thin++;
                    return;
                }
                $seen[$t['id']] = true;
                $idParts = explode('_', (string) $t['id']);
                $rows[] = array(
                    'id' => (string) $t['id'],
                    'ts' => am_ts($a['block_timestamp']),
                    'block' => isset($a['block_number']) ? (int) $a['block_number'] : 0,
                    'pos' => count($idParts) >= 3 ? (int) $idParts[count($idParts) - 2] : 0,
                    'side' => $side,
                    'wallet' => (string) $a['tx_from_address'],
                    'amount' => $amount,
                    'usd' => (float) $a['volume_in_usd'],
                    'price' => $price,
                    'paid_with' => $other === 'So11111111111111111111111111111111111111112' ? 'SOL' : (in_array($other, array('EPjFWdd5AufqSSqeM2qN1xzybapC8G4wEGGkZwyTDt1v', 'Es9vMFrzaCERmJfrF4H2FYD4KCoNkY11McCe8BEJ6sNz'), true) ? 'USD' : 'token'),
                    'paid_amount' => $otherAmount,
                    'dex' => isset($a['pool_dex']) ? (string) $a['pool_dex'] : $dex,
                    'pool' => $poolAddr,
                    'tx' => (string) $a['tx_hash'],
                    'anomalous' => !empty($a['is_anomalous']),
                );
            };
            foreach (isset($r['data']) ? $r['data'] : array() as $t) {
                $norm($t, null, null);
            }
            // When bots flood a near-empty pool, the token's latest trades can all be theirs: read the real pools directly.
            if ($thin > 0 && count($rows) < 30 && $hasReal) {
                $real = array_values(array_filter($pools, function ($pl) { return $pl['real']; }));
                usort($real, function ($x, $y) { return $y['vol24'] < $x['vol24'] ? -1 : 1; });
                $reqs = array();
                foreach (array_slice($real, 0, 2) as $pl) {
                    $reqs[$pl['address']] = array('/onchain/networks/solana/pools/' . $pl['address'] . '/trades', $q);
                }
                foreach (CoinGecko::instance()->many($reqs, 2) as $addr => $res) {
                    if ($res['ok'] && !empty($res['data']['data'])) {
                        foreach ($res['data']['data'] as $t) {
                            $norm($t, $addr, $pools[$addr]['dex']);
                        }
                    }
                }
            }
            usort($rows, function ($x, $y) {
                if ($x['block'] !== $y['block']) {
                    return $y['block'] - $x['block'];
                }
                return $x['ts'] !== $y['ts'] ? $y['ts'] - $x['ts'] : $y['pos'] - $x['pos'];
            });
            // What the window says: buys against sells, money in against money out, how many wallets.
            $s = array('buys' => 0, 'sells' => 0, 'buy_usd' => 0.0, 'sell_usd' => 0.0, 'wallets' => array(), 'buyers' => array(), 'sellers' => array());
            $per = array();
            foreach ($rows as $x) {
                if ($x['anomalous']) {
                    continue;
                }
                if (!isset($per[$x['wallet']])) {
                    $per[$x['wallet']] = array('wallet' => $x['wallet'], 'buy_usd' => 0.0, 'sell_usd' => 0.0, 'trades' => 0);
                }
                $per[$x['wallet']][$x['side'] . '_usd'] += $x['usd'];
                $per[$x['wallet']]['trades']++;
                $s[$x['side'] . 's']++;
                $s[$x['side'] . '_usd'] += $x['usd'];
                $s['wallets'][$x['wallet']] = true;
                $s[$x['side'] === 'buy' ? 'buyers' : 'sellers'][$x['wallet']] = true;
            }
            // The wallets that moved the most money in the window, with what they did on balance.
            $per = array_values($per);
            usort($per, function ($a, $b) { return ($b['buy_usd'] + $b['sell_usd']) < ($a['buy_usd'] + $a['sell_usd']) ? -1 : 1; });
            $active = array();
            foreach (array_slice($per, 0, 5) as $w) {
                $active[] = array('wallet' => $w['wallet'], 'trades' => $w['trades'], 'buy_usd' => round($w['buy_usd'], 2), 'sell_usd' => round($w['sell_usd'], 2), 'net_usd' => round($w['buy_usd'] - $w['sell_usd'], 2));
            }
            $span = $rows ? max(1, $rows[0]['ts'] - $rows[count($rows) - 1]['ts']) : 0;
            return array(
                'mint' => $mint,
                'min_usd' => $min,
                'fetched' => time(),
                'trades' => array_slice($rows, 0, 60),
                'window' => array(
                    'trades' => count($rows), 'from' => $rows ? $rows[count($rows) - 1]['ts'] : null, 'to' => $rows ? $rows[0]['ts'] : null, 'seconds' => $span,
                    'buys' => $s['buys'], 'sells' => $s['sells'], 'buy_usd' => round($s['buy_usd'], 2), 'sell_usd' => round($s['sell_usd'], 2),
                    'net_usd' => round($s['buy_usd'] - $s['sell_usd'], 2), 'wallets' => count($s['wallets']), 'buyers' => count($s['buyers']), 'sellers' => count($s['sellers']),
                    'per_min' => $span > 0 ? round(count($rows) / ($span / 60), 1) : null,
                ),
                'active' => $active,
                'thin_hidden' => $thin,
                // Every trade as [time, price, usd], oldest first: the price line for tokens too young for candles.
                'ticks' => array_reverse(array_map(function ($x) { return array($x['ts'], $x['price'], round($x['usd'], 2)); }, array_values(array_filter($rows, function ($x) { return !$x['anomalous'] && $x['price'] > 0; })))),
                'source' => 'Data provided by Coingecko.',
            );
        });
        if (!$withTicks) {
            unset($out['ticks']);
        }
        return $out;
    }
}
