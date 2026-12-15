<?php

/**
 * Statements: short, true sentences written from the cached Coingecko datasets behind every page, each said two or
 * three ways and tied to the page its number comes from. Threads for X are drawn from them with a seed, so every
 * reader gets a different thread (different statements, order, wording and numbering), and the same seed always
 * gives the same thread. Nothing here calls Coingecko: it only reads what the pages already show.
 */
class Statements
{
    const MAX = 280;

    /** Topics: label, what it covers, the page a thread links back to. */
    public static function topics()
    {
        return array(
            'launches' => array('Launches', 'What happens to Solana tokens after launch', '/survival'),
            'market' => array('Market', 'SOL, movers, season, mood and dominance', '/recap'),
            'sectors' => array('Sectors', 'Which Solana sectors are taking share', '/sectors'),
            'onchain' => array('Onchain', 'DEXes, wash trading, stablecoins, staking, RWAs', '/dexes'),
            'capital' => array('Money', 'Treasury companies, leverage, supply and NFTs', '/treasuries'),
            'mix' => array('Everything', 'One thread across every topic', '/'),
        );
    }

    // ------------------------------------------------------------------ number words for posts

    private static function pct($p)
    {
        if ($p === null) {
            return null;
        }
        $a = abs($p);
        if ($a >= 0.095) {
            return round($p * 100) . '%';
        }
        if ($a >= 0.01) {
            return rtrim(rtrim(number_format($p * 100, 1), '0'), '.') . '%';
        }
        return rtrim(rtrim(number_format($p * 100, 2), '0'), '.') . '%';
    }

    /** Signed change from a fraction: +12%, -8%. Plain hyphen so the text pastes cleanly into X. */
    private static function chg($x, $digits = 0)
    {
        if ($x === null) {
            return null;
        }
        $v = round($x * 100, $digits);
        if ($v == 0) {
            return 'flat';
        }
        return ($v > 0 ? '+' : '-') . number_format(abs($v), $digits) . '%';
    }

    private static function pts($x)
    {
        $v = round($x * 100, 1);
        return ($v > 0 ? '+' : ($v < 0 ? '-' : '')) . number_format(abs($v), 1) . ' points';
    }

    /** Dollars, with trillions spelled as T (fmt_usd stops at billions). */
    private static function usd($v)
    {
        return abs($v) >= 1e12 ? '$' . number_format($v / 1e12, 2) . 'T' : fmt_usd($v);
    }

    private static function dur($s)
    {
        if ($s === null) {
            return null;
        }
        $one = function ($v, $unit) {
            $t = $v < 10 ? rtrim(rtrim(number_format($v, 1), '0'), '.') : (string) round($v);
            return $t . ' ' . $unit . ($t === '1' ? '' : 's');
        };
        if ($s < 90) {
            return $one(round($s), 'second');
        }
        if ($s < 5400) {
            return $one($s / 60, 'minute');
        }
        if ($s < 172800) {
            return $one($s / 3600, 'hour');
        }
        if ($s < 2 * 365 * 86400) {
            return $one($s / 86400, 'day');
        }
        return $one($s / (365 * 86400), 'year');
    }

    private static function oneIn($p)
    {
        return $p > 0 ? 'about 1 in ' . fmt_int(round(1 / $p)) : null;
    }

    private static function tag($sym, $name)
    {
        // Symbols and names are written by token creators: both go through the offensive-name filter first.
        $sym = trim(Display::safeSymbol((string) $sym, (string) $name));
        return preg_match('/^[A-Za-z][A-Za-z0-9]{0,9}$/', $sym) ? '$' . strtoupper($sym) : Display::safeName($name);
    }

    private static function c($k)
    {
        $d = Cache::read($k);
        return $d ? $d['v'] : null;
    }

    // ------------------------------------------------------------------ the bank

    /** Every statement the site can make right now, across all topics. Cached for two minutes. */
    public static function bank()
    {
        $b = Cache::remember('stmt_bank_v1', 120, function () {
            return Statements::build();
        });
        // Never serve an empty or broken bank for two minutes: rebuild it now instead.
        if (!is_array($b) || !$b) {
            $b = self::build();
            if ($b) {
                Cache::put('stmt_bank_v1', $b);
            }
        }
        return $b;
    }

    /** One statement: [id, topics, group, page, as of, can open a thread, weight, variants]. */
    private static function s($id, $topics, $group, $page, $asof, $hook, $w, $say)
    {
        $say = array_values(array_filter($say, function ($t) {
            return is_string($t) && $t !== '' && mb_strlen($t) <= 250 && strpos($t, 'n/a') === false;
        }));
        if (!$say) {
            return null;
        }
        return array('id' => $id, 'topics' => (array) $topics, 'group' => $group, 'page' => $page, 'asof' => (int) $asof, 'hook' => (bool) $hook, 'w' => $w, 'say' => $say);
    }

    public static function build()
    {
        $out = array();
        $add = function ($s) use (&$out) {
            if ($s) {
                $s['ord'] = count($out);
                $out[] = $s;
            }
        };
        $safe = function ($f) {
            try {
                return call_user_func($f);
            } catch (Throwable $ex) {
                am_log('statements: ' . $ex->getMessage());
                return null;
            }
        };
        foreach (array('launches', 'market', 'sectors', 'onchain', 'capital') as $part) {
            $list = $safe(array('Statements', 'part' . ucfirst($part)));
            foreach ((array) $list as $s) {
                $add($s);
            }
        }
        return $out;
    }

