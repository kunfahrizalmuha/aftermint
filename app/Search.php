<?php

/**
 * Quick search behind the header box and Ctrl/Cmd+K: pages, Coingecko coins on Solana, census tokens by name or
 * symbol, glossary terms, and any pasted address. Everything comes from data the site already holds.
 */
class Search
{
    /** Every page worth finding: [path, title, what it is]. */
    public static function pages()
    {
        $out = array(
            array('/', 'Home', 'Solana analytics, data and media'),
            array('/live', 'Live board', 'Tokens launching right now with census odds'),
            array('/how-it-works', 'How it works', 'Aftermint explained in plain words'),
            array('/tour', 'Guided tour', 'Aftermint in three minutes'),
            array('/why', 'Why it moved', 'Reasons behind the biggest Solana moves today'),
            array('/changes', 'What changed today', 'Notable changes against yesterday'),
            array('/survivors', 'Survivor holders', 'Wallets behind the launches that lasted'),
            array('/alerts', 'Telegram alerts', 'Watch tokens, get the day\'s changes'),
            array('/brand', 'Brand kit', 'Logo, colors, share card'),
        );
        foreach (View::navGroups() as $g => $items) {
            $cols = isset($items['_cols']) ? $items['_cols'] : array($g => $items);
            foreach ($cols as $c => $list) {
                foreach ($list as $path => $x) {
                    $out[] = array($path, $x[0], $x[1]);
                }
            }
        }
        $seen = array();
        return array_values(array_filter($out, function ($p) use (&$seen) {
            if (isset($seen[$p[0]])) {
                return false;
            }
            $seen[$p[0]] = true;
            return true;
        }));
    }

    public static function query($q)
    {
        $q = trim(mb_substr((string) $q, 0, 60));
        $res = array();
        if ($q === '') {
            return array('q' => $q, 'results' => array());
        }
        if (am_is_solana_address($q)) {
            return array('q' => $q, 'results' => array(array('type' => 'address', 'title' => 'Check this address', 'sub' => am_short_addr($q, 6, 6) . ': token or wallet, found automatically', 'url' => '/check?q=' . rawurlencode($q))));
        }
        $lq = mb_strtolower($q);
        $bare = ltrim($lq, '$');

        // Pages: title start, then title, then description.
        $pg = array();
        foreach (self::pages() as $p) {
            $t = mb_strtolower($p[1]);
            $d = mb_strtolower($p[2]);
            $score = strpos($t, $lq) === 0 ? 3 : (strpos($t, $lq) !== false ? 2 : (strpos($d, $lq) !== false ? 1 : 0));
            if ($score) {
                $pg[] = array($score, array('type' => 'page', 'title' => $p[1], 'sub' => $p[2], 'url' => $p[0]));
            }
        }
        usort($pg, function ($a, $b) {
            return $b[0] - $a[0];
        });
        foreach (array_slice($pg, 0, 5) as $x) {
            $res[] = $x[1];
        }

        // Coingecko coins on Solana (the sector universe): symbol match first, then name.
        $sec = Sectors::cached();
        if ($sec && mb_strlen($bare) >= 2) {
            $co = array();
            foreach ($sec['rows'] as $r) {
                $s = mb_strtolower($r['symbol']);
                $n = mb_strtolower($r['name']);
                $score = $s === $bare ? 3 : (strpos($s, $bare) === 0 ? 2 : (strpos($n, $bare) !== false ? 1 : 0));
                if ($score) {
                    $co[] = array($score, $r['mcap'], array('type' => 'coin', 'title' => $r['name'] . ' (' . strtoupper($r['symbol']) . ')', 'sub' => 'Market cap ' . fmt_usd($r['mcap']) . ', ' . fmt_chg($r['ch24'] / 100) . ' today', 'url' => '/coin/' . $r['id']));
                }
            }
            usort($co, function ($a, $b) {
                return $b[0] !== $a[0] ? $b[0] - $a[0] : ($b[1] < $a[1] ? -1 : 1);
            });
            foreach (array_slice($co, 0, 5) as $x) {
                $res[] = $x[2];
            }
        }

        // Census tokens by exact symbol or name start, busiest first.
        if (mb_strlen($bare) >= 2 && mb_strlen($bare) <= 48 && (am_is_cli() || am_rate('search', 90, 60))) {
            try {
                // Two indexed lookups (symbol, then name prefix) instead of one scan; % and _ typed by the visitor are
                // matched as plain characters.
                $like = str_replace(array('!', '%', '_'), array('!!', '!%', '!_'), $bare) . '%';
                $st = Db::pdo()->prepare('SELECT address, name, symbol, lp, created_ts FROM (
                        SELECT * FROM (SELECT address, name, symbol, lp, created_ts, vol24 FROM tokens WHERE symbol = ? COLLATE NOCASE ORDER BY vol24 DESC LIMIT 5)
                        UNION
                        SELECT * FROM (SELECT address, name, symbol, lp, created_ts, vol24 FROM tokens WHERE name LIKE ? ESCAPE \'!\' ORDER BY vol24 DESC LIMIT 5)
                    ) ORDER BY vol24 DESC LIMIT 5');
                $st->execute(array($bare, $like));
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $tag = Display::cashtag(Display::safeSymbol($r['symbol'], $r['name']));
                    $res[] = array('type' => 'token', 'title' => Display::safeName($r['name']) . ($tag !== '' ? ' (' . $tag . ')' : ''), 'sub' => Launchpads::name((int) $r['lp']) . ' launch, ' . gmdate('M j', (int) $r['created_ts']) . ', ' . am_short_addr($r['address'], 4, 4), 'url' => '/token/' . $r['address']);
                }
            } catch (Throwable $ex) {
                am_log('search tokens: ' . $ex->getMessage());
            }
        }

        // Glossary.
        foreach (Explore::glossary() as $items) {
            foreach ($items as $g) {
                if (mb_strtolower($g[0]) === $lq || ($g[1] !== '' && mb_strtolower($g[1]) === $lq) || (mb_strlen($lq) >= 4 && strpos(mb_strtolower($g[0]), $lq) === 0)) {
                    $res[] = array('type' => 'term', 'title' => $g[0] . ($g[1] !== '' && $g[1] !== $g[0] ? ' (' . $g[1] . ')' : ''), 'sub' => mb_strimwidth($g[2], 0, 90, '...'), 'url' => '/glossary#' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($g[0])), '-'));
                }
            }
        }
        return array('q' => $q, 'results' => array_slice($res, 0, 14));
    }
}
