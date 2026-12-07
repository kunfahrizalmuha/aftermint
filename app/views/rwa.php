<?php
$d = $data;
$R = $d['rows'];
$age = time() - $d['updated'];
$coin = function ($id) { return am_url('/coin/' . rawurlencode($id)); };
$T = $d['types'];
$tot = max(1, $d['total']);
$hist = array();
foreach ($d['history'] as $day => $h) {
    $hist[] = array(strtotime($day . ' UTC'), $h['total']);
}
$byType = array();
foreach ($R as $r) {
    $byType[$r['type']][] = $r;
}
$stocks = isset($byType['stocks']) ? $byType['stocks'] : array();
$top = $R ? $R[0] : null;
$bars = array();
foreach ($T as $t) {
    $bars[] = array($t['name'], round($t['usd']), $t['color'], fmt_usd($t['usd']));
}
$stockShare = 0.0;
$stockN = 0;
foreach ($stocks as $r) {
    if ($r['share'] !== null) {
        $stockShare += $r['share'];
        $stockN++;
    }
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('coin') ?>Onchain</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('coin', 'orange') ?>Real-world assets on Solana</h1>
    <p class="lede">Stocks, treasury bills, gold and credit, issued as tokens. For every real-world asset token Coingecko tracks with a Solana mint, how much of it actually lives on Solana, what kind of asset it is, and how Solana's slice compares with the whole market.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= e(fmt_usd($d['total'])) ?></b><span>of real-world assets live on Solana, across <?= count($R) ?> tokens</span></div>
    <div><b class="num"><?= e(fmt_pct($d['share'])) ?></b><span>of all tokenized real-world assets Coingecko tracks (<?= e(fmt_usd($d['all_rwa'])) ?>)</span></div>
    <div><b class="num"><?= count($stocks) ?></b><span>tokenized stocks and funds trade on Solana, <?= e(fmt_usd(isset($T[0]) ? array_sum(array_map(function ($r) { return $r['usd']; }, $stocks)) : 0)) ?> in all</span></div>
    <div><b class="num"><?= $top ? e($top['symbol']) : 'pending' ?></b><span><?= $top ? 'is the largest: ' . e(fmt_usd($top['usd'])) . ' on Solana (' . e($top['type_name']) . ')' : '' ?></span></div>
  </div>
</div>

<section class="section" aria-labelledby="ty-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="ty-h" class="h-row"><?= Display::hi('layers', 'blue') ?>What kind of assets</h2><p>Value on Solana by asset type. A token counts once, under its most specific Coingecko category.</p></div></div>
      <div class="stack-bar" role="img" aria-label="Real-world assets on Solana by type">
        <?php foreach ($T as $t): ?><i style="width:<?= max(0.5, round($t['usd'] / $tot * 100, 2)) ?>%;background:<?= $t['color'] ?>" data-tip="<?= e($t['name'] . ': ' . fmt_usd($t['usd']) . ', ' . fmt_pct($t['usd'] / $tot) . ' of the total, ' . $t['n'] . ' tokens') ?>"></i><?php endforeach; ?>
      </div>
      <ol class="vol-vs" style="margin-top:14px">
        <?php $mx = 1; foreach ($T as $t) { $mx = max($mx, $t['usd']); } foreach ($T as $t): ?>
          <li><span class="db-name"><span class="key key-sq" style="background:<?= $t['color'] ?>"></span><?= e($t['name']) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round($t['usd'] / $mx * 100, 1)) ?>%;background:<?= $t['color'] ?>"></i></span><span class="vv-num"><?= e(fmt_usd($t['usd'])) ?><small><?= (int) $t['n'] ?> token<?= $t['n'] === 1 ? '' : 's' ?></small></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('line', 'green') ?>Recorded daily</h2><p>Total value of real-world assets on Solana.</p></div></div>
      <?php if (count($hist) >= 2): ?>
        <div class="chart-box"><?= Display::chart(array(array('name' => 'RWA on Solana', 'color' => 'var(--s2)', 'points' => $hist)), array('h' => 220, 'area' => true, 'label' => 'Real-world assets on Solana, recorded daily')) ?></div>
      <?php else: ?>
        <div class="empty-note"><p class="small muted">The total is recorded every day from <?= e(gmdate('F j', $d['updated'])) ?>, so this chart fills in as the days pass. Today: <?= e(fmt_usd($d['total'])) ?>.</p></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="tk-h">
  <div class="container">
    <div class="section-head"><div><h2 id="tk-h" class="h-row"><?= Display::hi('bars', 'purple') ?>The largest real-world asset tokens on Solana</h2><p>"On Solana" is the coin's market cap times the share of its supply minted on Solana. Click a token for its page.</p></div></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th class="left" scope="col">Token</th><th class="left" scope="col">Asset type</th><th scope="col">On Solana</th><th scope="col">Share on Solana</th><th scope="col">Whole market cap</th><th scope="col">7 days</th><th scope="col">30 days</th><th scope="col">DEX volume 24 h</th></tr></thead>
      <tbody>
        <?php foreach (array_slice($R, 0, 25) as $r): ?>
          <tr>
            <td class="left"><a class="tok-cell" href="<?= e($coin($r['id'])) ?>"><?= Display::avatar($r, 24) ?><span><b><?= e($r['symbol']) ?></b><small><?= e(mb_strimwidth($r['name'], 0, 34, '...')) ?></small></span></a></td>
            <td class="left"><span class="key key-sq" style="background:<?= $r['color'] ?>"></span> <?= e($r['type_name']) ?></td>
            <td><?= e(fmt_usd($r['usd'])) ?></td>
            <td><?= $r['share'] !== null ? e(fmt_pct_whole($r['share'])) : 'n/a' ?></td>
            <td><?= e(fmt_usd($r['mcap'])) ?></td>
            <td class="<?= tone($r['ch7']) ?>"><?= e(fmt_chg($r['ch7'], 1)) ?></td>
            <td class="<?= tone($r['ch30']) ?>"><?= e(fmt_chg($r['ch30'], 1)) ?></td>
            <td><?= $r['dex_vol'] > 0 ? e(fmt_usd($r['dex_vol'])) : 'none' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</section>

