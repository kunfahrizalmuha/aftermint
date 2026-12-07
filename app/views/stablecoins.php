<?php
$R = $data['rows'];
$age = time() - $data['updated'];
$coin = function ($id) {
    return am_url('/coin/' . rawurlencode($id));
};
$top = $R ? $R[0] : null;
$maxUsd = $top ? $top['usd'] : 1;
$palette = array('var(--s1)', 'var(--s6)', 'var(--s7)', 'var(--s2)', 'var(--s3)', 'var(--s4)', 'var(--s5)', 'var(--s8)');
$bars = array();
foreach (array_slice($R, 0, 6) as $i => $r) {
    $bars[] = array($r['symbol'], round($r['usd']), $palette[$i % 8], fmt_usd($r['usd']));
}
$hist = $data['history'];
$histSeries = array();
foreach ($hist as $d => $h) {
    $histSeries[] = array(strtotime($d . ' UTC'), $h['total']);
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('coin') ?>Onchain</span><span>Updated <?= $age < 120 ? 'just now' : round($age / 60) . ' min ago' ?></span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('coin', 'green') ?>Stablecoins on Solana</h1>
    <p class="lede">The dollars parked on Solana, ready to buy. For every stablecoin with a Solana mint, the supply that actually lives on Solana, read from the mint itself, and how much of each coin's total supply that is.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= e(fmt_usd($data['total'])) ?></b><span>in stablecoins on Solana, across <?= count($R) ?> coins</span></div>
    <div><b class="num"><?= $top ? e(fmt_pct($top['sol_share'])) : 'pending' ?></b><span><?= $top ? 'of it is ' . e($top['symbol']) : '' ?></span></div>
    <div><b class="num"><?= e(fmt_pct($data['share_of_all'])) ?></b><span>of all stablecoins (the top 250, <?= e(fmt_usd($data['all_mcap'])) ?>) live on Solana</span></div>
    <div><b class="num"><?= e(fmt_usd($data['dex_vol'])) ?></b><span>of these stablecoins traded on Solana DEXes in 24 hours</span></div>
  </div>
</div>

<section class="section" aria-labelledby="sc-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="sc-h" class="h-row"><?= Display::hi('bars', 'blue') ?>Supply on Solana, by coin</h2><p>The bar is the dollars on Solana. The right column is the share of the coin's whole supply that sits on Solana.</p></div></div>
      <ol class="vol-vs stab-list">
        <?php foreach (array_slice($R, 0, 14) as $i => $r): ?>
          <li>
            <a class="tok-cell" href="<?= e($coin($r['id'])) ?>"><?= Display::avatar($r, 24) ?><span><b><?= e($r['symbol']) ?></b></span></a>
            <span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round($r['usd'] / $maxUsd * 100, 1)) ?>%;background:<?= $palette[$i % 8] ?>" title="<?= e($r['name'] . ': ' . fmt_usd($r['usd']) . ' on Solana') ?>"></i></span>
            <span class="vv-num"><?= e(fmt_usd($r['usd'])) ?><small><?= fmt_pct_whole($r['share']) ?> of its supply<?= $r['over'] ? '*' : '' ?></small></span>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('shield', 'orange') ?>Holding the peg</h2><p>Dollar stablecoins, price against $1 right now.</p></div></div>
      <div class="table-wrap"><table class="table table-compact">
        <thead><tr><th class="left" scope="col">Coin</th><th scope="col">Price</th><th scope="col">Off peg</th><th scope="col">DEX volume, 24 h</th></tr></thead>
        <tbody>
          <?php foreach (array_slice($R, 0, 12) as $r): if ($r['peg'] === null) continue; ?>
            <tr><td class="left"><a href="<?= e($coin($r['id'])) ?>"><?= e($r['symbol']) ?></a></td><td>$<?= number_format($r['price'], 4) ?></td><td class="<?= abs($r['peg']) >= 0.005 ? 'is-down' : '' ?>"><?= abs($r['peg']) < 0.0005 ? 'on peg' : e(fmt_chg($r['peg'], 2)) ?></td><td><?= $r['dex_vol'] !== null ? e(fmt_usd($r['dex_vol'])) : 'not listed' ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php if (count($histSeries) >= 2): ?>
        <div class="chart-box" style="margin-top:16px"><?= Display::chart(array(array('name' => 'On Solana', 'color' => 'var(--s6)', 'points' => $histSeries)), array('h' => 200, 'area' => true, 'label' => 'Stablecoins on Solana, recorded daily')) ?></div>
      <?php else: ?>
        <p class="small muted" style="margin-top:12px">The total is recorded every day from <?= e(gmdate('F j', $data['updated'])) ?>, so the history fills in as the days pass.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="note-h">
  <div class="container grid-7-5">
    <div>
      <article class="prose note-card">
        <h2 id="note-h" style="font-size:1.2rem;margin-top:0">What it says</h2>
        <p><?= e(fmt_usd($data['total'])) ?> of stablecoins live on Solana<?= $top ? ', ' . e(fmt_pct($top['sol_share'])) . ' of it ' . e($top['symbol']) : '' ?>. That is <?= e(fmt_pct($data['share_of_all'])) ?> of the dollars in the 250 largest stablecoins, the money that can buy Solana tokens without leaving the chain.</p>
        <?php $solNative = array_values(array_filter($R, function ($r) { return $r['share'] !== null && $r['share'] >= 0.5 && $r['usd'] >= 5e7; })); if ($solNative): ?>
          <p>Mostly Solana coins: <?= e(implode(', ', array_map(function ($r) { return $r['symbol'] . ' (' . fmt_pct_whole($r['share']) . ' on Solana)'; }, array_slice($solNative, 0, 4)))) ?>.</p>
        <?php endif; ?>
      </article>
      <div class="share-actions" style="margin-top:16px">
        <?= Display::shareButton(array('kicker' => 'Stablecoins on Solana', 'title' => fmt_usd($data['total']) . ' of stablecoins live on Solana', 'stats' => array(array(fmt_pct($data['share_of_all']), 'of all stablecoins'), array(fmt_usd($data['dex_vol']), 'DEX volume, 24 h')), 'bars' => $bars, 'file' => 'aftermint-solana-stablecoins', 'url' => am_abs('/stablecoins')), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/stablecoins')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </div>
    <div class="prose">
      <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
      <p class="small">The 250 largest stablecoins from Coingecko <code>/coins/markets?category=stablecoins</code>. Those with a Solana mint (from <code>/coins/list?include_platform=true</code>) are read onchain in batches of 30 with <code>/onchain/networks/solana/tokens/multi</code>: the mint's total supply is the supply on Solana. Share of supply = Solana value / the coin's market cap. * The Solana mint reports more than the coin's listed circulating supply.</p>
      <p class="small muted"><?= Display::attribution() ?>.</p>
    </div>
  </div>
</section>
