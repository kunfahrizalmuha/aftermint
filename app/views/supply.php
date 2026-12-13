<?php
$cg = function ($id) {
    return am_url('/coin/' . rawurlencode($id));
};
$age = time() - $data['updated'];
$maxFdv = 1;
foreach ($data['sectors'] as $s) {
    $maxFdv = max($maxFdv, $s['fdv']);
}
$bars = array();
foreach (array_slice($data['top_locked'], 0, 6) as $r) {
    $bars[] = array($r['symbol'], round($r['locked']), 'var(--s2)', fmt_usd($r['locked']) . ' locked');
}
$tokenList = function ($list) use ($cg) {
    $h = '<div class="table-wrap"><table class="table table-compact"><thead><tr><th class="left" scope="col">Token</th><th class="left" scope="col">Circulating</th><th scope="col">Market cap</th><th scope="col">Fully diluted</th><th scope="col">Not yet out</th></tr></thead><tbody>';
    foreach ($list as $r) {
        $h .= '<tr><td class="left"><a class="tok-cell" href="' . e($cg($r['id'])) . '">' . Display::avatar($r, 24) . '<span><b>' . e($r['symbol']) . '</b><small>' . e(Display::safeName($r['name'])) . '</small></span></a></td>'
            . '<td class="left"><span class="float-bar" title="' . e(fmt_pct($r['float']) . ' of max supply circulating') . '"><i style="width:' . max(2, round($r['float'] * 100)) . '%"></i></span><small class="float-num">' . fmt_pct_whole($r['float']) . '</small></td>'
            . '<td>' . e(fmt_usd($r['mcap'])) . '</td><td>' . e(fmt_usd($r['fdv'])) . '</td><td><b>' . e(fmt_usd($r['locked'])) . '</b></td></tr>';
    }
    return $h . '</tbody></table></div>';
};
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('layers') ?>Markets</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span><a href="#method-h">How it is worked out</a></p>
    <h1 class="h-row"><?= Display::hi('coin', 'orange') ?>Supply overhang: what is still to come</h1>
    <p class="lede">Market cap counts only the coins already in circulation. Fully diluted value counts every coin that will ever exist. The gap is supply still to be released, which can push a price down when it arrives. Here it is for every Solana coin tracked.</p>
  </header>
  <div class="figures four" aria-label="Supply overhang in numbers">
    <div><b class="num"><?= e(fmt_usd($data['mcap'])) ?></b><span>market cap of the <?= fmt_int($data['tokens']) ?> Solana tokens</span></div>
    <div><b class="num"><?= e(fmt_usd($data['fdv'])) ?></b><span>fully diluted, at today's prices</span></div>
    <div><b class="num is-down"><?= e(fmt_usd($data['locked'])) ?></b><span>not circulating yet, <?= fmt_pct(1 - $data['float']) ?> of fully diluted value</span></div>
    <div><b class="num"><?= fmt_int($data['buckets']['b5']['n']) ?></b><span>tokens already fully circulating</span></div>
  </div>
</div>

