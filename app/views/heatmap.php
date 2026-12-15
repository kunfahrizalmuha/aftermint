<?php
$d = $data;
$age = time() - $d['updated'];
$fields = array('d1' => array('ch24', 'Last 24 hours'), 'd7' => array('ch7', 'Last 7 days'), 'd30' => array('ch30', 'Last 30 days'));
$scale = array(
    array(-INF, -0.2, '#9f1d1d', '#fff', 'down 20% or more'),
    array(-0.2, -0.08, '#d64545', '#fff', 'down 8 to 20%'),
    array(-0.08, -0.02, '#f2b2b2', '#3a0d0d', 'down 2 to 8%'),
    array(-0.02, 0.02, '#cfd4dd', '#1b2029', 'flat, within 2%'),
    array(0.02, 0.08, '#a8dcbc', '#0d2a18', 'up 2 to 8%'),
    array(0.08, 0.2, '#2f9e5f', '#fff', 'up 8 to 20%'),
    array(0.2, INF, '#16693c', '#fff', 'up 20% or more'),
);
$color = function ($x) use ($scale) {
    if ($x === null) {
        return array('#cfd4dd', '#1b2029');
    }
    foreach ($scale as $s) {
        if ($x >= $s[0] && $x < $s[1]) {
            return array($s[2], $s[3]);
        }
    }
    return array('#cfd4dd', '#1b2029');
};
// Build the groups once: per sector, its 10 largest tokens and the rest as "others".
$groups = array();
foreach ($d['groups'] as $k => $rows) {
    $sec = isset($d['sectors'][$k]) ? $d['sectors'][$k] : array('name' => 'Other');
    $items = array();
    $other = array('mcap' => 0.0, 'w' => array('ch24' => 0.0, 'ch7' => 0.0, 'ch30' => 0.0), 'n' => 0);
    foreach ($rows as $i => $r) {
        if ($i < 10) {
            $items[] = array('value' => $r['mcap'], 'id' => $r['id'], 'label' => $r['symbol'], 'name' => $r['name'], 'mcap' => $r['mcap'], 'ch24' => $r['ch24'], 'ch7' => $r['ch7'], 'ch30' => $r['ch30']);
        } else {
            $other['mcap'] += $r['mcap'];
            $other['n']++;
            foreach (array('ch24', 'ch7', 'ch30') as $f) {
                $other['w'][$f] += $r[$f] === null ? 0 : $r[$f] * $r['mcap'];
            }
        }
    }
    if ($other['n']) {
        $items[] = array('value' => $other['mcap'], 'id' => null, 'label' => '+' . $other['n'], 'name' => $other['n'] . ' smaller ' . $sec['name'] . ' tokens', 'mcap' => $other['mcap'],
            'ch24' => $other['w']['ch24'] / $other['mcap'], 'ch7' => $other['w']['ch7'] / $other['mcap'], 'ch30' => $other['w']['ch30'] / $other['mcap']);
    }
    $total = 0.0;
    foreach ($rows as $r) {
        $total += $r['mcap'];
    }
    $groups[] = array('value' => $total, 'key' => $k, 'name' => $sec['name'], 'items' => $items);
}
$render = function ($field, $W, $H) use ($groups, $color) {
    $svg = '<svg class="heatmap" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Heatmap of Solana tokens by market cap and price change">';
    foreach (Research::treemap($groups, 0, 0, $W, $H) as $g) {
        $pad = 2;
        $head = $g['h'] > 70 && $g['w'] > 90 ? 18 : 0;
        $svg .= '<g class="hm-sec"><rect class="hm-sec-bg" x="' . round($g['x'], 1) . '" y="' . round($g['y'], 1) . '" width="' . round($g['w'], 1) . '" height="' . round($g['h'], 1) . '"/>';
        if ($head) {
            $svg .= '<text class="hm-sec-name" x="' . round($g['x'] + 6, 1) . '" y="' . round($g['y'] + 13, 1) . '">' . e(mb_strimwidth($g['name'], 0, (int) max(4, $g['w'] / 7), '...')) . '</text>';
        }
        $tiles = Research::treemap($g['items'], $g['x'] + $pad, $g['y'] + $pad + $head, max(1, $g['w'] - 2 * $pad), max(1, $g['h'] - 2 * $pad - $head));
        foreach ($tiles as $t) {
            $v = $t[$field] === null ? null : $t[$field] / 100;
            list($bg, $ink) = $color($v);
            $tip = $t['name'] . ' (' . $g['name'] . '): ' . ($v === null ? 'no change listed' : fmt_chg($v, abs($v) < 0.1 ? 1 : 0)) . ', market cap ' . fmt_usd($t['mcap']);
            $x = round($t['x'] + 1, 1);
            $y = round($t['y'] + 1, 1);
            $w = round(max(0, $t['w'] - 2), 1);
            $h = round(max(0, $t['h'] - 2), 1);
            $cell = '<rect x="' . $x . '" y="' . $y . '" width="' . $w . '" height="' . $h . '" rx="3" fill="' . $bg . '" data-tip="' . e($tip) . '"/>';
            if ($w > 34 && $h > 20) {
                $fs = min(20, max(10, min($w / 5, $h / 3)));
                $cell .= '<text x="' . round($x + $w / 2, 1) . '" y="' . round($y + $h / 2 + ($h > 38 ? -2 : $fs / 3), 1) . '" fill="' . $ink . '" font-size="' . round($fs, 1) . '" text-anchor="middle" font-weight="700">' . e(mb_strimwidth($t['label'], 0, (int) max(3, $w / ($fs * 0.62)), '')) . '</text>';
                if ($h > 38 && $v !== null) {
                    $cell .= '<text x="' . round($x + $w / 2, 1) . '" y="' . round($y + $h / 2 + $fs * 0.85, 1) . '" fill="' . $ink . '" font-size="' . round(max(9, $fs * 0.68), 1) . '" text-anchor="middle">' . e(fmt_chg($v)) . '</text>';
                }
            }
            $svg .= $t['id'] ? '<a href="' . e(am_url('/coin/' . rawurlencode($t['id']))) . '">' . $cell . '</a>' : $cell;
        }
        $svg .= '</g>';
    }
    return $svg . '</svg>';
};
// Movers for the side lists, by period.
$all = array();
foreach ($d['groups'] as $rows) {
    foreach ($rows as $r) {
        if ($r['mcap'] >= 5e6) {
            $all[] = $r;
        }
    }
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('grid') ?>Research</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span></p>
    <h1 class="h-row"><?= Display::hi('grid', 'green') ?>Solana market heatmap</h1>
    <p class="lede">Every Solana token at a glance: each box is a token, sized by market cap and grouped by sector, colored by its price change. Tap a box to open its page; on a computer, hover it for the numbers.</p>
  </header>
</div>
<section class="section" aria-labelledby="hm-h" style="border-top:0;padding-top:0">
  <div class="container">
    <div class="tabs" data-tabs>
      <h2 id="hm-h" class="sr-only">Heatmap</h2>
      <div class="hm-bar">
        <div class="seg" role="tablist" aria-label="Period">
          <?php foreach ($fields as $k => $f): ?><button type="button" role="tab" aria-selected="<?= $k === 'd1' ? 'true' : 'false' ?>" data-tab-btn="<?= $k ?>"><?= e($f[1]) ?></button><?php endforeach; ?>
        </div>
        <ul class="hm-scale" aria-label="Color scale">
          <?php foreach ($scale as $s): ?><li><i style="background:<?= $s[2] ?>"></i><?= e($s[4]) ?></li><?php endforeach; ?>
        </ul>
      </div>
      <?php foreach ($fields as $k => $f): ?>
        <div data-tab-panel="<?= $k ?>"<?= $k === 'd1' ? '' : ' hidden' ?>>
          <div class="hm-wide"><?= $render($f[0], 1200, 680) ?></div>
          <div class="hm-tall"><?= $render($f[0], 600, 1100) ?></div>
          <?php
          $f0 = $f[0];
          $up = array_values(array_filter($all, function ($r) use ($f0) { return $r[$f0] !== null; }));
          usort($up, function ($a, $b) use ($f0) { return $b[$f0] < $a[$f0] ? -1 : 1; });
          $bars = array();
          foreach (array_slice($up, 0, 6) as $r) {
              $bars[] = array($r['symbol'], max(0.1, $r[$f0]), $r[$f0] >= 0 ? 'var(--alive)' : 'var(--danger)', fmt_chg($r[$f0] / 100));
          }
          ?>
          <div class="hm-foot">
            <p class="small muted"><?= e($f[1]) ?>: <?= fmt_int(count($all)) ?> tokens with $5M or more of market cap. <?= Display::attribution() ?>.</p>
            <?= Display::shareButton(array('kicker' => 'Solana heatmap, ' . strtolower($f[1]), 'title' => 'Solana tokens, ' . strtolower($f[1]) . ': the biggest movers', 'bars' => $bars, 'file' => 'aftermint-heatmap-' . $k, 'url' => am_abs('/heatmap')), 'Share image', 'btn btn-ghost btn-sm') ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
