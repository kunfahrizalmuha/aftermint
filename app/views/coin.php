<?php
$c = $data;
$sector = null;
$season = null;
$s = Sectors::cached();
if ($s && !empty($s['rows'])) {
    foreach ($s['rows'] as $r) {
        if ($r['id'] === $c['id']) {
            $sector = isset($s['sectors'][$r['sector']]) ? $s['sectors'][$r['sector']] : null;
        }
    }
}
$solCh30 = $s && !empty($s['sol']['ch30']) ? $s['sol']['ch30'] / 100 : null;
$vsSol30 = $c['ch30'] !== null && $solCh30 !== null && $c['id'] !== 'solana' ? (1 + $c['ch30']) / (1 + $solCh30) - 1 : null;
$cap = $c['max'] ? $c['max'] : $c['total'];
$float = $c['circ'] && $cap ? min(1, $c['circ'] / $cap) : null;
$fmtPrice = function ($v) {
    // Under a cent, two significant digits, so chart ticks such as $0.0000035 and $0.000004 stay apart.
    $a = abs($v);
    if ($a > 0 && $a < 0.01) {
        return ($v < 0 ? "-" : '') . '$' . rtrim(rtrim(number_format($a, (int) min(12, 1 - floor(log10($a)))), '0'), '.');
    }
    return fmt_usd($v, false);
};
$age = time() - $c['updated'];
$oc = $c['onchain'];
?>
<div class="container">
  <header class="page-head coin-head">
    <p class="meta-line"><a href="<?= e(am_url('/sectors')) ?>">Sector rotation</a><?php if ($sector): ?><span class="lp-cell"><span class="key key-sq" style="background:<?= $sector['color'] ?>"></span><?= e($sector['name']) ?></span><?php endif; ?><?php if ($c['rank']): ?><span>Rank #<?= (int) $c['rank'] ?> by market cap</span><?php endif; ?><span>Updated <?= $age < 120 ? 'just now' : round($age / 60) . ' min ago' ?></span></p>
    <div class="coin-title">
      <?= Display::avatar(array('image' => $c['image'], 'name' => $c['name'], 'symbol' => $c['symbol']), 64) ?>
      <div>
        <h1><?= e($c['name']) ?> <span class="muted coin-sym"><?= e($c['symbol']) ?></span></h1>
        <p class="coin-price"><b class="num"><?= e($fmtPrice($c['price'])) ?></b> <span class="chip <?= $c['ch24'] !== null && $c['ch24'] < 0 ? 'chip-danger' : 'chip-ok' ?>"><?= e(fmt_chg($c['ch24'], 1)) ?> 24 h</span></p>
      </div>
    </div>
  </header>

  <div class="figures four">
    <div><b class="num"><?= e(fmt_usd($c['mcap'])) ?></b><span>market cap<?= $c['fdv'] ? ', ' . e(fmt_usd($c['fdv'])) . ' fully diluted' : '' ?></span></div>
    <div><b class="num"><?= e(fmt_usd($c['vol'])) ?></b><span>traded in 24 hours</span></div>
    <div><b class="num <?= tone($c['ch30']) ?>"><?= e(fmt_chg($c['ch30'])) ?></b><span>over 30 days<?= $vsSol30 !== null ? ', ' . e(fmt_chg($vsSol30)) . ' against SOL' : '' ?></span></div>
    <div><b class="num <?= tone($c['ath_chg']) ?>"><?= e(fmt_chg($c['ath_chg'])) ?></b><span>from its all-time high of <?= e($fmtPrice($c['ath'])) ?><?= $c['ath_date'] ? ' (' . e(gmdate('M Y', $c['ath_date'])) . ')' : '' ?></span></div>
  </div>
</div>

