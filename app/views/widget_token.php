<?php $ok = $t && empty($t['error']); ?>
<div class="w">
  <div class="w-top">
    <a href="<?= e(am_abs($ok ? '/token/' . $t['address'] : '/token')) ?>" target="_blank" rel="noopener"><?= Display::logo() ?>Aftermint</a>
    <span>Token survival check</span>
  </div>
  <?php if ($ok): ?>
    <div style="display:flex;gap:10px;align-items:center;min-width:0">
      <?= Display::avatar($t, 32) ?>
      <div style="min-width:0">
        <b style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($t['name']) ?><?= $t['symbol'] ? ' (' . e($t['symbol']) . ')' : '' ?></b>
        <?= Display::statusChip($t['alive'], $t['graduated']) ?>
      </div>
    </div>
    <p class="small" style="line-height:1.4"><?= e($t['verdict']) ?></p>
    <div class="w-row">
      <?php if ($t['age'] !== null): ?><div><b><?= e(fmt_dur_whole($t['age'])) ?></b><span>since launch</span></div><?php else: ?><div><b><?= e($t['last_trade'] ? fmt_ago($t['last_trade']) : 'none') ?></b><span>last trade</span></div><?php endif; ?>
      <?php $o = null; foreach ((array) $t['odds'] as $oo) { if ($oo['p'] !== null) { $o = $oo; break; } } ?>
      <?php if ($o): ?><div><b><?= fmt_pct_whole($o['p']) ?></b><span><?= e(strtolower($o['label'])) ?></span></div>
      <?php elseif ($t['outlived'] !== null): ?><div><b><?= fmt_pct_whole($t['outlived']) ?></b><span>of tokens outlived</span></div>
      <?php else: ?><div><b><?= e(fmt_usd_short($t['vol24'])) ?></b><span>24 h volume</span></div><?php endif; ?>
      <div><b><?= e(fmt_usd_short($t['liquidity'])) ?></b><span>liquidity</span></div>
    </div>
  <?php else: ?>
    <p class="small muted"><?= e($t && isset($t['message']) ? $t['message'] : 'This token could not be loaded right now.') ?></p>
  <?php endif; ?>
  <div class="w-foot"><span>Not financial advice</span><span>Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a></span></div>
</div>
