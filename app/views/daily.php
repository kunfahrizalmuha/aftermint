<?php
$a = $day['all'];
$ts = strtotime($date . ' 00:00:00 UTC');
$long = gmdate('F j, Y', $ts);
$rows = array();
foreach ($day['lp'] as $lid => $s) {
    $rows[] = Pages::lpRow($lid, $s);
}
$surv = Stats::survivors($ts, $ts + 86400, 8);
$partial = $a['slices'] < 90;
$threadText = implode("\n\n", $thread);
$tb = null;
try {
    $tb = Statements::thread('day', null, $date);
} catch (Throwable $ex) {
    am_log('thread block: ' . $ex->getMessage());
}
$checks = array(array('1 minute', 's1m'), array('5 minutes', 's5m'), array('1 hour', 's1h'), array('24 hours', 's24h'), array('3 days', 's72h'));
?>
<div class="container">
  <header class="page-head">
    <?= View::render('day_chips', array('days' => $days, 'date' => $date)) ?>
    <nav class="meta-line" aria-label="Other launch days">
      <?php if ($prev): ?><a href="<?= e(am_url('/daily/' . $prev)) ?>" rel="prev">Previous day: <?= e(gmdate('M j', strtotime($prev))) ?></a><?php endif; ?>
      <span>Daily note</span><span class="chip chip-plain">Final census</span>
      <?php if ($next): ?><a href="<?= e(am_url('/daily/' . $next)) ?>" rel="next">Next day: <?= e(gmdate('M j', strtotime($next))) ?></a><?php endif; ?>
    </nav>
    <h1>Solana launch day: <?= e($long) ?></h1>
    <div class="prose lede">
      <?php foreach ($paragraphs as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
    </div>
    <?php if ($partial): ?>
      <p class="notice notice-warn"><?= Display::icon('info') ?><span>This day is partly measured: <?= (int) $a['slices'] ?> of 96 fifteen-minute launch windows are in the census so far. Numbers will settle once every window is at least three days old.</span></p>
    <?php endif; ?>
  </header>

  <div class="figures four" aria-label="Key numbers for <?= e($long) ?>">
    <div><b class="num"><?= fmt_int($a['n']) ?></b><span>tokens launched</span></div>
    <div><b class="num"><?= e(fmt_hl($a)) ?></b><span>half-life</span></div>
    <div><b class="num"><?= fmt_pct($a['s1h']) ?></b><span>still trading after one hour</span></div>
    <div><b class="num"><?= fmt_int($a['meaningful']) ?></b><span>still doing $1,000 a day when measured</span></div>
  </div>
</div>

<section class="section" aria-labelledby="checks-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="checks-h" class="h-row"><?= Display::hi('pulse', 'green') ?>How many were still trading</h2><p>Share of the day's launches with at least one trade after each point in time.</p></div></div>
      <div class="table-wrap"><table class="table">
        <thead><tr><th class="left" scope="col">Time after launch</th><th scope="col">Still trading</th></tr></thead>
        <tbody>
          <?php foreach ($checks as $c): $v = $a[$c[1]]; ?>
            <tr><td class="left"><?= e($c[0]) ?></td><td><span class="bar-cell"><i style="width:<?= $v === null ? 2 : max(2, round($v * 220)) ?>px;background:var(--text)"></i><?= fmt_pct($v) ?></span></td></tr>
          <?php endforeach; ?>
          <tr><td class="left">Graduated from the bonding curve</td><td><span class="bar-cell"><i style="width:<?= $a['grad_rate'] === null ? 2 : max(2, round($a['grad_rate'] * 220)) ?>px;background:var(--grad)"></i><?= fmt_pct($a['grad_rate']) ?></span></td></tr>
        </tbody>
      </table></div>
      <p class="figure-foot" style="margin-top:8px"><span>Launches measured three days or more after launch.</span><span><?= Display::attribution() ?></span></p>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('coin', 'orange') ?>Market right now</h2><p>Live context from Coingecko, read when you opened this page. It describes today, not the launch day.</p></div></div>
      <div id="market-context" aria-live="polite" aria-busy="true">
        <div class="sk sk-line" style="width:90%"></div><div class="sk sk-line" style="width:75%"></div><div class="sk sk-line" style="width:82%"></div>
        <div class="sk sk-line" style="width:60%;margin-top:20px"></div><div class="sk sk-line" style="width:70%"></div>
      </div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="lp-h">
  <div class="container">
    <div class="section-head">
      <div><h2 id="lp-h" class="h-row"><?= Display::hi('bars', 'blue') ?>By launchpad</h2><p>Every tracked launchpad with a launch on <?= e(gmdate('F j', $ts)) ?>. Tap a column to sort.</p></div>
      <a class="btn btn-ghost btn-sm" href="<?= e(am_url('/api/census.csv?date=' . $date)) ?>" download><?= Display::icon('download') ?>Download all <?= fmt_int($a['n']) ?> tokens as CSV</a>
    </div>
    <?= Display::lpTable($rows) ?>
    <details class="acc acc-inline"><summary><?= Display::icon('help') ?>Notes on this table</summary><div class="acc-body small muted"><p>* Meteora DBC pools usually migrate within seconds by configuration, so its graduation rate does not signal demand. "Batch trades" marks a launchpad where at least 10% of tokens made their last trade in a batch across hundreds of old tokens; its lifespans are upper bounds (<a href="<?= e(am_url('/methodology')) ?>">why</a>).</p><p>"Small sample" marks a launchpad with fewer than 100 launches in the range; read its numbers as hints. Every share is an exact count up to three days after launch, because every token is watched at least that long.</p></div></details>
  </div>
</section>

<section class="section" aria-labelledby="surv-h">
  <div class="container">
    <div class="section-head"><div><h2 id="surv-h" class="h-row"><?= Display::hi('trophy', 'green') ?>Still standing</h2><p>Tokens from this day that still traded in the 24 hours before they were measured, by 24 hour volume at measurement. Not a recommendation.</p></div></div>
    <?php if ($surv): ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th class="left sticky-col" scope="col">Token</th><th class="left" scope="col">Launchpad</th><th scope="col">Launched</th><th scope="col">24 h volume</th><th scope="col">FDV</th></tr></thead>
      <tbody>
      <?php foreach ($surv as $t): ?>
        <tr>
          <td class="left sticky-col"><?= Display::tokenCell($t) ?></td>
          <td class="left"><span class="lp-cell"><?= Display::lpKey($t['lp']) ?><?= e(Launchpads::name($t['lp'])) ?></span></td>
          <td><?= e(gmdate('H:i', $t['created'])) ?> UTC</td>
          <td><?= e(fmt_usd($t['vol24'])) ?></td>
          <td><?= e(fmt_usd($t['fdv'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php else: ?>
      <p class="muted">No token from this day was still trading when measured.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section" aria-labelledby="thread-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="thread-h" class="h-row"><?= Display::hi('share', 'blue') ?>Ready-to-post thread</h2><p>Written from the numbers above, a new version for every reader: press New thread for another. Each post fits in 280 characters.</p></div></div>
      <?= View::render('thread_block', array('t' => $tb, 'fallback' => $thread)) ?>
      <div class="share-actions" style="margin-top:12px">
        <?php
        $bars = array();
        foreach (array_slice($day['lp'], 0, 5, true) as $lid => $ls) {
            $bars[] = array(Launchpads::name($lid), $ls['n'], Display::lpColor($lid), fmt_int($ls['n']) . ' launches');
        }
        echo Display::shareButton(array(
            'kicker' => 'Daily note',
            'title' => 'Solana launch day: ' . $long,
            'big' => fmt_int($a['n']),
            'bigLabel' => 'tokens launched, half gone within ' . fmt_hl($a),
            'stats' => array(array(fmt_pct(1 - $a['s1m']), 'dead after minute one'), array(fmt_pct($a['s1h']), 'trading after 1 h'), array(fmt_pct($a['s24h']), 'trading after 24 h'), array(fmt_int($a['meaningful']), 'doing $1,000 a day')),
            'bars' => $bars,
            'file' => 'aftermint-' . $date,
            'url' => am_abs('/daily/' . $date),
        ));
        ?>
      </div>
    </div>
    <div>
      <?= View::render('day_list', array('days' => $days, 'date' => $date)) ?>
    </div>
  </div>
</section>

<script type="application/json" id="am-data"><?= json_encode(array('rows' => $rows), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
