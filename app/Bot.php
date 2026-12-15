<?php

/**
 * The rest of the site inside the Telegram bot: every page of the navigation as a screen (Explore), questions in
 * plain words (Ask, the same deterministic engine as the site's Ask bubble), X threads, the data catalog and CSV
 * files, survivor holders, the glossary and the tour. Also the deep links from the site, inline mode, and the
 * web emulator on /alerts that runs these same screens in the browser.
 *
 * Screens are array(text, keyboard) in Telegram's HTML; Alerts sends them and edits them in place.
 */
class Bot
{
    /** Navigation groups as [emoji, label, [page index...]], in the site's order. */
    public static function groups()
    {
        self::pages();
        return self::$groups;
    }

    private static $pages = null;
    private static $groups = array();

    /** Every page of the site navigation, plus the live board: [path, title, description, group index]. */
    public static function pages()
    {
        if (self::$pages !== null) {
            return self::$pages;
        }
        $pages = array(array('/live', 'Live board', 'Tokens launching right now', 0));
        $groups = array();
        foreach (View::navGroups() as $g => $items) {
            $cols = isset($items['_cols']) ? $items['_cols'] : array($g => $items);
            foreach ($cols as $c => $list) {
                $gi = count($groups);
                $groups[$gi] = array('', $c, array());
                if ($gi === 0) {
                    $groups[0][2][] = 0; // the live board sits with the launches
                }
                foreach ($list as $path => $x) {
                    if ($path === '_cols') {
                        continue;
                    }
                    $pages[] = array($path, $x[0], $x[1], $gi);
                    $groups[$gi][2][] = count($pages) - 1;
                }
            }
        }
        self::$groups = $groups;
        return self::$pages = $pages;
    }

    private static function pageIndex($path)
    {
        foreach (self::pages() as $i => $p) {
            if ($p[0] === $path) {
                return $i;
            }
        }
        return null;
    }

    /** Pages whose summary is a question to the Ask engine (every one checked to return real numbers). */
    private static function questions()
    {
        return array(
            '/live' => 'what is launching right now', '/survival' => 'how long do tokens last', '/launchpads' => 'which launchpad is best',
            '/themes' => 'which meme name theme lasts', '/sectors' => 'sector rotation', '/season' => 'is it altseason',
            '/today' => 'what moved sol today', '/mood' => 'market mood', '/dominance' => 'sol dominance',
            '/narratives' => 'which narratives are leading', '/trending' => 'trending', '/listings' => 'new listings',
            '/dexes' => 'dex share', '/volume' => 'is the volume real', '/stablecoins' => 'stablecoins', '/rwa' => 'real world assets',
            '/staking' => 'liquid staking', '/holders' => 'holder concentration', '/chains' => 'which chain has the most dex volume',
            '/treasuries' => 'treasury companies', '/treasury-league' => 'treasury league', '/perps' => 'perps funding',
            '/supply' => 'supply overhang and unlocks', '/sol-markets' => 'where sol trades', '/nfts' => 'nft floor prices',
            '/heatmap' => 'top gainers and losers', '/risk' => 'beta to sol', '/correlations' => 'correlation matrix',
            '/drawdowns' => 'how far from all time high', '/holder-growth' => 'holder growth accumulation', '/recap' => 'market recap',
            '/weekly' => 'weekly report', '/methodology' => 'how do you measure the data', '/docs' => 'api docs', '/docs#mcp' => 'mcp server',
            '/screener' => 'screen tokens', '/compare' => 'compare tokens',
        );
    }

    /** Pages that open another bot screen instead of a summary. */
    private static function screens()
    {
        return array(
            '/token' => 'c', '/wallet' => 'c', '/reclaim' => 'rc', '/changes' => 'x', '/why' => 'y', '/survivors' => 'sv',
            '/watchlist' => 'l', '/alerts' => 'm', '/threads' => 'th', '/datasets' => 'dc', '/datasets#csv' => 'csv',
            '/glossary' => 'gl', '/tour' => 'tour', '/sector/defi' => 'sec', '/daily' => 'dn',
        );
    }

    /** Static notes for pages that are tools to use on the site rather than numbers to read. */
    private static function notes()
    {
        return array(
            '/stories' => 'Long reads built from the census: what happens in the first hour, the companies under water, where the dollars sit, and the listing hangover. Every chart has its numbers and source.',
            '/embed' => 'Live widgets for any site or newsletter: the survival board, a launchpad, the daily note or a rotating true statement. Pick one, copy one line of HTML.',
            '/tv' => 'A full-screen board that cycles through the live numbers, made for a second screen or a stream.',
            '/brand' => 'The Aftermint logo, colors and share cards, free to use with a link back.',
        );
    }

