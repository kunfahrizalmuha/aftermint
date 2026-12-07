<?php $C = $d ? array_slice(array_values(array_filter($d['companies'], function ($c) { return $c['avg_cost'] !== null; })), 0, 5) : array(); $mx = 1; foreach ($C as $c) { $mx = max($mx, $c['avg_cost']); } ?>
<div class="w">
  <div class="w-top">
    <a href="<?= e(am_abs('/treasuries')) ?>" target="_blank" rel="noopener"><?= Display::logo() ?>Aftermint</a>
    <span>SOL treasury companies</span>
  </div>
  <?php if ($d): ?>
    <div><div class="w-big"><?= (int) $d['under'] ?> of <?= (int) $d['known'] ?></div><div class="small muted">public companies holding SOL are under water at <?= e(fmt_usd($d['price'])) ?></div></div>
    <ol class="vol-vs" style="gap:2px">
      <?php foreach ($C as $c): ?>
        <li style="min-height:22px;grid-template-columns:minmax(0,1fr) 90px 60px"><span class="db-name" style="font-size:12.5px"><?= e(mb_strimwidth(preg_replace('/\s*\(formerly.*\)$/', '', $c['name']), 0, 26, '...')) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(2, round($c['avg_cost'] / $mx * 100)) ?>%;background:var(--s2)"></i></span><span class="vv-num" style="font-size:13px"><?= e(fmt_usd_whole($c['avg_cost'])) ?></span></li>
      <?php endforeach; ?>
    </ol>
    <div class="small muted">Bars: average cost per SOL. SOL now <?= e(fmt_usd($d['price'])) ?>.</div>
  <?php else: ?><p class="small muted">Treasury data is being built.</p><?php endif; ?>
  <div class="w-foot"><span>Updated every 12 hours</span><span>Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a></span></div>
</div>
