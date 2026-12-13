<?php
$day = $payload['ranges']['day'];
$a = $day['all'];
$cov = $board['coverage'];
$hl = $finding['half_life'];
$hlParts = $hl !== null ? explode(' ', fmt_dur($hl)) : array('over', '3 days');

// One hundred launches by fate, rounded with the largest remainder so the squares add up to exactly 100.
$s72 = $a['s72h'] !== null ? $a['s72h'] : $a['alive_rate'];
$fates = array(
    array('k' => 'f1', 'share' => max(0, 1 - $a['s1m']), 'label' => 'never traded again after their first minute'),
    array('k' => 'f2', 'share' => max(0, $a['s1m'] - $a['s1h']), 'label' => 'stopped within the first hour'),
    array('k' => 'f3', 'share' => max(0, $a['s1h'] - $a['s24h']), 'label' => 'stopped within the first day'),
    array('k' => 'f4', 'share' => max(0, $a['s24h'] - $s72), 'label' => 'stopped on day two or three'),
    array('k' => 'f5', 'share' => max(0, $s72 - $a['meaningful_rate']), 'label' => 'still trading three days later'),
    array('k' => 'f6', 'share' => max(0, $a['meaningful_rate']), 'label' => 'still doing $1,000 a day'),
);
$total = 0;
$floor = array();
foreach ($fates as $i => $f) {
    $raw = $f['share'] * 100;
    $floor[$i] = (int) floor($raw);
    $total += $floor[$i];
    $fates[$i]['rem'] = $raw - $floor[$i];
}
$order = array_keys($fates);
usort($order, function ($x, $y) use ($fates) {
    return $fates[$y]['rem'] < $fates[$x]['rem'] ? -1 : 1;
});
for ($j = 0; $total < 100 && $j < count($order); $j++, $total++) {
    $floor[$order[$j]]++;
}
$early = null;
try {
    $early = Early::day(gmdate('Y-m-d'));
} catch (Throwable $ex) {
    $early = null;
}
?>
<div class="container">
  <section class="hero" aria-labelledby="finding">
    <div class="finding">
      <h1 id="finding"><?= e($finding['h1']) ?></h1>
      <p class="meta-line">
        <span><span class="dot-live" aria-hidden="true"></span><?= fmt_int($cov['tokens']) ?> tokens in the census, each measured at least three days after launch</span>
        <a href="<?= e(am_url('/methodology')) ?>">How it is measured</a>
      </p>
      <div class="hero-figure">
        <span class="value"><?= e($hlParts[0]) ?><small><?= e(isset($hlParts[1]) ? $hlParts[1] : '') ?></small></span>
        <span class="label"><button type="button" class="term" data-term="half-life">Half-life</button>: half of the coins launched <?= e((strpos($finding['label'], ' to ') !== false ? 'from ' : 'on ') . $finding['label']) ?> stopped trading within this time</span>
      </div>
      <div class="figures" aria-label="Key numbers for <?= e($finding['label']) ?>">
        <div><b class="num"><?= fmt_pct(1 - $a['s1m']) ?></b><span>never traded again after minute one</span></div>
        <div><b class="num"><?= fmt_pct($a['s24h']) ?></b><span>were still trading 24 hours after launch</span></div>
        <div><b class="num"><?= fmt_pct($a['meaningful_rate'], 2) ?></b><span>still did $1,000 a day when measured</span></div>
      </div>
      <form class="search-form" action="<?= e(am_url('/check')) ?>" method="get" role="search" aria-label="Check a token or wallet">
        <label class="sr-only" for="home-q">Solana token or wallet address</label>
        <input class="input" id="home-q" name="q" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Paste a Solana token or wallet address" required minlength="32" maxlength="44">
        <button class="btn" type="submit"><span class="spin" aria-hidden="true"></span>Check it</button>
      </form>
    </div>

    <figure class="figure" aria-labelledby="curve-title">
      <div class="figure-head">
        <div class="figure-title" id="curve-title">How many tokens are still trading, by time since launch</div>
        <div class="figure-sub">Share of coins still being traded at each moment after launch. The time axis stretches the first minutes, where most coins stop.</div>
      </div>
      <?= View::render('range_picker', array('options' => $payload['picker'], 'selected' => 'day')) ?>
      <div class="chart" id="survival-chart" role="img" aria-label="Survival curves of Solana launchpad tokens. The same numbers are in the table below the chart.">
        <div class="sk sk-block" aria-hidden="true"></div>
      </div>
      <div class="legend" id="survival-legend"></div>
      <div class="at-risk" id="survival-atrisk"><?= Display::atRisk($day['series'], $payload['checkpoints']) ?></div>
      <figcaption class="figure-foot">
        <span id="survival-coverage"><?= e($day['label']) ?> launches, <?= (int) $day['slices'] ?> of <?= (int) $day['expected'] ?> fifteen-minute windows measured.</span>
        <span><?= Display::attribution() ?></span>
      </figcaption>
      <div class="share-actions">
        <?= Display::shareButton(array(
            'kicker' => 'Solana launchpads, ' . $finding['label'],
            'title' => $finding['h1'],
            'stats' => array(array(fmt_pct(1 - $a['s1m']), 'never traded after minute one'), array(fmt_pct($a['s24h']), 'still trading after 24 h'), array(fmt_pct($a['meaningful_rate'], 2), 'still doing $1,000 a day')),
            'curves' => $day['series'],
            'file' => 'aftermint-' . gmdate('Y-m-d', $day['from']),
            'url' => am_abs('/survival'),
        ), 'Download as image', 'btn btn-ghost btn-sm') ?>
        <button class="btn btn-ghost btn-sm" type="button" data-copy="<?= e($finding['h1'] . ' ' . am_abs('/survival')) ?>" data-copy-msg="Copied, ready to post"><?= Display::icon('copy') ?>Copy the finding</button>
      </div>
    </figure>
  </section>
