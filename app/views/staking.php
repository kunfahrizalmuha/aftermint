<?php
$R = $data['rows'];
$age = time() - $data['updated'];
$coin = function ($id) {
    return am_url('/coin/' . rawurlencode($id));
};
$palette = array('var(--s1)', 'var(--s2)', 'var(--s3)', 'var(--s4)', 'var(--s5)', 'var(--s6)', 'var(--s7)', 'var(--s8)');
$solM = function ($v) {
    return $v >= 1e6 ? number_format($v / 1e6, 2) . 'M SOL' : fmt_int(round($v / 1e3)) . 'K SOL';
};
$bars = array();
foreach (array_slice($R, 0, 6) as $i => $r) {
    $bars[] = array(strtoupper($r['symbol']), round($r['sol_held']), $palette[$i % 8], $solM($r['sol_held']));
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('coin') ?>Onchain</span><span>Updated <?= $age < 120 ? 'just now' : round($age / 60) . ' min ago' ?></span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('layers', 'purple') ?>Liquid staking on Solana</h1>
    <p class="lede">Staked SOL you can still trade: jitoSOL, bnSOL, JupSOL, mSOL and the rest. How much SOL each holds, its market share, its exchange rate to SOL, and the staking yield its price implies.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= e($solM($data['total_sol'])) ?></b><span>held in <?= count($R) ?> liquid staking tokens, <?= e(fmt_usd($data['total_sol'] * $data['sol_price'])) ?></span></div>
    <div><b class="num"><?= e(fmt_pct($data['share_of_supply'])) ?></b><span>of all circulating SOL</span></div>
    <div><b class="num"><?= $R ? e(fmt_pct($R[0]['share'])) : 'pending' ?></b><span><?= $R ? 'held by ' . e(strtoupper($R[0]['symbol'])) . ', the largest' : '' ?></span></div>
    <div><b class="num"><?= $data['median_apy'] !== null ? e(fmt_pct($data['median_apy'])) : 'pending' ?></b><span>median yield implied by prices, last year</span></div>
  </div>
</div>

<section class="section" aria-labelledby="sh-h">
  <div class="container">
    <div class="section-head"><div><h2 id="sh-h" class="h-row"><?= Display::hi('bars', 'blue') ?>Market share</h2><p>Share of the SOL held in liquid staking tokens. Hover or tap a segment.</p></div></div>
    <div class="mix-bar mix-single mix-tall" role="img" aria-label="Market share of Solana liquid staking tokens">
      <?php foreach ($R as $i => $r): if ($r['share'] < 0.004) continue; ?>
        <i style="flex-basis:<?= round($r['share'] * 100, 2) ?>%;background:<?= $i < 8 ? $palette[$i] : 'var(--dead)' ?>" title="<?= e(strtoupper($r['symbol']) . ': ' . fmt_pct($r['share']) . ', ' . $solM($r['sol_held'])) ?>" tabindex="0"><?php if ($r['share'] >= 0.07): ?><span><?= e(strtoupper($r['symbol'])) ?> <?= fmt_pct($r['share'], 0) ?></span><?php endif; ?></i>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="tb-h">
  <div class="container">
    <div class="section-head"><div><h2 id="tb-h" class="h-row"><?= Display::hi('list', 'purple') ?>Every Solana liquid staking token</h2><p>Exchange rate is SOL per token at market prices. Implied yield is how much the token gained against SOL over the last year.</p></div></div>
    <div class="table-wrap"><table class="table table-compact">
      <thead><tr><th class="left" scope="col">Token</th><th scope="col">SOL held</th><th scope="col">Share</th><th scope="col">SOL per token</th><th scope="col">Implied yield</th><th scope="col">Market cap</th><th scope="col">Volume, 24 h</th></tr></thead>
      <tbody>
        <?php foreach ($R as $r): ?>
          <tr>
            <td class="left"><a class="tok-cell" href="<?= e($coin($r['id'])) ?>"><?= Display::avatar($r, 24) ?><span><b><?= e(strtoupper($r['symbol'])) ?></b><small><?= e($r['name']) ?></small></span></a></td>
            <td><?= e($solM($r['sol_held'])) ?></td>
            <td><?= e(fmt_pct($r['share'])) ?></td>
            <td><?= number_format($r['ratio'], 4) ?></td>
            <td><?php if ($r['apy'] === null): ?>too new<?php elseif ($r['noisy']): ?><span class="muted" title="Outside 0 to 20%: the price is moving for other reasons (premium, discount, thin trading)">not clear</span><?php else: ?><b><?= e(fmt_pct($r['apy'])) ?></b><?php endif; ?></td>
            <td><?= e(fmt_usd($r['mcap'])) ?></td>
            <td><?= e(fmt_usd($r['vol'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="figure-foot"><span>SOL at <?= e(fmt_usd($data['sol_price'])) ?>.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container grid-7-5">
    <div class="prose">
      <h2 id="method-h" class="h-row"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
      <p>Coingecko <code>/coins/markets?category=liquid-staking-tokens</code>, keeping tokens with a Solana mint that trade between 0.98 and 1.6 SOL. SOL held = market cap / SOL price. A liquid staking token earns staking rewards by rising against SOL, so its price change against SOL over the last year (or the last 200 days, annualized) gives an implied yield. Values outside 0 to 20% are shown as "not clear": the price moved for other reasons.</p>
      <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
    </div>
    <div class="share-actions" style="align-self:start">
      <?= Display::shareButton(array('kicker' => 'Liquid staking on Solana', 'title' => $solM($data['total_sol']) . ' sit in Solana liquid staking tokens', 'stats' => array(array(fmt_pct($data['share_of_supply']), 'of circulating SOL'), array($data['median_apy'] !== null ? fmt_pct($data['median_apy']) : 'pending', 'median implied yield')), 'bars' => $bars, 'file' => 'aftermint-solana-staking', 'url' => am_abs('/staking')), 'Download image', 'btn') ?>
      <a class="btn btn-ghost" href="<?= e(am_url('/api/staking')) ?>"><?= Display::icon('code') ?>JSON</a>
    </div>
  </div>
</section>
