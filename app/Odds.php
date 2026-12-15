<?php
// Base rates from the census, for live tokens: "of tokens like this one, how many made it". Every number here
// is a ratio of census counts or of points on a Kaplan-Meier curve; none is a prediction for a single token.

class Odds
{
    private static $board = false;

    public static function board()
    {
        if (self::$board === false) {
            $b = Stats::board();
            self::$board = ($b && empty($b['empty'])) ? $b : null;
        }
        return self::$board;
    }

    /** The whole-census curve of a launchpad when it has 200+ launches, else the all-launchpad curve. */
    public static function curve($lpId)
    {
        $b = self::board();
        if (!$b) {
            return null;
        }
        $r = $b['ranges']['all'];
        if ($lpId && isset($r['lp'][$lpId]) && $r['lp'][$lpId]['n'] >= 200) {
            return $r['lp'][$lpId]['curve'];
        }
        return $r['all']['curve'];
    }

    public static function curveName($lpId)
    {
        $b = self::board();
        if ($b && $lpId && isset($b['ranges']['all']['lp'][$lpId]) && $b['ranges']['all']['lp'][$lpId]['n'] >= 200) {
            return Launchpads::name($lpId);
        }
        return 'launchpad';
    }

    /** Share of all tokens still trading a horizon after launch (age 0: every launch counts). */
    public static function fromLaunch($lpId, $horizon)
    {
        $c = self::curve($lpId);
        if (!$c) {
            return null;
        }
        $s1 = Stats::at($c, $horizon);
        return $s1 === null ? null : min(1, max(0, $s1));
    }

    /** Share of tokens still trading at age + horizon among those still trading at age. */
    public static function keep($lpId, $age, $horizon)
    {
        $c = self::curve($lpId);
        if (!$c) {
            return null;
        }
        $s0 = Stats::at($c, max(10, $age));
        $s1 = Stats::at($c, max(10, $age) + $horizon);
        if ($s0 === null || $s1 === null || $s0 <= 0) {
            return null;
        }
        return min(1, $s1 / $s0);
    }

    /**
     * Of tokens the live board saw at 50% (or 70%) or more of their bonding curve, the share that graduated
     * within 24 hours. Measured by Aftermint itself from board sightings, resolved a day later.
     */
    public static function gradGiven($lpId, $pct)
    {
        $stage = $pct >= 70 ? 70 : 50;
        $memo = Cache::get('grad_odds', 300);
        if ($memo === null) {
            $memo = array();
            try {
                $rows = Db::pdo()->query('SELECT lp, max_pct, graduated_ts FROM sightings WHERE resolved_ts IS NOT NULL')->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $r) {
                    foreach (array(50, 70) as $st) {
                        if ((float) $r['max_pct'] >= $st) {
                            foreach (array('all', (int) $r['lp']) as $k) {
                                if (!isset($memo[$k][$st])) {
                                    $memo[$k][$st] = array(0, 0);
                                }
                                $memo[$k][$st][0]++;
                                if ($r['graduated_ts'] !== null) {
                                    $memo[$k][$st][1]++;
                                }
                            }
                        }
                    }
                }
            } catch (Throwable $ex) {
                $memo = array();
            }
            Cache::put('grad_odds', $memo);
        }
        $key = ($lpId && isset($memo[$lpId][$stage]) && $memo[$lpId][$stage][0] >= 30) ? $lpId : 'all';
        if (!isset($memo[$key][$stage]) || $memo[$key][$stage][0] < 30) {
            return null;
        }
        list($n, $g) = $memo[$key][$stage];
        return array('stage' => $stage, 'p' => $g / $n, 'n' => $n, 'scope' => $key === 'all' ? 'launchpad' : Launchpads::name($lpId));
    }

    /** How graduates fared in the census (launchpads with instant migration left out). */
    public static function graduates()
    {
        $b = self::board();
        if (!$b) {
            return null;
        }
        $g = $b['ranges']['all']['grad']['yes'];
        if ($g['n'] < 30) {
            return null;
        }
        return array('n' => $g['n'], 'alive_rate' => $g['alive_rate'], 's24h' => $g['s24h'], 'half_life' => $g['half_life']);
    }

    /** True when many of this launchpad's lifespans end in batch trades, so its curve is an upper bound. */
    public static function upperBound($lpId)
    {
        return $lpId ? Pages::batchShare($lpId) >= 0.1 : false;
    }
}
