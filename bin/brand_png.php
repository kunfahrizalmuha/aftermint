<?php
// Writes the HTML sources for the brand PNGs (icons, Open Graph card, X avatar and banner) into a folder, with the
// real survival curve from the census. A headless browser then renders each one at its exact size.
// Usage: php bin/brand_png.php <out_dir> [board.json]
//   board.json: the census of another copy (for example the live site's /api/board), so the images carry its numbers.
require __DIR__ . '/../app/bootstrap.php';

$out = isset($argv[1]) ? rtrim($argv[1], '/\\') : sys_get_temp_dir() . '/aftermint-brand';
@mkdir($out, 0775, true);
$root = str_replace('\\', '/', AM_ROOT);
$font = 'file:///' . ltrim($root, '/') . '/assets/fonts/';

$b = isset($argv[2]) ? json_decode((string) file_get_contents($argv[2]), true) : Stats::board();
$w = $b['ranges']['week'];
$all = $w['all'];
$n = (int) $all['n'];
$hl = $all['half_life'];
$day = gmdate('F j, Y', $w['from']);
$dayEnd = gmdate('F j', $w['to'] - 1);
$span = gmdate('M j', $w['from']) === gmdate('M j', $w['to'] - 1) ? $day : gmdate('M j', $w['from']) . ' to ' . $dayEnd . ', ' . gmdate('Y', $w['from']);
$curve = $all['curve'];

$INK = '#171d26';
$PAPER = '#f9fafc';
$ALIVE = '#0a924b';
$MUTED = '#535861';
$RULE = '#dfe3e8';

// The mark, from bin/brand.py (keep in step).
$steps = 'M8 12 H15 V24 H22 V30 H28 V33 H37.5';
$dotC = array(37.5, 33, 4.2);
$sw = 3.4;
$markInner = function ($line = '#f9fafc', $dot = '#0a924b') use ($steps, $dotC, $sw) {
    return '<path d="' . $steps . '" fill="none" stroke="' . $line . '" stroke-width="' . $sw . '" stroke-linejoin="miter"/><circle cx="' . $dotC[0] . '" cy="' . $dotC[1] . '" r="' . $dotC[2] . '" fill="' . $dot . '"/>';
};
$lockup = file_get_contents(AM_ROOT . '/assets/brand/aftermint-lockup.svg');
$lockupDark = file_get_contents(AM_ROOT . '/assets/brand/aftermint-lockup-dark.svg');

