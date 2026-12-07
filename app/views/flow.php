<?php
// Live holders and trades for one Solana token. Needs $mint and $symbol. The browser fills and refreshes both panels.
$fid = substr(md5($mint), 0, 6);
$sk = function ($n, $cls) {
    $o = '';
    for ($i = 0; $i < $n; $i++) {
        $o .= '<li class="' . $cls . ' is-sk" aria-hidden="true"><span class="sk" style="width:' . (40 + ($i * 37) % 50) . '%"></span></li>';
    }
    return $o;
};
?>
<?php $bare = !empty($bare); ?>
<section class="<?= $bare ? 'flow flow-bare' : 'section flow' ?>" id="flow" aria-labelledby="flow-h-<?= $fid ?>" data-flow data-mint="<?= e($mint) ?>" data-symbol="<?= e($symbol) ?>">
  <?php if (!$bare): ?><div class="container"><?php endif; ?>
    <div class="section-head">
      <div>
        <h2 id="flow-h-<?= $fid ?>" class="h-row"><?= Display::hi('users', 'purple') ?><span>Who holds <span data-flow-sym><?= e($symbol) ?></span> and who is trading it</span></h2>
        <p>The 25 largest wallets and the newest buys and sells across every <span data-flow-sym><?= e($symbol) ?></span> pool on Solana, refreshed live. Click a wallet to check it.</p>
      </div>
      <span class="live-pill" data-flow-live><i></i>Live</span>
    </div>
    <div class="flow-grid">
      <div class="flow-card" data-flow-holders="<?= e($mint) ?>">
        <div class="flow-head">
          <h3 class="h-row"><?= Display::hi('trophy', 'blue') ?>Top 25 holders</h3>
          <span class="flow-meta" data-fh-meta>Loading holders&hellip;</span>
        </div>
        <div class="flow-sum" data-fh-sum aria-live="polite"></div>
        <ol class="holder-list" data-fh-list aria-busy="true"><?= $sk(8, 'hl-row') ?></ol>
        <p class="flow-note small muted">Exchanges, pools and the team often sit at the top: a big wallet is not always one person. Refreshed every minute.</p>
      </div>
      <div class="flow-card" data-flow-trades="<?= e($mint) ?>">
        <div class="flow-head">
          <h3 class="h-row"><?= Display::hi('pulse', 'green') ?>Newest buys and sells</h3>
          <div class="seg seg-sm" role="group" aria-label="Smallest trade shown" data-ft-min>
            <button type="button" data-min="0" aria-pressed="false">All</button>
            <button type="button" data-min="10" aria-pressed="true">$10+</button>
            <button type="button" data-min="100" aria-pressed="false">$100+</button>
            <button type="button" data-min="1000" aria-pressed="false">$1K+</button>
          </div>
        </div>
        <div class="flow-sum" data-ft-sum aria-live="polite"></div>
        <div class="seg seg-sm flow-side" role="group" aria-label="Show" data-ft-side>
          <button type="button" data-side="all" aria-pressed="true">All trades</button>
          <button type="button" data-side="buy" aria-pressed="false">Buys</button>
          <button type="button" data-side="sell" aria-pressed="false">Sells</button>
        </div>
        <ol class="trade-list" data-ft-list aria-busy="true"><?= $sk(8, 'tr-row') ?></ol>
        <div class="flow-foot">
          <span class="small muted" data-ft-status>Connecting&hellip;</span>
          <button type="button" class="btn btn-ghost btn-sm" data-ft-pause aria-pressed="false">Pause</button>
        </div>
      </div>
    </div>
    <p class="figure-foot"><span>From Coingecko <code>/onchain/networks/solana/tokens/{mint}/top_holders</code> and <code>/trades</code>. Buy and sell are from <span data-flow-sym><?= e($symbol) ?></span>'s side of each trade.</span><span><?= Display::attribution() ?></span></p>
  <?php if (!$bare): ?></div><?php endif; ?>
</section>