    // ------------------------------------------------------------------ router

    public static function render($act, $arg, $chat)
    {
        switch ($act) {
            case 'e':
                return self::explore();
            case 'eg':
                return self::group((int) $arg);
            case 'p':
                return self::page((int) $arg, $chat);
            case 'q':
                $q = Cache::get('tgq_' . $arg, 30 * 86400);
                return $q ? self::ask($q) : self::askHome();
            case 'ask':
                return self::askHome();
            case 'th':
                return $arg === '' ? self::threadTopics() : self::thread($arg);
            case 'dc':
                return self::catalog();
            case 'ds':
                return self::dataset((int) $arg);
            case 'csv':
                return self::csv();
            case 'sv':
                return self::survivors();
            case 'gl':
                return self::glossary();
            case 'tour':
                return self::tour();
            case 'hw':
                return self::how();
            case 'sec':
                return self::sectors();
            case 'rn':
                return self::research();
            case 'dn':
                return self::dailyNotes();
        }
        return null;
    }

    /** A loading label when the screen may take a few seconds. */
    public static function slow($act, $arg)
    {
        if ($act === 'q') {
            return 'live data';
        }
        if ($act === 'sv') {
            return Survivors::built() ? null : 'the survivors';
        }
        if ($act === 'th') {
            return Cache::get('stmt_bank_v1', 120) === null && $arg !== '' ? 'today\'s data' : null;
        }
        if ($act === 'p') {
            $p = self::pages();
            $path = isset($p[(int) $arg]) ? $p[(int) $arg][0] : '';
            return in_array($path, array('/live', '/heatmap', '/recap', '/holder-growth'), true) ? 'live data' : null;
        }
        return null;
    }

    private static function back($data, $label = 'Back')
    {
        return Alerts::b($label === 'Back' ? 'Back' : 'Back to ' . $label, $data);
    }

    /** Stores a question for a button (callback data holds 64 bytes) and returns its data. */
    public static function qData($q)
    {
        $id = substr(sha1(strtolower($q)), 0, 12);
        if (Cache::get('tgq_' . $id, 30 * 86400) === null) {
            Cache::put('tgq_' . $id, $q);
        }
        return 'q:' . $id;
    }

    // ------------------------------------------------------------------ explore

    private static function explore()
    {
        $n = count(self::pages());
        $l = array("<b>Explore Aftermint</b>", 'All ' . $n . ' pages of the site, right here in three parts, each with its live numbers.', '');
        $an = array();
        foreach (self::groups() as $i => $g) {
            if ($i < 5) {
                $an[] = $g[1] . ' (' . count($g[2]) . ')';
            }
        }
        $g = self::groups();
        $l[] = "<b>Analytics</b>: " . implode(', ', $an);
        $l[] = "<b>Data</b>: " . count($g[5][2]) . ' pages: datasets, API, MCP, CSV, methodology, glossary';
        $l[] = "<b>Media</b>: " . count($g[6][2]) . ' pages: tour, threads, alerts, recap, daily, weekly, stories';
        $l[] = '';
        $l[] = "Or skip the menus and ask in plain words.";
        $kb = array(
            array(Alerts::b('Launches', 'eg:0'), Alerts::b('Market', 'eg:1')),
            array(Alerts::b('Onchain', 'eg:2'), Alerts::b('Money', 'eg:3'), Alerts::b('Research', 'eg:4')),
            array(Alerts::b('Data', 'eg:5'), Alerts::b('Media', 'eg:6')),
            array(Alerts::b("Ask anything", 'ask'), Alerts::b("3-minute tour", 'tour')),
            array(self::back('m', 'Menu')),
        );
        return array(implode("\n", $l) . Alerts::foot(), Alerts::kb($kb), Alerts::banner());
    }

    private static function group($i)
    {
        $groups = self::groups();
        if (!isset($groups[$i])) {
            return self::explore();
        }
        $g = $groups[$i];
        $pages = self::pages();
        $part = $i < 5 ? 'Analytics' : $g[1];
        $l = array('<b>' . Alerts::h($i < 5 ? 'Analytics: ' . $g[1] : $g[1]) . '</b>', '');
        $btn = array();
        foreach ($g[2] as $pi) {
            $p = $pages[$pi];
            $l[] = '- <b>' . Alerts::h($p[1]) . '</b>: ' . Alerts::h($p[2]);
            $btn[] = Alerts::b(Alerts::cut($p[1], 22), 'p:' . $pi);
        }
        $kb = array_chunk($btn, 2);
        $kb[] = array(self::back('e', 'Explore'), Alerts::b("Menu", 'm'));
        return array(implode("\n", $l) . "\n\n<i>" . Alerts::h($part) . ': tap a page for its live numbers.</i>', Alerts::kb($kb));
    }