    public static function partLaunches()
    {
        $o = array();
        $b = Stats::board();
        if ($b && empty($b['empty'])) {
            $wk = $b['ranges']['week'];
            $a = $wk['all'];
            $at = (int) $b['generated'];
            $days = max(1, round(($wk['to'] - $wk['from']) / 86400));
            $when = $days <= 1 ? 'on ' . gmdate('M j', $wk['from']) : 'from ' . gmdate('M j', $wk['from']) . ' to ' . gmdate('M j', $wk['to'] - 1);
            $n = fmt_int($a['n']);
            $T = array('launches');
            if ($a['half_life'] !== null) {
                $hl = self::dur($a['half_life']);
                $o[] = self::s('l_halflife', $T, 'survival', '/survival', $at, true, 5, array(
                    'Half of the ' . $n . ' tokens launched on Solana launchpads ' . $when . ' stopped trading within ' . $hl . '.',
                    $n . ' tokens launched on Solana launchpads ' . $when . '. Half of them were dead within ' . $hl . '.',
                    'The half-life of a Solana launchpad token is ' . $hl . ': that is how long it took half of the ' . $n . ' launches ' . $when . ' to stop trading.',
                ));
            }
            $o[] = self::s('l_minute', $T, 'minute', '/survival', $at, true, 4, array(
                self::pct(1 - $a['s1m']) . ' of new Solana launchpad tokens never traded again after their first minute.',
                'One minute after launch, ' . self::pct(1 - $a['s1m']) . ' of Solana launchpad tokens had already made their last trade.',
            ));
            $o[] = self::s('l_hour', $T, 'hour', '/survival', $at, false, 3, array(
                'Only ' . self::pct($a['s1h']) . ' of Solana launchpad tokens were still trading one hour after launch.',
                self::pct(1 - $a['s1h']) . ' of launches were dead before they were an hour old.',
            ));
            $o[] = self::s('l_day', $T, 'day', '/survival', $at, true, 4, array(
                'A day after launch, ' . self::pct($a['s24h']) . ' of Solana launchpad tokens still traded: ' . self::oneIn($a['s24h']) . '.',
                'Survive one day and a token is already in the top ' . self::pct($a['s24h']) . ' of Solana launches.',
            ));
            if ($a['s72h'] !== null && $a['s72h'] > 0) {
                $o[] = self::s('l_3day', $T, 'day3', '/survival', $at, false, 3, array(
                    'Three days after launch, ' . self::pct($a['s72h']) . ' of Solana launchpad tokens were still trading: ' . self::oneIn($a['s72h']) . '.',
                    'Of ' . $n . ' Solana launches ' . $when . ', ' . fmt_int(round($a['n'] * $a['s72h'])) . ' were still trading three days later.',
                ));
            }
            $o[] = self::s('l_grad', $T, 'grad', '/survival', $at, false, 3, array(
                fmt_int($a['grad']) . ' of ' . $n . ' launches ' . $when . ' graduated from the bonding curve to a real DEX pool: ' . self::pct($a['grad_rate']) . '.',
                'Graduation is rare: ' . self::pct($a['grad_rate']) . ' of Solana launchpad tokens filled their bonding curve ' . $when . '.',
            ));
            if ($a['grad_median'] !== null && $a['grad'] >= 50) {
                $o[] = self::s('l_gradtime', $T, 'gradtime', '/survival', $at, false, 2, array(
                    'The tokens that did graduate were fast: the median one filled its bonding curve ' . self::dur($a['grad_median']) . ' after launch.',
                    'Median time from launch to graduation on Solana launchpads: ' . self::dur($a['grad_median']) . '.',
                ));
            }
            if ($a['meaningful'] !== null) {
                $o[] = self::s('l_volume3', $T, 'meaningful', '/survival', $at, false, 3, array(
                    'Only ' . fmt_int($a['meaningful']) . ' of the ' . $n . ' tokens launched ' . $when . ' were still doing $1,000 of daily volume three days later.',
                    fmt_int($a['meaningful']) . ' out of ' . $n . '. That is how many launches ' . $when . ' still did $1,000 a day in volume on day three.',
                ));
            }
            $liq = null;
            try {
                $liq = Stats::liquidity($b['ranges']['all']['from'], $b['ranges']['all']['to']);
            } catch (Throwable $ex) {
                $liq = null;
            }
            if ($liq && $liq['day3'] !== null && $liq['n'] > 0) {
                $o[] = self::s('l_liquid', $T, 'liquid', '/launchpads', $at, true, 4, array(
                    'Of ' . fmt_int($liq['n']) . ' Solana launches measured, ' . fmt_int($liq['liquid3']) . ' still had $1,000 or more of real liquidity on day three: ' . self::pct($liq['day3']) . '.',
                    'Real liquidity three days after launch: ' . self::pct($liq['day3']) . ' of Solana launchpad tokens had $1,000 or more in a pool that still trades.',
                ));
            }
            // Launchpads: the busiest and the longest lived (with enough launches to mean something).
            $lps = $wk['lp'];
            $best = null;
            $big = null;
            foreach ($lps as $id => $s) {
                if ($big === null || $s['n'] > $lps[$big]['n']) {
                    $big = $id;
                }
                if ($s['n'] >= 200 && $s['half_life'] !== null && ($best === null || $s['half_life'] > $lps[$best]['half_life'])) {
                    $best = $id;
                }
            }
            if ($big !== null && $a['n'] > 0) {
                $o[] = self::s('l_lpbig', $T, 'lpmix', '/launchpads', $at, false, 2, array(
                    Launchpads::name($big) . ' launched ' . self::pct($lps[$big]['n'] / $a['n']) . ' of all Solana launchpad tokens ' . $when . ': ' . fmt_int($lps[$big]['n']) . ' of ' . $n . '.',
                    'Launchpad market share ' . $when . ': ' . Launchpads::name($big) . ' alone made ' . fmt_int($lps[$big]['n']) . ' of the ' . $n . ' new Solana tokens.',
                ));
            }
            if ($best !== null && $a['half_life'] !== null && $best !== $big) {
                $o[] = self::s('l_lpbest', $T, 'lpbest', '/launchpads', $at, false, 3, array(
                    Launchpads::name($best) . ' tokens lasted longest: a half-life of ' . self::dur($lps[$best]['half_life']) . ', against ' . self::dur($a['half_life']) . ' across all Solana launchpads.',
                    'Where you launch matters. Half-life on ' . Launchpads::name($best) . ': ' . self::dur($lps[$best]['half_life']) . '. Across all launchpads: ' . self::dur($a['half_life']) . '.',
                ));
            }
            $lines = array();
            uasort($lps, function ($x, $y) {
                return $y['n'] - $x['n'];
            });
            foreach (array_slice($lps, 0, 4, true) as $id => $s) {
                if ($s['half_life'] !== null) {
                    $lines[] = Launchpads::name($id) . ': ' . fmt_int($s['n']) . ' launches, half-life ' . self::dur($s['half_life']);
                }
            }
            if (count($lines) >= 2) {
                $o[] = self::s('l_lptable', $T, 'lptable', '/launchpads', $at, false, 2, array(
                    "By launchpad, " . $when . ":\n" . implode("\n", $lines),
                    "Launches and half-life by launchpad:\n" . implode("\n", $lines),
                ));
            }
        }
        // Today, from the early read.
        $e = Early::day(gmdate('Y-m-d'));
        if ($e && $e['n'] >= 100) {
            $start = strtotime(gmdate('Y-m-d') . ' 00:00:00 UTC');
            $hours = max(1, ($e['last_window'] + 900 - $start) / 3600);
            $at = (int) $e['read_to'];
            $T = array('launches', 'market');
            $o[] = self::s('l_today', $T, 'today', '/daily', $at, true, 4, array(
                fmt_int($e['n']) . ' tokens launched on Solana launchpads so far today, about ' . fmt_int(round($e['n'] / $hours)) . ' an hour.',
                'Solana launchpads so far today: ' . fmt_int($e['n']) . ' new tokens, roughly ' . fmt_int(round($e['n'] / $hours / 60)) . ' every minute.',
            ));
            if ($e['young'] >= 100) {
                $o[] = self::s('l_secondhour', array('launches'), 'secondhour', '/daily', $at, false, 3, array(
                    'Of today\'s launches old enough to check, only ' . self::pct($e['second_hour']) . ' still traded on their launch pool in their second hour.',
                    'Two hours after launch, ' . self::pct(1 - $e['second_hour']) . ' of today\'s Solana tokens had gone quiet on their launch pool.',
                ));
                $o[] = self::s('l_busy', array('launches'), 'busy', '/daily', $at, false, 2, array(
                    self::pct($e['busy']) . ' of today\'s launches drew 50 or more different traders. ' . self::pct($e['quiet']) . ' had two trades or fewer.',
                    'Most launches never find a crowd: only ' . self::pct($e['busy']) . ' of today\'s drew 50 or more traders.',
                ));
            }
            if (!empty($e['top'])) {
                $t = $e['top'][0];
                $o[] = self::s('l_toptoday', array('launches'), 'toptoday', '/daily', $at, false, 2, array(
                    'Most traded launch today so far: ' . Display::safeName($t['name']) . ' (' . self::tag($t['symbol'], $t['name']) . '), ' . fmt_usd($t['vol']) . ' of volume and ' . fmt_int($t['traders']) . ' traders when it was checked.',
                ));
            }
        }
        $r = self::c('recap_v3');
        if ($r && !empty($r['graduations']) && $r['graduations']['recent'] !== null && $r['graduations']['recent'] > 0) {
            $g = $r['graduations'];
            $o[] = self::s('l_gradnow', array('launches', 'market'), 'gradnow', '/live', (int) $r['updated'], false, 2, array(
                fmt_int($g['recent']) . ' Solana tokens graduated from a bonding curve in the last ' . (int) $g['window_h'] . ' hours.',
                'In the last ' . (int) $g['window_h'] . ' hours, ' . fmt_int($g['recent']) . ' Solana launchpad tokens filled their bonding curve and moved to a DEX.',
            ));
        }
        return $o;
    }

