<?php
// A live statement card for newsletters and blogs: one true statement at a time, rotating every 20 seconds.
$list = $d ? array_slice($d, 0, 12) : array();
?>
<div class="w w-st">
  <div class="w-top">
    <a href="<?= e(am_abs('/threads')) ?>" target="_blank" rel="noopener"><?= Display::logo() ?>Aftermint</a>
    <span>Solana, in one true sentence</span>
  </div>
  <?php if ($list): $first = $list[0]; ?>
    <p class="w-st-text" id="w-st-text"><?= e($first['text']) ?></p>
    <a class="w-st-src" id="w-st-src" href="<?= e($first['url']) ?>" target="_blank" rel="noopener">Source: <?= e($first['page']) ?></a>
    <script type="application/json" id="w-st-data"><?= json_encode(array_map(function ($s) { return array('t' => $s['text'], 'u' => $s['url'], 'p' => $s['page']); }, $list), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  <?php else: ?>
    <p class="small muted">The statements are being built.</p>
  <?php endif; ?>
  <div class="w-foot"><span>Every number from live data, changes every 20 seconds</span><span>Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a></span></div>
</div>
<style>
.w-st-text { margin: 0; font-family: var(--f-display); font-size: 19px; font-weight: 650; line-height: 1.3; letter-spacing: -0.01em; white-space: pre-line; transition: opacity .25s; }
.w-st-src { font-size: 12px; color: var(--text-muted); }
</style>
<script>
(function () {
  var el = document.getElementById('w-st-data'); if (!el) return;
  var list = JSON.parse(el.textContent), i = 0, t = document.getElementById('w-st-text'), s = document.getElementById('w-st-src');
  if (list.length < 2 || (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
  setInterval(function () {
    i = (i + 1) % list.length; t.style.opacity = '0';
    setTimeout(function () { t.textContent = list[i].t; s.textContent = 'Source: ' + list[i].p; s.href = list[i].u; t.style.opacity = '1'; }, 250);
  }, 20000);
})();
</script>
