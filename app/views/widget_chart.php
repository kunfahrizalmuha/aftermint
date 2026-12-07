<?php
$ok = $t && empty($t['error']);
$metric = in_array($metric, array('mc', 'holders', 'price'), true) ? $metric : 'mc';
$pts = array();
$title = 'FDV';
$fmt = function ($v) {
    $a = abs($v);
    if ($a >= 1e9) return '$' . round($a / 1e9) . 'B';
    if ($a >= 1e6) return '$' . round($a / 1e6) . 'M';
    if ($a >= 1e3) return '$' . round($a / 1e3) . 'K';
    return '$' . round($a);
};
if ($ok) {
    if ($metric === 'holders') {
        $pts = $t['holders_history'];
        $title = 'Holders';
        $fmt = function ($v) {
            return number_format($v);
        };
    } elseif ($metric === 'price' || empty($t['supply'])) {
        $metric = 'price';
        $per = $t['price'] !== null && $t['price'] >= 1 ? 1 : 1e6;
        foreach ($t['chart'] as $c) {
            $pts[] = array($c[0], $c[1] * $per, !empty($c[3]));
        }
        $title = $per === 1 ? 'Price' : 'Price per 1M tokens';
    } else {
        foreach ($t['chart'] as $c) {
            $pts[] = array($c[0], $c[1] * $t['supply'], !empty($c[3]));
        }
    }
}
$now = $pts ? end($pts) : null;
?>
<div class="w">
  <div class="w-top">
    <a href="<?= e(am_abs($ok ? '/token/' . $t['address'] : '/token')) ?>" target="_blank" rel="noopener"><?= Display::logo() ?>Aftermint</a>
    <span><?= e($title) ?>, live</span>
  </div>
  <?php if ($ok): ?>
    <div class="w-head">
      <?= Display::avatar($t, 32) ?>
      <div style="min-width:0"><b><?= e($t['name']) ?><?= $t['symbol'] ? ' (' . e($t['symbol']) . ')' : '' ?></b>
        <span class="w-sub"><?= e($title) ?> now: <b style="display:inline;color:var(--text)"><?= e($now ? ($metric === 'holders' ? number_format($now[1]) : fmt_usd_whole($now[1])) : 'pending') ?></b></span></div>
    </div>
    <?= Display::svgLine($pts, $fmt, $metric === 'holders' ? 'var(--s1)' : ($t['alive'] ? 'var(--alive)' : 'var(--dead)')) ?>
  <?php else: ?>
    <p class="small muted"><?= e($t && isset($t['message']) ? $t['message'] : 'This token could not be loaded right now.') ?></p>
  <?php endif; ?>
  <div class="w-foot"><span>Updates every time it loads</span><span>Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a></span></div>
</div>
