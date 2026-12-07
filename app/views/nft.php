<?php
$n = $data;
$sol = function ($v) {
    if ($v === null) {
        return 'not listed';
    }
    return ($v >= 1000 ? fmt_int(round($v)) : ($v >= 10 ? number_format($v, 1) : number_format($v, 2))) . ' SOL';
};
$pc = function ($v) {
    return $v === null ? 'pending' : fmt_chg($v / 100, abs($v) < 10 ? 1 : 0);
};
$perOwner = $n['owners'] > 0 && $n['supply'] ? $n['supply'] / $n['owners'] : null;
$age = time() - $n['updated'];
?>
<?php if ($n['banner']): ?><div class="nft-banner" style="background-image:url('<?= e($n['banner']) ?>')" role="img" aria-label="<?= e($n['name']) ?> banner"></div><?php endif; ?>
<div class="container">
  <header class="page-head coin-head">
    <p class="meta-line"><a href="<?= e(am_url('/nfts')) ?>">Solana NFT pulse</a><span>Updated <?= $age < 120 ? 'just now' : round($age / 60) . ' min ago' ?></span></p>
    <div class="coin-title">
      <?= Display::avatar(array('image' => $n['image_large'] ?: $n['image'], 'name' => $n['name'], 'symbol' => $n['symbol']), 64) ?>
      <div>
        <h1><?= e($n['name']) ?></h1>
        <p class="coin-price"><b class="num"><?= e($sol($n['floor_sol'])) ?></b> <span class="muted">floor, <?= $n['floor_usd'] !== null ? e(fmt_usd_whole($n['floor_usd'])) : 'not listed' ?></span> <span class="chip <?= $n['fp_ch_sol'] !== null && $n['fp_ch_sol'] < 0 ? 'chip-danger' : 'chip-ok' ?>"><?= e($pc($n['fp_ch_sol'])) ?> 24 h in SOL</span></p>
      </div>
    </div>
  </header>
  <div class="figures four">
    <div><b class="num"><?= e(fmt_usd($n['mcap'])) ?></b><span>market cap, <?= e($sol($n['mcap_sol'])) ?></span></div>
    <div><b class="num"><?= $n['vol'] > 0 ? e(fmt_usd($n['vol'])) : '$0' ?></b><span>traded in 24 hours, <?= fmt_int($n['sales']) ?> sales</span></div>
    <div><b class="num"><?= $n['owners'] ? fmt_int($n['owners']) : 'not listed' ?></b><span>owners<?= $perOwner ? ', ' . number_format($perOwner, 1) . ' items each on average' : '' ?></span></div>
    <div><b class="num <?= tone($n['ath_chg'] === null ? null : $n['ath_chg'] / 100) ?>"><?= e($pc($n['ath_chg'])) ?></b><span>from its all-time high floor of <?= e($sol($n['ath_sol'])) ?><?= $n['ath_date'] ? ' (' . e(gmdate('M Y', $n['ath_date'])) . ')' : '' ?></span></div>
  </div>
</div>

