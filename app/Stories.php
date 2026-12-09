<?php

/**
 * Data stories: short reads that walk through one question, chart by chart, each with what it means.
 * Every number is pulled from the site's datasets when the page is built.
 */
class Stories
{
    private static function c($k)
    {
        $d = Cache::read($k);
        return $d ? $d['v'] : null;
    }

    public static function index()
    {
        $out = array();
        foreach (array('first-hour', 'underwater', 'dollars', 'listing-hangover') as $slug) {
            $s = self::get($slug);
            if ($s) {
                $out[] = $s;
            }
        }
        return $out;
    }

    public static function get($slug)
    {
        switch ($slug) {
            case 'first-hour':
                return self::firstHour();
            case 'underwater':
                return self::underwater();
            case 'dollars':
                return self::dollars();
            case 'listing-hangover':
                return self::listings();
        }
        return null;
    }

    private static function bars($rows, $fmt)
    {
        $max = 0.0001;
        foreach ($rows as $r) {
            $max = max($max, abs($r[1]));
        }
        $h = '<ol class="vol-vs">';
        foreach ($rows as $r) {
            $h .= '<li><span class="db-name">' . (isset($r[3]) ? '<span class="key key-sq" style="background:' . $r[3] . '"></span>' : '') . e($r[0]) . '</span><span class="vv-bars"><i class="vv-vol" style="width:' . max(1, round(abs($r[1]) / $max * 100, 1)) . '%;background:' . (isset($r[2]) ? $r[2] : 'var(--s1)') . '"></i></span><span class="vv-num">' . e($fmt($r[1])) . '</span></li>';
        }
        return $h . '</ol>';
    }

    private static function firstHour()
    {
        $b = Stats::board();
        if (!$b || !empty($b['empty'])) {
            return null;
        }
        $wk = $b['ranges']['week'];
        $a = $wk['all'];
        $series = array(array('name' => 'All launchpads', 'color' => 'var(--text)', 'main' => true, 'curve' => $a['curve']));
        foreach (Pages::chartLps($wk, 3, 200) as $id) {
            if (isset($wk['lp'][$id])) {
                $series[] = array('name' => Launchpads::name($id), 'color' => Display::lpColor($id), 'curve' => $wk['lp'][$id]['curve']);
            }
        }
        $odds1h = null;
        try {
            $o = Tools::survivalOdds('pump-fun', 3600, 86400);
            $odds1h = isset($o['probability']) ? $o['probability'] : null;
        } catch (Throwable $ex) {
            $odds1h = null;
        }
        $liq = Stats::liquidity($b['ranges']['all']['from'], $b['ranges']['all']['to']);
        $lps = array();
        foreach ($wk['lp'] as $id => $s) {
            if ($s['n'] >= 200 && $s['half_life'] !== null) {
                $lps[] = array(Launchpads::name($id), $s['s1h'], Display::lpColor($id));
            }
        }
        usort($lps, function ($x, $y) { return $y[1] < $x[1] ? -1 : 1; });
        $chapters = array(
            array('title' => 'Most tokens are over before the first hour', 'figure' => '<div class="chart-box">' . Display::svgCurves($series, 720, 300) . '</div>',
                'text' => 'Of ' . fmt_int($a['n']) . ' tokens launched on Solana launchpads in the last measured week, half had made their last trade within ' . fmt_hl($a) . '. ' . fmt_pct(1 - $a['s1m']) . ' never traded again after their first minute, and only ' . fmt_pct($a['s1h']) . ' were still trading an hour in.',
                'means' => 'For a fresh launch, the default outcome is not a slow fade. It is a stop within minutes.'),
            array('title' => 'Where you launch changes the odds', 'figure' => self::bars($lps, function ($v) { return fmt_pct($v); }),
                'text' => 'Share still trading one hour after launch, by launchpad, launchpads with 200 or more launches.',
                'means' => 'The launchpad is part of the base rate: the same idea launched elsewhere starts from different odds.'),
            array('title' => 'Surviving the first hour is a signal', 'figure' => '<div class="story-stat"><b class="num">' . ($odds1h !== null ? e(fmt_pct($odds1h)) : 'pending') . '</b><span>of Pump.fun tokens still trading at one hour were still trading a day later</span></div>',
                'text' => 'Once a token has lasted an hour, its chance of lasting a day jumps far above the ' . fmt_pct($a['s24h']) . ' for all launches.',
                'means' => 'Age is information: a token that has survived the first hour has already beaten most of its cohort.'),
            array('title' => 'Real liquidity is rare', 'figure' => '<div class="story-stat"><b class="num">' . e(fmt_pct($liq['day3'])) . '</b><span>of all launches still traded with $1,000 or more in their pools three days in</span></div>',
                'text' => 'Trading is not the same as being tradable. Only a small minority keep enough liquidity to buy or sell a meaningful amount.',
                'means' => 'Before sizing a position in a new token, check its pool, not its chart.'),
        );
        return array('slug' => 'first-hour', 'title' => 'The first hour decides', 'dek' => 'What happens to a Solana launchpad token in its first minutes, hours and days, from ' . fmt_int($a['n']) . ' launches.',
            'hero' => array(fmt_hl($a), 'half-life of a new launchpad token'), 'chapters' => $chapters, 'icon' => 'pulse', 'tone' => 'green',
            'sources' => array('/survival' => 'Survival board', '/launchpads' => 'Launchpads', '/methodology' => 'Methodology'));
    }

