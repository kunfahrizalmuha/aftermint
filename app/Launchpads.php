<?php
// Solana launchpads tracked by the census. The numeric id is stored in the database and must never change.
// "dex" is the GeckoTerminal DEX id used by the Coingecko onchain endpoints. "slot" is the fixed chart
// color slot (1 to 8), so a launchpad keeps its color on every chart regardless of rank.

class Launchpads
{
    public static function all()
    {
        return array(
            1 => array('dex' => 'pump-fun', 'name' => 'Pump.fun', 'slug' => 'pump-fun', 'slot' => 1, 'site' => 'https://pump.fun'),
            2 => array('dex' => 'meteora-dbc', 'name' => 'Meteora DBC', 'slug' => 'meteora-dbc', 'slot' => 2, 'instant_grad' => true, 'site' => 'https://www.meteora.ag'),
            3 => array('dex' => 'bags-fm', 'name' => 'Bags', 'slug' => 'bags', 'slot' => 3, 'site' => 'https://bags.fm'),
            4 => array('dex' => 'letsbonk-fun', 'name' => 'letsbonk.fun', 'slug' => 'letsbonk', 'slot' => 4, 'site' => 'https://letsbonk.fun'),
            5 => array('dex' => 'raydium-launchlab', 'name' => 'Raydium LaunchLab', 'slug' => 'raydium-launchlab', 'slot' => 5, 'site' => 'https://raydium.io/launchpad/'),
            6 => array('dex' => 'moonit', 'name' => 'Moonit', 'slug' => 'moonit', 'slot' => 6, 'site' => 'https://moon.it'),
            7 => array('dex' => 'boop-fun', 'name' => 'Boop', 'slug' => 'boop', 'slot' => 7, 'site' => 'https://boop.fun'),
            8 => array('dex' => 'heaven', 'name' => 'Heaven', 'slug' => 'heaven', 'slot' => 8, 'site' => 'https://heaven.xyz'),
            9 => array('dex' => 'daos-fun', 'name' => 'Daos.fun', 'slug' => 'daos-fun', 'slot' => 0, 'site' => 'https://daos.fun'),
            10 => array('dex' => 'printr-v2', 'name' => 'Printr', 'slug' => 'printr', 'slot' => 0, 'site' => 'https://printr.money'),
            11 => array('dex' => 'wavebreak', 'name' => 'Wavebreak', 'slug' => 'wavebreak', 'slot' => 0, 'site' => 'https://wavebreak.fun'),
            12 => array('dex' => 'token-mill', 'name' => 'Token Mill', 'slug' => 'token-mill', 'slot' => 0, 'site' => 'https://tokenmill.xyz'),
            13 => array('dex' => 'memefun', 'name' => 'Meme.fun', 'slug' => 'memefun', 'slot' => 0, 'site' => ''),
            14 => array('dex' => 'stonkfun', 'name' => 'StonkFun', 'slug' => 'stonkfun', 'slot' => 0, 'site' => ''),
            15 => array('dex' => 'clanker-solana', 'name' => 'Clanker (Solana)', 'slug' => 'clanker-solana', 'slot' => 0, 'site' => ''),
            16 => array('dex' => 'easya-kickstart', 'name' => 'EasyA Kickstart', 'slug' => 'easya-kickstart', 'slot' => 0, 'site' => ''),
        );
    }

    public static function dexList()
    {
        $out = array();
        foreach (self::all() as $lp) {
            $out[] = $lp['dex'];
        }
        return implode(',', $out);
    }

    public static function byDex($dex)
    {
        foreach (self::all() as $id => $lp) {
            if ($lp['dex'] === $dex) {
                return $id;
            }
        }
        return 0;
    }

    public static function bySlug($slug)
    {
        foreach (self::all() as $id => $lp) {
            if ($lp['slug'] === $slug) {
                return $id;
            }
        }
        return 0;
    }

    public static function get($id)
    {
        $all = self::all();
        return isset($all[$id]) ? $all[$id] : null;
    }

    public static function name($id)
    {
        $lp = self::get($id);
        return $lp ? $lp['name'] : 'Other';
    }
}