    private static function page($i, $chat)
    {
        $pages = self::pages();
        if (!isset($pages[$i])) {
            return self::explore();
        }
        $p = $pages[$i];
        $screens = self::screens();
        if (isset($screens[$p[0]])) {
            return Alerts::render($screens[$p[0]], $chat);
        }
        if (strpos($p[0], '/report/') === 0) {
            return self::research();
        }
        $pl = Plain::forPath($p[0]);
        $head = "<b>" . Alerts::h($p[1]) . "</b>\n" . ($pl ? "<b>" . Alerts::h($pl[0]) . "</b>\n<i>" . Alerts::h($pl[1]) . "</i>\n\n" : '<i>' . Alerts::h($p[2]) . "</i>\n\n");
        $open = Alerts::u("Open the page", am_abs($p[0]));
        $backRow = array(self::back('eg:' . $p[3], self::groups()[$p[3]][1]), Alerts::b("Menu", 'm'));
        $q = self::questions();
        if (isset($q[$p[0]])) {
            $extra = array();
            if ($p[0] === '/live') {
                $extra = array(Alerts::b("Almost graduating", self::qData('almost graduating')), Alerts::b("Just graduated", self::qData('just graduated')));
            } elseif ($p[0] === '/launchpads') {
                $extra = array(Alerts::b("Best hour to launch", self::qData('best hour to launch')));
            }
            return self::ask($q[$p[0]], $head, array($extra, array($open), $backRow));
        }
        $notes = self::notes();
        $body = isset($notes[$p[0]]) ? $notes[$p[0]] : $p[2] . '.';
        return array($head . Alerts::h($body) . Alerts::foot(), Alerts::kb(array(array($open), $backRow)));
    }

    // ------------------------------------------------------------------ ask

    /** Agent text (markdown bold, dash lists) as Telegram HTML. */
    private static function md($s)
    {
        $s = Alerts::h($s);
        $s = preg_replace('/\*\*(.+?)\*\*/s', '<b>$1</b>', $s);
        return $s;
    }

    public static function ask($q, $head = null, $rows = null)
    {
        $q = trim(mb_substr((string) $q, 0, 300));
        $r = Agent::builtin($q);
        $t = ($head !== null ? $head : "<i>" . Alerts::h(Alerts::cut($q, 120)) . "</i>\n\n") . self::md($r['reply']);
        if ($rows !== null) {
            return array($t . Alerts::foot(time()), Alerts::kb($rows));
        }
        $kb = array();
        $links = array();
        foreach (array_slice(isset($r['links']) ? $r['links'] : array(), 0, 2) as $lk) {
            $links[] = Alerts::u(Alerts::cut($lk['label'], 24), strpos($lk['url'], 'http') === 0 ? $lk['url'] : am_abs($lk['url']));
        }
        if ($links) {
            $kb[] = $links;
        }
        $sug = isset($r['suggestions']) ? $r['suggestions'] : Agent::suggestions($q);
        foreach (array_slice((array) $sug, 0, 3) as $s) {
            $kb[] = array(Alerts::b(Alerts::cut($s, 40), self::qData($s)));
        }
        $kb[] = array(Alerts::b("Explore", 'e'), Alerts::b("Menu", 'm'));
        return array($t . Alerts::foot(time()), Alerts::kb($kb));
    }

    private static function askHome()
    {
        $t = "<b>Ask Aftermint</b>\n\nType any question in this chat in plain words, or paste an address. Answers come from the census and live Coingecko data, written from templates: no model makes up a number.\n\n"
            . "In a group: <code>/ask</code> and your question, or reply to one of my messages.\n\nTry one:";
        $ex = array('How long do tokens last?', 'Which launchpad is best?', 'Is it altseason?', 'What moved SOL today?', 'Stablecoins on Solana', 'Are treasury companies under water?', 'Is the volume real?', 'What is a half-life?');
        $kb = array();
        foreach (array_chunk($ex, 2) as $pair) {
            $row = array();
            foreach ($pair as $q) {
                $row[] = Alerts::b($q, self::qData($q));
            }
            $kb[] = $row;
        }
        $kb[] = array(Alerts::b("Explore", 'e'), Alerts::b("Menu", 'm'));
        return array($t, Alerts::kb($kb));
    }

    // ------------------------------------------------------------------ media: threads, tour, daily notes