    private static function underwater()
    {
        $t = self::c('treasury_v1');
        if (!$t) {
            return null;
        }
        $rows = array();
        foreach (array_slice($t['companies'], 0, 8) as $c) {
            if ($c['avg_cost'] !== null) {
                $rows[] = array(preg_replace('/\s*\(formerly.*\)$/', '', $c['name']), $c['avg_cost'], $c['level'] === 'high' ? 'var(--danger)' : 'var(--s2)');
            }
        }
        $ladder = array();
        foreach ($t['ladder'] as $l) {
            $ladder[] = array('SOL at ' . fmt_usd_whole($l['price']), $l['under'], 'var(--danger)');
        }
        $chapters = array(
            array('title' => 'They bought higher', 'figure' => self::bars($rows, function ($v) { return fmt_usd_whole($v); }),
                'text' => 'Average cost per SOL of the largest treasury companies. SOL trades at ' . fmt_usd($t['price']) . '; their average cost is ' . fmt_usd_whole($t['avg_cost']) . '.',
                'means' => 'The treasury trade was bought near the top. Every company with a known cost is under water.'),
            array('title' => 'How far SOL must rise', 'figure' => self::bars($ladder, function ($v) { return $v . ' under water'; }),
                'text' => 'Companies still under water at each SOL price.',
                'means' => 'Most of these balance sheets only recover if SOL roughly doubles or triples.'),
            array('title' => 'When the stock is worth less than the SOL', 'figure' => '<div class="story-stat"><b class="num">' . (int) $t['below_nav'] . '</b><span>companies trade below the value of the SOL they hold (mNAV under 1)</span></div>',
                'text' => 'A company whose shares are worth less than its SOL can buy back shares more cheaply by selling SOL.',
                'means' => 'That is a source of SOL selling that does not depend on the market mood: watch these companies\' filings.'),
        );
        return array('slug' => 'underwater', 'title' => 'The SOL treasury trade, under water', 'dek' => round($t['total_holdings'] / 1e6, 1) . 'M SOL sit on public company balance sheets. Here is what they paid and what it means now.',
            'hero' => array($t['under'] . ' of ' . $t['known'], 'treasury companies under water'), 'chapters' => $chapters, 'icon' => 'shield', 'tone' => 'orange',
            'sources' => array('/treasuries' => 'Treasury companies'));
    }

