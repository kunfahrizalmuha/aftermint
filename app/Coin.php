<?php

/**
 * Token profile: one page per Coingecko coin, so Aftermint links to itself instead of sending readers away.
 * /coins/{id} for market data, supply and categories, /coins/{id}/market_chart for 90 days of price and market
 * cap, SOL's chart for the comparison, and for Solana tokens the onchain holders, authorities and top pools.
 */
class Coin
{
    const TTL = 1800;

    public static function data($id)
    {
        if (!CoinIndex::validId($id)) {
            return null;
        }
        return Cache::remember('coin_' . $id, self::TTL, function () use ($id) {
            return Coin::build($id);
        });
    }

    public static function build($id)
    {
        $cg = CoinGecko::instance();
        $reqs = array(
            'c' => array('/coins/' . $id, array('localization' => 'false', 'tickers' => 'false', 'community_data' => 'false', 'developer_data' => 'false', 'sparkline' => 'false')),
            'm' => array('/coins/' . $id . '/market_chart', array('vs_currency' => 'usd', 'days' => 90)),
        );
        if ($id !== 'solana') {
            $reqs['s'] = array('/coins/solana/market_chart', array('vs_currency' => 'usd', 'days' => 90));
        }
        $res = $cg->many($reqs, 3);
        if (!$res['c']['ok']) {
            if ((int) $res['c']['status'] === 404) {
                return array('missing' => true);
            }
            throw new ApiError('Coin failed: ' . $res['c']['error'], $res['c']['status']);
        }
        $c = $res['c']['data'];
        $md = isset($c['market_data']) ? $c['market_data'] : array();
        $u = function ($k) use ($md) {
            return isset($md[$k]['usd']) && $md[$k]['usd'] !== null ? (float) $md[$k]['usd'] : null;
        };
        $p = function ($k) use ($md) {
            return isset($md[$k]) && $md[$k] !== null && !is_array($md[$k]) ? (float) $md[$k] / 100 : null;
        };
        $mint = isset($c['platforms']['solana']) && $c['platforms']['solana'] ? (string) $c['platforms']['solana'] : null;

        $series = function ($r, $key) {
            $out = array();
            if ($r && $r['ok'] && !empty($r['data'][$key])) {
                $pts = $r['data'][$key];
                $step = max(1, (int) floor(count($pts) / 180));
                foreach ($pts as $i => $pt) {
                    if ($i % $step === 0 || $i === count($pts) - 1) {
                        $out[] = array((int) ($pt[0] / 1000), (float) $pt[1]);
                    }
                }
            }
            return $out;
        };
        $price = $series($res['m'], 'prices');
        $mcap = $series($res['m'], 'market_caps');
        $vols = $series($res['m'], 'total_volumes');
        $solPx = isset($res['s']) ? $series($res['s'], 'prices') : array();
        // Both indexed to 100 at the start of the window, for "against SOL".
        $rel = array();
        if ($price && $solPx) {
            $p0 = $price[0][1];
            $s0 = $solPx[0][1];
            $tok = array();
            foreach ($price as $pt) {
                $tok[] = array($pt[0], $p0 > 0 ? $pt[1] / $p0 * 100 : null);
            }
            $sol = array();
            foreach ($solPx as $pt) {
                $sol[] = array($pt[0], $s0 > 0 ? $pt[1] / $s0 * 100 : null);
            }
            $rel = array('token' => $tok, 'sol' => $sol);
        }

        $onchain = null;
        if ($mint) {
            $oc = $cg->many(array(
                'info' => array('/onchain/networks/solana/tokens/' . $mint . '/info', array()),
                'pools' => array('/onchain/networks/solana/tokens/' . $mint . '/pools', array('page' => 1, 'include' => 'dex')),
            ), 2);
            $onchain = array('holders' => null, 'top10' => null, 'mint_authority' => null, 'freeze_authority' => null, 'gt_score' => null, 'pools' => array());
            if ($oc['info']['ok'] && isset($oc['info']['data']['data']['attributes'])) {
                $a = $oc['info']['data']['data']['attributes'];
                $onchain['holders'] = isset($a['holders']['count']) ? (int) $a['holders']['count'] : null;
                $dist = isset($a['holders']['distribution_percentage']) ? $a['holders']['distribution_percentage'] : null;
                $onchain['dist'] = $dist ? array('top10' => (float) $dist['top_10'], 'top11_20' => (float) $dist['11_20'], 'top21_40' => (float) $dist['21_40'], 'rest' => (float) $dist['rest']) : null;
                $onchain['mint_authority'] = isset($a['mint_authority']) ? $a['mint_authority'] : null;
                $onchain['freeze_authority'] = isset($a['freeze_authority']) ? $a['freeze_authority'] : null;
                $onchain['gt_score'] = isset($a['gt_score']) ? (float) $a['gt_score'] : null;
            }
            if ($oc['pools']['ok'] && !empty($oc['pools']['data']['data'])) {
                $dexNames = array();
                if (!empty($oc['pools']['data']['included'])) {
                    foreach ($oc['pools']['data']['included'] as $inc) {
                        if ($inc['type'] === 'dex') {
                            $dexNames[$inc['id']] = $inc['attributes']['name'];
                        }
                    }
                }
                foreach (array_slice($oc['pools']['data']['data'], 0, 6) as $pl) {
                    $a = $pl['attributes'];
                    $dx = $pl['relationships']['dex']['data']['id'];
                    $onchain['pools'][] = array('name' => Display::offensive($a['name']) ? 'Pool ' . am_short_addr($a['address'], 4, 4) : $a['name'], 'address' => $a['address'], 'dex' => isset($dexNames[$dx]) ? $dexNames[$dx] : $dx,
                        'vol24' => am_num($a['volume_usd']['h24']), 'reserve' => am_num($a['reserve_in_usd']),
                        'txs' => (int) $a['transactions']['h24']['buys'] + (int) $a['transactions']['h24']['sells']);
                }
            }
        }

        $desc = isset($c['description']['en']) ? trim(str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags((string) $c['description']['en']), ENT_QUOTES, 'UTF-8'))) : '';
        if (mb_strlen($desc) > 600) {
            $cut = mb_substr($desc, 0, 600);
            $dot = mb_strrpos($cut, '. ');
            $desc = $dot ? mb_substr($cut, 0, $dot + 1) : $cut . '...';
        }
        $home = isset($c['links']['homepage'][0]) ? (string) $c['links']['homepage'][0] : '';
        $tw = isset($c['links']['twitter_screen_name']) ? (string) $c['links']['twitter_screen_name'] : '';
        return array(
            'updated' => time(),
            'id' => $c['id'],
            'name' => Display::safeName((string) $c['name']),
            'symbol' => strtoupper(Display::safeSymbol((string) $c['symbol'], (string) $c['name'])),
            'image' => isset($c['image']['large']) && Display::safeName((string) $c['name']) !== Display::HIDDEN ? $c['image']['large'] : null,
            'categories' => array_values(array_filter(isset($c['categories']) ? $c['categories'] : array())),
            'home_chain' => isset($c['asset_platform_id']) ? $c['asset_platform_id'] : null,
            'mint' => $mint,
            'rank' => isset($c['market_cap_rank']) ? $c['market_cap_rank'] : null,
            'price' => $u('current_price'),
            'mcap' => $u('market_cap'),
            'fdv' => $u('fully_diluted_valuation'),
            'vol' => $u('total_volume'),
            'ath' => $u('ath'),
            'ath_date' => isset($md['ath_date']['usd']) ? strtotime($md['ath_date']['usd']) : null,
            'ath_chg' => isset($md['ath_change_percentage']['usd']) ? (float) $md['ath_change_percentage']['usd'] / 100 : null,
            'atl' => $u('atl'),
            'ch24' => $p('price_change_percentage_24h'),
            'ch7' => $p('price_change_percentage_7d'),
            'ch30' => $p('price_change_percentage_30d'),
            'ch200' => $p('price_change_percentage_200d'),
            'ch1y' => $p('price_change_percentage_1y'),
            'circ' => isset($md['circulating_supply']) ? (float) $md['circulating_supply'] : null,
            'total' => isset($md['total_supply']) ? (float) $md['total_supply'] : null,
            'max' => isset($md['max_supply']) ? (float) $md['max_supply'] : null,
            'desc' => $desc,
            'homepage' => preg_match('#^https?://#', $home) ? $home : '',
            'twitter' => preg_match('/^[A-Za-z0-9_]{1,30}$/', $tw) ? $tw : '',
            'price_series' => $price,
            'mcap_series' => $mcap,
            'vol_series' => $vols,
            'vs_sol' => $rel,
            'onchain' => $onchain,
        );
    }
}
