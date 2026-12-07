<?php

/**
 * Solana NFT pulse: the top Solana collections on Coingecko (/nfts/markets, asset_platform_id=solana), by market
 * cap and by 24 hour volume. Floors in SOL and in USD side by side, so a SOL move is not mistaken for demand.
 */
class Nfts
{
    const TTL = 3600;

    public static function data()
    {
        return Cache::remember('nfts_v1', self::TTL, function () {
            return Nfts::build();
        });
    }

    public static function build()
    {
        $cg = CoinGecko::instance();
        $res = $cg->many(array(
            'mc' => array('/nfts/markets', array('asset_platform_id' => 'solana', 'order' => 'market_cap_usd_desc', 'per_page' => 100, 'page' => 1)),
            'vol' => array('/nfts/markets', array('asset_platform_id' => 'solana', 'order' => 'h24_volume_usd_desc', 'per_page' => 100, 'page' => 1)),
        ), 2);
        if (!$res['mc']['ok']) {
            throw new ApiError('NFT markets failed: ' . $res['mc']['error'], $res['mc']['status']);
        }
        $all = array();
        $rankMc = array();
        foreach (array('mc', 'vol') as $k) {
            if (!$res[$k]['ok']) {
                continue;
            }
            foreach ($res[$k]['data'] as $i => $n) {
                $row = self::row($n);
                if ($row === null) {
                    continue;
                }
                $all[$row['id']] = $row;
                if ($k === 'mc') {
                    $rankMc[] = $row['id'];
                }
            }
        }
        $top = array();
        foreach ($rankMc as $id) {
            $top[] = $all[$id];
        }
        $sum = array('mcap' => 0.0, 'mcap_sol' => 0.0, 'vol' => 0.0, 'sales' => 0, 'owners' => 0);
        $fpSol = array();
        $fpUsd = array();
        foreach ($top as $r) {
            $sum['mcap'] += $r['mcap'];
            $sum['mcap_sol'] += $r['mcap_sol'];
            $sum['owners'] += $r['owners'];
            if ($r['fp_ch_sol'] !== null) {
                $fpSol[] = $r['fp_ch_sol'];
            }
            if ($r['fp_ch_usd'] !== null) {
                $fpUsd[] = $r['fp_ch_usd'];
            }
        }
        foreach ($all as $r) {
            $sum['vol'] += $r['vol'];
            $sum['sales'] += $r['sales'];
        }
        $active = array_values(array_filter($all, function ($r) {
            return $r['vol'] >= 1000 && $r['fp_ch_usd'] !== null;
        }));
        $sortBy = function ($rows, $f, $dir) {
            usort($rows, function ($a, $b) use ($f, $dir) {
                return ($a[$f] < $b[$f] ? -1 : ($a[$f] > $b[$f] ? 1 : 0)) * $dir;
            });
            return $rows;
        };
        $byVol = $sortBy(array_values($all), 'vol', -1);
        $out = array(
            'updated' => time(),
            'collections' => count($all),
            'top_n' => count($top),
            'sum' => $sum,
            'median_fp_sol' => Snapshot::median($fpSol),
            'median_fp_usd' => Snapshot::median($fpUsd),
            'top' => array_slice($top, 0, 20),
            'busiest' => array_slice($byVol, 0, 10),
            'risers' => array_slice($sortBy($active, 'fp_ch_usd', -1), 0, 6),
            'fallers' => array_slice($sortBy($active, 'fp_ch_usd', 1), 0, 6),
        );
        Snapshot::put('nfts', array('mcap' => round($sum['mcap']), 'mcap_sol' => round($sum['mcap_sol']), 'vol' => round($sum['vol']), 'sales' => $sum['sales']));
        return $out;
    }

    /** A 24 hour change that Coingecko gives either as a number or as {usd, native_currency}. */
    private static function pct($n, $k, $sub)
    {
        if (!isset($n[$k]) || $n[$k] === null) {
            return null;
        }
        if (is_array($n[$k])) {
            return isset($n[$k][$sub]) && $n[$k][$sub] !== null ? (float) $n[$k][$sub] : null;
        }
        return (float) $n[$k];
    }

