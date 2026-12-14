<?php

/**
 * Survivor holders: wallets that show up again and again among the top 25 holders of the launchpad tokens that were
 * still trading three days after launch. For the latest final census day, the 60 survivors with the most volume are
 * read from Coingecko's top holders endpoint. Pools, bonding curves and other program accounts are dropped by a
 * cryptographic test (they are off the ed25519 curve, so no one holds a key for them); what is left are wallets.
 * A wallet in many survivors may be a fund, a market maker, a bot or an early buyer: the page says so.
 */
class Survivors
{
    const TOKENS = 60;

    /** True for an address someone can hold a key for (on the ed25519 curve), false for program-derived accounts. */
    public static function isWallet($addr)
    {
        if (!function_exists('sodium_crypto_sign_ed25519_pk_to_curve25519')) {
            return true;
        }
        try {
            $k = Solana::b58decode($addr);
            if (strlen($k) !== 32) {
                return false;
            }
            sodium_crypto_sign_ed25519_pk_to_curve25519($k);
            return true;
        } catch (Throwable $e) {
            return false;
        } catch (Error $e) {
            return false;
        }
    }

    /** The latest census day with all 96 launch windows measured (or, before there is one, the fullest). */
    public static function latestDay()
    {
        $b = Stats::board();
        if (!$b || !empty($b['empty'])) {
            return null;
        }
        $last = null;
        $near = null;
        foreach ($b['daily'] as $d => $v) {
            if ($v['all']['slices'] >= 96) {
                $last = $d;
            } elseif ($v['all']['slices'] >= 90) {
                $near = $d;
            }
        }
        return $last ?: $near;
    }

    /** How many of a day's 96 launch windows the census has measured. */
    private static function windows($date)
    {
        $b = Stats::board();
        return $b && isset($b['daily'][$date]) ? (int) $b['daily'][$date]['all']['slices'] : 0;
    }

    private static function key($date)
    {
        $w = self::windows($date);
        return 'survholders_v2_' . $date . '_' . ($w >= 96 ? 96 : (int) floor($w / 8) * 8);
    }

    /** Whether the list for the latest day is already built (the bot says "still building" otherwise). */
    public static function built()
    {
        $d = self::latestDay();
        return $d && Cache::read(self::key($d)) !== null;
    }

    public static function data($date = null)
    {
        $date = $date ?: self::latestDay();
        if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        // The cache follows how much of the day is measured: a list built while the day was still filling would
        // otherwise be served for a week with too few launches in it. A day still filling is rebuilt at most every
        // eight windows (two hours).
        $w = self::windows($date);
        $key = self::key($date);
        $hit = Cache::get($key, 7 * 86400);
        if (is_array($hit) && !empty($hit['wallets'])) {
            return $hit;
        }
        $v = self::build($date);
        if ($v) {
            $v['windows_measured'] = $w;
            $v['complete'] = $w >= 96;
            if ($w < 96) {
                $v['note'] = 'This day is not fully measured yet (' . $w . ' of 96 launch windows), so the counts are still growing.';
            }
        }
        if ($v && !empty($v['wallets'])) {
            Cache::put($key, $v);
        }
        return $v;
    }

    public static function build($date)
    {
        $from = strtotime($date . ' 00:00:00 UTC');
        $st = Db::pdo()->prepare('SELECT address, name, symbol, lp, vol24, last_trade_ts, observed_ts FROM tokens WHERE created_ts >= ? AND created_ts < ?');
        $st->execute(array($from, $from + 86400));
        $alive = array();
        $n = 0;
        while ($r = $st->fetch()) {
            $n++;
            $last = $r['last_trade_ts'] === null ? null : (int) $r['last_trade_ts'];
            if ($last && !Census::isDead($last, (int) $r['observed_ts'])) {
                $alive[] = $r;
            }
        }
        if (!$alive) {
            return array('date' => $date, 'launched' => $n, 'survivors' => 0, 'checked' => 0, 'wallets' => array());
        }
        usort($alive, function ($a, $b) {
            return (float) $b['vol24'] < (float) $a['vol24'] ? -1 : 1;
        });
        $pick = array_slice($alive, 0, self::TOKENS);
        $reqs = array();
        foreach ($pick as $i => $r) {
            $reqs['h' . $i] = array('/onchain/networks/solana/tokens/' . $r['address'] . '/top_holders', array('holders' => 25));
        }
        $res = CoinGecko::instance()->many($reqs, 6);
        $wallets = array();
        $programs = array();
        $checked = 0;
        foreach ($pick as $i => $r) {
            $x = $res['h' . $i];
            if (!$x['ok'] || empty($x['data']['data']['attributes']['holders'])) {
                continue;
            }
            $checked++;
            $sym = Display::safeSymbol($r['symbol'], $r['name']);
            foreach ($x['data']['data']['attributes']['holders'] as $h) {
                $a = (string) $h['address'];
                if (!self::isWallet($a)) {
                    $programs[$a] = true;
                    continue;
                }
                if (!isset($wallets[$a])) {
                    $wallets[$a] = array('address' => $a, 'label' => null, 'count' => 0, 'value' => 0.0, 'tokens' => array());
                }
                if (!empty($h['label'])) {
                    $wallets[$a]['label'] = (string) $h['label'];
                }
                $wallets[$a]['count']++;
                $wallets[$a]['value'] += $h['value'] !== null ? (float) $h['value'] : 0.0;
                $wallets[$a]['tokens'][] = array('address' => $r['address'], 'symbol' => $sym, 'name' => Display::safeName($r['name']), 'launchpad' => Launchpads::name((int) $r['lp']),
                    'share' => isset($h['percentage']) ? (float) $h['percentage'] / 100 : null, 'value' => $h['value'] !== null ? (float) $h['value'] : null);
            }
        }
        $list = array_values(array_filter($wallets, function ($w) {
            return $w['count'] >= 2;
        }));
        usort($list, function ($a, $b) {
            return $b['count'] !== $a['count'] ? $b['count'] - $a['count'] : ($b['value'] < $a['value'] ? -1 : 1);
        });
        return array(
            'date' => $date,
            'launched' => $n,
            'survivors' => count($alive),
            'checked' => $checked,
            'holders_seen' => count($wallets),
            'programs_dropped' => count($programs),
            'repeat_wallets' => count($list),
            'wallets' => array_slice($list, 0, 50),
            'built' => time(),
            'source' => 'Data provided by Coingecko: top holders of each token. Program accounts dropped by an ed25519 curve check.',
        );
    }
}
