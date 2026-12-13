<?php
$day = $payload['ranges']['day'];
$cov = $board['coverage'];
?>
<div class="container">
  <header class="page-head">
    <h1>Solana launchpads, compared by how long their tokens last</h1>
    <p class="lede">Every coin launched on <?= count(Launchpads::all()) ?> launchpads, each checked again three days after launch. Half-life is how long it took for half of a launchpad's coins to stop trading.</p>
    <p class="meta-line"><span><span class="dot-live" aria-hidden="true"></span><?= fmt_int($cov['tokens']) ?> tokens in the census</span><a href="<?= e(am_url('/methodology')) ?>">How it is measured</a></p>
  </header>

  <figure class="figure" aria-labelledby="curve-title">
    <div class="figure-head">
      <div class="figure-title" id="curve-title">Share of launches still trading, by launchpad</div>
      <div class="figure-sub">Launchpads with at least 100 launches in the range. Tap a name in the legend to hide its line.</div>
    </div>
      <?= View::render('range_picker', array('options' => $payload['picker'], 'selected' => 'day')) ?>
    <div class="chart" id="survival-chart" role="img" aria-label="Survival curve for each launchpad. The same numbers are in the tables below.">
      <div class="sk sk-block" aria-hidden="true"></div>
    </div>
    <div class="legend" id="survival-legend"></div>
    <div class="at-risk" id="survival-atrisk"><?= Display::atRisk($day['series'], $payload['checkpoints']) ?></div>
    <figcaption class="figure-foot">
      <span id="survival-coverage"><?= e($day['label']) ?> launches, <?= (int) $day['slices'] ?> of <?= (int) $day['expected'] ?> fifteen-minute windows measured.</span>
      <span><?= Display::attribution() ?></span>
    </figcaption>
  </figure>
</div>

<section class="section" aria-labelledby="table-h">
  <div class="container">
    <div class="section-head">
      <div>
        <h2 id="table-h" class="h-row"><?= Display::hi('trophy', 'orange') ?>League table</h2>
        <p>Follows the range picked above. Tap a column to sort, tap a launchpad for its own page.</p>
      </div>
    </div>
    <?= Display::lpTable($day['rows']) ?>
    <details class="acc acc-inline"><summary><?= Display::icon('help') ?>Notes on this table</summary><div class="acc-body small muted"><p>* Meteora DBC pools usually migrate within seconds by configuration, so its graduation rate does not signal demand. "Batch trades" marks a launchpad where at least 10% of tokens made their last trade in a batch across hundreds of old tokens; its lifespans are upper bounds (<a href="<?= e(am_url('/methodology')) ?>">why</a>). "Trading when measured" means at least one trade in the 24 hours before the census measured the token.</p><p>"Small sample" marks a launchpad with fewer than 100 launches in the range; read its numbers as hints. Every share is an exact count up to three days after launch, because every token is watched at least that long.</p></div></details>
  </div>
</section>

<section class="section" aria-labelledby="dir-h">
  <div class="container">
    <div class="section-head"><div><h2 id="dir-h" class="h-row"><?= Display::hi('list', 'gray') ?>Every tracked launchpad</h2><p>Coingecko lists each one as a DEX on Solana. Launches are attributed to the launchpad of the token's first pool.</p></div></div>
    <ul class="list-plain feed" style="max-width:720px">
      <?php
      $all = $board['ranges']['all']['lp'];
      foreach (Launchpads::all() as $id => $lp):
          $n = isset($all[$id]) ? $all[$id]['n'] : 0;
      ?>
      <li>
        <span class="lp-cell grow"><?= Display::lpKey($id) ?><a class="row-link" href="<?= e(am_url('/launchpad/' . $lp['slug'])) ?>"><?= e($lp['name']) ?></a></span>
        <span class="age"><?= $n ? fmt_int($n) . ' launches measured' : 'No launches measured yet' ?></span>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<script type="application/json" id="am-data"><?= json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