    private static function dollars()
    {
        $st = self::c('stables_v1');
        $sk = self::c('staking_v1');
        if (!$st || !$sk) {
            return null;
        }
        $rows = array();
        foreach (array_slice($st['rows'], 0, 6) as $r) {
            $rows[] = array($r['symbol'], $r['usd'], 'var(--s6)');
        }
        $share = array();
        foreach (array_slice($st['rows'], 0, 8) as $r) {
            if ($r['share'] !== null) {
                $share[] = array($r['symbol'], $r['share'], 'var(--s1)');
            }
        }
        $lst = array();
        foreach (array_slice($sk['rows'], 0, 6) as $r) {
            $lst[] = array(strtoupper($r['symbol']), $r['sol_held'], 'var(--s7)');
        }
        $chapters = array(
            array('title' => 'The dollars on the chain', 'figure' => self::bars($rows, function ($v) { return fmt_usd($v); }),
                'text' => fmt_usd($st['total']) . ' of stablecoins live on Solana, read straight from each Solana mint.',
                'means' => 'This is buying power already on Solana: it can move into tokens without leaving the chain.'),
            array('title' => 'How much of each coin chose Solana', 'figure' => self::bars($share, function ($v) { return fmt_pct_whole($v); }),
                'text' => 'Share of each stablecoin\'s total supply that sits on Solana.',
                'means' => 'Coins with a high share are Solana-first; the big two are mostly elsewhere, so Solana\'s share of them is the number to watch.'),
            array('title' => 'Staked, but still liquid', 'figure' => self::bars($lst, function ($v) { return round($v / 1e6, 2) . 'M SOL'; }),
                'text' => round($sk['total_sol'] / 1e6, 1) . 'M SOL sits in liquid staking tokens, ' . fmt_pct($sk['share_of_supply']) . ' of circulating SOL.',
                'means' => 'Liquid staking keeps SOL earning while it stays one swap from cash, so it counts as both savings and dry powder.'),
        );
        return array('slug' => 'dollars', 'title' => 'Where Solana\'s money waits', 'dek' => 'Stablecoins and staked SOL: the money on Solana that is not in tokens yet.',
            'hero' => array(fmt_usd($st['total']), 'in stablecoins on Solana'), 'chapters' => $chapters, 'icon' => 'coin', 'tone' => 'green',
            'sources' => array('/stablecoins' => 'Stablecoins', '/staking' => 'Liquid staking'));
    }

    private static function listings()
    {
        $l = self::c('listings_v1');
        if (!$l || empty($l['solana'])) {
            return null;
        }
        $chains = array();
        foreach (array_slice($l['chains'], 0, 6, true) as $k => $v) {
            $chains[] = array(ucfirst(str_replace('-', ' ', $k)), $v, $k === 'solana' ? 'var(--s7)' : 'var(--dead)');
        }
        $buckets = array('Down more than 75%' => 0, 'Down 50 to 75%' => 0, 'Down up to 50%' => 0, 'Up' => 0);
        foreach ($l['solana'] as $r) {
            if ($r['since'] === null || $r['listed'] > time() - 86400) {
                continue;
            }
            $k = $r['since'] > 0 ? 'Up' : ($r['since'] > -0.5 ? 'Down up to 50%' : ($r['since'] > -0.75 ? 'Down 50 to 75%' : 'Down more than 75%'));
            $buckets[$k]++;
        }
        $brows = array();
        foreach ($buckets as $k => $v) {
            $brows[] = array($k, $v, $k === 'Up' ? 'var(--alive)' : 'var(--danger)');
        }
        $chapters = array(
            array('title' => 'Solana leads the new listings', 'figure' => self::bars($chains, function ($v) { return $v . ' listings'; }),
                'text' => 'Home chain of the ' . $l['total'] . ' coins Coingecko listed most recently.',
                'means' => 'Solana is where new tokens are made, so it is also where most of the listing churn happens.'),
            array('title' => 'Most go down after listing', 'figure' => self::bars($brows, function ($v) { return $v . ' tokens'; }),
                'text' => 'Solana listings by price change since their first price on Coingecko (listed a day or more ago).',
                'means' => 'A listing is often the moment early holders get a wider market to sell into.'),
        );
        return array('slug' => 'listing-hangover', 'title' => 'The listing hangover', 'dek' => 'What happens to Solana tokens after they get listed on Coingecko.',
            'hero' => array($l['median_since'] !== null ? fmt_chg($l['median_since']) : 'pending', 'median Solana listing since its first price'), 'chapters' => $chapters, 'icon' => 'rocket', 'tone' => 'purple',
            'sources' => array('/listings' => 'New listings'));
    }
}
