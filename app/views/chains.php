<?php
$d = $data;
$C = $d['chains'];
$age = time() - $d['updated'];
$sol = null;
$rank = 0;
foreach ($C as $i => $c) {
    if ($c['net'] === 'solana') {
        $sol = $c;
        $rank = $i + 1;
    }
}
$colors = array('solana' => 'var(--s7)', 'eth' => 'var(--s1)', 'base' => 'var(--s6)', 'bsc' => 'var(--s4)', 'arbitrum' => 'var(--s3)', 'sui-network' => 'var(--s5)');
$maxVol = $C ? max(1, $C[0]['vol']) : 1;
$tot = max(1, $d['total']);
$maxTx = 1;
$maxNew = 1;
foreach ($C as $c) {
    $maxTx = max($maxTx, $c['txs']);
    $maxNew = max($maxNew, $c['new']);
}
$hist = array();
foreach ($d['history'] as $day => $h) {
    if ($h['sol_share'] !== null) {
        $hist[] = array(strtotime($day . ' UTC'), $h['sol_share'] * 100);
    }
}
$L = $d['l1'];
$solL1 = null;
foreach ($L as $x) {
    if ($x['id'] === 'solana') {
        $solL1 = $x;
    }
}
$beat30 = 0;
foreach ($L as $x) {
    if ($solL1 && $x['id'] !== 'solana' && $x['ch30'] !== null && $solL1['ch30'] !== null && $solL1['ch30'] > $x['ch30']) {
        $beat30++;
    }
}
$bars = array();
foreach ($C as $c) {
    $bars[] = array($c['name'], round($c['vol']), $colors[$c['net']], fmt_usd($c['vol']));
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('bars') ?>Markets</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('bars', 'purple') ?>Solana against other chains</h1>
    <p class="lede">How busy trading on Solana is compared with other blockchains such as Ethereum and Base, and how SOL's price did against their coins. Every chain is measured the same way: its 100 busiest trading pools, from Coingecko data.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= $sol ? e(fmt_pct($sol['share'])) : 'pending' ?></b><span>of DEX volume in the busiest pools across <?= count($C) ?> chains is on Solana (rank <?= (int) $rank ?> of <?= count($C) ?>)</span></div>
    <div><b class="num"><?= $sol ? e(fmt_usd($sol['vol'])) : 'pending' ?></b><span>traded in Solana's 100 busiest pools in 24 hours</span></div>
    <div><b class="num"><?= $sol ? fmt_int($sol['txs']) : 'pending' ?></b><span>trades in those pools, about <?= $sol && $sol['avg_trade'] ? e(fmt_usd($sol['avg_trade'])) : 'n/a' ?> each</span></div>
    <div><b class="num"><?= $sol ? (int) $sol['new'] : 0 ?></b><span>of Solana's 100 busiest pools were created in the last 24 hours</span></div>
  </div>
</div>

<section class="section" aria-labelledby="vo-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="vo-h" class="h-row"><?= Display::hi('bars', 'blue') ?>DEX volume by chain, 24 hours</h2><p>The 100 busiest pools on each chain. Tap or hover a bar for trades and liquidity.</p></div></div>
      <ol class="vol-vs">
        <?php foreach ($C as $c): ?>
          <li><span class="db-name"><span class="key key-sq" style="background:<?= $colors[$c['net']] ?>"></span><?= e($c['name']) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round($c['vol'] / $maxVol * 100, 1)) ?>%;background:<?= $colors[$c['net']] ?>" data-tip="<?= e($c['name'] . ': ' . fmt_usd($c['vol']) . ' volume, ' . fmt_int($c['txs']) . ' trades, ' . fmt_usd($c['reserve']) . ' of liquidity in these pools') ?>"></i></span><span class="vv-num"><?= e(fmt_usd($c['vol'])) ?><small><?= e(fmt_pct($c['share'])) ?> of the total</small></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('pulse', 'green') ?>How each chain trades</h2><p>Trades, average trade size and turnover in the same pools.</p></div></div>
      <div class="table-wrap"><table class="table table-compact">
        <thead><tr><th class="left" scope="col">Chain</th><th scope="col">Trades</th><th scope="col">Avg trade</th><th scope="col">Volume / liquidity</th><th scope="col">New pools</th></tr></thead>
        <tbody>
          <?php foreach ($C as $c): ?>
            <tr><td class="left"><span class="key key-sq" style="background:<?= $colors[$c['net']] ?>"></span> <?= e($c['name']) ?></td><td><?= fmt_int($c['txs']) ?></td><td><?= $c['avg_trade'] ? e(fmt_usd($c['avg_trade'])) : 'n/a' ?></td><td><?= $c['reserve'] > 0 ? number_format($c['vol'] / $c['reserve'], 1) . 'x' : 'n/a' ?></td><td><?= (int) $c['new'] ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
      <p class="small muted" style="margin-top:8px">Volume / liquidity is how many times the money in a pool changed hands in a day. High turnover with small trades is retail and bot flow; low turnover with big trades is larger players.</p>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="l1-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="l1-h" class="h-row"><?= Display::hi('line', 'orange') ?>Base chain coins</h2><p>SOL against the coins of other base chains, by market cap. Tap a coin for its page.</p></div></div>
      <div class="table-wrap"><table class="table">
        <thead><tr><th class="left" scope="col">Coin</th><th scope="col">Market cap</th><th scope="col">24 h</th><th scope="col">7 d</th><th scope="col">30 d</th><th scope="col">1 y</th><th scope="col">Turnover</th></tr></thead>
        <tbody>
          <?php foreach ($L as $x): ?>
            <tr<?= $x['id'] === 'solana' ? ' class="is-hl"' : '' ?>><td class="left"><a class="tok-cell" href="<?= e(am_url('/coin/' . rawurlencode($x['id']))) ?>"><?= Display::avatar($x, 22) ?><span><b><?= e($x['symbol']) ?></b><small><?= e($x['name']) ?></small></span></a></td><td><?= e(fmt_usd($x['mcap'])) ?></td><td class="<?= tone($x['ch24']) ?>"><?= e(fmt_chg($x['ch24'], 1)) ?></td><td class="<?= tone($x['ch7']) ?>"><?= e(fmt_chg($x['ch7'], 1)) ?></td><td class="<?= tone($x['ch30']) ?>"><?= e(fmt_chg($x['ch30'], 1)) ?></td><td class="<?= tone($x['ch1y']) ?>"><?= e(fmt_chg($x['ch1y'])) ?></td><td><?= $x['turnover'] !== null ? e(fmt_pct($x['turnover'])) : 'n/a' ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
      <p class="small muted" style="margin-top:8px">Turnover is 24 hour trading volume as a share of market cap.</p>
    </div>
    <div>
      <?php if (count($hist) >= 2): ?>
        <div class="section-head"><div><h2 class="h-row"><?= Display::hi('line', 'purple') ?>Solana's share, recorded daily</h2><p>Solana's share of DEX volume across these chains.</p></div></div>
        <div class="chart-box"><?= Display::chart(array(array('name' => 'Solana share', 'color' => 'var(--s7)', 'points' => $hist)), array('h' => 200, 'fmt' => function ($v) { return number_format($v, 1) . '%'; }, 'label' => 'Solana share of DEX volume')) ?></div>
      <?php endif; ?>
      <article class="prose note-card"<?= count($hist) >= 2 ? ' style="margin-top:16px"' : '' ?>>
        <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('book', 'green') ?>What it says</h2>
        <?php if ($sol): ?>
          <p>Solana's 100 busiest pools traded <?= e(fmt_usd($sol['vol'])) ?> in a day, <?= e(fmt_pct($sol['share'])) ?> of the volume in the busiest pools of these <?= count($C) ?> chains, rank <?= (int) $rank ?>.</p>
          <p>Solana is where new pools happen: <?= (int) $sol['new'] ?> of its 100 busiest pools are less than a day old<?php $others = 0; foreach ($C as $c) { if ($c['net'] !== 'solana') { $others += $c['new']; } } ?>, against <?= (int) $others ?> on all the other chains together. That is the launchpad economy at work.</p>
        <?php endif; ?>
        <?php if ($solL1 && $solL1['ch30'] !== null): ?><p>Over 30 days SOL is <?= e(Season::chg($solL1['ch30'])) ?>, ahead of <?= (int) $beat30 ?> of the other <?= count($L) - 1 ?> base chain coins.</p><?php endif; ?>
        <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
      </article>
      <div class="share-actions" style="margin-top:12px">
        <?= Display::shareButton(array('kicker' => 'Solana against other chains', 'title' => $sol ? 'Solana carries ' . fmt_pct($sol['share']) . ' of DEX volume in the busiest pools of ' . count($C) . ' chains' : 'DEX volume by chain', 'stats' => array(array($sol ? fmt_usd($sol['vol']) : 'n/a', 'Solana DEX volume, 24 h'), array($sol ? (string) $sol['new'] : '0', 'new pools in the top 100')), 'bars' => $bars, 'file' => 'aftermint-chains', 'url' => am_abs('/chains')), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/chains')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container prose">
    <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
    <p class="small">For each chain, the first five pages of Coingecko <code>/onchain/networks/{network}/pools</code> sorted by 24 hour volume: the 100 busiest pools. Volume, trades and liquidity are summed over those pools, so this compares the busy end of each chain, not every pool on it. A token traded in two pools counts in both, the same way on every chain. Coin performance is from <code>/coins/markets</code>.</p>
  </div>
</section>
