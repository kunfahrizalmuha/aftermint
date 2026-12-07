<?php
$has = $board && empty($board['empty']);
$name = $lpId ? Launchpads::name($lpId) : 'All Solana launchpads';
$link = $lpId ? am_abs('/launchpad/' . Launchpads::get($lpId)['slug']) : am_abs('/survival');
$s = null;
$label = '';
if ($has) {
    $r = $board['ranges']['week'];
    $label = Insights::rangeLabel($r);
    $s = $lpId ? (isset($r['lp'][$lpId]) ? $r['lp'][$lpId] : null) : $r['all'];
}
$path = '';
if ($s && count($s['curve']) > 1) {
    // Log time axis from 10 seconds to 3 days, same as the site chart.
    $w = 340;
    $h = 64;
    $x = function ($t) use ($w) {
        return round((log(max(10, min(259200, $t))) - log(10)) / (log(259200) - log(10)) * $w, 1);
    };
    $y = function ($v) use ($h) {
        return round(2 + (1 - $v) * ($h - 4), 1);
    };
    $path = 'M0,' . $y(1);
    foreach ($s['curve'] as $i => $p) {
        if ($i === 0) {
            continue;
        }
        if ($p[0] > 259200) {
            break;
        }
        $path .= 'H' . $x($p[0]) . 'V' . $y($p[1]);
    }
}
$hl = $s ? explode(' ', fmt_hl($s), 2) : null;
$color = $lpId ? Display::lpColor($lpId) : 'var(--text)';
?>
<div class="w">
  <div class="w-top">
    <a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= Display::logo() ?>Aftermint</a>
    <span><?= e($name) ?></span>
  </div>
  <?php if ($s): ?>
    <div>
      <div class="w-big"><?= $hl ? e($hl[0]) . '<small>' . e(isset($hl[1]) ? $hl[1] : '') . '</small>' : 'pending' ?></div>
      <div class="small muted">half-life: half of <?= fmt_int($s['n']) ?> launches stopped trading within this time</div>
    </div>
    <?php if ($path): ?>
      <svg class="curve" viewBox="0 0 340 64" preserveAspectRatio="none" role="img" aria-label="Survival curve over three days">
        <line x1="0" x2="340" y1="32" y2="32" stroke="var(--border-strong)" stroke-width="1" vector-effect="non-scaling-stroke"/>
        <path d="<?= $path ?>" fill="none" stroke="<?= $color ?>" stroke-width="2" vector-effect="non-scaling-stroke"/>
      </svg>
    <?php endif; ?>
    <div class="w-row">
      <div><b><?= fmt_pct($s['s1h']) ?></b><span>trading after 1 h</span></div>
      <div><b><?= fmt_pct($s['s24h']) ?></b><span>after 24 h</span></div>
      <div><b><?= fmt_pct($s['grad_rate']) ?></b><span>graduated</span></div>
    </div>
  <?php else: ?>
    <p class="small muted">The census has no measured launches for this launchpad yet.</p>
  <?php endif; ?>
  <div class="w-foot"><span><?= e($label) ?> launches</span><span>Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a></span></div>
</div>
