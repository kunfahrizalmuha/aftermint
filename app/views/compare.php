<?php
$C = $data['coins'];
$palette = array('var(--s1)', 'var(--s2)', 'var(--s3)', 'var(--s7)');
$series = array();
foreach ($C as $i => $c) {
    if (!$c['price_series']) {
        continue;
    }
    $p0 = $c['price_series'][0][1];
    $pts = array();
    foreach ($c['price_series'] as $p) {
        $pts[] = array($p[0], $p0 > 0 ? $p[1] / $p0 * 100 : null);
    }
    $series[] = array('name' => $c['symbol'], 'short' => $c['symbol'], 'color' => $palette[$i % 4], 'points' => $pts);
}
$ret90 = function ($c) {
    if (count($c['price_series']) < 2 || $c['price_series'][0][1] <= 0) {
        return null;
    }
    return end($c['price_series'])[1] / $c['price_series'][0][1] - 1;
};
$cap = function ($c) {
    $m = $c['max'] ? $c['max'] : $c['total'];
    return $c['circ'] && $m ? min(1, $c['circ'] / $m) : null;
};
$rows = array(
    array('Price', function ($c) { return fmt_usd($c['price'], false); }),
    array('Market cap', function ($c) { return fmt_usd($c['mcap']); }),
    array('24 h', function ($c) { return fmt_chg($c['ch24']); }, 'ch24'),
    array('7 days', function ($c) { return fmt_chg($c['ch7']); }, 'ch7'),
    array('30 days', function ($c) { return fmt_chg($c['ch30']); }, 'ch30'),
    array('90 days', function ($c) use ($ret90) { return fmt_chg($ret90($c)); }),
    array('1 year', function ($c) { return fmt_chg($c['ch1y']); }, 'ch1y'),
    array('From all-time high', function ($c) { return fmt_chg($c['ath_chg']); }, 'ath_chg'),
    array('Circulating supply', function ($c) use ($cap) { $f = $cap($c); return $f === null ? 'not listed' : fmt_pct_whole($f); }),
    array('Volume, 24 h', function ($c) { return fmt_usd($c['vol']); }),
    array('Holders', function ($c) { return $c['onchain'] && $c['onchain']['holders'] ? fmt_int($c['onchain']['holders']) : 'not on Solana'; }),
    array('Top 10 wallets hold', function ($c) { return $c['onchain'] && !empty($c['onchain']['dist']) ? round($c['onchain']['dist']['top10']) . '%' : 'not listed'; }),
);
// Plain-language takeaways.
$notes = array();
if (count($C) >= 2) {
    $best = null;
    $worst = null;
    foreach ($C as $c) {
        $r = $ret90($c);
        if ($r === null) {
            continue;
        }
        if ($best === null || $r > $ret90($best)) {
            $best = $c;
        }
        if ($worst === null || $r < $ret90($worst)) {
            $worst = $c;
        }
    }
    if ($best && $worst && $best !== $worst) {
        $notes[] = $best['symbol'] . ' did best over 90 days (' . fmt_chg($ret90($best)) . '), ' . $worst['symbol'] . ' worst (' . fmt_chg($ret90($worst)) . '): a gap of ' . fmt_pct_whole(abs((1 + $ret90($best)) / (1 + $ret90($worst)) - 1)) . '.';
    }
    $deep = null;
    foreach ($C as $c) {
        if ($c['ath_chg'] !== null && ($deep === null || $c['ath_chg'] < $deep['ath_chg'])) {
            $deep = $c;
        }
    }
    if ($deep) {
        $notes[] = $deep['symbol'] . ' is furthest from its all-time high: it would need to rise ' . fmt_pct_whole(1 / (1 + $deep['ath_chg']) - 1) . ' to get back.';
    }
    $lowf = null;
    foreach ($C as $c) {
        $f = $cap($c);
        if ($f !== null && ($lowf === null || $f < $cap($lowf))) {
            $lowf = $c;
        }
    }
    if ($lowf && $cap($lowf) < 0.95) {
        $notes[] = $lowf['symbol'] . ' has the most supply still to come: only ' . fmt_pct_whole($cap($lowf)) . ' is circulating.';
    }
    $conc = null;
    foreach ($C as $c) {
        if ($c['onchain'] && !empty($c['onchain']['dist']) && ($conc === null || $c['onchain']['dist']['top10'] > $conc['onchain']['dist']['top10'])) {
            $conc = $c;
        }
    }
    if ($conc) {
        $notes[] = 'Holders are most concentrated in ' . $conc['symbol'] . ': its top 10 wallets hold ' . round($conc['onchain']['dist']['top10']) . '% of supply.';
    }
}
$ids = implode(',', array_map(function ($c) { return $c['id']; }, $C));
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('bars') ?>Research</span><span>Pick up to four tokens</span></p>
    <h1 class="h-row"><?= Display::hi('bars', 'purple') ?>Compare Solana tokens</h1>
    <p class="lede">Up to four tokens side by side: 90 days of price from the same starting line, every key number in one table, and what the differences mean.</p>
  </header>
  <form class="cmp-form" id="cmp-form" action="<?= e(am_url('/compare')) ?>" method="get">
    <div class="cmp-chips" id="cmp-chips">
      <?php foreach ($C as $i => $c): ?><span class="cmp-chip" data-id="<?= e($c['id']) ?>"><i style="background:<?= $palette[$i % 4] ?>"></i><?= e($c['symbol']) ?><button type="button" aria-label="Remove <?= e($c['symbol']) ?>" data-cmp-remove="<?= e($c['id']) ?>">&times;</button></span><?php endforeach; ?>
    </div>
    <label class="sr-only" for="cmp-add">Add a token</label>
    <input class="input" id="cmp-add" list="cmp-list" placeholder="Add a token: type a name or symbol" autocomplete="off"<?= count($C) >= 4 ? ' disabled' : '' ?>>
    <datalist id="cmp-list"><?php foreach ($data['universe'] as $u): ?><option value="<?= e($u['symbol'] . ' - ' . $u['name']) ?>" data-id="<?= e($u['id']) ?>"></option><?php endforeach; ?></datalist>
    <input type="hidden" name="ids" id="cmp-ids" value="<?= e($ids) ?>">
  </form>