    private static function threadTopics()
    {
        $l = array("<b>Thread for X</b>", 'A ready-to-post thread of true statements, each with its number and source page. Every tap of New thread gives a different one.', '');
        $kb = array();
        $row = array();
        foreach (Statements::topics() as $k => $t) {
            $l[] = '- <b>' . Alerts::h($t[0]) . '</b>: ' . Alerts::h($t[1]);
            $row[] = Alerts::b($t[0], 'th:' . $k);
            if (count($row) === 3) {
                $kb[] = $row;
                $row = array();
            }
        }
        if ($row) {
            $kb[] = $row;
        }
        $kb[] = array(Alerts::u("Thread studio", am_abs('/threads')), Alerts::b("Menu", 'm'));
        return array(implode("\n", $l), Alerts::kb($kb));
    }

    private static function thread($topic)
    {
        $topics = Statements::topics();
        if (!isset($topics[$topic])) {
            return self::threadTopics();
        }
        $th = Statements::thread($topic, mt_rand(1, 999999));
        if (!$th || empty($th['posts'])) {
            return array("Not enough data for a thread on this topic yet.", Alerts::kb(array(array(self::back('th', 'Topics')))));
        }
        $n = count($th['posts']);
        $l = array("<b>Thread for X: " . Alerts::h($topics[$topic][0]) . '</b>, version ' . (int) $th['version'], '<i>Every number from live data. Copy the posts in order, or tap New thread.</i>', '');
        // Whole posts only: text is never cut inside a tag or an escaped character, which Telegram would refuse.
        $len = 200;
        foreach ($th['posts'] as $k => $post) {
            $body = Alerts::h(trim($post));
            if ($len + mb_strlen($body) + 24 > 3800) {
                $l[] = '<i>The rest is in the studio.</i>';
                break;
            }
            $len += mb_strlen($body) + 24;
            $l[] = '<b>' . ($k + 1) . '/' . $n . '</b>';
            $l[] = $body;
            $l[] = '';
        }
        $kb = array(
            array(Alerts::b("New thread", 'th:' . $topic), Alerts::u('Post 1/' . $n . ' on X', 'https://x.com/intent/post?text=' . rawurlencode(trim($th['posts'][0])))),
            array(Alerts::u("Open in the studio", isset($th['url']) ? $th['url'] : am_abs('/threads?topic=' . $topic))),
            array(self::back('th', 'Topics'), Alerts::b("Menu", 'm')),
        );
        return array(rtrim(implode("\n", $l)) . Alerts::foot(isset($th['as_of']) ? $th['as_of'] : null), Alerts::kb($kb));
    }

    /** Aftermint for people new to crypto, with this week's real numbers. */
    private static function how()
    {
        $f = Plain::facts();
        $t = "<b>Aftermint in plain words</b>\n\n"
            . "Anyone can create a new coin on Solana in about a minute, for a few dollars." . ($f['per_day'] ? ' Lately about <b>' . fmt_int(round($f['per_day'])) . '</b> a day.' : '') . "\n\n"
            . "Most die fast: half stopped being traded within <b>" . Alerts::h($f['half_life']) . '</b>' . ($f['day3'] !== null ? ', and after three days only <b>' . fmt_pct($f['day3']) . '</b> were still traded' : '') . ".\n\n"
            . "Paste any coin's address here. I tell you if people still trade it, how coins like it usually end up, and its warning signs as a score from 0 to 100, each one explained.\n\n"
            . "Ask me about the market in normal words, or tap Explore for every page of the website.\n\n"
            . "<b>Where the numbers come from</b>\nCoingecko, one of the biggest crypto data companies. Aftermint writes down every new coin and checks it again three days later. Every sentence is a template filled with a real number: no AI makes anything up.\n\n"
            . '<i>Not financial advice. A low score does not mean safe: most new coins still stop trading.</i>';
        return array($t, Alerts::kb(array(
            array(Alerts::b("Check a coin", 'c'), Alerts::b("Ask a question", 'ask')),
            array(Alerts::b("A word explained", 'gl'), Alerts::u("Read more", am_abs('/how-it-works'))),
            array(Alerts::b("Menu", 'm')),
        )), Alerts::banner());
    }

    private static function tour()
    {
        $sv = self::pageIndex('/survival');
        $l = array("<b>Aftermint in seven stops</b>", 'The three-minute demo, inside Telegram. Tap a number.', '',
            "1. <b>Survival</b>: how long Solana launches last, from the census",
            "2. <b>A token card</b>: survival, odds, risk read and creator for one token",
            "3. <b>Why it moved</b>: the reasons behind the biggest moves, from the data",
            "4. <b>What changed</b>: today against yesterday, by fixed rules",
            "5. <b>Thread for X</b>: true statements, ready to post",
            "6. <b>Reclaim SOL</b>: rent locked in empty token accounts, as a Blink",
            "7. <b>Open data</b>: every dataset, its JSON endpoint and CSV");
        $kb = array(
            array(Alerts::b('1', 'p:' . (int) $sv), Alerts::b('2', 'r'), Alerts::b('3', 'y'), Alerts::b('4', 'x')),
            array(Alerts::b('5', 'th:launches'), Alerts::b('6', 'rc'), Alerts::b('7', 'dc')),
            array(Alerts::u("Web tour", am_abs('/tour')), Alerts::b("Menu", 'm')),
        );
        return array(implode("\n", $l), Alerts::kb($kb));
    }

