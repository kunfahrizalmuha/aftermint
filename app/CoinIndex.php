<?php

/** Coingecko coin ids mapped to their Solana mint address, from /coins/list?include_platform=true (one call a day). */
class CoinIndex
{
    public static function solAddresses()
    {
        $hit = Cache::get('coin_sol_addr_v1', 86400);
        if (is_array($hit)) {
            return $hit;
        }
        $cg = CoinGecko::instance();
        $old = $cg->timeout;
        $cg->timeout = max($old, 40);
        try {
            $list = $cg->get('/coins/list', array('include_platform' => 'true'), 0);
        } catch (Throwable $ex) {
            $cg->timeout = $old;
            $stale = Cache::read('coin_sol_addr_v1');
            return $stale ? $stale['v'] : array();
        }
        $cg->timeout = $old;
        $out = array();
        $home = array();
        foreach ($list as $c) {
            if (!empty($c['platforms']['solana'])) {
                $out[$c['id']] = (string) $c['platforms']['solana'];
                $keys = array_keys(array_filter($c['platforms']));
                if ($keys && $keys[0] === 'solana') {
                    $home[$c['id']] = 1;
                }
            }
        }
        Cache::put('coin_sol_addr_v1', $out);
        Cache::put('coin_home_v1', $home);
        return $out;
    }

    /** True when the coin's home chain is Solana (not just a bridged copy). */
    public static function solanaHome($id)
    {
        $home = Cache::get('coin_home_v1', 7 * 86400);
        if (!is_array($home)) {
            self::solAddresses();
            $home = Cache::get('coin_home_v1', 7 * 86400);
        }
        return is_array($home) && isset($home[$id]);
    }

    /** Valid Coingecko id shape. */
    public static function validId($id)
    {
        return is_string($id) && (bool) preg_match('/^[a-z0-9][a-z0-9-]{0,80}\z/', $id);
    }
}
