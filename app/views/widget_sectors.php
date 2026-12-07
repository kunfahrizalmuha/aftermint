<?php $S = $d ? $d['sectors'] : array(); ?>
<div class="w">
  <div class="w-top">
    <a href="<?= e(am_abs('/sectors')) ?>" target="_blank" rel="noopener"><?= Display::logo() ?>Aftermint</a>
    <span>Solana sector rotation</span>
  </div>
  <?php if ($S): ?>
    <div class="w-title">Share of Solana token market cap by sector, and change in 7 days</div>
    <div class="mix-bar mix-single" style="height:22px"><?php foreach ($S as $s): if ($s['share']['now'] < 0.005) continue; ?><i style="flex-basis:<?= round($s['share']['now'] * 100, 2) ?>%;background:<?= $s['color'] ?>" title="<?= e($s['name'] . ': ' . fmt_pct($s['share']['now'])) ?>"></i><?php endforeach; ?></div>
    <ol class="vol-vs" style="gap:2px">
      <?php foreach (array_slice($S, 0, 6) as $s): $dd = $s['share']['d7'] === null ? null : $s['share']['now'] - $s['share']['d7']; ?>
        <li style="min-height:22px;grid-template-columns:minmax(0,1fr) 70px 70px"><span class="db-name" style="font-size:13px"><span class="key key-sq" style="background:<?= $s['color'] ?>"></span><?= e($s['name']) ?></span><span class="vv-num" style="font-size:13px"><?= fmt_pct($s['share']['now']) ?></span><span class="vv-num <?= tone($dd) ?>" style="font-size:13px"><?= $dd === null ? 'new' : e(fmt_chg($dd, 1)) ?></span></li>
      <?php endforeach; ?>
    </ol>
  <?php else: ?><p class="small muted">Sector data is being built.</p><?php endif; ?>
  <div class="w-foot"><span>Share change in points, 7 days</span><span>Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a></span></div>
</div>
