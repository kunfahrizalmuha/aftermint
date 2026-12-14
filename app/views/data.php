<?php
// Data catalog: $board, $days (dayList), $rows (datasets with last update), $tools (MCP tool count).
$cov = $board && empty($board['empty']) ? $board['coverage'] : null;
$every = function ($s) {
    if ($s < 60) {
        return 'every ' . $s . ' seconds';
    }
    if ($s < 3600) {
        return 'every ' . round($s / 60) . ' minutes';
    }
    $h = round($s / 3600);
    return $h == 1 ? 'every hour' : 'every ' . $h . ' hours';
};
$now = time();
$fresh = 0;
foreach ($rows as $r) {
    if ($r['at'] && $now - $r['at'] <= $r['every'] * 2 + 300) {
        $fresh++;
    }
}
$final = array();
$early = array();
foreach (array_reverse($days, true) as $d => $info) {
    if ($info['status'] === 'final') {
        $final[$d] = $info;
    } else {
        $early[$d] = $info;
    }
}
$base = rtrim(am_abs('/'), '/');
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('layers') ?>Data</span><span>Free to use with credit, no key, no account</span></p>
    <h1>The data behind every number</h1>
    <p class="lede">Every number on Aftermint comes from the Coingecko API. Here is each dataset: what it holds, the Coingecko endpoints it reads, how often it refreshes and when it last did. Take any of it with you as JSON, as CSV or through the MCP server.</p>
  </header>
  <div class="figures four" style="margin-bottom:8px">
    <div><b class="num"><?= $cov ? fmt_int($cov['tokens']) : 'pending' ?></b><span>launchpad tokens measured since <?= e(gmdate('M j', Census::start())) ?></span></div>
    <div><b class="num"><?= $cov ? fmt_int($cov['calls']) : 'pending' ?></b><span>Coingecko calls made by the census alone</span></div>
    <div><b class="num"><?= count($rows) ?></b><span>datasets, <?= $fresh ?> refreshed on schedule right now</span></div>
    <div><b class="num"><?= (int) $tools ?></b><span>MCP tools, plus a JSON API and CSV files</span></div>
  </div>
</div>