    public static function partMarket()
    {
        $o = array();
        $r = self::c('recap_v3');
        $T = array('market');
        if ($r && $r['sol']) {
            $at = (int) $r['updated'];
            $ch = $r['sol']['ch24'] === null ? null : $r['sol']['ch24'] / 100;
            $o[] = self::s('m_sol', $T, 'sol', '/coin/solana', $at, true, 4, array(
                'SOL is at ' . fmt_usd($r['sol']['price']) . ', ' . self::chg($ch) . ' in 24 hours, with ' . fmt_usd($r['sol']['vol24']) . ' traded.',
                'SOL ' . fmt_usd($r['sol']['price']) . ' (' . self::chg($ch) . ' in 24 hours). Market cap ' . fmt_usd($r['sol']['mcap']) . '.',
            ));
            $up = array();
            foreach (array_slice($r['gainers'], 0, 3) as $c) {
                $up[] = self::tag($c['symbol'], $c['name']) . ' ' . self::chg($c['ch24'] / 100);
            }
            $down = array();
            foreach (array_slice($r['losers'], 0, 3) as $c) {
                $down[] = self::tag($c['symbol'], $c['name']) . ' ' . self::chg($c['ch24'] / 100);
            }
            if ($up) {
                $o[] = self::s('m_gainers', $T, 'movers', '/recap', $at, false, 3, array(
                    'Biggest Solana gainers in 24 hours, $5M+ market cap: ' . implode(', ', $up) . '.',
                    "Up the most on Solana today ($5M+ market cap):\n" . implode("\n", $up),
                ));
            }
            if ($down) {
                $o[] = self::s('m_losers', $T, 'losers', '/recap', $at, false, 2, array(
                    'Hardest hit Solana tokens in 24 hours, $5M+ market cap: ' . implode(', ', $down) . '.',
                    "Down the most on Solana today ($5M+ market cap):\n" . implode("\n", $down),
                ));
            }
            if (!empty($r['volume']['leaders'])) {
                $v = $r['volume']['leaders'][0];
                $o[] = self::s('m_volume', $T, 'volume', '/recap', $at, false, 3, array(
                    fmt_usd($r['volume']['total']) . ' traded across ' . fmt_int($r['volume']['coins']) . ' Solana tokens in 24 hours. ' . self::tag($v['symbol'], $v['name']) . ' led with ' . fmt_usd($v['vol']) . '.',
                    'Where the Solana volume went: ' . self::tag($v['symbol'], $v['name']) . ' took ' . fmt_usd($v['vol']) . ' of the ' . fmt_usd($r['volume']['total']) . ' traded in Solana tokens in 24 hours.',
                ));
            }
        }
        $t = self::c('today_v1');
        if ($t && $t['own'] !== null) {
            $o[] = self::s('m_own', $T, 'own', '/today', (int) $t['updated'], true, 3, array(
                'SOL moved ' . self::chg($t['sol'], 1) . ' in 24 hours. The whole market moved ' . self::chg($t['market'], 1) . ', so SOL\'s own part of the move was ' . self::chg($t['own'], 1) . '.',
                'Strip out the market and SOL\'s own move today was ' . self::chg($t['own'], 1) . ' (total ' . self::chg($t['sol'], 1) . ', market ' . self::chg($t['market'], 1) . ').',
            ));
        }
        $season = null;
        $mood = null;
        try {
            $season = Sectors::cached() ? Season::data() : null;
            $mood = Sectors::cached() ? Explore::mood() : null;
        } catch (Throwable $ex) {
            am_log('statements market: ' . $ex->getMessage());
        }
        if ($season && $season['windows'][30]) {
            $w = $season['windows'][30];
            $o[] = self::s('m_season', $T, 'season', '/season', (int) $season['updated'], true, 4, array(
                $w['beat'] . ' of the ' . $w['n'] . ' largest Solana tokens beat SOL over the last 30 days. Season index: ' . $w['index'] . ', ' . strtolower($w['label']) . '.',
                'Solana season index, 30 days: ' . $w['index'] . ' of 100 (' . strtolower($w['label']) . '). ' . $w['beat'] . ' of the top ' . $w['n'] . ' tokens did better than holding SOL.',
            ));
        }
        if ($mood) {
            $weak = null;
            foreach ($mood['parts'] as $p) {
                if ($weak === null || $p['value'] < $weak['value']) {
                    $weak = $p;
                }
            }
            $o[] = self::s('m_mood', $T, 'mood', '/mood', (int) $mood['updated'], false, 3, array(
                'Solana market mood: ' . round($mood['score']) . ' of 100, ' . strtolower($mood['label']) . '. The weakest of its five inputs: ' . $weak['name'] . ', at ' . round($weak['value']) . '.',
                'Mood reading for Solana: ' . round($mood['score']) . '/100 (' . strtolower($mood['label']) . ').',
            ));
        }
        $d = self::c('dominance_v1');
        if ($d) {
            $at = (int) $d['updated'];
            if ($d['dom_ago']['365'] !== null) {
                $o[] = self::s('m_dominance', $T, 'dominance', '/dominance', $at, false, 3, array(
                    'SOL is ' . number_format($d['dom']['sol'], 2) . '% of the whole crypto market, against ' . number_format($d['dom_ago']['365'], 2) . '% a year ago.',
                    'SOL dominance: ' . number_format($d['dom']['sol'], 2) . '% today, ' . number_format($d['dom_ago']['30'], 2) . '% a month ago, ' . number_format($d['dom_ago']['365'], 2) . '% a year ago.',
                ));
            }
            if ($d['sol_btc']['ch365'] !== null) {
                $o[] = self::s('m_solbtc', $T, 'solbtc', '/dominance', $at, false, 2, array(
                    'Priced in bitcoin, SOL is ' . self::chg($d['sol_btc']['ch365']) . ' over the year and ' . self::chg($d['sol_btc']['ch30']) . ' over 30 days.',
                    'SOL/BTC: ' . self::chg($d['sol_btc']['ch30']) . ' in 30 days, ' . self::chg($d['sol_btc']['ch365']) . ' in a year. SOL/ETH: ' . self::chg($d['sol_eth']['ch365']) . ' in a year.',
                ));
            }
            $o[] = self::s('m_total', $T, 'total', '/dominance', $at, false, 1, array(
                'The whole crypto market is worth ' . self::usd($d['total_mcap']) . ', ' . self::chg($d['total_ch24'], 1) . ' in 24 hours.',
            ));
        }
        $why = self::c('why_v1');
        if ($why && !empty($why['movers'])) {
            $ms = $why['movers'];
            usort($ms, function ($a, $b) {
                return abs($b['ch24']) < abs($a['ch24']) ? -1 : 1;
            });
            foreach (array_slice($ms, 0, 2) as $i => $m) {
                $first = $m['reasons'] ? $m['reasons'][0]['text'] : '';
                $o[] = self::s('m_why_' . $i, $T, 'why' . $i, '/why', (int) $why['updated'], $i === 0, 4, array(
                    self::tag($m['symbol'], $m['name']) . ' ' . self::chg($m['ch24']) . ' in 24 hours. Why, from the data: ' . $m['summary_lc'] . '.',
                    self::tag($m['symbol'], $m['name']) . ' ' . self::chg($m['ch24']) . ' in 24 hours. ' . $first,
                ));
            }
        }
        $chg = self::c('changes_v1');
        if ($chg && !empty($chg['items'])) {
            foreach (array_slice($chg['items'], 0, 3) as $i => $it) {
                $o[] = self::s('m_chg_' . $i, $T, 'chg_' . $it['key'], $it['page'], (int) $chg['updated'], $i === 0, 3, array(
                    $it['title'] . ': ' . $it['text'],
                    $it['text'],
                ));
            }
        }
        $nar = self::c('narratives_v2');
        if ($nar && $nar['count'] > 0) {
            $lead = null;
            foreach ($nar['rows'] as $row) {
                if ($row['mcap'] >= 1e9 && $row['ch24'] !== null && ($lead === null || $row['ch24'] > $lead['ch24'])) {
                    $lead = $row;
                }
            }
            $o[] = self::s('m_narratives', $T, 'narratives', '/narratives', (int) $nar['updated'], false, 2, array(
                $nar['up'] . ' of ' . $nar['count'] . ' crypto narratives are up in the last 24 hours.' . ($lead ? ' Best of the $1B+ ones: ' . $lead['name'] . ', ' . self::chg($lead['ch24']) . '.' : ''),
                'Narrative check: ' . $nar['up'] . ' of ' . $nar['count'] . ' categories on Coingecko are green today.',
            ));
        }
        $l = self::c('listings_v1');
        if ($l && isset($l['chains']['solana']) && $l['median_since'] !== null) {
            $o[] = self::s('m_listings', $T, 'listings', '/listings', (int) $l['updated'], false, 2, array(
                $l['chains']['solana'] . ' of the last ' . $l['total'] . ' Coingecko listings are on Solana. The median one is ' . self::chg($l['median_since']) . ' since its first price; ' . self::pct($l['up_share']) . ' trade above it.',
                'Getting listed is not a launch: the median new Solana listing on Coingecko is ' . self::chg($l['median_since']) . ' since its first price.',
            ));
        }
        return $o;
    }

