<?php

/**
 * Creator check: who created a token and what else they launched. Coingecko's token info names the creator wallet
 * (developer_address) and how much of the supply it still holds. The creator's trading history (Coingecko wallet
 * endpoints) lists the launchpad tokens it touched; for the most recent ones Aftermint asks Coingecko who created
 * each, and counts only the ones that name this same wallet. Nothing is inferred from timing or guessed.
 */
class Creator
{
    const VERIFY = 15;

    public static function check($mint)
    {
        if (!am_is_solana_address($mint)) {
            throw new ToolError('Not a valid Solana token address.');
        }
        return Cache::remember('creator_v1_' . $mint, 3600, function () use ($mint) {
            return Creator::build($mint);
        });
    }

    public static function build($mint)
    {
        $cg = CoinGecko::instance();
        $info = $cg->get('/onchain/networks/solana/tokens/' . $mint . '/info', array(), 600);
        $a = isset($info['data']['attributes']) ? $info['data']['attributes'] : array();
        $dev = !empty($a['developer_address']) ? (string) $a['developer_address'] : null;
        $hold = isset($a['developer_holding_percentage']) && $a['developer_holding_percentage'] !== null ? am_num($a['developer_holding_percentage']) / 100 : null;
        $out = array('mint' => $mint, 'developer' => $dev, 'holding' => $hold, 'source' => 'Data provided by Coingecko: token info (creator) and wallet trading history.');
        if (!$dev || !am_is_solana_address($dev)) {
            $out['verdict'] = 'Coingecko lists no creator wallet for this token.';
            return $out;
        }
        try {
            $w = WalletCheck::run($dev);
        } catch (Throwable $ex) {
            am_log('creator wallet ' . $dev . ': ' . $ex->getMessage());
            $w = array('error' => 'unavailable');
        }
        if (!empty($w['error'])) {
            $out['wallet'] = null;
            $out['created'] = array();
            $out['verdict'] = 'Coingecko has no trading history for the creator wallet, so its other launches cannot be listed.';
            return $out;
        }
        $out['wallet'] = array('traded' => $w['traded'], 'analyzed' => $w['analyzed'], 'alive' => $w['alive'], 'dead' => $w['dead']);
        // Launchpad tokens this wallet traded (other than this one), most recent first.
        $cands = array();
        foreach ($w['tokens'] as $r) {
            if ($r['address'] !== $mint && $r['launchpad']) {
                $cands[] = $r;
            }
        }
        usort($cands, function ($x, $y) {
            return (int) $y['last_trade'] - (int) $x['last_trade'];
        });
        $out['launchpad_traded'] = count($cands);
        $check = array_slice($cands, 0, self::VERIFY);
        $reqs = array();
        foreach ($check as $i => $r) {
            $reqs['t' . $i] = array('/onchain/networks/solana/tokens/' . $r['address'] . '/info', array());
        }
        $created = array();
        if ($reqs) {
            $res = $cg->many($reqs, 5);
            foreach ($check as $i => $r) {
                $x = $res['t' . $i];
                $d = $x['ok'] && isset($x['data']['data']['attributes']['developer_address']) ? $x['data']['data']['attributes']['developer_address'] : null;
                if ($d === $dev) {
                    $created[] = array('address' => $r['address'], 'name' => $r['name'], 'symbol' => $r['symbol'], 'status' => $r['status'], 'last_trade' => $r['last_trade'], 'launchpad' => $r['launchpad'], 'bought' => $r['bought'], 'sold' => $r['sold']);
                }
            }
        }
        $dead = 0;
        foreach ($created as $c) {
            if ($c['status'] === 'dead') {
                $dead++;
            }
        }
        $out['checked'] = count($check);
        $out['created'] = $created;
        $out['created_dead'] = $dead;
        if (count($created) >= 1) {
            $out['verdict'] = 'This creator launched at least ' . count($created) . ' other token' . (count($created) === 1 ? '' : 's') . ' that Coingecko confirms; ' . $dead . ' of them ' . ($dead === 1 ? 'has' : 'have') . ' stopped trading.';
        } elseif (count($cands)) {
            $out['verdict'] = 'The creator wallet traded ' . fmt_int(count($cands)) . ' other launchpad token' . (count($cands) === 1 ? '' : 's') . ', but none of the ' . count($check) . ' most recent list it as their creator.';
        } else {
            $out['verdict'] = 'No other launchpad tokens in the creator wallet\'s trading history.';
        }
        if ($hold !== null) {
            $out['verdict'] .= ' The creator still holds ' . ($hold > 0 && $hold < 0.001 ? 'under 0.1%' : Statements::share($hold)) . ' of the supply.';
        }
        return $out;
    }
}
