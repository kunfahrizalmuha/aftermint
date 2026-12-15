<?php
$d = $data;
$R = $d['rows'];
$coin = function ($id) { return am_url('/coin/' . rawurlencode($id)); };
// Scatter: beta (x) against 7 day return (y).
$W = 760; $H = 420; $ml = 54; $mr = 20; $mt = 16; $mb = 40;
$bx = array_map(function ($r) { return $r['beta']; }, $R);
$ry = array_map(function ($r) { return $r['r7']; }, $R);
sort($bx);
sort($ry);
// Scale to the middle 94% of tokens; the few outliers sit pinned to the edge (their bubble keeps the exact value).
$q = function ($xs, $p) { return $xs[(int) max(0, min(count($xs) - 1, round($p * (count($xs) - 1))))]; };
$x0 = min(0, floor($q($bx, 0.03) * 2) / 2); $x1 = max(2, ceil($q($bx, 0.97) * 2) / 2);
$y0 = floor(min($q($ry, 0.03), $d['sol_r7']) * 10) / 10; $y1 = ceil(max($q($ry, 0.97), 0.05) * 10) / 10;
$X = function ($v) use ($x0, $x1, $ml, $mr, $W) { $v = max($x0, min($x1, $v)); return round($ml + ($v - $x0) / ($x1 - $x0) * ($W - $ml - $mr), 1); };
$Y = function ($v) use ($y0, $y1, $mt, $mb, $H) { return round($mt + (1 - (max($y0, min($y1, $v)) - $y0) / ($y1 - $y0)) * ($H - $mt - $mb), 1); };
$svg = '<svg class="am-chart scatter" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Beta against 7 day return for Solana tokens">';
for ($v = ceil($y0 * 10) / 10; $v <= $y1 + 1e-9; $v += 0.1) {
    $svg .= '<line class="g" x1="' . $ml . '" x2="' . ($W - $mr) . '" y1="' . $Y($v) . '" y2="' . $Y($v) . '"/><text x="' . ($ml - 8) . '" y="' . ($Y($v) + 4) . '" text-anchor="end">' . e(fmt_chg($v)) . '</text>';
}
for ($v = ceil($x0 * 2) / 2; $v <= $x1 + 1e-9; $v += 0.5) {
    $svg .= '<text x="' . $X($v) . '" y="' . ($H - 18) . '" text-anchor="middle">' . e(rtrim(rtrim(number_format($v, 1), '0'), '.')) . '</text>';
}
$svg .= '<text x="' . (($ml + $W - $mr) / 2) . '" y="' . ($H - 2) . '" text-anchor="middle">Beta to SOL (how much it moves when SOL moves)</text>';
$svg .= '<line class="ref" x1="' . $X(1) . '" x2="' . $X(1) . '" y1="' . $mt . '" y2="' . ($H - $mb) . '"/><text class="ref-t" x="' . ($X(1) + 4) . '" y="' . ($mt + 10) . '">beta 1</text>';
$svg .= '<line class="ref" x1="' . $ml . '" x2="' . ($W - $mr) . '" y1="' . $Y($d['sol_r7']) . '" y2="' . $Y($d['sol_r7']) . '"/><text class="ref-t" x="' . ($W - $mr - 4) . '" y="' . ($Y($d['sol_r7']) - 5) . '" text-anchor="end">SOL ' . e(fmt_chg($d['sol_r7'])) . '</text>';
foreach ($R as $r) {
    $rad = max(3.5, min(11, sqrt($r['mcap'] / 2e6)));
    $svg .= '<a href="' . e($coin($r['id'])) . '"><circle cx="' . $X($r['beta']) . '" cy="' . $Y($r['r7']) . '" r="' . round($rad, 1) . '" fill="' . $r['color'] . '" fill-opacity=".75" stroke="var(--raised)" stroke-width="1.5" data-tip="' . e($r['symbol'] . ' (' . $r['sector_name'] . '): beta ' . number_format($r['beta'], 2) . ', correlation ' . number_format($r['corr'], 2) . ', 7 days ' . fmt_chg($r['r7']) . ', market cap ' . fmt_usd($r['mcap'])) . '"/></a>';
}
$svg .= '</svg>';
$listRow = function ($r, $val) use ($coin) {
    return '<li><a class="tok-cell" href="' . e($coin($r['id'])) . '">' . Display::avatar($r, 26) . '<span><b>' . e($r['symbol']) . '</b><small>' . e($r['sector_name']) . ', ' . e(fmt_usd($r['mcap'])) . '</small></span></a><span class="mv">' . $val . '</span></li>';
};
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('pulse') ?>Research</span><span><?= count($R) ?> tokens with $5M+ market cap</span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('pulse', 'orange') ?>Risk and beta to SOL</h1>
    <p class="lede">When SOL moves, what do Solana tokens do? Beta says how much a token moves for each 1% SOL moves; correlation says how reliably it follows. Together they show which tokens amplify SOL and which go their own way.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= number_format($d['median_beta'], 2) ?></b><span>median beta: the typical token moves this much for each 1% SOL moves</span></div>
    <div><b class="num"><?= number_format($d['median_corr'], 2) ?></b><span>median correlation with SOL (1 = moves in lockstep)</span></div>
    <div><b class="num"><?= (int) $d['tight'] ?></b><span>tokens track SOL closely (correlation 0.7 or more)</span></div>
    <div><b class="num"><?= e(fmt_pct($d['sol_vol_day'])) ?></b><span>SOL's typical daily move this week</span></div>
  </div>
