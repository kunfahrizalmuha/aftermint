<?php
$week = $payload['ranges']['week'];
$rows = $week['rows'];
usort($rows, function ($x, $y) {
    return $y['n'] - $x['n'];
});
$maxShare = 0.0001;
foreach ($rows as $t) {
    $maxShare = max($maxShare, $t['share']);
}
?>
<div class="container">
  <header class="page-head">
    <h1>Which memecoin themes last longest</h1>
    <p class="lede">Each launch is tagged by keywords in its name and symbol: dogs, cats, AI, politics and more. Then each theme gets the same survival measure as a launchpad.</p>
    <p class="meta-line"><span id="theme-range"><?= e($week['label']) ?>, <?= fmt_int($week['all']['n']) ?> launches.</span><a href="#how-h">How themes are tagged</a></p>
  </header>
      <?= View::render('range_picker', array('options' => $payload['picker'], 'selected' => 'week')) ?>

  <div class="table-wrap"><table class="table">
    <caption class="sr-only">Launches and survival by theme</caption>
    <thead><tr>
      <th class="left sticky-col" scope="col">Theme</th>
      <th scope="col">Launches</th>
      <th scope="col">Share of launches</th>
      <th scope="col">Half-life</th>
      <th scope="col">Traded after 5 min</th>
      <th scope="col">After 1 h</th>
      <th scope="col">After 24 h</th>
      <th scope="col">Graduated</th>
    </tr></thead>
    <tbody id="theme-rows">
      <?php foreach ($rows as $t): if (!$t['n']) continue; ?>
        <tr<?= $t['n'] < 150 ? ' style="opacity:0.7"' : '' ?>>
          <td class="left sticky-col"><?= e($t['name']) ?></td>
          <td><?= fmt_int($t['n']) ?></td>
          <td><span class="bar-cell"><i style="width:<?= max(2, round($t['share'] / $maxShare * 120)) ?>px;background:var(--s1)"></i><?= fmt_pct($t['share']) ?></span></td>
          <td><?= e(fmt_hl($t)) ?></td>
          <td><?= fmt_pct($t['s5m']) ?></td>
          <td><span class="bar-cell"><i style="width:<?= max(2, round(($t['s1h'] ?: 0) * 300)) ?>px"></i><?= fmt_pct($t['s1h']) ?></span></td>
          <td><?= fmt_pct($t['s24h']) ?></td>
          <td><?= fmt_pct($t['grad_rate']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="figure-foot" style="margin-top:10px"><span>Faded rows have fewer than 150 launches; read them as hints, not results.</span><span><?= Display::attribution() ?></span></p>
</div>

<section class="section" aria-labelledby="how-h">
  <div class="container prose">
    <h2 id="how-h" class="h-row"><?= Display::hi('tag', 'purple') ?>How themes are tagged</h2>
    <p>A token gets the first theme whose keyword appears in its name or symbol, as a whole word, or inside a longer word for keywords of four letters or more. Anything else is Untagged. It is a transparent heuristic, not a judgment of what a creator meant, and the keyword lists are below so you can check it.</p>
    <details class="acc"><summary><?= Display::icon('tag') ?>Show every keyword list</summary><div class="acc-body">
    <ul>
      <?php foreach (Themes::all() as $th): ?>
        <li><b><?= e($th['name']) ?>:</b> <span class="muted"><?= e(implode(', ', $th['words'])) ?></span></li>
      <?php endforeach; ?>
    </ul>
    </div></details>
  </div>
</section>

<script type="application/json" id="am-data"><?= json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
