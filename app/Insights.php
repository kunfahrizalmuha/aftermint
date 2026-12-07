<?php
// Turns census aggregates into plain sentences. Every sentence is computed from the board; a sentence is
// left out when its sample is too small to say anything.

class Insights
{
    const MIN_N = 200;

    public static function rangeLabel($r)
    {
        $from = (int) $r['from'];
        $to = (int) $r['to'];
        if ($to - $from === 86400 && $from % 86400 === 0) {
            return gmdate('F j', $from);
        }
        if ($from % 86400 === 0 && $to % 86400 === 0) {
            return gmdate('M j', $from) . ' to ' . gmdate('M j', $to - 86400);
        }
        return gmdate('M j, H:i', $from) . ' to ' . gmdate('M j, H:i', $to) . ' UTC';
    }

    public static function rangeOn($r)
    {
        $from = (int) $r['from'];
        $to = (int) $r['to'];
        if ($to - $from === 86400 && $from % 86400 === 0) {
            return 'on ' . gmdate('F j', $from);
        }
        return 'from ' . self::rangeLabel($r);
    }

    public static function times($a, $b)
    {
        if (!$a || !$b) {
            return null;
        }
        $x = $a / $b;
        if ($x >= 10) {
            return number_format(round($x)) . ' times';
        }
        return number_format($x, 1) . ' times';
    }

    /** The headline finding for the home page. */
    public static function finding($board)
    {
        $d = $board['ranges']['day'];
        $a = $d['all'];
        $out = array(
            'n' => $a['n'],
            'half_life' => $a['half_life'],
            'label' => self::rangeLabel($d),
            'on' => self::rangeOn($d),
        );
        if ($a['half_life'] !== null) {
            $out['h1'] = 'Half of the ' . fmt_int($a['n']) . ' tokens launched on Solana launchpads ' . self::rangeOn($d) . ' stopped trading within ' . fmt_dur($a['half_life']) . '.';
        } else {
            $out['h1'] = 'Most of the ' . fmt_int($a['n']) . ' tokens launched on Solana launchpads ' . self::rangeOn($d) . ' were still trading when measured.';
        }
        return $out;
    }

    private static function lpRows($range, $minN = self::MIN_N)
    {
        $rows = array();
        foreach ($range['lp'] as $id => $s) {
            if ($s['n'] >= $minN && $s['half_life'] !== null) {
                $rows[$id] = $s;
            }
        }
        return $rows;
    }