// Survival curve on a log time axis, 1 second to 3 days, as a step line.
$curveSvg = function ($W, $H, $opt = array()) use ($curve, $INK, $ALIVE, $MUTED, $RULE) {
    $o = array_merge(array('ink' => $INK, 'muted' => $MUTED, 'rule' => $RULE, 'dot' => $ALIVE, 'stroke' => 3.5, 'labels' => true, 'font' => 18, 'pad' => array(60, 16, 40, 16), 'hl' => null, 'curve' => null), $opt);
    if ($o['curve'] !== null) {
        $curve = $o['curve'];
    }
    list($pl, $pt, $pb, $pr) = $o['pad'];
    $t0 = 1;
    $t1 = 259200;
    $X = function ($t) use ($t0, $t1, $W, $pl, $pr) {
        $t = max($t0, min($t1, $t));
        return $pl + (log($t) - log($t0)) / (log($t1) - log($t0)) * ($W - $pl - $pr);
    };
    $Y = function ($s) use ($H, $pt, $pb) {
        return $pt + (1 - $s) * ($H - $pt - $pb);
    };
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $W . ' ' . $H . '" width="' . $W . '" height="' . $H . '">';
    if ($o['labels']) {
        foreach (array(array(1, '100%'), array(0.5, '50%'), array(0, '0%')) as $row) {
            list($s, $lab) = $row;
            $svg .= '<line x1="' . $pl . '" x2="' . ($W - $pr) . '" y1="' . $Y($s) . '" y2="' . $Y($s) . '" stroke="' . $o['rule'] . '" stroke-width="1.5"' . ($s == 0.5 ? ' stroke-dasharray="6 6"' : '') . '/>';
            $svg .= '<text x="' . ($pl - 10) . '" y="' . ($Y($s) + 6) . '" text-anchor="end" font-size="' . $o['font'] . '" fill="' . $o['muted'] . '">' . $lab . '</text>';
        }
        foreach (array(array(1, '1 sec', 'start'), array(60, '1 min', 'middle'), array(3600, '1 hour', 'middle'), array(259200, '3 days', 'end')) as $row) {
            $svg .= '<text x="' . $X($row[0]) . '" y="' . ($H - 8) . '" text-anchor="' . $row[2] . '" font-size="' . $o['font'] . '" fill="' . $o['muted'] . '">' . $row[1] . '</text>';
        }
    }
    $d = '';
    $prev = null;
    foreach ($curve as $p) {
        if ($p[0] > $t1) {
            break;
        }
        $x = $X(max(1, $p[0]));
        $y = $Y($p[1]);
        if ($prev === null) {
            $d = 'M' . round($X(1), 1) . ' ' . round($y, 1);
        } else {
            $d .= ' H' . round($x, 1) . ' V' . round($y, 1);
        }
        $prev = $p;
    }
    $lastY = $Y($prev[1]);
    $d .= ' H' . round($X($t1), 1);
    $svg .= '<path d="' . $d . '" fill="none" stroke="' . $o['ink'] . '" stroke-width="' . $o['stroke'] . '" stroke-linejoin="miter"/>';
    $svg .= '<circle cx="' . round($X($t1), 1) . '" cy="' . round($lastY, 1) . '" r="' . ($o['stroke'] * 2.2) . '" fill="' . $o['dot'] . '"/>';
    if ($o['hl']) {
        // Where the curve crosses 50%: the half-life, marked and labeled.
        $hx = round($X($o['hl'][0]), 1);
        $hy = round($Y(0.5), 1);
        $svg .= '<circle cx="' . $hx . '" cy="' . $hy . '" r="' . ($o['stroke'] * 1.7) . '" fill="' . $o['ink'] . '"/>';
        $svg .= '<text x="' . ($hx + 14) . '" y="' . ($hy - 12) . '" font-size="' . ($o['font'] + 1) . '" font-weight="700" fill="' . $o['ink'] . '">' . $o['hl'][1] . '</text>';
    }
    return $svg . '</svg>';
};

$head = function ($w, $h, $bg) use ($font) {
    return '<!doctype html><html><head><meta charset="utf-8"><style>'
        . '@font-face{font-family:RHD;src:url(' . $font . 'red-hat-display.woff2) format("woff2");font-weight:300 900}'
        . '@font-face{font-family:RHT;src:url(' . $font . 'red-hat-text.woff2) format("woff2");font-weight:300 700}'
        . 'html,body{margin:0;width:' . $w . 'px;height:' . $h . 'px;overflow:hidden;background:' . $bg . '}'
        . 'body{font-family:RHT,system-ui;-webkit-font-smoothing:antialiased}svg text{font-family:RHT,system-ui}'
        . '</style></head><body>';
};
$fmtHl = $hl !== null ? ($hl < 3600 ? rtrim(rtrim(number_format($hl / 60, 1), '0'), '.') . ' minutes' : rtrim(rtrim(number_format($hl / 3600, 1), '0'), '.') . ' hours') : 'minutes';

$files = array();

