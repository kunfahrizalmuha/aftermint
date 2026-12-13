<?php
$V = $data['verdicts'];
$T = $data['total'];
$age = time() - $data['updated'];
$ft = Pools::flagText();
$tokVol = max(1, $V['organic']['vol'] + $V['watch']['vol'] + $V['suspect']['vol']);
$flagged = array_values(array_filter($data['rows'], function ($r) {
    return $r['verdict'] === 'suspect' || $r['verdict'] === 'watch';
}));
usort($flagged, function ($a, $b) {
    if ($a['verdict'] !== $b['verdict']) {
        return $a['verdict'] === 'suspect' ? -1 : 1;
    }
    return $b['vol'] < $a['vol'] ? -1 : 1;
});
$organic = array_values(array_filter($data['rows'], function ($r) {
    return $r['verdict'] === 'organic';
}));
usort($organic, function ($a, $b) {
    return $b['traders'] - $a['traders'];
});
$vcol = array('organic' => 'var(--alive)', 'watch' => 'var(--warn)', 'suspect' => 'var(--danger)');
$vlab = array('organic' => 'No wash signal', 'watch' => 'One signal', 'suspect' => 'Likely wash trading');
$poolRow = function ($r) use ($ft) {
    $chips = '';
    foreach ($r['flags'] as $f) {
        $chips .= '<span class="chip ' . ($r['verdict'] === 'suspect' ? 'chip-danger' : 'chip-warn') . ' chip-xs" title="' . e($ft[$f][1]) . '">' . e($ft[$f][0]) . '</span> ';
    }
    return '<tr><td class="left"><a class="tok-cell" href="' . e(am_url('/token/' . $r['base']['address'])) . '">' . Display::avatar($r['base'], 24) . '<span><b>' . e($r['name']) . '</b><small>' . e($r['dex_name']) . '</small></span></a></td>'
        . '<td>' . e(fmt_usd($r['vol'])) . '</td><td>' . fmt_int($r['traders']) . '</td><td>' . ($r['tpt'] !== null ? number_format($r['tpt'], 1) : 'none') . '</td>'
        . '<td>' . ($r['per_trader'] !== null ? e(fmt_usd_whole($r['per_trader'])) : 'none') . '</td><td>' . ($r['turnover'] !== null ? round($r['turnover']) . 'x' : 'not reported') . '</td>'
        . '<td class="left">' . ($chips ?: '<span class="chip chip-ok chip-xs">none</span>') . '</td></tr>';
};
$thead = '<thead><tr><th class="left" scope="col">Pool</th><th scope="col">24 h volume</th><th scope="col">Wallets</th><th scope="col">Trades per wallet</th><th scope="col">Volume per wallet</th><th scope="col">Turnover</th><th class="left" scope="col">Signals</th></tr></thead>';
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('shield') ?>Markets</span><span>Updated <?= $age < 120 ? 'just now' : round($age / 60) . ' min ago' ?></span><a href="#method-h">The signals</a></p>
    <h1 class="h-row"><?= Display::hi('shield', 'orange') ?>Is the volume real?</h1>
    <p class="lede">Is the trading real? For Solana's <?= (int) $data['pools'] ?> busiest trading pools: how many different wallets traded, how many trades each made, how much each moved, and how often the money in the pool changed hands. Heavy trading by a handful of wallets is a warning sign, not proof.</p>
  </header>
  <div class="figures four" aria-label="Volume check in numbers">
    <div><b class="num"><?= e(fmt_usd($tokVol)) ?></b><span>traded in 24 h through the <?= (int) $data['token_pools'] ?> token pools in the top <?= (int) $data['pools'] ?></span></div>
    <div><b class="num is-up"><?= e(fmt_pct($V['organic']['vol'] / $tokVol)) ?></b><span>of it shows no wash signal</span></div>
    <div><b class="num is-down"><?= e(fmt_pct($V['suspect']['vol'] / $tokVol)) ?></b><span>is in <?= (int) $V['suspect']['n'] ?> pools that look like wash trading</span></div>
    <div><b class="num"><?= e(fmt_usd($V['major']['vol'])) ?></b><span>more in SOL and stablecoin pairs, judged apart (arbitrage bots trade them all day)</span></div>
  </div>
