<?php
$d = $data;
$A = $d['assets'];
$colors = array('bitcoin' => 'var(--s2)', 'ethereum' => 'var(--s1)', 'solana' => 'var(--s7)');
$names = array('bitcoin' => 'Bitcoin', 'ethereum' => 'Ether', 'solana' => 'SOL');
$sol = null;
foreach ($A as $a) {
    if ($a['id'] === 'solana') {
        $sol = $a;
    }
}
$mxVal = 1;
foreach ($A as $a) {
    $mxVal = max($mxVal, $a['value']);
}
$price = function ($v) { return $v === null ? 'n/a' : '$' . ($v >= 100 ? number_format($v, 0) : number_format($v, 2)); };
$bars = array();
foreach ($A as $a) {
    $bars[] = array($names[$a['id']], $a['known'] ? round($a['under'] / $a['known'] * 100) : 0, $colors[$a['id']], ($a['known'] ? round($a['under'] / $a['known'] * 100) : 0) . '% under water');
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('shield') ?>Markets</span><span>Updated <?= e(gmdate('F j, H:i', $d['updated'])) ?> UTC</span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('trophy', 'orange') ?>Treasury league: SOL, bitcoin and ether companies</h1>
    <p class="lede">Public companies now hold bitcoin, ether and SOL on their balance sheets. Side by side: how much, what they paid, and how many are under water at today's price. The SOL companies are newer and smaller; this is how they compare.</p>
  </header>
  <div class="figures four">
    <?php foreach ($A as $a): ?>
      <div><b class="num"><?= e(fmt_usd($a['value'])) ?></b><span><?= e($names[$a['id']]) ?> held by <?= (int) $a['companies'] ?> companies (<?= e(fmt_pct($a['supply_share'])) ?> of supply)</span></div>
    <?php endforeach; ?>
    <?php if ($sol && $sol['known']): ?><div><b class="num is-down"><?= (int) $sol['under'] ?> of <?= (int) $sol['known'] ?></b><span>SOL companies with a known cost are under water</span></div><?php endif; ?>
  </div>
</div>

<section class="section" aria-labelledby="lg-h">
  <div class="container">
    <div class="section-head"><div><h2 id="lg-h" class="h-row"><?= Display::hi('bars', 'blue') ?>The league table</h2><p>Cost and profit use only companies that report what they paid.</p></div></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th class="left" scope="col">Asset</th><th scope="col">Companies</th><th scope="col">Value held</th><th scope="col">Share of supply</th><th scope="col">Average cost</th><th scope="col">Price now</th><th scope="col">Profit or loss</th><th scope="col">Under water</th></tr></thead>
      <tbody>
        <?php foreach ($A as $a): ?>
          <tr<?= $a['id'] === 'solana' ? ' class="is-hl"' : '' ?>>
            <td class="left"><span class="key key-sq" style="background:<?= $colors[$a['id']] ?>"></span> <b><?= e($names[$a['id']]) ?></b></td>
            <td><?= (int) $a['companies'] ?></td>
            <td><?= e(fmt_usd($a['value'])) ?></td>
            <td><?= e(fmt_pct($a['supply_share'])) ?></td>
            <td><?= e($price($a['avg_cost'])) ?></td>
            <td><?= e($price($a['price'])) ?></td>
            <td class="<?= tone($a['pnl']) ?>"><?= e(fmt_chg($a['pnl'])) ?></td>
            <td><?= (int) $a['under'] ?> of <?= (int) $a['known'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</section>

<section class="band" aria-labelledby="uw-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="uw-h" class="h-row"><?= Display::hi('shield', 'orange') ?>Share under water</h2><p>Of companies that report their cost, the share whose holdings are worth less than they paid.</p></div></div>
      <ol class="vol-vs">
        <?php foreach ($A as $a): $u = $a['known'] ? $a['under'] / $a['known'] : 0; ?>
          <li><span class="db-name"><span class="key key-sq" style="background:<?= $colors[$a['id']] ?>"></span><?= e($names[$a['id']]) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round($u * 100, 1)) ?>%;background:var(--danger)"></i></span><span class="vv-num"><?= e(fmt_pct_whole($u)) ?><small><?= (int) $a['under'] ?> of <?= (int) $a['known'] ?></small></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <article class="prose note-card" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('book', 'green') ?>What it says</h2>
      <?php foreach ($A as $a): if (!$a['known']) continue; ?>
        <p><b><?= e($names[$a['id']]) ?>:</b> <?= (int) $a['companies'] ?> companies hold <?= e(fmt_usd($a['value'])) ?>. Those that report a cost paid <?= e($price($a['avg_cost'])) ?> on average against <?= e($price($a['price'])) ?> today, <?= e(Season::chg($a['pnl'])) ?>; <?= (int) $a['under'] ?> of <?= (int) $a['known'] ?> are under water.</p>
      <?php endforeach; ?>
      <p>A company under water cannot sell without booking a loss, and a treasury stock that trades below its holdings may face pressure to sell. More detail on each SOL company, with filings and break-even prices, is on <a href="<?= e(am_url('/treasuries')) ?>">the SOL treasury page</a>.</p>
      <div class="share-actions" style="margin-top:12px">
        <?= Display::shareButton(array('kicker' => 'Treasury league', 'title' => $sol ? $sol['under'] . ' of ' . $sol['known'] . ' SOL treasury companies are under water' : 'Treasury companies under water', 'stats' => array(array($sol ? fmt_usd($sol['value']) : 'n/a', 'SOL held by companies'), array($sol ? fmt_chg($sol['pnl']) : 'n/a', 'SOL companies, profit or loss')), 'bars' => $bars, 'file' => 'aftermint-treasury-league', 'url' => am_abs('/treasury-league')), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/treasury-league')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </article>
  </div>
</section>

<section class="section" aria-labelledby="lh-h">
  <div class="container">
    <div class="section-head"><div><h2 id="lh-h" class="h-row"><?= Display::hi('trophy', 'blue') ?>Largest holders</h2><p>The five biggest companies for each asset, by value held.</p></div></div>
    <div class="grid-3">
      <?php foreach ($A as $a): ?>
        <div class="note-card" style="padding:14px 16px">
          <h3 class="small h-row" style="margin:0 0 6px;font-size:15px"><span class="key key-sq" style="background:<?= $colors[$a['id']] ?>"></span> <?= e($names[$a['id']]) ?></h3>
          <ol class="mini-list">
            <?php foreach ($a['top'] as $t): ?><li><span><?= e($t['name']) ?></span><b><?= e(fmt_usd($t['value'])) ?></b></li><?php endforeach; ?>
          </ol>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container prose">
    <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
    <p class="small">From Coingecko <code>/companies/public_treasury/{bitcoin, ethereum, solana}</code> and <code>/simple/price</code>. Average cost is the total reported entry value divided by the coins held, over companies that report an entry value. Profit or loss is today's value of those holdings against what they paid. Companies with no reported cost count in the totals but not in the cost, profit or under-water figures. The <a href="<?= e(am_url('/treasuries')) ?>">SOL treasury page</a> also rebuilds missing costs from each company's purchases, so it covers more SOL companies than this table.</p>
    <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
  </div>
</section>
