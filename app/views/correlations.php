<?php
$d = $data;
$L = $d['labels'];
$M = $d['matrix'];
$n = count($L);
$cell = 34;
$pad = 64;
$W = $pad + $n * $cell + 4;
$col = function ($v) {
    if ($v === null) {
        return '#e5e7eb';
    }
    // Diverging: blue for moving apart, gray at 0, red-orange for moving together.
    $v = max(-1, min(1, $v));
    if ($v >= 0) {
        $l = 0.93 - 0.48 * $v;
        $c = 0.02 + 0.16 * $v;
        return 'oklch(' . round($l, 3) . ' ' . round($c, 3) . ' 35)';
    }
    $l = 0.93 - 0.48 * -$v;
    $c = 0.02 + 0.14 * -$v;
    return 'oklch(' . round($l, 3) . ' ' . round($c, 3) . ' 250)';
};
$svg = '<svg class="corr-matrix" viewBox="0 0 ' . $W . ' ' . $W . '" role="img" aria-label="Correlation matrix of ' . $n . ' coins">';
foreach ($L as $i => $a) {
    $svg .= '<text x="' . ($pad - 6) . '" y="' . ($pad + $i * $cell + $cell / 2 + 4) . '" text-anchor="end" font-size="11" font-weight="' . (in_array($a['id'], array('bitcoin', 'ethereum', 'solana'), true) ? '700' : '500') . '">' . e($a['symbol']) . '</text>';
    $tx = $pad + $i * $cell + $cell / 2;
    $svg .= '<text x="' . $tx . '" y="' . ($pad - 8) . '" font-size="11" text-anchor="start" transform="rotate(-50 ' . $tx . ' ' . ($pad - 8) . ')" font-weight="' . (in_array($a['id'], array('bitcoin', 'ethereum', 'solana'), true) ? '700' : '500') . '">' . e($a['symbol']) . '</text>';
    foreach ($L as $j => $b) {
        $v = $M[$i][$j];
        $x = $pad + $j * $cell;
        $y = $pad + $i * $cell;
        $tip = $i === $j ? $a['symbol'] : $a['symbol'] . ' and ' . $b['symbol'] . ': correlation ' . ($v === null ? 'n/a' : number_format($v, 2));
        $svg .= '<rect x="' . ($x + 1) . '" y="' . ($y + 1) . '" width="' . ($cell - 2) . '" height="' . ($cell - 2) . '" rx="3" fill="' . $col($v) . '" data-tip="' . e($tip) . '"/>';
        if ($v !== null && $i !== $j) {
            $svg .= '<text x="' . ($x + $cell / 2) . '" y="' . ($y + $cell / 2 + 4) . '" text-anchor="middle" font-size="10" fill="' . ($v > 0.62 || $v < -0.62 ? '#fff' : '#1b2029') . '" pointer-events="none">' . e(ltrim(number_format($v, 1), '0')) . '</text>';
        }
    }
}
$svg .= '</svg>';
$idx = array();
foreach ($L as $i => $a) {
    $idx[$a['id']] = $i;
}
$solCorr = array();
if (isset($idx['solana'])) {
    foreach ($L as $j => $b) {
        if (!in_array($b['id'], array('bitcoin', 'ethereum', 'solana'), true) && $M[$idx['solana']][$j] !== null) {
            $solCorr[] = $M[$idx['solana']][$j];
        }
    }
}
$solBtc = isset($idx['solana'], $idx['bitcoin']) ? $M[$idx['solana']][$idx['bitcoin']] : null;
$pair = function ($p) {
    return '<li><span class="db-name"><b>' . e($p[0]) . '</b> and <b>' . e($p[1]) . '</b></span><span class="mv">' . number_format($p[2], 2) . '</span></li>';
};
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('grid') ?>Research</span><span><?= $n ?> coins, 4-hour prices over 7 days</span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('grid', 'orange') ?>Correlation matrix</h1>
    <p class="lede">Which Solana tokens move together and which move apart, next to bitcoin, ether and SOL. Tokens that move together offer little diversification; tokens that move apart do.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= $d['median'] !== null ? number_format($d['median'], 2) : 'n/a' ?></b><span>median correlation between two Solana tokens this week (1 = lockstep)</span></div>
    <div><b class="num"><?= $solCorr ? number_format(Snapshot::median($solCorr), 2) : 'n/a' ?></b><span>median correlation of these tokens with SOL</span></div>
    <div><b class="num"><?= $solBtc !== null ? number_format($solBtc, 2) : 'n/a' ?></b><span>SOL with bitcoin this week</span></div>
    <div><b class="num"><?= $d['together'] ? e($d['together'][0][0] . ' + ' . $d['together'][0][1]) : 'n/a' ?></b><span>the tightest pair, <?= $d['together'] ? number_format($d['together'][0][2], 2) : '' ?></span></div>
  </div>
</div>

<section class="section" aria-labelledby="mx-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="mx-h" class="h-row"><?= Display::hi('grid', 'blue') ?>Every pair</h2><p>Darker orange moves together, blue moves apart, gray is unrelated. Hover or tap a cell for the pair.</p></div></div>
      <div class="chart-box corr-box"><?= $svg ?></div>
      <ul class="hm-scale" aria-label="Color scale" style="margin-top:8px">
        <?php foreach (array(-0.5, 0, 0.5, 0.8, 1) as $v): ?><li><i style="background:<?= $col($v) ?>"></i><?= $v === 0 ? '0, unrelated' : ($v < 0 ? '-0.5, apart' : number_format($v, 1)) ?></li><?php endforeach; ?>
      </ul>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('layers', 'orange') ?>Move together</h2><p>The most correlated Solana token pairs.</p></div></div>
      <ol class="mover-list"><?php foreach ($d['together'] as $p) { echo $pair($p); } ?></ol>
      <div class="section-head" style="margin-top:18px"><div><h2 class="h-row"><?= Display::hi('shield', 'green') ?>Move apart</h2><p>The least correlated pairs: the best diversifiers this week.</p></div></div>
      <ol class="mover-list"><?php foreach ($d['apart'] as $p) { echo $pair($p); } ?></ol>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container grid-7-5">
    <div class="prose">
      <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
      <p class="small">The 15 largest Solana tokens by market cap plus bitcoin, ether and SOL. Prices are the 7 day sparklines from Coingecko <code>/coins/markets</code>, one price every 4 hours (about 42 returns). Correlation is the Pearson correlation of those log returns, from &minus;1 (always opposite) to 1 (always together). A week is short: in a sharp sell-off almost everything correlates, so read it as this week's behavior.</p>
      <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
    </div>
    <div class="share-actions" style="align-self:start">
      <?= Display::shareButton(array('kicker' => 'Correlation matrix', 'title' => 'Solana tokens moved together this week: median correlation ' . ($d['median'] !== null ? number_format($d['median'], 2) : 'n/a'), 'stats' => array(array($solBtc !== null ? number_format($solBtc, 2) : 'n/a', 'SOL with bitcoin'), array($d['together'] ? $d['together'][0][0] . ' + ' . $d['together'][0][1] : 'n/a', 'tightest pair')), 'file' => 'aftermint-correlations', 'url' => am_abs('/correlations')), 'Download image', 'btn') ?>
      <a class="btn btn-ghost" href="<?= e(am_url('/api/correlations')) ?>"><?= Display::icon('code') ?>JSON</a>
    </div>
  </div>
</section>
