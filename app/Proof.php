<?php
// Public evidence for the headline claims, for people and for automated checkers that can only open URLs:
// an index of every claim with its value now and where to check it (/api/verify), the census half-life recounted
// straight from the rows (/api/verify/survival) and the state of the jobs that keep the data fresh (/api/health).

class Proof
{
    const REPO = 'https://github.com/kunfahrizalmuha/aftermint';

    /**
     * The half-life recounted from the census rows with plain SQL, next to the number the site shows (which comes from
     * the Kaplan-Meier curve in Stats). $which: "week" (the headline), "day" or a launch day as YYYY-MM-DD.
     */
    public static function survival($which)
    {
        $board = Stats::board();
        if (!$board || !empty($board['empty'])) {
            throw new ToolError('The census has no data yet.');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $which)) {
            if (!isset($board['days'][$which])) {
                $keys = array_keys($board['days']);
                sort($keys);
                throw new ToolError('No census day ' . $which . '. Measured days run from ' . reset($keys) . ' to ' . end($keys) . '.');
            }
            $from = strtotime($which . ' 00:00:00 UTC');
            $to = $from + 86400;
            $site = $board['days'][$which]['half_life'];
            $label = 'Tokens launched on ' . $which . ' (UTC)';
        } else {
            $which = in_array($which, array('day', 'all'), true) ? $which : 'week';
            $r = $board['ranges'][$which];
            $from = (int) $r['from'];
            $to = (int) $r['to'];
            $site = $r['all']['half_life'];
            $labels = array('week' => 'The last 7 measured launch days, the figure on the homepage', 'day' => 'The latest complete launch day', 'all' => 'The whole census since it started');
            $label = $labels[$which];
        }
        $out = Cache::remember('proof_surv_v1_' . $from . '_' . $to, 900, function () use ($from, $to) {
            return Proof::recount($from, $to);
        });
        $out['range'] = array('label' => $label, 'from' => gmdate('Y-m-d H:i', $from) . ' UTC', 'to' => gmdate('Y-m-d H:i', $to) . ' UTC');
        $rec = $out['half_life_seconds']['recount'];
        $out['half_life_seconds']['site'] = $site === null ? null : round($site, 1);
        $out['half_life_seconds']['difference_pct'] = $site && $rec ? round(abs($rec - $site) / $site * 100, 2) : null;
        if (!$out['tokens']) {
            $out['claim'] = 'The census has no tokens in this range yet.';
        } else {
            $out['claim'] = $rec ? 'Half of the ' . fmt_int($out['tokens']) . ' tokens stopped trading within ' . round($rec / 60, 1) . ' minutes of launch.' : 'Fewer than half of these tokens stopped trading.';
        }
        $csv = array();
        for ($d = $from - $from % 86400; $d < $to; $d += 86400) {
            $csv[] = am_abs('/api/census.csv?date=' . gmdate('Y-m-d', $d));
        }
        $out['raw_data'] = array(
            'csv' => $csv,
            'columns' => 'One row per token: launched_at_utc, last_trade_at_utc, lifespan_seconds, status_when_measured (dead or trading), measured_at_utc, liquidity_usd_at_day3, launchpad, pool and more.',
            'recount_yourself' => 'python tests/check_census.py downloads these files, recounts the half-life with no code from the app and compares it with the site (standard library only): ' . self::REPO . '/blob/main/tests/check_census.py',
        );
        $out['definitions'] = array(
            'stopped' => 'No trade for 24 hours at the moment the token was measured, which is three days or more after its launch. The last trade comes from Coingecko (last_trade_timestamp, read with include_inactive_source=true).',
            'lifespan' => 'Time from launch to last trade.',
            'half_life' => 'The lifespan that half of all tokens did not outlive: the median, counting tokens still trading as longer than any stopped one.',
        );
        $out['method'] = 'This answer counts the census rows with SQL, separately from the survival curve the site draws (Kaplan-Meier on a grid of time points, the 50% point read on a log time scale). The two must agree within a few percent; difference_pct shows by how much.';
        $out['source'] = 'Coingecko onchain API: /onchain/pools/megafilter (every new pool on 16 launchpads, one minute at a time) and /onchain/networks/solana/tokens/multi (last trade, graduation, liquidity).';
        return $out;
    }

    public static function recount($from, $to)
    {
        $pdo = Db::pdo();
        $dead = '(last_trade_ts IS NULL OR observed_ts - last_trade_ts >= ' . (int) Census::DEAD_AFTER . ')';
        $life = '(CASE WHEN last_trade_ts IS NULL THEN 0 ELSE MAX(0, last_trade_ts - created_ts) END)';
        $marks = array(60 => '1 minute', 120 => '2 minutes', 300 => '5 minutes', 3600 => '1 hour', 86400 => '1 day');
        $sel = array('COUNT(*) AS n', 'SUM(CASE WHEN ' . $dead . ' THEN 0 ELSE 1 END) AS trading', 'SUM(CASE WHEN reserve3 >= 1000 THEN 1 ELSE 0 END) AS liquid');
        foreach ($marks as $sec => $name) {
            $sel[] = 'SUM(CASE WHEN ' . $dead . ' AND ' . $life . ' <= ' . $sec . ' THEN 1 ELSE 0 END) AS s' . $sec;
        }
        $st = $pdo->prepare('SELECT ' . implode(', ', $sel) . ' FROM tokens WHERE created_ts >= ? AND created_ts < ?');
        $st->execute(array($from, $to));
        $c = $st->fetch(PDO::FETCH_ASSOC);
        $st->closeCursor();
        $n = (int) $c['n'];
        $within = array();
        foreach ($marks as $sec => $name) {
            $k = (int) $c['s' . $sec];
            $within[$name] = array('tokens' => $k, 'share' => $n ? round($k / $n, 4) : null);
        }
        $median = null;
        if ($n) {
            // Still-trading tokens sort after every stopped one; the middle value is the half-life.
            $off = $n % 2 ? ($n - 1) / 2 : $n / 2 - 1;
            $st = $pdo->prepare('SELECT CASE WHEN ' . $dead . ' THEN ' . $life . ' ELSE 1000000000000 END AS eff FROM tokens WHERE created_ts >= ? AND created_ts < ? ORDER BY eff LIMIT ' . ($n % 2 ? 1 : 2) . ' OFFSET ' . (int) $off);
            $st->execute(array($from, $to));
            $v = $st->fetchAll(PDO::FETCH_COLUMN);
            $st->closeCursor();
            $m = array_sum(array_map('floatval', $v)) / max(1, count($v));
            $median = $m >= 1000000000000 ? null : round($m, 1);
        }
        $sample = function ($where) use ($pdo, $from, $to, $dead, $life) {
            $st = $pdo->prepare('SELECT address, lp, pool, name, symbol, created_ts, last_trade_ts, observed_ts FROM tokens WHERE created_ts >= ? AND created_ts < ? AND ' . $where . ' ORDER BY RANDOM() LIMIT 5');
            $st->execute(array($from, $to));
            $rows = array();
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $last = $r['last_trade_ts'] === null ? null : (int) $r['last_trade_ts'];
                $rows[] = array(
                    'token' => $r['address'],
                    'name' => Display::safeName($r['name']),
                    'symbol' => Display::safeSymbol($r['symbol'], $r['name']),
                    'launchpad' => Launchpads::name((int) $r['lp']),
                    'launched_at' => gmdate('Y-m-d H:i:s', (int) $r['created_ts']) . ' UTC',
                    'last_trade_at' => $last ? gmdate('Y-m-d H:i:s', $last) . ' UTC' : null,
                    'lifespan_seconds' => $last ? max(0, $last - (int) $r['created_ts']) : 0,
                    'measured_at' => gmdate('Y-m-d H:i:s', (int) $r['observed_ts']) . ' UTC',
                    'check' => array(
                        'geckoterminal_pool' => 'https://www.geckoterminal.com/solana/pools/' . $r['pool'],
                        'solscan' => 'https://solscan.io/token/' . $r['address'],
                        'aftermint' => am_abs('/token/' . $r['address']),
                    ),
                );
            }
            $st->closeCursor();
            return $rows;
        };
        return array(
            'tokens' => $n,
            'half_life_seconds' => array('recount' => $median),
            'stopped_within' => $within,
            'still_trading_when_measured' => array('tokens' => (int) $c['trading'], 'share' => $n ? round($c['trading'] / $n, 4) : null),
            'real_liquidity_at_day_3' => array('tokens' => (int) $c['liquid'], 'share' => $n ? round($c['liquid'] / $n, 4) : null,
                'definition' => 'Still trading at the measurement three days after launch, with $1,000 or more in its pools then (CSV column liquidity_usd_at_day3; a later re-check can mark the token stopped, so do not filter on status_when_measured).'),
            'spot_check' => array(
                'how' => 'Random tokens from this range. Open a GeckoTerminal pool link: for the first group the trades end within two minutes of launch, for the second they go on for days.',
                'stopped_within_2_minutes' => $sample($dead . ' AND ' . $life . ' <= 120'),
                'still_trading_when_measured' => $sample('NOT ' . $dead),
            ),
            'generated' => gmdate('Y-m-d H:i:s') . ' UTC',
        );
    }

    /** Whether the collector, the early read and the bot are running, and how fresh the data is. */
    public static function health()
    {
        $now = time();
        $board = Stats::board();
        $cov = $board && empty($board['empty']) ? $board['coverage'] : null;
        $lastRun = (int) Db::meta('last_run_ts', 0);
        $loop = (int) Db::meta('tg_loop', 0);
        $mode = Db::meta('tg_mode', 'poll');
        $early = null;
        try {
            $early = Early::day(gmdate('Y-m-d'));
        } catch (Throwable $ex) {
            $early = null;
        }
        $db = AM_DATA . '/aftermint.sqlite';
        $collectorOk = $lastRun > 0 && $now - $lastRun < 2400;
        $botOk = Alerts::enabled() ? ($mode === 'webhook' ? null : $loop > $now - 300) : null;
        return array(
            'status' => $collectorOk ? 'ok' : 'collector late',
            'version' => AM_VERSION,
            'time' => gmdate('Y-m-d H:i:s', $now) . ' UTC',
            'collector' => array(
                'runs' => 'every 15 minutes',
                'last_run' => $lastRun ? gmdate('Y-m-d H:i:s', $lastRun) . ' UTC' : null,
                'minutes_ago' => $lastRun ? round(($now - $lastRun) / 60, 1) : null,
                'ok' => $collectorOk,
            ),
            'census' => $cov ? array(
                'tokens' => (int) $cov['tokens'],
                'launch_windows_measured' => (int) $cov['slices'],
                'first_launch' => gmdate('Y-m-d H:i', (int) $cov['first_ts']) . ' UTC',
                'newest_window_end' => gmdate('Y-m-d H:i', (int) $cov['end_ts']) . ' UTC',
                'note' => 'Each 15 minute launch window is measured once it is three days old, so the newest measured window is about three days behind now and moves forward 15 minutes at a time.',
            ) : null,
            'early_read' => $early ? array(
                'tokens_today' => (int) $early['n'],
                'newest_window' => gmdate('Y-m-d H:i', (int) $early['last_window']) . ' UTC',
                'note' => 'Today\'s launches, looked at about two hours after each one; this is what the live numbers for today come from.',
            ) : null,
            'telegram_bot' => array(
                'link' => 'https://t.me/' . Alerts::botName(),
                'mode' => $mode === 'webhook' ? 'webhook' : 'long polling',
                'last_poll' => $loop ? gmdate('Y-m-d H:i:s', $loop) . ' UTC' : null,
                'ok' => $botOk,
                'try_in_a_browser' => am_abs('/alerts'),
            ),
            'storage' => array('database_mb' => is_file($db) ? round(filesize($db) / 1048576, 1) : null),
        );
    }

    /** Every headline claim, its value now, and the public URLs that check it. */
    public static function index()
    {
        $board = Stats::board();
        $has = $board && empty($board['empty']);
        $wk = $has ? $board['ranges']['week'] : null;
        $hl = $wk && $wk['all']['half_life'] ? round($wk['all']['half_life'] / 60, 1) : null;
        $tools = count(Tools::catalog());
        $lps = count(Launchpads::all());
        $ex = Solana::EXAMPLE_WALLETS;
        $days = $has ? array_keys($board['days']) : array();
        sort($days);
        $lastDay = $days ? end($days) : gmdate('Y-m-d');
        return array(
            'about' => 'Every headline claim of Aftermint, its value now and where to check it. Everything below opens in a browser or with curl; nothing needs an API key or a wallet.',
            'claims' => array(
                array(
                    'claim' => 'Half of the tokens launched on Solana launchpads stop trading within ' . ($hl !== null ? $hl . ' minutes' : 'minutes') . ' (the last 7 measured launch days).',
                    'value' => $wk ? array('tokens' => (int) $wk['all']['n'], 'half_life_seconds' => round($wk['all']['half_life'], 1)) : null,
                    'check' => array(am_abs('/api/verify/survival'), am_abs('/api/census.csv?date=' . $lastDay)),
                    'how' => 'The first link recounts the half-life from the census rows with plain SQL, gives the raw CSV of every day in the range and random tokens to open on GeckoTerminal. tests/check_census.py recounts it from the CSVs with no code from the app.',
                ),
                array(
                    'claim' => 'Only a small share of launches still had real liquidity three days after launch: still trading, with $1,000 or more in their pools.',
                    'value' => $has ? Tools::liquidity($board) : null,
                    'check' => array(am_abs('/api/liquidity'), am_abs('/api/verify/survival?range=all')),
                    'how' => 'The CSV column liquidity_usd_at_day3 holds the money in each token\'s pools at its day 3 measurement (0 if it had stopped by then); count the rows at 1,000 or more and divide by all rows. tests/check_census.py --range all does it.',
                ),
                array(
                    'claim' => 'The census follows every token from ' . $lps . ' Solana launchpads since ' . gmdate('F j, Y', Census::start()) . ', each one measured three days after launch.',
                    'value' => $has ? array('tokens' => (int) $board['coverage']['tokens'], 'launch_windows' => (int) $board['coverage']['slices']) : null,
                    'check' => array(am_abs('/api/health'), am_abs('/api/launchpads'), am_abs('/api/census.csv?date=' . $lastDay)),
                    'how' => 'The CSV has one row per token, with its launch, last trade and status when measured. /api/health shows when the collector last ran.',
                ),
                array(
                    'claim' => 'Reclaim builds a transaction that only closes empty token accounts and sends their rent back to the wallet that signs. The server never holds a key.',
                    'value' => array('mainnet_transaction' => 'https://explorer.solana.com/tx/' . Solana::MAINNET_PROOF),
                    'check' => array(am_abs('/api/reclaim/preview/' . $ex[0]), 'https://explorer.solana.com/tx/' . Solana::MAINNET_PROOF, am_abs('/api/actions/reclaim')),
                    'how' => 'The preview builds the exact unsigned transaction for a public wallet that has empty accounts, decodes every instruction, runs the safety checks and links the same bytes to the Solana Explorer inspector. Pass any wallet: /api/reclaim/preview/{address}. The mainnet transaction closed three accounts through the live Blink on December 15, 2026.',
                ),
                array(
                    'claim' => 'Reclaim is a Solana Action, so it runs as a Blink.',
                    'check' => array(am_abs('/api/actions/reclaim'), am_abs('/actions.json'), am_abs('/blink')),
                    'how' => 'GET the action for its metadata; POST {"account": "<wallet>"} returns the unsigned transaction, or a message when the wallet has nothing to close.',
                ),
                array(
                    'claim' => 'An MCP server with ' . $tools . ' tools for AI agents.',
                    'value' => array('tools' => $tools),
                    'check' => array(am_abs('/mcp')),
                    'how' => 'POST {"jsonrpc":"2.0","id":1,"method":"tools/list"} to /mcp with Content-Type: application/json.',
                ),
                array(
                    'claim' => 'Every number comes from the Coingecko API, read live or on a schedule.',
                    'check' => array(am_abs('/datasets'), am_abs('/docs'), am_abs('/openapi.json')),
                    'how' => '/datasets lists every dataset with the Coingecko endpoints it reads and when it last refreshed.',
                ),
                array(
                    'claim' => 'A Telegram bot, @' . Alerts::botName() . ', with the whole site inside it.',
                    'check' => array('https://t.me/' . Alerts::botName(), am_abs('/alerts'), am_abs('/api/health')),
                    'how' => '/alerts runs the real bot screens in the browser; /api/health shows when the bot last polled Telegram.',
                ),
            ),
            'tests' => array(
                'live site against Coingecko and Solana' => self::REPO . '/blob/main/tests/verify_live.py',
                'census half-life from the CSVs' => self::REPO . '/blob/main/tests/check_census.py',
                'every claim and its evidence' => self::REPO . '/blob/main/AUDIT.md',
            ),
        );
    }
}
