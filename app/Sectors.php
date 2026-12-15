<?php

/**
 * Narrative rotation tracker: which Solana sectors (AI, DePIN, payments, RWA, memes, ...) are taking share of
 * Solana token market cap, day on day and week on week.
 *
 * Universe: coins in Coingecko's "Solana Ecosystem" category whose home chain is Solana (first platform listed by
 * /coins/list is solana), at least $1M market cap. SOL itself, stablecoins, liquid staking tokens and wrapped
 * tokens are left out, so the shares describe tokens built on Solana, not the chain or parked dollars.
 * Sector: from each coin's Coingecko categories (/coins/{id}), first match in a fixed priority order.
 * Past shares: market cap N days ago estimated as market cap / (1 + price change over N days). A coin without a
 * price N days ago did not trade then and counts as zero. Snapshots of the real shares are stored daily.
 */
class Sectors
{
    const TTL = 21600;          // rebuild every 6 hours
    const META_TTL = 604800;    // a coin's categories are re-read weekly
    const MIN_MCAP = 1000000;

    /** Priority order: a coin goes to the first sector whose pattern matches one of its categories. */
    public static function defs()
    {
        return array(
            'payments' => array('name' => 'Payments', 'color' => 'var(--s6)', 're' => '/Payment/i'),
            'depin' => array('name' => 'DePIN', 'color' => 'var(--s3)', 're' => '/DePIN|Internet of Things/i'),
            'ai' => array('name' => 'AI', 'color' => 'var(--s1)', 're' => '/\bAI\b|Artificial Intelligence/i'),
            'rwa' => array('name' => 'RWA and tokenized assets', 'color' => 'var(--s2)', 're' => '/Real World Assets|Tokeni[sz]ed/i'),
            'gaming' => array('name' => 'Gaming and NFTs', 'color' => 'var(--s8)', 're' => '/Gaming|GameFi|Gambling|Metaverse|Play To Earn|NFT/i'),
            'memes' => array('name' => 'Memes', 'color' => 'var(--s5)', 're' => '/Meme|Dog-Themed|Cat-Themed|Frog-Themed|Pump\.fun Ecosystem/i'),
            'infra' => array('name' => 'Infrastructure', 'color' => 'var(--s4)', 're' => '/Infrastructure|Oracle|Interoperability|Cross-chain|Bridge|Wallets?\b|Zero Knowledge|Storage|Privacy|Layer 2/i'),
            'defi' => array('name' => 'DeFi', 'color' => 'var(--s7)', 're' => '/DeFi|Decentralized Exchange|Lending|Yield|Perpetuals|Derivatives|Launchpad|Liquid Staking Governance|Automated Market Maker/i'),
            'other' => array('name' => 'Other', 'color' => 'var(--dead)', 're' => ''),
        );
    }

    const EXCLUDE = '/Stablecoin|Liquid Staking Tokens|Liquid Staked|Liquid Restaking Tokens|Wrapped-Tokens|Bridged|Tokenized BTC|LP Tokens/i';

    /** The last build, or null when there is none yet. */
    public static function cached()
    {
        $d = Cache::read('sectors_v1');
        return $d ? $d['v'] : null;
    }

    public static function stale()
    {
        $d = Cache::read('sectors_v1');
        return !$d || (time() - $d['t']) > self::TTL;
    }