// Icons: transparent rounded square for general use, full-bleed for platforms that mask (iOS, Android maskable).
$icon = function ($size, $bleed, $scale = 1.0) use ($head, $markInner, $INK) {
    $inner = $markInner();
    if ($bleed) {
        $pad = (48 - 48 * $scale) / 2;
        $g = '<g transform="translate(' . $pad . ' ' . $pad . ') scale(' . $scale . ')">' . $inner . '</g>';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="' . $size . '" height="' . $size . '"><rect width="48" height="48" fill="' . $INK . '"/>' . $g . '</svg>';
    } else {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="' . $size . '" height="' . $size . '"><rect width="48" height="48" rx="10" fill="' . $INK . '"/>' . $inner . '</svg>';
    }
    return $head($size, $size, 'transparent') . $svg . '</body></html>';
};
$files['icon-192'] = array($icon(192, false), 192, 192, true);
$files['icon-512'] = array($icon(512, false), 512, 512, true);
$files['icon-maskable-512'] = array($icon(512, true, 0.78), 512, 512, false);
$files['apple-touch-icon'] = array($icon(180, true, 0.86), 180, 180, false);
$files['x-avatar'] = array($icon(400, true, 0.74), 400, 400, false);
// Favicon PNG fallback uses the bold small geometry.
$small = file_get_contents(AM_ROOT . '/assets/brand/aftermint-mark-small.svg');
// Only the root svg's size changes; the shapes inside keep their 48 unit geometry.
$small32 = preg_replace('/^<svg([^>]*?) width="48" height="48"/', '<svg$1 width="32" height="32"', $small, 1);
$files['favicon-32'] = array($head(32, 32, 'transparent') . $small32 . '</body></html>', 32, 32, true);

// Open Graph card, 1200 x 630.
$og = $head(1200, 630, $PAPER)
    . '<div style="position:absolute;inset:0;padding:64px 72px;box-sizing:border-box;display:grid;grid-template-columns:520px 1fr;gap:48px;align-items:center">'
    . '<div style="display:grid;gap:28px;align-content:center">'
    . '<div style="height:52px">' . str_replace('height="48"', 'height="52"', preg_replace('/width="[0-9.]+"/', 'width="232"', $lockup, 1)) . '</div>'
    . '<div style="font-family:RHD;font-weight:780;font-size:58px;line-height:1.04;letter-spacing:-0.025em;text-wrap:balance;color:' . $INK . '">What happens to Solana tokens after launch</div>'
    . '<div style="font-size:25px;line-height:1.4;text-wrap:balance;color:' . $MUTED . '">Half of the ' . number_format($n) . ' tokens launched on ' . e($span) . ' stopped trading within ' . e($fmtHl) . '.</div>'
    . '</div>'
    . '<div style="display:grid;gap:10px">'
    . '<div style="font-size:19px;font-weight:600;color:' . $INK . '">Share still trading, by time since launch</div>'
    . $curveSvg(536, 380, array('font' => 17, 'hl' => array($hl, 'half gone in ' . $fmtHl)))
    . '<div style="font-size:16px;color:' . $MUTED . '">Every Solana launchpad token, measured three days after launch. Data provided by Coingecko.</div>'
    . '</div></div></body></html>';
$files['og'] = array($og, 1200, 630, false);

// X banner, 1500 x 500. The avatar covers the lower left on profiles, so the content sits right of it.
$banner = $head(1500, 500, $PAPER)
    . '<div style="position:absolute;left:440px;right:72px;top:0;bottom:0;display:grid;grid-template-columns:1fr 500px;gap:48px;align-items:center">'
    . '<div style="display:grid;gap:18px">'
    . '<div style="height:44px">' . str_replace('height="48"', 'height="44"', preg_replace('/width="[0-9.]+"/', 'width="196"', $lockup, 1)) . '</div>'
    . '<div style="font-family:RHD;font-weight:780;font-size:44px;line-height:1.06;letter-spacing:-0.025em;text-wrap:balance;color:' . $INK . '">What happens to Solana tokens after launch</div>'
    . '<div style="font-size:21px;line-height:1.4;color:' . $MUTED . '">Survival, graduation and real liquidity for every launchpad token. Built on Coingecko data.</div>'
    . '</div>'
    . $curveSvg(500, 320, array('font' => 15, 'stroke' => 3.2, 'hl' => array($hl, 'half gone in ' . $fmtHl)))
    . '</div>'
    . '</body></html>';
$files['x-banner'] = array($banner, 1500, 500, false);

