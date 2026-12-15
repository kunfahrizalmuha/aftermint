<?php
$d = $data;
$R = $d['rows'];
$age = time() - $d['updated'];
$coin = function ($id) {
    return am_url('/coin/' . rawurlencode($id));
};
$s = Sectors::cached();
$bars = array();
foreach (array_slice($R, 0, 6) as $r) {
    $bars[] = array($r['symbol'], round($r['top10'] * 100), 'var(--s8)', fmt_pct_whole($r['top10']) . ' top 10');
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('users') ?>Onchain</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('users', 'purple') ?>Who holds the biggest Solana tokens</h1>
    <p class="lede">For the <?= count($R) ?> largest Solana tokens: how many wallets hold them and how much of the supply sits with the top 10, 20 and 40 wallets. Exchange, team and treasury wallets count as holders too, so a high share is a question to ask, not a verdict.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= e(fmt_pct_whole($d['median_top10'])) ?></b><span>median share of supply held by the top 10 wallets</span></div>
    <div><b class="num"><?= (int) $d['over50'] ?> of <?= count($R) ?></b><span>tokens where the top 10 wallets hold more than half</span></div>
    <div><b class="num"><?= (int) $d['authority'] ?></b><span>still have a mint or freeze authority</span></div>
    <div><b class="num"><?= fmt_int(array_sum(array_map(function ($r) { return (int) $r['holders']; }, $R))) ?></b><span>holder accounts across these tokens</span></div>
  </div>
</div>

<section class="section" aria-labelledby="ds-h">
  <div class="container">
    <div class="section-head"><div><h2 id="ds-h" class="h-row"><?= Display::hi('bars', 'orange') ?>How concentrated each token is</h2><p>Each bar is 100% of the supply: top 10 wallets, wallets 11 to 20, 21 to 40, and everyone else. Most concentrated first. Tap or hover for the numbers.</p></div></div>
    <ul class="legend mix-legend" style="margin:0 0 12px">
      <li><span class="key key-sq" style="background:var(--s8)"></span>Top 10</li><li><span class="key key-sq" style="background:var(--s2)"></span>11 to 20</li><li><span class="key key-sq" style="background:var(--s4)"></span>21 to 40</li><li><span class="key key-sq" style="background:var(--s3)"></span>Everyone else</li>
    </ul>
    <ol class="hold-list">
      <?php foreach ($R as $r): ?>
        <li>
          <a class="tok-cell" href="<?= e($coin($r['id'])) ?>"><?= Display::avatar($r, 24) ?><span><b><?= e($r['symbol']) ?></b><small><?= $r['holders'] ? fmt_int($r['holders']) . ' holders' : '' ?></small></span></a>
          <span class="mix-bar mix-single hold-bar">
            <?php foreach (array(array('Top 10 wallets', $r['top10'], 'var(--s8)'), array('Wallets 11 to 20', $r['top11_20'], 'var(--s2)'), array('Wallets 21 to 40', $r['top21_40'], 'var(--s4)'), array('Everyone else', $r['rest'], 'var(--s3)')) as $seg): if ($seg[1] <= 0) continue; ?>
              <i style="flex-basis:<?= round($seg[1] * 100, 2) ?>%;background:<?= $seg[2] ?>" title="<?= e($r['symbol'] . ', ' . $seg[0] . ': ' . fmt_pct($seg[1])) ?>"><?php if ($seg[1] >= 0.12): ?><span><?= fmt_pct_whole($seg[1]) ?></span><?php endif; ?></i>
            <?php endforeach; ?>
          </span>
          <span class="hold-flags"><?php if ($r['mint_auth']): ?><span class="chip chip-warn chip-xs" title="The token's supply can still be increased by its mint authority">mint</span><?php endif; ?><?php if ($r['freeze_auth']): ?><span class="chip chip-warn chip-xs" title="Accounts holding this token can be frozen by its freeze authority">freeze</span><?php endif; ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
    <p class="figure-foot"><span>Read from each token's Solana mint.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="band" aria-labelledby="sc-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="sc-h" class="h-row"><?= Display::hi('layers', 'blue') ?>By sector</h2><p>Median share held by the top 10 wallets.</p></div></div>
      <ol class="vol-vs">
        <?php foreach ($d['sectors'] as $x): ?>
          <li><span class="db-name"><span class="key key-sq" style="background:<?= $x['color'] ?>"></span><?= e($x['name']) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(2, round($x['median'] * 100)) ?>%;background:<?= $x['color'] ?>"></i></span><span class="vv-num"><?= fmt_pct_whole($x['median']) ?><small><?= (int) $x['n'] ?> tokens</small></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div class="prose">
      <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
      <p class="small">The <?= count($R) ?> largest Solana-native tokens in the <a href="<?= e(am_url('/sectors')) ?>">sector universe</a> with a known mint, each read with Coingecko <code>/onchain/networks/solana/tokens/{mint}/info</code>: holder count, the share of supply in the top 10, 11 to 20 and 21 to 40 wallets, and whether a mint or freeze authority is still set. Refreshed every 12 hours.</p>
      <div class="share-actions">
        <?= Display::shareButton(array('kicker' => 'Solana holder concentration', 'title' => 'In ' . $d['over50'] . ' of the ' . count($R) . ' largest Solana tokens, 10 wallets hold more than half', 'stats' => array(array(fmt_pct_whole($d['median_top10']), 'median top 10 share'), array((string) $d['authority'], 'with mint or freeze authority')), 'bars' => $bars, 'file' => 'aftermint-solana-holders', 'url' => am_abs('/holders')), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/holders')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </div>
  </div>
</section>
