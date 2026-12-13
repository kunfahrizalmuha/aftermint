<?php
// Pick the first range with enough launches of this launchpad to draw a readable curve.
$rk = 'day';
foreach (array('day', 'week', 'all') as $k) {
    $rk = $k;
    if ($payload['ranges'][$k]['lp'] && $payload['ranges'][$k]['lp']['n'] >= 200) {
        break;
    }
}
$payload['default_range'] = $rk;
$cur = $payload['ranges'][$rk];
$row = $cur['lp'];
$fmtFig = function ($k) use ($row) {
    if (!$row) {
        return 'no launches';
    }
    if ($k === 'half_life') {
        return fmt_hl($row);
    }
    if ($k === 'grad_median') {
        return $row['grad_median'] !== null ? fmt_dur($row['grad_median']) : 'none graduated';
    }
    if ($k === 'n') {
        return fmt_int($row['n']);
    }
    if ($k === 'born') {
        return fmt_pct(1 - $row['s1m']);
    }
    return fmt_pct($row[$k]);
};
$labels = array('day' => $payload['ranges']['day']['label'], 'week' => 'Last 7 days', 'all' => 'Whole census');
$cohortDates = array_reverse($dates);
$lastComplete = null;
foreach ($cohortDates as $d) {
    if ($board['daily'][$d]['all']['slices'] >= 90) {
        $lastComplete = $d;
        break;
    }
}
$instant = !empty($lp['instant_grad']);
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><a href="<?= e(am_url('/launchpads')) ?>">All launchpads</a><span>Coingecko DEX id <span class="mono"><?= e($lp['dex']) ?></span></span><?php if ($lp['site']): ?><a href="<?= e($lp['site']) ?>" target="_blank" rel="noopener nofollow"><?= e(preg_replace('#^https?://(www\.)?#', '', rtrim($lp['site'], '/'))) ?></a><?php endif; ?></p>
    <h1><span class="lp-cell"><span class="key key-sq" style="background:<?= Display::lpColor($id) ?>;width:16px;height:16px" aria-hidden="true"></span><?= e($lp['name']) ?></span> token survival</h1>
    <p class="lede"><?php if ($summary && $summary['half_life'] !== null): ?>Across <?= fmt_int($summary['n']) ?> measured launches, half of <?= e($lp['name']) ?> tokens made their last trade within <?= e(fmt_dur($summary['half_life'])) ?> of launch.<?php elseif ($summary): ?><?= fmt_int($summary['n']) ?> <?= e($lp['name']) ?> launches are in the census so far, too few for a stable half-life.<?php else: ?>No <?= e($lp['name']) ?> launches have been measured yet. Each launch is measured three days after it happens.<?php endif; ?></p>
  </header>

  <?php
  $swN = isset($board['sweeps']['lp'][$id]) ? $board['sweeps']['lp'][$id] : 0;
  if ($summary && $swN && $swN / $summary['n'] >= 0.01):
      $lowHl = isset($board['sweeps']['half_life_low']['lp'][$id]) ? $board['sweeps']['half_life_low']['lp'][$id] : null;
      $evs = array();
      foreach ($board['sweeps']['events'] as $ev) {
          if ($ev['lp'] === $id && count($evs) < 3) {
              $evs[] = gmdate('M j, H:i', $ev['ts']) . ' UTC (' . fmt_int($ev['n']) . ' tokens)';
          }
      }
  ?>
    <div class="notice notice-warn" style="margin-bottom:24px;max-width:880px"><?= Display::icon('alert') ?><div>
      <p><b><?= fmt_int($swN) ?> of these tokens (<?= fmt_pct($swN / $summary['n']) ?>) made their last trade in a batch.</b> Hundreds of tokens of different ages traded within the same ten minutes, far above the usual rate, which points to an automated sweep or fee claim. Their real last organic trade came earlier, so the curve below overstates how long they lasted.</p>
      <?php if ($lowHl !== null && $summary['half_life'] !== null): ?><p style="margin-top:8px">The true half-life lies between <?= e(fmt_dur($lowHl)) ?> (if those tokens died at launch) and <?= e(fmt_dur($summary['half_life'])) ?> (as measured).</p><?php endif; ?>
      <?php if ($evs): ?><p class="small" style="margin-top:8px">Largest batches: <?= e(implode(', ', $evs)) ?>.</p><?php endif; ?>
    </div></div>
  <?php endif; ?>
      <?= View::render('range_picker', array('options' => $payload['picker'], 'selected' => $rk)) ?>

  <div class="figures four" style="margin-bottom:32px" aria-label="Key numbers for the selected range">
    <div><b class="num" data-fig="half_life"><?= e($fmtFig('half_life')) ?></b><span>half-life</span></div>
    <div><b class="num" data-fig="n"><?= e($fmtFig('n')) ?></b><span>launches measured</span></div>
    <div><b class="num" data-fig="born"><?= e($fmtFig('born')) ?></b><span>never traded after minute one</span></div>
    <div><b class="num" data-fig="s24h"><?= e($fmtFig('s24h')) ?></b><span>still trading after 24 hours</span></div>
  </div>

  <figure class="figure" aria-labelledby="curve-title">
    <div class="figure-head">
      <div class="figure-title" id="curve-title"><?= e($lp['name']) ?> against all launchpads</div>
      <div class="figure-sub">Share of coins still being traded at each moment after launch. The time axis stretches the first minutes, where most coins stop.</div>
    </div>
    <div class="chart" id="survival-chart" role="img" aria-label="Survival curve of <?= e($lp['name']) ?> tokens compared with all launchpads. The numbers are in the table below.">
      <div class="sk sk-block" aria-hidden="true"></div>
    </div>
    <div class="legend" id="survival-legend"></div>
    <div class="at-risk" id="survival-atrisk"><?= Display::atRisk($cur['series'], $payload['checkpoints']) ?></div>
    <figcaption class="figure-foot">
      <span id="survival-coverage"><?= e($cur['label']) ?> launches, <?= (int) $cur['slices'] ?> of <?= (int) $cur['expected'] ?> fifteen-minute windows measured.</span>
      <span><?= Display::attribution() ?></span>
    </figcaption>
    <?php if ($row): ?>
    <div class="share-actions">
      <?= Display::shareButton(array(
          'kicker' => $lp['name'] . ', ' . $cur['label'],
          'title' => 'Half of ' . $lp['name'] . ' tokens stopped trading within ' . fmt_hl($row) . '.',
          'stats' => array(array(fmt_int($row['n']), 'launches measured'), array(fmt_pct($row['s1h']), 'still trading after 1 h'), array(fmt_pct($row['s24h']), 'still trading after 24 h'), array(fmt_pct($row['grad_rate']), 'graduated')),
          'curves' => $cur['series'],
          'file' => 'aftermint-' . $lp['slug'],
          'url' => am_abs('/launchpad/' . $lp['slug']),
      ), 'Download as image', 'btn btn-ghost btn-sm') ?>
    </div>
    <?php endif; ?>
  </figure>
