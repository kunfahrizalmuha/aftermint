<?php

/**
 * Stablecoins on Solana: for every stablecoin Coingecko lists with a Solana mint, the supply that actually lives on
 * Solana (the mint's total supply, read onchain through /onchain/networks/solana/tokens/multi), its dollar value,
 * the share of the coin's whole supply that is on Solana, its peg and its DEX volume on Solana.
 */
class Stables
{
    public static function data()
    {
        return Cache::remember('stables_v1', 3600, function () {
            return Stables::build();
        });
    }

    public static function build()
    {
        $cg = CoinGecko::instance();
        $m = $cg->get('/coins/markets', array('vs_currency' => 'usd', 'category' => 'stablecoins', 'order' => 'market_cap_desc', 'per_page' => 250, 'page' => 1, 'price_change_percentage' => '7d'), 1800);
        $addr = CoinIndex::solAddresses();
        $cands = array();
        $allMcap = 0.0;
        foreach ($m as $c) {
            $allMcap += (float) $c['market_cap'];
            if (isset($addr[$c['id']]) && (float) $c['market_cap'] >= 1e6) {
                $cands[$addr[$c['id']]] = $c;
            }
        }
        $reqs = array();
        foreach (array_chunk(array_keys($cands), 30) as $i => $chunk) {
            $reqs['t' . $i] = array('/onchain/networks/solana/tokens/multi/' . implode(',', $chunk), array());
        }
        $onchain = array();
        foreach ($cg->many($reqs, 4) as $r) {
            if ($r['ok'] && !empty($r['data']['data'])) {
                foreach ($r['data']['data'] as $t) {
                    $onchain[$t['attributes']['address']] = $t['attributes'];
                }
            }
        }
        $rows = array();
        $tot = 0.0;
        $vol = 0.0;
        foreach ($cands as $mint => $c) {
            if (!isset($onchain[$mint])) {
                continue;
            }
            $a = $onchain[$mint];
            $supply = isset($a['normalized_total_supply']) ? (float) $a['normalized_total_supply'] : null;
            if ($supply === null && isset($a['total_supply'], $a['decimals'])) {
                $supply = (float) $a['total_supply'] / pow(10, (int) $a['decimals']);
            }
            $price = (float) $c['current_price'];
            if (!$supply || $price <= 0) {
                continue;
            }
            $usd = $supply * $price;
            $mc = (float) $c['market_cap'];
            if ($usd < 1e5) {
                continue;
            }
            $usdPeg = !preg_match('/eur|gbp|chf|jpy|aud|cad|sgd|brl|try|mxn|xau|gold|idr|krw|cny|hkd|php|zar|aed/i', $c['id'] . ' ' . $c['symbol']);
            $dexVol = isset($a['volume_usd']['h24']) ? am_num($a['volume_usd']['h24']) : null;
            $rows[] = array('id' => $c['id'], 'symbol' => strtoupper((string) $c['symbol']), 'name' => (string) $c['name'], 'image' => (string) $c['image'],
                'mint' => $mint, 'supply' => $supply, 'usd' => $usd, 'mcap' => $mc, 'share' => $mc > 0 ? min(1, $usd / $mc) : null,
                'over' => $mc > 0 && $usd > $mc * 1.05, 'price' => $price, 'peg' => $usdPeg ? $price - 1 : null, 'dex_vol' => $dexVol,
                'ch7' => isset($c['price_change_percentage_7d_in_currency']) ? (float) $c['price_change_percentage_7d_in_currency'] / 100 : null);
            $tot += $usd;
            $vol += (float) $dexVol;
        }
        usort($rows, function ($a, $b) {
            return $b['usd'] < $a['usd'] ? -1 : ($b['usd'] > $a['usd'] ? 1 : 0);
        });
        foreach ($rows as &$r) {
            $r['sol_share'] = $tot > 0 ? $r['usd'] / $tot : null;
        }
        unset($r);
        $hist = Snapshot::history('stables', 120);
        $first = $hist ? reset($hist) : null;
        $snap = array('total' => round($tot), 'coins' => array());
        foreach (array_slice($rows, 0, 12) as $r) {
            $snap['coins'][$r['id']] = round($r['usd']);
        }
        Snapshot::put('stables', $snap);
        $hist = Snapshot::history('stables', 120);
        return array(
            'updated' => time(),
            'total' => $tot,
            'all_mcap' => $allMcap,
            'share_of_all' => $allMcap > 0 ? $tot / $allMcap : null,
            'dex_vol' => $vol,
            'rows' => $rows,
            'history' => $hist,
            'since' => $first ? key($hist) : null,
        );
    }
}
