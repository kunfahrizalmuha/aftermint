<?php

/**
 * New listings: the 200 coins Coingecko listed most recently (/coins/list/new), which of them live on Solana, and
 * how each Solana listing has done since: today's price against its first price on Coingecko (/coins/{id}/market_chart).
 */
class Listings
{
    public static function data()
    {
        return Cache::remember('listings_v1', 10800, function () {
            return Listings::build();
        });
    }

    public static function build()
    {
        $cg = CoinGecko::instance();
        $new = $cg->get('/coins/list/new', array(), 0);
        $meta = Cache::get('listing_meta_v1', 365 * 86400);
        if (!is_array($meta)) {
            $meta = array();
        }
        $addr = CoinIndex::solAddresses();
        $need = array();
        foreach ($new as $c) {
            if (!isset($meta[$c['id']]) && !CoinIndex::solanaHome($c['id'])) {
                $need[$c['id']] = array('/coins/' . $c['id'], array('localization' => 'false', 'tickers' => 'false', 'market_data' => 'false', 'community_data' => 'false', 'developer_data' => 'false', 'sparkline' => 'false'));
            }
        }
        $need = array_slice($need, 0, PHP_SAPI === 'cli' ? 200 : 40, true);
        if ($need) {
            foreach ($cg->many($need, 8) as $id => $r) {
                if ($r['ok']) {
                    $pl = isset($r['data']['platforms']) && is_array($r['data']['platforms']) ? $r['data']['platforms'] : array();
                    $meta[$id] = array('sol' => !empty($pl['solana']), 'chain' => isset($r['data']['asset_platform_id']) ? $r['data']['asset_platform_id'] : null,
                        'cats' => array_slice(array_values(array_filter(isset($r['data']['categories']) ? $r['data']['categories'] : array())), 0, 4));
                }
            }
            Cache::put('listing_meta_v1', $meta);
        }
        $chains = array();
        $sol = array();
        $known = 0;
        foreach ($new as $c) {
            $isSol = CoinIndex::solanaHome($c['id']) || (isset($meta[$c['id']]) && $meta[$c['id']]['chain'] === 'solana');
            $chain = isset($meta[$c['id']]) ? ($meta[$c['id']]['chain'] ?: 'own chain') : ($isSol ? 'solana' : null);
            if ($chain !== null || $isSol) {
                $known++;
                $k = $isSol ? 'solana' : $chain;
                $chains[$k] = (isset($chains[$k]) ? $chains[$k] : 0) + 1;
            }
            if ($isSol) {
                $sol[$c['id']] = $c;
            }
        }
        arsort($chains);
        $rows = array();
        if ($sol) {
            $m = $cg->get('/coins/markets', array('vs_currency' => 'usd', 'ids' => implode(',', array_keys($sol)), 'per_page' => 250, 'price_change_percentage' => '24h'), 1800);
            $mk = array();
            foreach ($m as $x) {
                $mk[$x['id']] = $x;
            }
            // First price on Coingecko, from the 30 day chart (cached a day per coin).
            $reqs = array();
            foreach ($sol as $id => $c) {
                if (Cache::get('listing_px_' . $id, 86400) === null) {
                    $reqs[$id] = array('/coins/' . $id . '/market_chart', array('vs_currency' => 'usd', 'days' => 30));
                }
            }
            $reqs = array_slice($reqs, 0, PHP_SAPI === 'cli' ? 120 : 30, true);
            foreach ($reqs ? $cg->many($reqs, 8) : array() as $id => $r) {
                $first = null;
                if ($r['ok'] && !empty($r['data']['prices'])) {
                    foreach ($r['data']['prices'] as $p) {
                        if ($p[1] > 0) {
                            $first = array((int) ($p[0] / 1000), (float) $p[1]);
                            break;
                        }
                    }
                }
                Cache::put('listing_px_' . $id, $first ? $first : array());
            }
            foreach ($sol as $id => $c) {
                $x = isset($mk[$id]) ? $mk[$id] : null;
                $first = Cache::get('listing_px_' . $id, 7 * 86400);
                $price = $x ? (float) $x['current_price'] : null;
                $rows[] = array('id' => $id, 'symbol' => strtoupper(Display::safeSymbol((string) $c['symbol'], (string) $c['name'])), 'name' => Display::safeName((string) $c['name']), 'listed' => (int) $c['activated_at'],
                    'image' => $x ? (string) $x['image'] : null, 'price' => $price, 'mcap' => $x ? (float) $x['market_cap'] : null, 'vol' => $x ? (float) $x['total_volume'] : null,
                    'ch24' => $x && isset($x['price_change_percentage_24h_in_currency']) ? (float) $x['price_change_percentage_24h_in_currency'] / 100 : null,
                    'since' => $first && $price && $first[1] > 0 ? $price / $first[1] - 1 : null,
                    'cats' => isset($meta[$id]) ? $meta[$id]['cats'] : array());
            }
        }
        usort($rows, function ($a, $b) {
            return $b['listed'] - $a['listed'];
        });
        $since = array();
        $up = 0;
        foreach ($rows as $r) {
            if ($r['since'] !== null && $r['listed'] < time() - 86400) {
                $since[] = $r['since'];
                if ($r['since'] > 0) {
                    $up++;
                }
            }
        }
        $oldest = $new ? min(array_map(function ($c) {
            return (int) $c['activated_at'];
        }, $new)) : time();
        Snapshot::put('listings', array('sol' => count($rows), 'all' => count($new)));
        return array(
            'updated' => time(),
            'total' => count($new),
            'window_days' => max(1, (time() - $oldest) / 86400),
            'known' => $known,
            'chains' => array_slice($chains, 0, 8, true),
            'solana' => $rows,
            'median_since' => Snapshot::median($since),
            'up_share' => count($since) ? $up / count($since) : null,
            'since_n' => count($since),
        );
    }
}
