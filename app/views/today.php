<?php
$d = $data;
$s = Sectors::cached();
$gain = $s ? array_slice($s['movers']['gain24'], 0, 6) : array();
$lose = $s ? array_slice($s['movers']['lose24'], 0, 6) : array();
$coin = function ($id) { return am_url('/coin/' . rawurlencode($id)); };
$cmp = array(
    array('SOL', $d['sol'], 'var(--s7)'),
    array('Bitcoin', $d['btc'], 'var(--s2)'),
    array('Ether', $d['eth'], 'var(--s1)'),
    array('Whole crypto market', $d['market'], 'var(--dead)'),
);
$mx = 0.005;
foreach ($cmp as $c) {
    if ($c[1] !== null) {
        $mx = max($mx, abs($c[1]));
    }
}
$own = $d['own'];
$verdict = 'pending';
if ($own !== null && $d['sol'] !== null) {
    if (abs($own) < 0.01) {
        $verdict = 'SOL moved with the market';
    } elseif ($own > 0) {
        $verdict = 'SOL held up better than the market';
    } else {
        $verdict = 'SOL fell more than the market explains';
    }
}
$mover = function ($r) use ($coin) {
    return '<li><a class="tok-cell" href="' . e($coin($r['id'])) . '">' . Display::avatar($r, 26) . '<span><b>' . e($r['symbol']) . '</b><small>' . e(fmt_usd($r['mcap'])) . '</small></span></a><span class="mv ' . tone($r['ch24'] / 100) . '">' . e(fmt_chg($r['ch24'] / 100, 1)) . '</span></li>';
};
$secMax = 0.005;
foreach ($d['sectors'] as $x) {
    $secMax = max($secMax, abs($x['ret24']));
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('calendar') ?>Read</span><span><?= e(gmdate('F j, H:i', $d['updated'])) ?> UTC</span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('pulse', 'blue') ?>What moved SOL today</h1>
    <p class="lede">SOL's last 24 hours taken apart: how much of the move the whole market explains, how much was SOL's own, and which Solana sectors and tokens led or lagged.</p>
  </header>
  <div class="figures four">
    <div><b class="num <?= tone($d['sol']) ?>"><?= e(fmt_chg($d['sol'], 1)) ?></b><span>SOL in 24 hours, now $<?= $d['sol_price'] ? number_format($d['sol_price'], 2) : 'n/a' ?> (<?= e(fmt_chg($d['sol_1h'], 1)) ?> in the last hour)</span></div>
    <div><b class="num <?= tone($d['expected']) ?>"><?= e(fmt_chg($d['expected'], 1)) ?></b><span>the move bitcoin's <?= e(fmt_chg($d['btc'], 1)) ?> predicts for SOL (beta <?= $d['beta'] !== null ? number_format($d['beta'], 2) : 'n/a' ?>)</span></div>
    <div><b class="num <?= tone($own) ?>"><?= e(fmt_chg($own, 1)) ?></b><span>SOL's own move: what the market does not explain</span></div>
    <div><b class="num <?= tone($d['sol_7d']) ?>"><?= e(fmt_chg($d['sol_7d'], 1)) ?></b><span>SOL over 7 days</span></div>
  </div>
</div>

<section class="section" aria-labelledby="dc-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="dc-h" class="h-row"><?= Display::hi('bars', 'purple') ?>SOL against the big coins, 24 hours</h2><p>Price change of each, and of the total crypto market cap.</p></div></div>
      <ol class="vol-vs diverge">
        <?php foreach ($cmp as $c): if ($c[1] === null) continue; ?>
          <li><span class="db-name"><span class="key key-sq" style="background:<?= $c[2] ?>"></span><?= e($c[0]) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round(abs($c[1]) / $mx * 100, 1)) ?>%;background:<?= $c[1] >= 0 ? 'var(--alive)' : 'var(--danger)' ?>"></i></span><span class="vv-num <?= tone($c[1]) ?>"><?= e(fmt_chg($c[1], 1)) ?></span></li>
        <?php endforeach; ?>
      </ol>
      <div class="decomp" role="img" aria-label="SOL's move split into the market part and its own part">
        <div><span>Market part</span><b class="<?= tone($d['expected']) ?>"><?= e(fmt_chg($d['expected'], 1)) ?></b><small>beta <?= $d['beta'] !== null ? number_format($d['beta'], 2) : 'n/a' ?> x bitcoin <?= e(fmt_chg($d['btc'], 1)) ?></small></div>
        <i>+</i>
        <div><span>SOL's own part</span><b class="<?= tone($own) ?>"><?= e(fmt_chg($own, 1)) ?></b><small>news, flows and Solana itself</small></div>
        <i>=</i>
        <div><span>SOL's move</span><b class="<?= tone($d['sol']) ?>"><?= e(fmt_chg($d['sol'], 1)) ?></b><small>last 24 hours</small></div>
      </div>
    </div>
    <article class="prose note-card" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('book', 'green') ?><?= e($verdict) ?></h2>
      <p>SOL is <?= e(Season::chg($d['sol'])) ?> in 24 hours. Bitcoin is <?= e(Season::chg($d['btc'])) ?> and the whole crypto market <?= e(Season::chg($d['market'])) ?>.</p>
      <?php if ($d['beta'] !== null && $own !== null): ?>
        <p>Over the last 90 days SOL moved about <?= number_format($d['beta'], 2) ?>% for every 1% bitcoin moved, so bitcoin's day alone points to <?= e(fmt_chg($d['expected'], 1)) ?> for SOL. The other <?= e(fmt_chg($own, 1)) ?> is SOL's own: <?= abs($own) < 0.01 ? 'almost nothing, today was a market day.' : ($own > 0 ? 'buyers treated SOL better than the market.' : 'something specific weighed on SOL.') ?></p>
      <?php endif; ?>
      <?php if ($d['sectors']): $top = $d['sectors'][0]; $bot = end($d['sectors']); ?>
        <p>Inside Solana, <?= e($top['name']) ?> did best (<?= e(fmt_chg($top['ret24'], 1)) ?>) and <?= e($bot['name']) ?> worst (<?= e(fmt_chg($bot['ret24'], 1)) ?>).</p>
      <?php endif; ?>
      <div class="share-actions" style="margin-top:12px">
        <?= Display::shareButton(array('kicker' => 'What moved SOL today', 'title' => 'SOL ' . fmt_chg($d['sol'], 1) . ' today: ' . fmt_chg($d['expected'], 1) . ' from the market, ' . fmt_chg($own, 1) . ' its own', 'stats' => array(array(fmt_chg($d['btc'], 1), 'bitcoin, 24 h'), array(fmt_chg($own, 1), "SOL's own move")), 'bars' => array_map(function ($c) { return array($c[0], max(0.001, abs((float) $c[1])), (float) $c[1] >= 0 ? 'var(--alive)' : 'var(--danger)', fmt_chg($c[1], 1)); }, array_values(array_filter($cmp, function ($c) { return $c[1] !== null; }))), 'file' => 'aftermint-sol-today', 'url' => am_abs('/today')), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/today')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </article>
  </div>
</section>

<section class="band" aria-labelledby="se-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="se-h" class="h-row"><?= Display::hi('layers', 'blue') ?>Solana sectors, 24 hours</h2><p>Market-cap weighted move of each sector. Click a sector for its deep dive.</p></div></div>
      <ol class="vol-vs">
        <?php foreach ($d['sectors'] as $x): ?>
          <li><span class="db-name"><span class="key key-sq" style="background:<?= $x['color'] ?>"></span><?= e($x['name']) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round(abs($x['ret24']) / $secMax * 100, 1)) ?>%;background:<?= $x['ret24'] >= 0 ? 'var(--alive)' : 'var(--danger)' ?>"></i></span><span class="vv-num <?= tone($x['ret24']) ?>"><?= e(fmt_chg($x['ret24'], 1)) ?></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div class="grid-2 tight">
      <div>
        <div class="section-head"><div><h2 class="h-row" style="font-size:1.05rem"><?= Display::hi('fire', 'green') ?>Up most</h2></div></div>
        <ol class="mover-list"><?php foreach ($gain as $r) { echo $mover($r); } ?></ol>
      </div>
      <div>
        <div class="section-head"><div><h2 class="h-row" style="font-size:1.05rem"><?= Display::hi('shield', 'orange') ?>Down most</h2></div></div>
        <ol class="mover-list"><?php foreach ($lose as $r) { echo $mover($r); } ?></ol>
      </div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container prose">
    <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
    <p class="small">24 hour changes from Coingecko <code>/coins/markets</code> and <code>/global</code>. Beta is SOL's sensitivity to bitcoin from 90 daily returns (<code>/coins/{id}/market_chart</code>): covariance with bitcoin divided by bitcoin's variance. The market part is beta times bitcoin's move; SOL's own part is the rest. Sector moves and movers come from the <a href="<?= e(am_url('/sectors')) ?>">sector universe</a> (tokens with $5M+ market cap for movers). One day is noisy: read the split as today's story, not a rule.</p>
    <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
  </div>
</section>
