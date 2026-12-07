<?php
$C = $data['coins'];
$age = time() - $data['updated'];
$sol = null;
foreach ($C as $c) {
    if ($c['id'] === 'solana') {
        $sol = $c;
    }
}
$tokens = array_values(array_filter($C, function ($c) {
    return $c['id'] !== 'solana';
}));
$byLev = array_values(array_filter($tokens, function ($c) {
    return $c['oi_mcap'] !== null && $c['oi'] >= 1e6;
}));
usort($byLev, function ($a, $b) {
    return $b['oi_mcap'] < $a['oi_mcap'] ? -1 : 1;
});
$fr = function ($v) {
    if ($v === null) {
        return 'not listed';
    }
    return ($v > 0 ? '+' : ($v < 0 ? "\u{2212}" : '')) . number_format(abs($v), 4) . '%';
};
$who = function ($v) {
    return $v === null ? '' : ($v > 0.0001 ? 'longs pay' : ($v < -0.0001 ? 'shorts pay' : 'flat'));
};
$coin = function ($id) {
    return am_url('/coin/' . rawurlencode($id));
};
$bars = array();
foreach (array_slice($tokens, 0, 6) as $c) {
    $bars[] = array($c['symbol'], round($c['oi']), 'var(--s7)', fmt_usd($c['oi']) . ' OI');
}
$maxSolOi = 1;
foreach ($data['sol_rows'] as $r) {
    $maxSolOi = max($maxSolOi, $r['oi']);
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('pulse') ?>Trading</span><span>Updated <?= $age < 120 ? 'just now' : round($age / 60) . ' min ago' ?></span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('pulse', 'orange') ?>Perps and funding</h1>
    <p class="lede">The leverage on SOL and Solana tokens. Open interest, volume and funding on perpetual futures at <?= e(implode(', ', $data['venues'])) ?>, and open interest against market cap: how much borrowed money sits on a token relative to its size.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= e(fmt_usd($data['total_oi'])) ?></b><span>open interest on SOL and <?= count($tokens) ?> Solana tokens</span></div>
    <div><b class="num"><?= $sol ? e(fmt_usd($sol['oi'])) : 'pending' ?></b><span>of it on SOL<?= $sol && $sol['oi_mcap'] ? ', ' . e(fmt_pct($sol['oi_mcap'])) . ' of its market cap' : '' ?></span></div>
    <div><b class="num <?= $sol && $sol['funding'] < 0 ? 'is-down' : 'is-up' ?>"><?= $sol ? e($fr($sol['funding'])) : 'pending' ?></b><span>SOL funding, weighted by open interest: <?= $sol ? e($who($sol['funding'])) : '' ?></span></div>
    <div><b class="num"><?= (int) $data['negative'] ?></b><span>tokens where shorts are paying longs</span></div>
  </div>
</div>

<section class="section" aria-labelledby="sol-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="sol-h" class="h-row"><?= Display::hi('bars', 'blue') ?>SOL perpetuals by venue</h2><p>Funding is per funding interval as each venue reports it. Positive: longs pay shorts.</p></div></div>
      <div class="table-wrap"><table class="table table-compact">
        <thead><tr><th class="left" scope="col">Venue</th><th class="left" scope="col">Pair</th><th scope="col">Open interest</th><th scope="col">Funding</th><th scope="col">Basis</th></tr></thead>
        <tbody>
          <?php foreach (array_slice($data['sol_rows'], 0, 12) as $r): ?>
            <tr><td class="left"><?= e($r['venue']) ?></td><td class="left mono small"><?= e($r['pair']) ?></td><td><span class="bar-cell"><i style="width:<?= max(2, round($r['oi'] / $maxSolOi * 90)) ?>px;background:var(--s1)"></i><?= e(fmt_usd($r['oi'])) ?></span></td><td class="<?= tone($r['funding'] === null ? null : $r['funding'] / 100) ?>"><?= e($fr($r['funding'])) ?></td><td><?= $r['basis'] !== null ? number_format($r['basis'], 3) . '%' : 'not listed' ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('fire', 'orange') ?>Most leveraged for their size</h2><p>Open interest as a share of market cap, tokens with $1M+ of open interest.</p></div></div>
      <ol class="vol-vs">
        <?php $mx = $byLev ? min(2, $byLev[0]['oi_mcap']) : 1; foreach (array_slice($byLev, 0, 10) as $c): ?>
          <li>
            <a class="tok-cell" href="<?= e($coin($c['id'])) ?>"><?= Display::avatar($c, 24) ?><span><b><?= e($c['symbol']) ?></b></span></a>
            <span class="vv-bars"><i class="vv-vol" style="width:<?= max(2, round(min(2, $c['oi_mcap']) / $mx * 100)) ?>%;background:var(--s8)"></i></span>
            <span class="vv-num"><?= e(fmt_pct_whole($c['oi_mcap'])) ?><small><?= e(fmt_usd($c['oi'])) ?> OI</small></span>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="all-h">
  <div class="container">
    <div class="section-head"><div><h2 id="all-h" class="h-row"><?= Display::hi('list', 'purple') ?>Every Solana token with perpetuals</h2><p>Summed over <?= e(implode(', ', $data['venues'])) ?>. Funding is weighted by open interest.</p></div></div>
    <div class="table-wrap"><table class="table table-compact">
      <thead><tr><th class="left" scope="col">Token</th><th scope="col">Open interest</th><th scope="col">OI / market cap</th><th scope="col">Volume, 24 h</th><th scope="col">Funding</th><th class="left" scope="col">Venues</th></tr></thead>
      <tbody>
        <?php foreach (array_slice($C, 0, 40) as $c): ?>
          <tr>
            <td class="left"><a class="tok-cell" href="<?= e($coin($c['id'])) ?>"><?= Display::avatar($c, 24) ?><span><b><?= e($c['symbol']) ?></b><small><?= e($c['name']) ?></small></span></a></td>
            <td><?= e(fmt_usd($c['oi'])) ?></td>
            <td><?= $c['oi_mcap'] !== null ? e(fmt_pct($c['oi_mcap'])) : 'not listed' ?></td>
            <td><?= e(fmt_usd($c['vol'])) ?></td>
            <td class="<?= tone($c['funding'] === null ? null : $c['funding'] / 100) ?>"><?= e($fr($c['funding'])) ?><small class="muted" style="display:block;font-size:11px"><?= e($who($c['funding'])) ?></small></td>
            <td class="left small"><?= e(implode(', ', $c['venues'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="figure-foot"><span>Perpetual contracts only, unexpired.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container grid-7-5">
    <div class="prose">
      <h2 id="method-h" class="h-row"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
      <p>Coingecko <code>/derivatives/exchanges/{id}?include_tickers=unexpired</code> for <?= e(implode(', ', $data['venues'])) ?>, refreshed every 30 minutes. Perpetual tickers are matched to tokens by Coingecko coin id and kept when the token is SOL or one of the Solana tokens in the sector universe. Funding intervals differ by venue (most 8 hours, some 1 hour), so rates are compared by sign and size, not annualized.</p>
      <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
    </div>
    <div class="share-actions" style="align-self:start">
      <?= Display::shareButton(array('kicker' => 'Solana perps', 'title' => fmt_usd($data['total_oi']) . ' of open interest on SOL and Solana tokens', 'stats' => array(array($sol ? fmt_usd($sol['oi']) : 'pending', 'on SOL'), array($sol ? $fr($sol['funding']) : 'pending', 'SOL funding'), array((string) $data['negative'], 'tokens where shorts pay')), 'bars' => $bars, 'file' => 'aftermint-solana-perps', 'url' => am_abs('/perps')), 'Download image', 'btn') ?>
      <a class="btn btn-ghost" href="<?= e(am_url('/api/perps')) ?>"><?= Display::icon('code') ?>JSON</a>
    </div>
  </div>
</section>
