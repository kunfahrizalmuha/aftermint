<?php
$S = $data['sum'];
$age = time() - $data['updated'];
$cgn = function ($id) {
    return am_url('/nft/' . rawurlencode($id));
};
$sol = function ($v) {
    if ($v === null) {
        return 'not listed';
    }
    return ($v >= 1000 ? fmt_int(round($v)) : ($v >= 10 ? number_format($v, 1) : number_format($v, 2))) . ' SOL';
};
$pc = function ($v) {
    return $v === null ? 'pending' : fmt_chg($v / 100, abs($v) < 10 ? 1 : 0);
};
$bars = array();
foreach (array_slice($data['top'], 0, 6) as $r) {
    $bars[] = array(mb_strimwidth($r['name'], 0, 24, '...'), round($r['mcap']), 'var(--s7)', fmt_usd($r['mcap']));
}
$visible = function ($list) {
    return array_values(array_filter($list, function ($r) {
        return $r['name'] !== 'Name hidden (offensive)';
    }));
};
$cell = function ($r) use ($cgn) {
    $img = $r['image'] ? array('image' => $r['image'], 'name' => $r['name'], 'symbol' => $r['symbol']) : array('name' => $r['name'], 'symbol' => $r['symbol']);
    return '<a class="tok-cell" href="' . e($cgn($r['id'])) . '">' . Display::avatar($img, 28) . '<span><b>' . e($r['name']) . '</b><small>' . ($r['owners'] ? fmt_int($r['owners']) . ' owners' : 'owners not listed') . '</small></span></a>';
};
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('grid') ?>Markets</span><span>Updated <?= $age < 120 ? 'just now' : round($age / 60) . ' min ago' ?></span><a href="#method-h">How it is worked out</a></p>
    <h1 class="h-row"><?= Display::hi('grid', 'purple') ?>Solana NFT pulse</h1>
    <p class="lede">What the top Solana collections on Coingecko are worth, what sold today, and how their floors moved. Prices are shown in SOL and in dollars side by side, so a change in SOL's own price is not mistaken for a change in demand.</p>
  </header>
  <div class="figures four" aria-label="Solana NFTs in numbers">
    <div><b class="num"><?= e(fmt_usd($S['mcap'])) ?></b><span>market cap of the top <?= (int) $data['top_n'] ?> collections, <?= e($sol($S['mcap_sol'])) ?></span></div>
    <div><b class="num"><?= e(fmt_usd($S['vol'])) ?></b><span>traded in the last 24 hours across <?= (int) $data['collections'] ?> collections</span></div>
    <div><b class="num"><?= fmt_int($S['sales']) ?></b><span>sales in the last 24 hours</span></div>
    <div><b class="num <?= tone($data['median_fp_sol'] === null ? null : $data['median_fp_sol'] / 100) ?>"><?= e($pc($data['median_fp_sol'])) ?></b><span>median floor change in SOL (<?= e($pc($data['median_fp_usd'])) ?> in dollars)</span></div>
  </div>
</div>

