<?php
$d = $data;
$R = $d['rows'];
$coin = function ($id) { return am_url('/coin/' . rawurlencode($id)); };
$Q = array(
    'accumulation' => array('Accumulation', 'More holders, lower price', 'var(--s1)'),
    'momentum' => array('Momentum', 'More holders, higher price', 'var(--alive)'),
    'distribution' => array('Distribution', 'Fewer holders, higher price', 'var(--s4)'),
    'exit' => array('Exit', 'Fewer holders, lower price', 'var(--danger)'),
);
// Quadrant scatter: holder growth (x) against price change (y), 30 days. Clamped so a few outliers do not flatten the rest.
$W = 760; $H = 420; $ml = 54; $mr = 20; $mt = 16; $mb = 40;
$cl = function ($v, $lo, $hi) { return max($lo, min($hi, $v)); };
$x0 = -0.2; $x1 = 0.4; $y0 = -0.8; $y1 = 0.8;
$X = function ($v) use ($x0, $x1, $ml, $mr, $W, $cl) { return round($ml + ($cl($v, $x0, $x1) - $x0) / ($x1 - $x0) * ($W - $ml - $mr), 1); };
$Y = function ($v) use ($y0, $y1, $mt, $mb, $H, $cl) { return round($mt + (1 - ($cl($v, $y0, $y1) - $y0) / ($y1 - $y0)) * ($H - $mt - $mb), 1); };
$svg = '<svg class="am-chart scatter" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Holder growth against price change over 30 days">';
foreach (array(-0.8, -0.4, 0, 0.4, 0.8) as $v) {
    $svg .= '<line class="' . ($v == 0 ? 'ref' : 'g') . '" x1="' . $ml . '" x2="' . ($W - $mr) . '" y1="' . $Y($v) . '" y2="' . $Y($v) . '"/><text x="' . ($ml - 8) . '" y="' . ($Y($v) + 4) . '" text-anchor="end">' . e(fmt_chg($v)) . '</text>';
}
foreach (array(-0.2, -0.1, 0, 0.1, 0.2, 0.3, 0.4) as $v) {
    $svg .= ($v == 0 ? '<line class="ref" x1="' . $X(0) . '" x2="' . $X(0) . '" y1="' . $mt . '" y2="' . ($H - $mb) . '"/>' : '') . '<text x="' . $X($v) . '" y="' . ($H - 18) . '" text-anchor="middle">' . e(fmt_chg($v)) . '</text>';
}
$svg .= '<text x="' . (($ml + $W - $mr) / 2) . '" y="' . ($H - 2) . '" text-anchor="middle">Change in holders, 30 days</text>';
$svg .= '<text class="q-t" x="' . ($X(0) + 8) . '" y="' . ($mt + 14) . '">Momentum</text><text class="q-t" x="' . ($X(0) - 8) . '" y="' . ($mt + 14) . '" text-anchor="end">Distribution</text>';
$svg .= '<text class="q-t" x="' . ($X(0) + 8) . '" y="' . ($H - $mb - 8) . '">Accumulation</text><text class="q-t" x="' . ($X(0) - 8) . '" y="' . ($H - $mb - 8) . '" text-anchor="end">Exit</text>';
foreach ($R as $r) {
    if ($r['g30'] === null || $r['p30'] === null) {
        continue;
    }
    $c = $Q[$r['quad']][2];
    $svg .= '<a href="' . e($coin($r['id'])) . '"><circle cx="' . $X($r['g30']) . '" cy="' . $Y($r['p30']) . '" r="' . round(max(4, min(11, sqrt($r['mcap'] / 4e6))), 1) . '" fill="' . $c . '" fill-opacity=".75" stroke="var(--raised)" stroke-width="1.5" data-tip="' . e($r['symbol'] . ': holders ' . fmt_chg($r['g30'], 1) . ' (' . fmt_int($r['holders']) . ' now), price ' . fmt_chg($r['p30']) . ' over 30 days') . '"/></a>';
}
$svg .= '</svg>';
$acc = array_values(array_filter($R, function ($r) { return $r['quad'] === 'accumulation' && $r['holders'] >= 1000; }));
usort($acc, function ($a, $b) { return $b['g30'] < $a['g30'] ? -1 : 1; });
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('users') ?>Research</span><span>40 largest Solana tokens</span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('users', 'blue') ?>Holder growth</h1>
    <p class="lede">Price says what traders paid; the holder count says how many wallets are in. When they disagree, it is worth a look: more holders into a falling price is accumulation, fewer holders into a rising price is distribution.</p>
  </header>
  <div class="figures four">
    <?php foreach ($Q as $k => $q): ?>
      <div><b class="num" style="color:<?= $q[2] ?>"><?= (int) $d['quads'][$k] ?></b><span><b style="font-size:14px;font-family:inherit"><?= e($q[0]) ?></b>: <?= e(strtolower($q[1])) ?>, 30 days</span></div>
    <?php endforeach; ?>
  </div>
