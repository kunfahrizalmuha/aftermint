<?php

/**
 * The weekly report: one issue that reads the whole site and writes what the numbers mean. Rebuilt from the
 * cached datasets (no extra Coingecko calls), exported as a web page, Markdown, email-ready HTML and RSS.
 */
class Weekly
{
    private static function c($k)
    {
        $d = Cache::read($k);
        return $d ? $d['v'] : null;
    }

    public static function data()
    {
        $b = Stats::board();
        $sec = Sectors::cached();
        $season = $sec ? Season::data() : null;
        $supply = $sec ? Supply::data() : null;
        $tre = self::c('treasury_v1');
        $pools = self::c('pools_v1');
        $stab = self::c('stables_v1');
        $stak = self::c('staking_v1');
        $perps = self::c('perps_v1');
        $dom = self::c('dominance_v1');
        $list = self::c('listings_v1');
        $hold = self::c('holders_v1');
        $risk = $sec ? Research::risk() : null;
        $dd = $sec ? Research::drawdowns() : null;
        $hg = self::c('holdergrowth_v1');
        $now = time();
        $issue = gmdate('F j, Y', $now);
        $sections = array();
        $tldr = array();

        if ($sec) {
            $note = Sectors::note($sec);
            $tldr[] = $note['headline'] . '.';
            $sections[] = array('key' => 'sectors', 'title' => 'Sector rotation', 'url' => '/sectors', 'icon' => 'layers',
                'lead' => $note['paragraphs'][0], 'more' => isset($note['paragraphs'][1]) ? $note['paragraphs'][1] : '',
                'means' => 'Share moves faster than prices: a sector gaining share in a falling market is where money is hiding, not necessarily where it is making money.');
        }
        if ($season && $season['windows'][30]) {
            $w = $season['windows'][30];
            $tldr[] = $w['beat'] . ' of the ' . $w['n'] . ' largest Solana tokens beat SOL over 30 days (season index ' . $w['index'] . ').';
            $sections[] = array('key' => 'season', 'title' => 'Season index', 'url' => '/season', 'icon' => 'fire',
                'lead' => implode(' ', array_slice($season['note'], 0, 2)), 'more' => '',
                'means' => $w['index'] >= 75 ? 'Tokens are beating SOL broadly: risk appetite is spreading down the curve.' : ($w['index'] <= 25 ? 'SOL is beating almost everything built on it: holding SOL has been the better trade.' : 'Neither SOL nor its tokens lead clearly: picking matters more than direction.'));
        }
        if ($b && empty($b['empty'])) {
            $wk = $b['ranges']['week']['all'];
            $liq = Stats::liquidity($b['ranges']['all']['from'], $b['ranges']['all']['to']);
            $tldr[] = 'Half of new launchpad tokens stopped trading within ' . fmt_hl($wk) . '; ' . fmt_pct($liq['day3']) . ' still had real liquidity three days in.';
            $sections[] = array('key' => 'launches', 'title' => 'Launches', 'url' => '/survival', 'icon' => 'pulse',
                'lead' => fmt_int($wk['n']) . ' tokens launched on Solana launchpads in the last measured week. Half stopped trading within ' . fmt_hl($wk) . ', ' . fmt_pct($wk['s24h']) . ' still traded a day later, and ' . fmt_pct($wk['grad_rate']) . ' graduated from the bonding curve.',
                'more' => 'Only ' . fmt_pct($liq['day3']) . ' of all launches still had $1,000 or more in their pools three days after launch.',
                'means' => 'A fresh launch is a coin flip that lands on zero within minutes most of the time; the base rate is the first thing to check before any chart.');
        }
        if ($pools) {
            $v = $pools['verdicts'];
            $tv = max(1, $v['organic']['vol'] + $v['watch']['vol'] + $v['suspect']['vol']);
            $top = $pools['dexes'][0];
            $sections[] = array('key' => 'dex', 'title' => 'DEX share and real volume', 'url' => '/dexes', 'icon' => 'bars',
                'lead' => $top['name'] . ' carried ' . fmt_pct($top['vol_share']) . ' of the volume in Solana\'s 200 busiest pools. ' . fmt_pct($v['suspect']['vol'] / $tv) . ' of token-pool volume came from pools that look like wash trading.',
                'more' => '', 'means' => 'Headline volume overstates real demand; the wash share is the discount to apply.');
            $tldr[] = fmt_pct($v['suspect']['vol'] / $tv) . ' of the busiest token-pool volume looks like wash trading.';
        }
        if ($stab || $stak) {
            $lead = '';
            if ($stab) {
                $lead .= fmt_usd($stab['total']) . ' of stablecoins live on Solana, ' . fmt_pct($stab['share_of_all']) . ' of all stablecoin supply. ';
            }
            if ($stak) {
                $lead .= round($stak['total_sol'] / 1e6, 1) . 'M SOL sits in liquid staking tokens, ' . fmt_pct($stak['share_of_supply']) . ' of circulating SOL' . ($stak['median_apy'] !== null ? ', earning about ' . fmt_pct($stak['median_apy']) . ' a year by price' : '') . '.';
            }
            $sections[] = array('key' => 'capital', 'title' => 'Dollars and staked SOL', 'url' => '/stablecoins', 'icon' => 'coin', 'lead' => trim($lead), 'more' => '',
                'means' => 'Stablecoins on the chain are dry powder: they can buy Solana tokens without a bridge. Liquid staking is SOL that earns but can still be sold in one step.');
        }
        if ($perps) {
            $sol = null;
            foreach ($perps['coins'] as $x) {
                if ($x['id'] === 'solana') {
                    $sol = $x;
                }
            }
            $sections[] = array('key' => 'perps', 'title' => 'Leverage', 'url' => '/perps', 'icon' => 'pulse',
                'lead' => 'Open interest on SOL and Solana token perpetuals is ' . fmt_usd($perps['total_oi']) . ($sol ? ', ' . fmt_usd($sol['oi']) . ' of it on SOL' : '') . '. Shorts pay longs on ' . $perps['negative'] . ' tokens.',
                'more' => '', 'means' => 'Negative funding means traders pay to be short: crowded shorts can fuel sharp squeezes.');
        }
        if ($tre) {
            $tldr[] = $tre['under'] . ' of ' . $tre['known'] . ' SOL treasury companies are under water.';
            $sections[] = array('key' => 'treasury', 'title' => 'Treasury companies', 'url' => '/treasuries', 'icon' => 'shield',
                'lead' => 'Public companies hold ' . round($tre['total_holdings'] / 1e6, 1) . 'M SOL at an average cost of ' . fmt_usd_whole($tre['avg_cost']) . '. With SOL at ' . fmt_usd($tre['price']) . ', ' . $tre['under'] . ' of ' . $tre['known'] . ' are under water and ' . $tre['below_nav'] . ' trade below the SOL they hold.',
                'more' => '', 'means' => 'A company worth less than its SOL is under pressure to sell SOL to buy back shares; that is supply waiting above the market.');
        }
        if ($dd) {
            $sections[] = array('key' => 'ath', 'title' => 'Road to all-time high', 'url' => '/drawdowns', 'icon' => 'line',
                'lead' => 'The median Solana token is ' . fmt_pct_whole(-$dd['median']) . ' below its all-time high; ' . $dd['buckets']['e']['n'] . ' of ' . $dd['tokens'] . ' are more than 90% below. ' . $dd['recent_ath'] . ' set a new high in the last 30 days.',
                'more' => '', 'means' => 'A token 90% down needs to rise tenfold to get back. New highs in a weak market point to where the strength is.');
        }
        if ($hg) {
            $q = $hg['quads'];
            $sections[] = array('key' => 'holders', 'title' => 'Holder growth', 'url' => '/holder-growth', 'icon' => 'users',
                'lead' => 'Among the 40 largest Solana tokens, ' . $q['accumulation'] . ' gained holders while their price fell over 30 days, and ' . $q['exit'] . ' lost both holders and price.',
                'more' => '', 'means' => 'Holders rising into a falling price is the pattern of accumulation; holders and price falling together is people leaving.');
        }
        if ($list && isset($list['chains']['solana'])) {
            $sections[] = array('key' => 'listings', 'title' => 'New listings', 'url' => '/listings', 'icon' => 'rocket',
                'lead' => $list['chains']['solana'] . ' of the last ' . $list['total'] . ' Coingecko listings live on Solana.' . ($list['median_since'] !== null ? ' The median one is ' . fmt_chg($list['median_since']) . ' since its first price, and ' . fmt_pct_whole($list['up_share']) . ' trade above it.' : ''),
                'more' => '', 'means' => 'Getting listed is not a launch pad: most new listings lose value in their first weeks.');
        }
        if ($dom) {
            $sections[] = array('key' => 'dominance', 'title' => 'SOL against the market', 'url' => '/dominance', 'icon' => 'line',
                'lead' => 'SOL is ' . number_format($dom['dom']['sol'], 2) . '% of the crypto market' . ($dom['dom_ago']['365'] !== null ? ', against ' . number_format($dom['dom_ago']['365'], 2) . '% a year ago' : '') . '. Priced in bitcoin it is ' . Season::chg($dom['sol_btc']['ch365']) . ' over the year.',
                'more' => '', 'means' => 'Dominance strips out the market\'s own moves: it says whether SOL is winning or losing share, whatever the price does.');
        }
        if ($risk) {
            $sections[] = array('key' => 'risk', 'title' => 'Risk', 'url' => '/risk', 'icon' => 'pulse',
                'lead' => 'The median Solana token moved ' . number_format($risk['median_beta'], 2) . 'x as much as SOL over the week, with a correlation of ' . number_format($risk['median_corr'], 2) . '. ' . $risk['tight'] . ' tokens track SOL closely; ' . $risk['loose'] . ' barely follow it.',
                'more' => '', 'means' => 'High beta amplifies SOL in both directions; low correlation is the rare place where SOL\'s moves do not decide the outcome.');
        }
        $tldr = array_slice($tldr, 0, 5);
        $title = 'The Solana week: ' . ($sec ? Sectors::note($sec)['headline'] : 'markets, launches and money');
        return array('updated' => $now, 'issue' => $issue, 'title' => $title, 'tldr' => $tldr, 'sections' => $sections,
            'sector_mix' => $sec ? $sec['sectors'] : array());
    }