    /** Cached data; rebuilds when stale. On the web the first build reads at most $webDetails coin pages. */
    public static function data($force = false)
    {
        if (!$force && !self::stale()) {
            return self::cached();
        }
        $c = Cache::read('sectors_v1');
        if (!$force && PHP_SAPI !== 'cli' && $c && time() - $c['t'] < 86400) {
            return $c['v'];
        }
        $lock = @fopen(Cache::file('sectors.lock'), 'c');
        if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) {
            return self::cached(); // another request is building it
        }
        try {
            $data = self::build(PHP_SAPI === 'cli' ? 2000 : 120);
            Cache::put('sectors_v1', $data);
            return $data;
        } catch (Throwable $ex) {
            $old = self::cached();
            if ($old) {
                $old['_stale'] = true;
                return $old;
            }
            throw $ex;
        } finally {
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

    private static function build($maxDetails)
    {
        $cg = CoinGecko::instance();
        $oldTimeout = $cg->timeout;
        $cg->timeout = max($cg->timeout, 40);

        // 1. Home chain of every coin (one call, cached a day).
        $home = Cache::get('coin_home_v1', 86400);
        if (!is_array($home)) {
            $list = $cg->get('/coins/list', array('include_platform' => 'true'), 0);
            $home = array();
            foreach ($list as $c) {
                $p = isset($c['platforms']) && is_array($c['platforms']) ? array_keys(array_filter($c['platforms'])) : array();
                if ($p && $p[0] === 'solana') {
                    $home[$c['id']] = 1;
                }
            }
            Cache::put('coin_home_v1', $home);
        }

        // 2. The Solana Ecosystem category, four pages by market cap, with price change over 1, 7, 14 and 30 days.
        $reqs = array();
        for ($p = 1; $p <= 4; $p++) {
            // Pages 1 and 2 also carry the 7 day sparkline, used by the season index chart.
            $reqs['p' . $p] = array('/coins/markets', array('vs_currency' => 'usd', 'category' => 'solana-ecosystem', 'order' => 'market_cap_desc',
                'per_page' => 250, 'page' => $p, 'price_change_percentage' => '24h,7d,14d,30d,200d', 'sparkline' => $p <= 2 ? 'true' : 'false'));
        }
        // Bitcoin and ether sparklines from the same moment, so correlations against them line up hour for hour.
        $reqs['majors'] = array('/coins/markets', array('vs_currency' => 'usd', 'ids' => 'bitcoin,ethereum', 'sparkline' => 'true'));
        $res = $cg->many($reqs, 5);
        $majors = array();
        if (!empty($res['majors']['ok'])) {
            foreach ($res['majors']['data'] as $c) {
                $majors[$c['id']] = self::spark($c);
            }
        }
        unset($res['majors']);
        $coins = array();
        $sol = null;
        foreach ($res as $pk => $r) {
            if (!$r['ok']) {
                if ($pk === 'p1') {
                    throw new ApiError('Coingecko markets failed: ' . $r['error'], $r['status']);
                }
                continue;
            }
            foreach ($r['data'] as $c) {
                if ($c['id'] === 'solana') {
                    $sol = $c;
                    continue;
                }
                if (!isset($home[$c['id']]) || (float) $c['market_cap'] < self::MIN_MCAP) {
                    continue;
                }
                $coins[$c['id']] = $c;
            }
        }

        // 3. Categories of each coin, cached a week; new coins read in parallel.
        $meta = Cache::get('coin_meta_v1', 365 * 86400);
        if (!is_array($meta)) {
            $meta = array();
        }
        $need = array();
        foreach ($coins as $id => $c) {
            if (!isset($meta[$id]) || time() - $meta[$id]['t'] > self::META_TTL) {
                $need[$id] = array('/coins/' . $id, array('localization' => 'false', 'tickers' => 'false', 'market_data' => 'false',
                    'community_data' => 'false', 'developer_data' => 'false', 'sparkline' => 'false'));
            }
        }
        // Biggest coins first, so a capped web build classifies what matters.
        $need = array_slice($need, 0, $maxDetails, true);
        if ($need) {
            foreach ($cg->many($need, 8) as $id => $r) {
                if ($r['ok']) {
                    $meta[$id] = array('t' => time(), 'c' => isset($r['data']['categories']) ? array_values(array_filter($r['data']['categories'])) : array());
                }
            }
            Cache::put('coin_meta_v1', $meta);
        }
        $cg->timeout = $oldTimeout;

        // 4. Assign sectors and add up.
        $defs = self::defs();
        $pts = array('d30' => 'price_change_percentage_30d_in_currency', 'd14' => 'price_change_percentage_14d_in_currency',
            'd7' => 'price_change_percentage_7d_in_currency', 'd1' => 'price_change_percentage_24h_in_currency');
        $sec = array();
        foreach ($defs as $k => $d) {
            $sec[$k] = array('key' => $k, 'name' => $d['name'], 'color' => $d['color'], 'coins' => 0, 'mcap' => 0.0, 'vol' => 0.0,
                'then' => array('d30' => 0.0, 'd14' => 0.0, 'd7' => 0.0, 'd1' => 0.0), 'top' => array());
        }
        $total = array('now' => 0.0, 'vol' => 0.0, 'd30' => 0.0, 'd14' => 0.0, 'd7' => 0.0, 'd1' => 0.0);
        $excluded = 0;
        $unclassified = 0;
        $rows = array();
        foreach ($coins as $id => $c) {
            if (!isset($meta[$id])) {
                $unclassified++;
                continue;
            }
            $cats = $meta[$id]['c'];
            $catStr = implode('; ', $cats);
            // Stablecoins, staking and LP receipts, and yield-bearing dollar wrappers (USD in the symbol) are parked money, not a narrative.
            if (preg_match(self::EXCLUDE, $catStr) || preg_match('/USD/i', (string) $c['symbol'])) {
                $excluded++;
                continue;
            }
            $key = 'other';
            foreach ($defs as $k => $d) {
                if ($d['re'] !== '' && preg_match($d['re'], $catStr)) {
                    $key = $k;
                    break;
                }
            }
            $mc = (float) $c['market_cap'];
            $vol = (float) $c['total_volume'];
            $s = &$sec[$key];
            $s['coins']++;
            $s['mcap'] += $mc;
            $s['vol'] += $vol;
            $total['now'] += $mc;
            $total['vol'] += $vol;
            foreach ($pts as $pk => $field) {
                $then = self::then($mc, isset($c[$field]) ? $c[$field] : null);
                $s['then'][$pk] += $then;
                $total[$pk] += $then;
            }
            unset($s);
            $rows[] = array('id' => $id, 'sector' => $key, 'symbol' => strtoupper(Display::safeSymbol((string) $c['symbol'], (string) $c['name'])), 'name' => Display::safeName((string) $c['name']),
                'image' => (string) $c['image'], 'mcap' => $mc, 'vol' => $vol, 'price' => (float) $c['current_price'],
                'ch24' => isset($c['price_change_percentage_24h_in_currency']) ? (float) $c['price_change_percentage_24h_in_currency'] : null,
                'ch7' => isset($c['price_change_percentage_7d_in_currency']) ? (float) $c['price_change_percentage_7d_in_currency'] : null,
                'ch30' => isset($c['price_change_percentage_30d_in_currency']) ? (float) $c['price_change_percentage_30d_in_currency'] : null,
                'ch200' => isset($c['price_change_percentage_200d_in_currency']) ? (float) $c['price_change_percentage_200d_in_currency'] : null,
                'ath_chg' => isset($c['ath_change_percentage']) ? (float) $c['ath_change_percentage'] : null,
                'ath' => isset($c['ath']) ? (float) $c['ath'] : null,
                'ath_date' => !empty($c['ath_date']) ? strtotime($c['ath_date']) : null,
                'circ' => isset($c['circulating_supply']) ? (float) $c['circulating_supply'] : null,
                'total' => isset($c['total_supply']) ? (float) $c['total_supply'] : null,
                'max' => isset($c['max_supply']) ? (float) $c['max_supply'] : null,
                'fdv' => isset($c['fully_diluted_valuation']) ? (float) $c['fully_diluted_valuation'] : null,
                'spark' => self::spark($c));
        }
        if ($total['now'] <= 0) {
            throw new ApiError('No Solana coins classified yet', 0);
        }

        // Top coins per sector, by market cap.
        usort($rows, function ($a, $b) {
            return $b['mcap'] < $a['mcap'] ? -1 : ($b['mcap'] > $a['mcap'] ? 1 : 0);
        });
        foreach ($rows as $r) {
            if (count($sec[$r['sector']]['top']) < 8) {
                $sec[$r['sector']]['top'][] = $r;
            }
        }

        $out = array();
        foreach ($sec as $k => $s) {
            if ($s['coins'] === 0) {
                continue;
            }
            $share = array();
            foreach (array('d30', 'd14', 'd7', 'd1') as $pk) {
                $share[$pk] = $total[$pk] > 0 ? $s['then'][$pk] / $total[$pk] : null;
            }
            $share['now'] = $s['mcap'] / $total['now'];
            $out[$k] = array(
                'key' => $k, 'name' => $s['name'], 'color' => $s['color'], 'coins' => $s['coins'],
                'mcap' => round($s['mcap']), 'vol24' => round($s['vol']),
                'share' => $share,
                'vol_share' => $total['vol'] > 0 ? $s['vol'] / $total['vol'] : null,
                'ret24' => $s['then']['d1'] > 0 ? $s['mcap'] / $s['then']['d1'] - 1 : null,
                'ret7' => $s['then']['d7'] > 0 ? $s['mcap'] / $s['then']['d7'] - 1 : null,
                'ret30' => $s['then']['d30'] > 0 ? $s['mcap'] / $s['then']['d30'] - 1 : null,
                'top' => $s['top'],
            );
        }
        uasort($out, function ($a, $b) {
            return $b['share']['now'] < $a['share']['now'] ? -1 : 1;
        });

        // Movers: coins with $5M+ market cap and $250K+ daily volume.
        $liquid = array_values(array_filter($rows, function ($r) {
            return $r['mcap'] >= 5e6 && $r['vol'] >= 250000 && $r['ch7'] !== null;
        }));
        $by = function ($field, $dir) use ($liquid) {
            $x = array_values(array_filter($liquid, function ($r) use ($field) {
                return $r[$field] !== null;
            }));
            usort($x, function ($a, $b) use ($field, $dir) {
                return ($a[$field] < $b[$field] ? -1 : ($a[$field] > $b[$field] ? 1 : 0)) * $dir;
            });
            return array_slice($x, 0, 6);
        };

        $data = array(
            'updated' => time(),
            'coins' => count($rows),
            'excluded' => $excluded,
            'unclassified' => $unclassified,
            'mcap' => round($total['now']),
            'vol24' => round($total['vol']),
            'ret7' => $total['d7'] > 0 ? $total['now'] / $total['d7'] - 1 : null,
            'ret24' => $total['d1'] > 0 ? $total['now'] / $total['d1'] - 1 : null,
            'sol' => $sol ? array('price' => (float) $sol['current_price'], 'mcap' => (float) $sol['market_cap'],
                'ch24' => isset($sol['price_change_percentage_24h_in_currency']) ? (float) $sol['price_change_percentage_24h_in_currency'] : null,
                'ch7' => isset($sol['price_change_percentage_7d_in_currency']) ? (float) $sol['price_change_percentage_7d_in_currency'] : null,
                'ch30' => isset($sol['price_change_percentage_30d_in_currency']) ? (float) $sol['price_change_percentage_30d_in_currency'] : null,
                'ch200' => isset($sol['price_change_percentage_200d_in_currency']) ? (float) $sol['price_change_percentage_200d_in_currency'] : null,
                'vol' => (float) $sol['total_volume'],
                'spark' => self::spark($sol),
                'image' => (string) $sol['image']) : null,
            'majors' => $majors,
            'rows' => array_map(function ($r) {
                return $r;
            }, $rows),
            'sectors' => $out,
            'movers' => array(
                'gain24' => $by('ch24', -1), 'lose24' => $by('ch24', 1),
                'gain7' => $by('ch7', -1), 'lose7' => $by('ch7', 1),
            ),
        );
        self::snapshot($data);
        return $data;
    }

    /** What pages and the API show: the cached build plus the recorded history and a note written for this host. */
    public static function view()
    {
        $d = self::data();
        if (!$d) {
            return null;
        }
        $d['history'] = self::history();
        $d['note'] = self::note($d);
        return $d;
    }

    /** 7 day hourly sparkline thinned to one point every four hours (42 points), or null. */
    private static function spark($c)
    {
        if (empty($c['sparkline_in_7d']['price']) || !is_array($c['sparkline_in_7d']['price'])) {
            return null;
        }
        $p = array_values($c['sparkline_in_7d']['price']);
        $out = array();
        for ($i = 0; $i < count($p); $i += 4) {
            $out[] = (float) $p[$i];
        }
        $last = (float) end($p);
        if (end($out) !== $last) {
            $out[] = $last;
        }
        return $out;
    }

    /** Market cap N days ago from today's market cap and the price change since then. */
    private static function then($mc, $pct)
    {
        if ($pct === null || !is_numeric($pct) || (float) $pct <= -100) {
            return 0.0; // no price then: the coin was not trading yet
        }
        return $mc / (1 + (float) $pct / 100);
    }

    /** Store today's real shares, so the history is measured, not estimated, from the first day on. */
    private static function snapshot($data)
    {
        try {
            $st = Db::pdo()->prepare('INSERT OR REPLACE INTO sector_snapshots (date, sector, mcap, share, coins) VALUES (?, ?, ?, ?, ?)');
            $date = gmdate('Y-m-d');
            foreach ($data['sectors'] as $k => $s) {
                $st->execute(array($date, $k, $s['mcap'], $s['share']['now'], $s['coins']));
            }
        } catch (Throwable $ex) {
            am_log('sector snapshot failed: ' . $ex->getMessage());
        }
    }

    /** Recorded daily shares: date => sector => share. */
    public static function history()
    {
        $out = array();
        foreach (Db::pdo()->query('SELECT date, sector, share FROM sector_snapshots ORDER BY date')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[$r['date']][$r['sector']] = (float) $r['share'];
        }
        return $out;
    }

    /** Change in share over 7 days, in share units (0.015 is 1.5 points); 0 when there is no week-old share. */
    public static function delta7($s)
    {
        return $s['share']['d7'] === null ? 0 : $s['share']['now'] - $s['share']['d7'];
    }

    /** Share points with one decimal, the same on the cards, in the note and in the thread: "1.5 points". */
    public static function points($x)
    {
        $v = round(abs($x) * 100, 1);
        return $v . ($v == 1 ? ' point' : ' points');
    }

    /**
     * The week's biggest gain and loss of share among the named sectors, from the same build as everything else on the
     * page. "Other" (coins with no sector) is left out, and 'other' says how it moved when it moved more than both.
     */
    public static function weekMovers($d)
    {
        $named = array();
        $other = null;
        foreach ($d['sectors'] as $s) {
            if ($s['key'] === 'other') {
                $other = $s;
            } else {
                $named[] = $s;
            }
        }
        usort($named, function ($a, $b) {
            $x = self::delta7($a);
            $y = self::delta7($b);
            return $y < $x ? -1 : ($y > $x ? 1 : 0);
        });
        $up = $named[0];
        $down = $named[count($named) - 1];
        $od = $other ? self::delta7($other) : null;
        return array('up' => $up, 'down' => $down, 'named' => $named,
            'other' => $other && ($od > self::delta7($up) || $od < self::delta7($down)) ? array('sector' => $other, 'delta' => $od) : null);
    }

    /** The weekly note and its X thread, written from the numbers. */
    public static function note($d)
    {
        $secs = array_values($d['sectors']);
        $mv = self::weekMovers($d);
        $named = $mv['named'];
        $delta = function ($s) {
            return Sectors::delta7($s);
        };
        $up = $mv['up'];
        $down = $mv['down'];
        $pts = function ($x) {
            return Sectors::points($x);
        };
        $pct = function ($x) {
            return fmt_pct($x);
        };
        $chg = function ($x) {
            if ($x === null) {
                return 'unchanged';
            }
            $v = round(abs($x) * 100);
            return ($x >= 0 ? 'up ' : 'down ') . ($v < 1 ? 'less than 1' : $v) . '%';
        };
        $date = gmdate('F j, Y', $d['updated']);
        $p = array();
        $p[] = 'Week to ' . $date . '. ' . $up['name'] . ' took the most share of Solana token market cap: ' . $pct($up['share']['now'])
            . ', ' . ($delta($up) >= 0 ? 'up ' : 'down ') . $pts($delta($up)) . ' from ' . $pct($up['share']['d7']) . ' seven days ago. '
            . $down['name'] . ' gave up the most, ' . $pts($delta($down)) . ' to ' . $pct($down['share']['now']) . '.'
            . ($mv['other'] ? ' Coins with no sector, counted as Other, moved ' . ($mv['other']['delta'] >= 0 ? 'up ' : 'down ') . $pts($mv['other']['delta']) . ' and are left out of these two.' : '');
        $best = null;
        $worst = null;
        foreach ($named as $s) {
            if ($s['ret7'] === null) {
                continue;
            }
            if ($best === null || $s['ret7'] > $best['ret7']) {
                $best = $s;
            }
            if ($worst === null || $s['ret7'] < $worst['ret7']) {
                $worst = $s;
            }
        }
        $p[] = 'Across the ' . fmt_int($d['coins']) . ' tokens tracked, market cap is ' . $chg($d['ret7']) . ' on the week'
            . ($d['sol'] && $d['sol']['ch7'] !== null ? ' while SOL is ' . $chg($d['sol']['ch7'] / 100) : '') . '. '
            . ($best ? 'The strongest sector was ' . $best['name'] . ' (' . $chg($best['ret7']) . ')' : '')
            . ($worst && $worst !== $best ? ', the weakest ' . $worst['name'] . ' (' . $chg($worst['ret7']) . ').' : '.');
        // Attention: the sector trading most relative to its size.
        $hot = null;
        foreach ($named as $s) {
            if ($s['vol_share'] === null || $s['share']['now'] < 0.01) {
                continue;
            }
            $ratio = $s['vol_share'] / max($s['share']['now'], 1e-9);
            if ($hot === null || $ratio > $hot[1]) {
                $hot = array($s, $ratio);
            }
        }
        if ($hot && $hot[1] >= 1.2) {
            $p[] = $hot[0]['name'] . ' drew the most trading for its size: ' . $pct($hot[0]['vol_share']) . ' of the last day\'s volume against '
                . $pct($hot[0]['share']['now']) . ' of market cap.';
        }
        $g = isset($d['movers']['gain7'][0]) ? $d['movers']['gain7'][0] : null;
        $l = isset($d['movers']['lose7'][0]) ? $d['movers']['lose7'][0] : null;
        if ($g && $l) {
            $p[] = 'Biggest mover of the week: ' . $g['symbol'] . ' (' . $d['sectors'][$g['sector']]['name'] . ', ' . $chg($g['ch7'] / 100) . '). '
                . 'Biggest drop: ' . $l['symbol'] . ' (' . $d['sectors'][$l['sector']]['name'] . ', ' . $chg($l['ch7'] / 100) . ').';
        }
        $headline = $up['name'] . ' ' . ($delta($up) >= 0 ? 'gains' : 'holds') . ' share, ' . $down['name'] . ' loses ground';

        $link = am_abs('/sectors');
        $thread = array(
            'Solana sector rotation, week to ' . gmdate('M j', $d['updated']) . ':' . "\n\n" . $up['name'] . ' ' . ($delta($up) >= 0 ? '+' : '-') . $pts($delta($up)) . ' of share to ' . $pct($up['share']['now'])
                . "\n" . $down['name'] . ' -' . $pts($delta($down)) . ' to ' . $pct($down['share']['now']) . "\n\nShare of market cap across " . fmt_int($d['coins']) . ' Solana tokens. Thread:',
        );
        $lines = array();
        foreach (array_slice($secs, 0, 7) as $s) {
            $dd = $delta($s);
            $lines[] = $s['name'] . ': ' . $pct($s['share']['now']) . ' (' . ($dd >= 0 ? '+' : '-') . round(abs($dd) * 100, 1) . ')';
        }
        $thread[] = "Share now, change in points vs last week:\n" . implode("\n", $lines);
        $thread[] = $p[1];
        if ($g && $l) {
            $thread[] = end($p);
        }
        $thread[] = 'Every sector, its top tokens and the daily history: ' . $link . "\n\nData: @coingecko";
        $thread = array_map(function ($t) {
            return mb_strlen($t) > 280 ? mb_substr($t, 0, 277) . '...' : $t;
        }, $thread);
        return array('headline' => $headline, 'paragraphs' => $p, 'thread' => $thread);
    }
}