<section class="section" aria-labelledby="ch-h">
  <div class="container grid-7-5">
    <div>
      <div class="tabs" data-tabs>
        <div class="section-head"><div><h2 id="ch-h" class="h-row"><?= Display::hi('line', 'blue') ?>Last 90 days</h2><p>Tap or hover the chart for the value on each day.</p></div></div>
        <div class="seg" role="tablist" aria-label="Chart">
          <button type="button" role="tab" aria-selected="true" data-tab-btn="price">Price</button>
          <button type="button" role="tab" aria-selected="false" data-tab-btn="mcap">Market cap</button>
          <?php if ($c['vs_sol']): ?><button type="button" role="tab" aria-selected="false" data-tab-btn="sol">Against SOL</button><?php endif; ?>
        </div>
        <div class="chart-box" data-tab-panel="price"><?= Display::chart(array(array('name' => 'Price', 'color' => 'var(--s1)', 'points' => $c['price_series'])), array('fmt' => $fmtPrice, 'area' => true, 'label' => $c['name'] . ' price, 90 days')) ?></div>
        <div class="chart-box" data-tab-panel="mcap" hidden><?= Display::chart(array(array('name' => 'Market cap', 'color' => 'var(--s7)', 'points' => $c['mcap_series'])), array('area' => true, 'label' => $c['name'] . ' market cap, 90 days')) ?></div>
        <?php if ($c['vs_sol']): ?>
          <div class="chart-box" data-tab-panel="sol" hidden><?= Display::chart(array(array('name' => $c['symbol'], 'short' => $c['symbol'], 'color' => 'var(--s1)', 'points' => $c['vs_sol']['token']), array('name' => 'SOL', 'short' => 'SOL', 'color' => 'var(--text)', 'points' => $c['vs_sol']['sol'])), array('fmt' => function ($v) { return (string) round($v); }, 'label' => $c['symbol'] . ' against SOL, both starting at 100')) ?><p class="small muted" style="margin:6px 4px 0">Both start at 100 ninety days ago.</p></div>
        <?php endif; ?>
      </div>
      <p class="figure-foot"><span>Daily values from Coingecko <code>/coins/<?= e($c['id']) ?>/market_chart</code>.</span><span><?= Display::attribution() ?></span></p>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('pulse', 'green') ?>Performance</h2></div></div>
      <div class="table-wrap"><table class="table table-compact">
        <tbody>
          <?php foreach (array('24 hours' => 'ch24', '7 days' => 'ch7', '30 days' => 'ch30', '200 days' => 'ch200', '1 year' => 'ch1y') as $l => $k): ?>
            <tr><td class="left"><?= e($l) ?></td><td class="<?= tone($c[$k]) ?>"><b><?= e(fmt_chg($c[$k], abs((float) $c[$k]) < 0.1 ? 1 : 0)) ?></b></td></tr>
          <?php endforeach; ?>
          <?php if ($c['atl'] !== null && $c['atl'] > 0): ?><tr><td class="left">All-time low</td><td><?= e($fmtPrice($c['atl'])) ?></td></tr><?php endif; ?>
        </tbody>
      </table></div>
      <div class="section-head" style="margin-top:20px"><div><h2 class="h-row"><?= Display::hi('coin', 'orange') ?>Supply</h2></div></div>
      <dl class="kv">
        <dt>Circulating</dt><dd><?= $c['circ'] ? e(fmt_int(round($c['circ']))) : 'not listed' ?></dd>
        <dt>Maximum</dt><dd><?= $c['max'] ? e(fmt_int(round($c['max']))) : 'no maximum' ?></dd>
        <?php if ($float !== null): ?><dt>Circulating share</dt><dd><span class="float-bar"><i style="width:<?= max(2, round($float * 100)) ?>%"></i></span> <?= fmt_pct_whole($float) ?></dd><?php endif; ?>
        <?php if ($c['fdv'] && $c['mcap']): ?><dt>Not circulating yet</dt><dd><?= e(fmt_usd(max(0, $c['fdv'] - $c['mcap']))) ?></dd><?php endif; ?>
      </dl>
    </div>
  </div>
</section>