<section class="section" aria-labelledby="sec-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="sec-h" class="h-row"><?= Display::hi('bars', 'purple') ?>By sector: circulating and still to come</h2><p>Solid: market cap today. Light: value not circulating yet. Bars share one scale.</p></div></div>
      <ol class="overhang">
        <?php foreach ($data['sectors'] as $s): ?>
          <li>
            <span class="db-name"><span class="key key-sq" style="background:<?= $s['color'] ?>"></span><?= e($s['name']) ?></span>
            <span class="oh-bar" title="<?= e($s['name'] . ': ' . fmt_usd($s['mcap']) . ' circulating, ' . fmt_usd($s['locked']) . ' still to come') ?>"><i class="oh-mc" style="width:<?= round($s['mcap'] / $maxFdv * 100, 2) ?>%;background:<?= $s['color'] ?>"></i><i class="oh-lk" style="width:<?= round($s['locked'] / $maxFdv * 100, 2) ?>%;--c:<?= $s['color'] ?>"></i></span>
            <span class="vv-num"><?= e(fmt_usd($s['locked'])) ?><small><?= fmt_pct_whole($s['float']) ?> circulating</small></span>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('grid', 'blue') ?>How much is out</h2><p>Tokens grouped by the share of their maximum supply in circulation.</p></div></div>
      <div class="table-wrap"><table class="table table-compact">
        <thead><tr><th class="left" scope="col">Circulating</th><th scope="col">Tokens</th><th scope="col">Market cap</th><th scope="col">Still to come</th></tr></thead>
        <tbody>
          <?php foreach ($data['buckets'] as $b): ?>
            <tr><td class="left"><?= e($b['label']) ?></td><td><?= fmt_int($b['n']) ?></td><td><?= e(fmt_usd($b['mcap'])) ?></td><td><?= e(fmt_usd($b['locked'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php $l = $data['perf']['low']; $f = $data['perf']['full']; if ($l['n'] >= 5 && $f['n'] >= 5): ?>
        <div class="figures figures-two" style="margin-top:16px">
          <div><b class="num <?= tone($l['median_ch30']) ?>"><?= e(fmt_chg($l['median_ch30'])) ?></b><span>median 30 day move, less than half circulating (<?= (int) $l['n'] ?> tokens, $10M+)</span></div>
          <div><b class="num <?= tone($f['median_ch30']) ?>"><?= e(fmt_chg($f['median_ch30'])) ?></b><span>median 30 day move, fully circulating (<?= (int) $f['n'] ?> tokens)</span></div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="lk-h">
  <div class="container">
    <div class="tabs" data-tabs>
      <div class="section-head"><div><h2 id="lk-h" class="h-row"><?= Display::hi('list', 'orange') ?>Tokens with the most to come</h2><p>Value not yet circulating at today's price, and the tokens with the smallest share out ($10M+ market cap).</p></div></div>
      <div class="seg" role="tablist" aria-label="List">
        <button type="button" role="tab" aria-selected="true" data-tab-btn="locked">Most value to come</button>
        <button type="button" role="tab" aria-selected="false" data-tab-btn="float">Smallest share out</button>
      </div>
      <div data-tab-panel="locked"><?= $tokenList($data['top_locked']) ?></div>
      <div data-tab-panel="float" hidden><?= $tokenList($data['low_float']) ?></div>
    </div>
    <p class="figure-foot"><span><?= (int) $data['no_max'] ?> tokens have no maximum supply; for them total supply is used, so their overhang can grow.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="section" aria-labelledby="note-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="note-h" class="h-row"><?= Display::hi('book', 'green') ?>What it says</h2><p>Written by the code from the numbers above.</p></div></div>
      <article class="prose note-card"><?php foreach ($data['note'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?></article>
      <div class="share-actions" style="margin-top:16px">
        <?= Display::shareButton(array(
            'kicker' => 'Solana supply overhang',
            'title' => fmt_usd($data['locked']) . ' of Solana token value is not circulating yet',
            'stats' => array(array(fmt_usd($data['mcap']), 'market cap today'), array(fmt_usd($data['fdv']), 'fully diluted'), array(fmt_pct_whole(1 - $data['float']), 'still to come')),
            'bars' => $bars,
            'file' => 'aftermint-solana-supply-' . gmdate('Y-m-d', $data['updated']),
            'url' => am_abs('/supply'),
        ), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/supply')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </div>
    <div class="prose">
      <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is worked out</h2>
      <p class="small">From Coingecko <code>/coins/markets</code>: circulating, total and maximum supply and fully diluted valuation, for Solana tokens with $1M+ market cap (the <a href="<?= e(am_url('/sectors')) ?>">sector rotation</a> universe). Circulating share = circulating / maximum supply, or total supply when there is no maximum. Still to come = fully diluted value minus market cap, at today's price. It says how much supply can still arrive, not when: unlock schedules are not in this data.</p>
      <p class="small muted">Not financial advice. Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a>.</p>
    </div>
  </div>
</section>