    private static function dailyNotes()
    {
        $days = array();
        try {
            $days = Pages::dayList(Stats::board());
        } catch (Throwable $ex) {
            $days = array();
        }
        $l = array("<b>Daily notes</b>", 'One note per launch day: how many tokens launched and how long they lasted.', '');
        $btn = array();
        foreach (array_slice(array_reverse($days, true), 0, 6, true) as $d => $info) {
            $label = gmdate('M j', strtotime($d . ' UTC'));
            $l[] = '<b>' . $label . '</b>: ' . (isset($info['n']) ? fmt_int($info['n']) . ' launches' : 'early read')
                . (isset($info['half_life']) && $info['half_life'] !== null ? ', half-life ' . fmt_hl($info['half_life']) : '') . ($info['status'] === 'final' ? '' : ' (early read)');
            $btn[] = Alerts::u($label, am_abs('/daily/' . $d));
        }
        if (count($l) === 3) {
            $l[] = 'No launch day is measured yet.';
        }
        $kb = array_chunk($btn, 3);
        $kb[] = array(Alerts::b("Daily digest", 'm'), Alerts::b("What changed", 'x'));
        $kb[] = array(self::back('eg:6', 'Media'), Alerts::b("Menu", 'm'));
        return array(implode("\n", $l) . "\n\n<i>Notes open on the site.</i>" . Alerts::foot(), Alerts::kb($kb));
    }

    // ------------------------------------------------------------------ data

    private static function every($s)
    {
        return $s >= 86400 ? 'daily' : ($s >= 3600 ? 'every ' . round($s / 3600) . ' h' : 'every ' . max(1, round($s / 60)) . ' min');
    }

    private static function catalog()
    {
        $ds = Pages::datasets();
        $l = array("<b>Data catalog</b>: " . count($ds) . ' datasets', 'Every dataset behind the site, from the Coingecko API, with its JSON endpoint and how fresh it is.', '');
        $btn = array();
        foreach ($ds as $i => $d) {
            $age = Cache::age($d[4]);
            $l[] = ($i + 1) . '. <b>' . Alerts::h($d[0]) . '</b>: ' . self::every($d[5]) . ($age !== null ? ', ' . fmt_dur_whole($age) . ' old' : '');
            $btn[] = Alerts::b((string) ($i + 1), 'ds:' . $i);
        }
        $kb = array_chunk($btn, 5);
        $kb[] = array(Alerts::b("CSV per day", 'csv'), Alerts::u("JSON API", am_abs('/docs')));
        $kb[] = array(Alerts::u("MCP server", am_abs('/docs#mcp')), Alerts::u("Catalog page", am_abs('/datasets')));
        $kb[] = array(Alerts::b("Menu", 'm'));
        return array(implode("\n", $l) . Alerts::foot(), Alerts::kb($kb));
    }

    private static function dataset($i)
    {
        $ds = Pages::datasets();
        if (!isset($ds[$i])) {
            return self::catalog();
        }
        $d = $ds[$i];
        $n = count($ds);
        $age = Cache::age($d[4]);
        $l = array("<b>" . Alerts::h($d[0]) . '</b> (' . ($i + 1) . ' of ' . $n . ')', Alerts::h($d[1]) . '.', '',
            "Refreshed " . self::every($d[5]) . ($age !== null ? ', last ' . fmt_dur_whole($age) . ' ago' : ', not built yet'),
            "JSON: <code>" . Alerts::h(am_abs($d[3])) . '</code>');
        if (!empty($d[6])) {
            $l[] = "Coingecko endpoints:";
            foreach ($d[6] as $e) {
                $l[] = '- <code>' . Alerts::h($e) . '</code>';
            }
        }
        $pi = self::pageIndex($d[2]);
        $kb = array(
            array(Alerts::u("Open JSON", am_abs($d[3])), Alerts::u("Page", am_abs($d[2]))),
            array(Alerts::b('Previous', 'ds:' . (($i - 1 + $n) % $n)), Alerts::b(($i + 1) . ' of ' . $n, 'dc'), Alerts::b('Next', 'ds:' . (($i + 1) % $n))),
            array($pi !== null ? Alerts::b("Its numbers here", 'p:' . $pi) : null, self::back('dc', 'Catalog')),
        );
        return array(implode("\n", $l) . Alerts::foot(), Alerts::kb($kb));
    }

