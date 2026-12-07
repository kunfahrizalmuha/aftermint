<?php
$b = Stats::board();
$hl = $b && empty($b['empty']) ? $b['ranges']['week']['all']['half_life'] : null;
$hlText = $hl !== null ? fmt_hl(array('half_life' => $hl)) : null;
$a = function ($f) { return am_url('/assets/brand/' . $f); };
$img = function ($f) { return am_url('/assets/img/' . $f); };
// Construction drawing: the mark at 8x on its 48 unit grid, with what each part means.
$S = 8;
$grid = '';
for ($i = 0; $i <= 48; $i += 4) {
    $grid .= '<line x1="' . ($i * $S) . '" y1="0" x2="' . ($i * $S) . '" y2="' . (48 * $S) . '" class="bg-grid"/><line x1="0" y1="' . ($i * $S) . '" x2="' . (48 * $S) . '" y2="' . ($i * $S) . '" class="bg-grid"/>';
}
$steps = array(array(8, 12), array(15, 12), array(15, 24), array(22, 24), array(22, 30), array(28, 30), array(28, 33), array(37.5, 33));
$d = 'M' . ($steps[0][0] * $S) . ' ' . ($steps[0][1] * $S);
foreach (array_slice($steps, 1) as $i => $p) {
    $d .= ($p[1] === $steps[$i][1] ? ' H' . ($p[0] * $S) : ' V' . ($p[1] * $S));
}
$notes = array(
    array(11.5, 12, 'Launch: every token starts at 100%'),
    array(15, 18, 'A hard early drop: most die in minutes'),
    array(22, 27, 'Each drop about half the last: the half-life'),
    array(33, 33, 'A long flat tail: the few that last'),
    array(37.5, 37.2, 'The dot: the one still trading'),
);
$con = '<svg class="bg-con" viewBox="-8 -8 ' . (48 * $S + 470) . ' ' . (48 * $S + 16) . '" role="img" aria-label="Construction of the Aftermint mark: a survival curve on a 48 unit grid, ending in a green dot">'
    . '<rect width="' . (48 * $S) . '" height="' . (48 * $S) . '" rx="' . (10 * $S) . '" fill="#171d26"/>' . $grid
    . '<path d="' . $d . '" fill="none" stroke="#f9fafc" stroke-width="' . (3.4 * $S) . '" stroke-linejoin="miter"/>'
    . '<circle cx="' . (37.5 * $S) . '" cy="' . (33 * $S) . '" r="' . (4.2 * $S) . '" fill="#0a924b"/>';
foreach ($notes as $i => $n) {
    $y = 40 + $i * 72;
    $con .= '<circle cx="' . ($n[0] * $S) . '" cy="' . ($n[1] * $S) . '" r="7" fill="#f4b740" stroke="#171d26" stroke-width="2"/>'
        . '<path d="M' . ($n[0] * $S) . ' ' . ($n[1] * $S) . ' L' . (48 * $S + 24) . ' ' . $y . ' H' . (48 * $S + 40) . '" fill="none" class="bg-lead"/>'
        . '<text x="' . (48 * $S + 48) . '" y="' . ($y + 6) . '" class="bg-note">' . e($n[2]) . '</text>';
}
$con .= '</svg>';
$downloads = array(
    array('Mark', 'aftermint-mark.svg', 'SVG, for light backgrounds'),
    array('Mark, dark', 'aftermint-mark-dark.svg', 'SVG, for dark backgrounds'),
    array('Mark, one color', 'aftermint-mark-mono.svg', 'SVG, curve and dot cut out'),
    array('Mark, small sizes', 'aftermint-mark-small.svg', 'SVG, bolder steps for 16 to 32 px'),
    array('Lockup', 'aftermint-lockup.svg', 'SVG, mark and wordmark'),
    array('Lockup, dark', 'aftermint-lockup-dark.svg', 'SVG, for dark backgrounds'),
    array('Wordmark', 'aftermint-wordmark.svg', 'SVG, Red Hat Display 750 as outlines'),
    array('App icon', 'aftermint-icon-512.png', 'PNG 512 x 512'),
    array('X avatar', 'aftermint-x-avatar.png', 'PNG 400 x 400, full bleed for the circle crop'),
    array('X banner', 'aftermint-x-banner.png', 'PNG 1500 x 500, content clear of the avatar'),
    array('Share card', 'aftermint-og.png', 'PNG 1200 x 630, the Open Graph image'),
);
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('book') ?>Brand</span><span>Free to use when you write about Aftermint</span></p>
    <h1>The Aftermint mark</h1>
    <p class="lede">The mark is the product's own chart: a survival curve. Every token starts at 100%, most drop away in the first minutes, each step down is about half the one before, and a long flat tail carries the few that last. The green dot is the one still trading, the only green in the mark, the way green on this site only ever means alive.</p>
  </header>
</div>

