<?php $R = $d ? array_slice($d['rows'], 0, 5) : array(); $mx = $R ? $R[0]['usd'] : 1; ?>
<div class="w">
  <div class="w-top">
    <a href="<?= e(am_abs('/stablecoins')) ?>" target="_blank" rel="noopener"><?= Display::logo() ?>Aftermint</a>
    <span>Stablecoins on Solana</span>
  </div>
  <?php if ($d): ?>
    <div><div class="w-big"><?= e(fmt_usd($d['total'])) ?></div><div class="small muted">of stablecoins live on Solana, read from each mint</div></div>
    <ol class="vol-vs" style="gap:2px">
      <?php foreach ($R as $r): ?>
        <li style="min-height:22px;grid-template-columns:60px minmax(0,1fr) 70px"><span class="db-name" style="font-size:13px"><?= e($r['symbol']) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(1, round($r['usd'] / $mx * 100)) ?>%;background:var(--s6)"></i></span><span class="vv-num" style="font-size:13px"><?= e(fmt_usd($r['usd'])) ?></span></li>
      <?php endforeach; ?>
    </ol>
  <?php else: ?><p class="small muted">Stablecoin data is being built.</p><?php endif; ?>
  <div class="w-foot"><span>Updated hourly</span><span>Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a></span></div>
</div>