// Blink icon for the Reclaim Solana Action, 1080 x 1080: empty token accounts, one still alive (the only green).
$cells = '';
for ($i = 0; $i < 24; $i++) {
    $alive = $i === 21;
    $cells .= '<div style="aspect-ratio:1;border-radius:12px;border:3px ' . ($alive ? 'solid ' . $INK : 'dashed #b9c0c9') . ';display:grid;place-items:center;background:' . ($alive ? '#fff' : 'transparent') . '">'
        . ($alive ? '<span style="width:26px;height:26px;border-radius:50%;background:' . $ALIVE . '"></span>' : '<span style="font:600 17px RHT;color:#8a929c">0.002</span>') . '</div>';
}
$blink = $head(1080, 1080, $PAPER)
    . '<div style="position:absolute;inset:0;padding:76px 80px;box-sizing:border-box;display:grid;grid-template-rows:auto auto 1fr auto;gap:34px">'
    . '<div style="height:52px">' . str_replace('height="48"', 'height="52"', preg_replace('/width="[0-9.]+"/', 'width="232"', $lockup, 1)) . '</div>'
    . '<div style="font-family:RHD;font-weight:780;font-size:78px;line-height:1.02;letter-spacing:-0.03em;text-wrap:balance;color:' . $INK . '">Reclaim the SOL your dead tokens left behind</div>'
    . '<div style="display:grid;grid-template-columns:repeat(8,1fr);gap:14px;align-content:center">' . $cells . '</div>'
    . '<div style="font-size:30px;line-height:1.35;color:' . $MUTED . ';text-wrap:balance">Every empty token account locks about <b style="color:' . $INK . '">0.002 SOL</b>. Half of new launchpad tokens stop trading within ' . e($fmtHl) . '. Close the empty accounts, keep the SOL.</div>'
    . '</div></body></html>';
$files['blink-reclaim'] = array($blink, 1080, 1080, false);

// Telegram bot: profile photo (JPEG, shown as a circle, so the mark sits well inside), the banner above the bot's
// menu (2:1, read at phone width, so the type is large) and the intro picture for @BotFather (16:9).
$files['tg-avatar'] = array($icon(640, true, 0.7), 640, 640, false, 'jpeg');
$tgBanner = function ($W, $H) use ($head, $lockup, $curveSvg, $INK, $MUTED, $PAPER, $RULE, $fmtHl, $n, $hl) {
    $pill = function ($t, $on = false) use ($INK, $RULE) {
        return '<span style="display:inline-flex;align-items:center;padding:10px 22px;border-radius:999px;border:2px solid ' . ($on ? $INK : $RULE) . ';background:' . ($on ? $INK : '#fff')
            . ';color:' . ($on ? '#f9fafc' : $INK) . ';font:600 26px RHT">' . $t . '</span>';
    };
    return $head($W, $H, $PAPER)
        . '<div style="position:absolute;inset:0;padding:60px 72px;box-sizing:border-box;display:grid;grid-template-columns:1fr 450px;gap:48px;align-items:center">'
        . '<div style="display:grid;gap:26px;align-content:center">'
        . '<div style="display:flex;align-items:center;gap:18px;height:56px">' . str_replace('height="48"', 'height="54"', preg_replace('/width="[0-9.]+"/', 'width="244"', $lockup, 1))
        . '<span style="font:700 22px RHT;color:#fff;background:#229ed9;border-radius:999px;padding:7px 16px">on Telegram</span></div>'
        . '<div style="font-family:RHD;font-weight:780;font-size:74px;line-height:1.02;letter-spacing:-0.03em;color:' . $INK . ';text-wrap:balance">Will this Solana token last?</div>'
        . '<div style="font-size:30px;line-height:1.35;color:' . $MUTED . ';text-wrap:balance">Paste any address: survival, census odds and a risk read in seconds.</div>'
        . '<div style="display:flex;flex-wrap:wrap;gap:12px">' . $pill('Check', true) . $pill('Watch') . $pill('Ask') . $pill('Explore') . '</div>'
        . '</div>'
        . '<div style="display:grid;gap:14px">'
        . '<div style="font:700 25px/1.3 RHT;color:' . $INK . ';text-wrap:balance">Half of ' . number_format($n) . ' launches stopped trading within ' . e($fmtHl) . '</div>'
        . $curveSvg(450, 330, array('font' => 20, 'stroke' => 4.2, 'pad' => array(62, 14, 44, 14), 'hl' => array($hl, 'half gone')))
        . '<div style="font-size:19px;color:' . $MUTED . '">Share still trading, by time since launch. Data provided by Coingecko.</div>'
        . '</div></div></body></html>';
};
$files['tg-banner'] = array($tgBanner(1280, 640), 1280, 640, false, 'jpeg');
$files['tg-intro'] = array($tgBanner(1280, 720), 1280, 720, false, 'jpeg');

