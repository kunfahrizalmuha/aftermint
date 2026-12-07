<?php
// Why it moved: $d from Why::data().
$movers = $d ? $d['movers'] : array();
$sides = array('gainers' => array(), 'losers' => array());
foreach ($movers as $m) {
    $sides[$m['side']][] = $m;
}
$icon = array('market' => 'line', 'own' => 'pulse', 'sector' => 'layers', 'volume' => 'bars', 'trending' => 'fire', 'listing' => 'rocket', 'ath' => 'trophy', 'pool' => 'coin', 'whales' => 'users');
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('pulse') ?>Analytics</span><span><?= $d ? 'Updated ' . e(fmt_ago($d['updated'])) . ', every 10 minutes' : 'Being built' ?></span></p>
    <h1>Why it moved</h1>
    <p class="lede">The biggest Solana moves of the last 24 hours, tokens worth $5M or more, with the reasons the data can show. Coingecko's AI Coin Insights is not part of this API key, so no model writes these: every reason is a number you can check on the token's page.</p>
  </header>
</div>

<?php if (!$movers): ?>
  <div class="container"><p class="empty-note">The recap and sector data are still being built. This page fills in with the next collector run.</p></div>
<?php else: ?>
<section class="section" aria-labelledby="why-up" style="border-top:0;padding-top:0">
  <div class="container">
    <?php foreach (array('gainers' => array('why-up', 'Biggest gainers', 'up'), 'losers' => array('why-down', 'Biggest losers', 'down')) as $k => $h): if (!$sides[$k]) { continue; } ?>
      <h2 id="<?= $h[0] ?>" class="h-row why-h"><?= Display::hi($h[2] === 'up' ? 'rocket' : 'skull', $h[2] === 'up' ? 'green' : 'orange') ?><?= e($h[1]) ?></h2>
      <div class="why-grid">
        <?php foreach ($sides[$k] as $m): $post = '$' . $m['symbol'] . ' ' . ($m['ch24'] >= 0 ? '+' : '-') . round(abs($m['ch24']) * 100) . '% in 24 hours. Why, from the data: ' . $m['summary_lc'] . ".\n" . am_abs('/why') . "\nData: @coingecko"; ?>
          <article class="why-card">
            <header class="why-top">
              <?php if ($m['image']): ?><img src="<?= e($m['image']) ?>" alt="" width="36" height="36" loading="lazy"><?php endif; ?>
              <div class="why-name"><a href="<?= e(am_url('/coin/' . rawurlencode($m['id']))) ?>"><b><?= e($m['name']) ?></b></a><span><?= e(strtoupper($m['symbol'])) ?><?= $m['sector'] ? ' &middot; ' . e($m['sector']) : '' ?></span></div>
              <b class="why-ch <?= tone($m['ch24']) ?>"><?= e(fmt_chg($m['ch24'])) ?></b>
            </header>
            <p class="why-sum"><?= e($m['summary']) ?></p>
            <ul class="why-list">
              <?php foreach ($m['reasons'] as $r): ?>
                <li><span class="why-ic" aria-hidden="true"><?= Display::icon(isset($icon[$r['kind']]) ? $icon[$r['kind']] : 'info') ?></span><span><?= e($r['text']) ?></span></li>
              <?php endforeach; ?>
            </ul>
            <footer class="why-foot">
              <span class="muted small"><?= e(fmt_usd($m['price'], false)) ?> &middot; market cap <?= e(fmt_usd($m['mcap'])) ?> &middot; volume <?= e(fmt_usd($m['vol'])) ?></span>
              <span class="why-btns">
                <a class="btn btn-ghost btn-sm" href="<?= e(am_url('/report/' . rawurlencode($m['id']))) ?>">Research note</a>
                <button class="btn btn-ghost btn-sm" type="button" data-post-x="<?= e($post) ?>" aria-label="Post why <?= e($m['symbol']) ?> moved on X"><?= Display::icon('share') ?>Post</button>
              </span>
            </footer>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="section band-soft" aria-labelledby="why-how">
  <div class="container prose">
    <h2 id="why-how" class="h-row"><?= Display::hi('help', 'gray') ?>How each reason is found</h2>
    <ul>
      <li><b>Market or its own move:</b> the token's beta to SOL (90 days of returns) times SOL's day. If that explains half or more of the move, the market did it; the rest is the token's own.</li>
      <li><b>Sector:</b> the token's sector (from Coingecko categories) and that sector's 24 hour return across every Solana token in it.</li>
      <li><b>Heavy or thin trading:</b> 24 hour volume over market cap, against the median for its sector. Twice the median or more is heavy; half or less is thin.</li>
      <li><b>Trending, new listing, all-time high:</b> Coingecko's trending searches, its new listings, and the token's all-time high date and distance.</li>
      <li><b>Onchain:</b> the share of buys in its busiest pool among Solana's 200 busiest, and every trade of $1,000 or more Coingecko returns for the token, buys against sells.</li>
    </ul>
    <p class="small muted"><?= e($d['source']) ?></p>
  </div>
</section>
<?php endif; ?>
