<?php
$ts = strtotime($date . ' 00:00:00 UTC');
$isToday = $date === gmdate('Y-m-d');
$long = gmdate('F j, Y', $ts);
$threadText = implode("\n\n", $thread);
$tb = null;
try {
    $tb = Statements::thread('day', null, $date);
} catch (Throwable $ex) {
    am_log('thread block: ' . $ex->getMessage());
}
$maxH = max(1, max($e['hours']));
$left = max(0, $e['final_on'] - time());
?>
<div class="container">
  <header class="page-head">
    <?= View::render('day_chips', array('days' => $days, 'date' => $date)) ?>
    <nav class="meta-line" aria-label="Other launch days">
      <?php if ($prev): ?><a href="<?= e(am_url('/daily/' . $prev)) ?>" rel="prev">Previous day: <?= e(Pages::dayLabel($prev)) ?></a><?php endif; ?>
      <span>Daily note</span><span class="chip chip-warn">Early read</span>
      <?php if ($next): ?><a href="<?= e(am_url('/daily/' . $next)) ?>" rel="next">Next day: <?= e(Pages::dayLabel($next)) ?></a><?php endif; ?>
    </nav>
    <h1><?= $isToday ? 'Today on Solana launchpads, so far' : (Pages::dayLabel($date) === 'Yesterday' ? 'Yesterday on Solana launchpads' : 'Solana launch day, early read: ' . e($long)) ?></h1>
    <p class="meta-line"><span><?= e(gmdate('l, F j, Y', $ts)) ?> (UTC)</span></p>
    <div class="prose lede">
      <?php foreach ($paragraphs as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
    </div>
    <div class="notice notice-warn early-note">
      <?= Display::icon('clock') ?>
      <div>
        <p><b><?= (int) $e['windows'] ?> of 96</b> fifteen-minute launch windows read so far. Each launch is read about two hours after it happens, so the newest launches appear with a short delay. The final census replaces these numbers <?= $left > 0 ? 'in about ' . e(fmt_dur($left)) : 'soon' ?>.</p>
        <div class="meter" role="progressbar" aria-label="Windows read" aria-valuemin="0" aria-valuemax="96" aria-valuenow="<?= (int) $e['windows'] ?>"><i style="width:<?= round(min(96, $e['windows']) / 96 * 100, 1) ?>%"></i></div>
      </div>
    </div>
  </header>

  <?php
  // Four figures that always exist. The second-hour numbers need launches read about two hours old, which older
  // days (read later, by the backfill) do not have; those days show the busiest hour and top launch instead.
  $topLpId = key($e['lp']);
  $topLp = current($e['lp']);
  $peakH = array_search(max($e['hours']), $e['hours']);
  $figs = array(
      array(fmt_int($e['n']), 'tokens launched' . ($isToday ? ' so far' : '')),
      array(fmt_pct($topLp ? $topLp['n'] / max(1, $e['n']) : 0), 'launched on ' . ($topLpId ? Launchpads::name($topLpId) : 'the top launchpad')),
  );
  if ($e['young'] >= 100) {
      $figs[] = array(fmt_pct($e['second_hour']), 'traded on their launch pool in their second hour');
      $figs[] = array(fmt_pct($e['busy']), 'drew 50 or more different traders');
  } else {
      $figs[] = array(fmt_int($e['hours'][$peakH]), 'launches in the busiest hour, ' . sprintf('%02d:00', $peakH) . ' UTC');
      $figs[] = array($e['top'] ? fmt_usd($e['top'][0]['vol']) : '$0', 'volume of the most traded launch');
  }
  ?>
  <div class="figures four" aria-label="Key numbers">
    <?php foreach ($figs as $f): ?><div><b class="num"><?= e($f[0]) ?></b><span><?= e($f[1]) ?></span></div><?php endforeach; ?>
  </div>
</div>

<section class="section" aria-labelledby="hours-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="hours-h" class="h-row"><?= Display::hi('clock', 'blue') ?>Launches by hour</h2><p>Tokens launched in each UTC hour<?= $isToday ? ' so far' : '' ?>. Hover or tap a bar for the count.</p></div></div>
      <div class="hourbars" role="img" aria-label="Launches by UTC hour">
        <?php foreach ($e['hours'] as $h => $n): ?>
          <div class="hourbar" title="<?= sprintf('%02d:00', $h) ?> UTC: <?= fmt_int($n) ?> launches"><i style="height:<?= $n ? max(2, round($n / $maxH * 100)) : 0 ?>%"></i><span><?= $h % 3 === 0 ? sprintf('%02d', $h) : '' ?></span></div>
        <?php endforeach; ?>
      </div>
      <p class="figure-foot" style="margin-top:8px"><span>Hour of launch, UTC.</span><span><?= Display::attribution() ?></span></p>
    </div>
    <div>
      <?php $hasYoung = $e['young'] >= 100; ?>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('bars', 'blue') ?>By launchpad</h2><p><?= $hasYoung ? 'Launches, share of the day, and the share still trading on the launch pool in their second hour.' : 'Launches and share of the day.' ?></p></div></div>
      <div class="table-wrap"><table class="table">
        <thead><tr><th class="left" scope="col">Launchpad</th><th scope="col">Launches</th><th scope="col">Share</th><?php if ($hasYoung): ?><th scope="col">2nd hour</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($e['lp'] as $id => $s): ?>
            <tr>
              <td class="left"><span class="lp-cell"><?= Display::lpKey($id) ?><a class="row-link" href="<?= e(am_url('/launchpad/' . Launchpads::get($id)['slug'])) ?>"><?= e(Launchpads::name($id)) ?></a></span></td>
              <td><?= fmt_int($s['n']) ?></td>
              <td><?= fmt_pct($s['n'] / max(1, $e['n'])) ?></td>
              <?php if ($hasYoung): ?><td><?= $s['young'] >= 30 ? fmt_pct($s['second'] / $s['young']) : '<span class="muted" title="Fewer than 30 launches read at two hours">' . fmt_int($s['second']) . ' of ' . fmt_int($s['young']) . '</span>' ?></td><?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="top-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="top-h" class="h-row"><?= Display::hi('fire', 'orange') ?>Most traded launches</h2><p>Volume in the 24 hours before each launch was checked. Not a recommendation.</p></div></div>
      <?php if ($e['top']): ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th class="left sticky-col" scope="col">Token</th><th class="left" scope="col">Launchpad</th><th scope="col">Launched</th><th scope="col">Volume</th><th scope="col">Traders</th></tr></thead>
        <tbody>
          <?php foreach ($e['top'] as $t): ?>
            <tr>
              <td class="left sticky-col"><?= Display::tokenCell($t) ?></td>
              <td class="left"><span class="lp-cell"><?= Display::lpKey($t['lp']) ?><?= e(Launchpads::name($t['lp'])) ?></span></td>
              <td><?= e(gmdate('H:i', $t['created'])) ?> UTC</td>
              <td><?= e(fmt_usd($t['vol'])) ?></td>
              <td><?= $t['traders'] !== null ? fmt_int($t['traders']) : 'not listed' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?><p class="muted">No launches read yet.</p><?php endif; ?>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('coin', 'orange') ?>Market right now</h2><p>Live context from Coingecko, read when you opened this page.</p></div></div>
      <div id="market-context" aria-live="polite" aria-busy="true">
        <div class="sk sk-line" style="width:90%"></div><div class="sk sk-line" style="width:75%"></div><div class="sk sk-line" style="width:82%"></div>
        <div class="sk sk-line" style="width:60%;margin-top:20px"></div><div class="sk sk-line" style="width:70%"></div>
      </div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="thread-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="thread-h" class="h-row"><?= Display::hi('share', 'blue') ?>Ready-to-post thread</h2><p>Written from the early read, a new version for every reader: press New thread for another. Each post fits in 280 characters.</p></div></div>
      <?= View::render('thread_block', array('t' => $tb, 'fallback' => $thread)) ?>
      <div class="share-actions" style="margin-top:12px">
        <?php
        $bars = array();
        foreach (array_slice($e['lp'], 0, 5, true) as $lid => $ls) {
            $bars[] = array(Launchpads::name($lid), $ls['n'], Display::lpColor($lid), fmt_int($ls['n']) . ' launches');
        }
        echo Display::shareButton(array(
            'kicker' => 'Early read, ' . Pages::dayLabel($date),
            'title' => $isToday ? 'Today on Solana launchpads, so far' : 'Solana launch day: ' . $long,
            'big' => fmt_int($e['n']),
            'bigLabel' => 'tokens launched' . ($isToday ? ' so far today' : ''),
            'stats' => array_map(function ($f) {
                return array($f[0], $f[1]);
            }, array_slice($figs, 1, 3)),
            'bars' => $bars,
            'file' => 'aftermint-' . $date . '-early',
            'url' => am_abs('/daily/' . $date),
        ));
        ?>
      </div>
    </div>
    <div><?= View::render('day_list', array('days' => $days, 'date' => $date)) ?></div>
  </div>
</section>