    /** Ranked list of findings for a range key: day, week or all. */
    public static function findings($board, $rk = 'week')
    {
        $r = $board['ranges'][$rk];
        $all = $r['all'];
        $label = self::rangeLabel($r);
        $out = array();

        // 1. Fastest versus slowest launchpad. Launchpads where many lifespans end in a batch trade are left
        // out: their measured lifespans are upper bounds, not a fair comparison.
        $lps = self::lpRows($r);
        $allN = $board['ranges']['all']['lp'];
        foreach ($lps as $id => $s) {
            $sw = isset($board['sweeps']['lp'][$id]) ? $board['sweeps']['lp'][$id] : 0;
            if (isset($allN[$id]) && $allN[$id]['n'] && $sw / $allN[$id]['n'] >= 0.1) {
                unset($lps[$id]);
            }
        }
        if (count($lps) >= 2) {
            uasort($lps, function ($x, $y) {
                return $x['half_life'] < $y['half_life'] ? 1 : ($x['half_life'] > $y['half_life'] ? -1 : 0);
            });
            $ids = array_keys($lps);
            $best = $ids[0];
            $worst = $ids[count($ids) - 1];
            $x = self::times($lps[$best]['half_life'], $lps[$worst]['half_life']);
            if ($x && $lps[$best]['half_life'] > $lps[$worst]['half_life'] * 1.2) {
                $out[] = array(
                    'title' => Launchpads::name($best) . ' tokens last ' . $x . ' as long as ' . Launchpads::name($worst) . ' tokens.',
                    'body' => 'Median lifespan ' . fmt_dur($lps[$best]['half_life']) . ' versus ' . fmt_dur($lps[$worst]['half_life']) . ', across ' . fmt_int($lps[$best]['n']) . ' and ' . fmt_int($lps[$worst]['n']) . ' launches (' . $label . ').',
                    'kind' => 'compare',
                    'viz' => array('scale' => 'max', 'items' => array(
                        array('label' => Launchpads::name($best), 'value' => $lps[$best]['half_life'], 'text' => fmt_dur($lps[$best]['half_life']), 'color' => Display::lpColor($best)),
                        array('label' => Launchpads::name($worst), 'value' => $lps[$worst]['half_life'], 'text' => fmt_dur($lps[$worst]['half_life']), 'color' => Display::lpColor($worst)),
                    )),
                );
            }
        }

        // 2. Born dead.
        if ($all['n'] >= self::MIN_N && $all['s1m'] !== null) {
            $out[] = array(
                'title' => fmt_pct(1 - $all['s1m']) . ' of tokens never trade again after their first minute.',
                'body' => 'For ' . fmt_int(round($all['n'] * (1 - $all['s1m']))) . ' of ' . fmt_int($all['n']) . ' launches (' . $label . '), the last trade ever recorded happened within 60 seconds of launch.',
                'kind' => 'dead',
                'viz' => array('scale' => 'share', 'items' => array(array('label' => 'Dead after minute one', 'value' => 1 - $all['s1m'], 'text' => fmt_pct(1 - $all['s1m']), 'color' => 'var(--dead)'))),
            );
        }

        // 3. Graduation effect (launchpads where graduation means demand).
        $gy = $r['grad']['yes'];
        $gn = $r['grad']['no'];
        $gTotal = $gy['n'] + $gn['n'];
        if ($gy['n'] >= 30 && $gn['n'] >= self::MIN_N && $gn['half_life'] !== null) {
            $rate = $gTotal ? $gy['n'] / $gTotal : 0;
            if ($gy['half_life'] !== null) {
                $out[] = array(
                    'title' => 'Graduates live ' . self::times($gy['half_life'], $gn['half_life']) . ' longer than tokens that never fill their bonding curve.',
                    'body' => 'Median lifespan ' . fmt_dur($gy['half_life']) . ' for the ' . fmt_pct($rate) . ' that graduated, versus ' . fmt_dur($gn['half_life']) . ' for the rest. Meteora DBC is left out because its pools usually migrate within seconds by configuration.',
                    'kind' => 'grad',
                    'viz' => array('scale' => 'log', 'items' => array(
                        array('label' => 'Graduated', 'value' => $gy['half_life'], 'text' => fmt_dur($gy['half_life']), 'color' => 'var(--grad)'),
                        array('label' => 'Never graduated', 'value' => $gn['half_life'], 'text' => fmt_dur($gn['half_life']), 'color' => 'var(--dead)'),
                    )),
                );
            } else {
                $out[] = array(
                    'title' => 'Most graduates were still trading when measured. Most other tokens were dead within ' . fmt_dur($gn['half_life']) . '.',
                    'body' => 'Only ' . fmt_pct($rate) . ' of tokens graduated (' . $label . '). Meteora DBC is left out because its pools usually migrate within seconds by configuration.',
                );
            }
        }

        // 4. Launch hour.
        $hours = array();
        foreach ($r['hours'] as $h => $v) {
            if ($v['n'] >= 300) {
                $hours[$h] = $v['l1h'] / $v['n'];
            }
        }
        if (count($hours) >= 12) {
            arsort($hours);
            $hb = key($hours);
            end($hours);
            $hw = key($hours);
            if ($hours[$hw] > 0 && $hours[$hb] / $hours[$hw] >= 1.25) {
                $out[] = array(
                    'title' => 'Launch hour matters: ' . sprintf('%02d:00', $hb) . ' UTC launches were ' . self::times($hours[$hb], $hours[$hw]) . ' as likely to trade past their first hour as ' . sprintf('%02d:00', $hw) . ' UTC launches.',
                    'body' => fmt_pct($hours[$hb]) . ' versus ' . fmt_pct($hours[$hw]) . ' still trading one hour after launch (' . $label . ').',
                    'kind' => 'hour',
                    'viz' => array('scale' => 'max', 'items' => array(
                        array('label' => sprintf('%02d:00 UTC', $hb), 'value' => $hours[$hb], 'text' => fmt_pct($hours[$hb]), 'color' => 'var(--s1)'),
                        array('label' => sprintf('%02d:00 UTC', $hw), 'value' => $hours[$hw], 'text' => fmt_pct($hours[$hw]), 'color' => 'var(--dead)'),
                    )),
                );
            }
        }

        // 5. Themes.
        $th = array();
        foreach ($r['theme'] as $id => $s) {
            if ($id > 0 && $s['n'] >= 150 && $s['s1h'] !== null) {
                $th[$id] = $s['s1h'];
            }
        }
        if (count($th) >= 3) {
            arsort($th);
            $tb = key($th);
            end($th);
            $tw = key($th);
            $out[] = array(
                'title' => Themes::name($tb) . ' tokens were the most likely to survive their first hour; ' . strtolower(Themes::name($tw)) . ' tokens the least.',
                'body' => fmt_pct($th[$tb]) . ' versus ' . fmt_pct($th[$tw]) . ' still trading one hour after launch. Themes come from keywords in token names (' . $label . ').',
                'kind' => 'theme',
                'viz' => array('scale' => 'max', 'items' => array(
                    array('label' => Themes::name($tb), 'value' => $th[$tb], 'text' => fmt_pct($th[$tb]), 'color' => 'var(--s3)'),
                    array('label' => Themes::name($tw), 'value' => $th[$tw], 'text' => fmt_pct($th[$tw]), 'color' => 'var(--dead)'),
                )),
            );
        }

        // 6. Meaningful survivors.
        if ($all['n'] >= self::MIN_N) {
            $out[] = array(
                'title' => 'Only ' . fmt_int($all['meaningful']) . ' of ' . fmt_int($all['n']) . ' tokens still did $1,000 of daily volume when measured.',
                'body' => 'That is ' . fmt_pct($all['meaningful_rate'], 2) . '. Trading at all is a low bar: ' . fmt_pct($all['alive_rate']) . ' had at least one trade in the 24 hours before measurement, three or more days after launch.',
                'kind' => 'money',
            );
        }

        // 7. Batch trades that keep dead tokens on the books (whole census).
        if (!empty($board['sweeps']['count']) && $board['sweeps']['tokens'] >= 100) {
            $sw = $board['sweeps'];
            $big = $sw['events'][0];
            $lpParts = array();
            foreach ($sw['lp'] as $id => $n) {
                $lpParts[] = Launchpads::name($id) . ' ' . fmt_int($n);
            }
            $out[] = array(
                'title' => fmt_int($sw['tokens']) . ' long dead tokens got one last trade in a batch.',
                'kind' => 'batch',
                'body' => 'In ' . fmt_int($sw['count']) . ' ten-minute windows, hundreds of tokens of different ages traded at once, far above the usual rate. The largest: ' . fmt_int($big['n']) . ' ' . Launchpads::name($big['lp']) . ' tokens at ' . gmdate('M j, H:i', $big['ts']) . ' UTC. That looks automated, so these tokens are flagged and their lifespans read as upper bounds (' . implode(', ', $lpParts) . ').',
            );
        }

        // 8. Meteora DBC graduation note.
        foreach ($r['lp'] as $id => $s) {
            $lp = Launchpads::get($id);
            if ($lp && !empty($lp['instant_grad']) && $s['n'] >= 50 && $s['grad_rate'] > 0.5) {
                $out[] = array(
                    'title' => $lp['name'] . ' graduates ' . fmt_pct($s['grad_rate']) . ' of its tokens, and that number means little.',
                    'body' => 'Creators can set tiny migration thresholds, so most pools migrate within seconds of launch (median ' . fmt_dur($s['grad_median']) . '). Graduation there is not a sign of demand.',
                    'kind' => 'info',
                );
            }
        }
        return $out;
    }

