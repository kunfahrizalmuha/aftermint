<?php
$d = $data;
$coin = function ($id) { return am_url('/coin/' . rawurlencode($id)); };
$bucketColors = array('a' => 'var(--alive)', 'b' => 'var(--s4)', 'c' => 'var(--s2)', 'd' => 'var(--s8)', 'e' => '#9f1d1d');
$total = max(1, $d['tokens']);
$row = function ($r) use ($coin) {
    return '<tr><td class="left"><a class="tok-cell" href="' . e($coin($r['id'])) . '">' . Display::avatar($r, 24) . '<span><b>' . e($r['symbol']) . '</b><small>' . e($r['sector_name']) . '</small></span></a></td>'
        . '<td class="' . tone($r['dd']) . '"><b>' . e(fmt_chg($r['dd'])) . '</b></td>'
        . '<td>' . ($r['need'] !== null ? ($r['need'] < 0.005 ? 'at the high' : '+' . e(fmt_pct_whole($r['need']))) : 'not listed') . '</td>'
        . '<td>' . ($r['ath'] !== null ? e(fmt_usd($r['ath'], false)) : 'not listed') . '</td>'
        . '<td class="small">' . ($r['ath_date'] ? e(gmdate('M j, Y', $r['ath_date'])) : 'not listed') . '</td>'
        . '<td>' . e(fmt_usd($r['mcap'])) . '</td></tr>';
};
$thead = '<thead><tr><th class="left" scope="col">Token</th><th scope="col">From high</th><th scope="col">Needs to rise</th><th scope="col">All-time high</th><th scope="col">Set on</th><th scope="col">Market cap</th></tr></thead>';
$bars = array();
foreach ($d['buckets'] as $k => $b) {
    $bars[] = array($b['label'], $b['n'], $bucketColors[$k], $b['n'] . ' tokens');
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('line') ?>Research</span><span><?= fmt_int($d['tokens']) ?> Solana tokens</span></p>
    <h1 class="h-row"><?= Display::hi('line', 'orange') ?>Road to all-time high</h1>
    <p class="lede">How far every Solana token sits below its all-time high, and what it would take to get back. A token 50% down needs to double; 90% down, to rise tenfold.</p>
  </header>
  <div class="figures four">
    <div><b class="num is-down"><?= e(fmt_chg($d['median'])) ?></b><span>the median Solana token, from its all-time high</span></div>
    <div><b class="num"><?= (int) $d['buckets']['e']['n'] ?> of <?= fmt_int($d['tokens']) ?></b><span>are more than 90% below their high</span></div>
    <div><b class="num is-up"><?= (int) $d['buckets']['a']['n'] ?></b><span>are within 25% of their high</span></div>
    <div><b class="num"><?= (int) $d['recent_ath'] ?></b><span>set a new all-time high in the last 30 days</span></div>
  </div>
</div>

<section class="section" aria-labelledby="dist-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="dist-h" class="h-row"><?= Display::hi('bars', 'orange') ?>How far down</h2><p>Solana tokens by distance from their all-time high.</p></div></div>
      <div class="mix-bar mix-single mix-tall" role="img" aria-label="Tokens by distance from their all-time high">
        <?php foreach ($d['buckets'] as $k => $b): if (!$b['n']) continue; $sh = $b['n'] / $total; ?><i style="flex-basis:<?= round($sh * 100, 2) ?>%;background:<?= $bucketColors[$k] ?>" title="<?= e($b['label'] . ': ' . $b['n'] . ' tokens, ' . fmt_usd($b['mcap']) . ' of market cap') ?>" tabindex="0"><?php if ($sh >= 0.08): ?><span><?= (int) $b['n'] ?></span><?php endif; ?></i><?php endforeach; ?>
      </div>
      <ul class="legend mix-legend"><?php foreach ($d['buckets'] as $k => $b): ?><li><span class="key key-sq" style="background:<?= $bucketColors[$k] ?>"></span><?= e($b['label']) ?></li><?php endforeach; ?></ul>
      <p class="small" style="margin-top:16px"><b>What it means.</b> Most Solana tokens are deep in a drawdown, so a "cheap" chart is the normal state, not a signal. The tokens near their highs are the exception worth looking at.</p>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('layers', 'purple') ?>By sector</h2><p>Median distance from the high.</p></div></div>
      <ol class="vol-vs">
        <?php foreach ($d['sectors'] as $s): ?>
          <li><span class="db-name"><span class="key key-sq" style="background:<?= $s['color'] ?>"></span><?= e($s['name']) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(2, round(abs($s['median']) * 100)) ?>%;background:<?= $s['color'] ?>"></i></span><span class="vv-num is-down"><?= e(fmt_chg($s['median'])) ?><small><?= (int) $s['n'] ?> tokens</small></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="near-h">
  <div class="container">
    <div class="tabs" data-tabs>
      <div class="section-head"><div><h2 id="near-h" class="h-row"><?= Display::hi('trophy', 'green') ?>Nearest and furthest</h2><p>Tokens with $5M or more of market cap.</p></div></div>
      <div class="seg" role="tablist" aria-label="List"><button type="button" role="tab" aria-selected="true" data-tab-btn="near">Closest to their high</button><button type="button" role="tab" aria-selected="false" data-tab-btn="deep">Furthest from their high</button></div>
      <div data-tab-panel="near"><div class="table-wrap"><table class="table table-compact"><?= $thead ?><tbody><?php foreach ($d['near'] as $r) { echo $row($r); } ?></tbody></table></div></div>
      <div data-tab-panel="deep" hidden><div class="table-wrap"><table class="table table-compact"><?= $thead ?><tbody><?php foreach ($d['deep'] as $r) { echo $row($r); } ?></tbody></table></div></div>
    </div>
    <p class="figure-foot"><span>All-time highs in dollars from Coingecko <code>/coins/markets</code>.</span><span><?= Display::attribution() ?></span></p>
    <div class="share-actions">
      <?= Display::shareButton(array('kicker' => 'Road to all-time high', 'title' => 'The median Solana token is ' . fmt_pct_whole(-$d['median']) . ' below its all-time high', 'bars' => $bars, 'file' => 'aftermint-road-to-ath', 'url' => am_abs('/drawdowns')), 'Download image', 'btn') ?>
    </div>
  </div>
</section>