<?php if ($stocks): ?>
<section class="section" aria-labelledby="st-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="st-h" class="h-row"><?= Display::hi('trophy', 'orange') ?>Tokenized stocks on Solana</h2><p>The largest by value on Solana. Most are issued on several chains; the bar shows how much of each one sits on Solana.</p></div></div>
      <ol class="vol-vs">
        <?php foreach (array_slice($stocks, 0, 12) as $r): ?>
          <li><a class="tok-cell" href="<?= e($coin($r['id'])) ?>"><?= Display::avatar($r, 24) ?><span><b><?= e($r['symbol']) ?></b></span></a><span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round(($r['share'] ?: 0) * 100, 1)) ?>%;background:var(--s1)"></i></span><span class="vv-num"><?= e(fmt_pct_whole($r['share'])) ?><small><?= e(fmt_usd($r['usd'])) ?></small></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <article class="prose note-card" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('book', 'green') ?>What it says</h2>
      <p>Solana holds <?= e(fmt_usd($d['total'])) ?> of tokenized real-world assets, <?= e(fmt_pct($d['share'])) ?> of the <?= e(fmt_usd($d['all_rwa'])) ?> Coingecko tracks in the category.<?php if ($T): ?> The biggest slice is <?= e(strtolower($T[0]['name'])) ?> at <?= e(fmt_usd($T[0]['usd'])) ?>.<?php endif; ?></p>
      <?php if ($stockN): ?><p>Solana is a stock market in miniature: <?= count($stocks) ?> tokenized stocks and funds have a Solana mint, and on average <?= e(fmt_pct_whole($stockShare / $stockN)) ?> of each one's supply sits on Solana rather than on other chains.</p><?php endif; ?>
      <p>Treasury and money market funds are the dollars that earn interest onchain. <?php foreach ($T as $t) { if ($t['key'] === 'treasuries') { echo 'On Solana they hold ' . e(fmt_usd($t['usd'])) . ' across ' . (int) $t['n'] . ' funds.'; } } ?></p>
      <div class="share-actions" style="margin-top:12px">
        <?= Display::shareButton(array('kicker' => 'Real-world assets on Solana', 'title' => fmt_usd($d['total']) . ' of real-world assets live on Solana', 'stats' => array(array(fmt_pct($d['share']), 'of all tokenized RWA'), array((string) count($stocks), 'tokenized stocks')), 'bars' => $bars, 'file' => 'aftermint-rwa-solana', 'url' => am_abs('/rwa')), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/rwa')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </article>
  </div>
</section>
<?php endif; ?>

<section class="section" aria-labelledby="method-h">
  <div class="container prose">
    <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
    <p class="small">The list comes from Coingecko <code>/coins/markets</code> for the <code>real-world-assets-rwa</code> category and its tokenized stock, treasury, gold, commodity and credit categories. A token's Solana mint comes from Coingecko's platform list, and its supply on Solana from <code>/onchain/networks/solana/tokens/multi</code>. A mint can hold tokens that are not circulating, so the value on Solana is the coin's market cap times the share of its total supply that sits on Solana; it is never more than the coin's market cap. Dollar stablecoins are left out (they have <a href="<?= e(am_url('/stablecoins')) ?>">their own page</a>). "Platforms and other RWA tokens" are tokens Coingecko files under real-world assets that are not a tokenized security, such as platform tokens.</p>
    <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
  </div>
</section>
