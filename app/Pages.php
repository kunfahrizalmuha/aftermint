<?php

class Pages
{
    public static function checkpoints()
    {
        return array(array(0, 'Launch'), array(60, '1 min'), array(300, '5 min'), array(3600, '1 h'), array(21600, '6 h'), array(86400, '1 day'), array(259200, '3 days'), array(604800, '7 days'), array(1209600, '14 days'), array(2592000, '30 days'));
    }

    private static function strip($s)
    {
        unset($s['curve']);
        return $s;
    }

    private static function thin($curve)
    {
        $out = array();
        foreach ($curve as $p) {
            $out[] = array($p[0], round($p[1], 4), $p[2]);
        }
        return $out;
    }

    /** Launchpad ids worth charting in a range: enough launches, biggest first. */
    public static function chartLps($range, $max = 5, $minN = 200)
    {
        $ids = array();
        foreach ($range['lp'] as $id => $s) {
            if ($s['n'] >= $minN) {
                $ids[] = (int) $id;
            }
        }
        return array_slice($ids, 0, $max);
    }

    private static $batch = null;

    /** Share of each launchpad's measured tokens whose last trade came in a batch (whole census). */
    public static function batchShare($id)
    {
        if (self::$batch === null) {
            self::$batch = array();
            $b = Stats::board();
            if ($b && !empty($b['sweeps']['lp'])) {
                foreach ($b['sweeps']['lp'] as $lid => $n) {
                    $all = isset($b['ranges']['all']['lp'][$lid]) ? $b['ranges']['all']['lp'][$lid]['n'] : 0;
                    self::$batch[$lid] = $all ? $n / $all : 0;
                }
            }
        }
        return isset(self::$batch[$id]) ? self::$batch[$id] : 0;
    }

    public static function lpRow($id, $s)
    {
        $lp = Launchpads::get($id);
        $row = self::strip($s);
        $row['id'] = (int) $id;
        $row['name'] = $lp ? $lp['name'] : 'Other';
        $row['slug'] = $lp ? $lp['slug'] : '';
        $row['color'] = Display::lpColor($id);
        $row['instant_grad'] = $lp && !empty($lp['instant_grad']);
        $row['batch_share'] = round(self::batchShare($id), 4);
        return $row;
    }

    /** Everything the survival chart and the league table need for one range. */
    public static function rangePayload($range, $lpIds, $includeAll = true)
    {
        $series = array();
        if ($includeAll) {
            $series[] = array('key' => 'all', 'name' => 'All launchpads', 'color' => 'var(--text)', 'main' => true, 'n' => $range['all']['n'], 'curve' => self::thin($range['all']['curve']));
        }
        foreach ($lpIds as $id) {
            if (isset($range['lp'][$id])) {
                $series[] = array('key' => 'lp' . $id, 'name' => Launchpads::name($id), 'color' => Display::lpColor($id), 'n' => $range['lp'][$id]['n'], 'curve' => self::thin($range['lp'][$id]['curve']));
            }
        }
        $rows = array();
        foreach ($range['lp'] as $id => $s) {
            $rows[] = self::lpRow($id, $s);
        }
        return array(
            'label' => Insights::rangeLabel($range),
            'from' => $range['from'],
            'to' => $range['to'],
            'slices' => $range['slices'],
            'expected' => $range['slices_expected'],
            'all' => self::strip($range['all']),
            'rows' => $rows,
            'series' => $series,
        );
    }

    /** Payload for one view of one range: what the chart, tables and figures of that page need. */
    public static function viewPayload($r, $view, $lpId = 0)
    {
        if ($view === 'launchpads') {
            return self::rangePayload($r, self::chartLps($r, 8, 100), false);
        }
        if ($view === 'launchpad' && $lpId) {
            $p = self::rangePayload($r, array($lpId));
            $p['hours'] = isset($r['hours_lp'][$lpId]) ? $r['hours_lp'][$lpId] : null;
            $p['lp'] = isset($r['lp'][$lpId]) ? self::lpRow($lpId, $r['lp'][$lpId]) : null;
            return $p;
        }
        if ($view === 'themes') {
            $list = array();
            foreach ($r['theme'] as $id => $t) {
                $x = self::strip($t);
                $x['id'] = (int) $id;
                $x['name'] = Themes::name($id);
                $x['share'] = $r['all']['n'] ? $t['n'] / $r['all']['n'] : 0;
                $list[] = $x;
            }
            return array('label' => Insights::rangeLabel($r), 'rows' => $list, 'all' => self::strip($r['all']));
        }
        return self::rangePayload($r, self::chartLps($r));
    }

    /** "Today", "Yesterday" or "Dec 1". */
    public static function dayLabel($date)
    {
        $today = gmdate('Y-m-d');
        if ($date === $today) {
            return 'Today';
        }
        if ($date === gmdate('Y-m-d', time() - 86400)) {
            return 'Yesterday';
        }
        return gmdate('M j', strtotime($date . ' 00:00:00 UTC'));
    }

    /**
     * Every pickable launch day, newest first, then the two multi-day ranges. Census days carry curves; newer days
     * (today included) carry the early read until the census reaches them.
     */
    /**
     * When a day becomes final: every launch of the day must be three days old, so the final census of a UTC day
     * arrives 72 hours after it ends. Until then the day shows the early read, with how much is final already.
     */
    public static function finalInfo($date, $slices = 0)
    {
        $final = strtotime($date . ' 00:00:00 UTC') + 86400 + Census::MIN_AGE;
        $left = $final - time();
        $when = $left <= 900 ? 'within minutes' : ($left < 86400 ? 'in ' . (int) ceil($left / 3600) . ' h' : 'on ' . gmdate('M j', $final));
        $slices = (int) $slices;
        $tag = $slices > 0 ? min(99, (int) floor($slices / 96 * 100)) . '% counted' : 'early read';
        $title = 'Early read: every launch of ' . gmdate('M j', strtotime($date . ' UTC')) . ' looked at about two hours after it happened. '
            . 'The final census for this day arrives ' . $when . ' (' . gmdate('M j, H:i', $final) . ' UTC), when its last launches are three days old.'
            . ($slices > 0 ? ' ' . $slices . ' of its 96 fifteen-minute windows are final already.' : '');
        return array('final' => $final, 'when' => $when, 'tag' => $tag, 'title' => $title);
    }

    public static function pickerOptions($b, $withEarly = true)
    {
        $opts = array();
        $dayKeyDate = gmdate('Y-m-d', (int) $b['ranges']['day']['from']);
        $census = isset($b['days']) ? $b['days'] : array();
        $early = array();
        if ($withEarly) {
            try {
                $early = Early::days();
            } catch (Throwable $ex) {
                $early = array();
            }
        }
        $dates = array_unique(array_merge(array_keys($census), array_keys($early), $withEarly ? array(gmdate('Y-m-d')) : array()));
        rsort($dates);
        foreach ($dates as $d) {
            $label = self::dayLabel($d);
            if (isset($census[$d]) && $census[$d]['slices'] >= 90) {
                $opts[] = array('key' => $d === $dayKeyDate ? 'day' : 'd:' . $d, 'label' => $label, 'title' => fmt_int($census[$d]['n']) . ' launches, final census', 'kind' => 'census');
            } elseif ($withEarly && (isset($early[$d]) || $d === gmdate('Y-m-d'))) {
                $fi = self::finalInfo($d, isset($census[$d]) ? $census[$d]['slices'] : 0);
                $opts[] = array('key' => 'e:' . $d, 'label' => $label, 'title' => $fi['title'], 'kind' => 'early', 'tag' => $fi['tag'], 'when' => $fi['when']);
            } elseif (isset($census[$d])) {
                $opts[] = array('key' => $d === $dayKeyDate ? 'day' : 'd:' . $d, 'label' => $label, 'title' => $census[$d]['slices'] . ' of 96 windows measured', 'kind' => 'census');
            }
        }
        $opts[] = array('key' => 'week', 'label' => 'Last 7 days', 'title' => Insights::rangeLabel($b['ranges']['week']), 'kind' => 'range');
        $opts[] = array('key' => 'all', 'label' => 'Whole census', 'title' => Insights::rangeLabel($b['ranges']['all']), 'kind' => 'range');
        return $opts;
    }

    /** A day not yet in the final census, shaped so the same chart and table code can show it. */
    public static function earlyPayload($date, $view, $lpId = 0)
    {
        $e = Early::day($date);
        if (!$e) {
            $isToday = $date === gmdate('Y-m-d');
            return array('early' => true, 'empty' => true, 'date' => $date, 'label' => self::dayLabel($date), 'today' => $isToday, 'rows' => array(), 'series' => array(),
                'final_on' => strtotime($date . ' 00:00:00 UTC') + 86400 + Census::MIN_AGE, 'url' => am_url('/daily/' . $date));
        }
        $rows = array();
        foreach ($e['lp'] as $id => $x) {
            $lp = Launchpads::get($id);
            $rows[] = array('id' => (int) $id, 'name' => Launchpads::name($id), 'slug' => $lp ? $lp['slug'] : '', 'color' => Display::lpColor($id), 'n' => $x['n'],
                'half_life' => null, 's1m' => null, 's1h' => null, 's24h' => null, 'grad_rate' => null, 'alive_rate' => null, 'instant_grad' => $lp && !empty($lp['instant_grad']), 'batch_share' => 0,
                'second_hour' => $x['young'] >= 30 ? $x['second'] / $x['young'] : null);
        }
        $out = array(
            'early' => true,
            'date' => $date,
            'label' => self::dayLabel($date),
            'today' => $date === gmdate('Y-m-d'),
            'n' => $e['n'],
            'windows' => $e['windows'],
            'second_hour' => $e['young'] >= 100 ? $e['second_hour'] : null,
            'final_on' => $e['final_on'],
            'url' => am_url('/daily/' . $date),
            'rows' => $rows,
            'series' => array(),
            'hours' => null,
        );
        if ($view === 'launchpad' && $lpId) {
            $x = isset($e['lp'][$lpId]) ? $e['lp'][$lpId] : array('n' => 0, 'young' => 0, 'second' => 0);
            $out['lp'] = array('early' => true, 'n' => $x['n'], 'half_life' => null, 's1m' => null, 's24h' => null, 'alive_rate' => null, 'grad_median' => null,
                'second_hour' => $x['young'] >= 30 ? $x['second'] / $x['young'] : null);
            $out['lp_n'] = $x['n'];
        }
        return $out;
    }