    public static function partSectors()
    {
        $o = array();
        $sec = Sectors::cached();
        if (!$sec || empty($sec['sectors'])) {
            return $o;
        }
        $at = (int) $sec['updated'];
        $T = array('sectors', 'market');
        $rows = array_values($sec['sectors']);
        $d7 = array();
        foreach ($rows as $s) {
            if ($s['share']['d7'] !== null) {
                $d7[] = $s;
            }
        }
        usort($d7, function ($a, $b) {
            return ($b['share']['now'] - $b['share']['d7']) < ($a['share']['now'] - $a['share']['d7']) ? -1 : 1;
        });
        if (count($d7) >= 2) {
            $up = $d7[0];
            $dn = $d7[count($d7) - 1];
            $o[] = self::s('s_gain', $T, 'sgain', '/sectors', $at, true, 5, array(
                $up['name'] . ' took the most share of Solana token market cap this week: ' . self::pts($up['share']['now'] - $up['share']['d7']) . ', to ' . self::pct($up['share']['now']) . '.',
                'Sector rotation on Solana, 7 days: ' . $up['name'] . ' ' . self::pts($up['share']['now'] - $up['share']['d7']) . ' of market cap share, ' . $dn['name'] . ' ' . self::pts($dn['share']['now'] - $dn['share']['d7']) . '.',
            ));
            $o[] = self::s('s_lose', array('sectors'), 'slose', '/sectors', $at, false, 3, array(
                $dn['name'] . ' gave up the most share this week: ' . self::pts($dn['share']['now'] - $dn['share']['d7']) . ', down to ' . self::pct($dn['share']['now']) . ' of Solana token market cap.',
            ));
        }
        $byShare = $rows;
        usort($byShare, function ($a, $b) {
            return $b['share']['now'] < $a['share']['now'] ? -1 : 1;
        });
        $lines = array();
        foreach (array_slice($byShare, 0, 6) as $s) {
            $lines[] = $s['name'] . ' ' . self::pct($s['share']['now']) . ($s['share']['d7'] !== null ? ' (' . self::pts($s['share']['now'] - $s['share']['d7']) . ')' : '');
        }
        if (count($lines) >= 3) {
            $o[] = self::s('s_table', array('sectors'), 'stable', '/sectors', $at, false, 3, array(
                "Share of Solana token market cap now, change vs last week:\n" . implode("\n", $lines),
                "Solana sectors by market cap share (7 day change):\n" . implode("\n", $lines),
            ));
        }
        $big = $rows[0];
        foreach ($rows as $s) {
            if ($s['share']['now'] > $big['share']['now']) {
                $big = $s;
            }
        }
        $o[] = self::s('s_big', array('sectors'), 'sbig', '/sectors', $at, false, 3, array(
            $big['name'] . ' is the biggest Solana sector: ' . self::pct($big['share']['now']) . ' of token market cap across ' . $big['coins'] . ' tokens.',
            'The largest slice of Solana\'s token market is ' . $big['name'] . ', at ' . self::pct($big['share']['now']) . ' (' . fmt_usd($big['mcap']) . ').',
        ));
        $r24 = $rows;
        usort($r24, function ($a, $b) {
            return $b['ret24'] < $a['ret24'] ? -1 : 1;
        });
        $o[] = self::s('s_day', $T, 'sday', '/sectors', $at, false, 3, array(
            'Solana sectors over 24 hours: ' . $r24[0]['name'] . ' led (' . self::chg($r24[0]['ret24']) . '), ' . $r24[count($r24) - 1]['name'] . ' lagged (' . self::chg($r24[count($r24) - 1]['ret24']) . ').',
            'Best Solana sector today: ' . $r24[0]['name'] . ', ' . self::chg($r24[0]['ret24']) . '. Worst: ' . $r24[count($r24) - 1]['name'] . ', ' . self::chg($r24[count($r24) - 1]['ret24']) . '.',
        ));
        $hot = null;
        foreach ($rows as $s) {
            if ($s['share']['now'] >= 0.02 && $s['vol_share'] !== null && ($hot === null || $s['vol_share'] / $s['share']['now'] > $hot['vol_share'] / $hot['share']['now'])) {
                $hot = $s;
            }
        }
        if ($hot && $hot['vol_share'] > $hot['share']['now']) {
            $o[] = self::s('s_hot', array('sectors'), 'shot', '/sectors', $at, false, 3, array(
                $hot['name'] . ' is ' . self::pct($hot['share']['now']) . ' of Solana token market cap but ' . self::pct($hot['vol_share']) . ' of the trading volume: the most traded sector for its size.',
                'Trading punches above size in ' . $hot['name'] . ': ' . self::pct($hot['vol_share']) . ' of Solana token volume from ' . self::pct($hot['share']['now']) . ' of market cap.',
            ));
        }
        $m30 = array();
        foreach ($rows as $s) {
            if ($s['share']['d30'] !== null) {
                $m30[] = $s;
            }
        }
        usort($m30, function ($a, $b) {
            return abs($b['share']['now'] - $b['share']['d30']) < abs($a['share']['now'] - $a['share']['d30']) ? -1 : 1;
        });
        if ($m30) {
            $x = $m30[0];
            $o[] = self::s('s_month', array('sectors'), 'smonth', '/sectors', $at, false, 2, array(
                'The biggest 30 day shift among Solana sectors: ' . $x['name'] . ', ' . self::pts($x['share']['now'] - $x['share']['d30']) . ' of market cap share, now ' . self::pct($x['share']['now']) . '.',
            ));
        }
        $o[] = self::s('s_total', $T, 'stotal', '/sectors', $at, false, 2, array(
            fmt_int($sec['coins']) . ' Solana tokens worth ' . fmt_usd($sec['mcap']) . ' together: ' . self::chg($sec['ret24']) . ' in 24 hours, ' . self::chg($sec['ret7']) . ' in 7 days.',
        ));
        if (!empty($big['top'])) {
            $tk = $big['top'][0];
            $o[] = self::s('s_leader', array('sectors'), 'sleader', '/sector/' . $big['key'], $at, false, 2, array(
                'The largest token in ' . $big['name'] . ' is ' . self::tag($tk['symbol'], $tk['name']) . ' at ' . fmt_usd($tk['mcap']) . ', ' . self::chg($tk['ch7'] / 100) . ' over 7 days.',
            ));
        }
        return $o;
    }