</div>

<section class="section" aria-labelledby="mx-h">
  <div class="container">
    <div class="section-head"><div><h2 id="mx-h" class="h-row"><?= Display::hi('bars', 'blue') ?>Token pool volume by verdict</h2><p>Each segment is a share of the volume in token pools. Hover or tap a segment.</p></div></div>
    <div class="mix-bar mix-single mix-tall" role="img" aria-label="Token pool volume by verdict">
      <?php foreach (array('organic', 'watch', 'suspect') as $k): $v = $V[$k]['vol'] / $tokVol; if ($v <= 0) continue; ?>
        <i style="flex-basis:<?= round($v * 100, 2) ?>%;background:<?= $vcol[$k] ?>" title="<?= e($vlab[$k] . ': ' . fmt_pct($v) . ', ' . $V[$k]['n'] . ' pools') ?>" tabindex="0"><?php if ($v >= 0.06): ?><span><?= e($vlab[$k]) ?> <?= fmt_pct($v, 0) ?></span><?php endif; ?></i>
      <?php endforeach; ?>
    </div>
    <ul class="flag-legend">
      <?php foreach ($ft as $k => $f): ?>
        <li><b><?= e($f[0]) ?></b><span><?= e($f[1]) ?></span><em><?= (int) $data['flag_counts'][$k] ?> pools</em></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="band" aria-labelledby="fl-h">
  <div class="container">
    <div class="section-head"><div><h2 id="fl-h" class="h-row"><?= Display::hi('alert', 'orange') ?>Pools with wash signals</h2><p>Likely wash trading first, then pools with one signal. Each pool links to its token check.</p></div></div>
    <?php if ($flagged): ?>
      <div class="table-wrap"><table class="table table-compact"><?= $thead ?><tbody><?php foreach ($flagged as $r) { echo $poolRow($r); } ?></tbody></table></div>
    <?php else: ?>
      <p class="muted">No pool in the top <?= (int) $data['pools'] ?> shows a wash signal right now.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section" aria-labelledby="og-h">
  <div class="container">
    <div class="section-head"><div><h2 id="og-h" class="h-row"><?= Display::hi('users', 'green') ?>Busiest pools with no signal</h2><p>Token pools with the most wallets trading them, and none of the signals above.</p></div></div>
    <div class="table-wrap"><table class="table table-compact"><?= $thead ?><tbody><?php foreach (array_slice($organic, 0, 12) as $r) { echo $poolRow($r); } ?></tbody></table></div>
    <p class="figure-foot"><span>Wallets are unique traders over 24 hours as Coingecko counts them.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container grid-7-5">
    <div class="prose">
      <h2 id="method-h" class="h-row"><?= Display::hi('help', 'gray') ?>The signals</h2>
      <p>A pool is likely wash trading when its token imitates another with lookalike letters, when $1M or more traded between fewer than 50 wallets, or when two of the softer signals fire together: few wallets moving large sums each, bot churn of 60 or more trades per wallet, or turnover of 100 times the pool's liquidity in a day. One soft signal alone is "watch".</p>
      <p>SOL, stablecoin, liquid staking and wrapped BTC or ETH pairs are not judged: arbitrage and market making bots trade them constantly by design.</p>
      <p class="small muted">Signals, not proof. Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a> <code>/onchain/networks/solana/pools</code>, refreshed every 20 minutes.</p>
    </div>
    <aside class="notice notice-warn" style="align-self:start"><?= Display::icon('info') ?><span><b>Two data quirks, disclosed.</b> <?= (int) $data['band_2000'] ?> of the <?= (int) $data['token_pools'] ?> token pools report between 1,900 and 2,100 unique traders a day. We cannot tell whether that is a pattern in the trading or in how traders are counted, so it is not used as a signal. And <?= (int) $data['liq_missing'] ?> report under $1,000 of liquidity while trading millions, which is why turnover is only computed for pools with $10,000 or more.</span></aside>
  </div>
</section>
