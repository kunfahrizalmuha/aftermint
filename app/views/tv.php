<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Aftermint TV: the Solana market on a loop</title>
<meta name="description" content="A full-screen Solana dashboard that rotates through market mood, SOL today, launches, sectors, stablecoins, real-world assets and more. Built on Coingecko data.">
<link rel="canonical" href="<?= e(am_abs('/tv')) ?>">
<meta name="theme-color" content="#0b0d12">
<link rel="icon" href="<?= e(am_asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(am_asset('css/app.css')) ?>">
<style>
html, body { background: #0b0d12; color: #eef1f6; margin: 0; height: 100%; overflow: hidden; }
.tv { position: fixed; inset: 0; display: grid; grid-template-rows: auto 1fr auto; padding: max(18px, env(safe-area-inset-top)) max(22px, env(safe-area-inset-right)) max(14px, env(safe-area-inset-bottom)) max(22px, env(safe-area-inset-left)); gap: 12px; }
.tv-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; font-size: 14px; color: #9aa4b5; }
.tv-top a { color: #eef1f6; text-decoration: none; font-weight: 700; display: inline-flex; gap: 8px; align-items: center; }
.tv-top a svg { width: 22px; height: 22px; }
.tv-ctrl { display: flex; gap: 6px; }
.tv-ctrl button { background: #161a22; color: #eef1f6; border: 1px solid #2a303c; border-radius: 10px; min-width: 44px; min-height: 44px; padding: 0 12px; font: inherit; font-size: 14px; cursor: pointer; }
.tv-ctrl button:hover { border-color: #4a5366; }
.tv-stage { position: relative; min-height: 0; }
.tv-slide { position: absolute; inset: 0; display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); gap: clamp(16px, 4vw, 64px); align-items: center; opacity: 0; transform: translateY(10px); transition: opacity .5s ease, transform .5s ease; pointer-events: none; }
.tv-slide.is-on { opacity: 1; transform: none; pointer-events: auto; }
.tv-kicker { font-size: clamp(14px, 1.6vw, 22px); color: #9aa4b5; text-transform: none; font-weight: 600; margin: 0 0 8px; }
.tv-big { font-family: var(--f-display); font-size: clamp(56px, 11vw, 170px); font-weight: 700; line-height: .95; letter-spacing: -0.03em; margin: 0; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
.tv-big.up { color: #4fd18b; } .tv-big.down { color: #ff7b7b; }
.tv-sub { font-size: clamp(16px, 2vw, 28px); color: #d5dbe6; margin: 14px 0 0; line-height: 1.3; max-width: 30ch; }
.tv-list { list-style: none; margin: 0; padding: 0; display: grid; gap: clamp(6px, 1vh, 12px); }
.tv-list li { display: flex; justify-content: space-between; gap: 16px; align-items: baseline; padding: clamp(8px, 1.4vh, 16px) clamp(12px, 1.4vw, 20px); background: #131720; border: 1px solid #222835; border-radius: 12px; font-size: clamp(15px, 1.8vw, 26px); }
.tv-list li span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #d5dbe6; }
.tv-list li b { font-variant-numeric: tabular-nums; white-space: nowrap; }
.tv-list li b.up { color: #4fd18b; } .tv-list li b.down { color: #ff7b7b; }
.tv-foot { display: grid; gap: 8px; }
.tv-dots { display: flex; gap: 6px; flex-wrap: wrap; }
.tv-dots button { flex: 1 1 0; min-width: 18px; height: 6px; border-radius: 3px; border: 0; background: #2a303c; padding: 0; cursor: pointer; position: relative; overflow: hidden; }
.tv-dots button::after { content: ""; position: absolute; inset: 0; width: 0; background: #8b7cff; }
.tv-dots button.is-done::after { width: 100%; }
.tv-dots button.is-on::after { animation: tvfill var(--tv-ms, 12000ms) linear forwards; }
.tv.is-paused .tv-dots button.is-on::after { animation-play-state: paused; }
@keyframes tvfill { from { width: 0; } to { width: 100%; } }
.tv-meta { display: flex; justify-content: space-between; gap: 12px; font-size: 12.5px; color: #7d879a; flex-wrap: wrap; }
.tv-meta a { color: #9aa4b5; }
@media (max-width: 760px) {
  html, body { overflow: auto; }
  .tv-top { flex-wrap: wrap; }
  .tv-clock { display: none; }
  .tv-ctrl { width: 100%; }
  .tv-ctrl button { flex: 1 1 0; padding: 0 6px; }
  .tv-ctrl [data-tv-full] { display: none; }
  .tv { position: static; min-height: 100svh; }
  .tv-slide { grid-template-columns: 1fr; align-content: center; }
  .tv-stage { min-height: 74svh; }
}
@media (prefers-reduced-motion: reduce) { .tv-slide { transition: none; } .tv-dots button.is-on::after { animation: none; width: 100%; } }
</style>
</head>
<body>
<main class="tv" data-tv aria-roledescription="carousel" aria-label="Aftermint TV">
  <h1 style="position:absolute;width:1px;height:1px;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap">Aftermint TV: the Solana market on one screen</h1>
  <div class="tv-top">
    <a href="<?= e(am_url('/')) ?>"><?= Display::logo() ?>Aftermint TV</a>
    <span class="tv-clock" data-tv-clock></span>
    <div class="tv-ctrl">
      <button type="button" data-tv-prev aria-label="Previous slide">Back</button>
      <button type="button" data-tv-pause aria-label="Pause">Pause</button>
      <button type="button" data-tv-next aria-label="Next slide">Next</button>
      <button type="button" data-tv-full aria-label="Full screen">Full screen</button>
    </div>
  </div>
  <div class="tv-stage" aria-live="polite">
    <?php foreach ($slides as $i => $s): ?>
      <section class="tv-slide<?= $i === 0 ? ' is-on' : '' ?>" aria-roledescription="slide" aria-label="<?= e(($i + 1) . ' of ' . count($slides) . ': ' . $s['kicker']) ?>"<?= $i === 0 ? '' : ' aria-hidden="true"' ?>>
        <div>
          <p class="tv-kicker"><?= e($s['kicker']) ?></p>
          <p class="tv-big <?= e($s['tone']) ?>"><?= e($s['big']) ?></p>
          <p class="tv-sub"><?= e($s['sub']) ?></p>
        </div>
        <ol class="tv-list">
          <?php foreach ($s['list'] as $l): ?><li><span><?= e($l[0]) ?></span><b class="<?= e(isset($l[2]) ? $l[2] : '') ?>"><?= e($l[1]) ?></b></li><?php endforeach; ?>
        </ol>
      </section>
    <?php endforeach; ?>
  </div>
  <div class="tv-foot">
    <div class="tv-dots" role="tablist" aria-label="Slides">
      <?php foreach ($slides as $i => $s): ?><button type="button" role="tab" aria-label="<?= e($s['kicker']) ?>" data-tv-dot="<?= $i ?>"<?= $i === 0 ? ' class="is-on" aria-selected="true"' : ' aria-selected="false"' ?>></button><?php endforeach; ?>
    </div>
    <div class="tv-meta"><span>Data provided by <a href="https://www.coingecko.com" rel="noopener">Coingecko</a>, analysis by Aftermint. Refreshes every 10 minutes.</span><span>Keys: left and right arrows, space to pause, F for full screen.</span></div>
  </div>
</main>
<script>
(function () {
  var root = document.querySelector('[data-tv]');
  var slides = root.querySelectorAll('.tv-slide'), dots = root.querySelectorAll('[data-tv-dot]');
  var MS = 12000, i = 0, timer = null, paused = false;
  root.style.setProperty('--tv-ms', MS + 'ms');
  function show(n) {
    i = (n + slides.length) % slides.length;
    for (var k = 0; k < slides.length; k++) {
      var on = k === i;
      slides[k].classList.toggle('is-on', on);
      if (on) slides[k].removeAttribute('aria-hidden'); else slides[k].setAttribute('aria-hidden', 'true');
      dots[k].classList.remove('is-on');
      dots[k].classList.toggle('is-done', k < i);
      dots[k].setAttribute('aria-selected', on ? 'true' : 'false');
    }
    void dots[i].offsetWidth;
    dots[i].classList.add('is-on');
    schedule();
  }
  function schedule() { clearTimeout(timer); if (!paused) timer = setTimeout(function () { show(i + 1); }, MS); }
  function pause(p) { paused = p; root.classList.toggle('is-paused', p); var b = root.querySelector('[data-tv-pause]'); b.textContent = p ? 'Play' : 'Pause'; b.setAttribute('aria-label', p ? 'Play' : 'Pause'); if (p) clearTimeout(timer); else show(i); }
  function full() { var d = document; if (!d.fullscreenElement && d.documentElement.requestFullscreen) d.documentElement.requestFullscreen().catch(function () {}); else if (d.exitFullscreen) d.exitFullscreen(); }
  root.querySelector('[data-tv-next]').addEventListener('click', function () { show(i + 1); });
  root.querySelector('[data-tv-prev]').addEventListener('click', function () { show(i - 1); });
  root.querySelector('[data-tv-pause]').addEventListener('click', function () { pause(!paused); });
  root.querySelector('[data-tv-full]').addEventListener('click', full);
  Array.prototype.forEach.call(dots, function (d) { d.addEventListener('click', function () { show(+d.getAttribute('data-tv-dot')); }); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowRight') show(i + 1);
    else if (e.key === 'ArrowLeft') show(i - 1);
    else if (e.key === ' ') { e.preventDefault(); pause(!paused); }
    else if (e.key === 'f' || e.key === 'F') full();
  });
  var clock = root.querySelector('[data-tv-clock]');
  function tick() { var d = new Date(); clock.textContent = d.toISOString().slice(11, 16) + ' UTC'; }
  tick(); setInterval(tick, 15000);
  // Fresh numbers every 10 minutes, without losing the place in the loop.
  setTimeout(function () { location.replace(location.pathname + '?s=' + i); }, 600000);
  var start = +(new URLSearchParams(location.search).get('s') || 0);
  show(start < slides.length ? start : 0);
})();
</script>
</body>
</html>
