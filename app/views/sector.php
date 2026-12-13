<?php
$d = $data;
$m = $d['meta'];
$R = $d['rows'];
$coin = function ($id) { return am_url('/coin/' . rawurlencode($id)); };
$big = array_values(array_filter($R, function ($r) { return $r['mcap'] >= 5e6; }));
$by = function ($k, $desc = true) use ($big) {
    $x = array_values(array_filter($big, function ($r) use ($k) { return $r[$k] !== null; }));
    usort($x, function ($a, $b) use ($k, $desc) { return ($desc ? $b[$k] < $a[$k] : $a[$k] < $b[$k]) ? -1 : 1; });
    return $x;
};
$best7 = array_slice($by('ch7'), 0, 5);
$worst7 = array_slice($by('ch7', false), 0, 5);
$sol = $d['sol'];
$hist = $d['history'];
$hasHist = count($hist) >= 2;
$sharePts = array();
$labels = array('d30' => 30, 'd14' => 14, 'd7' => 7, 'd1' => 1, 'now' => 0);
foreach ($labels as $k => $days) {
    if (isset($m['share'][$k]) && $m['share'][$k] !== null) {
        $sharePts[] = array(time() - $days * 86400, $m['share'][$k] * 100);
    }
}
$mover = function ($r) use ($coin) {
    return '<li><a class="tok-cell" href="' . e($coin($r['id'])) . '">' . Display::avatar($r, 24) . '<span><b>' . e($r['symbol']) . '</b><small>' . e(fmt_usd($r['mcap'])) . '</small></span></a><span class="mv ' . tone($r['ch7'] / 100) . '">' . e(fmt_chg($r['ch7'] / 100, 1)) . '</span></li>';
};
$bars = array();
foreach (array_slice($R, 0, 6) as $r) {
    $bars[] = array($r['symbol'], round($r['mcap']), $m['color'], fmt_usd($r['mcap']));
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('layers') ?>Sector deep dive</span><span>Updated <?= e(gmdate('F j, H:i', $d['updated'])) ?> UTC</span><a href="<?= e(am_url('/sectors')) ?>">All sectors</a></p>
    <h1 class="h-row"><span class="key key-sq" style="background:<?= $m['color'] ?>;width:18px;height:18px"></span><?= e($m['name']) ?> on Solana</h1>
    <p class="lede">Every coin created on Solana in the <?= e($m['name']) ?> group: its size, how it did against SOL, how hard it swings, how far it is from its best price, how much of it is in circulation and who holds it, with what the numbers say about the group as a whole.</p>
    <nav class="sector-tabs" aria-label="Other sectors">
      <?php foreach ($d['all'] as $x): ?><a href="<?= e(am_url('/sector/' . $x['key'])) ?>"<?= $x['key'] === $d['key'] ? ' aria-current="page"' : '' ?>><span class="key key-sq" style="background:<?= $x['color'] ?>"></span><?= e($x['name']) ?></a><?php endforeach; ?>
    </nav>
  </header>
  <div class="figures four">
    <div><b class="num"><?= e(fmt_usd($m['mcap'])) ?></b><span><?= (int) $m['coins'] ?> tokens, <?= e(fmt_pct($d['share_now'])) ?> of Solana-native market cap</span></div>
    <div><b class="num <?= tone($m['ret7']) ?>"><?= e(fmt_chg($m['ret7'], 1)) ?></b><span>7 days, market-cap weighted (SOL <?= e(fmt_chg($d['sol7'], 1)) ?>)</span></div>
    <div><b class="num"><?= (int) $d['beat'] ?> of <?= (int) $d['n7'] ?></b><span>tokens with $5M+ market cap beat SOL this week</span></div>
    <div><b class="num"><?= $d['median_beta'] !== null ? number_format($d['median_beta'], 2) : 'n/a' ?></b><span>median beta to SOL: how hard the sector swings</span></div>
  </div>
</div>

<section class="section" aria-labelledby="tb-h">
  <div class="container">
    <div class="section-head"><div><h2 id="tb-h" class="h-row"><?= Display::hi('bars', 'blue') ?>Every token in the sector</h2><p>By market cap. Click a token for its page, or the note icon for its research note.</p></div></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th class="left" scope="col">Token</th><th scope="col">Market cap</th><th scope="col">24 h</th><th scope="col">7 d</th><th scope="col">30 d</th><th scope="col">From ATH</th><th scope="col">Beta</th><th scope="col">Float</th><th scope="col">Top 10 hold</th><th scope="col"><span class="sr-only">Note</span></th></tr></thead>
      <tbody>
        <?php foreach (array_slice($R, 0, 40) as $r): ?>
          <tr>
            <td class="left"><a class="tok-cell" href="<?= e($coin($r['id'])) ?>"><?= Display::avatar($r, 24) ?><span><b><?= e($r['symbol']) ?></b><small><?= e(mb_strimwidth($r['name'], 0, 26, '...')) ?></small></span></a></td>
            <td><?= e(fmt_usd($r['mcap'])) ?></td>
            <td class="<?= tone($r['ch24'] !== null ? $r['ch24'] / 100 : null) ?>"><?= e(fmt_chg($r['ch24'] !== null ? $r['ch24'] / 100 : null, 1)) ?></td>
            <td class="<?= tone($r['ch7'] !== null ? $r['ch7'] / 100 : null) ?>"><?= e(fmt_chg($r['ch7'] !== null ? $r['ch7'] / 100 : null, 1)) ?></td>
            <td class="<?= tone($r['ch30'] !== null ? $r['ch30'] / 100 : null) ?>"><?= e(fmt_chg($r['ch30'] !== null ? $r['ch30'] / 100 : null, 1)) ?></td>
            <td><?= $r['ath_chg'] !== null ? e(fmt_chg($r['ath_chg'] / 100)) : '<span class="muted small">not listed</span>' ?></td>
            <td><?= $r['beta'] !== null ? number_format($r['beta'], 2) : '<span class="muted small" data-tip="Beta is measured for tokens with $5M or more of market cap">not measured</span>' ?></td>
            <td><?= $r['float'] !== null ? e(fmt_pct_whole($r['float'])) : '<span class="muted small">not listed</span>' ?></td>
            <td><?= $r['top10'] !== null ? e(fmt_pct_whole($r['top10'])) : '<span class="muted small" data-tip="Holder concentration is read for the largest Solana tokens only">not measured</span>' ?></td>
            <td><a class="icon-link" href="<?= e(am_url('/report/' . rawurlencode($r['id']))) ?>" aria-label="Research note on <?= e($r['symbol']) ?>" data-tip="Research note"><?= Display::icon('book') ?></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if (count($R) > 40): ?><p class="small muted" style="margin-top:8px">The 40 largest of <?= count($R) ?>. Filter all of them in the <a href="<?= e(am_url('/screener')) ?>">screener</a>.</p><?php endif; ?>
    <p class="small muted" style="margin-top:8px">Beta is measured for tokens with $5M+ market cap and holder concentration for the largest tokens; "not measured" means the token is outside those lists.</p>
  </div>
</section>

<section class="band" aria-labelledby="mv-h">
  <div class="container grid-7-5">
    <div class="grid-2 tight">
      <div>
        <div class="section-head"><div><h2 id="mv-h" class="h-row" style="font-size:1.05rem"><?= Display::hi('fire', 'green') ?>Best 7 days</h2></div></div>
        <ol class="mover-list"><?php foreach ($best7 as $r) { echo $mover($r); } ?></ol>
      </div>
      <div>
        <div class="section-head"><div><h2 class="h-row" style="font-size:1.05rem"><?= Display::hi('shield', 'orange') ?>Worst 7 days</h2></div></div>
        <ol class="mover-list"><?php foreach ($worst7 as $r) { echo $mover($r); } ?></ol>
      </div>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('line', 'purple') ?>Share of Solana market cap</h2><p><?= $hasHist ? 'Recorded daily.' : 'Estimated for past dates from each token\'s price change.' ?></p></div></div>
      <div class="chart-box"><?= Display::chart(array(array('name' => $m['name'] . ' share', 'color' => $m['color'], 'points' => $hasHist ? $hist : $sharePts)), array('h' => 200, 'fmt' => function ($v) { return number_format($v, 1) . '%'; }, 'label' => $m['name'] . ' share of Solana market cap')) ?></div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="say-h">
  <div class="container grid-7-5">
    <article class="prose note-card">
      <h2 id="say-h" class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('book', 'green') ?>What it says</h2>
      <p><?= e($m['name']) ?> is <?= e(fmt_usd($m['mcap'])) ?> across <?= (int) $m['coins'] ?> Solana-native tokens, <?= e(fmt_pct($d['share_now'])) ?> of the Solana-native market. It is <?= e(Season::chg($m['ret7'])) ?> this week against SOL's <?= e(Season::chg($d['sol7'])) ?>, and <?= (int) $d['beat'] ?> of <?= (int) $d['n7'] ?> of its larger tokens beat SOL.</p>
      <p>The typical token is <?= $d['median_dd'] !== null ? e(fmt_pct(abs($d['median_dd']))) . ' below its all-time high' : 'of unknown distance from its high' ?>, has <?= $d['median_float'] !== null ? e(fmt_pct_whole($d['median_float'])) : 'an unknown share' ?> of its supply circulating<?= $d['median_top10'] !== null ? ' and ' . e(fmt_pct_whole($d['median_top10'])) . ' held by its 10 largest wallets' : '' ?>. A median beta of <?= $d['median_beta'] !== null ? number_format($d['median_beta'], 2) : 'n/a' ?> means the sector <?= $d['median_beta'] !== null && $d['median_beta'] > 1.2 ? 'amplifies SOL\'s moves' : ($d['median_beta'] !== null && $d['median_beta'] < 0.8 ? 'moves less than SOL' : 'moves roughly with SOL') ?>.</p>
      <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
    </article>
    <div class="share-actions" style="align-self:start">
      <?= Display::shareButton(array('kicker' => $m['name'] . ' on Solana', 'title' => $m['name'] . ' on Solana: ' . fmt_usd($m['mcap']) . ', ' . fmt_chg($m['ret7'], 1) . ' this week', 'stats' => array(array($d['beat'] . ' of ' . $d['n7'], 'beat SOL this week'), array($d['median_beta'] !== null ? number_format($d['median_beta'], 2) : 'n/a', 'median beta')), 'bars' => $bars, 'file' => 'aftermint-sector-' . $d['key'], 'url' => am_abs('/sector/' . $d['key'])), 'Download image', 'btn') ?>
      <a class="btn btn-ghost" href="<?= e(am_url('/api/sector/' . $d['key'])) ?>"><?= Display::icon('code') ?>JSON</a>
    </div>
  </div>
</section>