    public static function markdown($d)
    {
        $md = '# ' . $d['title'] . "\n\n*Aftermint weekly, " . $d['issue'] . ". Data provided by Coingecko.*\n\n## In short\n\n";
        foreach ($d['tldr'] as $t) {
            $md .= '- ' . $t . "\n";
        }
        foreach ($d['sections'] as $s) {
            $md .= "\n## " . $s['title'] . "\n\n" . $s['lead'] . ($s['more'] ? ' ' . $s['more'] : '') . "\n\n**What it means:** " . $s['means'] . "\n\n[Open the data](" . am_abs($s['url']) . ")\n";
        }
        $md .= "\n---\n\nNot financial advice. Built by Aftermint on Coingecko data: " . am_abs('/weekly') . "\n";
        return $md;
    }

    /** Email-safe HTML: inline styles, one column, no scripts. */
    public static function emailHtml($d)
    {
        $h = '<div style="max-width:640px;margin:0 auto;font-family:Red Hat Text,-apple-system,BlinkMacSystemFont,Segoe UI,sans-serif;color:#1b2029;line-height:1.55;font-size:16px">'
            . '<p style="font-size:13px;color:#5b6372;margin:0 0 8px">Aftermint weekly &middot; ' . e($d['issue']) . '</p>'
            . '<h1 style="font-size:26px;line-height:1.2;margin:0 0 16px">' . e($d['title']) . '</h1>'
            . '<div style="background:#f3f5f8;border-radius:10px;padding:14px 18px;margin:0 0 20px"><p style="margin:0 0 6px;font-weight:bold">In short</p><ul style="margin:0;padding-left:20px">';
        foreach ($d['tldr'] as $t) {
            $h .= '<li style="margin:4px 0">' . e($t) . '</li>';
        }
        $h .= '</ul></div>';
        foreach ($d['sections'] as $s) {
            $h .= '<h2 style="font-size:19px;margin:24px 0 6px">' . e($s['title']) . '</h2><p style="margin:0 0 8px">' . e($s['lead'] . ($s['more'] ? ' ' . $s['more'] : '')) . '</p>'
                . '<p style="margin:0 0 8px;color:#5b6372"><b style="color:#1b2029">What it means:</b> ' . e($s['means']) . '</p>'
                . '<p style="margin:0"><a href="' . e(am_abs($s['url'])) . '" style="color:#257de0">Open the data</a></p>';
        }
        $h .= '<hr style="border:0;border-top:1px solid #e3e6eb;margin:28px 0 12px"><p style="font-size:12px;color:#5b6372">Not financial advice. Data provided by Coingecko. <a href="' . e(am_abs('/weekly')) . '" style="color:#5b6372">Read on the web</a>.</p></div>';
        return $h;
    }