    private static function csv()
    {
        $days = array();
        try {
            $days = Pages::dayList(Stats::board());
        } catch (Throwable $ex) {
            $days = array();
        }
        $l = array("<b>CSV: every census token, one file per launch day</b>", 'Address, launchpad, launch time, last trade, lifespan, graduation and liquidity, for every token launched that day.', '');
        $btn = array();
        foreach (array_reverse($days, true) as $d => $info) {
            if ($info['status'] !== 'final' || count($btn) >= 8) {
                continue;
            }
            $label = gmdate('M j', strtotime($d . ' UTC'));
            $l[] = "<b>" . $label . '</b>: ' . fmt_int($info['n']) . ' tokens';
            $btn[] = Alerts::u('CSV ' . $label, am_abs('/api/census.csv?date=' . $d));
        }
        if (!$btn) {
            $l[] = 'No final launch day yet: a day is final once every launch in it is 72 hours old.';
        }
        $kb = array_chunk($btn, 2);
        $kb[] = array(self::back('dc', 'Catalog'), Alerts::b("Menu", 'm'));
        return array(implode("\n", $l) . "\n\n<i>Free to use with a link to Aftermint and Coingecko.</i>" . Alerts::foot(), Alerts::kb($kb));
    }

    // ------------------------------------------------------------------ analytics screens with their own data

    private static function survivors()
    {
        $d = Survivors::data();
        if (!$d || !empty($d['error']) || empty($d['wallets'])) {
            return array("<b>Survivor holders</b>\n\nNo final launch day to read yet.", Alerts::kb(array(array(Alerts::u("Full page", am_abs('/survivors')), Alerts::b("Menu", 'm')))));
        }
        $l = array("<b>Survivor holders</b>: launches of " . gmdate('M j', strtotime($d['date'] . ' UTC')),
            '<b>' . fmt_int($d['survivors']) . '</b> of ' . fmt_int($d['launched']) . ' launches still traded at day 3. Top 25 holders of the ' . (int) $d['checked'] . ' busiest read, ' . fmt_int($d['programs_dropped']) . ' pool and program accounts removed.',
            '<b>' . fmt_int($d['repeat_wallets']) . '</b> wallets hold two or more of them:', '');
        $kb = array();
        $row = array();
        foreach (array_slice($d['wallets'], 0, 8) as $k => $w) {
            $syms = array_filter(array_map(function ($t) { return Display::cashtag($t['symbol']); }, array_slice($w['tokens'], 0, 4)));
            $l[] = ($k + 1) . '. <code>' . am_short_addr($w['address'], 4, 4) . '</code>' . ($w['label'] ? ' ' . Alerts::h($w['label']) : '') . ': ' . (int) $w['count'] . ' survivors (' . Alerts::h(implode(' ', $syms)) . ')';
            if ($k < 6) {
                $row[] = Alerts::b(($k + 1) . '. ' . am_short_addr($w['address'], 3, 3), 'wl:' . $w['address']);
                if (count($row) === 3) {
                    $kb[] = $row;
                    $row = array();
                }
            }
        }
        if ($row) {
            $kb[] = $row;
        }
        $kb[] = array(Alerts::u("Full page", am_abs('/survivors')), self::back('eg:0', 'Launches'));
        return array(implode("\n", $l) . "\n\n<i>Holding a survivor early is not a signal to copy: most of these wallets also hold tokens that died.</i>" . Alerts::foot($d['built']), Alerts::kb($kb));
    }

    private static function sectors()
    {
        $l = array("<b>Sector deep dives</b>", 'Each Solana sector on its own: size, its week, how many beat SOL, and its beta.');
        $list = array('defi' => 'DeFi', 'memes' => 'Memes', 'ai' => 'AI', 'depin' => 'DePIN', 'gaming' => 'Gaming', 'payments' => 'Payments', 'infra' => 'Infrastructure');
        $btn = array();
        foreach ($list as $k => $name) {
            $btn[] = Alerts::b($name, self::qData($k . ' sector'));
        }
        $kb = array_chunk($btn, 3);
        $kb[] = array(Alerts::b("Sector rotation", self::qData('sector rotation')), Alerts::b("Research notes", 'rn'));
        $kb[] = array(self::back('eg:4', 'Research'), Alerts::b("Menu", 'm'));
        return array(implode("\n", $l), Alerts::kb($kb));
    }

