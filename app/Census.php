<?php
// The launch census.
//
// Every Solana launchpad token is recorded once, when its 15-minute launch window is at least 72 hours
// old. Pools come from the Coingecko pools megafilter, fetched one launch minute at a time. Coingecko
// computes "pool age" against the current minute, so each request is aligned to the server minute
// (checked with the Date header) and results are filtered to exact timestamps. Token level data, including
// the last trade timestamp and launchpad graduation, comes from /onchain/networks/solana/tokens/multi.
//
// A token is "dead" once 24 hours pass without a single trade. Tokens still trading at the census are
// re-checked at day 7, 14 and 30. A 3% sample of dead tokens is re-checked at day 14 to measure revivals.

class Census
{
    const SLICE = 900;
    const MIN_AGE = 259200;      // 72 h
    const DEAD_AFTER = 86400;    // 24 h of silence
    const WINDOW_MARGIN = 0;     // Coingecko rounds age filters to whole minutes, so windows are exact minutes

    private $cg;
    private $db;
    private $log;

    public function __construct()
    {
        $this->cg = CoinGecko::instance();
        $this->db = Db::pdo();
    }

    public static function maxAge()
    {
        return (int) am_env('CENSUS_MAX_AGE_HOURS', 140) * 3600;
    }

    public static function checkpoints()
    {
        return array(7 * 86400, 14 * 86400, 30 * 86400);
    }

    /** Run one collector cycle. Returns a summary array. */
    /** $withEarly false: census windows only, for callers that run the early read themselves (bin/setup.php). */
    public function run($timeBudget = 600, $maxSlices = 500, $withEarly = true)
    {
        $lockFile = AM_DATA . '/collect.lock';
        $fh = fopen($lockFile, 'c');
        if (!$fh || !flock($fh, LOCK_EX | LOCK_NB)) {
            return array('skipped' => 'another collector run is in progress');
        }
        $t0 = time();
        $calls0 = $this->cg->calls;
        $this->db->prepare('INSERT INTO runs (started_ts) VALUES (?)')->execute(array($t0));
        $runId = (int) $this->db->lastInsertId();

        $slices = 0;
        $failed = 0;
        $due = $this->dueSlices();
        am_log('collector start, ' . count($due) . ' slices due');
        foreach ($due as $start) {
            if (time() - $t0 > $timeBudget || $slices >= $maxSlices) {
                break;
            }
            try {
                $r = $this->processSlice($start);
                $slices++;
                am_log(sprintf('slice %s: %d pools, %d tokens, %d calls', gmdate('Y-m-d H:i', $start), $r['pools'], $r['tokens'], $r['calls']));
            } catch (Throwable $ex) {
                $failed++;
                am_log('slice ' . gmdate('Y-m-d H:i', $start) . ' failed: ' . $ex->getMessage());
                if ($failed >= 5) {
                    break;
                }
            }
        }

        // Early read of recent launch windows (about two hours old) for the daily note of today.
        $early = 0;
        if ($withEarly && time() - $t0 < $timeBudget) {
            try {
                $early = Early::run($this, max(20, (int) (($timeBudget - (time() - $t0)) * 0.6)));
            } catch (Throwable $ex) {
                am_log('early read failed: ' . $ex->getMessage());
            }
        }
        if (time() - $t0 < $timeBudget) {
            try {
                // Read the live board columns that feed graduation tracking, so it fills in without visitors.
                Trenches::data(array('almost', 'graduated'));
            } catch (Throwable $ex) {
                am_log('board refresh failed: ' . $ex->getMessage());
            }
            try {
                Trenches::resolveSightings();
            } catch (Throwable $ex) {
                am_log('sightings failed: ' . $ex->getMessage());
            }
        }

        $rechecks = 0;
        if (time() - $t0 < $timeBudget) {
            try {
                $rechecks = $this->recheck(max(30, $timeBudget - (time() - $t0)));
            } catch (Throwable $ex) {
                am_log('recheck failed: ' . $ex->getMessage());
            }
        }

        $built = false;
        if ($slices > 0 || $rechecks > 0 || Cache::read('board') === null) {
            try {
                Stats::rebuild();
                $built = true;
            } catch (Throwable $ex) {
                am_log('stats rebuild failed: ' . $ex->getMessage());
            }
        }

        $calls = $this->cg->calls - $calls0;
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
        // The bookkeeping must never crash the run: the measured windows are already saved.
        for ($try = 0; $try < 3; $try++) {
            try {
                $this->db->prepare('UPDATE runs SET finished_ts = ?, calls = ?, slices = ?, rechecks = ? WHERE id = ?')
                    ->execute(array(time(), $calls, $slices, $rechecks, $runId));
                Db::setMeta('last_run_ts', time());
                break;
            } catch (Throwable $ex) {
                am_log('run bookkeeping failed (try ' . ($try + 1) . '): ' . $ex->getMessage());
                sleep(2);
            }
        }
        flock($fh, LOCK_UN);
        fclose($fh);
        $summary = array('slices' => $slices, 'failed' => $failed, 'early' => $early, 'rechecks' => $rechecks, 'calls' => $calls, 'seconds' => time() - $t0, 'stats' => $built, 'remaining_due' => max(0, count($due) - $slices));
        am_log('collector done ' . json_encode($summary));
        return $summary;
    }