// README banner on GitHub, 1600 x 640: the product question, the three parts of the track, the whole census.
$whole = $b['ranges']['all'];
$wa = $whole['all'];
$wHl = $wa['half_life'];
$wHlText = $wHl !== null ? ($wHl < 3600 ? rtrim(rtrim(number_format($wHl / 60, 1), '0'), '.') . ' minutes' : rtrim(rtrim(number_format($wHl / 3600, 1), '0'), '.') . ' hours') : 'minutes';
$wSpan = gmdate('M j', $whole['from']) . ' to ' . gmdate('M j, Y', $whole['to'] - 1);
$chip = function ($t, $c) {
    return '<span style="display:inline-flex;align-items:center;gap:10px;padding:10px 20px;border-radius:999px;background:#fff;border:2px solid #dfe3e8;font:700 24px RHT;color:#171d26">'
        . '<span style="width:12px;height:12px;border-radius:50%;background:' . $c . '"></span>' . $t . '</span>';
};
$readme = $head(1600, 640, $PAPER)
    . '<div style="position:absolute;inset:0;padding:64px 80px;box-sizing:border-box;display:grid;grid-template-columns:1fr 600px;gap:64px;align-items:center">'
    . '<div style="display:grid;gap:26px;align-content:center">'
    . '<div style="height:56px">' . str_replace('height="48"', 'height="56"', preg_replace('/width="[0-9.]+"/', 'width="252"', $lockup, 1)) . '</div>'
    . '<div style="font-family:RHD;font-weight:780;font-size:78px;line-height:1.02;letter-spacing:-0.03em;color:' . $INK . ';text-wrap:balance">Will this Solana coin last?</div>'
    . '<div style="font-size:29px;line-height:1.38;color:' . $MUTED . ';text-wrap:balance">A survival census of every Solana launchpad token, with the market around it, in plain words. Built on Coingecko data.</div>'
    . '<div style="display:flex;flex-wrap:wrap;gap:12px">' . $chip('Analytics', '#2f6fde') . $chip('Data', $ALIVE) . $chip('Media', '#d9622b') . '</div>'
    . '</div>'
    . '<div style="display:grid;gap:14px">'
    . '<div style="font:700 26px/1.3 RHT;color:' . $INK . ';text-wrap:balance">Half of ' . number_format((int) $wa['n']) . ' launches stopped trading within ' . e($wHlText) . '</div>'
    . $curveSvg(600, 380, array('font' => 20, 'stroke' => 4.2, 'pad' => array(64, 16, 44, 16), 'hl' => array($wHl, 'half gone'), 'curve' => $wa['curve']))
    . '<div style="font-size:19px;color:' . $MUTED . '">Share still trading, by time since launch. Census ' . e($wSpan) . ', 16 launchpads. Data provided by Coingecko.</div>'
    . '</div></div></body></html>';
$files['readme-banner'] = array($readme, 1600, 640, false);

$list = array();
foreach ($files as $name => $f) {
    file_put_contents($out . '/' . $name . '.html', $f[0]);
    $list[] = array('name' => $name, 'w' => $f[1], 'h' => $f[2], 'transparent' => $f[3], 'format' => isset($f[4]) ? $f[4] : 'png');
}
file_put_contents($out . '/list.json', json_encode($list));
echo 'wrote ', count($files), ' pages to ', $out, "\n";
