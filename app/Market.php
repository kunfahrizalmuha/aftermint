<?php
// Live context: the newest launchpad pools and the current market backdrop. Short caches keep calls low.

class Market
{
    /** The 20 newest pools across tracked launchpads, with their first minutes of activity. */
    public static function live()
    {
        return Cache::remember('live', 30, function () {
            $cg = CoinGecko::instance();
            $j = $cg->get('/onchain/pools/megafilter', array(
                'networks' => 'solana',
                'dexes' => Launchpads::dexList(),
                'sort' => 'pool_created_at_desc',
                'include' => 'base_token',
                'page' => 1,
            ), 0);
            $tokens = array();
            if (!empty($j['included'])) {
                foreach ($j['included'] as $inc) {
                    if ($inc['type'] === 'token') {
                        $tokens[$inc['id']] = $inc['attributes'];
                    }
                }
            }
            $out = array();
            foreach ($j['data'] as $p) {
                $a = $p['attributes'];
                $bid = $p['relationships']['base_token']['data']['id'];
                $t = isset($tokens[$bid]) ? $tokens[$bid] : array();
                $addr = preg_replace('/^solana_/', '', $bid);
                $name = isset($t['name']) ? $t['name'] : preg_replace('/\s*\/.*$/', '', $a['name']);
                $sym = isset($t['symbol']) ? $t['symbol'] : '';
                $tx5 = $a['transactions']['m5']['buys'] + $a['transactions']['m5']['sells'];
                $tx1h = $a['transactions']['h1']['buys'] + $a['transactions']['h1']['sells'];
                $out[] = array(
                    'address' => $addr,
                    'name' => Display::safeName($name),
                    'symbol' => Display::safeSymbol($sym, $name),
                    'image' => isset($t['image_url']) && $t['image_url'] !== 'missing.png' && Display::safeName($name) !== 'Name hidden (offensive)' ? $t['image_url'] : null,
                    'lp' => Launchpads::byDex($p['relationships']['dex']['data']['id']),
                    'created' => am_ts($a['pool_created_at']),
                    'tx5m' => $tx5,
                    'tx1h' => $tx1h,
                    'vol1h' => am_num($a['volume_usd']['h1']),
                    'fdv' => am_num($a['fdv_usd']),
                );
            }
            return array('fetched' => time(), 'pools' => $out);
        });
    }

    /** SOL price, the Solana Meme category and the top trending Solana pools right now. */
    public static function context()
    {
        return Cache::remember('market', 180, function () {
            $cg = CoinGecko::instance();
            $res = $cg->many(array(
                'price' => array('/simple/price', array('ids' => 'solana', 'vs_currencies' => 'usd', 'include_24hr_change' => 'true', 'include_24hr_vol' => 'true')),
                'cats' => array('/coins/categories', array()),
                'trend' => array('/onchain/networks/solana/trending_pools', array('duration' => '24h', 'include' => 'base_token,dex')),
            ), 3);
            $out = array('fetched' => time());
            if ($res['price']['ok'] && isset($res['price']['data']['solana'])) {
                $s = $res['price']['data']['solana'];
                $out['sol'] = array('usd' => $s['usd'], 'change24h' => isset($s['usd_24h_change']) ? $s['usd_24h_change'] : null);
            }
            if ($res['cats']['ok']) {
                foreach ($res['cats']['data'] as $c) {
                    if ($c['id'] === 'solana-meme-coins') {
                        $out['meme'] = array('market_cap' => $c['market_cap'], 'change24h' => $c['market_cap_change_24h'], 'volume24h' => $c['volume_24h']);
                    }
                }
            }
            if ($res['trend']['ok']) {
                $tokens = array();
                if (!empty($res['trend']['data']['included'])) {
                    foreach ($res['trend']['data']['included'] as $inc) {
                        $tokens[$inc['id']] = $inc['attributes'];
                    }
                }
                $out['trending'] = array();
                foreach (array_slice($res['trend']['data']['data'], 0, 8) as $p) {
                    $a = $p['attributes'];
                    $bid = $p['relationships']['base_token']['data']['id'];
                    $t = isset($tokens[$bid]) ? $tokens[$bid] : array();
                    $name = isset($t['name']) ? $t['name'] : preg_replace('/\s*\/.*$/', '', $a['name']);
                    $out['trending'][] = array(
                        'address' => preg_replace('/^solana_/', '', $bid),
                        'name' => Display::safeName($name),
                        'symbol' => Display::safeSymbol(isset($t['symbol']) ? $t['symbol'] : '', $name),
                        'image' => isset($t['image_url']) && $t['image_url'] !== 'missing.png' && Display::safeName($name) !== Display::HIDDEN ? $t['image_url'] : null,
                        'created' => am_ts($a['pool_created_at']),
                        'vol24' => am_num($a['volume_usd']['h24']),
                        'change24h' => am_num($a['price_change_percentage']['h24']),
                        'fdv' => am_num($a['fdv_usd']),
                    );
                }
            }
            return $out;
        });
    }
}
