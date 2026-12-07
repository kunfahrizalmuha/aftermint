<?php

/**
 * Holder concentration of the largest Solana tokens: holder count and the share of supply held by the top 10,
 * 11 to 20 and 21 to 40 wallets, plus mint and freeze authority, from /onchain/networks/solana/tokens/{mint}/info.
 */
class Holders
{
    const N = 40;

    public static function data()
    {
        return Cache::remember('holders_v1', 43200, function () {
            return Holders::build();
        });
    }

    public static function build()
    {
        $s = Sectors::data();
        if (!$s || empty($s['rows'])) {
            throw new ApiError('Sector universe not ready', 0);
        }
        $addr = CoinIndex::solAddresses();
        $rows = $s['rows'];
        usort($rows, function ($a, $b) {
            return $b['mcap'] < $a['mcap'] ? -1 : 1;
        });
        $pick = array();
        foreach ($rows as $r) {
            if (isset($addr[$r['id']]) && count($pick) < self::N) {
                $pick[$r['id']] = $r + array('mint' => $addr[$r['id']]);
            }
        }
        $reqs = array();
        foreach ($pick as $id => $r) {
            $reqs[$id] = array('/onchain/networks/solana/tokens/' . $r['mint'] . '/info', array());
        }
        $out = array();
        foreach (CoinGecko::instance()->many($reqs, 8) as $id => $res) {
            if (!$res['ok'] || empty($res['data']['data']['attributes']['holders'])) {
                continue;
            }
            $a = $res['data']['data']['attributes'];
            $d = isset($a['holders']['distribution_percentage']) ? $a['holders']['distribution_percentage'] : null;
            if (!$d) {
                continue;
            }
            $r = $pick[$id];
            $out[] = array('id' => $id, 'symbol' => $r['symbol'], 'name' => $r['name'], 'image' => $r['image'], 'sector' => $r['sector'], 'mcap' => $r['mcap'], 'mint' => $r['mint'],
                'holders' => isset($a['holders']['count']) ? (int) $a['holders']['count'] : null,
                'top10' => (float) $d['top_10'] / 100, 'top11_20' => (float) $d['11_20'] / 100, 'top21_40' => (float) $d['21_40'] / 100, 'rest' => (float) $d['rest'] / 100,
                'mint_auth' => isset($a['mint_authority']) && $a['mint_authority'] !== 'no' && $a['mint_authority'] !== null,
                'freeze_auth' => isset($a['freeze_authority']) && $a['freeze_authority'] !== 'no' && $a['freeze_authority'] !== null);
        }
        if (!$out) {
            throw new ApiError('No holder data', 0);
        }
        usort($out, function ($a, $b) {
            return $b['top10'] < $a['top10'] ? -1 : 1;
        });
        $t10 = array();
        $bySec = array();
        $auth = 0;
        foreach ($out as $r) {
            $t10[] = $r['top10'];
            $bySec[$r['sector']][] = $r['top10'];
            if ($r['mint_auth'] || $r['freeze_auth']) {
                $auth++;
            }
        }
        $sec = array();
        foreach ($bySec as $k => $xs) {
            $sec[] = array('key' => $k, 'name' => isset($s['sectors'][$k]) ? $s['sectors'][$k]['name'] : $k, 'color' => isset($s['sectors'][$k]) ? $s['sectors'][$k]['color'] : 'var(--dead)', 'n' => count($xs), 'median' => Snapshot::median($xs));
        }
        usort($sec, function ($a, $b) {
            return $b['median'] < $a['median'] ? -1 : 1;
        });
        $over50 = count(array_filter($out, function ($r) {
            return $r['top10'] >= 0.5;
        }));
        Snapshot::put('holders', array('median_top10' => Snapshot::median($t10), 'tokens' => count($out)));
        return array('updated' => time(), 'rows' => $out, 'median_top10' => Snapshot::median($t10), 'over50' => $over50, 'authority' => $auth, 'sectors' => $sec);
    }
}
