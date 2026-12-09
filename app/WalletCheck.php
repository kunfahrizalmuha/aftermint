<?php
// Wallet check: which of the tokens a wallet traded are still alive, what the dead ones cost, and how much
// SOL rent sits in token accounts it could close. PnL and balances come from the Coingecko wallet
// endpoints; token accounts come straight from Solana JSON-RPC.

class WalletCheck
{
    const TOKEN_PROGRAM = 'TokenkegQfeZyiNwAJbNbGKPFXCWuBvf9Ss623VQ5DA';
    const TOKEN_2022 = 'TokenzQdBNbLqP5VEhdkAS6EPFLC1PHnBqCXEpPxuEb';

    private static $majors = array(
        'So11111111111111111111111111111111111111112' => true,  // wrapped SOL
        'EPjFWdd5AufqSSqeM2qN1xzybapC8G4wEGGkZwyTDt1v' => true, // USDC
        'Es9vMFrzaCERmJfrF4H2FYD4KCoNkY11McCe8BenwNYB' => true, // USDT
    );

    public static function run($addr)
    {
        return Cache::remember('wallet_' . $addr, 300, function () use ($addr) {
            return WalletCheck::build($addr);
        });
    }

    public static function rpc($method, $params)
    {
        $url = am_env('SOLANA_RPC_URL', 'https://api.mainnet-beta.solana.com');
        // Every RPC call made for a visitor counts against that visitor (240 calls per 10 minutes), whichever page,
        // API route or MCP tool asked for it, so one visitor cannot get the server's address throttled by the RPC.
        $web = !am_is_cli() && am_internal() === '';
        if ($web && !am_rate('rpccall', 240, 600)) {
            throw new Exception('Solana RPC budget used for this visitor');
        }
        // Public RPCs allow about 10 calls of one method per few seconds (a scan is 2, Reclaim and the rescan add more),
        // so a 429 waits briefly and tries again: twice from the command line, once for a page view (a web worker
        // must not wait long).
        $last = $web ? 1 : 2;
        for ($try = 0; $try <= $last; $try++) {
            $wait = 0;
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_TIMEOUT => $web ? 12 : 20,
                CURLOPT_HTTPHEADER => array('content-type: application/json'),
                CURLOPT_POSTFIELDS => json_encode(array('jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params)),
                CURLOPT_ENCODING => '',
                CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$wait) {
                    if (stripos($h, 'retry-after:') === 0) {
                        $wait = (int) trim(substr($h, 12));
                    }
                    return strlen($h);
                },
            ));
            $body = curl_exec($ch);
            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $j = $body ? json_decode($body, true) : null;
            $limited = $status === 429 || (is_array($j) && isset($j['error']['code']) && (int) $j['error']['code'] === 429);
            if (!$limited || $try === $last) {
                break;
            }
            sleep(max(1, min($web ? 2 : 4, $wait ?: $try + 2)));
        }
        if ($status !== 200 || !is_array($j) || isset($j['error'])) {
            throw new Exception('Solana RPC ' . $method . ' failed (' . $status . ')');
        }
        return $j['result'];
    }

    /** Token accounts owned by the wallet, both token programs. */
    public static function tokenAccounts($owner)
    {
        $out = array();
        foreach (array(self::TOKEN_PROGRAM, self::TOKEN_2022) as $prog) {
            $r = self::rpc('getTokenAccountsByOwner', array($owner, array('programId' => $prog), array('encoding' => 'jsonParsed', 'commitment' => 'confirmed')));
            foreach ($r['value'] as $acc) {
                $info = $acc['account']['data']['parsed']['info'];
                $out[] = array(
                    'mint' => $info['mint'],
                    'amount' => isset($info['tokenAmount']['uiAmount']) ? (float) $info['tokenAmount']['uiAmount'] : 0.0,
                    'raw' => isset($info['tokenAmount']['amount']) ? $info['tokenAmount']['amount'] : '0',
                    'lamports' => (int) $acc['account']['lamports'],
                    'program' => $prog === self::TOKEN_2022 ? 'token-2022' : 'token',
                );
            }
        }
        return $out;
    }

    public static function build($addr)
    {
        $cg = CoinGecko::instance();
        $now = time();
        $res = $cg->many(array(
            'pnl1' => array('/onchain/wallets/' . $addr . '/pnl', array('networks' => 'solana', 'per_page' => 100, 'page' => 1)),
            'bal' => array('/onchain/wallets/' . $addr . '/balances', array('networks' => 'solana')),
        ), 2);
        if (!$res['pnl1']['ok'] && !$res['bal']['ok']) {
            if (in_array($res['pnl1']['status'], array(400, 404, 422), true)) {
                return array('error' => 'not_found', 'message' => 'Coingecko has no Solana trading history for this address.');
            }
            throw new ApiError('wallet data unavailable: ' . $res['pnl1']['error'], $res['pnl1']['status']);
        }

        $stats = array();
        $totalTokens = 0;
        $realized = null;
        $unrealized = null;
        if ($res['pnl1']['ok']) {
            $p = $res['pnl1']['data']['data']['attributes'];
            $stats = $p['token_stats'];
            $totalTokens = (int) $p['total_tokens'];
            $realized = am_num($p['total_realized_pnl_usd']);
            $unrealized = am_num($p['total_unrealized_pnl_usd']);
            if ($totalTokens > 100) {
                $more = array();
                for ($pg = 2; $pg <= min(3, (int) ceil($totalTokens / 100)); $pg++) {
                    $more[$pg] = array('/onchain/wallets/' . $addr . '/pnl', array('networks' => 'solana', 'per_page' => 100, 'page' => $pg));
                }
                foreach ($cg->many($more, 2) as $r) {
                    if ($r['ok']) {
                        $stats = array_merge($stats, $r['data']['data']['attributes']['token_stats']);
                    }
                }
            }
        }

        // Token level status for every traded token except SOL and the dollar stablecoins.
        $addrs = array();
        foreach ($stats as $s) {
            if ($s['network'] === 'solana' && !isset(self::$majors[$s['address']]) && am_is_solana_address($s['address'])) {
                $addrs[$s['address']] = true;
            }
        }
        $balances = array();
        if ($res['bal']['ok']) {
            foreach ($res['bal']['data']['data']['attributes']['balances'] as $b) {
                if ($b['network'] !== 'solana') {
                    continue;
                }
                $balances[$b['address']] = $b;
                if (!isset(self::$majors[$b['address']]) && am_is_solana_address($b['address'])) {
                    $addrs[$b['address']] = true;
                }
            }
        }
        $census = new Census();
        $tok = array();
        if ($addrs) {
            list($tok) = $census->fetchTokens(array_slice(array_keys($addrs), 0, 450));
        }

        // Census membership gives the launchpad and launch time for tokens Aftermint measured.
        $inCensus = array();
        if ($addrs) {
            $keys = array_keys($addrs);
            foreach (array_chunk($keys, 400) as $chunk) {
                $q = Db::pdo()->prepare('SELECT address, lp, created_ts FROM tokens WHERE address IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')');
                $q->execute($chunk);
                foreach ($q->fetchAll() as $r) {
                    $inCensus[$r['address']] = $r;
                }
            }
        }

        $rows = array();
        $dead = 0;
        $alive = 0;
        $unknown = 0;
        $pnlDead = 0.0;
        $pnlAlive = 0.0;
        $boughtDead = 0.0;
        $lpCount = array();
        foreach ($stats as $s) {
            $a = $s['address'];
            if (!isset($addrs[$a])) {
                continue;
            }
            $t = isset($tok[$a]) ? $tok[$a] : null;
            $last = $t && isset($t['last_trade_timestamp']) && $t['last_trade_timestamp'] !== null ? (int) $t['last_trade_timestamp'] : null;
            $status = $t === null ? 'unknown' : (Census::isDead($last, $now) ? 'dead' : 'alive');
            $rp = am_num($s['realized_pnl_usd']);
            $up = am_num($s['unrealized_pnl_usd']);
            $pnl = ($rp ?: 0) + ($up ?: 0);
            if ($status === 'dead') {
                $dead++;
                $pnlDead += $pnl;
                $boughtDead += (float) am_num($s['total_buy_usd']);
            } elseif ($status === 'alive') {
                $alive++;
                $pnlAlive += $pnl;
            } else {
                $unknown++;
            }
            $lp = isset($inCensus[$a]) ? (int) $inCensus[$a]['lp'] : 0;
            if ($lp) {
                $lpCount[$lp] = (isset($lpCount[$lp]) ? $lpCount[$lp] : 0) + 1;
            }
            $name = $s['name'];
            $rows[] = array(
                'address' => $a,
                'name' => Display::safeName($name),
                'symbol' => Display::safeSymbol($s['symbol'], $name),
                'image' => $t && !empty($t['image_url']) && $t['image_url'] !== 'missing.png' && Display::safeName($name) !== 'Name hidden (offensive)' ? $t['image_url'] : null,
                'status' => $status,
                'last_trade' => $last,
                'realized' => $rp,
                'unrealized' => $up,
                'bought' => am_num($s['total_buy_usd']),
                'sold' => am_num($s['total_sell_usd']),
                'buys' => (int) $s['total_buy_count'],
                'sells' => (int) $s['total_sell_count'],
                'graduated' => $t && !empty($t['launchpad_details']['completed']),
                'launchpad' => $lp ? Launchpads::name($lp) : null,
                'held_usd' => isset($balances[$a]) ? am_num($balances[$a]['value_usd']) : null,
            );
        }
        usort($rows, function ($x, $y) {
            $px = ($x['realized'] ?: 0) + ($x['unrealized'] ?: 0);
            $py = ($y['realized'] ?: 0) + ($y['unrealized'] ?: 0);
            return $px < $py ? -1 : ($px > $py ? 1 : 0);
        });

        // Holdings: value parked in dead or illiquid tokens.
        $holdValue = 0.0;
        $stuck = array();
        $stuckValue = 0.0;
        foreach ($balances as $a => $b) {
            $v = (float) am_num($b['value_usd']);
            $holdValue += $v;
            if (isset(self::$majors[$a])) {
                continue;
            }
            $t = isset($tok[$a]) ? $tok[$a] : null;
            $last = $t && isset($t['last_trade_timestamp']) && $t['last_trade_timestamp'] !== null ? (int) $t['last_trade_timestamp'] : null;
            $liq = am_num($b['total_reserve_in_usd']);
            $isDead = $t ? Census::isDead($last, $now) : false;
            if ($isDead || ($liq !== null && $liq < 1000)) {
                $stuck[] = array('address' => $a, 'name' => Display::safeName($b['name']), 'symbol' => Display::safeSymbol($b['symbol'], $b['name']), 'value' => $v, 'liquidity' => $liq, 'dead' => $isDead);
                $stuckValue += $v;
            }
        }

        // Token accounts from Solana RPC: empty ones can be closed for their rent today.
        $rpc = null;
        try {
            $accs = self::tokenAccounts($addr);
            $empty = 0;
            $emptyLamports = 0;
            $deadAcc = 0;
            $deadLamports = 0;
            foreach ($accs as $acc) {
                if ($acc['raw'] === '0') {
                    $empty++;
                    $emptyLamports += $acc['lamports'];
                } elseif (isset($tok[$acc['mint']]) && Census::isDead(isset($tok[$acc['mint']]['last_trade_timestamp']) ? (int) $tok[$acc['mint']]['last_trade_timestamp'] : null, $now)) {
                    $deadAcc++;
                    $deadLamports += $acc['lamports'];
                }
            }
            $rpc = array(
                'accounts' => count($accs),
                'empty' => $empty,
                'empty_sol' => $emptyLamports / 1e9,
                'dead' => $deadAcc,
                'dead_sol' => $deadLamports / 1e9,
            );
        } catch (Throwable $ex) {
            $rpc = array('error' => 'Solana RPC did not answer. Token account counts are unavailable right now.');
        }

        $known = $dead + $alive;
        $board = Stats::board();
        $baseline = null;
        if ($board && empty($board['empty'])) {
            $baseline = $board['ranges']['all']['all']['alive_rate'];
        }
        arsort($lpCount);

        return array(
            'address' => $addr,
            'fetched' => $now,
            'traded' => $totalTokens,
            'analyzed' => count($rows),
            'alive' => $alive,
            'dead' => $dead,
            'unknown' => $unknown,
            'alive_rate' => $known ? $alive / $known : null,
            'baseline_alive_rate' => $baseline,
            'realized' => $realized,
            'unrealized' => $unrealized,
            'pnl_dead' => $pnlDead,
            'pnl_alive' => $pnlAlive,
            'bought_dead' => $boughtDead,
            'hold_value' => $holdValue,
            'stuck' => array_slice($stuck, 0, 50),
            'stuck_count' => count($stuck),
            'stuck_value' => $stuckValue,
            'rpc' => $rpc,
            'launchpads' => array_map(function ($id, $n) {
                return array('name' => Launchpads::name($id), 'n' => $n);
            }, array_keys($lpCount), array_values($lpCount)),
            'tokens' => array_slice($rows, 0, 300),
        );
    }
}