<section class="section" aria-labelledby="bg-hero" style="border-top:0;padding-top:0">
  <div class="container">
    <h2 id="bg-hero" class="sr-only">The mark on light and dark</h2>
    <div class="bg-hero">
      <div class="bg-tile"><img src="<?= e($a('aftermint-lockup.svg')) ?>" alt="Aftermint logo on a light background" width="320" height="72"></div>
      <div class="bg-tile is-dark"><img src="<?= e($a('aftermint-lockup-dark.svg')) ?>" alt="Aftermint logo on a dark background" width="320" height="72"></div>
      <div class="bg-tile bg-marks">
        <img src="<?= e($a('aftermint-mark.svg')) ?>" alt="Aftermint mark" width="96" height="96">
        <img src="<?= e($a('aftermint-mark-mono.svg')) ?>" alt="Aftermint mark in one color" width="96" height="96">
        <span class="bg-mini"><img src="<?= e($a('aftermint-mark-small.svg')) ?>" alt="" width="32" height="32"><img src="<?= e($a('aftermint-mark-small.svg')) ?>" alt="" width="16" height="16"></span>
      </div>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="bg-con-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="bg-con-h" class="h-row"><?= Display::hi('line', 'blue') ?>How it is built</h2><p>A Kaplan-Meier step curve on a 48 unit grid, the same kind of figure the survival board draws.</p></div></div>
      <div class="bg-con-box"><?= $con ?></div>
    </div>
    <article class="prose note-card" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('pulse', 'green') ?>Why this shape</h2>
      <p>The census measures what happens to Solana launchpad tokens after launch.<?php if ($hlText): ?> Half of them stop trading within <b><?= e($hlText) ?></b>.<?php endif; ?> Survival curves for tokens fall hard at first and then flatten: that is the shape of the mark, drawn with drops that halve, the way a half-life works.</p>
      <p>Square corners on the steps, like a clinical survival figure, and one round dot: the survivor. Everything is ink and paper, with green kept for the token that is still alive.</p>
    </article>
  </div>
</section>

<section class="section" aria-labelledby="bg-rules-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="bg-rules-h" class="h-row"><?= Display::hi('grid', 'purple') ?>Space and size</h2></div></div>
      <ul class="bg-list">
        <li><b>Clear space:</b> keep a quarter of the mark's width empty on every side (12 of its 48 units).</li>
        <li><b>Smallest mark:</b> 16 px on screen, using the small version with bolder steps. From 40 px up, use the full mark.</li>
        <li><b>Smallest lockup:</b> 24 px tall, so the wordmark stays readable.</li>
        <li><b>Corners:</b> the square's radius is 10 of 48 units. App stores and X crop the full-bleed icons themselves.</li>
      </ul>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('shield', 'orange') ?>Please don't</h2></div></div>
      <ul class="bg-list">
        <li>Recolor the dot, add a second green, or use green anywhere else in the mark.</li>
        <li>Add glow, gradients, shadows or outlines, or put the mark in a glass panel.</li>
        <li>Stretch, rotate, round the steps or redraw the curve.</li>
        <li>Put the ink mark on a dark background: use the dark version.</li>
        <li>Imply a partnership: when you show Aftermint numbers, credit "Data provided by Coingecko, analysis by Aftermint".</li>
      </ul>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="bg-col-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="bg-col-h" class="h-row"><?= Display::hi('layers', 'blue') ?>Color</h2></div></div>
      <ul class="bg-swatches">
        <li><i style="background:#171d26"></i><b>Ink</b><span>#171d26</span><small>the square, the wordmark, all text</small></li>
        <li><i style="background:#f9fafc;border:1px solid var(--border)"></i><b>Paper</b><span>#f9fafc</span><small>the curve, light backgrounds</small></li>
        <li><i style="background:#0a924b"></i><b>Alive</b><span>#0a924b</span><small>the dot only; #54c57a on dark</small></li>
        <li><i style="background:#0d1014"></i><b>Night</b><span>#0d1014</span><small>dark backgrounds</small></li>
      </ul>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('book', 'green') ?>Type</h2></div></div>
      <ul class="bg-type">
        <li><span style="font-family:var(--f-display);font-weight:750;font-size:30px;letter-spacing:-0.02em">Red Hat Display</span><small>Wordmark at 750, headlines 600 to 800</small></li>
        <li><span style="font-family:var(--f-body);font-size:20px">Red Hat Text</span><small>Body and interface, 400 to 600</small></li>
        <li><span style="font-family:var(--f-mono);font-size:17px">Red Hat Mono</span><small>Addresses and hashes only</small></li>
      </ul>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="bg-dl-h">
  <div class="container">
    <div class="section-head"><div><h2 id="bg-dl-h" class="h-row"><?= Display::hi('download', 'purple') ?>Download</h2><p>Every file is generated from the same geometry by <code>bin/brand.py</code> and <code>bin/brand_png.php</code>.</p></div></div>
    <ul class="bg-dl">
      <?php foreach ($downloads as $f): $isPng = substr($f[1], -4) === '.png'; ?>
        <li>
          <span class="bg-dl-prev<?= strpos($f[1], 'dark') !== false ? ' is-dark' : '' ?>"><img src="<?= e($a($f[1])) ?>" alt="" loading="lazy"></span>
          <span class="bg-dl-txt"><b><?= e($f[0]) ?></b><small><?= e($f[2]) ?></small></span>
          <a class="btn btn-ghost btn-sm" href="<?= e($a($f[1])) ?>" download><?= Display::icon('download') ?><?= $isPng ? 'PNG' : 'SVG' ?></a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
