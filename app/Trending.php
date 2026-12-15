<?php

/**
 * Trending, then what? Coingecko's trending list (/search/trending) is read on every collector run and page view
 * (at most every 15 minutes). The first time a coin shows up, its price is stored; 24 and 72 hours later the price
 * is read again (/simple/price). That builds a dataset of what happens after a coin trends on Coingecko.
 */
class Trending
{
    public static function data()
    {
        return Cache::remember('trending_v1', 900, function () {
            return Trending::build();
        });
    }

    public static function build()
    {
        $cg = CoinGecko::instance();
        $tr = $cg->get('/search/trending', array(), 0);
        $pdo = Db::pdo();
        $now = time();
        $addr = CoinIndex::solAddresses();
        $coins = array();
        $ins = $pdo->prepare('INSERT OR IGNORE INTO trending_log (coin_id, symbol, name, thumb, first_ts, last_ts, seen, best_rank, price0, mcap_rank, solana) VALUES (?,?,?,?,?,?,1,?,?,?,?)');
        $upd = $pdo->prepare('UPDATE trending_log SET last_ts = ?, seen = seen + 1, best_rank = MIN(best_rank, ?) WHERE coin_id = ? AND last_ts < ?');
        foreach (isset($tr['coins']) ? $tr['coins'] : array() as $i => $x) {
            $it = $x['item'];
            $price = isset($it['data']['price']) ? (float) $it['data']['price'] : null;
            $ch = isset($it['data']['price_change_percentage_24h']['usd']) ? (float) $it['data']['price_change_percentage_24h']['usd'] / 100 : null;
            $sol = CoinIndex::solanaHome($it['id']) || $it['id'] === 'solana' ? 1 : 0;
            $coins[] = array('rank' => $i + 1, 'id' => $it['id'], 'symbol' => strtoupper(Display::safeSymbol((string) $it['symbol'], (string) $it['name'])), 'name' => Display::safeName((string) $it['name']), 'image' => isset($it['small']) ? $it['small'] : (isset($it['thumb']) ? $it['thumb'] : null),
                'mcap_rank' => isset($it['market_cap_rank']) ? $it['market_cap_rank'] : null, 'price' => $price, 'ch24' => $ch, 'solana' => (bool) $sol,
                'mcap' => isset($it['data']['market_cap']) ? am_num(preg_replace('/[^0-9.]/', '', (string) $it['data']['market_cap'])) : null);
            if ($price) {
                $ins->execute(array($it['id'], strtoupper(Display::safeSymbol((string) $it['symbol'], (string) $it['name'])), mb_substr(Display::safeName((string) $it['name']), 0, 64), isset($it['small']) ? $it['small'] : null, $now, $now, $i + 1, $price, isset($it['market_cap_rank']) ? (int) $it['market_cap_rank'] : null, $sol));
                $upd->execute(array($now, $i + 1, $it['id'], $now - 600));
            }
        }
        $nfts = array();
        foreach (isset($tr['nfts']) ? $tr['nfts'] : array() as $n) {
            $nfts[] = array('id' => $n['id'], 'name' => Display::safeName((string) $n['name']), 'symbol' => (string) $n['symbol'], 'image' => isset($n['thumb']) ? $n['thumb'] : null,
                'platform' => isset($n['native_currency_symbol']) ? strtoupper((string) $n['native_currency_symbol']) : '', 'floor' => isset($n['floor_price_in_native_currency']) ? (float) $n['floor_price_in_native_currency'] : null,
                'ch24' => isset($n['floor_price_24h_percentage_change']) ? (float) $n['floor_price_24h_percentage_change'] / 100 : null);
        }
        $cats = array();
        foreach (isset($tr['categories']) ? $tr['categories'] : array() as $c) {
            $cats[] = array('id' => isset($c['slug']) ? $c['slug'] : $c['id'], 'name' => (string) $c['name'], 'coins' => isset($c['coins_count']) ? (int) $c['coins_count'] : null,
                'ch24' => isset($c['data']['market_cap_change_percentage_24h']['usd']) ? (float) $c['data']['market_cap_change_percentage_24h']['usd'] / 100 : null);
        }

        // Follow-ups at 24 and 72 hours, one /simple/price call each.
        foreach (array(24 => 'p24', 72 => 'p72') as $h => $col) {
            $due = $pdo->query('SELECT coin_id FROM trending_log WHERE ' . $col . ' IS NULL AND first_ts <= ' . ($now - $h * 3600) . ' AND first_ts >= ' . ($now - ($h + 48) * 3600) . ' LIMIT 200')->fetchAll(PDO::FETCH_COLUMN);
            if ($due) {
                try {
                    $px = $cg->get('/simple/price', array('ids' => implode(',', $due), 'vs_currencies' => 'usd'), 0);
                    $set = $pdo->prepare('UPDATE trending_log SET ' . $col . ' = ? WHERE coin_id = ?');
                    foreach ($px as $id => $v) {
                        if (isset($v['usd'])) {
                            $set->execute(array((float) $v['usd'], $id));
                        }
                    }
                } catch (Throwable $ex) {
                    am_log('trending follow-up: ' . $ex->getMessage());
                }
            }
        }

        $stat = function ($col, $where = '') use ($pdo) {
            $rows = $pdo->query('SELECT price0, ' . $col . ' AS p FROM trending_log WHERE ' . $col . ' IS NOT NULL AND price0 > 0' . $where)->fetchAll(PDO::FETCH_ASSOC);
            $ch = array();
            $up = 0;
            foreach ($rows as $r) {
                $x = $r['p'] / $r['price0'] - 1;
                $ch[] = $x;
                if ($x > 0) {
                    $up++;
                }
            }
            return array('n' => count($ch), 'median' => Snapshot::median($ch), 'up' => count($ch) ? $up / count($ch) : null);
        };
        $recent = $pdo->query('SELECT coin_id, symbol, name, thumb, first_ts, price0, p24, p72, solana, seen FROM trending_log ORDER BY first_ts DESC LIMIT 40')->fetchAll(PDO::FETCH_ASSOC);
        $tracked = (int) $pdo->query('SELECT COUNT(*) FROM trending_log')->fetchColumn();
        $since = $pdo->query('SELECT MIN(first_ts) FROM trending_log')->fetchColumn();
        return array(
            'updated' => $now,
            'coins' => $coins,
            'nfts' => $nfts,
            'categories' => $cats,
            'tracked' => $tracked,
            'since' => $since ? (int) $since : $now,
            'study' => array('h24' => $stat('p24'), 'h72' => $stat('p72'), 'sol24' => $stat('p24', ' AND solana = 1')),
            'recent' => $recent,
        );
    }
}