<section class="section" aria-labelledby="top-h">
  <div class="container">
    <div class="section-head"><div><h2 id="top-h" class="h-row"><?= Display::hi('trophy', 'orange') ?>Largest collections</h2><p>By market cap (floor price times supply). Each name opens its collection page.</p></div></div>
    <div class="table-wrap"><table class="table table-compact">
      <thead><tr><th class="left" scope="col">Collection</th><th scope="col">Floor</th><th scope="col">Floor in $</th><th scope="col">24 h, SOL</th><th scope="col">24 h, $</th><th scope="col">Market cap</th><th scope="col">24 h volume</th><th scope="col">Sales</th></tr></thead>
      <tbody>
        <?php foreach ($visible($data['top']) as $r): ?>
          <tr>
            <td class="left"><?= $cell($r) ?></td>
            <td><b><?= e($sol($r['floor_sol'])) ?></b></td>
            <td><?= $r['floor_usd'] !== null ? e(fmt_usd_whole($r['floor_usd'])) : 'not listed' ?></td>
            <td class="<?= tone($r['fp_ch_sol'] === null ? null : $r['fp_ch_sol'] / 100) ?>"><?= e($pc($r['fp_ch_sol'])) ?></td>
            <td class="<?= tone($r['fp_ch_usd'] === null ? null : $r['fp_ch_usd'] / 100) ?>"><?= e($pc($r['fp_ch_usd'])) ?></td>
            <td><?= e(fmt_usd($r['mcap'])) ?></td>
            <td><?= $r['vol'] > 0 ? e(fmt_usd($r['vol'])) : '$0' ?></td>
            <td><?= fmt_int($r['sales']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="figure-foot"><span>Changes over the last 24 hours.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="band" aria-labelledby="mv-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="mv-h" class="h-row"><?= Display::hi('fire', 'orange') ?>Busiest today</h2><p>Most traded collections in the last 24 hours.</p></div></div>
      <ol class="mover-list">
        <?php foreach (array_slice($visible($data['busiest']), 0, 8) as $r): ?>
          <li><?= $cell($r) ?><span class="mv"><?= e(fmt_usd($r['vol'])) ?><small class="muted" style="display:block;font-size:13px;font-weight:500"><?= fmt_int($r['sales']) ?> sales</small></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('pulse', 'green') ?>Floor moves</h2><p>Biggest 24 hour floor changes in dollars, collections with $1,000+ of volume.</p></div></div>
      <div class="grid-2 movers-grid">
        <div><h3 class="h-sm">Up</h3><ol class="mover-list">
          <?php foreach (array_slice($visible($data['risers']), 0, 5) as $r): if ($r['fp_ch_usd'] <= 0) continue; ?><li><?= $cell($r) ?><span class="mv is-up"><?= e($pc($r['fp_ch_usd'])) ?></span></li><?php endforeach; ?>
        </ol></div>
        <div><h3 class="h-sm">Down</h3><ol class="mover-list">
          <?php foreach (array_slice($visible($data['fallers']), 0, 5) as $r): if ($r['fp_ch_usd'] >= 0) continue; ?><li><?= $cell($r) ?><span class="mv is-down"><?= e($pc($r['fp_ch_usd'])) ?></span></li><?php endforeach; ?>
        </ol></div>
      </div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="note-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="note-h" class="h-row"><?= Display::hi('book', 'green') ?>What it says</h2><p>Written by the code from the numbers above.</p></div></div>
      <article class="prose note-card">
        <?php $t = $visible($data['top']); $b = $visible($data['busiest']); ?>
        <p>The top <?= (int) $data['top_n'] ?> Solana NFT collections are worth <?= e(fmt_usd($S['mcap'])) ?> together, or <?= e($sol($S['mcap_sol'])) ?>. <?= $t ? e($t[0]['name']) . ' is the largest, with a floor of ' . e($sol($t[0]['floor_sol'])) . '.' : '' ?></p>
        <p><?= fmt_int($S['sales']) ?> sales moved <?= e(fmt_usd($S['vol'])) ?> in the last day<?= $b ? ', led by ' . e($b[0]['name']) . ' (' . e(fmt_usd($b[0]['vol'])) . ')' : '' ?>. The median floor moved <?= e($pc($data['median_fp_sol'])) ?> in SOL and <?= e($pc($data['median_fp_usd'])) ?> in dollars.</p>
      </article>
      <div class="share-actions" style="margin-top:16px">
        <?= Display::shareButton(array(
            'kicker' => 'Solana NFT pulse',
            'title' => 'Top ' . $data['top_n'] . ' Solana NFT collections: ' . fmt_usd($S['mcap']) . ', ' . fmt_int($S['sales']) . ' sales today',
            'stats' => array(array(fmt_usd($S['vol']), '24 h volume'), array(fmt_int($S['sales']), 'sales'), array($pc($data['median_fp_sol']), 'median floor, SOL')),
            'bars' => $bars,
            'file' => 'aftermint-solana-nfts-' . gmdate('Y-m-d', $data['updated']),
            'url' => am_abs('/nfts'),
        ), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/nfts')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </div>
    <div class="prose">
      <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is worked out</h2>
      <p class="small">Coingecko <code>/nfts/markets</code> with <code>asset_platform_id=solana</code>: the top 100 collections by market cap and the top 100 by 24 hour volume, refreshed hourly. Market cap is floor price times supply. Totals cover the top 100 by market cap; volume and sales cover every collection read. Names with slurs are hidden.</p>
      <p class="small muted">Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a>.</p>
    </div>
  </div>
</section>
