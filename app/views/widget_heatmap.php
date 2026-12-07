<?php
$tiles = array();
if ($d) {
    $all = array();
    foreach ($d['groups'] as $rows) { foreach ($rows as $r) { $all[] = $r; } }
    usort($all, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
    $items = array();
    foreach (array_slice($all, 0, 30) as $r) { $items[] = array('value' => $r['mcap'], 'label' => $r['symbol'], 'ch' => $r['ch24'], 'id' => $r['id']); }
    $tiles = Research::treemap($items, 0, 0, 400, 220);
}
$col = function ($x) {
    if ($x === null) return array('#cfd4dd', '#1b2029');
    $x = $x / 100;
    if ($x <= -0.2) return array('#9f1d1d', '#fff');
    if ($x <= -0.08) return array('#d64545', '#fff');
    if ($x <= -0.02) return array('#f2b2b2', '#3a0d0d');
    if ($x < 0.02) return array('#cfd4dd', '#1b2029');
    if ($x < 0.08) return array('#a8dcbc', '#0d2a18');
    if ($x < 0.2) return array('#2f9e5f', '#fff');
    return array('#16693c', '#fff');
};
?>
<div class="w">
  <div class="w-top">
    <a href="<?= e(am_abs('/heatmap')) ?>" target="_blank" rel="noopener"><?= Display::logo() ?>Aftermint</a>
    <span>Solana heatmap, 24 hours</span>
  </div>
  <?php if ($tiles): ?>
    <svg viewBox="0 0 400 220" style="width:100%;height:auto;display:block" role="img" aria-label="30 largest Solana tokens by market cap, colored by 24 hour change">
      <?php foreach ($tiles as $t): list($bg, $ink) = $col($t['ch']); ?>
        <a href="<?= e(am_abs('/coin/' . rawurlencode($t['id']))) ?>" target="_blank" rel="noopener"><rect x="<?= round($t['x'] + 0.5, 1) ?>" y="<?= round($t['y'] + 0.5, 1) ?>" width="<?= round(max(0, $t['w'] - 1), 1) ?>" height="<?= round(max(0, $t['h'] - 1), 1) ?>" rx="2" fill="<?= $bg ?>" data-tip="<?= e($t['label'] . ': ' . ($t['ch'] === null ? 'no change listed' : fmt_chg($t['ch'] / 100, 1))) ?>"/>
        <?php if ($t['w'] > 30 && $t['h'] > 18): ?><text x="<?= round($t['x'] + $t['w'] / 2, 1) ?>" y="<?= round($t['y'] + $t['h'] / 2 + 4, 1) ?>" font-size="<?= round(min(13, max(8, $t['w'] / 5)), 1) ?>" fill="<?= $ink ?>" text-anchor="middle" font-weight="700"><?= e(mb_strimwidth($t['label'], 0, 8, '')) ?></text><?php endif; ?></a>
      <?php endforeach; ?>
    </svg>
  <?php else: ?><p class="small muted">The heatmap is being built.</p><?php endif; ?>
  <div class="w-foot"><span>30 largest Solana tokens</span><span>Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a></span></div>
</div>
