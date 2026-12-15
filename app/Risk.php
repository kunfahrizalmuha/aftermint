<?php

/**
 * Risk read for one token: a checklist from public data that adds up to a score from 0 to 100, every point shown
 * with its reason. It is a summary of what is visible now, not a prediction and not advice.
 */
class Risk
{
    /** Every input and its weight, also shown on the token page. */
    public static function rules()
    {
        return array(
            array('Census base rate', 'Up to 30 points: the share of tokens from the same launchpad, at the same age, that stopped trading within a day.'),
            array('Mint authority', '15 points if someone can still create more of the token.'),
            array('Freeze authority', '15 points if someone can still freeze holders\' tokens.'),
            array('Top 10 holders', '15 points above 50% of the supply, 8 points from 30%.'),
            array('Creator holds', '10 points above 10% of the supply, 5 points from 5%.'),
            array('Liquidity', '10 points under $1,000 in its pools; 5 points under 2% of FDV.'),
            array('After graduation', '15 points if the pool it graduated into is near empty.'),
            array('Honeypot check', '30 points if Coingecko flags it as a honeypot.'),
            array('Name', '5 points for lookalike letters in the name or symbol.'),
        );
    }

    public static function token($t)
    {
        $f = array();
        $add = function ($label, $pts, $why) use (&$f) {
            $f[] = array('label' => $label, 'points' => (int) round($pts), 'why' => $why);
        };
        $flag = array();
        foreach ($t['flags'] as $x) {
            $flag[$x['label']] = $x;
        }
        // Census base rate: chance it stops within a day, from tokens like it.
        $p = null;
        foreach ((array) $t['odds'] as $o) {
            if (strpos($o['label'], '1 more day') !== false && $o['p'] !== null) {
                $p = $o['p'];
            }
        }
        if (!$t['alive']) {
            $add('Census base rate', 30, 'It has already stopped trading.');
        } elseif ($p !== null) {
            $add('Census base rate', (1 - $p) * 30, Statements::share(1 - $p) . ' of ' . ($t['curve_name'] ?: 'similar') . ' tokens this age stopped trading within a day.');
        }
        if (isset($flag['Mint authority'])) {
            $add('Mint authority', $flag['Mint authority']['ok'] ? 0 : 15, $flag['Mint authority']['ok'] ? 'Revoked: no one can create more.' : 'Active: more tokens can still be created.');
        }
        if (isset($flag['Freeze authority'])) {
            $add('Freeze authority', $flag['Freeze authority']['ok'] ? 0 : 15, $flag['Freeze authority']['ok'] ? 'Revoked: holders cannot be frozen.' : 'Active: holders\' tokens can be frozen.');
        }
        if ($t['top10'] !== null) {
            $s = $t['top10'] / 100;
            $add('Top 10 holders', $s > 0.5 ? 15 : ($s >= 0.3 ? 8 : 0), 'The 10 largest wallets hold ' . Statements::share($s) . ' of the supply' . ($s > 0.5 ? ', pools included.' : '.'));
        }
        if (isset($t['dev_holding']) && $t['dev_holding'] !== null) {
            $s = $t['dev_holding'];
            $add('Creator holds', $s > 0.1 ? 10 : ($s >= 0.05 ? 5 : 0), 'The creator wallet holds ' . ($s > 0 && $s < 0.001 ? 'under 0.1%' : Statements::share($s)) . ' of the supply.');
        }
        if ($t['liquidity'] !== null) {
            $liq = $t['liquidity'];
            $fdv = $t['fdv'];
            if ($liq < 1000) {
                $add('Liquidity', 10, 'Only ' . fmt_usd($liq) . ' in its pools: selling even a little moves the price a lot.');
            } elseif ($fdv && $liq / $fdv < 0.02) {
                $add('Liquidity', 5, fmt_usd($liq) . ' in its pools, ' . Statements::share($liq / $fdv) . ' of its FDV.');
            } else {
                $add('Liquidity', 0, fmt_usd($liq) . ' in its pools.');
            }
        }
        if (isset($flag['Pool after graduation'])) {
            $add('After graduation', 15, 'It graduated into a pool holding ' . $flag['Pool after graduation']['value'] . '.');
        }
        if (isset($flag['Honeypot check'])) {
            $add('Honeypot check', $flag['Honeypot check']['ok'] ? 0 : 30, $flag['Honeypot check']['ok'] ? 'Passed Coingecko\'s honeypot check.' : 'Coingecko flags it: buyers may not be able to sell.');
        }
        if (isset($flag['Name or symbol'])) {
            $add('Name', 5, 'Lookalike letters in the name or symbol, a common trick to copy a known token.');
        }
        $score = 0;
        foreach ($f as $x) {
            $score += $x['points'];
        }
        $score = min(100, $score);
        usort($f, function ($a, $b) {
            return $b['points'] - $a['points'];
        });
        $label = $score >= 75 ? 'Very high' : ($score >= 50 ? 'High' : ($score >= 25 ? 'Medium' : 'Lower'));
        $note = 'A checklist from public data, not a prediction and not advice. Lower is not safe: most tokens still stop trading.';
        // A middling score next to "most tokens like it stopped within a day" reads like a contradiction: say why.
        if ($t['alive'] && $p !== null && 1 - $p >= 0.5 && $score < 50) {
            $note = 'The score adds up warning signs. Most of it here is the census line: ' . Statements::share(1 - $p) . ' of tokens like this one stopped trading within a day. The other checks found few warning signs, so the total reads ' . strtolower($label) . '. That does not make this token likely to last. A checklist from public data, not a prediction and not advice.';
        }
        return array('score' => $score, 'label' => $label, 'factors' => $f, 'note' => $note);
    }
}