</div>

<?php if ($C): ?>
<section class="section" aria-labelledby="cmp-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="cmp-h" class="h-row"><?= Display::hi('line', 'blue') ?>90 days from the same start</h2><p>Each line starts at 100. Tap or hover for any day.</p></div></div>
      <div class="chart-box"><?= Display::chart($series, array('fmt' => function ($v) { return (string) round($v); }, 'label' => 'Price, indexed to 100 ninety days ago')) ?></div>
      <p class="figure-foot"><span>From Coingecko <code>/coins/{id}/market_chart</code>.</span><span><?= Display::attribution() ?></span></p>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('bulb', 'orange') ?>What the differences mean</h2></div></div>
      <?php if ($notes): ?><ul class="cmp-notes"><?php foreach ($notes as $n): ?><li><?= e($n) ?></li><?php endforeach; ?></ul><?php else: ?><p class="muted">Add a second token to compare.</p><?php endif; ?>
    </div>
  </div>
</section>
<section class="band" aria-labelledby="tbl-h">
  <div class="container">
    <div class="section-head"><div><h2 id="tbl-h" class="h-row"><?= Display::hi('list', 'purple') ?>Side by side</h2></div></div>
    <div class="table-wrap"><table class="table cmp-table">
      <thead><tr><th class="left sticky-col" scope="col"><span class="sr-only">Metric</span></th><?php foreach ($C as $i => $c): ?><th scope="col"><a class="tok-cell" href="<?= e(am_url('/coin/' . $c['id'])) ?>"><?= Display::avatar(array('image' => $c['image'], 'name' => $c['name'], 'symbol' => $c['symbol']), 24) ?><span><b><?= e($c['symbol']) ?></b></span></a></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr><th class="left sticky-col" scope="row"><?= e($r[0]) ?></th><?php foreach ($C as $c): $v = isset($r[2]) ? $c[$r[2]] : null; ?><td class="<?= isset($r[2]) ? tone($v) : '' ?>"><?= e($r[1]($c)) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <div class="share-actions">
      <button class="btn btn-ghost" type="button" data-copy="<?= e(am_abs('/compare?ids=' . $ids)) ?>" data-copy-msg="Link copied"><?= Display::icon('copy') ?>Copy link to this comparison</button>
    </div>
  </div>
</section>
<?php endif; ?>
