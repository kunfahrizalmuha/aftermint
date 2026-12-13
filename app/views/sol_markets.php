<?php
$V = $data['venues'];
$age = time() - $data['updated'];
$cex = $data['cex_total'];
$dex = $data['dex_vol'];
$both = $cex + $dex;
$byDepth = $V;
usort($byDepth, function ($a, $b) {
    return ($b['up2'] + $b['down2']) < ($a['up2'] + $a['down2']) ? -1 : 1;
});
$maxD = $byDepth ? max(1, $byDepth[0]['up2'] + $byDepth[0]['down2']) : 1;
$med = $data['median_vpd'];
$bars = array();
foreach (array_slice($byDepth, 0, 6) as $v) {
    $bars[] = array($v['venue'], round($v['up2'] + $v['down2']), 'var(--s1)', fmt_usd($v['up2'] + $v['down2']) . ' within 2%');
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('pulse') ?>Trading</span><span>Updated <?= $age < 120 ? 'just now' : round($age / 60) . ' min ago' ?></span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('bars', 'green') ?>Where SOL trades</h1>
    <p class="lede">Every place where Coingecko sees SOL traded: exchange companies such as Binance, and trading sites that run on Solana itself. Volume shows where trades are reported; depth, the orders waiting close to the price, shows where you can actually buy or sell a large amount.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= e(fmt_usd($cex)) ?></b><span>SOL traded in 24 h on <?= count($V) ?> exchanges, <?= (int) $data['markets'] ?> markets</span></div>
    <div><b class="num"><?= e(fmt_usd($dex)) ?></b><span>SOL against stablecoins on Solana DEXes, <?= $both > 0 ? e(fmt_pct($dex / $both)) : '' ?> of the two together</span></div>
    <div><b class="num"><?= e(fmt_usd($data['depth'])) ?></b><span>of orders within 2% of the price, across exchanges</span></div>
    <div><b class="num"><?= $data['median_spread'] !== null ? number_format($data['median_spread'], 3) . '%' : 'pending' ?></b><span>median bid-ask spread</span></div>
  </div>
</div>

<section class="section" aria-labelledby="dp-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="dp-h" class="h-row"><?= Display::hi('layers', 'blue') ?>Where the real liquidity is</h2><p>Dollars it takes to move SOL 2% up plus 2% down, by exchange. The deepest books first.</p></div></div>
      <ol class="vol-vs">
        <?php foreach (array_slice($byDepth, 0, 12) as $v): $d = $v['up2'] + $v['down2']; ?>
          <li>
            <span class="db-name"><?= e($v['venue']) ?></span>
            <span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round($d / $maxD * 100, 1)) ?>%;background:var(--s1)"></i></span>
            <span class="vv-num"><?= e(fmt_usd($d)) ?><small><?= e(fmt_usd($v['vol'])) ?> volume</small></span>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('shield', 'orange') ?>Volume without depth</h2><p>Volume for each dollar of depth within 2%. Far above the median (<?= $med !== null ? round($med) . 'x' : 'pending' ?>) means reported volume with little order book behind it.</p></div></div>
      <?php $odd = array_values(array_filter($V, function ($v) use ($med) { return $med && $v['vol_per_depth'] !== null && $v['vol'] >= 5e7 && $v['vol_per_depth'] >= 4 * $med; })); usort($odd, function ($a, $b) { return $b['vol_per_depth'] < $a['vol_per_depth'] ? -1 : 1; }); ?>
      <?php if ($odd): ?>
        <div class="table-wrap"><table class="table table-compact">
          <thead><tr><th class="left" scope="col">Exchange</th><th scope="col">Volume</th><th scope="col">Depth 2%</th><th scope="col">Ratio</th></tr></thead>
          <tbody><?php foreach (array_slice($odd, 0, 10) as $v): ?><tr><td class="left"><?= e($v['venue']) ?></td><td><?= e(fmt_usd($v['vol'])) ?></td><td><?= e(fmt_usd($v['up2'] + $v['down2'])) ?></td><td class="is-down"><b><?= round($v['vol_per_depth']) ?>x</b></td></tr><?php endforeach; ?></tbody>
        </table></div>
      <?php else: ?><p class="muted">No exchange with $50M+ of volume stands out right now.</p><?php endif; ?>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="q-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="q-h" class="h-row"><?= Display::hi('coin', 'purple') ?>What SOL is traded against</h2><p>Share of centralized exchange volume by quote currency.</p></div></div>
      <ol class="vol-vs">
        <?php $qm = $data['quotes'] ? $data['quotes'][0]['share'] : 1; foreach (array_slice($data['quotes'], 0, 8) as $q): ?>
          <li><span class="db-name"><?= e($q['quote']) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round($q['share'] / max(0.01, $qm) * 100)) ?>%;background:var(--s7)"></i></span><span class="vv-num"><?= e(fmt_pct($q['share'])) ?><small><?= e(fmt_usd($q['vol'])) ?></small></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('bars', 'green') ?>SOL on Solana DEXes</h2><p>SOL against stablecoins in the busiest Solana pools, by DEX. <a href="<?= e(am_url('/dexes')) ?>">DEX share</a>.</p></div></div>
      <?php if ($data['dex_pools']): $dm = max($data['dex_pools']); ?>
        <ol class="vol-vs">
          <?php foreach (array_slice($data['dex_pools'], 0, 8, true) as $name => $v): ?>
            <li><span class="db-name"><?= e($name) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round($v / $dm * 100)) ?>%;background:var(--s3)"></i></span><span class="vv-num"><?= e(fmt_usd($v)) ?></span></li>
          <?php endforeach; ?>
        </ol>
      <?php else: ?><p class="muted">The pools dataset is loading.</p><?php endif; ?>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="ex-h">
  <div class="container">
    <div class="section-head"><div><h2 id="ex-h" class="h-row"><?= Display::hi('list', 'blue') ?>Every exchange</h2><p>By 24 hour SOL volume.</p></div></div>
    <div class="table-wrap"><table class="table table-compact">
      <thead><tr><th class="left" scope="col">Exchange</th><th scope="col">Volume, 24 h</th><th scope="col">Share</th><th scope="col">Markets</th><th scope="col">Spread</th><th scope="col">+2% depth</th><th scope="col">&minus;2% depth</th></tr></thead>
      <tbody>
        <?php foreach (array_slice($V, 0, 30) as $v): ?>
          <tr><td class="left"><?= e($v['venue']) ?></td><td><?= e(fmt_usd($v['vol'])) ?></td><td><?= e(fmt_pct($v['share'])) ?></td><td><?= (int) $v['pairs'] ?></td><td><?= $v['spread'] !== null ? number_format($v['spread'], 3) . '%' : 'not listed' ?></td><td><?= e(fmt_usd($v['up2'])) ?></td><td><?= e(fmt_usd($v['down2'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="figure-foot"><span>Anomalous and stale markets left out, as Coingecko flags them.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container grid-7-5">
    <div class="prose">
      <h2 id="method-h" class="h-row"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
      <p>Coingecko <code>/coins/solana/tickers?depth=true</code>, the 300 busiest SOL markets, refreshed every 30 minutes. Depth is <code>cost_to_move_up_usd</code> plus <code>cost_to_move_down_usd</code>: the orders within 2% of the price. DEX volume is SOL against stablecoins in the 200 busiest Solana pools from <code>/onchain/networks/solana/pools</code>, so it leaves out quieter pools.</p>
      <p class="small muted"><?= Display::attribution() ?>.</p>
    </div>
    <div class="share-actions" style="align-self:start">
      <?= Display::shareButton(array('kicker' => 'Where SOL trades', 'title' => fmt_usd($data['depth']) . ' of SOL orders sit within 2% of the price', 'stats' => array(array(fmt_usd($cex), 'CEX volume, 24 h'), array(fmt_usd($dex), 'DEX volume, 24 h')), 'bars' => $bars, 'file' => 'aftermint-where-sol-trades', 'url' => am_abs('/sol-markets')), 'Download image', 'btn') ?>
      <a class="btn btn-ghost" href="<?= e(am_url('/api/sol-markets')) ?>"><?= Display::icon('code') ?>JSON</a>
    </div>
  </div>
</section>
