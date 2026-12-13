<?php
$d = $data;
$age = time() - $d['updated'];
$S = $d['series'];
$dom = $d['dom'];
$ago = $d['dom_ago'];
$pctPts = function ($now, $then) {
    if ($now === null || $then === null) {
        return 'pending';
    }
    $v = round($now - $then, 2);
    return ($v > 0 ? '+' : ($v < 0 ? "\u{2212}" : '')) . number_format(abs($v), 2) . ' points';
};
$ratioFmt = function ($v) {
    return $v >= 0.01 ? number_format($v, 4) : number_format($v, 6);
};
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('layers') ?>Markets</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span></p>
    <h1 class="h-row"><?= Display::hi('line', 'blue') ?>SOL against the market</h1>
    <p class="lede">SOL's share of the whole crypto market over the last year, and SOL priced in bitcoin and in ether: whether SOL is gaining or losing ground, apart from the market's own moves.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= $dom['sol'] !== null ? number_format($dom['sol'], 2) . '%' : 'pending' ?></b><span>SOL dominance: its share of all crypto market cap (<?= e(fmt_usd($d['total_mcap'])) ?>)</span></div>
    <div><b class="num <?= $dom['sol'] !== null && $ago['365'] !== null && $dom['sol'] < $ago['365'] ? 'is-down' : 'is-up' ?>"><?= e($pctPts($dom['sol'], $ago['365'])) ?></b><span>against a year ago (<?= $ago['365'] !== null ? number_format($ago['365'], 2) . '%' : 'pending' ?>), peak <?= $ago['max'] !== null ? number_format($ago['max'], 2) . '%' : 'pending' ?></span></div>
    <div><b class="num <?= tone($d['sol_btc']['ch365']) ?>"><?= e(fmt_chg($d['sol_btc']['ch365'])) ?></b><span>SOL priced in BTC over a year, <?= e(fmt_chg($d['sol_btc']['ch30'])) ?> over 30 days</span></div>
    <div><b class="num <?= tone($d['sol_eth']['ch365']) ?>"><?= e(fmt_chg($d['sol_eth']['ch365'])) ?></b><span>SOL priced in ETH over a year, <?= e(fmt_chg($d['sol_eth']['ch30'])) ?> over 30 days</span></div>
  </div>
</div>

<section class="section" aria-labelledby="dm-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="dm-h" class="h-row"><?= Display::hi('pulse', 'purple') ?>SOL dominance, last 365 days</h2><p>SOL market cap divided by total crypto market cap, daily. Hover for any day.</p></div></div>
      <div class="chart-box"><?= Display::chart(array(array('name' => 'SOL dominance', 'color' => 'var(--s7)', 'points' => $S['dom'])), array('fmt' => function ($v) { return number_format($v, 2) . '%'; }, 'area' => true, 'label' => 'SOL dominance over a year')) ?></div>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('grid', 'blue') ?>Share of the market now</h2><p>Largest coins by share of total market cap.</p></div></div>
      <ol class="vol-vs">
        <?php $mx = $d['top'] ? max($d['top']) : 1; foreach ($d['top'] as $sym => $v): ?>
          <li><span class="db-name"><?= e(strtoupper($sym)) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round($v / $mx * 100, 1)) ?>%;background:<?= $sym === 'sol' ? 'var(--s7)' : 'var(--dead)' ?>"></i></span><span class="vv-num"><?= number_format($v, 2) ?>%</span></li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="rt-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="rt-h" class="h-row"><?= Display::hi('line', 'orange') ?>SOL in bitcoin</h2><p>How many BTC one SOL buys, daily. Now <?= $d['sol_btc']['now'] ? e($ratioFmt($d['sol_btc']['now'])) : 'pending' ?> BTC.</p></div></div>
      <div class="chart-box"><?= Display::chart(array(array('name' => 'SOL/BTC', 'color' => 'var(--s2)', 'points' => $S['sol_btc'])), array('h' => 220, 'fmt' => $ratioFmt, 'label' => 'SOL priced in BTC')) ?></div>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('line', 'blue') ?>SOL in ether</h2><p>How many ETH one SOL buys, daily. Now <?= $d['sol_eth']['now'] ? e($ratioFmt($d['sol_eth']['now'])) : 'pending' ?> ETH.</p></div></div>
      <div class="chart-box"><?= Display::chart(array(array('name' => 'SOL/ETH', 'color' => 'var(--s1)', 'points' => $S['sol_eth'])), array('h' => 220, 'fmt' => $ratioFmt, 'label' => 'SOL priced in ETH')) ?></div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="note-h">
  <div class="container grid-7-5">
    <article class="prose note-card">
      <h2 id="note-h" style="font-size:1.2rem;margin-top:0">What it says</h2>
      <p>SOL is <?= $dom['sol'] !== null ? number_format($dom['sol'], 2) . '%' : 'pending' ?> of the crypto market today, <?= e($pctPts($dom['sol'], $ago['30'])) ?> in 30 days and <?= e($pctPts($dom['sol'], $ago['365'])) ?> in a year. Bitcoin holds <?= $dom['btc'] !== null ? number_format($dom['btc'], 1) . '%' : 'pending' ?> and ether <?= $dom['eth'] !== null ? number_format($dom['eth'], 1) . '%' : 'pending' ?>.</p>
      <p>Priced in bitcoin, SOL is <?= e(Season::chg($d['sol_btc']['ch365'])) ?> over the year and <?= e(Season::chg($d['sol_btc']['ch90'])) ?> over 90 days; priced in ether, <?= e(Season::chg($d['sol_eth']['ch365'])) ?> over the year.</p>
      <p class="small muted">From Coingecko <code>/global</code>, <code>/global/market_cap_chart</code> and <code>/coins/{id}/market_chart</code> for SOL, BTC and ETH. <?= Display::attribution() ?>.</p>
    </article>
    <div class="share-actions" style="align-self:start">
      <?= Display::shareButton(array('kicker' => 'SOL against the market', 'title' => 'SOL is ' . ($dom['sol'] !== null ? number_format($dom['sol'], 2) . '%' : '') . ' of the crypto market, ' . $pctPts($dom['sol'], $ago['365']) . ' in a year', 'stats' => array(array(fmt_chg($d['sol_btc']['ch365']), 'SOL in BTC, 1 year'), array(fmt_chg($d['sol_eth']['ch365']), 'SOL in ETH, 1 year')), 'line' => $S['dom'], 'lineLabel' => 'SOL dominance, 365 days', 'lineColor' => 'var(--s7)', 'file' => 'aftermint-sol-dominance', 'url' => am_abs('/dominance')), 'Download image', 'btn') ?>
      <a class="btn btn-ghost" href="<?= e(am_url('/api/dominance')) ?>"><?= Display::icon('code') ?>JSON</a>
    </div>
  </div>
</section>
