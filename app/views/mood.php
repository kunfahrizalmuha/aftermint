<?php
$d = $data;
$score = (int) $d['score'];
$hist = array();
foreach ($d['history'] as $day => $h) {
    $hist[] = array(strtotime($day . ' UTC'), $h['score']);
}
// Gauge: a half circle from 0 (left) to 100 (right).
$cx = 160; $cy = 150; $rad = 120;
$pt = function ($v, $r) use ($cx, $cy) {
    $a = M_PI * (1 - $v / 100);
    return array(round($cx + $r * cos($a), 1), round($cy - $r * sin($a), 1));
};
$bands = array(array(0, 25, '#d64545', 'Fearful'), array(25, 45, '#f2a65a', 'Cautious'), array(45, 55, '#cfd4dd', 'Neutral'), array(55, 75, '#a8dcbc', 'Warm'), array(75, 100, '#2f9e5f', 'Greedy'));
$arc = '';
foreach ($bands as $b) {
    list($x1, $y1) = $pt($b[0] + 0.6, $rad);
    list($x2, $y2) = $pt($b[1] - 0.6, $rad);
    $arc .= '<path d="M' . $x1 . ' ' . $y1 . ' A' . $rad . ' ' . $rad . ' 0 0 1 ' . $x2 . ' ' . $y2 . '" stroke="' . $b[2] . '" stroke-width="22" fill="none" data-tip="' . e($b[3] . ': ' . $b[0] . ' to ' . $b[1]) . '"/>';
}
list($nx, $ny) = $pt($score, $rad - 34);
$gauge = '<svg class="mood-gauge" viewBox="0 0 320 180" role="img" aria-label="Market mood ' . $score . ' of 100, ' . e($d['label']) . '">' . $arc
    . '<line x1="' . $cx . '" y1="' . $cy . '" x2="' . $nx . '" y2="' . $ny . '" stroke="var(--text)" stroke-width="4" stroke-linecap="round"/><circle cx="' . $cx . '" cy="' . $cy . '" r="8" fill="var(--text)"/>'
    . '<text x="24" y="172" font-size="12" fill="var(--text-muted)">0</text><text x="296" y="172" font-size="12" text-anchor="end" fill="var(--text-muted)">100</text></svg>';
$tone = $score >= 55 ? 'is-up' : ($score <= 45 ? 'is-down' : '');
$bars = array();
foreach ($d['parts'] as $p) {
    $bars[] = array($p['name'], max(1, round($p['value'])), $p['value'] >= 55 ? 'var(--alive)' : ($p['value'] <= 45 ? 'var(--danger)' : 'var(--dead)'), (string) round($p['value']));
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('pulse') ?>Markets</span><span>Updated <?= e(gmdate('H:i', $d['updated'])) ?> UTC</span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('pulse', 'orange') ?>Solana market mood</h1>
    <p class="lede">One number from 0 (fear) to 100 (greed) for the Solana market, made of <?= count($d['parts']) ?> readings you can check one by one: is the price trend up, how many coins are rising, how much traders borrow to bet, and how busy new launches are.</p>
  </header>
</div>

<section class="section" aria-labelledby="g-h" style="border-top:0;padding-top:0">
  <div class="container grid-7-5">
    <div class="mood-card">
      <h2 id="g-h" class="sr-only">Mood score</h2>
      <?= $gauge ?>
      <p class="mood-score"><b class="num <?= $tone ?>"><?= $score ?></b><span><?= e($d['label']) ?></span></p>
      <p class="small muted" style="text-align:center">The average of the five readings, each scaled 0 to 100.</p>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('bars', 'blue') ?>The readings</h2><p>Each one, its raw value and why it counts.</p></div></div>
      <ol class="mood-parts">
        <?php foreach ($d['parts'] as $p): $v = round($p['value']); ?>
          <li>
            <div class="mp-head"><b><?= e($p['name']) ?></b><span class="num <?= $v >= 55 ? 'is-up' : ($v <= 45 ? 'is-down' : '') ?>"><?= $v ?></span></div>
            <span class="mp-bar"><i style="width:<?= max(1, $v) ?>%;background:<?= $v >= 55 ? 'var(--alive)' : ($v <= 45 ? 'var(--danger)' : 'var(--dead)') ?>"></i></span>
            <p class="small"><?= e($p['raw']) ?>. <span class="muted"><?= e($p['why']) ?></span></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="h-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="h-h" class="h-row"><?= Display::hi('line', 'purple') ?>Recorded daily</h2><p>The mood score each day.</p></div></div>
      <?php if (count($hist) >= 2): ?>
        <div class="chart-box"><?= Display::chart(array(array('name' => 'Mood', 'color' => 'var(--s7)', 'points' => $hist)), array('h' => 200, 'fmt' => function ($v) { return (string) round($v); }, 'label' => 'Market mood, recorded daily')) ?></div>
      <?php else: ?>
        <div class="empty-note"><p class="small muted">The score is recorded every day from <?= e(gmdate('F j', $d['updated'])) ?>, so the history fills in as the days pass. Today: <?= $score ?>, <?= e(strtolower($d['label'])) ?>.</p></div>
      <?php endif; ?>
    </div>
    <article class="prose note-card" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('book', 'green') ?>What it says</h2>
      <?php
      $sorted = $d['parts'];
      usort($sorted, function ($a, $b) { return $a['value'] < $b['value'] ? -1 : 1; });
      $lo = $sorted[0];
      $hi = end($sorted);
      $low = function ($n) { return preg_match('/^[A-Z]{2,}/', $n) ? $n : strtolower($n); };
      ?>
      <p>The Solana market reads <b><?= $score ?></b>, <?= e(strtolower($d['label'])) ?>. The coldest reading is <?= e($low($lo['name'])) ?> (<?= round($lo['value']) ?>: <?= e($lo['raw']) ?>); the warmest is <?= e($low($hi['name'])) ?> (<?= round($hi['value']) ?>: <?= e($hi['raw']) ?>).</p>
      <p>When the readings disagree, the market is turning or confused; when they line up, the mood is broad. Use it as a thermometer, not a signal.</p>
      <div class="share-actions" style="margin-top:12px">
        <?= Display::shareButton(array('kicker' => 'Solana market mood', 'title' => 'The Solana market reads ' . $score . ' of 100: ' . strtolower($d['label']), 'stats' => array(array((string) $score, 'mood, 0 to 100'), array($d['label'], 'reading')), 'bars' => $bars, 'file' => 'aftermint-mood', 'url' => am_abs('/mood')), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/mood')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </article>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container prose">
    <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
    <p class="small">Five readings, each scaled to 0 to 100 and averaged with equal weight. <b>SOL trend</b>: SOL's price against its 7 day average from Coingecko sparklines. <b>Breadth</b>: the 7 day <a href="<?= e(am_url('/season')) ?>">Season index</a>. <b>Up today</b>: share of Solana tokens with $5M+ market cap that rose in 24 hours. <b>Leverage</b>: SOL perpetual funding from Coingecko <code>/derivatives</code>, averaged across exchanges and weighted by open interest. <b>Launch activity</b>: today's launch rate against the measured week, from the <a href="<?= e(am_url('/survival')) ?>">launch census</a>. A reading that is missing is left out, never guessed. Each reading's scale is written next to it above.</p>
    <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
  </div>
</section>