    private static function research()
    {
        $s = Sectors::cached();
        $rows = $s && !empty($s['rows']) ? $s['rows'] : array();
        usort($rows, function ($a, $b) {
            return $b['mcap'] < $a['mcap'] ? -1 : 1;
        });
        $btn = array();
        foreach ($rows as $r) {
            if (in_array($r['id'], array('solana', 'wrapped-solana'), true) || preg_match('/usd|stable/i', $r['symbol'] . ' ' . (isset($r['sector']) ? $r['sector'] : ''))) {
                continue;
            }
            $btn[] = Alerts::b(Display::cashtag(strtoupper($r['symbol'])), self::qData('report on ' . $r['name']));
            if (count($btn) >= 9) {
                break;
            }
        }
        $kb = array_chunk($btn, 3);
        $kb[] = array(self::back('eg:4', 'Research'), Alerts::b("Menu", 'm'));
        return array("<b>Research notes</b>\nA short note on any Solana token Coingecko lists: size, rank, sector, moves, holders and risk. The largest ones:\n\nOr ask: <i>report on</i> and a token name.", Alerts::kb($kb));
    }

    private static function glossary()
    {
        $all = array();
        foreach (Explore::glossary() as $items) {
            foreach ($items as $g) {
                $all[] = $g;
            }
        }
        $g = $all[mt_rand(0, count($all) - 1)];
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($g[0])), '-');
        $t = "<b>" . Alerts::h($g[0]) . ($g[1] !== '' && $g[1] !== $g[0] ? ' (' . Alerts::h($g[1]) . ')' : '') . "</b>\n\n" . Alerts::h($g[2])
            . "\n\n<i>One of " . count($all) . ' terms. Ask "what is" and any term for its meaning.</i>';
        return array($t, Alerts::kb(array(
            array(Alerts::b("Another term", 'gl'), Alerts::u("Glossary", am_abs('/glossary#' . $slug))),
            array(!empty($g[3]) ? Alerts::u("Where it is used", am_abs($g[3])) : null, Alerts::b("Menu", 'm')),
        )));
    }

    // ------------------------------------------------------------------ deep links, inline mode, web emulator

    /** Start payload (t.me/bot?start=...) as button data, or null. */
    public static function startData($p)
    {
        $named = array('how' => 'hw', 'why' => 'y', 'changes' => 'x', 'explore' => 'e', 'ask' => 'ask', 'thread' => 'th', 'data' => 'dc', 'csv' => 'csv', 'tour' => 'tour',
            'survivors' => 'sv', 'fact' => 'f', 'reclaim' => 'rc', 'glossary' => 'gl', 'list' => 'l', 'menu' => 'm', 'help' => 'h');
        if (isset($named[$p])) {
            return $named[$p];
        }
        if (preg_match('/^(t|wl)_([1-9A-HJ-NP-Za-km-z]{32,44})$/', $p, $m)) {
            return ($m[1] === 't' ? 't:' : 'wl:') . $m[2];
        }
        if (preg_match('/^th_([a-z]+)$/', $p, $m)) {
            return 'th:' . $m[1];
        }
        if (preg_match('/^r_([a-z0-9-]{1,60})$/', $p, $m)) {
            return self::qData('report on ' . str_replace('-', ' ', $m[1]));
        }
        if (preg_match('/^p_([a-z0-9_-]{1,60})$/', $p, $m)) {
            foreach (self::pages() as $i => $pg) {
                if (self::slug($pg[0]) === $m[1]) {
                    return 'p:' . $i;
                }
            }
        }
        return null;
    }

    private static function slug($path)
    {
        return str_replace(array('/', '#'), '_', trim($path, '/'));
    }

    /** The Telegram link that opens this site path in the bot, or null. */
    public static function deepLink($path)
    {
        if (!Alerts::enabled() || $path === '/' || $path === '') {
            return null;
        }
        if (preg_match('~^/token/([1-9A-HJ-NP-Za-km-z]{32,44})$~', $path, $m)) {
            return Alerts::link('t_' . $m[1]);
        }
        if (preg_match('~^/wallet/([1-9A-HJ-NP-Za-km-z]{32,44})$~', $path, $m)) {
            return Alerts::link('wl_' . $m[1]);
        }
        if (preg_match('~^/(coin|report)/([a-z0-9-]{1,60})$~', $path, $m)) {
            return Alerts::link('r_' . $m[2]);
        }
        if (preg_match('~^/sector/~', $path)) {
            $path = '/sector/defi';
        }
        return self::pageIndex($path) !== null ? Alerts::link('p_' . self::slug($path)) : null;
    }

    /** Answers an inline query (@bot in any chat): a card for an address, the day's screens, or an answer. */
    public static function inline($iq)
    {
        $q = trim((string) $iq['query']);
        $res = array();
        $add = function ($id, $title, $desc, $screen, $deep) use (&$res) {
            $kb = array();
            foreach ($screen[1] as $row) {
                $r = array_values(array_filter($row, function ($b) { return isset($b['url']); }));
                if ($r) {
                    $kb[] = $r;
                }
            }
            $kb[] = array(array('text' => "Open in @" . Alerts::botName(), 'url' => Alerts::link($deep)));
            $res[] = array('type' => 'article', 'id' => substr($id, 0, 64), 'title' => $title, 'description' => $desc,
                'input_message_content' => array('message_text' => $screen[0], 'parse_mode' => 'HTML', 'link_preview_options' => array('is_disabled' => true)),
                'reply_markup' => array('inline_keyboard' => $kb));
        };
        $a = null;
        if (preg_match('/[1-9A-HJ-NP-Za-km-z]{32,44}/', $q, $m) && am_is_solana_address($m[0])) {
            $a = $m[0];
        }
        if ($a) {
            $type = Pages::addressType($a);
            $s = Alerts::render(($type === 'token' ? 't:' : 'wl:') . $a, 0);
            $add('a' . $a, $type === 'token' ? 'Token card' : 'Wallet card', am_short_addr($a, 6, 6), $s, ($type === 'token' ? 't_' : 'wl_') . $a);
        } elseif ($q === '') {
            $add('why', "Why it moved", 'The biggest Solana moves today, with reasons', Alerts::render('y', 0), 'why');
            $add('chg', "What changed today", 'Today against yesterday, by fixed rules', Alerts::render('x', 0), 'changes');
            $add('fact', "A true statement", 'One number from today\'s data, with its source', Alerts::render('f', 0), 'fact');
        } else {
            $s = self::ask($q);
            $add('q' . substr(sha1($q), 0, 12), Alerts::cut($q, 60), 'Answer from the census and live Coingecko data', $s, 'ask');
        }
        return $res;
    }

    /** One step of the web emulator: button data or typed text in, a screen as HTML and buttons out. */
    public static function emulate($data, $text)
    {
        $text = trim(mb_substr((string) $text, 0, 300));
        $data = substr((string) $data, 0, 64);
        $toast = '';
        $s = null;
        if ($text !== '') {
            $parts = preg_split('/\s+/', $text, 2);
            $cmd = strtolower(preg_replace('/@.*$/', '', $parts[0]));
            $arg = isset($parts[1]) ? trim($parts[1]) : '';
            $cmds = array('/how' => 'hw', '/start' => 'm', '/menu' => 'm', '/help' => 'h', '/why' => 'y', '/changes' => 'x', '/fact' => 'f', '/explore' => 'e',
                '/thread' => 'th', '/data' => 'dc', '/list' => 'l', '/check' => 'c', '/reclaim' => 'rc', '/ask' => 'ask');
            $addr = null;
            if (preg_match('/[1-9A-HJ-NP-Za-km-z]{32,44}/', $text, $m) && am_is_solana_address($m[0])) {
                $addr = $m[0];
            }
            if ($addr && in_array($cmd, array('/watch', '/daily', '/stop', '/unwatch'), true)) {
                $toast = 'Watching tokens and the daily digest work in Telegram: open @' . Alerts::botName() . '.';
            }
            if ($addr) {
                $s = Alerts::render((Pages::addressType($addr) === 'token' ? 't:' : 'wl:') . $addr, 0);
            } elseif ($cmd === '/ask' && $arg !== '') {
                $s = self::ask($arg);
            } elseif (isset($cmds[$cmd])) {
                $s = Alerts::render($cmds[$cmd], 0);
            } elseif ($cmd[0] === '/') {
                $s = Alerts::render('m', 0);
                $toast = $toast ?: 'That command works in Telegram. Here is the menu.';
            } else {
                $s = self::ask($text);
            }
        } else {
            $act = explode(':', $data, 2)[0];
            if (in_array($act, array('w', 'wa', 'u', 'ua', 'd', 'd0', 'd1'), true)) {
                return array('keep' => true, 'toast' => 'Watching tokens and the daily digest work in Telegram: open @' . Alerts::botName() . '.', 'open' => Alerts::link());
            }
            $s = Alerts::render($data !== '' ? $data : 'm', 0);
            if (!$s) {
                $s = Alerts::render('m', 0);
            }
        }
        $kb = array();
        foreach ($s[1] as $row) {
            $r = array();
            foreach ($row as $b) {
                $r[] = isset($b['url']) ? array('text' => $b['text'], 'url' => $b['url']) : array('text' => $b['text'], 'data' => $b['callback_data']);
            }
            $kb[] = $r;
        }
        return array('html' => nl2br($s[0], false), 'keyboard' => $kb, 'toast' => $toast, 'open' => Alerts::link(),
            'banner' => !empty($s[2]) && is_file(AM_ROOT . '/assets/img/tg-banner.jpg') ? am_url('/assets/img/tg-banner.jpg') . '?v=' . filemtime(AM_ROOT . '/assets/img/tg-banner.jpg') : null);
    }
}