    private static function row($n)
    {
        if (empty($n['id'])) {
            return null;
        }
        $g = function ($a, $k) {
            return isset($a[$k]) && $a[$k] !== null ? (float) $a[$k] : null;
        };
        $fpUsd = isset($n['floor_price']) ? $g($n['floor_price'], 'usd') : null;
        $fpSol = isset($n['floor_price']) ? $g($n['floor_price'], 'native_currency') : null;
        return array(
            'id' => $n['id'],
            'name' => Display::safeName((string) $n['name']),
            'symbol' => (string) (isset($n['symbol']) ? $n['symbol'] : ''),
            'image' => isset($n['image']['small']) ? $n['image']['small'] : (isset($n['image']['small_2x']) ? $n['image']['small_2x'] : null),
            'floor_usd' => $fpUsd,
            'floor_sol' => $fpSol,
            'fp_ch_usd' => self::pct($n, 'floor_price_in_usd_24h_percentage_change', 'usd'),
            'fp_ch_sol' => self::pct($n, 'floor_price_24h_percentage_change', 'native_currency'),
            'mcap' => isset($n['market_cap']) ? (float) $g($n['market_cap'], 'usd') : 0.0,
            'mcap_sol' => isset($n['market_cap']) ? (float) $g($n['market_cap'], 'native_currency') : 0.0,
            'vol' => isset($n['volume_24h']) ? (float) $g($n['volume_24h'], 'usd') : 0.0,
            'vol_sol' => isset($n['volume_24h']) ? (float) $g($n['volume_24h'], 'native_currency') : 0.0,
            'vol_ch' => self::pct($n, 'volume_in_usd_24h_percentage_change', 'usd'),
            'owners' => isset($n['number_of_unique_addresses']) ? (int) $n['number_of_unique_addresses'] : 0,
            'owners_ch' => self::pct($n, 'number_of_unique_addresses_24h_percentage_change', 'usd'),
            'supply' => isset($n['total_supply']) ? (float) $n['total_supply'] : null,
            'sales' => isset($n['one_day_sales']) ? (int) $n['one_day_sales'] : 0,
            'avg_sale' => $g($n, 'one_day_average_sale_price'),
        );
    }

    /** One collection: /nfts/{id} and 90 days of floor, volume and market cap from /nfts/{id}/market_chart. */
    public static function detail($id)
    {
        if (!CoinIndex::validId($id)) {
            return null;
        }
        return Cache::remember('nft_' . $id, 1800, function () use ($id) {
            $cg = CoinGecko::instance();
            $res = $cg->many(array(
                'n' => array('/nfts/' . $id, array()),
                'm' => array('/nfts/' . $id . '/market_chart', array('days' => 90)),
            ), 2);
            if (!$res['n']['ok']) {
                if ((int) $res['n']['status'] === 404) {
                    return array('missing' => true);
                }
                throw new ApiError('NFT failed: ' . $res['n']['error'], $res['n']['status']);
            }
            $n = $res['n']['data'];
            $row = Nfts::rowPublic($n);
            $ser = function ($k) use ($res) {
                $out = array();
                if ($res['m']['ok'] && !empty($res['m']['data'][$k])) {
                    foreach ($res['m']['data'][$k] as $pt) {
                        $out[] = array((int) ($pt[0] / 1000), $pt[1] === null ? null : (float) $pt[1]);
                    }
                }
                return $out;
            };
            $pc = function ($k) use ($n) {
                if (!isset($n[$k]) || $n[$k] === null) {
                    return null;
                }
                if (is_array($n[$k])) {
                    return isset($n[$k]['native_currency']) && $n[$k]['native_currency'] !== null ? (float) $n[$k]['native_currency'] : null;
                }
                return (float) $n[$k];
            };
            $desc = trim(str_replace(" ", ' ', html_entity_decode(strip_tags(isset($n['description']) ? (string) $n['description'] : ''), ENT_QUOTES, 'UTF-8')));
            if (mb_strlen($desc) > 600) {
                $cut = mb_substr($desc, 0, 600);
                $dot = mb_strrpos($cut, '. ');
                $desc = $dot ? mb_substr($cut, 0, $dot + 1) : $cut . '...';
            }
            $links = array();
            if (!empty($n['links']) && is_array($n['links'])) {
                foreach (array('homepage' => 'Website', 'twitter' => 'X', 'discord' => 'Discord') as $k => $label) {
                    if (!empty($n['links'][$k]) && preg_match('#^https?://#', (string) $n['links'][$k])) {
                        $links[] = array($label, (string) $n['links'][$k]);
                    }
                }
            }
            $row['banner'] = isset($n['banner_image']) && filter_var((string) $n['banner_image'], FILTER_VALIDATE_URL) && preg_match('#^https://[^\s\'"()\\\\<>]+$#', (string) $n['banner_image']) ? $n['banner_image'] : null;
            $row['image_large'] = isset($n['image']['small_2x']) ? $n['image']['small_2x'] : (isset($n['image']['small']) ? $n['image']['small'] : null);
            $row['desc'] = $desc;
            $row['links'] = $links;
            $row['contract'] = isset($n['contract_address']) ? (string) $n['contract_address'] : '';
            $row['fp7'] = $pc('floor_price_7d_percentage_change');
            $row['fp30'] = $pc('floor_price_30d_percentage_change');
            $row['fp1y'] = $pc('floor_price_1y_percentage_change');
            $row['ath_sol'] = isset($n['ath']['native_currency']) ? (float) $n['ath']['native_currency'] : null;
            $row['ath_date'] = isset($n['ath_date']['native_currency']) ? strtotime($n['ath_date']['native_currency']) : null;
            $row['ath_chg'] = isset($n['ath_change_percentage']['native_currency']) ? (float) $n['ath_change_percentage']['native_currency'] : null;
            $row['floor_series_sol'] = $ser('floor_price_native');
            $row['floor_series_usd'] = $ser('floor_price_usd');
            $row['vol_series'] = $ser('h24_volume_usd');
            $row['mcap_series'] = $ser('market_cap_usd');
            $row['updated'] = time();
            return $row;
        });
    }

    public static function rowPublic($n)
    {
        return self::row($n);
    }
}