    /** RSS 2.0: the weekly issue, the daily recap and the daily notes of the last week. */
    public static function rss()
    {
        $d = self::data();
        $items = array();
        $items[] = array('title' => $d['title'], 'link' => am_abs('/weekly'), 'guid' => am_abs('/weekly') . '#' . gmdate('Y-W', $d['updated']), 'date' => $d['updated'], 'desc' => implode(' ', $d['tldr']));
        $items[] = array('title' => 'Solana today in 60 seconds, ' . gmdate('M j', time()), 'link' => am_abs('/recap'), 'guid' => am_abs('/recap') . '#' . gmdate('Y-m-d'), 'date' => time(), 'desc' => 'The daily recap: SOL, the biggest movers, where the volume went, launches, graduations and treasury companies, with a 60 second video.');
        foreach (array_slice(array_reverse(Pages::dayList(Stats::board()), true), 0, 7, true) as $day => $v) {
            $items[] = array('title' => 'Daily note: Solana launches on ' . gmdate('F j', strtotime($day . ' UTC')) . ($v['status'] === 'early' ? ' (early read)' : ''), 'link' => am_abs('/daily/' . $day), 'guid' => am_abs('/daily/' . $day) . '#' . $v['status'],
                'date' => strtotime($day . ' 23:59:59 UTC'), 'desc' => fmt_int($v['n']) . ' tokens launched on Solana launchpads.' . ($v['half_life'] !== null ? ' Half-life ' . fmt_dur($v['half_life']) . '.' : ''));
        }
        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>'
            . '<title>Aftermint: Solana, measured</title><link>' . e(am_abs('/')) . '</link><atom:link href="' . e(am_abs('/feed.xml')) . '" rel="self" type="application/rss+xml"/>'
            . '<description>Weekly report, daily recap and daily launch notes about Solana, built on Coingecko data.</description><language>en</language>';
        foreach ($items as $i) {
            $x .= '<item><title>' . e($i['title']) . '</title><link>' . e($i['link']) . '</link><guid isPermaLink="false">' . e($i['guid']) . '</guid><pubDate>' . gmdate('D, d M Y H:i:s', min(time(), $i['date'])) . ' GMT</pubDate><description>' . e($i['desc']) . '</description></item>';
        }
        return $x . '</channel></rss>';
    }
}
