<?php
$d = $data;
$minus = "\u{2212}";
$sgn = function ($pct) use ($minus) {
    if ($pct === null) {
        return 'flat';
    }
    $v = round($pct);
    return ($v > 0 ? '+' : ($v < 0 ? $minus : '')) . abs($v) . '%';
};
$tone = function ($pct) {
    return $pct === null || abs($pct) < 0.5 ? '' : ($pct > 0 ? 'is-up' : 'is-down');
};
$cg = function ($id) {
    return am_url('/coin/' . rawurlencode($id));
};
$thread = $d['thread'];
$threadText = implode("\n\n", $thread);
$tb = null;
try {
    $tb = Statements::thread('market');
} catch (Exception $ex) {
    am_log('thread block: ' . $ex->getMessage());
}
$long = gmdate('l, F j, Y', $d['updated']);
$age = time() - $d['updated'];
$video = $d;
unset($video['thread']);
$video['host'] = preg_replace('#^https?://#', '', rtrim(am_abs('/recap'), '/'));
$video['date_label'] = gmdate('F j, Y', $d['updated']);
$maxVol = 1;
foreach ($d['volume']['leaders'] as $c) {
    $maxVol = max($maxVol, $c['vol']);
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('play') ?>Markets</span><span><?= e($long) ?></span><span>Updated <?= $age < 90 ? 'just now' : round($age / 60) . ' min ago' ?></span></p>
    <h1 class="h-row"><?= Display::hi('play', 'purple') ?>Solana today in 60 seconds</h1>
    <p class="lede">A daily recap you can watch, download and post: SOL, the biggest Solana movers, where the volume went, today's launches and graduations, and the treasury companies. Written by the code from Coingecko data read in the last ten minutes.</p>
  </header>

  <section class="recap-player" aria-labelledby="vid-h">
    <h2 id="vid-h" class="sr-only">Video recap</h2>
    <div class="recap-stage is-loading" data-recap-stage>
      <canvas width="1280" height="720" data-recap-canvas aria-label="Animated recap of the Solana market today, 60 seconds" role="img"></canvas>
      <button class="recap-big-play" type="button" data-recap-play aria-label="Play the recap"><?= Display::icon('play') ?></button>
    </div>
    <div class="recap-controls">
      <button class="btn" type="button" data-recap-toggle><?= Display::icon('play') ?><span>Play</span></button>
      <button class="btn btn-ghost" type="button" data-recap-restart><?= Display::icon('clock') ?>Restart</button>
      <button class="btn btn-ghost" type="button" data-recap-record><?= Display::icon('download') ?><span>Download video</span></button>
      <span class="recap-time" data-recap-time aria-live="off">0:00 / 1:00</span>
    </div>
    <ol class="recap-chapters" data-recap-chapters aria-label="Chapters"></ol>
    <p class="small muted" data-recap-note>The video is drawn in your browser from the numbers on this page. Download records it in real time, so keep this tab open for the minute it takes.</p>
  </section>
</div>

<section class="section" aria-labelledby="mv-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="mv-h" class="h-row"><?= Display::hi('rocket', 'green') ?>Biggest movers, 24 hours</h2><p>Solana tokens with at least $5M market cap and $250K daily volume. SOL, stablecoins and staking tokens left out.</p></div></div>
      <div class="grid-2 movers-grid">
        <div>
          <h3 class="h-sm">Up</h3>
          <ol class="mover-list">
            <?php if (!$d['gainers']): ?><li class="muted">No token in this group is up today.</li><?php endif; ?>
            <?php foreach ($d['gainers'] as $t): ?>
              <li><a class="tok-cell" href="<?= e($cg($t['id'])) ?>"><?= Display::avatar($t, 28) ?><span><b><?= e($t['symbol']) ?></b><small><?= e(fmt_usd($t['mcap'])) ?></small></span></a><span class="mv is-up"><?= e($sgn($t['ch24'])) ?></span></li>
            <?php endforeach; ?>
          </ol>
        </div>
        <div>
          <h3 class="h-sm">Down</h3>
          <ol class="mover-list">
            <?php if (!$d['losers']): ?><li class="muted">No token in this group is down today.</li><?php endif; ?>
            <?php foreach ($d['losers'] as $t): ?>
              <li><a class="tok-cell" href="<?= e($cg($t['id'])) ?>"><?= Display::avatar($t, 28) ?><span><b><?= e($t['symbol']) ?></b><small><?= e(fmt_usd($t['mcap'])) ?></small></span></a><span class="mv is-down"><?= e($sgn($t['ch24'])) ?></span></li>
            <?php endforeach; ?>
          </ol>
        </div>
      </div>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('bars', 'blue') ?>Where the volume went</h2><p><?= e(fmt_usd($d['volume']['total'])) ?> traded in the last day across <?= fmt_int($d['volume']['coins']) ?> Solana tokens. The five busiest:</p></div></div>
      <ol class="vol-vs">
        <?php foreach ($d['volume']['leaders'] as $c): ?>
          <li>
            <a class="tok-cell" href="<?= e($cg($c['id'])) ?>"><?= Display::avatar($c, 24) ?><span><b><?= e($c['symbol']) ?></b></span></a>
            <span class="vv-bars"><i class="vv-vol" style="width:<?= round($c['vol'] / $maxVol * 100, 1) ?>%;background:var(--s1)"></i></span>
            <span class="vv-num"><?= e(fmt_usd($c['vol'])) ?><small class="<?= $tone($c['ch24']) ?>"><?= e($sgn($c['ch24'])) ?></small></span>
          </li>
        <?php endforeach; ?>
      </ol>
      <?php if ($d['sol']): ?>
        <p class="small muted" style="margin-top:12px">SOL itself: <?= e(fmt_usd($d['sol']['price'])) ?>, <?= e($sgn($d['sol']['ch24'])) ?> on the day<?= isset($d['sol']['vol24']) ? ', ' . e(fmt_usd($d['sol']['vol24'])) . ' traded' : '' ?>.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="new-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="new-h" class="h-row"><?= Display::hi('pulse', 'orange') ?>New launches today</h2><p>From the early read: every launchpad token is looked at about two hours after it launches.</p></div></div>
      <?php if ($d['launches']): $l = $d['launches']; ?>
        <div class="figures figures-two">
          <div><b class="num"><?= fmt_int($l['n']) ?></b><span>tokens launched in the first <?= e(fmt_dur_whole($l['hours'] * 3600)) ?> of today (UTC)</span></div>
          <div><b class="num"><?= e(fmt_pct($l['second_hour'])) ?></b><span>still traded in their second hour</span></div>
        </div>
        <p class="small" style="margin-top:12px">About <?= fmt_int(round($l['per_hour'])) ?> launches an hour<?= $l['yesterday_per_hour'] ? ', against ' . fmt_int(round($l['yesterday_per_hour'])) . ' an hour yesterday' : '' ?>.<?php if ($l['top']): ?> Busiest new launch: <a href="<?= e(am_url('/token/' . $l['top']['address'])) ?>"><?= e($l['top']['name']) ?></a> with <?= e(fmt_usd($l['top']['vol'])) ?> traded by <?= fmt_int($l['top']['traders']) ?> wallets.<?php endif; ?></p>
        <p class="small" style="margin-top:8px"><a href="<?= e(am_url('/daily')) ?>">Today's full daily note</a> &middot; <a href="<?= e(am_url('/live')) ?>">Live board</a></p>
      <?php else: ?>
        <p class="muted">The early read for today has not run yet. It reads each fifteen-minute window about two hours after it closes.</p>
      <?php endif; ?>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('trophy', 'purple') ?>Fresh graduations</h2><p>Tokens that left their bonding curve: the full count of the last complete day, and the newest ones now.</p></div></div>
      <?php if ($d['graduations']): $g0 = $d['graduations']; ?>
        <?php if ($g0['n'] !== null): ?><p class="big-line"><b class="num"><?= fmt_int($g0['n']) ?></b> tokens graduated on <?= e(gmdate('F j', strtotime($g0['day'] . ' UTC'))) ?>, the last full census day: <?= e(fmt_pct($g0['rate'])) ?> of <?= fmt_int($g0['launches']) ?> launches.</p><?php endif; ?>
        <p class="small muted" style="margin:0 0 10px">The newest graduates<?= $g0['window_h'] ? ' of the last ' . (int) $g0['window_h'] . ' hours' : '' ?> still holding $500+ of liquidity, busiest first:</p>
        <ol class="mover-list">
          <?php foreach ($d['graduations']['top'] as $g): ?>
            <li><a class="tok-cell" href="<?= e(am_url('/token/' . $g['address'])) ?>"><?= Display::avatar($g, 28) ?><span><b><?= e($g['name']) ?></b><small><?= e($g['dest'] ?: 'graduated') ?> &middot; FDV <?= e(fmt_usd($g['fdv'])) ?></small></span></a><span class="mv"><?= e(fmt_usd($g['vol24'])) ?></span></li>
          <?php endforeach; ?>
        </ol>
      <?php else: ?>
        <p class="muted">The live board is refreshing. Try again in a minute.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="ctx-h">
  <div class="container grid-2">
    <div>
      <div class="section-head"><div><h2 id="ctx-h" class="h-row"><?= Display::hi('layers', 'blue') ?>Sectors over the day</h2><p>Market cap change of each Solana sector. <a href="<?= e(am_url('/sectors')) ?>">Full sector rotation</a>.</p></div></div>
      <?php if ($d['sectors']):
          $mx = 0.0001;
          foreach ($d['sectors'] as $s) {
              $mx = max($mx, abs($s['ret24']));
          } ?>
        <ol class="div-bars">
          <?php foreach ($d['sectors'] as $s): $w = round(abs($s['ret24']) / $mx * 50, 2); ?>
            <li>
              <span class="db-name"><span class="key key-sq" style="background:<?= $s['color'] ?>"></span><?= e($s['name']) ?></span>
              <span class="db-track"><i class="<?= $s['ret24'] >= 0 ? 'pos' : 'neg' ?>" style="<?= $s['ret24'] >= 0 ? 'left:50%' : 'right:50%' ?>;width:<?= max(0.6, $w) ?>%"></i></span>
              <span class="db-val <?= $tone($s['ret24'] * 100) ?>"><?= e($sgn($s['ret24'] * 100)) ?><small><?= fmt_pct($s['share']) ?> share</small></span>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php else: ?><p class="muted">Sector data is being built.</p><?php endif; ?>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('shield', 'orange') ?>Treasury companies</h2><p>Public companies holding SOL. <a href="<?= e(am_url('/treasuries')) ?>">Every company and its cost</a>.</p></div></div>
      <?php if ($d['treasury']): $tr = $d['treasury']; ?>
        <div class="figures figures-two">
          <div><b class="num"><?= round($tr['holdings'] / 1e6, 1) ?>M SOL</b><span>held by <?= (int) $tr['companies'] ?> companies</span></div>
          <div><b class="num <?= $tr['under'] ? 'is-down' : 'is-up' ?>"><?= (int) $tr['under'] ?> of <?= (int) $tr['known'] ?></b><span>under water at today's price. Their average cost: <?= e(fmt_usd_whole($tr['avg_cost'])) ?>.</span></div>
        </div>
      <?php else: ?><p class="muted">Treasury data is being built.</p><?php endif; ?>
      <?php if ($d['trending']): ?>
        <h3 class="h-sm" style="margin-top:24px">Trending Solana pools on Coingecko</h3>
        <ol class="mover-list">
          <?php foreach (array_slice($d['trending'], 0, 4) as $t): ?>
            <li><a class="tok-cell" href="<?= e(am_url('/token/' . $t['address'])) ?>"><?= Display::avatar($t, 24) ?><span><b><?= e($t['name']) ?></b><small><?= e(fmt_usd($t['vol24'])) ?> volume</small></span></a><span class="mv <?= $tone($t['change24h']) ?>"><?= e($sgn($t['change24h'])) ?></span></li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php $whyD = null; try { $whyD = Why::data(); } catch (Exception $ex) { $whyD = null; } ?>
<?php if ($whyD && !empty($whyD['movers'])): ?>
<section class="section" aria-labelledby="whyr-h">
  <div class="container">
    <div class="section-head"><div><h2 id="whyr-h" class="h-row"><?= Display::hi('bulb', 'orange') ?>Why they moved</h2><p>The reasons the data shows for the biggest moves: market or own move, sector, trading, attention and large trades.</p></div><a class="btn btn-ghost btn-sm" href="<?= e(am_url('/why')) ?>">Every reason</a></div>
    <ul class="why-mini">
      <?php foreach (array_slice($whyD['movers'], 0, 6) as $m): ?>
        <li><b class="<?= tone($m['ch24']) ?>"><?= e('$' . $m['symbol'] . ' ' . fmt_chg($m['ch24'])) ?></b><span><?= e($m['summary']) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<section class="section" aria-labelledby="thread-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="thread-h" class="h-row"><?= Display::hi('share', 'blue') ?>Ready-to-post thread</h2><p>The recap as text, a new version for every reader: press New thread for another. Each post fits in 280 characters.</p></div></div>
      <?= View::render('thread_block', array('t' => $tb, 'fallback' => $thread)) ?>
    </div>
    <aside class="prose">
      <h2 class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>Where each line comes from</h2>
      <ul class="small">
        <li>SOL price and trending pools: Coingecko <code>/simple/price</code> and <code>/onchain/networks/solana/trending_pools</code>.</li>
        <li>Movers and volume: Coingecko <code>/coins/markets</code>, Solana Ecosystem category, tokens whose home chain is Solana.</li>
        <li>Sectors: the <a href="<?= e(am_url('/sectors')) ?>">sector rotation</a> build, refreshed every six hours.</li>
        <li>Launches: the early read of every launchpad window. Graduations: the live board.</li>
        <li>Treasuries: Coingecko public treasury endpoints.</li>
      </ul>
      <p class="small muted">Rebuilt at most every ten minutes. Also as JSON at <a href="<?= e(am_url('/api/recap')) ?>"><code>/api/recap</code></a>. Not financial advice. Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a>.</p>
    </aside>
  </div>
</section>
<script type="application/json" id="am-data"><?= json_encode($video, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= e(am_url('/assets/js/recap.js')) ?>?v=<?= @filemtime(AM_ROOT . '/assets/js/recap.js') ?>" defer></script>
