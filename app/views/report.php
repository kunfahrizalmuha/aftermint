<?php
$r = $data;
$c = $r['coin'];
$sym = $c['symbol'];
$age = time() - $r['updated'];
$solLine = array();
$tokLine = array();
if (!empty($c['vs_sol']['token'])) {
    foreach ($c['vs_sol']['token'] as $p) {
        $tokLine[] = array($p[0], $p[1]);
    }
    foreach ($c['vs_sol']['sol'] as $p) {
        $solLine[] = array($p[0], $p[1]);
    }
}
$md = Explore::reportMarkdown($r);
$icons = array('who' => array('book', 'blue'), 'price' => array('line', 'green'), 'sol' => array('pulse', 'purple'), 'risk' => array('pulse', 'orange'), 'supply' => array('coin', 'blue'), 'holders' => array('users', 'green'), 'liquidity' => array('bars', 'purple'), 'perps' => array('fire', 'orange'));
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('book') ?>Research note</span><span><?= e(gmdate('F j, Y H:i', $r['updated'])) ?> UTC</span><a href="<?= e(am_url('/coin/' . rawurlencode($c['id']))) ?>">Token page</a></p>
    <div class="coin-head">
      <?= Display::avatar($c, 48) ?>
      <h1><?= e($c['name']) ?> <span class="muted">(<?= e($sym) ?>)</span>: research note</h1>
    </div>
    <p class="lede">An automatic research note: every sentence is computed from Coingecko data at the time above, nothing is hand-written. Copy it as Markdown for a newsletter or a post.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= e(fmt_usd($c['mcap'])) ?></b><span>market cap<?= $c['rank'] ? ', rank ' . (int) $c['rank'] : '' ?></span></div>
    <div><b class="num <?= tone($c['ch30']) ?>"><?= e(fmt_chg($c['ch30'], 1)) ?></b><span>30 day price change</span></div>
    <?php if ($r['risk']): ?><div><b class="num"><?= number_format($r['risk']['beta'], 2) ?></b><span>beta to SOL this week</span></div><?php else: ?><div><b class="num <?= tone($c['ch7']) ?>"><?= e(fmt_chg($c['ch7'], 1)) ?></b><span>7 day price change</span></div><?php endif; ?>
    <div><b class="num <?= $r['watch'] ? 'is-down' : 'is-up' ?>"><?= count($r['watch']) ?></b><span>thing<?= count($r['watch']) === 1 ? '' : 's' ?> to watch</span></div>
  </div>
</div>

<section class="section" aria-labelledby="note-h">
  <div class="container grid-7-5">
    <article class="report-note">
      <h2 id="note-h" class="sr-only">The note</h2>
      <?php foreach ($r['paragraphs'] as $p): $ic = isset($icons[$p['key']]) ? $icons[$p['key']] : array('book', 'gray'); ?>
        <section class="report-par">
          <h3 class="h-row"><?= Display::hi($ic[0], $ic[1]) ?><?= e($p['title']) ?></h3>
          <p><?= e($p['text']) ?></p>
          <?php if ($p['key'] === 'sol' && count($tokLine) > 2): ?>
            <div class="chart-box"><?= Display::chart(array(array('name' => $sym, 'color' => 'var(--s1)', 'points' => $tokLine), array('name' => 'SOL', 'color' => 'var(--s7)', 'points' => $solLine)), array('h' => 200, 'fmt' => function ($v) { return number_format($v, 0); }, 'label' => $sym . ' and SOL from the same start, 100 = 90 days ago')) ?></div>
            <p class="small muted chart-legend"><span><span class="key key-sq" style="background:var(--s1)"></span> <?= e($sym) ?></span> <span><span class="key key-sq" style="background:var(--s7)"></span> SOL</span> <span>Both start at 100, 90 days ago.</span></p>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
    </article>
    <aside style="align-self:start;display:grid;gap:16px">
      <div class="note-card">
        <h2 class="h-row" style="font-size:1.15rem;margin-top:0"><?= Display::hi('shield', 'orange') ?>What to watch</h2>
        <?php if ($r['watch']): ?>
          <ul class="watch-list"><?php foreach ($r['watch'] as $w): ?><li><?= e($w) ?></li><?php endforeach; ?></ul>
        <?php else: ?>
          <p class="small">No flags: no deep drawdown, supply overhang, concentration, thin liquidity or enabled mint authority found.</p>
        <?php endif; ?>
      </div>
      <div class="share-actions">
        <button type="button" class="btn" data-copy="<?= e($md) ?>" data-copy-msg="Markdown copied"><?= Display::icon('copy') ?>Copy as Markdown</button>
        <a class="btn btn-ghost" href="<?= e(am_url('/report/' . rawurlencode($c['id']) . '.md')) ?>"><?= Display::icon('code') ?>Markdown file</a>
        <button type="button" class="btn btn-ghost" onclick="window.print()"><?= Display::icon('download') ?>Print or save PDF</button>
      </div>
      <?php if ($r['peers']): ?>
        <div>
          <h2 class="h-row" style="font-size:1.05rem"><?= Display::hi('layers', 'purple') ?>Notes on its peers</h2>
          <ol class="mover-list">
            <?php foreach ($r['peers'] as $p): if ($p['id'] === $c['id']) continue; ?>
              <li><a class="tok-cell" href="<?= e(am_url('/report/' . rawurlencode($p['id']))) ?>"><?= Display::avatar($p, 24) ?><span><b><?= e($p['symbol']) ?></b><small><?= e(fmt_usd($p['mcap'])) ?></small></span></a><span class="mv <?= tone($p['ch30'] !== null ? $p['ch30'] / 100 : null) ?>"><?= e(fmt_chg($p['ch30'] !== null ? $p['ch30'] / 100 : null)) ?> <small class="muted">30 d</small></span></li>
            <?php endforeach; ?>
          </ol>
          <?php if ($r['sector']): ?><p class="small" style="margin-top:8px"><a href="<?= e(am_url('/sector/' . $r['sector']['key'])) ?>">The whole <?= e($r['sector']['name']) ?> sector</a></p><?php endif; ?>
        </div>
      <?php endif; ?>
      <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
    </aside>
  </div>
</section>