</div>

<section class="section" aria-labelledby="sc-h">
  <div class="container">
    <div class="section-head"><div><h2 id="sc-h" class="h-row"><?= Display::hi('grid', 'blue') ?>Beta against this week's return</h2><p>Each dot is a token, sized by market cap and colored by sector. Right of the line moves more than SOL; above SOL's line did better than SOL. Tap a dot to open its token; on a computer, hover it for the numbers.</p></div></div>
    <div class="chart-box"><?= $svg ?></div>
    <p class="figure-foot"><span>4-hour prices over the last 7 days, from Coingecko sparklines.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="band" aria-labelledby="ls-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="ls-h" class="h-row"><?= Display::hi('fire', 'orange') ?>Amplifiers</h2><p>Highest beta: these move the most when SOL moves, in both directions.</p></div></div>
      <ol class="mover-list"><?php foreach (array_slice($d['high'], 0, 8) as $r) { echo $listRow($r, 'beta ' . number_format($r['beta'], 2)); } ?></ol>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('shield', 'green') ?>Their own way</h2><p>Lowest correlation: SOL's moves explain little of what these do.</p></div></div>
      <ol class="mover-list"><?php foreach (array_slice($d['low_corr'], 0, 8) as $r) { echo $listRow($r, 'corr ' . number_format($r['corr'], 2)); } ?></ol>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="se-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="se-h" class="h-row"><?= Display::hi('layers', 'purple') ?>By sector</h2><p>Median beta of each sector's tokens.</p></div></div>
      <ol class="vol-vs">
        <?php $mx = 0.01; foreach ($d['sectors'] as $s) { $mx = max($mx, abs($s['median'])); } foreach ($d['sectors'] as $s): ?>
          <li><span class="db-name"><span class="key key-sq" style="background:<?= $s['color'] ?>"></span><?= e($s['name']) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(2, round(abs($s['median']) / $mx * 100)) ?>%;background:<?= $s['color'] ?>"></i></span><span class="vv-num"><?= number_format($s['median'], 2) ?><small><?= (int) $s['n'] ?> tokens</small></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div class="prose">
      <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
      <p class="small">From the 7 day price sparklines in Coingecko <code>/coins/markets</code>, one price every 4 hours: about 42 returns per token, compared with SOL's over the same hours. Beta = covariance with SOL / SOL's variance. Correlation runs from -1 to 1. A week is a short window, so treat these as this week's behavior, not a fixed trait.</p>
      <p class="small"><b>What it means.</b> In a falling market, a beta of 2 doubles the fall. Low-correlation tokens are where SOL's direction matters least.</p>
      <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
    </div>
  </div>
</section>