    /** First launch window the census covers (UTC midnight, CENSUS_START in .env, default 2026-12-01). Nothing earlier is collected or shown. */
    public static function start()
    {
        $d = (string) am_env('CENSUS_START', '2026-12-01');
        $t = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? strtotime($d . ' 00:00:00 UTC') : false;
        return $t ? (int) $t : 1796083200;
    }

    /** Slice start timestamps that are old enough and not yet measured, newest first. */
    public function dueSlices()
    {
        $now = time();
        $newest = (int) (floor(($now - self::MIN_AGE - self::SLICE) / self::SLICE) * self::SLICE);
        $oldest = max(self::start(), (int) (ceil(($now - self::maxAge()) / self::SLICE) * self::SLICE));
        $st = $this->db->prepare('SELECT start_ts FROM slices WHERE start_ts BETWEEN ? AND ?');
        $st->execute(array($oldest, $newest));
        $have = array();
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $s) {
            $have[(int) $s] = true;
        }
        $out = array();
        for ($s = $newest; $s >= $oldest; $s -= self::SLICE) {
            if (!isset($have[$s])) {
                $out[] = $s;
            }
        }
        return $out;
    }

    /** Wait until the wall clock is safely inside a minute, so a short batch never straddles two. */
    private function waitForSafeSecond()
    {
        $sec = (int) gmdate('s');
        if ($sec >= 52) {
            sleep(60 - $sec + 1);
        } elseif ($sec < 1) {
            sleep(1);
        }
    }

    private function minuteRequest($m, $page, $nowFloor)
    {
        $hmin = ($nowFloor - ($m + 60 + self::WINDOW_MARGIN)) / 3600;
        $hmax = ($nowFloor - ($m - self::WINDOW_MARGIN)) / 3600;
        return array('/onchain/pools/megafilter', array(
            'networks' => 'solana',
            'dexes' => Launchpads::dexList(),
            'pool_created_hour_min' => sprintf('%.6f', $hmin),
            'pool_created_hour_max' => sprintf('%.6f', $hmax),
            'sort' => 'pool_created_at_desc',
            'page' => $page,
        ));
    }

    /** Collect every launchpad pool created in [$start, $start + 900). */
    public function fetchSlicePools($start, $withTokens = false)
    {
        $tokens = array();
        $pending = array();
        for ($m = $start; $m < $start + self::SLICE; $m += 60) {
            $pending[] = array('m' => $m, 'page' => 1, 'tries' => 0);
        }
        $pools = array();
        $calls = 0;
        $guard = 0;
        while ($pending) {
            if (++$guard > 200) {
                throw new Exception('slice pagination did not converge');
            }
            $this->waitForSafeSecond();
            $nowFloor = (int) (floor(time() / 60) * 60);
            $batch = array_splice($pending, 0, 8);
            $reqs = array();
            foreach ($batch as $i => $job) {
                $reqs[$i] = $this->minuteRequest($job['m'], $job['page'], $nowFloor);
                if ($withTokens) {
                    $reqs[$i][1]['include'] = 'base_token';
                }
            }
            $res = $this->cg->many($reqs, 8);
            $calls += count($reqs);
            foreach ($batch as $i => $job) {
                $r = $res[$i];
                $retry = false;
                $why = '';
                if (!$r['ok']) {
                    $retry = true;
                    $why = $r['error'];
                } else {
                    // Coingecko rounds the age filter to whole minutes, so a correct answer holds pools
                    // created in [m, m + 60]. The content is the proof of alignment. An empty page is
                    // only trusted when the server answered in the minute the window was computed for.
                    $data = isset($r['data']['data']) ? $r['data']['data'] : array();
                    $lo = $job['m'] - 2;
                    $hi = $job['m'] + 62;
                    $odd = array();
                    $near = true;
                    foreach ($data as $p) {
                        $ts = am_ts($p['attributes']['pool_created_at']);
                        if ($ts === null || $ts < $lo || $ts > $hi) {
                            $odd[] = $p['attributes']['address'];
                            $near = $near && $ts !== null && abs($ts - $job['m'] - 30) <= 150;
                            if ($why === '') {
                                $why = 'pool at offset ' . ($ts === null ? 'null' : ($ts - $job['m'])) . 's';
                            }
                        }
                    }
                    if ($odd) {
                        // A few pools carry a creation time slightly outside the minute Coingecko files them
                        // under. When the same pools come back on three answers in a row, the window is
                        // aligned and those pools are a data quirk, not a clock problem: accept the page.
                        $sig = implode(',', $odd);
                        $same = (isset($job['sig']) && $job['sig'] === $sig) ? $job['same'] + 1 : 1;
                        $job['sig'] = $sig;
                        $job['same'] = $same;
                        $retry = !($near && $same >= 3 && count($odd) <= max(2, (int) (count($data) / 10)));
                    }
                    if (!$retry && !$data && $r['date'] && (int) (floor($r['date'] / 60) * 60) !== $nowFloor) {
                        $retry = true;
                        $why = 'empty page answered in another minute';
                    }
                    if (!$retry) {
                        if ($withTokens && !empty($r['data']['included'])) {
                            foreach ($r['data']['included'] as $inc) {
                                if ($inc['type'] === 'token') {
                                    $tokens[$inc['id']] = $inc['attributes'];
                                }
                            }
                        }
                        foreach ($data as $p) {
                            $ts = am_ts($p['attributes']['pool_created_at']);
                            if ($ts >= $start && $ts < $start + self::SLICE) {
                                $pools[$p['attributes']['address']] = $p;
                            }
                        }
                        if (count($data) >= 20) {
                            $pending[] = array('m' => $job['m'], 'page' => $job['page'] + 1, 'tries' => 0);
                        }
                    }
                }
                if ($retry) {
                    $job['tries']++;
                    if ($job['tries'] === 3) {
                        am_log('minute ' . gmdate('H:i', $job['m']) . ' page ' . $job['page'] . ' retry: ' . $why);
                    }
                    if ($job['tries'] > 10) {
                        throw new Exception('minute ' . gmdate('H:i', $job['m']) . ' failed: ' . $why);
                    }
                    if ($job['tries'] >= 2) {
                        sleep(2); // let a cached answer expire before asking again
                    }
                    $pending[] = $job;
                }
            }
        }
        return array($pools, $calls, $tokens);
    }

    /** Fetch token level data for up to N addresses, 30 per call. Returns address => attributes. */
    public function fetchTokens($addresses)
    {
        $out = array();
        $reqs = array();
        foreach (array_chunk(array_values($addresses), 30) as $i => $chunk) {
            $reqs[$i] = array('/onchain/networks/solana/tokens/multi/' . implode(',', $chunk), array('include_inactive_source' => 'true'));
        }
        $res = $this->cg->many($reqs, 6);
        foreach ($res as $i => $r) {
            if (!$r['ok']) {
                throw new Exception('tokens/multi failed: ' . $r['error']);
            }
            foreach ($r['data']['data'] as $t) {
                $a = $t['attributes'];
                $a['_observed'] = $r['date'] ?: time();
                $out[$a['address']] = $a;
            }
        }
        return array($out, count($reqs));
    }

    public function processSlice($start)
    {
        list($pools, $calls) = $this->fetchSlicePools($start);

        // One row per token: the earliest launchpad pool wins.
        $tokens = array();
        foreach ($pools as $addr => $p) {
            $base = isset($p['relationships']['base_token']['data']['id']) ? $p['relationships']['base_token']['data']['id'] : '';
            $base = preg_replace('/^solana_/', '', $base);
            if (!am_is_solana_address($base)) {
                continue;
            }
            $dex = isset($p['relationships']['dex']['data']['id']) ? $p['relationships']['dex']['data']['id'] : '';
            $created = am_ts($p['attributes']['pool_created_at']);
            if (!isset($tokens[$base]) || $created < $tokens[$base]['created']) {
                $tokens[$base] = array('created' => $created, 'lp' => Launchpads::byDex($dex), 'pool' => $addr, 'name' => $p['attributes']['name']);
            }
        }

        $info = array();
        if ($tokens) {
            list($info, $c2) = $this->fetchTokens(array_keys($tokens));
            $calls += $c2;
        }

        $ins = $this->db->prepare('INSERT OR IGNORE INTO tokens
            (address, lp, slice_ts, created_ts, pool, name, symbol, image, theme, last_trade_ts, observed_ts,
             graduated, grad_ts, grad_pct, vol24, reserve, fdv, next_check_ts, checks, revived, sampled, reserve3)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,0,?,?)');
        $this->db->beginTransaction();
        $stored = 0;
        foreach ($tokens as $addr => $t) {
            $a = isset($info[$addr]) ? $info[$addr] : null;
            $name = $a ? (string) $a['name'] : preg_replace('/\s*\/.*$/', '', (string) $t['name']);
            $symbol = $a ? (string) $a['symbol'] : '';
            $observed = $a ? (int) $a['_observed'] : time();
            $last = $a && isset($a['last_trade_timestamp']) && $a['last_trade_timestamp'] !== null ? (int) $a['last_trade_timestamp'] : null;
            $lpd = $a && isset($a['launchpad_details']) && is_array($a['launchpad_details']) ? $a['launchpad_details'] : array();
            $grad = !empty($lpd['completed']) ? 1 : 0;
            $gradTs = !empty($lpd['completed_at']) ? am_ts($lpd['completed_at']) : null;
            $gradPct = isset($lpd['graduation_percentage']) ? am_num($lpd['graduation_percentage']) : null;
            $vol = $a && isset($a['volume_usd']['h24']) ? am_num($a['volume_usd']['h24']) : null;
            $res = $a ? am_num($a['total_reserve_in_usd']) : null;
            $fdv = $a ? am_num($a['fdv_usd']) : null;
            $sampled = (abs(crc32($addr)) % 100) < 3 ? 1 : 0;
            $next = self::nextCheck($t['created'], $observed, $last, $sampled);
            $ins->execute(array(
                $addr, $t['lp'], $start, $t['created'], $t['pool'],
                mb_substr($name, 0, 64), mb_substr($symbol, 0, 24),
                $a && $a['image_url'] && $a['image_url'] !== 'missing.png' ? substr($a['image_url'], 0, 200) : null,
                Themes::tag($name, $symbol), $last, $observed, $grad, $gradTs, $gradPct, $vol, $res, $fdv, $next, $sampled, self::isDead($last, $observed) ? 0 : $res,
            ));
            $stored++;
        }
        $this->db->prepare('INSERT OR REPLACE INTO slices (start_ts, measured_ts, pools, tokens, calls) VALUES (?,?,?,?,?)')
            ->execute(array($start, time(), count($pools), $stored, $calls));
        $this->db->commit();
        return array('pools' => count($pools), 'tokens' => $stored, 'calls' => $calls);
    }

    public static function isDead($lastTrade, $observed)
    {
        return $lastTrade === null || ($observed - $lastTrade) >= self::DEAD_AFTER;
    }

    /** Next re-check time for a token, or null when it needs none. */
    public static function nextCheck($created, $observed, $lastTrade, $sampled)
    {
        $age = $observed - $created;
        $alive = !self::isDead($lastTrade, $observed);
        if ($alive) {
            foreach (self::checkpoints() as $cp) {
                if ($age < $cp - 3600) {
                    return $created + $cp;
                }
            }
            return null;
        }
        if ($sampled && $age < 14 * 86400 - 3600) {
            return $created + 14 * 86400;
        }
        return null;
    }

    /** Re-check tokens whose checkpoint has come. Returns how many were updated. */
    public function recheck($budget = 120)
    {
        $t0 = time();
        $done = 0;
        $sel = $this->db->prepare('SELECT address, created_ts, last_trade_ts, observed_ts, sampled, checks FROM tokens
            WHERE next_check_ts IS NOT NULL AND next_check_ts <= ? ORDER BY next_check_ts LIMIT 900');
        $upd = $this->db->prepare('UPDATE tokens SET last_trade_ts = ?, observed_ts = ?, graduated = ?, grad_ts = ?, grad_pct = ?,
            vol24 = ?, reserve = ?, fdv = ?, next_check_ts = ?, checks = checks + 1, revived = MAX(revived, ?) WHERE address = ?');
        $miss = $this->db->prepare('UPDATE tokens SET next_check_ts = ?, checks = checks + 1 WHERE address = ?');
        $log = $this->db->prepare('INSERT OR REPLACE INTO checks_log (address, day, observed_ts, last_trade_ts, reserve, vol24) VALUES (?, ?, ?, ?, ?, ?)');
        while (time() - $t0 < $budget) {
            $sel->execute(array(time()));
            $rows = $sel->fetchAll();
            if (!$rows) {
                break;
            }
            $byAddr = array();
            foreach ($rows as $r) {
                $byAddr[$r['address']] = $r;
            }
            list($info, $c) = $this->fetchTokens(array_keys($byAddr));
            $this->db->beginTransaction();
            foreach ($byAddr as $addr => $r) {
                if (!isset($info[$addr])) {
                    $miss->execute(array((int) $r['checks'] >= 2 ? null : time() + 86400, $addr));
                    continue;
                }
                $a = $info[$addr];
                $observed = (int) $a['_observed'];
                $last = isset($a['last_trade_timestamp']) && $a['last_trade_timestamp'] !== null ? (int) $a['last_trade_timestamp'] : ($r['last_trade_ts'] !== null ? (int) $r['last_trade_ts'] : null);
                $wasDead = self::isDead($r['last_trade_ts'] !== null ? (int) $r['last_trade_ts'] : null, (int) $r['observed_ts']);
                $revived = ($wasDead && $last !== null && $r['last_trade_ts'] !== null && $last > (int) $r['last_trade_ts']) ? 1 : 0;
                $lpd = isset($a['launchpad_details']) && is_array($a['launchpad_details']) ? $a['launchpad_details'] : array();
                $next = self::nextCheck((int) $r['created_ts'], $observed, $last, (int) $r['sampled']);
                if ($next !== null && $next <= time()) {
                    $next = null;
                }
                $upd->execute(array(
                    $last, $observed, !empty($lpd['completed']) ? 1 : 0,
                    !empty($lpd['completed_at']) ? am_ts($lpd['completed_at']) : null,
                    isset($lpd['graduation_percentage']) ? am_num($lpd['graduation_percentage']) : null,
                    isset($a['volume_usd']['h24']) ? am_num($a['volume_usd']['h24']) : null,
                    am_num($a['total_reserve_in_usd']), am_num($a['fdv_usd']), $next, $revived, $addr,
                ));
                // Log the check under the nearest checkpoint (7, 14 or 30 days after launch).
                $age = ($observed - (int) $r['created_ts']) / 86400;
                $day = $age < 10.5 ? 7 : ($age < 22 ? 14 : 30);
                $log->execute(array($addr, $day, $observed, $last, am_num($a['total_reserve_in_usd']), isset($a['volume_usd']['h24']) ? am_num($a['volume_usd']['h24']) : null));
                $done++;
            }
            $this->db->commit();
            if (count($rows) < 900) {
                break;
            }
        }
        return $done;
    }
}