    /** /api/range/{date}?view=home|launchpads|launchpad|themes&lp=slug */
    public static function rangeApi($date, $view, $lpSlug)
    {
        $view = in_array($view, array('home', 'launchpads', 'launchpad', 'themes'), true) ? $view : 'home';
        $lpId = $lpSlug ? Launchpads::bySlug($lpSlug) : 0;
        if ($view === 'launchpad' && !$lpId) {
            throw new ToolError('Unknown launchpad.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
            throw new ToolError('date must look like 2026-12-01.');
        }
        if (strtotime($date . ' UTC') < Census::start()) {
            throw new ToolError('The census starts on ' . gmdate('Y-m-d', Census::start()) . '. Pick that day or later.');
        }
        $r = Stats::dayRange($date);
        if ($r && ($r['slices'] >= 90 || !Early::day($date))) {
            $p = self::viewPayload($r, $view, $lpId);
            $p['date'] = $date;
            $p['label'] = self::dayLabel($date) === 'Today' || self::dayLabel($date) === 'Yesterday' ? self::dayLabel($date) : $p['label'];
            return $p;
        }
        if ($view === 'themes') {
            throw new ToolError('Themes are measured with the final census. This day is not in it yet.');
        }
        return self::earlyPayload($date, $view, $lpId);
    }

    private static function datasetLd($board)
    {
        $cov = $board['coverage'];
        return array(
            '@context' => 'https://schema.org',
            '@type' => 'Dataset',
            'name' => 'Aftermint census of Solana launchpad tokens',
            'description' => 'Every token launched on tracked Solana launchpads, measured at least 72 hours after launch: launch time, last trade time, lifespan, graduation and 24 hour volume. Built on Coingecko onchain data.',
            'url' => am_abs('/'),
            'creator' => array('@type' => 'Organization', 'name' => 'Aftermint'),
            'isAccessibleForFree' => true,
            'isBasedOn' => 'https://www.coingecko.com/en/api',
            'keywords' => array('Solana', 'memecoins', 'Pump.fun', 'token survival', 'launchpad', 'half-life'),
            'temporalCoverage' => gmdate('Y-m-d', $cov['first_ts']) . '/' . gmdate('Y-m-d', $cov['end_ts']),
            'variableMeasured' => array('token lifespan', 'graduation', '24 hour volume', 'fully diluted valuation'),
            'distribution' => array(array('@type' => 'DataDownload', 'encodingFormat' => 'text/csv', 'contentUrl' => am_abs('/api/census.csv?date=' . gmdate('Y-m-d', $board['ranges']['day']['from'])))),
        );
    }

    private static function boardOrWarmup($page, $title)
    {
        $b = Stats::board();
        if (!$b || !empty($b['empty'])) {
            $due = 0;
            try {
                $c = new Census();
                $due = count($c->dueSlices());
            } catch (Throwable $ex) {
                $due = 0;
            }
            View::page('warmup', array('due' => $due), array('title' => $title . ' | Aftermint', 'noindex' => true, 'page' => $page));
            return null;
        }
        return $b;
    }

    /** The homepage: every part of Aftermint with a live number, from caches only so it never waits on Coingecko. */
    public static function hub()
    {
        $b = Stats::board();
        $has = $b && empty($b['empty']);
        $sectors = Sectors::cached();
        $read = function ($k) {
            $d = Cache::read($k);
            return $d ? $d['v'] : null;
        };
        $liq = null;
        if ($has) {
            try {
                $liq = Stats::liquidity($b['ranges']['all']['from'], $b['ranges']['all']['to']);
            } catch (Throwable $ex) {
                $liq = null;
            }
        }
        $season = null;
        $supply = null;
        try {
            $season = $sectors ? Season::data() : null;
            $supply = $sectors ? Supply::data() : null;
        } catch (Throwable $ex) {
            am_log('hub: ' . $ex->getMessage());
        }
        View::page('hub', array(
            'board' => $b,
            'finding' => $has ? Insights::finding($b) : null,
            'liq' => $liq,
            'sectors' => $sectors,
            'season' => $season,
            'supply' => $supply,
            'treasury' => Treasury::cached(),
            'recap' => $read('recap_v3'),
            'pools' => $read('pools_v1'),
            'nfts' => $read('nfts_v1'),
            'early' => Early::day(gmdate('Y-m-d')),
        ), array(
            'title' => 'Aftermint: Solana analytics from launch to market, built on Coingecko data',
            'description' => 'Every Solana launchpad token followed from launch to death or graduation, plus sector rotation, a Solana season index, DEX share, wash trading checks, supply overhang, NFTs, treasury companies and a 60 second daily recap. Free API and MCP server.',
            'page' => 'hub',
            'path' => '/',
            'jsonld' => array(
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => 'Aftermint',
                'url' => am_abs('/'),
                'description' => 'Solana analytics from launch to market, built on Coingecko data.',
                'potentialAction' => array('@type' => 'SearchAction', 'target' => am_abs('/check') . '?q={search_term_string}', 'query-input' => 'required name=search_term_string'),
            ),
        ));
    }

    public static function home()
    {
        $b = self::boardOrWarmup('home', 'Survival board');
        if (!$b) {
            return;
        }
        $f = Insights::finding($b);
        $payload = array('checkpoints' => self::checkpoints(), 'ranges' => array(), 'view' => 'home');
        foreach (array('day', 'week', 'all') as $rk) {
            $payload['ranges'][$rk] = self::viewPayload($b['ranges'][$rk], 'home');
        }
        $payload['picker'] = self::pickerOptions($b);
        $desc = $f['h1'] . ' Survival curves, half-life and graduation rates for Pump.fun, Meteora DBC, Bags and every other Solana launchpad, measured from Coingecko onchain data.';
        View::page('home', array(
            'board' => $b,
            'finding' => $f,
            'findings' => Insights::findings($b, 'week'),
            'payload' => $payload,
        ), array(
            'title' => ($f['half_life'] !== null ? 'Half of Solana launchpad tokens stop trading within ' . fmt_dur($f['half_life']) : 'Solana launchpad token survival') . ' | Aftermint',
            'description' => $desc,
            'jsonld' => self::datasetLd($b),
            'page' => 'home',
        ));
    }

    public static function launchpads()
    {
        $b = self::boardOrWarmup('launchpads', 'Launchpads');
        if (!$b) {
            return;
        }
        $payload = array('checkpoints' => self::checkpoints(), 'ranges' => array(), 'view' => 'launchpads');
        foreach (array('day', 'week', 'all') as $rk) {
            $payload['ranges'][$rk] = self::viewPayload($b['ranges'][$rk], 'launchpads');
        }
        $payload['picker'] = self::pickerOptions($b);
        View::page('launchpads', array('board' => $b, 'payload' => $payload), array(
            'title' => 'Solana launchpad league table: half-life and graduation rates | Aftermint',
            'description' => 'Compare Pump.fun, Meteora DBC, Bags, letsbonk.fun, Raydium LaunchLab and other Solana launchpads by token half-life, first hour survival and graduation rate.',
            'page' => 'launchpads',
        ));
    }

    public static function launchpad($slug)
    {
        $id = Launchpads::bySlug($slug);
        if (!$id) {
            return View::notFound('launchpad');
        }
        $b = self::boardOrWarmup('launchpad', Launchpads::name($id));
        if (!$b) {
            return;
        }
        $lp = Launchpads::get($id);
        $payload = array('checkpoints' => self::checkpoints(), 'ranges' => array(), 'lp' => $id, 'slug' => $slug, 'view' => 'launchpad');
        foreach (array('day', 'week', 'all') as $rk) {
            $payload['ranges'][$rk] = self::viewPayload($b['ranges'][$rk], 'launchpad', $id);
        }
        $payload['picker'] = self::pickerOptions($b);
        $daily = array();
        foreach ($b['daily'] as $date => $d) {
            if (isset($d['lp'][$id]) && $d['all']['slices'] >= 90) {
                $s = $d['lp'][$id];
                $daily[] = array('date' => $date, 'n' => $s['n'], 'half_life' => $s['half_life'], 's1h' => $s['s1h'], 'grad_rate' => $s['grad_rate']);
            }
        }
        $payload['daily'] = $daily;
        $dates = array_keys($b['daily']);
        $s = isset($b['ranges']['all']['lp'][$id]) ? $b['ranges']['all']['lp'][$id] : null;
        View::page('launchpad', array('board' => $b, 'id' => $id, 'lp' => $lp, 'payload' => $payload, 'summary' => $s, 'dates' => $dates), array(
            'title' => $lp['name'] . ' token survival' . ($s ? ': half-life ' . fmt_hl($s) : '') . ' | Aftermint',
            'description' => 'How long ' . $lp['name'] . ' tokens keep trading after launch: survival curve, half-life, bonding curve positions, best launch hours and the tokens still standing. Built on Coingecko onchain data.',
            'page' => 'launchpad',
        ));
    }

    /** Every day with a note: final census days and early-read days, oldest first. */
    public static function dayList($b)
    {
        $out = array();
        if ($b && empty($b['empty'])) {
            foreach ($b['daily'] as $d => $v) {
                if ($v['all']['slices'] >= 90) {
                    $out[$d] = array('date' => $d, 'status' => 'final', 'n' => $v['all']['n'], 'half_life' => $v['all']['half_life']);
                }
            }
        }
        $early = array();
        try {
            $early = Early::days();
        } catch (Throwable $ex) {
            $early = array();
        }
        // Partly measured census days with no early read (the first day of the census) still get a note.
        if ($b && empty($b['empty'])) {
            foreach ($b['daily'] as $d => $v) {
                if (!isset($out[$d]) && !isset($early[$d]) && $v['all']['slices'] >= 8) {
                    $out[$d] = array('date' => $d, 'status' => 'final', 'n' => $v['all']['n'], 'half_life' => $v['all']['half_life'], 'partial' => true);
                }
            }
        }
        try {
            foreach ($early as $d => $w) {
                if (!isset($out[$d])) {
                    $e = Early::day($d);
                    if ($e && $e['n']) {
                        $out[$d] = array('date' => $d, 'status' => 'early', 'n' => $e['n'], 'half_life' => null, 'windows' => $e['windows'],
                            'final_slices' => $b && isset($b['daily'][$d]) ? (int) $b['daily'][$d]['all']['slices'] : 0);
                    }
                }
            }
        } catch (Throwable $ex) {
            am_log('early days: ' . $ex->getMessage());
        }
        ksort($out);
        return $out;
    }

    public static function daily($date)
    {
        $b = Stats::board();
        $days = self::dayList($b);
        if (!$days) {
            return self::boardOrWarmup('daily', 'Daily note') ? View::notFound('daily note') : null;
        }
        $keys = array_keys($days);
        if ($date === null) {
            $today = gmdate('Y-m-d');
            $date = (isset($days[$today]) && $days[$today]['n'] >= 200) ? $today : end($keys);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !isset($days[$date])) {
            return View::notFound('daily note');
        }
        $i = array_search($date, $keys, true);
        $prev = $i > 0 ? $keys[$i - 1] : null;
        $next = $i < count($keys) - 1 ? $keys[$i + 1] : null;
        $url = am_abs('/daily/' . $date);
        $long = gmdate('F j, Y', strtotime($date));
        if ($days[$date]['status'] === 'final') {
            $day = $b['daily'][$date];
            return View::page('daily', array(
                'board' => $b, 'date' => $date, 'day' => $day, 'prev' => $prev, 'next' => $next, 'days' => $days,
                'paragraphs' => Insights::dailyParagraphs($date, $day, $b),
                'thread' => Insights::thread($date, $day, $url),
            ), array(
                'title' => 'Solana launch day note, ' . $long . ' | Aftermint',
                'description' => fmt_int($day['all']['n']) . ' tokens launched on Solana launchpads on ' . gmdate('F j', strtotime($date)) . '. Half stopped trading within ' . fmt_dur($day['all']['half_life']) . '. Launchpad breakdown, graduation and a ready-to-post thread.',
                'path' => '/daily/' . $date,
                'og_type' => 'article',
                'page' => 'daily',
            ));
        }
        $e = Early::day($date);
        $isToday = $date === gmdate('Y-m-d');
        return View::page('daily_early', array(
            'board' => $b, 'date' => $date, 'e' => $e, 'prev' => $prev, 'next' => $next, 'days' => $days,
            'paragraphs' => Early::paragraphs($e),
            'thread' => Early::thread($e, $url),
        ), array(
            'title' => ($isToday ? 'Solana launches today so far, ' : 'Solana launch day early read, ') . $long . ' | Aftermint',
            'description' => fmt_int($e['n']) . ' tokens launched on Solana launchpads ' . ($isToday ? 'so far today' : 'on ' . gmdate('F j', strtotime($date))) . '. Launchpad breakdown, first-hours activity, the most traded launches and a ready-to-post thread.',
            'path' => '/daily/' . $date,
            'og_type' => 'article',
            'page' => 'daily',
        ));
    }

    public static function live()
    {
        View::page('live', array('board' => Stats::board()), array(
            'title' => 'Live Solana launch board: new, almost graduated, just graduated | Aftermint',
            'description' => 'Every token moving on Solana launchpads right now, with the census odds next to it: how many tokens like it were still trading a day later, and how many at its bonding curve stage graduated.',
            'page' => 'live',
        ));
    }

    /** A market page that needs a Coingecko build: shows the page, or a short notice when the data is not in yet. */
    private static function marketPage($view, $loader, $meta)
    {
        @set_time_limit(120);
        $data = null;
        try {
            $data = call_user_func($loader);
        } catch (Throwable $ex) {
            am_log($view . ' page: ' . $ex->getMessage());
        }
        if (!$data) {
            $meta['noindex'] = true;
            return View::page('market_wait', array('what' => $meta['page']), $meta);
        }
        View::page($view, array('data' => $data), $meta);
    }

    public static function sectors()
    {
        self::marketPage('sectors', array('Sectors', 'view'), array(
            'title' => 'Solana sector rotation: AI, DePIN, RWA, payments, memes | Aftermint',
            'description' => 'Which Solana sectors are taking share of market cap week on week: AI, DePIN, payments, RWA, memes, DeFi and more, with top tokens, biggest movers and a weekly note. Built on Coingecko data.',
            'page' => 'sectors',
        ));
    }

    public static function treasuries()
    {
        self::marketPage('treasuries', array('Treasury', 'data'), array(
            'title' => 'Solana treasury companies: cost basis, mNAV and stress tracker | Aftermint',
            'description' => 'Every public company holding SOL: how much, at what average cost, how far SOL must rise for each to break even, which stocks trade below the SOL they hold, and every purchase with its filing.',
            'page' => 'treasuries',
        ));
    }

    /** A detail page (token or NFT collection) that may not exist. */
    private static function detailPage($view, $data, $meta, $what)
    {
        if (!$data || !empty($data['missing'])) {
            http_response_code(404);
            return View::page('error', array('message' => 'Coingecko has no ' . $what . ' with that id. Check the link, or start from the lists.'), array('title' => 'Not found | Aftermint', 'description' => 'Not found.', 'noindex' => true));
        }
        View::page($view, array('data' => $data), $meta);
    }

    public static function coin($id)
    {
        $d = null;
        try {
            $d = Coin::data($id);
        } catch (Throwable $ex) {
            am_rethrow_busy($ex);
            am_log('coin page: ' . $ex->getMessage());
            http_response_code(502);
            return View::page('error', array('message' => 'Coingecko did not answer in time. Try again in a minute.'), array('title' => 'Try again | Aftermint', 'description' => 'Try again.', 'noindex' => true));
        }
        self::detailPage('coin', $d, array(
            'title' => ($d && empty($d['missing']) ? $d['name'] . ' (' . $d['symbol'] . ') price, market cap, supply and holders' : 'Token') . ' | Aftermint',
            'description' => $d && empty($d['missing']) ? $d['name'] . ' on Solana: price, market cap and 90 day chart, performance against SOL, supply and float, holders and busiest pools. Data provided by Coingecko.' : '',
            'page' => 'coin',
        ), 'coin');
    }

    public static function nft($id)
    {
        $d = null;
        try {
            $d = Nfts::detail($id);
        } catch (Throwable $ex) {
            am_rethrow_busy($ex);
            am_log('nft page: ' . $ex->getMessage());
            http_response_code(502);
            return View::page('error', array('message' => 'Coingecko did not answer in time. Try again in a minute.'), array('title' => 'Try again | Aftermint', 'description' => 'Try again.', 'noindex' => true));
        }
        self::detailPage('nft', $d, array(
            'title' => ($d && empty($d['missing']) ? $d['name'] . ' floor price, volume and owners' : 'NFT collection') . ' | Aftermint',
            'description' => $d && empty($d['missing']) ? $d['name'] . ' on Solana: floor in SOL and dollars, 90 day floor chart, volume, sales, owners and market cap. Data provided by Coingecko.' : '',
            'page' => 'nft',
        ), 'NFT collection');
    }

    public static function stablecoins()
    {
        self::marketPage('stablecoins', array('Stables', 'data'), array(
            'title' => 'Stablecoins on Solana: USDC, USDT, PYUSD supply on Solana | Aftermint',
            'description' => 'How many dollars of each stablecoin live on Solana, read from each Solana mint: USDC, USDT, PYUSD, USD1 and more, their share of total supply, peg and DEX volume. Built on Coingecko data.',
            'page' => 'stablecoins',
        ));
    }

    public static function staking()
    {
        self::marketPage('staking', array('Staking', 'data'), array(
            'title' => 'Solana liquid staking: jitoSOL, bnSOL, JupSOL, mSOL market share and yield | Aftermint',
            'description' => 'SOL held in every Solana liquid staking token, market share, SOL exchange rate and the staking yield implied by price. Built on Coingecko data.',
            'page' => 'staking',
        ));
    }

    public static function perps()
    {
        self::marketPage('perps', array('Perps', 'data'), array(
            'title' => 'SOL and Solana token perps: open interest and funding rates | Aftermint',
            'description' => 'Open interest, volume and funding on perpetual futures for SOL and Solana tokens across Binance, Bybit, OKX, Hyperliquid, Gate and MEXC, and leverage against market cap. Built on Coingecko data.',
            'page' => 'perps',
        ));
    }

    public static function solMarkets()
    {
        self::marketPage('sol_markets', array('SolMarkets', 'data'), array(
            'title' => 'Where SOL trades: exchanges, order book depth and DEX volume | Aftermint',
            'description' => 'SOL volume and 2% order book depth on every exchange Coingecko tracks, next to SOL trading on Solana DEXes, with a volume against depth check. Built on Coingecko data.',
            'page' => 'sol_markets',
        ));
    }

    public static function dominance()
    {
        self::marketPage('dominance', array('Dominance', 'data'), array(
            'title' => 'SOL dominance and SOL/BTC, SOL/ETH over a year | Aftermint',
            'description' => 'SOL share of total crypto market cap over 365 days, and SOL priced in bitcoin and ether. Built on Coingecko data.',
            'page' => 'dominance',
        ));
    }

    public static function trending()
    {
        self::marketPage('trending', array('Trending', 'data'), array(
            'title' => 'Trending on Coingecko, then what? Price after trending | Aftermint',
            'description' => 'Coins, NFTs and categories trending on Coingecko now, and a running study of the price 24 and 72 hours after a coin first trends.',
            'page' => 'trending',
        ));
    }

    public static function listings()
    {
        self::marketPage('listings', array('Listings', 'data'), array(
            'title' => 'New Coingecko listings on Solana and how they did since | Aftermint',
            'description' => 'The 200 latest Coingecko listings: how many live on Solana and how each Solana listing has traded since its first price.',
            'page' => 'listings',
        ));
    }

    public static function holders()
    {
        self::marketPage('holders', array('Holders', 'data'), array(
            'title' => 'Holder concentration of the largest Solana tokens | Aftermint',
            'description' => 'Holder counts and the share of supply held by the top 10, 20 and 40 wallets for the largest Solana tokens, with mint and freeze authority. Built on Coingecko onchain data.',
            'page' => 'holders',
        ));
    }

    /** Tokens for pickers: symbol, name and id of every token in the universe, largest first. */
    public static function universeList()
    {
        $s = Sectors::cached();
        $out = array(array('id' => 'solana', 'symbol' => 'SOL', 'name' => 'Solana'));
        if ($s) {
            $rows = $s['rows'];
            usort($rows, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
            foreach ($rows as $r) {
                $out[] = array('id' => $r['id'], 'symbol' => $r['symbol'], 'name' => $r['name']);
            }
        }
        return $out;
    }

    public static function weekly()
    {
        self::marketPage('weekly', array('Weekly', 'data'), array(
            'title' => 'The Solana week: an automated weekly report | Aftermint',
            'description' => 'A weekly Solana report written from the data: sectors, season index, launches, DEX volume, stablecoins, staking, leverage, treasury companies and what each means. Copy it as email HTML or Markdown, or subscribe by RSS.',
            'page' => 'weekly',
        ));
    }

    public static function stories()
    {
        self::marketPage('stories', array('Stories', 'index'), array(
            'title' => 'Solana data stories | Aftermint',
            'description' => 'Short data stories about Solana that walk through one question chart by chart, with what each chart means. Numbers refresh on every load.',
            'page' => 'stories',
        ));
    }

    public static function story($slug)
    {
        $s = Stories::get($slug);
        if (!$s) {
            http_response_code(404);
            return View::page('error', array('message' => 'No story with that name. See all data stories.'), array('title' => 'Not found | Aftermint', 'description' => 'Not found.', 'noindex' => true));
        }
        View::page('story', array('data' => $s), array('title' => $s['title'] . ' | Aftermint data story', 'description' => $s['dek'], 'page' => 'story', 'og_type' => 'article'));
    }

    public static function heatmap()
    {
        self::marketPage('heatmap', function () { Sectors::data(); return Research::heatmap(); }, array(
            'title' => 'Solana market heatmap by sector | Aftermint',
            'description' => 'Every Solana token as a box sized by market cap, grouped by sector and colored by its 24 hour, 7 day or 30 day price change. Built on Coingecko data.',
            'page' => 'heatmap',
        ));
    }

    public static function screener()
    {
        self::marketPage('screener', function () { Sectors::data(); return Research::screener(); }, array(
            'title' => 'Solana token screener: filter by sector, float, beta, drawdown | Aftermint',
            'description' => 'Screen every Solana token by sector, market cap, performance against SOL, circulating supply, turnover, distance from the high, beta, holder concentration and perps. Export CSV.',
            'page' => 'screener',
        ));
    }

    public static function compare()
    {
        $ids = isset($_GET['ids']) ? array_slice(array_filter(array_map('trim', explode(',', strtolower((string) $_GET['ids']))), array('CoinIndex', 'validId')), 0, 4) : array();
        if (!$ids) {
            $s = Sectors::cached();
            $ids = array('solana');
            if ($s) {
                $rows = $s['rows'];
                usort($rows, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
                foreach ($rows as $r) {
                    if ($r['sector'] === 'memes' && count($ids) < 3) {
                        $ids[] = $r['id'];
                    }
                }
            }
        }
        @set_time_limit(90);
        $coins = array();
        foreach (array_unique($ids) as $id) {
            try {
                $c = Coin::data($id);
                if ($c && empty($c['missing'])) {
                    $coins[] = $c;
                }
            } catch (Throwable $ex) {
                am_log('compare ' . $id . ': ' . $ex->getMessage());
            }
        }
        View::page('compare', array('data' => array('coins' => $coins, 'universe' => self::universeList())), array(
            'title' => ($coins ? implode(' vs ', array_map(function ($c) { return $c['symbol']; }, $coins)) . ': ' : '') . 'compare Solana tokens | Aftermint',
            'description' => 'Compare up to four Solana tokens side by side: 90 days of price from the same start, market cap, performance, distance from the high, float, holders, and what the differences mean.',
            'page' => 'compare',
        ));
    }

    public static function risk()
    {
        self::marketPage('risk', function () { Sectors::data(); return Research::risk(); }, array(
            'title' => 'Solana token beta and correlation to SOL | Aftermint',
            'description' => 'Which Solana tokens amplify SOL and which go their own way: beta, correlation and volatility against SOL from 4-hour prices, by token and sector.',
            'page' => 'risk',
        ));
    }

    public static function drawdowns()
    {
        self::marketPage('drawdowns', function () { Sectors::data(); return Research::drawdowns(); }, array(
            'title' => 'Road to all-time high: how far Solana tokens are from their highs | Aftermint',
            'description' => 'Distance from the all-time high for every Solana token, what it would take to get back, by sector, and the tokens closest to and furthest from their highs.',
            'page' => 'drawdowns',
        ));
    }

    public static function holderGrowth()
    {
        self::marketPage('holder_growth', array('Research', 'holderGrowth'), array(
            'title' => 'Holder growth of the largest Solana tokens: accumulation or exit | Aftermint',
            'description' => 'Holder counts against price for the 40 largest Solana tokens over 7 and 30 days: accumulation, momentum, distribution or exit.',
            'page' => 'holder_growth',
        ));
    }

    public static function watchlist()
    {
        $s = Sectors::cached();
        View::page('watchlist', array('data' => array('universe' => self::universeList(), 'sol30' => $s && isset($s['sol']['ch30']) ? $s['sol']['ch30'] / 100 : null)), array(
            'title' => 'Solana watchlist | Aftermint',
            'description' => 'A personal Solana watchlist that stays in your browser: price, performance against SOL, distance from the high and what it means, for every token you follow.',
            'page' => 'watchlist',
        ));
    }

    public static function season()
    {
        self::marketPage('season', function () {
            Sectors::data();
            return Season::data();
        }, array(
            'title' => 'Solana Season Index: are Solana tokens beating SOL? | Aftermint',
            'description' => 'Share of the 50 largest Solana tokens that beat SOL over 7, 30 and 200 days, an equal-weight basket against SOL, every token ranked against SOL, recorded daily. Built on Coingecko data.',
            'page' => 'season',
        ));
    }

    public static function supply()
    {
        self::marketPage('supply', function () {
            Sectors::data();
            return Supply::data();
        }, array(
            'title' => 'Solana supply overhang: token value not circulating yet | Aftermint',
            'description' => 'Market cap against fully diluted value for every Solana token: how much supply is still to come, by sector and by token, and how low-float tokens trade. Built on Coingecko data.',
            'page' => 'supply',
        ));
    }

    public static function dexes()
    {
        self::marketPage('dexes', array('Pools', 'data'), array(
            'title' => 'Solana DEX share: PumpSwap, Orca, Meteora, Raydium volume and liquidity | Aftermint',
            'description' => 'Which DEXes carry Solana trading right now: volume, liquidity, trade size and turnover of the 200 busiest Solana pools, split by SOL and stablecoin pairs and token pools. Built on Coingecko onchain data.',
            'page' => 'dexes',
        ));
    }

    public static function volume()
    {
        self::marketPage('volume', array('Pools', 'data'), array(
            'title' => 'Is the volume real? Wash trading check of Solana\'s busiest pools | Aftermint',
            'description' => 'Unique wallets, trades per wallet, volume per wallet and liquidity turnover for the 200 busiest Solana pools, with wash trading signals and the pools that trip them. Built on Coingecko onchain data.',
            'page' => 'volume',
        ));
    }

    public static function nfts()
    {
        self::marketPage('nfts', array('Nfts', 'data'), array(
            'title' => 'Solana NFT pulse: top collections, floors in SOL and USD, sales | Aftermint',
            'description' => 'The top Solana NFT collections on Coingecko: market cap, floor prices in SOL and dollars, 24 hour volume, sales and floor moves. Refreshed hourly.',
            'page' => 'nfts',
        ));
    }

    public static function recap()
    {
        self::marketPage('recap', array('Recap', 'view'), array(
            'title' => 'Solana today in 60 seconds: movers, volume, launches, graduations | Aftermint',
            'description' => 'A daily Solana market recap you can watch, download as a video and post: biggest movers, where the volume went, sector moves, new launches, fresh graduations and treasury companies. Built on Coingecko data.',
            'page' => 'recap',
        ));
    }

    public static function docs()
    {
        View::page('docs', array('board' => Stats::board()), array(
            'title' => 'Aftermint API, MCP server and embeds | Docs',
            'description' => 'Free JSON API, CSV export and an MCP server for Solana launchpad survival data. curl, JavaScript and Python examples, Claude Code and Cursor setup.',
            'page' => 'docs',
        ));
    }

    public static function llms()
    {
        $u = function ($p) {
            return am_abs($p);
        };
        return "# Aftermint\n\n> Survival census of every token launched on Solana launchpads (Pump.fun, Meteora DBC, Bags, letsbonk.fun, Raydium LaunchLab and more), each measured three days after launch, built on Coingecko onchain data. Also Solana sector rotation, a Solana treasury company tracker and a daily market recap with a 60 second video. Free, read-only, no key.\n\n"
            . "## Check the claims (no key, no wallet)\n- [Every claim, its value now and its evidence](" . $u('/api/verify') . ")\n- [The census half-life recounted from the rows, with the raw CSVs and tokens to spot-check](" . $u('/api/verify/survival') . ") (also ?range=day or ?date=YYYY-MM-DD)\n- [The Reclaim transaction, decoded and checked](" . $u('/api/reclaim/preview') . ") (any wallet: " . $u('/api/reclaim/preview/{address}') . "; a wallet with no empty token accounts gets an example wallet's transaction)\n- [A Reclaim confirmed on mainnet](https://explorer.solana.com/tx/" . Solana::MAINNET_PROOF . ")\n- [Collector, census and bot health](" . $u('/api/health') . ")\n\n"
            . "## Pages\n- [Homepage](" . $u('/') . ")\n- [How Aftermint works, in plain words](" . $u('/how-it-works') . ")\n- [Survival board](" . $u('/survival') . ")\n- [Live launch board](" . $u('/live') . ")\n- [Launchpads league](" . $u('/launchpads') . ") (one page each: " . $u('/launchpad/{slug}') . ")\n- [Launch themes](" . $u('/themes') . ")\n- [Token check](" . $u('/token') . ")\n- [Wallet check](" . $u('/wallet') . ")\n- [Watchlist](" . $u('/watchlist') . ")\n- [Sector rotation](" . $u('/sectors') . ")\n- [Season index](" . $u('/season') . ")\n- [DEX share](" . $u('/dexes') . ")\n- [Volume check](" . $u('/volume') . ")\n- [Supply overhang](" . $u('/supply') . ")\n- [NFT pulse](" . $u('/nfts') . ")\n- [Stablecoins on Solana](" . $u('/stablecoins') . ")\n- [Liquid staking](" . $u('/staking') . ")\n- [Perps and funding](" . $u('/perps') . ")\n- [Where SOL trades](" . $u('/sol-markets') . ")\n- [SOL vs the market](" . $u('/dominance') . ")\n- [Trending, then what?](" . $u('/trending') . ")\n- [New listings](" . $u('/listings') . ")\n- [Holder concentration](" . $u('/holders') . ")\n- [Weekly report](" . $u('/weekly') . ") (also " . $u('/weekly.md') . " and RSS " . $u('/feed.xml') . ")\n- [Data stories](" . $u('/stories') . ")\n- [Screener](" . $u('/screener') . ")\n- [Compare](" . $u('/compare') . ")\n- [Heatmap](" . $u('/heatmap') . ")\n- [Risk and beta](" . $u('/risk') . ")\n- [Road to ATH](" . $u('/drawdowns') . ")\n- [Holder growth](" . $u('/holder-growth') . ")\n- [Real-world assets on Solana](" . $u('/rwa') . ")\n- [Solana vs other chains](" . $u('/chains') . ")\n- [Narratives map](" . $u('/narratives') . ")\n- [Market mood](" . $u('/mood') . ")\n- [What moved SOL today](" . $u('/today') . ")\n- [Correlation matrix](" . $u('/correlations') . ")\n- [Treasury league](" . $u('/treasury-league') . ")\n- Sector deep dive: " . $u('/sector/{defi|memes|infra|gaming|depin|rwa|payments|ai}') . "\n- Research note: " . $u('/report/{coingecko_id}') . " (Markdown: " . $u('/report/{coingecko_id}.md') . ")\n- [TV mode](" . $u('/tv') . ")\n- [Glossary](" . $u('/glossary') . ")\n- [Thread studio: a ready-to-post X thread, new on every refresh](" . $u('/threads') . ") (JSON: " . $u('/api/thread?topic=launches') . ", statements: " . $u('/api/statements') . ")\n- [Data catalog: every dataset, its Coingecko endpoints and freshness, CSV per launch day](" . $u('/datasets') . ")\n- [Guided tour](" . $u('/tour') . ")\n- [Why it moved: reasons behind the biggest Solana moves](" . $u('/why') . ")\n- [What changed today](" . $u('/changes') . ")\n- [Survivor holders](" . $u('/survivors') . ")\n- [Telegram alerts](" . $u('/alerts') . ")\n- Token survival card as a Blink: " . $u('/api/actions/token/{mint}') . "\n- [Reclaim SOL: close empty token accounts, " . Solana::MAX_CLOSE . " in each signed transaction](" . $u('/reclaim') . ") (Solana Action: " . $u('/api/actions/reclaim') . ", " . $u('/actions.json') . ")\n- Live top 25 holders and newest buys and sells: on every token page " . $u('/token/{mint}') . " and " . $u('/coin/{coingecko_id}') . " (JSON: " . $u('/api/top-holders/{mint}') . ", " . $u('/api/trades/{mint}?min=10') . ")\n- Token profile: " . $u('/coin/{coingecko_id}') . "\n- NFT collection: " . $u('/nft/{coingecko_id}') . "\n- [Treasury companies](" . $u('/treasuries') . ")\n- [Daily recap and video](" . $u('/recap') . ")\n- [Daily note](" . $u('/daily') . ")\n- [Embeds and widgets](" . $u('/embed') . ")\n- [Brand kit](" . $u('/brand') . ")\n\n"
            . "## Docs\n- [API, MCP and embeds](" . $u('/docs') . ")\n- [OpenAPI spec](" . $u('/openapi.json') . ")\n- [Methodology](" . $u('/methodology') . ")\n\n"
            . "## MCP\n- Endpoint (Streamable HTTP): " . $u('/mcp') . "\n- Claude Code: claude mcp add --transport http aftermint " . $u('/mcp') . "\n- Tools: survival_summary, launchpad_stats, survival_odds, check_token, check_wallet, daily_note, live_launches, census_tokens, sector_rotation, season_index, dex_share, volume_check, supply_overhang, nft_market, treasury_companies, market_recap, token_profile, nft_collection, stablecoins_on_solana, liquid_staking, perps_funding, sol_markets, sol_dominance, trending_study, new_listings, holder_concentration, weekly_report, screen_tokens, compare_tokens, risk_beta, drawdowns, holder_growth, top_holders, latest_trades, rwa_on_solana, chains_compare, narratives, market_mood, sol_today, correlation_matrix, treasury_league, sector_deep_dive, token_report, glossary, x_thread, statements, reclaimable_rent, why_it_moved, what_changed, creator_check, survivor_holders, list_launchpads\n\n"
            . "## JSON endpoints\n- [Survival summary](" . $u('/api/summary?range=day') . ")\n- [Launchpads](" . $u('/api/launchpads') . ")\n- [Pump.fun stats](" . $u('/api/launchpad/pump-fun') . ")\n- [Survival odds](" . $u('/api/odds?launchpad=pump-fun&age=600') . ")\n- [Today\'s note](" . $u('/api/daily') . ")\n- [Live board](" . $u('/api/trenches') . ")\n- Token check: " . $u('/api/token/{address}') . "\n- Wallet check: " . $u('/api/wallet/{address}') . "\n- Day CSV: " . $u('/api/census.csv?date=YYYY-MM-DD') . "\n- [Sector rotation](" . $u('/api/sectors') . ")\n- [Treasury companies](" . $u('/api/treasuries') . ")\n- [Daily recap](" . $u('/api/recap') . ")\n- [Real liquidity day 3, 7, 30](" . $u('/api/liquidity') . ")\n\n"
            . "## Rules\n- Odds are census base rates, not predictions.\n- Credit: Data provided by Coingecko, analysis by Aftermint.\n";
    }

    public static function themes()
    {
        $b = self::boardOrWarmup('themes', 'Themes');
        if (!$b) {
            return;
        }
        $rows = array();
        foreach (array('day', 'week', 'all') as $rk) {
            $rows[$rk] = self::viewPayload($b['ranges'][$rk], 'themes');
        }
        View::page('themes', array('board' => $b, 'payload' => array('ranges' => $rows, 'view' => 'themes', 'picker' => self::pickerOptions($b, false))), array(
            'title' => 'Which Solana memecoin themes survive longest | Aftermint',
            'description' => 'AI, dogs, cats, frogs, politics and more: share of Solana launchpad launches by theme and how long each theme keeps trading. Built on Coingecko onchain data.',
            'page' => 'themes',
        ));
    }

    public static function tokenIndex()
    {
        $b = Stats::board();
        View::page('token_index', array('board' => $b), array(
            'title' => 'Solana token survival check | Aftermint',
            'description' => 'Paste any Solana token address to see if it still trades, how long it has lasted, and its odds of lasting another week compared with every token from the same launchpad.',
            'page' => 'token',
        ));
    }

    public static function token($addr)
    {
        if (!am_is_solana_address($addr)) {
            return View::page('token_index', array('board' => Stats::board(), 'error' => 'That is not a valid Solana address. Addresses are 32 to 44 characters of letters and numbers.', 'value' => $addr), array(
                'title' => 'Solana token survival check | Aftermint', 'noindex' => true, 'page' => 'token',
            ));
        }
        View::page('token', array('addr' => $addr), array(
            'title' => 'Token survival check ' . am_short_addr($addr, 4, 4) . ' | Aftermint',
            'description' => 'Survival report for Solana token ' . $addr . ': trading status, lifespan, odds of lasting another week, holders and security flags.',
            'noindex' => true,
            'page' => 'token',
        ));
    }

    public static function walletIndex()
    {
        View::page('wallet', array('addr' => null), array(
            'title' => 'Solana wallet graveyard check | Aftermint',
            'description' => 'Connect a Solana wallet or paste an address to see how many of the tokens you traded are still alive, what the dead ones cost you, and how much SOL rent you can reclaim.',
            'page' => 'wallet',
        ));
    }

    public static function wallet($addr)
    {
        if (!am_is_solana_address($addr)) {
            return View::page('wallet', array('addr' => null, 'error' => 'That is not a valid Solana address. Addresses are 32 to 44 characters of letters and numbers.'), array(
                'title' => 'Solana wallet graveyard check | Aftermint', 'noindex' => true, 'page' => 'wallet',
            ));
        }
        View::page('wallet', array('addr' => $addr), array(
            'title' => 'Wallet graveyard ' . am_short_addr($addr, 4, 4) . ' | Aftermint',
            'description' => 'How many tokens this Solana wallet traded are still alive, and what the dead ones cost.',
            'noindex' => true,
            'page' => 'wallet',
        ));
    }

    public static function addressType($q)
    {
        if (!am_is_solana_address($q)) {
            return 'invalid';
        }
        $st = Db::pdo()->prepare('SELECT 1 FROM tokens WHERE address = ?');
        $st->execute(array($q));
        if ($st->fetchColumn()) {
            return 'token';
        }
        $cached = Cache::get('addrtype_' . $q, 86400);
        if ($cached) {
            return $cached;
        }
        $r = CoinGecko::instance()->many(array('t' => array('/onchain/networks/solana/tokens/' . $q, array())), 1);
        $type = $r['t']['ok'] ? 'token' : ($r['t']['status'] === 404 ? 'wallet' : 'token');
        if ($r['t']['ok'] || $r['t']['status'] === 404) {
            Cache::put('addrtype_' . $q, $type);
        }
        return $type;
    }

    public static function check($q)
    {
        $q = trim($q);
        if ($q !== '' && !am_is_solana_address($q)) {
            $r = Search::query($q);
            if (!empty($r['results'])) {
                header('Location: ' . am_url($r['results'][0]['url']), true, 302);
                return null;
            }
        }
        $type = self::addressType($q);
        if ($type === 'invalid') {
            return View::page('token_index', array('board' => Stats::board(), 'error' => 'That is not a valid Solana address. Addresses are 32 to 44 characters of letters and numbers.', 'value' => $q), array(
                'title' => 'Solana token survival check | Aftermint', 'noindex' => true, 'page' => 'token',
            ));
        }
        Router::redirect('/' . $type . '/' . $q);
    }

    public static function embed()
    {
        $b = Stats::board();
        View::page('embed', array('board' => $b), array(
            'title' => 'Embed live Solana launch survival widgets | Aftermint',
            'description' => 'Drop-in widgets for newsletters and blogs: launchpad half-life cards and token survival cards that stay current after you publish.',
            'page' => 'embed',
        ));
    }

    public static function methodology()
    {
        $b = Stats::board();
        $runs = array();
        try {
            $runs = Db::pdo()->query('SELECT started_ts, finished_ts, calls, slices, rechecks FROM runs ORDER BY id DESC LIMIT 1')->fetch();
        } catch (Throwable $ex) {
            $runs = array();
        }
        View::page('methodology', array('board' => $b, 'lastRun' => $runs), array(
            'title' => 'Methodology: how Aftermint measures Solana token survival',
            'description' => 'Definitions, sampling, Coingecko endpoints, limits and the open CSV export behind every Aftermint number.',
            'jsonld' => ($b && empty($b['empty'])) ? self::datasetLd($b) : null,
            'page' => 'methodology',
        ));
    }

    public static function widget($type, $id)
    {
        $theme = isset($_GET['theme']) && $_GET['theme'] === 'dark' ? 'dark' : 'light';
        $b = Stats::board();
        if ($type === 'launchpad' || $type === 'census') {
            $lpId = $type === 'launchpad' ? Launchpads::bySlug($id) : 0;
            if ($type === 'launchpad' && !$lpId) {
                http_response_code(404);
                echo 'Unknown launchpad';
                return;
            }
            View::widget('widget_launchpad', array('board' => $b, 'lpId' => $lpId, 'theme' => $theme), 'Aftermint survival card');
            return;
        }
        $wmap = array(
            'season' => array('widget_season', function () { Sectors::data(); return Season::data(); }, 'Aftermint Solana Season Index'),
            'sectors' => array('widget_sectors', function () { return Sectors::data(); }, 'Aftermint Solana sectors'),
            'stablecoins' => array('widget_stables', function () { return Stables::data(); }, 'Aftermint stablecoins on Solana'),
            'treasury' => array('widget_treasury', function () { return Treasury::data(); }, 'Aftermint SOL treasury companies'),
            'heatmap' => array('widget_heatmap', function () { Sectors::data(); return Research::heatmap(); }, 'Aftermint Solana heatmap'),
            'statement' => array('widget_statement', function () {
                $tp = isset($_GET['topic']) && isset(Statements::topics()[$_GET['topic']]) ? $_GET['topic'] : 'mix';
                $l = Statements::listing($tp);
                shuffle($l);
                return $l;
            }, 'Aftermint: Solana in one true sentence'),
        );
        if (isset($wmap[$type])) {
            $d = null;
            try {
                $d = call_user_func($wmap[$type][1]);
            } catch (Throwable $ex) {
                $d = null;
            }
            View::widget($wmap[$type][0], array('d' => $d, 'theme' => $theme), $wmap[$type][2]);
            return;
        }
        if ($type === 'curve') {
            $lpId = $id === 'all' || $id === '' ? 0 : Launchpads::bySlug($id);
            $range = isset($_GET['range']) && in_array($_GET['range'], array('day', 'week', 'all'), true) ? $_GET['range'] : 'week';
            View::widget('widget_curve', array('board' => $b, 'lpId' => $lpId, 'range' => $range, 'theme' => $theme), 'Aftermint survival curve');
            return;
        }
        if ($type === 'chart' && am_is_solana_address($id)) {
            $data = null;
            try {
                $data = TokenCheck::run($id);
            } catch (Throwable $ex) {
                $data = array('error' => 'upstream', 'message' => 'Coingecko did not answer in time.');
            }
            View::widget('widget_chart', array('t' => $data, 'metric' => isset($_GET['metric']) ? $_GET['metric'] : 'mc', 'theme' => $theme), 'Aftermint live chart');
            return;
        }
        if ($type === 'token' && am_is_solana_address($id)) {
            $data = null;
            try {
                $data = TokenCheck::run($id);
            } catch (Throwable $ex) {
                $data = array('error' => 'upstream', 'message' => 'Coingecko did not answer in time.');
            }
            View::widget('widget_token', array('t' => $data, 'theme' => $theme), 'Aftermint token card');
            return;
        }
        http_response_code(404);
        echo 'Unknown widget';
    }

    public static function rwa()
    {
        self::marketPage('rwa', array('Explore', 'rwa'), array(
            'title' => 'Real-world assets on Solana: tokenized stocks, treasuries, gold | Aftermint',
            'description' => 'How much of every tokenized real-world asset lives on Solana: stocks, treasury funds, gold and credit, by asset type and token, against the whole RWA market. Built on Coingecko data.',
            'page' => 'rwa',
        ));
    }

    public static function chains()
    {
        self::marketPage('chains', array('Explore', 'chains'), array(
            'title' => 'Solana against other chains: DEX volume, trades and base chain coins | Aftermint',
            'description' => 'DEX volume, trades, trade size and new pools in the busiest pools of Solana, Ethereum, Base, BNB Chain, Arbitrum and Sui, and SOL against other base chain coins. Built on Coingecko onchain data.',
            'page' => 'chains',
        ));
    }

    public static function narratives()
    {
        self::marketPage('narratives', array('Explore', 'narratives'), array(
            'title' => 'Crypto narratives map: every Coingecko category by size and 24 hour move | Aftermint',
            'description' => 'Every crypto narrative with $50M or more of market cap as a map: where the money is, what moved today, what trades hottest for its size, and the Solana narratives. Built on Coingecko data.',
            'page' => 'narratives',
        ));
    }

    public static function mood()
    {
        self::marketPage('mood', function () { Sectors::data(); return Explore::mood(); }, array(
            'title' => 'Solana market mood: a 0 to 100 reading you can check | Aftermint',
            'description' => 'A transparent fear and greed reading for the Solana market from five published inputs: SOL trend, breadth, tokens up today, leverage and launch activity. Built on Coingecko data.',
            'page' => 'mood',
        ));
    }

    public static function today()
    {
        self::marketPage('today', function () { Sectors::data(); return Explore::today(); }, array(
            'title' => 'What moved SOL today: market part and SOL\'s own move | Aftermint',
            'description' => 'SOL\'s last 24 hours taken apart: the move bitcoin explains through beta, SOL\'s own move, Solana sectors and the biggest movers. Built on Coingecko data.',
            'page' => 'today',
        ));
    }

    public static function correlations()
    {
        self::marketPage('correlations', function () { Sectors::data(); return Explore::correlations(); }, array(
            'title' => 'Solana token correlation matrix with BTC, ETH and SOL | Aftermint',
            'description' => 'Which of the 15 largest Solana tokens move together and which move apart, next to bitcoin, ether and SOL, from 4-hour prices over 7 days. Built on Coingecko data.',
            'page' => 'correlations',
        ));
    }

    public static function treasuryLeague()
    {
        self::marketPage('treasury_league', array('Explore', 'treasuryLeague'), array(
            'title' => 'Treasury league: SOL, bitcoin and ether treasury companies compared | Aftermint',
            'description' => 'Public companies holding SOL, bitcoin and ether side by side: value held, share of supply, average cost, profit or loss and how many are under water. Built on Coingecko data.',
            'page' => 'treasury_league',
        ));
    }

    public static function glossary()
    {
        View::page('glossary', array('data' => Explore::glossary()), array(
            'title' => 'Glossary: every Solana and crypto market term on Aftermint, in plain words',
            'description' => 'Half-life, bonding curve, graduation, FDV, beta, correlation, open interest, funding, mNAV, RWA and every short form used on Aftermint, explained in plain words.',
            'page' => 'glossary',
        ));
    }

    public static function sector($key)
    {
        $key = strtolower(preg_replace('/[^a-z]/i', '', (string) $key));
        $d = null;
        try {
            Sectors::data();
            $d = Explore::sector($key);
        } catch (Throwable $ex) {
            am_rethrow_busy($ex);
            am_log('sector page: ' . $ex->getMessage());
        }
        if (!$d) {
            $s = Sectors::cached();
            if ($s && !isset($s['sectors'][$key])) {
                return View::notFound('sector');
            }
            return View::page('market_wait', array('what' => 'sectors'), array('title' => 'Sector | Aftermint', 'noindex' => true, 'page' => 'sector'));
        }
        View::page('sector', array('data' => $d), array(
            'title' => $d['meta']['name'] . ' on Solana: every token, returns, beta and holders | Aftermint',
            'description' => 'Every Solana-native ' . $d['meta']['name'] . ' token: market cap, 24 hour, 7 and 30 day returns against SOL, beta, distance from the high, float and holder concentration. Built on Coingecko data.',
            'page' => 'sector',
            'path' => '/sector/' . $key,
        ));
    }

    public static function report($id)
    {
        $md = false;
        if (substr($id, -3) === '.md') {
            $md = true;
            $id = substr($id, 0, -3);
        }
        if (!CoinIndex::validId($id)) {
            return View::notFound('token');
        }
        @set_time_limit(90);
        $r = null;
        try {
            Sectors::cached() ?: Sectors::data();
            $r = Explore::report($id);
        } catch (Throwable $ex) {
            am_rethrow_busy($ex);
            am_log('report ' . $id . ': ' . $ex->getMessage());
            // Coingecko failed: that is not proof the token does not exist.
            http_response_code(502);
            return View::page('error', array('message' => 'Coingecko did not answer in time. Try again in a minute.'), array('title' => 'Try again | Aftermint', 'description' => 'Try again.', 'noindex' => true));
        }
        if (!$r || !empty($r['missing'])) {
            http_response_code(404);
            return View::page('error', array('message' => 'Coingecko has no token with that id. Check the link, or pick a token from the screener.'), array('title' => 'Not found | Aftermint', 'description' => 'Not found.', 'noindex' => true));
        }
        if ($md) {
            header('Content-Type: text/markdown; charset=utf-8');
            header('Access-Control-Allow-Origin: *');
            echo Explore::reportMarkdown($r);
            return null;
        }
        $c = $r['coin'];
        View::page('report', array('data' => $r), array(
            'title' => $c['name'] . ' (' . $c['symbol'] . ') research note: price, risk, supply, holders | Aftermint',
            'description' => 'An automatic research note on ' . $c['name'] . ': price and trend, performance against SOL, beta, supply overhang, holder concentration, liquidity and leverage, from Coingecko data.',
            'page' => 'report',
            'path' => '/report/' . $c['id'],
            'og_type' => 'article',
        ));
    }

    /** Full-screen dashboard: slides built only from cached datasets, so it loads fast and never waits on the API. */
    public static function tv()
    {
        $read = function ($k) {
            $d = Cache::read($k);
            return $d ? $d['v'] : null;
        };
        $up = function ($x) { return $x === null ? '' : ($x >= 0 ? 'up' : 'down'); };
        $slides = array();
        $safe = function ($f) {
            try {
                return call_user_func($f);
            } catch (Throwable $ex) {
                am_log('tv: ' . $ex->getMessage());
                return null;
            }
        };
        $mood = $safe(function () { return Sectors::cached() ? Explore::mood() : null; });
        if ($mood) {
            $l = array();
            foreach ($mood['parts'] as $p) {
                $l[] = array($p['name'], (string) round($p['value']), $p['value'] >= 55 ? 'up' : ($p['value'] <= 45 ? 'down' : ''));
            }
            $slides[] = array('kicker' => 'Solana market mood, 0 to 100', 'big' => (string) $mood['score'], 'tone' => $mood['score'] >= 55 ? 'up' : ($mood['score'] <= 45 ? 'down' : ''), 'sub' => $mood['label'] . ': the average of five readings you can check.', 'list' => $l);
        }
        $t = $read('today_v1');
        if ($t) {
            $slides[] = array('kicker' => 'SOL in the last 24 hours', 'big' => fmt_chg($t['sol'], 1), 'tone' => $up($t['sol']), 'sub' => 'SOL at $' . number_format((float) $t['sol_price'], 2) . '. Bitcoin explains ' . fmt_chg($t['expected'], 1) . ' of it; SOL\'s own move is ' . fmt_chg($t['own'], 1) . '.',
                'list' => array(array('Bitcoin, 24 hours', fmt_chg($t['btc'], 1), $up($t['btc'])), array('Ether, 24 hours', fmt_chg($t['eth'], 1), $up($t['eth'])), array('Whole crypto market', fmt_chg($t['market'], 1), $up($t['market'])), array('SOL, 7 days', fmt_chg($t['sol_7d'], 1), $up($t['sol_7d']))));
        }
        $b = Stats::board();
        $e = Early::day(gmdate('Y-m-d'));
        if ($b && empty($b['empty'])) {
            $wk = $b['ranges']['week'];
            $l = array(array('Half-life, last 7 days', fmt_hl($wk['all'])), array('Launches measured', fmt_int($b['coverage']['tokens'])));
            if ($e) {
                $l[] = array('Launched so far today', fmt_int($e['n']));
            }
            $slides[] = array('kicker' => 'Solana launchpads', 'big' => fmt_hl($wk['all']), 'tone' => '', 'sub' => 'Half of the tokens launched on Solana launchpads stop trading by this age.', 'list' => $l);
        }
        $s = Sectors::cached();
        if ($s) {
            $season = $safe(function () { return Season::data(); });
            if ($season && $season['windows'][30]) {
                $w = $season['windows'][30];
                $l = array(array('30 days', $w['beat'] . ' of ' . $w['n'] . ' beat SOL'));
                if ($season['windows'][7]) {
                    $l[] = array('7 days', $season['windows'][7]['beat'] . ' of ' . $season['windows'][7]['n'] . ' beat SOL');
                }
                $slides[] = array('kicker' => 'Solana season index, 30 days', 'big' => (string) $w['index'], 'tone' => '', 'sub' => $w['label'] . ': the share of the 50 largest Solana tokens beating SOL.', 'list' => $l);
            }
            $secs = array();
            foreach ($s['sectors'] as $k => $x) {
                if ($k !== 'other' && $x['ret7'] !== null) {
                    $secs[] = $x;
                }
            }
            usort($secs, function ($a, $c) { return $c['ret7'] < $a['ret7'] ? -1 : 1; });
            if ($secs) {
                $l = array();
                foreach (array_slice($secs, 0, 6) as $x) {
                    $l[] = array($x['name'], fmt_chg($x['ret7'], 1), $up($x['ret7']));
                }
                $slides[] = array('kicker' => 'Solana sectors, 7 days', 'big' => $secs[0]['name'], 'tone' => '', 'sub' => 'Led the week at ' . fmt_chg($secs[0]['ret7'], 1) . ', weighted by market cap.', 'list' => $l);
            }
            $g = array_slice($s['movers']['gain24'], 0, 6);
            if ($g) {
                $l = array();
                foreach ($g as $r) {
                    $l[] = array($r['symbol'] . ', ' . fmt_usd($r['mcap']), fmt_chg($r['ch24'] / 100, 1), $up($r['ch24']));
                }
                $slides[] = array('kicker' => 'Top Solana movers, 24 hours', 'big' => $g[0]['symbol'], 'tone' => $up($g[0]['ch24']), 'sub' => fmt_chg($g[0]['ch24'] / 100, 1) . ' in a day, the best of Solana tokens with $5 million or more of market cap.', 'list' => $l);
            }
        }
        $st = $read('stables_v1');
        $rw = $read('rwa_v3');
        $tr = Treasury::cached();
        if ($st || $rw || $tr) {
            $l = array();
            if ($st) {
                $l[] = array('Stablecoins on Solana', fmt_usd($st['total']));
            }
            if ($rw) {
                $l[] = array('Real-world assets on Solana', fmt_usd($rw['total']));
            }
            if ($tr) {
                $l[] = array('SOL held by treasury companies', fmt_usd($tr['total_value']));
            }
            $slides[] = array('kicker' => 'Capital on Solana', 'big' => $st ? fmt_usd($st['total']) : fmt_usd($rw['total']), 'tone' => '', 'sub' => $st ? 'of stablecoins live on Solana, dollars ready to buy.' : 'of real-world assets live on Solana.', 'list' => $l);
        }
        $ch = $read('chains_v1');
        if ($ch) {
            $l = array();
            $solShare = null;
            foreach ($ch['chains'] as $x) {
                $l[] = array($x['name'], fmt_usd($x['vol']));
                if ($x['net'] === 'solana') {
                    $solShare = $x['share'];
                }
            }
            $slides[] = array('kicker' => 'DEX volume by chain, 24 hours', 'big' => fmt_pct($solShare), 'tone' => '', 'sub' => 'Solana\'s share of DEX volume in the 100 busiest pools of ' . count($ch['chains']) . ' chains.', 'list' => array_slice($l, 0, 6));
        }
        $tw = $read('trending_v1');
        if ($tw && !empty($tw['coins'])) {
            $l = array();
            foreach (array_slice($tw['coins'], 0, 6) as $x) {
                $l[] = array($x['symbol'] . ($x['solana'] ? ', on Solana' : ''), fmt_chg($x['ch24'], 1), $up($x['ch24']));
            }
            $slides[] = array('kicker' => 'Trending on Coingecko now', 'big' => $tw['coins'][0]['symbol'], 'tone' => '', 'sub' => 'The most searched coin on Coingecko right now.', 'list' => $l);
        }
        $na = $read('narratives_v2');
        if ($na && $na['rows']) {
            $rows = $na['rows'];
            usort($rows, function ($a, $c) { return $c['ch24'] < $a['ch24'] ? -1 : 1; });
            $l = array();
            foreach (array_slice($rows, 0, 6) as $x) {
                $l[] = array($x['name'], fmt_chg($x['ch24'], 1), $up($x['ch24']));
            }
            $slides[] = array('kicker' => 'Narratives leading today', 'big' => $na['up'] . ' of ' . $na['count'], 'tone' => '', 'sub' => 'crypto narratives are up in the last 24 hours.', 'list' => $l);
        }
        if (!$slides) {
            $slides[] = array('kicker' => 'Aftermint TV', 'big' => 'Warming up', 'tone' => '', 'sub' => 'The datasets are being collected. This screen refreshes on its own.', 'list' => array());
        }
        header('Content-Type: text/html; charset=utf-8');
        header('X-Frame-Options: SAMEORIGIN');
        echo View::render('tv', array('slides' => $slides));
        return null;
    }

    public static function brand()
    {
        View::page('brand', array(), array(
            'title' => 'Aftermint brand: the survival curve mark, colors, type and downloads',
            'description' => 'The Aftermint mark is a survival curve that ends in the one token still trading. Logo files in SVG and PNG, colors, type and how to use them.',
            'page' => 'brand',
            'og_image' => am_abs('/assets/brand/aftermint-og.png'),
        ));
    }

    public static function why()
    {
        $d = null;
        try {
            $d = Why::data();
        } catch (Throwable $ex) {
            am_log('why page: ' . $ex->getMessage());
        }
        View::page('why', array('d' => $d), array(
            'title' => 'Why it moved: the reasons behind the biggest Solana moves today | Aftermint',
            'description' => 'The biggest Solana gainers and losers of the day with the reasons the data shows: market or own move, sector, heavy trading, trending, new listing, all-time high and large onchain trades. No guesses, no model.',
            'page' => 'why',
        ));
    }

    public static function changes()
    {
        $d = null;
        try {
            $d = Changes::data();
        } catch (Throwable $ex) {
            am_log('changes page: ' . $ex->getMessage());
        }
        View::page('changes', array('d' => $d, 'history' => Changes::history(14)), array(
            'title' => 'What changed on Solana today: launches, sectors, stablecoins, leverage | Aftermint',
            'description' => 'Notable changes on Solana against the day before, found by fixed rules: launch half-life and pace, sector share, season, mood, stablecoin pegs, staking, perps, DEX share, wash-like volume and treasury companies.',
            'page' => 'changes',
        ));
    }

    public static function survivors()
    {
        View::page('survivors', array('day' => Survivors::latestDay()), array(
            'title' => 'Survivor holders: wallets behind the Solana launches that lasted | Aftermint',
            'description' => 'Wallets that appear most often among the top 25 holders of the Solana launchpad tokens still trading three days after launch. Pools and program accounts removed.',
            'page' => 'survivors',
        ));
    }

    public static function alerts()
    {
        $c = null;
        try {
            $c = Changes::data();
        } catch (Throwable $ex) {
            $c = null;
        }
        View::page('alerts', array('enabled' => Alerts::enabled(), 'bot' => Alerts::botName(), 'stats' => Alerts::stats(), 'changes' => $c), array(
            'title' => 'Aftermint alerts on Telegram: watch Solana tokens, get the day\'s changes | Aftermint',
            'description' => 'A Telegram bot that watches Solana tokens for you: a message when one stops trading, trades again, graduates, loses its liquidity or moves 50%, and the day\'s biggest changes on Solana.',
            'page' => 'alerts',
        ));
    }

    public static function tour()
    {
        View::page('tour', array('board' => Stats::board()), array(
            'title' => 'Aftermint in 3 minutes: a guided tour | Aftermint',
            'description' => 'A guided tour of Aftermint: the launch census, the live board, a token check with risk and creator, your wallet and Reclaim, the market and why it moved, threads and video, and the open data.',
            'page' => 'tour',
        ));
    }

    /** Aftermint explained for people new to crypto: what it is, what to do here, how it works, the words. */
    public static function howItWorks()
    {
        View::page('how', array('board' => Stats::board()), array(
            'title' => 'How Aftermint works, in plain words | Aftermint',
            'description' => 'Aftermint without jargon: why most new Solana coins die within minutes, what the census shows about coins like the one you look at, where the numbers come from, and the ten words you will see.',
            'page' => 'how',
        ));
    }

    /** Reclaim: close empty token accounts in one transaction, from this page or as a Blink. */
    /** Our own Blink page: one of our Solana Actions shown as a card, run with the visitor's wallet. */
    public static function blink()
    {
        try {
            $a = Solana::blinkAction(isset($_GET['action']) ? (string) $_GET['action'] : '');
        } catch (Throwable $ex) {
            am_rethrow_busy($ex);
            am_log('blink page: ' . $ex->getMessage());
            $a = null;
        }
        if (!$a) {
            View::notFound('Blink');
            return;
        }
        View::page('blink', array('a' => $a), array(
            'title' => $a['meta']['title'] . ' | Aftermint Blink',
            'description' => mb_substr($a['meta']['description'], 0, 300),
            'page' => 'blink',
            'og_image' => $a['meta']['icon'],
            'noindex' => isset($a['mint']),
        ));
    }

    public static function reclaim()
    {
        View::page('reclaim', array('board' => Stats::board()), array(
            'title' => 'Reclaim SOL from empty token accounts | Aftermint',
            'description' => 'Every token you held leaves a token account that locks 0.0008 to 0.002 SOL. Connect a Solana wallet, see how many empty accounts can be closed, and get the rent back, up to ' . Solana::MAX_CLOSE . ' accounts in each transaction you sign. Also a Solana Action and Blink.',
            'page' => 'reclaim',
            'og_image' => am_abs('/assets/img/blink-reclaim.png'),
        ));
    }

    /** Thread studio: a new X thread on every visit and every press of New thread, all from real statements. */
    public static function threads()
    {
        $topics = Statements::topics();
        $topic = isset($_GET['topic']) ? (string) $_GET['topic'] : 'launches';
        $days = array();
        try {
            $days = array_keys(self::dayList(Stats::board()));
        } catch (Throwable $ex) {
            $days = array();
        }
        $date = null;
        if ($topic === 'day') {
            $date = isset($_GET['date']) ? (string) $_GET['date'] : ($days ? end($days) : null);
            if (!$date || !in_array($date, $days, true)) {
                $topic = 'launches';
                $date = null;
            }
        } elseif (!isset($topics[$topic])) {
            $topic = 'launches';
        }
        $v = isset($_GET['v']) ? (int) $_GET['v'] : 0;
        $t = null;
        $list = array();
        try {
            $t = Statements::thread($topic, $v ?: null, $date);
            $list = Statements::listing($topic, $date);
        } catch (Throwable $ex) {
            am_log('threads: ' . $ex->getMessage());
        }
        // A shared version keeps its own address; a fresh visit is a new version and is not indexed separately.
        View::page('threads', array('topics' => $topics, 'topic' => $topic, 'date' => $date, 'days' => $days, 't' => $t, 'list' => $list), array(
            'title' => 'Thread studio: a ready-to-post X thread on Solana, new every time | Aftermint',
            'description' => 'Ready-to-post X threads on Solana launches, the market, sectors, onchain data and treasury companies, written from live Coingecko numbers. Every refresh is a new version; every post links to its source.',
            'page' => 'threads',
            'path' => '/threads' . ($topic !== 'launches' ? '?topic=' . $topic . ($date ? '&date=' . $date : '') : ''),
        ));
    }

    /**
     * Every dataset behind the site: what it is, the Coingecko endpoints it reads, how often it refreshes and when it
     * last did. [name, what, page, api, cache key, refresh seconds, endpoints].
     */
    public static function datasets()
    {
        return array(
            array('Launch census', 'Every Solana launchpad token, measured 72 hours after launch', '/survival', '/api/board', 'board', 900, array('/onchain/pools/megafilter', '/onchain/networks/solana/tokens/multi')),
            array('Early read', 'Every 15 minute launch window, read about two hours after it closes', '/daily', '/api/daily', 'early_days', 900, array('/onchain/pools/megafilter', '/onchain/networks/solana/tokens/multi')),
            array('Live board', 'New, almost graduated and just graduated tokens', '/live', '/api/trenches', 'tr_new', 15, array('/onchain/pools/megafilter', '/onchain/networks/solana/tokens/multi')),
            array('Daily recap', 'SOL, movers, volume, launches, graduations, treasuries', '/recap', '/api/recap', 'recap_v3', 600, array('/coins/markets', '/simple/price', '/onchain/networks/solana/trending_pools')),
            array('Sectors', 'Every Solana-native token by sector, with share history', '/sectors', '/api/sectors', 'sectors_v1', 21600, array('/coins/list', '/coins/markets', '/coins/{id}')),
            array('Season index', 'How many of the top 50 Solana tokens beat SOL', '/season', '/api/season', 'season_v1', 21600, array('/coins/markets')),
            array('Supply overhang', 'Market cap against fully diluted value', '/supply', '/api/supply', 'supply_v1', 21600, array('/coins/markets')),
            array('DEX pools', 'The 200 busiest Solana pools, DEX share and wash signals', '/dexes', '/api/dexes', 'pools_v1', 1200, array('/onchain/networks/solana/pools')),
            array('Stablecoins', 'Supply of each stablecoin on Solana, read from the mint', '/stablecoins', '/api/stablecoins', 'stables_v1', 3600, array('/coins/markets', '/onchain/networks/solana/tokens/multi')),
            array('Real-world assets', 'Tokenized stocks, treasury funds, gold and credit on Solana', '/rwa', '/api/rwa', 'rwa_v3', 10800, array('/coins/markets', '/onchain/networks/solana/tokens/multi')),
            array('Liquid staking', 'SOL held by each liquid staking token, implied yield', '/staking', '/api/staking', 'staking_v1', 3600, array('/coins/markets')),
            array('Holder concentration', 'Top 10 wallet share of the 40 largest Solana tokens', '/holders', '/api/holders', 'holders_v1', 43200, array('/onchain/networks/solana/tokens/{address}/info')),
            array('Holder growth', 'Holders against price over 30 days', '/holder-growth', '/api/holder-growth', 'holdergrowth_v1', 43200, array('/onchain/networks/solana/tokens/{address}/holders_chart')),
            array('Chains', 'DEX volume in the 100 busiest pools of six chains', '/chains', '/api/chains', 'chains_v1', 3600, array('/onchain/networks/{network}/pools', '/coins/markets')),
            array('Narratives', 'Every Coingecko category, market cap and 24 hour move', '/narratives', '/api/narratives', 'narratives_v2', 3600, array('/coins/categories')),
            array('What moved SOL today', 'SOL against the market, with its own part split out', '/today', '/api/today', 'today_v1', 900, array('/global', '/coins/markets', '/coins/{id}/market_chart')),
            array('Dominance', 'SOL share of crypto, SOL/BTC and SOL/ETH', '/dominance', '/api/dominance', 'dominance_v1', 10800, array('/global', '/global/market_cap_chart', '/coins/{id}/market_chart')),
            array('Trending', 'Coins trending on Coingecko and how they did after', '/trending', '/api/trending', 'trending_v1', 900, array('/search/trending', '/simple/price')),
            array('New listings', 'Fresh Coingecko listings and their price since', '/listings', '/api/listings', 'listings_v1', 10800, array('/coins/list/new', '/coins/markets')),
            array('Treasury companies', 'Public companies holding SOL, cost basis and stress', '/treasuries', '/api/treasuries', 'treasury_v1', 43200, array('/companies/public_treasury/solana', '/public_treasury/{entity}', '/public_treasury/{entity}/transaction_history', '/entities/list', '/coins/solana/market_chart')),
            array('Treasury league', 'SOL, bitcoin and ether treasury companies compared', '/treasury-league', '/api/treasury-league', 'tleague_v1', 21600, array('/companies/public_treasury/{coin}')),
            array('Perps', 'Open interest and funding on SOL and Solana tokens', '/perps', '/api/perps', 'perps_v1', 1800, array('/derivatives/exchanges/{id}')),
            array('Where SOL trades', 'Every SOL market, order book depth and spreads', '/sol-markets', '/api/sol-markets', 'solmarkets_v1', 1800, array('/coins/solana/tickers')),
            array('NFTs', 'Top Solana NFT collections, floors and volume', '/nfts', '/api/nfts', 'nfts_v1', 3600, array('/nfts/markets', '/nfts/{id}')),
            array('Statements', 'Every true sentence the site can post, from the datasets above', '/threads', '/api/statements', 'stmt_bank_v1', 120, array()),
        );
    }

    public static function data()
    {
        $b = Stats::board();
        $days = array();
        try {
            $days = self::dayList($b);
        } catch (Throwable $ex) {
            $days = array();
        }
        $rows = array();
        foreach (self::datasets() as $d) {
            $c = Cache::read($d[4]);
            $at = $c ? (int) $c['t'] : null;
            if ($c && is_array($c['v']) && isset($c['v']['updated'])) {
                $at = (int) $c['v']['updated'];
            } elseif ($c && is_array($c['v']) && isset($c['v']['generated'])) {
                $at = (int) $c['v']['generated'];
            }
            if ($d[4] === 'board') {
                $run = (int) Db::meta('last_run_ts', 0);
                $at = $run > 0 ? $run : $at;
            }
            $rows[] = array('name' => $d[0], 'what' => $d[1], 'page' => $d[2], 'api' => $d[3], 'every' => $d[5], 'endpoints' => $d[6], 'at' => $at);
        }
        View::page('data', array('board' => $b, 'days' => $days, 'rows' => $rows, 'tools' => count(Tools::catalog())), array(
            'title' => 'Aftermint data: every dataset, its Coingecko source and freshness, free API, MCP and CSV',
            'description' => 'The data behind Aftermint: ' . count($rows) . ' datasets built from the Coingecko API, when each last refreshed, the endpoints it reads, plus a free JSON API, an MCP server and a CSV of every census token per launch day.',
            'page' => 'data',
        ));
    }

    public static function sitemap()
    {
        header('Content-Type: application/xml; charset=utf-8');
        $urls = array('/', '/survival', '/live', '/launchpads', '/daily', '/sectors', '/season', '/dexes', '/volume', '/supply', '/nfts', '/treasuries', '/recap', '/stablecoins', '/staking', '/perps', '/sol-markets', '/dominance', '/trending', '/listings', '/holders', '/weekly', '/stories', '/story/first-hour', '/story/underwater', '/story/dollars', '/story/listing-hangover', '/heatmap', '/screener', '/compare', '/risk', '/drawdowns', '/holder-growth', '/watchlist', '/rwa', '/chains', '/narratives', '/mood', '/today', '/correlations', '/treasury-league', '/glossary', '/tv', '/brand', '/threads', '/threads?topic=market', '/threads?topic=sectors', '/threads?topic=onchain', '/threads?topic=capital', '/threads?topic=mix', '/datasets', '/reclaim', '/why', '/changes', '/survivors', '/alerts', '/tour', '/how-it-works', '/themes', '/token', '/wallet', '/embed', '/docs', '/methodology');
        foreach (Launchpads::all() as $lp) {
            $urls[] = '/launchpad/' . $lp['slug'];
        }
        foreach (array('defi', 'memes', 'infra', 'gaming', 'depin', 'rwa', 'payments', 'ai') as $k) {
            $urls[] = '/sector/' . $k;
        }
        $sx = Sectors::cached();
        if ($sx) {
            $rows = $sx['rows'];
            usort($rows, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
            foreach (array_slice($rows, 0, 60) as $r) {
                $urls[] = '/report/' . $r['id'];
            }
        }
        foreach (self::dayList(Stats::board()) as $d => $v) {
            $urls[] = '/daily/' . $d;
        }
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo '  <url><loc>' . e(am_abs($u)) . '</loc><changefreq>hourly</changefreq></url>' . "\n";
        }
        echo '</urlset>' . "\n";
    }
}