<section class="section" aria-labelledby="fl-h">
  <div class="container grid-7-5">
    <div>
      <div class="tabs" data-tabs>
        <div class="section-head"><div><h2 id="fl-h" class="h-row"><?= Display::hi('line', 'purple') ?>Last 90 days</h2><p>Floor in SOL and in dollars, daily volume and market cap. Hover for each day.</p></div></div>
        <div class="seg" role="tablist" aria-label="Chart">
          <button type="button" role="tab" aria-selected="true" data-tab-btn="sol">Floor in SOL</button>
          <button type="button" role="tab" aria-selected="false" data-tab-btn="usd">Floor in $</button>
          <button type="button" role="tab" aria-selected="false" data-tab-btn="vol">Volume</button>
          <button type="button" role="tab" aria-selected="false" data-tab-btn="mc">Market cap</button>
        </div>
        <div class="chart-box" data-tab-panel="sol"><?= Display::chart(array(array('name' => 'Floor', 'color' => 'var(--s7)', 'points' => $n['floor_series_sol'])), array('fmt' => function ($v) { return ($v >= 100 ? round($v) : round($v, 2)) . ' SOL'; }, 'area' => true, 'label' => $n['name'] . ' floor in SOL')) ?></div>
        <div class="chart-box" data-tab-panel="usd" hidden><?= Display::chart(array(array('name' => 'Floor', 'color' => 'var(--s1)', 'points' => $n['floor_series_usd'])), array('fmt' => function ($v) { return fmt_usd_whole($v); }, 'area' => true, 'label' => $n['name'] . ' floor in dollars')) ?></div>
        <div class="chart-box" data-tab-panel="vol" hidden><?= Display::chart(array(array('name' => 'Volume', 'color' => 'var(--s2)', 'points' => $n['vol_series'])), array('area' => true, 'zero' => true, 'label' => $n['name'] . ' daily volume')) ?></div>
        <div class="chart-box" data-tab-panel="mc" hidden><?= Display::chart(array(array('name' => 'Market cap', 'color' => 'var(--s3)', 'points' => $n['mcap_series'])), array('area' => true, 'label' => $n['name'] . ' market cap')) ?></div>
      </div>
      <p class="figure-foot"><span>From Coingecko <code>/nfts/<?= e($n['id']) ?>/market_chart</code>.</span><span><?= Display::attribution() ?></span></p>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('pulse', 'green') ?>Floor changes</h2><p>In SOL, so a move in SOL itself does not count.</p></div></div>
      <div class="table-wrap"><table class="table table-compact"><tbody>
        <?php foreach (array('24 hours' => 'fp_ch_sol', '7 days' => 'fp7', '30 days' => 'fp30', '1 year' => 'fp1y') as $l => $k): ?>
          <tr><td class="left"><?= e($l) ?></td><td class="<?= tone($n[$k] === null ? null : $n[$k] / 100) ?>"><b><?= e($pc($n[$k])) ?></b></td></tr>
        <?php endforeach; ?>
        <tr><td class="left">Floor change in dollars, 24 h</td><td class="<?= tone($n['fp_ch_usd'] === null ? null : $n['fp_ch_usd'] / 100) ?>"><?= e($pc($n['fp_ch_usd'])) ?></td></tr>
        <tr><td class="left">Average sale, 24 h</td><td><?= $n['avg_sale'] !== null ? e($sol($n['avg_sale'])) : 'no sales' ?></td></tr>
        <tr><td class="left">Items</td><td><?= $n['supply'] ? fmt_int(round($n['supply'])) : 'not listed' ?></td></tr>
      </tbody></table></div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="ab-h">
  <div class="container grid-7-5">
    <div class="prose">
      <h2 id="ab-h" class="h-row"><?= Display::hi('book', 'gray') ?>About the collection</h2>
      <?php if ($n['desc']): ?><p><?= e($n['desc']) ?></p><?php else: ?><p class="muted">No description listed.</p><?php endif; ?>
      <p class="small muted"><?php foreach ($n['links'] as $l): ?><a href="<?= e($l[1]) ?>" target="_blank" rel="noopener nofollow"><?= e($l[0]) ?></a> &middot; <?php endforeach; ?><?php if ($n['contract']): ?>Collection address <span class="mono"><?= e(substr($n['contract'], 0, 6) . '...' . substr($n['contract'], -6)) ?></span> &middot; <?php endif; ?><a href="<?= e(am_url('/api/nft/' . $n['id'])) ?>">JSON</a>. <?= Display::attribution() ?>.</p>
    </div>
    <div>
      <div class="share-actions">
        <?= Display::shareButton(array(
            'kicker' => 'Solana NFT',
            'title' => $n['name'] . ': floor ' . $sol($n['floor_sol']) . ', ' . $pc($n['fp30']) . ' in 30 days',
            'stats' => array(array($sol($n['floor_sol']), 'floor'), array(fmt_usd($n['mcap']), 'market cap'), array($n['owners'] ? fmt_int($n['owners']) : 'not listed', 'owners')),
            'line' => $n['floor_series_sol'],
            'lineLabel' => 'Floor in SOL, last 90 days',
            'lineColor' => 'var(--s7)',
            'file' => 'aftermint-nft-' . $n['id'],
            'url' => am_abs('/nft/' . $n['id']),
        ), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/nfts')) ?>"><?= Display::icon('grid') ?>All collections</a>
      </div>
    </div>
  </div>
</section>