    public static function partOnchain()
    {
        $o = array();
        $T = array('onchain');
        $p = self::c('pools_v1');
        if ($p && !empty($p['dexes'])) {
            $top = $p['dexes'][0];
            $v = $p['verdicts'];
            $tv = $v['organic']['vol'] + $v['watch']['vol'] + $v['suspect']['vol'];
            $o[] = self::s('o_dex', $T, 'dex', '/dexes', (int) $p['updated'], true, 4, array(
                $top['name'] . ' carries ' . self::pct($top['vol_share']) . ' of the volume in Solana\'s ' . (int) $p['pools'] . ' busiest pools, with ' . self::pct($top['liq_share']) . ' of their liquidity.',
                'Busiest DEX on Solana right now: ' . $top['name'] . ', ' . self::pct($top['vol_share']) . ' of the volume in the top ' . (int) $p['pools'] . ' pools.',
            ));
            if ($tv > 0) {
                $o[] = self::s('o_wash', $T, 'wash', '/volume', (int) $p['updated'], true, 4, array(
                    self::pct($v['suspect']['vol'] / $tv) . ' of token volume in Solana\'s busiest pools comes from pools that look like wash trading.',
                    'Not all volume is real: ' . fmt_usd($v['suspect']['vol']) . ' of 24 hour token volume in Solana\'s top pools carries wash trading signals.',
                ));
            }
        }
        $st = self::c('stables_v1');
        if ($st) {
            $o[] = self::s('o_stables', $T, 'stables', '/stablecoins', (int) $st['updated'], true, 3, array(
                fmt_usd($st['total']) . ' of stablecoins live on Solana: ' . self::pct($st['share_of_all']) . ' of all stablecoin supply.',
                'Dollars on Solana: ' . fmt_usd($st['total']) . ' in stablecoins, read from each mint. That is ' . self::pct($st['share_of_all']) . ' of every stablecoin in existence.',
            ));
            if (!empty($st['rows'])) {
                $u = $st['rows'][0];
                $o[] = self::s('o_usdc', $T, 'usdc', '/stablecoins', (int) $st['updated'], false, 2, array(
                    $u['symbol'] . ' is ' . self::pct($u['usd'] / $st['total']) . ' of the stablecoin dollars on Solana: ' . fmt_usd($u['usd']) . '.',
                ));
            }
        }
        $sk = self::c('staking_v1');
        if ($sk) {
            $lead = !empty($sk['rows']) ? $sk['rows'][0] : null;
            $o[] = self::s('o_staking', $T, 'staking', '/staking', (int) $sk['updated'], false, 3, array(
                round($sk['total_sol'] / 1e6, 1) . 'M SOL sits in liquid staking tokens: ' . self::pct($sk['share_of_supply']) . ' of circulating SOL' . ($sk['median_apy'] !== null ? ', earning about ' . self::pct($sk['median_apy']) . ' a year' : '') . '.',
                $lead ? 'Liquid staking on Solana: ' . round($sk['total_sol'] / 1e6, 1) . 'M SOL. ' . $lead['name'] . ' holds ' . self::pct($lead['share']) . ' of it.' : '',
            ));
        }
        $rw = self::c('rwa_v3');
        if ($rw && $rw['total'] > 0) {
            $kinds = array_values(array_filter($rw['types'], function ($x) {
            return $x['key'] !== 'other' && $x['usd'] > 0;
            }));
            usort($kinds, function ($a, $b) {
            return $b['usd'] < $a['usd'] ? -1 : 1;
            });
            $o[] = self::s('o_rwa', $T, 'rwa', '/rwa', (int) $rw['updated'], false, 3, array(
            fmt_usd($rw['total']) . ' of real-world assets live on Solana, ' . self::pct($rw['share']) . ' of all tokenized RWAs.' . (count($kinds) >= 2 ? ' Biggest kinds: ' . strtolower($kinds[0]['name']) . ' (' . fmt_usd($kinds[0]['usd']) . '), then ' . strtolower($kinds[1]['name']) . ' (' . fmt_usd($kinds[1]['usd']) . ').' : ''),
                'Tokenized stocks, treasury funds, gold and credit on Solana add up to ' . fmt_usd($rw['total']) . '.',
            ));
        }
        $h = self::c('holders_v1');
        if ($h && !empty($h['rows'])) {
            $n = count($h['rows']);
            $o[] = self::s('o_holders', $T, 'holders', '/holders', (int) $h['updated'], false, 3, array(
                'In the median big Solana token, the top 10 wallets hold ' . self::pct($h['median_top10']) . ' of the supply. In ' . $h['over50'] . ' of the ' . $n . ' largest, they hold more than half.',
                $h['authority'] . ' of the ' . $n . ' largest Solana tokens still have a mint or freeze authority switched on.',
            ));
        }
        $ch = self::c('chains_v1');
        if ($ch) {
            foreach ($ch['chains'] as $x) {
                if ($x['net'] === 'solana') {
                    $o[] = self::s('o_chains', $T, 'chains', '/chains', (int) $ch['updated'], false, 3, array(
                        'Across the 100 busiest DEX pools on each of ' . count($ch['chains']) . ' chains, Solana carries ' . self::pct($x['share']) . ' of 24 hour volume: ' . fmt_usd($x['vol']) . '.',
                        fmt_usd($x['vol']) . ' traded in Solana\'s 100 busiest pools in 24 hours, ' . fmt_int($x['txs']) . ' trades.',
                    ));
                }
            }
        }
        return $o;
    }