</div>

<?php
$counts = array();
foreach ($fates as $i => $f) {
    $counts[$f['k']] = $floor[$i];
}
$sample = Stats::fateSample($day['from'], $day['to'], $counts);
?>
<section class="band" aria-labelledby="hundred-h">
  <div class="container hundred">
    <div class="hundred-text">
      <h2 id="hundred-h" class="h-row"><?= Display::hi('grid', 'green') ?>Picture 100 tokens launched on <?= e($finding['label']) ?></h2>
      <p class="lede">Each square is a real token from that day, colored by how long it kept trading. Tap a square to see the token, or tap a row to light up its group.</p>
      <ul class="list-plain fate-list">
        <?php foreach ($fates as $i => $f): ?>
          <li class="<?= $f['k'] ?>">
            <button type="button" class="fate-btn" data-g="<?= $f['k'] ?>" aria-pressed="false" aria-controls="fate-panel">
              <span class="sw" aria-hidden="true"></span>
              <b class="num"><?= $floor[$i] ? $floor[$i] : ($f['share'] > 0 ? '&lt;1' : '0') ?></b>
              <span class="fl"><?= e($f['label']) ?><?= $f['k'] === 'f6' ? ' (' . fmt_pct($f['share'], 2) . ')' : '' ?></span>
              <span class="fate-chev" aria-hidden="true"><?= Display::icon('chevron') ?></span>
            </button>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="fate-panel" id="fate-panel" hidden aria-live="polite"></div>
    </div>
    <div class="waffle-wrap">
      <div class="waffle" id="waffle" role="group" aria-label="100 real tokens: <?= e(implode(', ', array_map(function ($f, $n) {
          return $n . ' ' . $f['label'];
      }, $fates, $floor))) ?>">
        <?php $idx = 0; foreach ($fates as $i => $f): for ($j = 0; $j < $floor[$i]; $j++, $idx++):
            $t = isset($sample[$f['k']][$j]) ? $sample[$f['k']][$j] : null; ?><button type="button" class="wsq <?= $f['k'] ?>" style="--i:<?= $idx ?>" data-g="<?= $f['k'] ?>" data-j="<?= $j ?>" aria-label="<?= e($t ? $t['name'] . ', ' . $f['label'] : $f['label']) ?>"></button><?php endfor; endforeach; ?>
      </div>
      <div class="waffle-pop" id="waffle-pop" role="dialog" aria-label="Token details" hidden></div>
    </div>
  </div>
  <script type="application/json" id="fate-data"><?= json_encode(array('groups' => $sample, 'labels' => array_combine(array_map(function ($f) {
      return $f['k'];
  }, $fates), array_map(function ($f) {
      return $f['label'];
  }, $fates))), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</section>

<section class="how" aria-label="How Aftermint works">
  <div class="container how-row">
    <div><span class="how-icon"><?= Display::icon('rocket') ?></span><b>A token launches</b><span>on Pump.fun, Meteora DBC, Bags or 13 other Solana launchpads. Coingecko lists every new pool.</span></div>
    <div><span class="how-icon"><?= Display::icon('pulse') ?></span><b>We watch its trades</b><span>Coingecko records the time of its last trade on any pool. No trade for 24 hours counts as <button type="button" class="term" data-term="dead">dead</button>.</span></div>
    <div><span class="how-icon"><?= Display::icon('clock') ?></span><b>Three days later, a verdict</b><span>Every launch is measured once it is 72 hours old, then curves like the one above are built from all of them.</span></div>
  </div>
</section>

<section class="section" aria-labelledby="lp-h">
  <div class="container">
    <div class="section-head">
      <div>
        <h2 id="lp-h" class="h-row"><?= Display::hi('bars', 'blue') ?>Launchpads compared</h2>
        <p>Same tokens and range as the chart. Sort any column. A launchpad page has its curve, bonding curve positions and best launch hours.</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="<?= e(am_url('/launchpads')) ?>">Open the league table</a>
    </div>
    <div id="lp-table-wrap"><?= Display::lpTable($day['rows']) ?></div>
    <details class="acc acc-inline"><summary><?= Display::icon('help') ?>Notes on this table</summary><div class="acc-body small muted"><p>* Meteora DBC pools usually migrate within seconds by configuration, so its graduation rate does not signal demand. "Batch trades" marks a launchpad where at least 10% of tokens made their last trade in a batch across hundreds of old tokens; its lifespans are upper bounds (<a href="<?= e(am_url('/methodology')) ?>">why</a>).</p><p>"Small sample" marks a launchpad with fewer than 100 launches in the range; read its numbers as hints. Every share is an exact count up to three days after launch, because every token is watched at least that long.</p></div></details>
  </div>
</section>

<section class="section" aria-labelledby="find-h">
  <div class="container">
    <div class="section-head"><div><h2 id="find-h" class="h-row"><?= Display::hi('bulb', 'orange') ?>What the census shows</h2><p>Written from the last 7 days of launches. Each line is computed, not curated.</p></div></div>
    <?php if ($findings): ?>
    <div class="finding-grid">
      <?php foreach ($findings as $f): $kind = isset($f['kind']) ? $f['kind'] : 'info'; ?>
        <article class="finding-card k-<?= e($kind) ?>">
          <span class="finding-icon" aria-hidden="true"><?= Display::findingIcon($kind) ?></span>
          <h3><?= e($f['title']) ?></h3>
          <p><?= e($f['body']) ?></p>
          <?= isset($f['viz']) ? Display::findingViz($f['viz']) : '' ?>
        </article>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p class="muted">Findings appear once each comparison has at least 200 launches behind it.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section band-soft" aria-labelledby="now-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head">
        <div><h2 id="now-h" class="h-row"><?= Display::hi('pulse', 'green') ?>Launching right now</h2><p>The newest pools on tracked launchpads, each with the census odds of still trading tomorrow.</p></div>
        <a class="btn btn-ghost btn-sm" href="<?= e(am_url('/live')) ?>">Open the live board</a>
      </div>
      <ol class="live-list live-list-compact" id="live-feed" aria-live="polite" aria-busy="true">
        <?php for ($i = 0; $i < 5; $i++): ?><li class="live-card is-skeleton" aria-hidden="true"><span class="sk" style="width:40px;height:40px;border-radius:50%"></span><span class="grow"><span class="sk sk-line" style="width:60%"></span><span class="sk sk-line" style="width:35%"></span></span></li><?php endfor; ?>
      </ol>
      <p class="tiny muted" style="margin-top:8px" id="live-meta">Loading the newest launches from Coingecko...</p>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('calendar', 'blue') ?>Today so far</h2><p>The early read of today's launches. The full note updates through the day.</p></div></div>
      <?php if ($early && $early['n']): ?>
        <div class="panel today-panel">
          <div class="figures figures-two">
            <div><b class="num"><?= fmt_int($early['n']) ?></b><span>tokens launched today so far</span></div>
            <?php if ($early['young'] >= 100): ?>
              <div><b class="num"><?= fmt_pct($early['second_hour']) ?></b><span>traded on their launch pool in their second hour</span></div>
            <?php else: $tl = current($early['lp']); ?>
              <div><b class="num"><?= fmt_pct($tl ? $tl['n'] / max(1, $early['n']) : 0) ?></b><span>launched on <?= e(Launchpads::name(key($early['lp']))) ?></span></div>
            <?php endif; ?>
          </div>
          <?php $top = array_slice($early['lp'], 0, 3, true); ?>
          <ul class="list-plain today-lps">
            <?php foreach ($top as $id => $s): ?>
              <li><span class="lp-cell"><?= Display::lpKey($id) ?><?= e(Launchpads::name($id)) ?></span><span class="bar-cell"><i style="width:<?= max(2, round($s['n'] / max(1, $early['n']) * 140)) ?>px;background:<?= Display::lpColor($id) ?>"></i><?= fmt_int($s['n']) ?></span></li>
            <?php endforeach; ?>
          </ul>
          <a class="btn btn-sm" href="<?= e(am_url('/daily/' . gmdate('Y-m-d'))) ?>">Read today's note</a>
        </div>
      <?php else: ?>
        <div class="panel today-panel"><p class="muted">Today's first launches are read about two hours after they happen.</p><a class="btn btn-ghost btn-sm" href="<?= e(am_url('/daily')) ?>">Latest daily note</a></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php $surv = $board['ranges']['day']['survivors']; ?>
<section class="section" aria-labelledby="surv-h">
  <div class="container">
    <div class="section-head">
      <div><h2 id="surv-h" class="h-row"><?= Display::hi('trophy', 'green') ?>Still standing from <?= e($finding['label']) ?></h2><p>Tokens from that launch day that still traded in the 24 hours before they were measured, ranked by 24 hour volume at measurement. Not a recommendation.</p></div>
      <a class="btn btn-ghost btn-sm" href="<?= e(am_url('/daily')) ?>">Read the daily note</a>
    </div>
    <?php if ($surv): ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th class="left sticky-col" scope="col">Token</th><th class="left" scope="col">Launchpad</th><th scope="col">Launched</th><th scope="col">Last trade</th><th scope="col">24 h volume</th><th scope="col">FDV</th><th class="left" scope="col">Status when measured</th></tr></thead>
      <tbody>
      <?php foreach ($surv as $t): ?>
        <tr>
          <td class="left sticky-col"><?= Display::tokenCell($t) ?></td>
          <td class="left"><span class="lp-cell"><?= Display::lpKey($t['lp']) ?><?= e(Launchpads::name($t['lp'])) ?></span></td>
          <td><?= e(gmdate('M j, H:i', $t['created'])) ?></td>
          <td><?= e(fmt_dur($t['last_trade'] - $t['created'])) ?> after launch</td>
          <td><?= e(fmt_usd($t['vol24'])) ?></td>
          <td><?= e(fmt_usd($t['fdv'])) ?></td>
          <td class="left"><?= Display::statusChip(true, $t['graduated']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php else: ?>
      <p class="muted">No token from this launch day was still trading when measured.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section band-soft" aria-labelledby="faq-h">
  <div class="container grid-7-5">
    <div>
      <h2 id="faq-h" class="h-row"><?= Display::hi('help', 'blue') ?>Questions people ask</h2>
      <div class="faq" style="margin-top:16px">
        <details class="acc" open><summary><?= Display::icon('clock') ?>What is a half-life?</summary><div class="acc-body"><p>The time from launch until half of the tokens have made their last trade. It is the median lifespan: if the half-life is 2 minutes, half of all launches never traded again after their second minute.</p></div></details>
        <details class="acc"><summary><?= Display::icon('calendar') ?>Why wait three days before judging a token?</summary><div class="acc-body"><p>A token is only dead after a full day without trades, and a day later it can still surprise. Three days gives every launch the same fair chance, so the curves compare like with like. Newer days show an early read in the meantime.</p></div></details>
        <details class="acc"><summary><?= Display::icon('help') ?>What does "early" mean on the date chips?</summary><div class="acc-body"><p>Days younger than three days are not in the final census yet. Their early read looks at every launch about two hours after it happened. The full curve replaces it three days after the day ends.</p></div></details>
        <details class="acc"><summary><?= Display::icon('layers') ?>Where does the data come from?</summary><div class="acc-body"><p>Coingecko's onchain data for Solana: every launchpad pool by creation minute, and each token's last trade, bonding curve and graduation. The wallet check also reads token accounts straight from Solana. The <a href="<?= e(am_url('/methodology')) ?>">methodology</a> has every detail.</p></div></details>
        <details class="acc"><summary><?= Display::icon('shield') ?>Is this financial advice?</summary><div class="acc-body"><p>No. Aftermint reports what happened to tokens like a given one. Odds are base rates from the census, not predictions for any single token.</p></div></details>
        <details class="acc"><summary><?= Display::icon('terminal') ?>Can I use the data?</summary><div class="acc-body"><p>Yes, for free: a JSON API, a CSV per launch day, live embed cards and an MCP server for AI tools. Start at the <a href="<?= e(am_url('/docs')) ?>">docs</a>.</p></div></details>
      </div>
    </div>
    <div class="ask-cta panel">
      <span class="h-ic tone-green" aria-hidden="true"><?= Display::icon('chat') ?></span>
      <h3>Still curious?</h3>
      <p class="muted">Ask the assistant in plain words. It answers from the census and live Coingecko data.</p>
      <div class="ask-cta-q">
        <button type="button" class="chip chip-plain" data-ask="Which launchpad lasts longest?">Which launchpad lasts longest?</button>
        <button type="button" class="chip chip-plain" data-ask="What happened today?">What happened today?</button>
        <button type="button" class="chip chip-plain" data-ask="Odds for a 10 min old Pump.fun token">Odds for a 10 min old Pump.fun token</button>
      </div>
    </div>
  </div>
</section>

<section class="section" aria-label="Tools">
  <div class="container tool-cards">
    <a href="<?= e(am_url('/token')) ?>"><span class="how-icon"><?= Display::icon('search') ?></span><b>Check a token</b><span>Is it still trading, how long has it lasted, and what are its odds of lasting another day?</span></a>
    <a href="<?= e(am_url('/wallet')) ?>"><span class="how-icon"><?= Display::icon('wallet') ?></span><b>Check your wallet</b><span>Connect Phantom, Solflare or Backpack and see how many of your picks are still alive.</span></a>
    <a href="<?= e(am_url('/live')) ?>"><span class="how-icon"><?= Display::icon('pulse') ?></span><b>Watch the live board</b><span>New launches, tokens close to graduating and fresh graduates, with census odds on each.</span></a>
    <a href="<?= e(am_url('/docs')) ?>"><span class="how-icon"><?= Display::icon('terminal') ?></span><b>API and MCP server</b><span>Free JSON, CSV and an MCP server for Claude, Cursor and any agent.</span></a>
  </div>
</section>

<script type="application/json" id="am-data"><?= json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
