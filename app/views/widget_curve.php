<?php
$has = $board && empty($board['empty']);
$series = array();
$label = '';
$name = $lpId ? Launchpads::name($lpId) : 'All Solana launchpads';
if ($has) {
    $r = $board['ranges'][$range];
    $label = Insights::rangeLabel($r);
    $series[] = array('name' => 'All launchpads', 'color' => 'var(--text)', 'main' => true, 'curve' => $r['all']['curve'], 'hl' => $r['all']);
    $ids = $lpId ? array($lpId) : Pages::chartLps($r, 3, 200);
    foreach ($ids as $id) {
        if (isset($r['lp'][$id])) {
            $series[] = array('name' => Launchpads::name($id), 'color' => Display::lpColor($id), 'curve' => $r['lp'][$id]['curve'], 'hl' => $r['lp'][$id]);
        }
    }
}
$link = $lpId ? am_abs('/launchpad/' . Launchpads::get($lpId)['slug']) : am_abs('/survival');
?>
<div class="w">
  <div class="w-top">
    <a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= Display::logo() ?>Aftermint</a>
    <span><?= e($name) ?></span>
  </div>
  <?php if ($series): ?>
    <div class="w-title">How many tokens are still trading, by time since launch</div>
    <?= Display::svgCurves($series) ?>
    <div class="w-legend">
      <?php foreach ($series as $s): ?><span><i style="background:<?= $s['color'] ?>"></i><?= e($s['name']) ?>: half-life <?= e(fmt_hl($s['hl'])) ?></span><?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="small muted">The census has no measured launches yet.</p>
  <?php endif; ?>
  <div class="w-foot"><span><?= e($label) ?> launches</span><span>Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a></span></div>
</div>