    public static function partCapital()
    {
        $o = array();
        $T = array('capital');
        $tr = self::c('treasury_v1');
        if ($tr && $tr['known'] > 0) {
            $at = (int) $tr['updated'];
            $o[] = self::s('c_treasury', array('capital', 'market'), 'treasury', '/treasuries', $at, true, 5, array(
                'Public companies hold ' . round($tr['total_holdings'] / 1e6, 1) . 'M SOL at an average cost of ' . fmt_usd_whole($tr['avg_cost']) . '. At ' . fmt_usd($tr['price']) . ', ' . $tr['under'] . ' of ' . $tr['known'] . ' are under water.',
                'SOL treasury companies paid ' . fmt_usd_whole($tr['avg_cost']) . ' per SOL on average. SOL is ' . fmt_usd($tr['price']) . '. ' . $tr['under'] . ' of ' . $tr['known'] . ' are under water.',
            ));
            $o[] = self::s('c_nav', $T, 'nav', '/treasuries', $at, false, 3, array(
                $tr['below_nav'] . ' SOL treasury companies trade below the value of the SOL they hold.',
                'The ' . count($tr['companies']) . ' SOL treasury companies hold ' . self::pct($tr['supply_share']) . ' of all SOL. ' . $tr['below_nav'] . ' of them are worth less than their SOL.',
            ));
        }
        $tl = self::c('tleague_v1');
        if ($tl && count($tl['assets']) >= 3) {
            $parts = array();
            foreach ($tl['assets'] as $x) {
                if ($x['pnl'] !== null) {
                    $parts[] = $x['symbol'] . ' companies ' . self::chg($x['pnl']);
                }
            }
            if (count($parts) >= 2) {
                $o[] = self::s('c_league', $T, 'league', '/treasury-league', (int) $tl['updated'], false, 2, array(
                    'Treasury companies on paper, against their average cost: ' . implode(', ', $parts) . '.',
                ));
            }
        }
        $pp = self::c('perps_v1');
        if ($pp) {
            $sol = null;
            foreach ($pp['coins'] as $x) {
                if ($x['id'] === 'solana') {
                    $sol = $x;
                }
            }
            $o[] = self::s('c_oi', $T, 'oi', '/perps', (int) $pp['updated'], true, 3, array(
                'Open interest on SOL and Solana token perps: ' . fmt_usd($pp['total_oi']) . ($sol ? ', ' . fmt_usd($sol['oi']) . ' of it on SOL' : '') . '.',
                $sol ? fmt_usd($sol['oi']) . ' of leveraged positions are open on SOL perps across ' . count($sol['venues']) . ' venues.' : '',
            ));
            $o[] = self::s('c_funding', $T, 'funding', '/perps', (int) $pp['updated'], false, 2, array(
                'Shorts are paying longs on ' . $pp['negative'] . ' Solana tokens right now: their funding rate is negative.',
            ));
        }
        $sup = null;
        try {
            $sup = Sectors::cached() ? Supply::data() : null;
        } catch (Throwable $ex) {
            $sup = null;
        }
        if ($sup) {
            $o[] = self::s('c_supply', $T, 'supply', '/supply', (int) $sup['updated'], true, 3, array(
                fmt_usd($sup['locked']) . ' of Solana token value is not circulating yet. Across ' . fmt_int($sup['tokens']) . ' tokens, the float is ' . self::pct($sup['float']) . ' of fully diluted value.',
                'Supply overhang on Solana: market cap ' . fmt_usd($sup['mcap']) . ', fully diluted ' . fmt_usd($sup['fdv']) . '. The gap still has to reach the market.',
            ));
            if (!empty($sup['top_locked'])) {
                $x = $sup['top_locked'][0];
                $o[] = self::s('c_unlock', $T, 'unlock', '/supply', (int) $sup['updated'], false, 2, array(
                    self::tag($x['symbol'], $x['name']) . ' alone has ' . fmt_usd($x['locked']) . ' of value not circulating yet; its float is ' . self::pct($x['float']) . '.',
                ));
            }
        }
        $sm = self::c('solmarkets_v1');
        if ($sm && $sm['depth'] > 0) {
            $o[] = self::s('c_depth', array('capital', 'market'), 'depth', '/sol-markets', (int) $sm['updated'], false, 2, array(
                'There is ' . fmt_usd($sm['depth']) . ' of SOL orders within 2% of the price across ' . fmt_int($sm['markets']) . ' exchange markets, against ' . fmt_usd($sm['total']) . ' of daily volume.',
            ));
        }
        $nf = self::c('nfts_v1');
        if ($nf && $nf['sum']['mcap'] > 0) {
            $o[] = self::s('c_nfts', $T, 'nfts', '/nfts', (int) $nf['updated'], false, 2, array(
                'The top ' . (int) $nf['top_n'] . ' Solana NFT collections are worth ' . fmt_usd($nf['sum']['mcap']) . ' together, with ' . fmt_int($nf['sum']['owners']) . ' owners.',
                'Solana NFTs today: ' . fmt_int($nf['sum']['sales']) . ' sales and ' . fmt_usd($nf['sum']['vol']) . ' of volume across the top ' . (int) $nf['top_n'] . ' collections in 24 hours.',
            ));
        }
        return $o;
    }

