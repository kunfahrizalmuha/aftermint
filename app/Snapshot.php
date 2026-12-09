<?php

/** Daily summaries of the market pages, one row per day and kind, so each page builds a measured history. */
class Snapshot
{
    /** Store today's summary (overwrites earlier ones from the same day, so the last read of the day wins). */
    public static function put($kind, $data)
    {
        try {
            Db::pdo()->prepare('INSERT OR REPLACE INTO snapshots (date, kind, data) VALUES (?, ?, ?)')
                ->execute(array(gmdate('Y-m-d'), $kind, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION)));
        } catch (Throwable $ex) {
            am_log('snapshot ' . $kind . ' failed: ' . $ex->getMessage());
        }
    }

    /** date => summary, oldest first. */
    public static function history($kind, $days = 120)
    {
        try {
            $st = Db::pdo()->prepare('SELECT date, data FROM snapshots WHERE kind = ? AND date >= ? ORDER BY date');
            $st->execute(array($kind, gmdate('Y-m-d', time() - $days * 86400)));
            $out = array();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $out[$r['date']] = json_decode($r['data'], true);
            }
            return $out;
        } catch (Throwable $ex) {
            return array();
        }
    }

    public static function median($xs)
    {
        $xs = array_values(array_filter($xs, function ($x) {
            return $x !== null;
        }));
        if (!$xs) {
            return null;
        }
        sort($xs);
        $n = count($xs);
        return $n % 2 ? $xs[($n - 1) / 2] : ($xs[$n / 2 - 1] + $xs[$n / 2]) / 2;
    }
}