<?php if ($oc): ?>
<section class="band" aria-labelledby="oc-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="oc-h" class="h-row"><?= Display::hi('users', 'purple') ?>On Solana</h2><p>Holders and token settings read from the Solana mint through Coingecko's onchain API.</p></div></div>
      <dl class="kv">
        <dt>Mint</dt><dd class="mono small"><?= e(substr($c['mint'], 0, 6) . '...' . substr($c['mint'], -6)) ?> <button class="copy-btn" type="button" data-copy="<?= e($c['mint']) ?>" data-copy-msg="Address copied" aria-label="Copy the mint address"><?= Display::icon('copy') ?>Copy</button></dd>
        <dt>Holders</dt><dd><?= $oc['holders'] ? fmt_int($oc['holders']) : 'not listed' ?></dd>
        <dt>Mint authority</dt><dd><?= $oc['mint_authority'] === 'no' || $oc['mint_authority'] === null ? 'renounced' : '<span class="is-down">' . e($oc['mint_authority']) . '</span>' ?></dd>
        <dt>Freeze authority</dt><dd><?= $oc['freeze_authority'] === 'no' || $oc['freeze_authority'] === null ? 'renounced' : '<span class="is-down">' . e($oc['freeze_authority']) . '</span>' ?></dd>
      </dl>
      <?php if (!empty($oc['dist'])): $d = $oc['dist']; ?>
        <p class="label" style="margin:16px 0 6px">Who holds the supply</p>
        <?php $segs = array_filter(array(array('Top 10 wallets', $d['top10'], 'var(--s8)'), array('Wallets 11 to 20', $d['top11_20'], 'var(--s2)'), array('Wallets 21 to 40', $d['top21_40'], 'var(--s4)'), array('Everyone else', $d['rest'], 'var(--s3)')), function ($seg) { return $seg[1] > 0; }); ?>
        <div class="mix-bar mix-single" role="img" aria-label="<?= e(implode(', ', array_map(function ($seg) { return $seg[0] . ' ' . round($seg[1], 1) . '%'; }, $segs))) ?>">
          <?php foreach ($segs as $seg): ?>
            <i style="flex-basis:<?= round($seg[1], 2) ?>%;background:<?= $seg[2] ?>" title="<?= e($seg[0] . ': ' . round($seg[1], 1) . '%') ?>" tabindex="0"><?php if ($seg[1] >= 12): ?><span><?= e($seg[0]) ?> <?= round($seg[1]) ?>%</span><?php endif; ?></i>
          <?php endforeach; ?>
        </div>
        <ul class="legend mix-legend" style="margin-top:8px"><?php foreach ($segs as $seg): ?><li><span class="key key-sq" style="background:<?= $seg[2] ?>"></span><?= e($seg[0]) ?> <?= e(round($seg[1], 1) . '%') ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <p class="hub-actions"><a class="btn" href="<?= e(am_url('/token/' . $c['mint'])) ?>"><?= Display::icon('search') ?>Run the token check</a></p>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('bars', 'blue') ?>Busiest pools</h2><p>Its most active Solana pools in the last 24 hours.</p></div></div>
      <?php if ($oc['pools']): ?>
        <div class="table-wrap"><table class="table table-compact">
          <thead><tr><th class="left" scope="col">Pool</th><th scope="col">24 h volume</th><th scope="col">Liquidity</th><th scope="col">Trades</th></tr></thead>
          <tbody><?php foreach ($oc['pools'] as $pl): ?><tr><td class="left"><b><?= e($pl['name']) ?></b><small class="muted" style="display:block"><?= e($pl['dex']) ?></small></td><td><?= e(fmt_usd($pl['vol24'])) ?></td><td><?= $pl['reserve'] >= 1000 ? e(fmt_usd($pl['reserve'])) : 'not reported' ?></td><td><?= fmt_int($pl['txs']) ?></td></tr><?php endforeach; ?></tbody>
        </table></div>
      <?php else: ?><p class="muted">No Solana pools listed.</p><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($c['mint']) && $c['id'] !== 'solana'): ?>
<?= View::render('flow', array('mint' => $c['mint'], 'symbol' => $c['symbol'])) ?>
<?php endif; ?>

<section class="section" aria-labelledby="ab-h">
  <div class="container grid-7-5">
    <div class="prose">
      <h2 id="ab-h" class="h-row"><?= Display::hi('book', 'gray') ?>About <?= e($c['name']) ?></h2>
      <?php if ($c['desc']): ?><p><?= e($c['desc']) ?></p><?php else: ?><p class="muted">No description listed.</p><?php endif; ?>
      <?php if ($c['categories']): ?><p class="tag-row"><?php foreach (array_slice($c['categories'], 0, 10) as $cat): ?><span class="chip chip-plain chip-xs"><?= e($cat) ?></span> <?php endforeach; ?></p><?php endif; ?>
      <p class="small muted">Links: <?php if ($c['homepage']): ?><a href="<?= e($c['homepage']) ?>" target="_blank" rel="noopener nofollow">website</a>, <?php endif; ?><?php if ($c['twitter']): ?><a href="https://x.com/<?= e($c['twitter']) ?>" target="_blank" rel="noopener nofollow">X</a>, <?php endif; ?>data <a href="<?= e(am_url('/api/coin/' . $c['id'])) ?>">JSON</a>. Not financial advice. <?= Display::attribution() ?>.</p>
    </div>
    <div>
      <div class="share-actions">
        <?= Display::shareButton(array(
            'kicker' => 'Solana token',
            'title' => $c['name'] . ' (' . $c['symbol'] . '): ' . fmt_chg($c['ch30']) . ' in 30 days' . ($vsSol30 !== null ? ', ' . fmt_chg($vsSol30) . ' against SOL' : ''),
            'stats' => array(array(fmt_usd($c['price'], false), 'price'), array(fmt_usd($c['mcap']), 'market cap'), array(fmt_chg($c['ath_chg']), 'from all-time high')),
            'line' => $c['price_series'],
            'lineLabel' => 'Price, last 90 days',
            'lineColor' => 'var(--s1)',
            'file' => 'aftermint-' . $c['id'],
            'url' => am_abs('/coin/' . $c['id']),
        ), 'Download image', 'btn') ?>
      </div>
    </div>
  </div>
</section>