    /** Statements about one launch day: the final census when the day is measured, otherwise the early read. */
    public static function dayBank($date)
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
            return array();
        }
        return Cache::remember('stmt_day_v1_' . $date, 120, function () use ($date) {
            $o = array();
            $page = '/daily/' . $date;
            $d = gmdate('M j', strtotime($date . ' UTC'));
            $T = array('day');
            $b = Stats::board();
            if ($b && empty($b['empty']) && isset($b['daily'][$date]) && $b['daily'][$date]['all']['slices'] >= 90) {
                $day = $b['daily'][$date];
                $a = $day['all'];
                $at = (int) $b['generated'];
                $n = fmt_int($a['n']);
                if ($a['half_life'] !== null) {
                    $o[] = Statements::make('d_halflife', $T, 'survival', $page, $at, true, 5, array(
                        $n . ' tokens launched on Solana launchpads on ' . $d . '. Half stopped trading within ' . Statements::words($a['half_life']) . '.',
                        'Half of the ' . $n . ' Solana launchpad tokens born on ' . $d . ' were dead within ' . Statements::words($a['half_life']) . '.',
                    ));
                }
                $o[] = Statements::make('d_minute', $T, 'minute', $page, $at, true, 4, array(
                    Statements::share(1 - $a['s1m']) . ' of ' . $d . '\'s launches never traded again after minute one.',
                    'On ' . $d . ', ' . Statements::share(1 - $a['s1m']) . ' of new Solana tokens made their last trade in their first minute.',
                ));
                $o[] = Statements::make('d_hour', $T, 'hour', $page, $at, false, 3, array(
                    Statements::share($a['s1h']) . ' of ' . $d . '\'s launches made it past one hour. ' . Statements::share($a['s24h']) . ' were still trading a day later.',
                ));
                $o[] = Statements::make('d_grad', $T, 'grad', $page, $at, false, 3, array(
                    fmt_int($a['grad']) . ' of ' . $d . '\'s launches graduated from the bonding curve: ' . Statements::share($a['grad_rate']) . ' of the day.',
                    'Graduated on ' . $d . ': ' . fmt_int($a['grad']) . ' of ' . $n . ' (' . Statements::share($a['grad_rate']) . ').',
                ));
                if ($a['meaningful'] !== null) {
                    $o[] = Statements::make('d_volume3', $T, 'meaningful', $page, $at, false, 3, array(
                        'Only ' . fmt_int($a['meaningful']) . ' of ' . $d . '\'s ' . $n . ' launches still did $1,000 of daily volume three days later.',
                    ));
                }
                $lps = $day['lp'];
                uasort($lps, function ($x, $y) {
                    return $y['n'] - $x['n'];
                });
                $lines = array();
                foreach (array_slice($lps, 0, 4, true) as $id => $s) {
                    $lines[] = Launchpads::name($id) . ': ' . fmt_int($s['n']) . ' launches, half-life ' . ($s['half_life'] !== null ? Statements::words($s['half_life']) : 'over 3 days');
                }
                if (count($lines) >= 2) {
                    $o[] = Statements::make('d_lps', $T, 'lptable', $page, $at, false, 3, array(
                        "By launchpad on " . $d . ":\n" . implode("\n", $lines),
                        "Launchpads, " . $d . ":\n" . implode("\n", $lines),
                    ));
                }
                return array_values(array_filter($o));
            }
            $e = Early::day($date);
            if (!$e || $e['n'] < 1) {
                return $o;
            }
            $isToday = $date === gmdate('Y-m-d');
            $at = (int) $e['read_to'];
            $o[] = Statements::make('d_count', $T, 'count', $page, $at, true, 5, array(
                ($isToday ? fmt_int($e['n']) . ' tokens launched on Solana launchpads so far today (' . $d . ').' : fmt_int($e['n']) . ' tokens launched on Solana launchpads on ' . $d . '.'),
                ($isToday ? 'Solana launchpads so far today: ' : 'Solana launchpads on ' . $d . ': ') . fmt_int($e['n']) . ' new tokens.',
            ));
            if ($e['young'] >= 100) {
                $o[] = Statements::make('d_second', $T, 'secondhour', $page, $at, true, 4, array(
                    'Two hours after launch, only ' . Statements::share($e['second_hour']) . ' of the Solana tokens launched ' . ($isToday ? 'today' : 'on ' . $d) . ' still traded on their launch pool.',
                    Statements::share(1 - $e['second_hour']) . ' of ' . ($isToday ? 'today\'s' : $d . '\'s') . ' Solana launches had gone quiet on their launch pool by their second hour.',
                ));
                $o[] = Statements::make('d_busy', $T, 'busy', $page, $at, false, 3, array(
                    Statements::share($e['busy']) . ' of ' . ($isToday ? 'today\'s' : $d . '\'s') . ' Solana launches drew 50 or more different traders. ' . Statements::share($e['quiet']) . ' had two trades or fewer in total.',
                ));
            }
            $lines = array();
            foreach (array_slice($e['lp'], 0, 4, true) as $id => $s) {
                $lines[] = Launchpads::name($id) . ': ' . fmt_int($s['n']) . ' launches';
            }
            if (count($lines) >= 2) {
                $o[] = Statements::make('d_lps', $T, 'lptable', $page, $at, false, 3, array(
                    "Solana launches by launchpad, " . ($isToday ? 'so far today' : $d) . ":\n" . implode("\n", $lines),
                    "Where " . ($isToday ? 'today\'s' : $d . '\'s') . " Solana tokens launched:\n" . implode("\n", $lines),
                ));
            }
            if (!empty($e['top'])) {
                $t = $e['top'][0];
                $o[] = Statements::make('d_top', $T, 'top', $page, $at, false, 2, array(
                    'Most traded Solana launch ' . ($isToday ? 'today' : 'on ' . $d) . ': ' . Display::safeName($t['name']) . ($t['symbol'] ? ' (' . Statements::cashtag($t['symbol'], $t['name']) . ')' : '') . ', ' . fmt_usd($t['vol']) . ' of volume in the 24 hours before it was checked.',
                ));
            }
            $o[] = Statements::make('d_final', $T, 'final', $page, $at, false, 1, array(
                'The numbers for ' . $d . ' are early. The final census measures every token launched that day three days later, on ' . gmdate('M j', $e['final_on']) . '.',
            ));
            return array_values(array_filter($o));
        });
    }

    // Public wrappers used inside closures (PHP 7.2 closures cannot call private statics through a cached callback).
    public static function make($id, $topics, $group, $page, $asof, $hook, $w, $say)
    {
        $s = self::s($id, $topics, $group, $page, $asof, $hook, $w, $say);
        if ($s) {
            static $ord = 0;
            $s['ord'] = $ord++;
        }
        return $s;
    }

    public static function words($s)
    {
        return self::dur($s);
    }

    public static function share($p)
    {
        return self::pct($p);
    }

    public static function cashtag($sym, $name)
    {
        return self::tag($sym, $name);
    }

    // ------------------------------------------------------------------ threads

    /** A deterministic random stream from a seed (xorshift32). */
    private static function rng($seed)
    {
        $state = (($seed * 2654435761) ^ 0x5bd1e995) & 0xFFFFFFFF;
        if ($state === 0) {
            $state = 0x6d2b79f5;
        }
        return function () use (&$state) {
            $x = $state;
            $x ^= ($x << 13) & 0xFFFFFFFF;
            $x ^= ($x >> 17);
            $x ^= ($x << 5) & 0xFFFFFFFF;
            $state = $x & 0xFFFFFFFF;
            return $state / 4294967296.0;
        };
    }

    private static function pickWeighted($items, $rand)
    {
        $tot = 0.0;
        foreach ($items as $it) {
            $tot += $it['w'];
        }
        $r = $rand() * $tot;
        foreach ($items as $k => $it) {
            $r -= $it['w'];
            if ($r <= 0) {
                return $k;
            }
        }
        end($items);
        return key($items);
    }

    private static function pickOne($list, $rand)
    {
        return $list[(int) floor($rand() * count($list)) % count($list)];
    }

    /** The statements for a topic ('day' needs a date). */
    public static function pool($topic, $date = null)
    {
        if ($topic === 'day') {
            return (array) self::dayBank($date);
        }
        $all = (array) self::bank();
        if ($topic === 'mix') {
            return $all;
        }
        return array_values(array_filter($all, function ($s) use ($topic) {
            return in_array($topic, $s['topics'], true);
        }));
    }

    public static function seed($v = null)
    {
        $v = (int) $v;
        return $v >= 1 && $v <= 999999 ? $v : mt_rand(1, 999999);
    }

    /**
     * A thread for X: an opening post, three to six statements, a closing post with the source page.
     * Returns null when the topic has too few statements to say anything.
     */
    public static function thread($topic, $seed = null, $date = null)
    {
        $topics = self::topics();
        if ($topic !== 'day' && !isset($topics[$topic])) {
            $topic = 'mix';
        }
        $seed = self::seed($seed);
        $pool = self::pool($topic, $date);
        if (count($pool) < 3) {
            return null;
        }
        $rand = self::rng($seed);
        $page = $topic === 'day' ? '/daily/' . $date : $topics[$topic][2];
        $url = am_abs($page);
        $dayLabel = $topic === 'day' ? gmdate('M j', strtotime($date . ' UTC')) : gmdate('M j');

        // Opening statement.
        $hooks = array_values(array_filter($pool, function ($s) {
            return $s['hook'];
        }));
        if (!$hooks) {
            $hooks = $pool;
        }
        $hook = $hooks[self::pickWeighted($hooks, $rand)];
        $used = array($hook['group'] => true);
        $rest = array_values(array_filter($pool, function ($s) use ($hook) {
            return $s['id'] !== $hook['id'] && $s['group'] !== $hook['group'];
        }));

        // Body: three to five statements (four to six for a mix), one per group, at most two per topic in a mix.
        $k = $topic === 'mix' ? 4 + (int) floor($rand() * 3) : 3 + (int) floor($rand() * 3);
        $body = array();
        $perTopic = array();
        while (count($body) < $k && $rest) {
            $i = self::pickWeighted($rest, $rand);
            $s = $rest[$i];
            array_splice($rest, $i, 1);
            if (isset($used[$s['group']])) {
                continue;
            }
            $tp = $s['topics'][0];
            if ($topic === 'mix' && isset($perTopic[$tp]) && $perTopic[$tp] >= 2) {
                continue;
            }
            $used[$s['group']] = true;
            $perTopic[$tp] = isset($perTopic[$tp]) ? $perTopic[$tp] + 1 : 1;
            $body[] = $s;
        }
        // Read in a sensible order: the order statements are built in (topic by topic, broad to narrow).
        usort($body, function ($a, $b) {
            return $a['ord'] - $b['ord'];
        });

        $intros = array(
            'launches' => array('What happens to Solana tokens after launch, by the numbers:', 'Every Solana launchpad token, followed until it dies or graduates. What the census says:', 'Solana launchpads, measured:'),
            'market' => array('Solana today, ' . $dayLabel . ':', 'Where Solana stands right now:', 'The Solana market in a few numbers:'),
            'sectors' => array('Solana sector rotation, this week:', 'Where the money is moving inside Solana:', 'Which Solana sectors are taking share:'),
            'onchain' => array('Solana, read from the chain itself:', 'What Solana\'s onchain data says today:', 'Solana onchain, ' . $dayLabel . ':'),
            'capital' => array('Follow the money on Solana:', 'Leverage, treasuries and supply on Solana:', 'Who holds SOL, and who is under water:'),
            'mix' => array('Solana in ' . (count($body) + 1) . ' numbers, ' . $dayLabel . ':', (count($body) + 1) . ' things the Solana data says today:', 'A quick read of Solana, ' . $dayLabel . ':'),
            'day' => array('Solana launchpads on ' . $dayLabel . ':', 'One day of Solana launches, ' . $dayLabel . ':', 'What happened to the tokens launched on ' . $dayLabel . ':'),
        );
        $suffixes = array('A thread:', 'Thread:', 'The rest, in numbers:', 'More below:', 'What else the data shows:');
        $closers = array(
            "Every number above is live, with charts: {url}\n\nData: @coingecko",
            "Charts, method and the raw data: {url}\n\nData provided by @coingecko",
            "Check the numbers yourself: {url}\n\nBuilt on @coingecko data",
            "Source and live charts: {url}\n\nData: @coingecko, analysis: Aftermint",
        );
        $numbering = (int) floor($rand() * 3); // 0: none, 1: "1/" first, 2: "(1/7)" last

        $say = function ($s) use ($rand) {
            return $s['say'][(int) floor($rand() * count($s['say'])) % count($s['say'])];
        };
        $intro = self::pickOne($intros[$topic], $rand);
        $suffix = self::pickOne($suffixes, $rand);
        $first = $say($hook);
        $posts = array();
        $src = array();
        $open = $intro . "\n\n" . $first . "\n\n" . $suffix;
        if (mb_strlen($open) > self::MAX - 10) {
            $open = $first . "\n\n" . $suffix;
        }
        if (mb_strlen($open) > self::MAX - 10) {
            $open = $first;
        }
        $posts[] = $open;
        $src[] = array('id' => $hook['id'], 'page' => $hook['page'], 'asof' => $hook['asof']);
        foreach ($body as $s) {
            $posts[] = $say($s);
            $src[] = array('id' => $s['id'], 'page' => $s['page'], 'asof' => $s['asof']);
        }
        $posts[] = str_replace('{url}', $url, self::pickOne($closers, $rand));
        $src[] = array('id' => 'source', 'page' => $page, 'asof' => null);
        $n = count($posts);
        foreach ($posts as $i => $p) {
            if ($numbering === 1) {
                $p = ($i + 1) . '/ ' . $p;
            } elseif ($numbering === 2) {
                $p .= "\n\n(" . ($i + 1) . '/' . $n . ')';
            }
            $posts[$i] = mb_strlen($p) > self::MAX ? mb_substr($p, 0, self::MAX - 3) . '...' : $p;
        }
        $asof = 0;
        foreach ($src as $x) {
            $asof = max($asof, (int) $x['asof']);
        }
        return array(
            'topic' => $topic,
            'date' => $topic === 'day' ? $date : null,
            'version' => $seed,
            'posts' => $posts,
            'sources' => array_map(function ($x) {
                $x['url'] = am_abs($x['page']);
                return $x;
            }, $src),
            'pool' => count($pool),
            'variants' => array_sum(array_map(function ($s) {
                return count($s['say']);
            }, $pool)),
            'as_of' => $asof ?: time(),
            'url' => $url,
            'share_url' => am_abs('/threads') . '?topic=' . rawurlencode($topic) . ($topic === 'day' ? '&date=' . rawurlencode($date) : '') . '&v=' . $seed,
        );
    }

    /** Every statement in a topic, in its first wording, with where it comes from. For the studio list and the API. */
    public static function listing($topic, $date = null)
    {
        $out = array();
        foreach (self::pool($topic, $date) as $s) {
            $out[] = array('id' => $s['id'], 'topic' => $s['topics'][0], 'text' => $s['say'][0], 'wordings' => $s['say'], 'page' => $s['page'], 'url' => am_abs($s['page']), 'as_of' => $s['asof']);
        }
        return $out;
    }

    /** One statement chosen by seed, ready to post on its own. */
    public static function one($seed = null, $topic = 'mix')
    {
        $seed = self::seed($seed);
        $pool = self::pool($topic === 'day' ? 'mix' : $topic);
        if (!$pool) {
            return null;
        }
        $rand = self::rng($seed);
        $s = $pool[self::pickWeighted($pool, $rand)];
        $text = $s['say'][(int) floor($rand() * count($s['say'])) % count($s['say'])];
        $post = $text . "\n\n" . am_abs($s['page']) . "\nData: @coingecko";
        return array('version' => $seed, 'id' => $s['id'], 'topic' => $s['topics'][0], 'text' => $text, 'post' => mb_strlen($post) <= self::MAX ? $post : $text,
            'page' => $s['page'], 'url' => am_abs($s['page']), 'as_of' => $s['asof'], 'pool' => count($pool));
    }
}
