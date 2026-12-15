<?php
// Rendering helpers shared by views and the JSON API.

class Display
{
    const HIDDEN = 'Name hidden (offensive)';

    /**
     * Token names are user generated. Slurs and hate terms are masked before display so the site can be
     * shared and demoed; the raw value stays in the database and in the CSV export.
     */
    public static function safeName($name)
    {
        // Strip bidirectional overrides and zero-width characters: they can make a name display reversed or spoofed.
        // Control characters go too: they are invalid in XML and would break the SVG cards and the feeds.
        $name = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', (string) $name);
        $name = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string) $name);
        $name = trim(preg_replace('/\s+/u', ' ', (string) $name));
        if ($name === '') {
            return 'Unnamed token';
        }
        if (self::offensive($name)) {
            return self::HIDDEN;
        }
        return mb_substr($name, 0, 48);
    }

    /**
     * True when a name holds a slur or a hate term. Case, spacing ("j e w"), joined words ("JewCoin"), digits and
     * symbols for letters ("j3w", "h!tler") and lookalike letters from other alphabets are all read through.
     * Words that only contain the letters ("grape", "raccoon", "jewel", "Scunthorpe") are left alone: short terms
     * must be a whole word, or the start or end of one, and only long unmistakable ones match inside a word.
     */
    public static function offensive($name)
    {
        $s = (string) $name;
        // A star standing for a vowel ("n*gger", "c*nt"): try each vowel.
        if (strpos($s, '*') !== false) {
            foreach (array('', 'a', 'e', 'i', 'o', 'u') as $v) {
                if (self::offensive(str_replace('*', $v, $s))) {
                    return true;
                }
            }
            return false;
        }
        if (preg_match('/(^|[^0-9])(1488|14\s*88|88\s*14)([^0-9]|$)/', $s)) {
            return true;
        }
        // Lookalike letters from Cyrillic and Greek, and accented Latin letters, become plain Latin letters.
        $s = strtr($s, array(
            "\u{0430}" => 'a', "\u{0435}" => 'e', "\u{043E}" => 'o', "\u{0440}" => 'p', "\u{0441}" => 'c', "\u{0443}" => 'y', "\u{0445}" => 'x', "\u{0456}" => 'i', "\u{0458}" => 'j', "\u{0455}" => 's', "\u{043A}" => 'k', "\u{043C}" => 'm', "\u{043D}" => 'h', "\u{0442}" => 't', "\u{0432}" => 'b',
            "\u{0410}" => 'A', "\u{0415}" => 'E', "\u{041E}" => 'O', "\u{0420}" => 'P', "\u{0421}" => 'C', "\u{0423}" => 'Y', "\u{0425}" => 'X', "\u{0406}" => 'I', "\u{0408}" => 'J', "\u{0405}" => 'S', "\u{041A}" => 'K', "\u{041C}" => 'M', "\u{041D}" => 'H', "\u{0422}" => 'T', "\u{0412}" => 'B',
            "\u{03BF}" => 'o', "\u{03B1}" => 'a', "\u{03B5}" => 'e', "\u{03B9}" => 'i', "\u{03BA}" => 'k', "\u{03BD}" => 'v', "\u{03C1}" => 'p', "\u{03C4}" => 't', "\u{03C5}" => 'u', "\u{039F}" => 'O', "\u{0391}" => 'A', "\u{0395}" => 'E', "\u{0399}" => 'I', "\u{039A}" => 'K', "\u{039D}" => 'N', "\u{03A1}" => 'P', "\u{03A4}" => 'T',
            "\u{00E1}" => 'a', "\u{00E0}" => 'a', "\u{00E2}" => 'a', "\u{00E4}" => 'a', "\u{00E3}" => 'a', "\u{00E5}" => 'a', "\u{00E9}" => 'e', "\u{00E8}" => 'e', "\u{00EA}" => 'e', "\u{00EB}" => 'e', "\u{00ED}" => 'i', "\u{00EC}" => 'i', "\u{00EE}" => 'i', "\u{00EF}" => 'i',
            "\u{00F3}" => 'o', "\u{00F2}" => 'o', "\u{00F4}" => 'o', "\u{00F6}" => 'o', "\u{00F5}" => 'o', "\u{00FA}" => 'u', "\u{00F9}" => 'u', "\u{00FB}" => 'u', "\u{00FC}" => 'u', "\u{00F1}" => 'n', "\u{00E7}" => 'c',
            "\u{00C1}" => 'A', "\u{00C0}" => 'A', "\u{00C2}" => 'A', "\u{00C4}" => 'A', "\u{00C9}" => 'E', "\u{00C8}" => 'E', "\u{00CA}" => 'E', "\u{00CD}" => 'I', "\u{00D3}" => 'O', "\u{00D6}" => 'O', "\u{00DA}" => 'U', "\u{00DC}" => 'U', "\u{00D1}" => 'N', "\u{00C7}" => 'C',
        ));
        // Split joined words at a case change ("JewCoin" is "Jew Coin"), then read digits and symbols as letters.
        $s = preg_replace('/([a-z])([A-Z])/', '$1 $2', $s);
        $s = strtolower(strtr($s, array('1' => 'i', '!' => 'i', '|' => 'i', '3' => 'e', '4' => 'a', '@' => 'a', '0' => 'o', '$' => 's', '5' => 's', '7' => 't', '9' => 'g')));
        $s = trim(preg_replace('/[^a-z]+/', ' ', $s));
        // Letters typed one by one ("n i g g a", "j.e.w") are one word.
        $s = preg_replace_callback('/\b[a-z](?: [a-z]\b)+/', function ($m) {
            return str_replace(' ', '', $m[0]);
        }, $s);
        $all = str_replace(' ', '', $s);
        // Long terms that no normal word contains: they match anywhere, even inside joined words.
        if (preg_match('/(?<!s)nigg(?!l|ard)|faggot|fagot|kike|kyke|wetback|raghead|towelhead|hitler|genocide|holocaust|zyklon|tranny|trannie|pedophil|paedophil|beaner|porchmonkey|junglebunny|jigaboo|jiggaboo|zipperhead|golliwog|pickaninny|chingchong|nignog|siegheil|whitepower|ethniccleansing|shemale/', $all)) {
            return true;
        }
        foreach (explode(' ', $s) as $w) {
            if ($w === '') {
                continue;
            }
            // Whole words, with a plural or a common ending.
            if (preg_match('/^(jews?|kkk|nazis?|nazism|heil|spics?|spick|coons?|gooks?|chinks?|fags?|faggy|dykes?|rapes?|raped|raping|rapist|rapists|rapey|pedos?|paedos?|cunts?|retards?|retarded|yids?|wops?|pakis?|squaws?|redskins?|darkies|darkie|darky|wigger|niggas?)$/', $w)) {
                return true;
            }
            // Joined at the start or the end of a word: "jewcoin", "bigjew", "nazicat", "rapecoin", "cuntcoin".
            if (preg_match('/^(jew(?!el|ish|ry|ett|ell)|nazi(?!r)|rape(?!seed)|rapist|pedo(?!met|log|gen|lo)|cunt|retard(?!ant))[a-z]+$/', $w) || preg_match('/[a-z]+(jew|jews|(?<!ashke)nazi|nazis|cunt)$/', $w)) {
                return true;
            }
        }
        return false;
    }

    /**
     * True when a name or symbol mixes in letters from other alphabets that look like Latin ones (Greek, Cyrillic,
     * Armenian, Cherokee, fullwidth), the usual trick of tokens that imitate USDT, USDC or SOL.
     */
    public static function lookalike($name, $symbol = '')
    {
        // Letters from other alphabets that render like Latin ones: Cyrillic, Greek, Armenian, Cherokee, fullwidth.
        $conf = '\x{0410}\x{0412}\x{0415}\x{0405}\x{0406}\x{0408}\x{041A}\x{041C}\x{041D}\x{041E}\x{0420}\x{0421}\x{0422}\x{0423}\x{0425}'
            . '\x{0430}\x{0435}\x{043E}\x{0440}\x{0441}\x{0443}\x{0445}\x{0455}\x{0456}\x{0458}'
            . '\x{0391}\x{0392}\x{0395}\x{0396}\x{0397}\x{0399}\x{039A}\x{039C}\x{039D}\x{039F}\x{03A1}\x{03A4}\x{03A5}\x{03A7}\x{03BF}'
            . '\x{054D}\x{054F}\x{0555}\x{0570}\x{057D}\x{0585}\x{13A0}-\x{13F4}\x{FF21}-\x{FF3A}\x{FF41}-\x{FF5A}';
        foreach (array((string) $name, (string) $symbol) as $txt) {
            $txt = trim($txt);
            // Made only of Latin letters, digits and lookalikes, with at least one lookalike: an imitation.
            // A real word in another alphabet has letters with no Latin twin, so it is not flagged.
            if ($txt !== '' && preg_match('/[' . $conf . ']/u', $txt) && preg_match('/^[A-Za-z0-9\s$.\-_' . $conf . ']+$/u', $txt)) {
                return true;
            }
        }
        return false;
    }

    /** A symbol as a cashtag ("$BONK"), never "$$BONK" when the symbol already starts with a dollar; '' when empty. */
    public static function cashtag($symbol)
    {
        $symbol = ltrim(trim((string) $symbol), '$');
        return $symbol === '' ? '' : '$' . $symbol;
    }

    public static function safeSymbol($symbol, $name = '')
    {
        if (self::safeName($symbol) === 'Name hidden (offensive)' || self::safeName($name) === 'Name hidden (offensive)') {
            return '';
        }
        $symbol = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', (string) $symbol);
        return mb_substr(trim($symbol), 0, 16);
    }

    public static function lpColor($lpId)
    {
        $lp = Launchpads::get($lpId);
        $slot = $lp ? (int) $lp['slot'] : 0;
        return $slot > 0 ? 'var(--s' . $slot . ')' : 'var(--dead)';
    }

    public static function lpKey($lpId)
    {
        return '<span class="key key-sq" style="background:' . self::lpColor($lpId) . '" aria-hidden="true"></span>';
    }

    public static function statusChip($alive, $graduated = false)
    {
        $html = $alive ? '<span class="chip chip-alive">Trading</span>' : '<span class="chip chip-dead">Dead</span>';
        if ($graduated) {
            $html .= ' <span class="chip chip-grad">Graduated</span>';
        }
        return $html;
    }

    public static function tokenCell($t, $link = true)
    {
        $name = self::safeName($t['name']);
        $sym = self::safeSymbol(isset($t['symbol']) ? $t['symbol'] : '', $t['name']);
        $img = self::avatar(array('image' => $name !== 'Name hidden (offensive)' && !empty($t['image']) ? $t['image'] : null, 'symbol' => $sym, 'name' => $name, 'address' => $t['address']), 28);
        $warn = self::lookalike(isset($t['name']) ? $t['name'] : '', isset($t['symbol']) ? $t['symbol'] : '') ? ' <span class="chip chip-warn chip-xs" title="Its name or symbol uses letters from other alphabets that look like Latin ones, a common way to imitate a known token">lookalike</span>' : '';
        $inner = $img . '<span class="t"><b>' . e($name) . $warn . '</b><span' . ($sym !== '' ? ' class="has-sym"><span class="sym">' . e($sym) . '</span> ' : '>') . '<span class="mono">' . e(am_short_addr($t['address'])) . '</span></span></span>';
        if ($link) {
            return '<a class="token-cell row-link" href="' . e(am_url('/token/' . $t['address'])) . '">' . $inner . '</a>';
        }
        return '<span class="token-cell">' . $inner . '</span>';
    }

    public static function icon($name)
    {
        $p = array(
            'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
            'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
            'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
            'moon' => '<path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z"/>',
            'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h8"/>',
            'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
            'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
            'alert' => '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17h.01"/>',
            'wallet' => '<path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2Z"/><circle cx="16" cy="14.5" r="1.2"/>',
            'download' => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
            'share' => '<path d="M12 3v12M7 8l5-5 5 5M5 14v5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-5"/>',
            'x' => '<path d="M4 4l16 16M20 4 4 20"/>',
            'refresh' => '<path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"/>',
            'pause' => '<path d="M9 6v12M15 6v12"/>',
            'bars' => '<path d="M5 20V11M12 20V4M19 20v-7"/>',
            'grid' => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.2"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.2"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.2"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.2"/>',
            'trophy' => '<path d="M8 4h8v5a4 4 0 0 1-8 0V4ZM8 6H5a3 3 0 0 0 3 4M16 6h3a3 3 0 0 1-3 4M12 13v4M8 20h8"/>',
            'list' => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
            'calendar' => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
            'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/>',
            'shield' => '<path d="M12 3 4.5 6v5.5c0 4.5 3.2 8 7.5 9.5 4.3-1.5 7.5-5 7.5-9.5V6L12 3Z"/><path d="m8.8 12 2.2 2.2 4.2-4.4"/>',
            'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
            'code' => '<path d="m8 8-5 4 5 4M16 8l5 4-5 4"/>',
            'line' => '<path d="M3 17l5-6 4 3 5-7 4 4"/><path d="M3 21h18"/>',
            'bulb' => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3Z"/>',
            'fire' => '<path d="M12 21c-3.9 0-7-2.8-7-6.6 0-3.4 2.4-5.2 3.9-7.9.4 1.9 1.4 3 2.6 3.6C11.7 6.6 13 4.4 15.5 3c-.4 3 1 4.8 2.2 6.6.8 1.2 1.3 2.6 1.3 4.2 0 4-3 7.2-7 7.2Z"/>',
            'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.2a2.6 2.6 0 0 1 5 .9c0 1.7-2.5 2.2-2.5 3.9M12 17h.01"/>',
            'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
            'chevron' => '<path d="m6 9 6 6 6-6"/>',
            'tag' => '<path d="M3 12V4h8l10 10-8 8L3 12Z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
            'coin' => '<circle cx="12" cy="12" r="9"/><path d="M14.6 9.6c-.5-1-1.5-1.6-2.6-1.6-1.7 0-2.8 1-2.8 2.1 0 2.6 5.6 1.4 5.6 4 0 1.2-1.2 2-2.8 2-1.2 0-2.2-.6-2.7-1.5M12 6.5V8M12 16v1.5"/>',
            'book' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2V5Z"/><path d="M4 19a2 2 0 0 1 2-2h13"/>',
            'play' => '<path d="M8 5.5v13l10.5-6.5L8 5.5Z"/>',
            'chat' => '<path d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 4V6Z"/><path d="M8 9h8M8 12.5h5"/>',
            'send' => '<path d="M5 12h13M13 6l6 6-6 6"/>',
            'terminal' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="m7 9 3 3-3 3M12.5 15H17"/>',
            'plug' => '<path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0V8ZM12 17v4"/>',
            'embed' => '<path d="m8 8-5 4 5 4M16 8l5 4-5 4M13.5 5l-3 14"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'rocket' => '<path d="M5 15c-1.5 1.5-2 4-2 4s2.5-.5 4-2M9 15l-3-3c1-3.5 4.5-8 12-9-1 7.5-5.5 11-9 12Z"/><circle cx="14.5" cy="9.5" r="1.5"/>',
            'pulse' => '<path d="M3 12h4l2.5-6 5 12 2.5-6h4"/>',
            'skull' => '<path d="M12 3a7 7 0 0 0-7 7c0 2.6 1.3 4.2 3 5v3h8v-3c1.7-.8 3-2.4 3-5a7 7 0 0 0-7-7Z"/><circle cx="9.5" cy="10.5" r="1.2"/><circle cx="14.5" cy="10.5" r="1.2"/><path d="M10 18v3M14 18v3"/>',
        );
        $path = isset($p[$name]) ? $p[$name] : '';
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
    }

    public static function logo()
    {
        // The Aftermint mark (assets/brand): a survival step curve, each drop about half the last, ending in the one
        // token still trading. Square in the text color, curve in the page color, the dot in the alive green.
        return '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="currentColor"/><path d="M8 12 H17 V25 H26 V32 H36" fill="none" stroke="var(--bg)" stroke-width="5.4" stroke-linejoin="miter"/><circle cx="36" cy="32" r="5.2" fill="var(--alive)"/></svg>';
    }

    /** League table rows. The same markup is produced by renderLpTable() in assets/js/app.js. */
    public static function lpTable($rows, $id = 'lp-table')
    {
        usort($rows, function ($a, $b) {
            return $b['n'] - $a['n'];
        });
        $h = '<div class="table-wrap"><table class="table" id="' . e($id) . '"><thead><tr>'
            . '<th class="left sticky-col" scope="col">Launchpad</th>'
            . '<th scope="col" aria-sort="descending"><button type="button" data-sort="n">Launches</button></th>'
            . '<th scope="col"><button type="button" data-sort="half_life">Half-life</button></th>'
            . '<th scope="col"><button type="button" data-sort="s1m">Traded after 1 min</button></th>'
            . '<th scope="col"><button type="button" data-sort="s1h">After 1 h</button></th>'
            . '<th scope="col"><button type="button" data-sort="s24h">After 24 h</button></th>'
            . '<th scope="col"><button type="button" data-sort="grad_rate">Graduated</button></th>'
            . '<th scope="col"><button type="button" data-sort="alive_rate">Trading when measured</button></th>'
            . '<th scope="col"><button type="button" data-sort="liquid_rate" title="Still trading with at least $1,000 in its pools three days after launch">Real liquidity, day 3</button></th>'
            . '</tr></thead><tbody>';
        foreach ($rows as $r) {
            $h .= self::lpRowHtml($r);
        }
        return $h . '</tbody></table></div>';
    }

    public static function lpRowHtml($r)
    {
        $name = '<span class="lp-cell"><span class="key key-sq" style="background:' . $r['color'] . '" aria-hidden="true"></span>'
            . ($r['slug'] ? '<a class="row-link" href="' . e(am_url('/launchpad/' . $r['slug'])) . '">' . e($r['name']) . '</a>' : e($r['name'])) . '</span>';
        $grad = fmt_pct($r['grad_rate']) . ($r['instant_grad'] ? '<span class="note-mark" title="Most pools migrate within seconds by configuration">*</span>' : '');
        $small = $r['n'] < 100 ? ' <span class="chip chip-plain" title="Fewer than 100 launches in this range">small sample</span>' : '';
        if (!empty($r['batch_share']) && $r['batch_share'] >= 0.1) {
            $small .= ' <span class="chip chip-warn" title="' . e(fmt_pct($r['batch_share']) . ' of its tokens made their last trade in a batch, so its lifespans are upper bounds') . '">batch trades</span>';
        }
        return '<tr><td class="left sticky-col">' . $name . $small . '</td>'
            . '<td>' . fmt_int($r['n']) . '</td>'
            . '<td>' . e(fmt_hl($r)) . '</td>'
            . '<td>' . fmt_pct($r['s1m']) . '</td>'
            . '<td>' . fmt_pct($r['s1h']) . '</td>'
            . '<td>' . fmt_pct($r['s24h']) . '</td>'
            . '<td>' . $grad . '</td>'
            . '<td>' . fmt_pct($r['alive_rate']) . '</td>'
            . '<td>' . (isset($r['liquid_rate']) ? fmt_pct($r['liquid_rate']) : 'pending') . '</td></tr>';
    }

    /** At-risk table under a survival curve: tokens still trading at each checkpoint. */
    public static function atRisk($series, $checkpoints, $maxCols = 7)
    {
        $cps = array_slice($checkpoints, 0, $maxCols);
        $h = '<table><caption>How many tokens were still trading at each moment</caption><thead><tr><th scope="col"><span class="sr-only">Series</span></th>';
        foreach ($cps as $c) {
            $h .= '<th scope="col">' . e($c[1]) . '</th>';
        }
        $h .= '</tr></thead><tbody>';
        foreach ($series as $s) {
            $h .= '<tr><th scope="row"><span class="lp-cell"><span class="key" style="background:' . $s['color'] . '" aria-hidden="true"></span>' . e($s['name']) . '</span></th>';
            foreach ($cps as $c) {
                $val = null;
                foreach ($s['curve'] as $p) {
                    if ($p[0] <= $c[0]) {
                        $val = $p[2];
                    } else {
                        break;
                    }
                }
                $last = end($s['curve']);
                if ($last && $last[0] < $c[0]) {
                    $val = null;
                }
                $h .= '<td>' . ($val === null ? '<span class="muted" title="Fewer than 10 tokens observed this long">&lt;10</span>' : fmt_int($val)) . '</td>';
            }
            $h .= '</tr>';
        }
        return $h . '</tbody></table>';
    }

    /** Token logo: spinner while the image loads (see initAvatars in app.js), colored initial when there is none. */
    public static function avatar($t, $size = 28, $class = '')
    {
        $src = (string) (isset($t['symbol']) && $t['symbol'] !== '' ? $t['symbol'] : (isset($t['name']) ? $t['name'] : '?'));
        $letter = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $src), 0, 1));
        $letter = $letter !== '' ? $letter : '?';
        $seed = (string) (isset($t['address']) ? $t['address'] : $src);
        $h = 0;
        for ($i = 0, $n = strlen($seed); $i < $n; $i++) {
            $h = ($h * 31 + ord($seed[$i])) % 360;
        }
        $style = 'width:' . (int) $size . 'px;height:' . (int) $size . 'px;--av:oklch(0.62 0.13 ' . $h . ')';
        // Coingecko answers "missing_small.png" (a bare file name) when there is no image: show the letter instead.
        if (!empty($t['image']) && preg_match('#^https://#i', (string) $t['image'])) {
            return '<span class="avatar ' . e($class) . '" style="' . $style . '" data-letter="' . e($letter) . '" aria-hidden="true"><img src="' . e($t['image']) . '" alt="" width="' . (int) $size . '" height="' . (int) $size . '" loading="lazy" decoding="async" referrerpolicy="no-referrer"></span>';
        }
        return '<span class="avatar is-letter ' . e($class) . '" style="' . $style . '" data-letter="' . e($letter) . '" aria-hidden="true"><span class="letter">' . e($letter) . '</span></span>';
    }

    /** Round axis step: 1, 2, 2.5 or 5 times a power of ten. */
    private static function niceStep($range, $ticks = 4)
    {
        $raw = $range / $ticks;
        if ($raw <= 0) {
            return 1;
        }
        $mag = pow(10, floor(log10($raw)));
        $n = $raw / $mag;
        return ($n <= 1 ? 1 : ($n <= 2 ? 2 : ($n <= 2.5 ? 2.5 : ($n <= 5 ? 5 : 10)))) * $mag;
    }

    /** Line and area chart as inline SVG, for widgets that run without JavaScript. $fmt formats axis values. */
    public static function svgLine($pts, $fmt, $color = 'var(--alive)', $w = 360, $h = 150)
    {
        if (count($pts) < 2) {
            return '<p class="small muted">Not enough data points yet.</p>';
        }
        $xs = array_map(function ($p) {
            return $p[0];
        }, $pts);
        $ys = array_map(function ($p) {
            return $p[1];
        }, $pts);
        $x0 = min($xs);
        $x1 = max($xs);
        $top = max($ys);
        $step = self::niceStep($top > 0 ? $top : 1, 3);
        $y1 = $step * max(3, ceil($top / $step));
        $ml = 8 + 7 * max(strlen($fmt(0)), strlen($fmt($y1)));
        $mr = 8;
        $mt = 8;
        $mb = 18;
        $iw = $w - $ml - $mr;
        $ih = $h - $mt - $mb;
        $X = function ($v) use ($x0, $x1, $ml, $iw) {
            return round($ml + ($x1 === $x0 ? $iw / 2 : ($v - $x0) / ($x1 - $x0) * $iw), 1);
        };
        $Y = function ($v) use ($y1, $mt, $ih) {
            return round($mt + (1 - $v / $y1) * $ih, 1);
        };
        $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" width="100%" role="img" aria-label="Chart">';
        for ($v = 0; $v <= $y1 + 1e-9; $v += $step) {
            $svg .= '<line x1="' . $ml . '" x2="' . ($w - $mr) . '" y1="' . $Y($v) . '" y2="' . $Y($v) . '" class="' . ($v == 0 ? 'axis' : 'gridline') . '"/>';
            $svg .= '<text x="' . ($ml - 6) . '" y="' . ($Y($v) + 4) . '" text-anchor="end">' . e($fmt($v)) . '</text>';
        }
        $svg .= '<text x="' . $ml . '" y="' . ($h - 3) . '">' . e(gmdate('M j', (int) $x0)) . '</text>';
        $svg .= '<text x="' . ($w - $mr) . '" y="' . ($h - 3) . '" text-anchor="end">' . e(gmdate('M j', (int) $x1)) . '</text>';
        // A point with $p[2] set starts a new segment, so left-out data shows as a break, not a straight line.
        $segs = array(array());
        foreach ($pts as $i => $p) {
            if ($i && !empty($p[2])) {
                $segs[] = array();
            }
            $segs[count($segs) - 1][] = $p;
        }
        $d = '';
        $area = '';
        foreach ($segs as $s) {
            $part = '';
            foreach ($s as $i => $p) {
                $part .= ($i ? 'L' : 'M') . $X($p[0]) . ',' . $Y($p[1]);
            }
            $d .= $part;
            if ($s) {
                $area .= $part . 'L' . $X($s[count($s) - 1][0]) . ',' . $Y(0) . 'L' . $X($s[0][0]) . ',' . $Y(0) . 'Z';
            }
        }
        $svg .= '<path d="' . $area . '" fill="' . $color . '" opacity="0.12"/>';
        $svg .= '<path d="' . $d . '" class="series" style="stroke:' . $color . '"/>';
        $last = end($pts);
        $svg .= '<circle cx="' . $X($last[0]) . '" cy="' . $Y($last[1]) . '" r="4" class="dot-ring" style="stroke:' . $color . '"/>';
        $svg .= '<circle cx="' . $X($last[0]) . '" cy="' . $Y($last[1]) . '" r="4" fill="' . $color . '" stroke="var(--bg)" stroke-width="2"/>';
        return '<div class="chart w-chart">' . $svg . '</svg></div>';
    }

    /** Survival curves (step lines on a log time axis from 10 seconds to 3 days) as inline SVG. */
    public static function svgCurves($series, $w = 360, $h = 170)
    {
        $ml = 34;
        $mr = 8;
        $mt = 8;
        $mb = 18;
        $iw = $w - $ml - $mr;
        $ih = $h - $mt - $mb;
        $lx0 = log(10);
        $lx1 = log(259200);
        $X = function ($t) use ($ml, $iw, $lx0, $lx1) {
            return round($ml + (log(max(10, min(259200, $t))) - $lx0) / ($lx1 - $lx0) * $iw, 1);
        };
        $Y = function ($v) use ($mt, $ih) {
            return round($mt + (1 - $v) * $ih, 1);
        };
        $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" width="100%" role="img" aria-label="Survival curves">';
        foreach (array(0, 0.5, 1) as $v) {
            $svg .= '<line x1="' . $ml . '" x2="' . ($w - $mr) . '" y1="' . $Y($v) . '" y2="' . $Y($v) . '" class="' . ($v == 0 ? 'axis' : ($v == 0.5 ? 'ref50' : 'gridline')) . '"/>';
            $svg .= '<text x="' . ($ml - 6) . '" y="' . ($Y($v) + 4) . '" text-anchor="end">' . ($v * 100) . '%</text>';
        }
        foreach (array(array(60, '1 min'), array(3600, '1 h'), array(86400, '1 day')) as $tk) {
            $svg .= '<line x1="' . $X($tk[0]) . '" x2="' . $X($tk[0]) . '" y1="' . $mt . '" y2="' . ($h - $mb) . '" class="gridline"/><text x="' . $X($tk[0]) . '" y="' . ($h - 3) . '" text-anchor="middle">' . $tk[1] . '</text>';
        }
        foreach (array_reverse($series) as $s) {
            $d = 'M' . $X(10) . ',' . $Y(1);
            $lastPt = null;
            foreach ($s['curve'] as $i => $p) {
                if ($i === 0) {
                    continue;
                }
                if ($p[0] > 259200) {
                    break;
                }
                $d .= 'H' . $X($p[0]) . 'V' . $Y($p[1]);
                $lastPt = $p;
            }
            $svg .= '<path d="' . $d . '" class="series' . (!empty($s['main']) ? ' series-main' : '') . '" style="' . (!empty($s['main']) ? '' : 'stroke:' . $s['color']) . '"/>';
            if ($lastPt) {
                $c = !empty($s['main']) ? 'var(--text)' : $s['color'];
                $svg .= '<circle cx="' . $X($lastPt[0]) . '" cy="' . $Y($lastPt[1]) . '" r="3.5" class="dot-ring" style="stroke:' . $c . '"/><circle cx="' . $X($lastPt[0]) . '" cy="' . $Y($lastPt[1]) . '" r="3.5" fill="' . $c . '" stroke="var(--bg)" stroke-width="2"/>';
            }
        }
        return '<div class="chart w-chart">' . $svg . '</svg></div>';
    }

    /** "Download image" button: the browser draws a 1200 x 675 PNG card from this spec (see drawShare in app.js). */
    public static function shareButton($spec, $label = 'Download image', $class = 'btn btn-ghost')
    {
        if (!empty($spec['curves'])) {
            foreach ($spec['curves'] as &$c) {
                $c = array('name' => $c['name'], 'color' => $c['color'], 'main' => !empty($c['main']), 'curve' => array_map(function ($p) {
                    return array($p[0], round($p[1], 3));
                }, $c['curve']));
            }
            unset($c);
        }
        return '<button class="' . $class . '" type="button" data-share-image="' . e(json_encode($spec, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '">' . self::icon('download') . e($label) . '</button>';
    }

    /** Icon badge for a heading: tone picks the tint (blue, green, purple, orange, gray). */
    public static function hi($icon, $tone = 'blue')
    {
        return '<span class="h-ic tone-' . $tone . '" aria-hidden="true">' . self::icon($icon) . '</span>';
    }

    public static function findingIcon($kind)
    {
        $map = array('compare' => 'bars', 'dead' => 'skull', 'grad' => 'rocket', 'hour' => 'clock', 'theme' => 'tag', 'money' => 'coin', 'batch' => 'alert', 'info' => 'info');
        return self::icon(isset($map[$kind]) ? $map[$kind] : 'info');
    }

    /** Small horizontal bars under a finding: comparisons on a shared scale, shares on 0 to 100%. */
    public static function findingViz($viz)
    {
        if (!$viz || empty($viz['items'])) {
            return '';
        }
        $max = 0;
        foreach ($viz['items'] as $it) {
            $max = max($max, (float) $it['value']);
        }
        $h = '<div class="fviz">';
        foreach ($viz['items'] as $it) {
            $v = (float) $it['value'];
            if ($viz['scale'] === 'share') {
                $w = $v;
            } elseif ($viz['scale'] === 'log') {
                $w = $max > 1 && $v > 1 ? log($v) / log($max) : 0;
            } else {
                $w = $max > 0 ? $v / $max : 0;
            }
            $w = max(0.02, min(1, $w));
            $h .= '<div class="fviz-row"><span class="fviz-l">' . e($it['label']) . '</span><span class="fviz-track"><i style="width:' . round($w * 100, 1) . '%;background:' . $it['color'] . '"></i></span><b>' . e($it['text']) . '</b></div>';
        }
        return $h . '</div>';
    }

    public static function attribution($extra = '')
    {
        return '<span class="attribution">Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a></span>' . ($extra ? ' <span>' . $extra . '</span>' : '');
    }

    /**
     * Time series chart as inline SVG: one or more lines on one axis (never two scales), a time axis, gridlines,
     * an end label per series, and hover columns whose info bubble lists every series at that time.
     * $series: list of array('name', 'color', 'points' => array(array(ts, value), ...)).
     * $opts: fmt (callable for values), h (height), area (fill the first series), log (no), zero (start axis at 0).
     */
    public static function chart($series, $opts = array())
    {
        // Two drawings of the same data: a wide one, and a narrow one for phones where the wide one would shrink its
        // labels to a few pixels. CSS shows the one that fits; both answer a tap or a hover.
        $wide = self::chartSvg($series, $opts, false);
        if (strpos($wide, '<svg') !== 0) {
            return $wide;
        }
        return $wide . self::chartSvg($series, $opts, true);
    }

    private static function chartSvg($series, $opts, $narrow)
    {
        $fmt = isset($opts['fmt']) ? $opts['fmt'] : function ($v) {
            return fmt_usd($v);
        };
        $H = isset($opts['h']) ? (int) $opts['h'] : 260;
        // Narrow: 340 units across, so on a phone about one unit is one pixel and the 14 unit labels read at 13 px.
        $W = $narrow ? 340 : 760;
        if ($narrow) {
            $H = (int) round(max(180, $H * 0.85));
        }
        $font = $narrow ? 14 : 12;
        $ml = $narrow ? 10 : 58;
        $mr = $narrow ? 12 : 92;
        $mt = $narrow ? 22 : 12;
        $mb = $narrow ? 28 : 26;
        $lo = INF;
        $hi = -INF;
        $x0 = INF;
        $x1 = -INF;
        $n = 0;
        foreach ($series as $s) {
            foreach ($s['points'] as $p) {
                if ($p[1] === null) {
                    continue;
                }
                $lo = min($lo, $p[1]);
                $hi = max($hi, $p[1]);
                $x0 = min($x0, $p[0]);
                $x1 = max($x1, $p[0]);
                $n++;
            }
        }
        if ($n < 2 || $x1 <= $x0) {
            return '<p class="small muted">Not enough history yet.</p>';
        }
        if (!empty($opts['zero'])) {
            $lo = min(0, $lo);
        }
        if ($hi - $lo < 1e-12) {
            $hi = $lo + max(abs($lo) * 0.02, 1e-9);
        }
        $pad = ($hi - $lo) * 0.08;
        $lo = !empty($opts['zero']) ? $lo : $lo - $pad;
        $hi += $pad;
        $steps = $narrow ? 2 : 4;
        // The margins follow the widest axis label and end label (about 0.6 of the font size a character), so long
        // prices such as $0.0000035 are never cut off at the edge of the chart.
        $widest = 0;
        for ($i = 0; $i <= $steps; $i++) {
            $widest = max($widest, mb_strlen((string) $fmt($lo + ($hi - $lo) * $i / $steps)));
        }
        $ml = max($ml, (int) ceil($widest * $font * 0.6) + 14);
        if (!$narrow) {
            foreach ($series as $s) {
                $lastV = null;
                foreach ($s['points'] as $p) {
                    if ($p[1] !== null) {
                        $lastV = $p[1];
                    }
                }
                if ($lastV !== null) {
                    $mr = max($mr, (int) ceil(mb_strlen((string) (isset($s['short']) ? $s['short'] : $fmt($lastV))) * 7.8) + 16);
                }
            }
        }
        $X = function ($t) use ($x0, $x1, $ml, $mr, $W) {
            return round($ml + ($t - $x0) / ($x1 - $x0) * ($W - $ml - $mr), 1);
        };
        $Y = function ($v) use ($lo, $hi, $mt, $mb, $H) {
            return round($mt + (1 - ($v - $lo) / ($hi - $lo)) * ($H - $mt - $mb), 1);
        };
        $label = isset($opts['label']) ? $opts['label'] : 'Chart';
        $svg = '<svg class="am-chart ' . ($narrow ? 'am-chart-narrow' : 'am-chart-wide') . '" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . e($label) . '">';
        for ($i = 0; $i <= $steps; $i++) {
            $v = $lo + ($hi - $lo) * $i / $steps;
            $svg .= '<line class="g" x1="' . $ml . '" x2="' . ($W - $mr) . '" y1="' . $Y($v) . '" y2="' . $Y($v) . '"/><text x="' . ($ml - 8) . '" y="' . ($Y($v) + round($font / 3)) . '" text-anchor="end">' . e($fmt($v)) . '</text>';
        }
        $span = $x1 - $x0;
        $ticks = $narrow ? 2 : 5;
        for ($i = 0; $i <= $ticks; $i++) {
            $t = $x0 + $span * $i / $ticks;
            // On the narrow drawing the first and last dates line up with the plot's edges, so none is cut off.
            $anchor = $narrow ? ($i === 0 ? 'start' : ($i === $ticks ? 'end' : 'middle')) : 'middle';
            $svg .= '<text x="' . $X($t) . '" y="' . ($H - 7) . '" text-anchor="' . $anchor . '">' . e(gmdate($span > 400 * 86400 ? 'M Y' : 'M j', (int) $t)) . '</text>';
        }
        $ends = array();
        foreach ($series as $k => $s) {
            $d = '';
            $first = true;
            $last = null;
            foreach ($s['points'] as $p) {
                if ($p[1] === null) {
                    continue;
                }
                $d .= ($first ? 'M' : 'L') . $X($p[0]) . ' ' . $Y($p[1]);
                $first = false;
                $last = $p;
            }
            if ($last === null) {
                continue;
            }
            if ($k === 0 && !empty($opts['area'])) {
                $fp = null;
                foreach ($s['points'] as $p) {
                    if ($p[1] !== null) {
                        $fp = $p;
                        break;
                    }
                }
                $svg .= '<path class="area" d="' . $d . 'L' . $X($last[0]) . ' ' . $Y($lo) . 'L' . $X($fp[0]) . ' ' . $Y($lo) . 'Z" fill="' . $s['color'] . '"/>';
            }
            $svg .= '<path class="ln" d="' . $d . '" stroke="' . $s['color'] . '"/>'
                . '<circle class="end-dot" cx="' . $X($last[0]) . '" cy="' . $Y($last[1]) . '" r="4" fill="' . $s['color'] . '"/>';
            $txt = isset($s['short']) ? $s['short'] : $fmt($last[1]);
            if ($narrow) {
                $ends[] = array('y' => $Y($last[1]) - 10, 'x' => $X($last[0]), 'color' => $s['color'], 'text' => $txt);
            } else {
                $svg .= '<text class="end" x="' . ($X($last[0]) + 8) . '" y="' . ($Y($last[1]) + 4) . '" fill="' . $s['color'] . '">' . e($txt) . '</text>';
            }
        }
        if ($ends) {
            // Narrow: end labels sit above their dot, right-aligned to it, pushed apart so two never overlap.
            usort($ends, function ($a, $b) {
                return $a['y'] < $b['y'] ? -1 : 1;
            });
            $prev = -INF;
            foreach ($ends as $en) {
                $y = max($en['y'], $prev + $font + 2, $font);
                $prev = $y;
                $svg .= '<text class="end" x="' . $en['x'] . '" y="' . round($y, 1) . '" text-anchor="end" fill="' . $en['color'] . '">' . e($en['text']) . '</text>';
            }
        }
        // Hover and tap columns: about 40 across (20 on the narrow drawing), each listing every series at its nearest point.
        $cols = $narrow ? 20 : 40;
        $cw = ($W - $ml - $mr) / $cols;
        for ($i = 0; $i < $cols; $i++) {
            $t = $x0 + $span * ($i + 0.5) / $cols;
            $parts = array();
            foreach ($series as $s) {
                $best = null;
                foreach ($s['points'] as $p) {
                    if ($p[1] !== null && ($best === null || abs($p[0] - $t) < abs($best[0] - $t))) {
                        $best = $p;
                    }
                }
                if ($best) {
                    $parts[] = $s['name'] . ' ' . $fmt($best[1]);
                }
            }
            $svg .= '<rect class="hit" x="' . round($ml + $i * $cw, 1) . '" y="' . $mt . '" width="' . round($cw, 1) . '" height="' . ($H - $mt - $mb) . '" data-tip="' . e(gmdate($span > 3 * 86400 ? 'M j, Y' : 'M j, H:i \U\T\C', (int) $t) . ': ' . implode(', ', $parts)) . '"/>';
        }
        return $svg . '</svg>';
    }
}