</div>
<section class="section" aria-labelledby="hq-h">
  <div class="container">
    <div class="section-head"><div><h2 id="hq-h" class="h-row"><?= Display::hi('grid', 'purple') ?>Holders against price, 30 days</h2><p>Each dot is a token, sized by market cap. Values beyond the chart edge are pinned to it; hover for the exact numbers.</p></div></div>
    <div class="chart-box"><?= $svg ?></div>
    <p class="figure-foot"><span>Holder counts from Coingecko <code>/onchain/networks/solana/tokens/{mint}/holders_chart</code>.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>
<section class="band" aria-labelledby="ht-h">
  <div class="container">
    <div class="section-head"><div><h2 id="ht-h" class="h-row"><?= Display::hi('list', 'blue') ?>Every token</h2><p>Sorted by holder growth over 30 days.</p></div></div>
    <div class="table-wrap"><table class="table table-compact">
      <thead><tr><th class="left" scope="col">Token</th><th scope="col">Holders</th><th scope="col">7 days</th><th scope="col">30 days</th><th scope="col">Price, 30 days</th><th class="left" scope="col">Reads as</th></tr></thead>
      <tbody>
        <?php foreach ($R as $r): $q = $r['quad'] ? $Q[$r['quad']] : null; ?>
          <tr>
            <td class="left"><a class="tok-cell" href="<?= e($coin($r['id'])) ?>"><?= Display::avatar($r, 24) ?><span><b><?= e($r['symbol']) ?></b><small><?= e($r['sector_name']) ?></small></span></a></td>
            <td><?= fmt_int($r['holders']) ?></td>
            <td class="<?= tone($r['g7']) ?>"><?= e(fmt_chg($r['g7'], 1)) ?></td>
            <td class="<?= tone($r['g30']) ?>"><b><?= e(fmt_chg($r['g30'], 1)) ?></b></td>
            <td class="<?= tone($r['p30']) ?>"><?= e(fmt_chg($r['p30'])) ?></td>
            <td class="left"><?php if ($q): ?><span class="chip chip-xs" style="color:<?= $q[2] ?>;border-color:currentColor" title="<?= e($q[1]) ?>"><?= e($q[0]) ?></span><?php else: ?>not clear<?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</section>
<section class="section" aria-labelledby="method-h">
  <div class="container grid-7-5">
    <div class="prose">
      <h2 id="method-h" class="h-row"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
      <p>For the 40 largest Solana tokens with a known mint, Coingecko's daily holder counts over the last 30 days, against the token's price change over the same 30 days. Holders are wallets with a balance; one person can hold many wallets, and exchanges hold for many people, so the count moves slower than the number of people.</p>
      <?php if ($acc): ?><p><b>What it means now.</b> <?= e(implode(', ', array_map(function ($r) { return $r['symbol'] . ' (' . fmt_chg($r['g30'], 1) . ' holders, ' . fmt_chg($r['p30']) . ' price)'; }, array_slice($acc, 0, 3)))) ?> added holders while their price fell: buyers stepped in as it dropped.</p><?php endif; ?>
      <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
    </div>
  </div>
</section>
