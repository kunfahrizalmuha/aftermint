<?php
$d = $data;
$R = $d['rows'];
$age = time() - $d['updated'];
$scale = array(
    array(-INF, -0.1, '#9f1d1d', '#fff', 'down 10% or more'),
    array(-0.1, -0.04, '#d64545', '#fff', 'down 4 to 10%'),
    array(-0.04, -0.01, '#f2b2b2', '#3a0d0d', 'down 1 to 4%'),
    array(-0.01, 0.01, '#cfd4dd', '#1b2029', 'flat, within 1%'),
    array(0.01, 0.04, '#a8dcbc', '#0d2a18', 'up 1 to 4%'),
    array(0.04, 0.1, '#2f9e5f', '#fff', 'up 4 to 10%'),
    array(0.1, INF, '#16693c', '#fff', 'up 10% or more'),
);
$color = function ($x) use ($scale) {
    foreach ($scale as $s) {
        if ($x >= $s[0] && $x < $s[1]) {
            return array($s[2], $s[3]);
        }
    }
    return array('#cfd4dd', '#1b2029');
};
$top = array_slice($R, 0, 48);
$items = array();
foreach ($top as $r) {
    $items[] = array_merge($r, array('value' => $r['mcap']));
}
$render = function ($W, $H) use ($items, $color) {
    $svg = '<svg class="heatmap" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="The 48 largest crypto narratives by market cap, colored by 24 hour change">';
    foreach (Research::treemap($items, 0, 0, $W, $H) as $t) {
        list($bg, $ink) = $color($t['ch24']);
        $x = round($t['x'] + 1, 1);
        $y = round($t['y'] + 1, 1);
        $w = round(max(0, $t['w'] - 2), 1);
        $h = round(max(0, $t['h'] - 2), 1);
        $tip = $t['name'] . ': ' . fmt_usd($t['mcap']) . ', ' . fmt_chg($t['ch24'], 1) . ' in 24 hours, ' . fmt_usd($t['vol']) . ' traded' . ($t['solana'] ? ' (Solana)' : '');
        $svg .= '<rect x="' . $x . '" y="' . $y . '" width="' . $w . '" height="' . $h . '" rx="3" fill="' . $bg . '"' . ($t['solana'] ? ' stroke="var(--s7)" stroke-width="3"' : '') . ' data-tip="' . e($tip) . '"/>';
        if ($w > 60 && $h > 26) {
            $fs = min(16, max(10, min($w / 9, $h / 3)));
            $svg .= '<text x="' . round($x + 6, 1) . '" y="' . round($y + $fs + 4, 1) . '" fill="' . $ink . '" font-size="' . round($fs, 1) . '" font-weight="700">' . e(mb_strimwidth($t['name'], 0, (int) max(4, $w / ($fs * 0.58)), '...')) . '</text>';
            if ($h > 44) {
                $svg .= '<text x="' . round($x + 6, 1) . '" y="' . round($y + $fs * 2 + 8, 1) . '" fill="' . $ink . '" font-size="' . round(max(9, $fs * 0.8), 1) . '">' . e(fmt_chg($t['ch24'], 1)) . '</text>';
            }
        }
    }
    return $svg . '</svg>';
};
$byCh = $R;
usort($byCh, function ($a, $b) { return $b['ch24'] < $a['ch24'] ? -1 : 1; });
$best = array_slice($byCh, 0, 8);
$worst = array_slice(array_reverse($byCh), 0, 8);
$hot = array_values(array_filter($R, function ($r) { return $r['mcap'] >= 2e8 && $r['vol'] > 0; }));
usort($hot, function ($a, $b) { return $b['vol'] / $b['mcap'] < $a['vol'] / $a['mcap'] ? -1 : 1; });
$sol = array_values(array_filter($R, function ($r) { return $r['solana']; }));
$medCh = Snapshot::median(array_map(function ($r) { return $r['ch24']; }, $R));
$row = function ($r, $val) {
    return '<li><span class="db-name"' . ($r['solana'] ? ' style="font-weight:700"' : '') . '>' . e(mb_strimwidth($r['name'], 0, 40, '...')) . '<small class="muted"> ' . e(fmt_usd($r['mcap'])) . '</small></span><span class="mv">' . $val . '</span></li>';
};
$bars = array();
foreach (array_slice($best, 0, 6) as $r) {
    $bars[] = array(mb_strimwidth($r['name'], 0, 22, '...'), max(0.001, $r['ch24']), $r['ch24'] >= 0 ? 'var(--alive)' : 'var(--danger)', fmt_chg($r['ch24'], 1));
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('grid') ?>Markets</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('grid', 'purple') ?>Narratives map</h1>
    <p class="lede">Every crypto trend Coingecko tracks, from AI agents to gold issued as coins: where the money is, how each did today, and where trading is busiest for its size. Trends that include Solana coins have a purple outline.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= (int) $d['count'] ?></b><span>narratives with $50M+ market cap (chains, architecture groups and indexes left out)</span></div>
    <div><b class="num <?= $d['up'] * 2 >= $d['count'] ? 'is-up' : 'is-down' ?>"><?= (int) $d['up'] ?></b><span>of them are up in the last 24 hours</span></div>
    <div><b class="num <?= tone($medCh) ?>"><?= e(fmt_chg($medCh, 1)) ?></b><span>the typical narrative's move in 24 hours</span></div>
    <div><b class="num"><?= $best ? e(mb_strimwidth($best[0]['name'], 0, 22, '...')) : 'pending' ?></b><span><?= $best ? 'led today, ' . e(fmt_chg($best[0]['ch24'], 1)) : '' ?></span></div>
  </div>
</div>

<section class="section" aria-labelledby="map-h" style="border-top:0;padding-top:0">
  <div class="container">
    <div class="section-head"><div><h2 id="map-h" class="h-row"><?= Display::hi('grid', 'blue') ?>The 48 largest narratives</h2><p>Box size is market cap, color is the 24 hour change. A coin can sit in several narratives, so boxes overlap in money and do not add up to the market.</p></div></div>
    <ul class="hm-scale" aria-label="Color scale" style="margin-bottom:10px">
      <?php foreach ($scale as $s): ?><li><i style="background:<?= $s[2] ?>"></i><?= e($s[4]) ?></li><?php endforeach; ?>
    </ul>
    <div class="hm-wide"><?= $render(1200, 620) ?></div>
    <div class="hm-tall"><?= $render(600, 1000) ?></div>
    <p class="figure-foot"><span>Market cap and 24 hour change from Coingecko <code>/coins/categories</code>.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="band" aria-labelledby="mv-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="mv-h" class="h-row"><?= Display::hi('fire', 'green') ?>Leading today</h2><p>Biggest 24 hour gains in market cap.</p></div></div>
      <ol class="mover-list"><?php foreach ($best as $r) { echo $row($r, '<b class="' . tone($r['ch24']) . '">' . e(fmt_chg($r['ch24'], 1)) . '</b>'); } ?></ol>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('shield', 'orange') ?>Lagging today</h2><p>Biggest 24 hour losses in market cap.</p></div></div>
      <ol class="mover-list"><?php foreach ($worst as $r) { echo $row($r, '<b class="' . tone($r['ch24']) . '">' . e(fmt_chg($r['ch24'], 1)) . '</b>'); } ?></ol>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="hot-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="hot-h" class="h-row"><?= Display::hi('pulse', 'orange') ?>Hottest for their size</h2><p>24 hour volume as a share of market cap, narratives over $200M. Heavy trading against size is where attention is.</p></div></div>
      <ol class="mover-list"><?php foreach (array_slice($hot, 0, 8) as $r) { echo $row($r, fmt_pct($r['vol'] / $r['mcap']) . ' <small class="muted">turnover</small>'); } ?></ol>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('layers', 'purple') ?>Solana narratives</h2><p>Narratives built around Solana and its apps.</p></div></div>
      <?php if ($sol): ?>
        <ol class="mover-list"><?php foreach (array_slice($sol, 0, 8) as $r) { echo $row($r, '<b class="' . tone($r['ch24']) . '">' . e(fmt_chg($r['ch24'], 1)) . '</b>'); } ?></ol>
      <?php else: ?><p class="small muted">No Solana narrative above $50M right now.</p><?php endif; ?>
      <div class="share-actions" style="margin-top:14px">
        <?= Display::shareButton(array('kicker' => 'Narratives map', 'title' => $d['up'] . ' of ' . $d['count'] . ' crypto narratives are up today', 'stats' => array(array(fmt_chg($medCh, 1), 'typical narrative, 24 h'), array($best ? mb_strimwidth($best[0]['name'], 0, 18, '...') : 'n/a', 'leading')), 'bars' => $bars, 'file' => 'aftermint-narratives', 'url' => am_abs('/narratives')), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/narratives')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container prose">
    <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
    <p class="small">All categories from Coingecko <code>/coins/categories</code> with $50M or more of market cap. Chain ecosystems, portfolios, launchpads, indexes, exchange tokens, wrapped, bridged, stablecoin and liquid staking groups are left out, and so are architecture groups such as smart contract platforms, layer 1 and proof of work or stake: they say where a coin lives, how it works or who holds it, not what story it trades on. "Solana narratives" are categories whose name or id mentions Solana or a Solana app. Turnover is 24 hour volume divided by market cap.</p>
  </div>
</section>