    /** Paragraphs for a daily note. $day is an entry of board['daily']. */
    public static function dailyParagraphs($date, $day, $board)
    {
        $a = $day['all'];
        $p = array();
        $p[] = fmt_int($a['n']) . ' tokens launched on the Solana launchpads Aftermint tracks on ' . gmdate('F j, Y', strtotime($date)) . '. '
            . ($a['half_life'] !== null ? 'Half of them stopped trading within ' . fmt_dur($a['half_life']) . '. ' : '')
            . fmt_pct(1 - $a['s1m']) . ' never traded again after their first minute, and ' . fmt_pct($a['s24h']) . ' were still trading one day after launch.';

        $lps = $day['lp'];
        uasort($lps, function ($x, $y) {
            return $y['n'] - $x['n'];
        });
        $parts = array();
        foreach (array_slice($lps, 0, 4, true) as $id => $s) {
            $parts[] = Launchpads::name($id) . ' ' . fmt_int($s['n']) . ' (half-life ' . fmt_hl($s) . ')';
        }
        if ($parts) {
            $p[] = 'Launches by venue: ' . implode(', ', $parts) . '.';
        }
        $p[] = fmt_int($a['grad']) . ' tokens graduated, ' . fmt_pct($a['grad_rate']) . ' of the day, counting Meteora DBC migrations. '
            . fmt_int($a['meaningful']) . ' were still doing $1,000 of daily volume when measured.';
        return $p;
    }

    /** X thread for a launch day. Each post stays under 280 characters. */
    public static function thread($date, $day, $url)
    {
        $a = $day['all'];
        $d = gmdate('M j', strtotime($date));
        $posts = array();
        $posts[] = $d . ' on Solana launchpads: ' . fmt_int($a['n']) . ' tokens launched. '
            . ($a['half_life'] !== null ? 'Half stopped trading within ' . fmt_dur($a['half_life']) . '. ' : '')
            . fmt_pct($a['s24h']) . ' were still trading a day later. What the census found:';
        $lps = $day['lp'];
        uasort($lps, function ($x, $y) {
            return $y['n'] - $x['n'];
        });
        $lines = array();
        foreach (array_slice($lps, 0, 4, true) as $id => $s) {
            $lines[] = Launchpads::name($id) . ': ' . fmt_int($s['n']) . ' launches, half-life ' . fmt_hl($s);
        }
        if ($lines) {
            $posts[] = "By launchpad:\n" . implode("\n", $lines);
        }
        $posts[] = fmt_pct(1 - $a['s1m']) . ' never traded again after minute one. ' . fmt_pct($a['s1h']) . ' made it past one hour. '
            . 'Only ' . fmt_int($a['meaningful']) . ' still did $1,000 of daily volume three days later.';
        $posts[] = 'Curves, launchpad tables and the method: ' . $url . "\nData provided by Coingecko.";
        return $posts;
    }
}