<section class="section" aria-labelledby="dc-h">
  <div class="container">
    <div class="section-head"><div><h2 id="dc-h" class="h-row"><?= Display::hi('layers', 'blue') ?>Every dataset</h2><p>Last updated is read from each dataset as you load this page. A dataset past its schedule is rebuilt on the next visit to its page.</p></div></div>
    <ul class="dc-list">
      <?php foreach ($rows as $r): $age = $r['at'] ? $now - $r['at'] : null; $ok = $age !== null && $age <= $r['every'] * 2 + 300; ?>
        <li class="dc-item">
          <div class="dc-main">
            <h3><a href="<?= e(am_url($r['page'])) ?>"><?= e($r['name']) ?></a></h3>
            <p><?= e($r['what']) ?></p>
            <?php if ($r['endpoints']): ?>
              <p class="dc-eps"><?php foreach ($r['endpoints'] as $ep): ?><code><?= e($ep) ?></code><?php endforeach; ?></p>
            <?php else: ?>
              <p class="dc-eps"><span class="muted small">No extra calls: written from the datasets above.</span></p>
            <?php endif; ?>
          </div>
          <dl class="dc-facts">
            <div><dt>Refreshes</dt><dd><?= e($every($r['every'])) ?></dd></div>
            <div><dt>Last updated</dt><dd><span class="dc-dot <?= $ok ? 'is-ok' : 'is-due' ?>" aria-hidden="true"></span><?= $r['at'] ? e(fmt_ago($r['at'])) : 'not built yet' ?><?= $age !== null && !$ok ? ' <small>(due)</small>' : '' ?></dd></div>
          </dl>
          <p class="dc-links"><a class="btn btn-ghost btn-sm" href="<?= e(am_url($r['page'])) ?>">Page</a><a class="btn btn-ghost btn-sm" href="<?= e(am_url($r['api'])) ?>" rel="nofollow">JSON</a></p>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="band" aria-labelledby="csv">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="csv" class="h-row"><?= Display::hi('download', 'green') ?>CSV: every census token, one file per launch day</h2><p>One row per token with its launchpad, launch and last trade time, lifespan, graduation, volume and FDV (fully diluted value) when measured. A day gets its file once its tokens are three days old.</p></div></div>
      <?php if ($final): ?>
        <ul class="dc-days">
          <?php foreach ($final as $d => $info): ?>
            <li><b><?= e(gmdate('F j, Y', strtotime($d . ' UTC'))) ?></b><span><?= fmt_int($info['n']) ?> tokens</span><a class="btn btn-sm" href="<?= e(am_url('/api/census.csv?date=' . $d)) ?>" rel="nofollow" download><?= Display::icon('download') ?>CSV</a><a class="btn btn-ghost btn-sm" href="<?= e(am_url('/daily/' . $d)) ?>">Note</a></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="empty-note">The first CSV lands when the first launch day is three days old.</p>
      <?php endif; ?>
      <?php if ($early): ?>
        <p class="small muted" style="margin-top:14px">Still being measured: <?php $parts = array(); foreach ($early as $d => $info) { $parts[] = '<a href="' . e(am_url('/daily/' . $d)) . '">' . e(gmdate('M j', strtotime($d . ' UTC'))) . '</a> (' . fmt_int($info['n']) . ' launches in the early read, file on ' . e(gmdate('M j', strtotime($d . ' UTC') + 4 * 86400)) . ')'; } echo implode(', ', $parts); ?>.</p>
      <?php endif; ?>
    </div>
    <aside class="note-card prose" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('book', 'purple') ?>Columns</h2>
      <p class="small"><code>token_address</code>, <code>launchpad</code>, <code>launch_pool</code>, <code>name</code>, <code>symbol</code>, <code>launched_at_utc</code>, <code>last_trade_at_utc</code>, <code>lifespan_seconds</code>, <code>status_when_measured</code>, <code>measured_at_utc</code>, <code>graduated</code>, <code>graduated_at_utc</code>, <code>volume_24h_usd_when_measured</code>, <code>fdv_usd_when_measured</code>, <code>theme_tag</code>, <code>last_trade_in_batch</code>, <code>source</code>, <code>liquidity_usd_at_day3</code>.</p>
      <p class="small"><a href="<?= e(am_url('/methodology')) ?>">How each column is measured</a>.</p>
    </aside>
  </div>
</section>

<section class="section" aria-labelledby="ways-h">
  <div class="container">
    <div class="section-head"><div><h2 id="ways-h" class="h-row"><?= Display::hi('terminal', 'purple') ?>Three ways to take it with you</h2></div></div>
    <div class="grid-3 dc-ways">
      <div class="note-card">
        <h3>JSON API</h3>
        <p class="small muted">Every dataset above at its JSON link, CORS open, no key.</p>
        <div class="codeblock"><pre class="code">curl <?= e($base) ?>/api/season
curl "<?= e($base) ?>/api/thread?topic=launches"</pre></div>
        <p><a href="<?= e(am_url('/docs')) ?>">All endpoints</a> &middot; <a href="<?= e(am_url('/openapi.json')) ?>">OpenAPI</a></p>
      </div>
      <div class="note-card">
        <h3>MCP server</h3>
        <p class="small muted"><?= (int) $tools ?> tools for Claude, Cursor and any agent that speaks the Model Context Protocol.</p>
        <div class="codeblock"><pre class="code">claude mcp add --transport http aftermint <?= e(am_abs('/mcp')) ?></pre></div>
        <p><a href="<?= e(am_url('/docs#mcp')) ?>">Tool list</a></p>
      </div>
      <div class="note-card">
        <h3>Feeds and files</h3>
        <p class="small muted">The weekly report, the recap and every daily note as RSS, the weekly as Markdown, and the CSV files above.</p>
        <div class="codeblock"><pre class="code"><?= e($base) ?>/feed.xml
<?= e($base) ?>/weekly.md</pre></div>
        <p><a href="<?= e(am_url('/feed.xml')) ?>">RSS</a> &middot; <a href="<?= e(am_url('/weekly.md')) ?>">Markdown</a></p>
      </div>
    </div>
    <p class="small muted" style="margin-top:18px">Please credit "Data provided by Coingecko, analysis by Aftermint". Numbers are for research, not financial advice.</p>
  </div>
</section>
