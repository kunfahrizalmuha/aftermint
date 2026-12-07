<?php $w30 = $d && $d['windows'][30] ? $d['windows'][30] : null; $w7 = $d && $d['windows'][7] ? $d['windows'][7] : null; ?>
<div class="w">
  <div class="w-top">
    <a href="<?= e(am_abs('/season')) ?>" target="_blank" rel="noopener"><?= Display::logo() ?>Aftermint</a>
    <span>Solana Season Index</span>
  </div>
  <?php if ($w30): ?>
    <div class="w-title">Share of the 50 largest Solana tokens that beat SOL over 30 days</div>
    <div class="gauge gauge-big" style="--v:<?= (int) $w30['index'] ?>"><b class="num"><?= (int) $w30['index'] ?></b><span class="gauge-track" aria-hidden="true"><i></i></span><span class="gauge-ends" aria-hidden="true"><em>SOL season</em><em>Token season</em></span></div>
    <div class="w-row">
      <div><b><?= e($w30['label']) ?></b><span>30 day reading</span></div>
      <div><b><?= $w7 ? (int) $w7['index'] : 'pending' ?></b><span>7 day index</span></div>
      <div><b><?= e(fmt_chg($w30['sol'])) ?></b><span>SOL, 30 days</span></div>
    </div>
  <?php else: ?><p class="small muted">The index is being built.</p><?php endif; ?>
  <div class="w-foot"><span>Updated every 6 hours</span><span>Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a></span></div>
</div>