</div>

<section class="section" aria-labelledby="grad-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="grad-h" class="h-row"><?= Display::hi('rocket', 'purple') ?>Where tokens stood on the curve</h2><p>Bonding curve position when each token was measured, three or more days after launch, from Coingecko launchpad data. A token that climbed and fell back counts at its later position. <span id="range-label"><?= e($cur['label']) ?></span>.</p></div></div>
      <div class="table-wrap"><table class="table">
        <thead><tr><th class="left" scope="col">Stage</th><th scope="col">Tokens</th><th scope="col">Share of launches</th></tr></thead>
        <tbody id="funnel">
          <?php if ($row): foreach (array(array('Launched', $row['n']), array('At 25% or more of the curve', $row['p25']), array('At 50% or more', $row['p50']), array('At 75% or more', $row['p75']), array('Graduated', $row['grad'])) as $s): $share = $row['n'] ? $s[1] / $row['n'] : 0; ?>
            <tr><td class="left"><?= e($s[0]) ?></td><td><?= fmt_int($s[1]) ?></td><td><span class="bar-cell"><i style="width:<?= max(2, round($share * 160)) ?>px;background:var(--text)"></i><?= fmt_pct($share) ?></span></td></tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table></div>
      <dl class="kv" style="margin-top:16px">
        <dt>Median time from launch to graduation</dt><dd data-fig="grad_median"><?= e($fmtFig('grad_median')) ?></dd>
        <dt>Trading when measured, three days or more after launch</dt><dd data-fig="alive_rate"><?= e($fmtFig('alive_rate')) ?></dd>
      </dl>
      <?php $liq = Stats::liquidity($board['ranges']['all']['from'], $board['ranges']['all']['to'], $id); ?>
      <div class="liq-steps" aria-labelledby="liq-h">
        <h3 id="liq-h" class="h-row h-sm"><?= Display::hi('coin', 'green') ?>Real liquidity after launch</h3>
        <p class="small muted">Share of all its launches still trading with at least $1,000 in their pools. Whole census.</p>
        <ol>
          <?php foreach (array(3, 7, 30) as $d): $v = $liq['day' . $d]; ?>
            <li class="<?= $v === null ? 'is-pending' : '' ?>"><span class="liq-day">Day <?= $d ?></span>
              <?php if ($v !== null): ?><b class="num"><?= e(fmt_pct($v)) ?></b><span class="small muted"><?= fmt_int($d === 3 ? $liq['liquid3'] : round($v * $liq['n' . $d])) ?> tokens</span>
              <?php elseif (!isset($liq['first' . $d]) || !$liq['n']): ?><b class="num">no launches</b><span class="small muted">none measured yet</span>
              <?php else: ?><b class="num">pending</b><span class="small muted">first result <?= e(gmdate('M j', $liq['first' . $d])) ?></span><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php if ($instant): ?>
        <p class="notice notice-warn" style="margin-top:16px"><?= Display::icon('info') ?><span>Many Meteora DBC pools are configured to migrate within seconds of launch, so a high graduation share here does not mean demand. The census excludes Meteora DBC from the graduated versus not graduated comparison.</span></p>
      <?php endif; ?>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('clock', 'blue') ?>Best launch hours</h2><p>Share of launches that still traded one hour after launch, by hour of launch (UTC). Grey hours had fewer than 30 launches.</p></div></div>
      <div id="heatmap"><div class="sk sk-block" style="height:120px" aria-hidden="true"></div></div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="trend-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="trend-h" class="h-row"><?= Display::hi('line', 'blue') ?>Half-life by launch day</h2><p>Minutes from launch to last trade for the median token, one point per complete launch day.</p></div></div>
      <div class="chart" id="trend-chart" role="img" aria-label="Half-life of <?= e($lp['name']) ?> tokens by launch day"><div class="sk sk-block" aria-hidden="true"></div></div>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('bars', 'green') ?>Launches per day</h2><p>Tokens launched per complete UTC day.</p></div></div>
      <div class="chart" id="launch-chart" role="img" aria-label="Number of <?= e($lp['name']) ?> launches per day"><div class="sk sk-block" aria-hidden="true"></div></div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="cohort-h" id="cohort">
  <div class="container">
    <div class="section-head">
      <div><h2 id="cohort-h" class="h-row"><?= Display::hi('list', 'gray') ?>Browse every launch</h2><p>Every <?= e($lp['name']) ?> token from one launch day, with its lifespan and status when measured. Open any token for its full check.</p></div>
      <?php if ($lastComplete): ?><a class="btn btn-ghost btn-sm" href="<?= e(am_url('/api/census.csv?date=' . $lastComplete)) ?>" download><?= Display::icon('download') ?>Download the day as CSV</a><?php endif; ?>
    </div>
    <?php if ($cohortDates): ?>
    <form id="cohort-form" class="cohort-filters">
      <div class="field">
        <label class="label" for="cohort-date">Launch day (UTC)</label>
        <select class="input select" id="cohort-date">
          <?php foreach ($cohortDates as $d): ?>
            <option value="<?= e($d) ?>"<?= $d === $lastComplete ? ' selected' : '' ?>><?= e(gmdate('M j, Y', strtotime($d))) ?><?= $board['daily'][$d]['all']['slices'] < 90 ? ' (partial)' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="label" for="cohort-status">Status when measured</label>
        <select class="input select" id="cohort-status">
          <option value="all">All tokens</option>
          <option value="alive">Still trading</option>
          <option value="dead">Dead</option>
          <option value="graduated">Graduated</option>
        </select>
      </div>
    </form>
    <p class="small muted" id="cohort-info" aria-live="polite" style="margin:16px 0 8px">Loading tokens from the census...</p>
    <div class="table-wrap"><table class="table">
      <thead><tr><th class="left sticky-col" scope="col">Token</th><th scope="col">Launched</th><th scope="col">Lifespan</th><th scope="col">24 h volume</th><th class="left" scope="col">Theme</th><th class="left" scope="col">Status</th></tr></thead>
      <tbody id="cohort-out"></tbody>
    </table></div>
    <button class="btn btn-ghost" type="button" id="cohort-more" hidden style="margin-top:16px">Show 50 more</button>
    <?php else: ?>
      <p class="muted">No launch days measured yet.</p>
    <?php endif; ?>
  </div>
</section>

<script type="application/json" id="am-data"><?= json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
