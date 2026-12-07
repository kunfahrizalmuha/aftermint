<?php $wtheme = isset($vars['theme']) && $vars['theme'] === 'dark' ? 'dark' : 'light'; ?><!DOCTYPE html>
<html lang="en" data-theme="<?= $wtheme ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?></title>
<link rel="stylesheet" href="<?= e(am_asset('css/app.css')) ?>">
<style>
html, body { background: var(--raised); }
body { padding: 0; margin: 0; min-height: 0; }
.w { border: 1px solid var(--border); border-radius: var(--r-md); padding: 14px 16px; display: grid; gap: 10px; min-height: 100vh; box-sizing: border-box; align-content: start; overflow: hidden; }
.w-top { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; font-size: 13px; color: var(--text-muted); }
.w-top a { color: var(--text); font-weight: 700; text-decoration: none; display: inline-flex; gap: 6px; align-items: center; }
.w-top svg { width: 18px; height: 18px; color: var(--text); }
.w-big { font-family: var(--f-display); font-size: 34px; font-weight: 700; letter-spacing: -0.02em; line-height: 1; }
.w-big small { font-size: 16px; color: var(--text-muted); margin-left: 4px; font-weight: 600; }
.w-row { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; border-top: 1px solid var(--border); padding-top: 8px; }
.w-row b { display: block; font-size: 16px; font-variant-numeric: tabular-nums; }
.w-row span { font-size: 12px; color: var(--text-muted); }
.w-foot { font-size: 11px; color: var(--text-muted); display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.w-foot a { color: var(--text-muted); }
.w svg.curve { width: 100%; height: 64px; display: block; }
.w-chart { min-height: auto; }
.w-chart text { font-size: 10.5px; }
.w-title { font-size: 15px; font-weight: 700; line-height: 1.25; }
.w-sub { font-size: 12px; color: var(--text-muted); }
.w-legend { display: flex; flex-wrap: wrap; gap: 4px 12px; font-size: 11.5px; color: var(--text-muted); }
.w-legend i { display: inline-block; width: 12px; height: 3px; border-radius: 2px; vertical-align: middle; margin-right: 4px; }
.w-head { display: flex; gap: 10px; align-items: center; min-width: 0; }
.w-head b { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
</style>
</head>
<body>
<?= $content ?>
<script>
document.querySelectorAll('.avatar img').forEach(function (i) {
  function done(ok) {
    var w = i.parentNode;
    if (ok) { w.classList.add('is-loaded'); return; }
    w.classList.add('is-letter'); i.remove();
    var s = document.createElement('span'); s.className = 'letter'; s.textContent = w.getAttribute('data-letter') || '?'; w.appendChild(s);
  }
  if (i.complete) done(i.naturalWidth > 0); else { i.addEventListener('load', function () { done(true); }); i.addEventListener('error', function () { done(false); }); }
});
</script>
</body>
</html>
