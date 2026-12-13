<?php
$cols = array(
    'new' => array('Just launched', 'Newest pools on tracked launchpads. The odds chip shows how many tokens of the same launchpad and age were still trading a day later.', 'New'),
    'almost' => array('Close to graduating', 'New coins that are 40% or more of the way to graduating (enough buyers to move to a normal trading pool), closest first. The chip shows how many coins seen at that stage made it.', 'Near the goal'),
    'graduated' => array('Just graduated', 'Coins that got enough buyers to leave their launch site for a normal trading pool in the last 24 hours, with at least $500 of money in the pool, newest first.', 'Graduated'),
);
?>
<div class="container live-wrap">
  <header class="page-head page-head-tight">
    <div class="live-title">
      <h1><span class="dot-live dot-pulse" aria-hidden="true"></span>Live launch board</h1>
      <p class="lede">Brand-new Solana coins as they appear. Next to each one: how often coins like it were still being traded a day later.</p>
    </div>
    <div class="live-tools" role="group" aria-label="Board controls">
      <div class="chip-filter" id="lp-filter" role="group" aria-label="Filter by launchpad">
        <button type="button" aria-pressed="true" data-lp="">All</button>
        <?php foreach (array(1, 2, 3, 4, 5) as $id): ?>
          <button type="button" aria-pressed="false" data-lp="<?= $id ?>"><span class="key key-sq" style="background:<?= Display::lpColor($id) ?>" aria-hidden="true"></span><?= e(Launchpads::name($id)) ?></button>
        <?php endforeach; ?>
      </div>
      <label class="sr-only" for="live-search">Filter by name or symbol</label>
      <input class="input input-sm" id="live-search" type="search" placeholder="Filter by name" autocomplete="off" autocapitalize="off" spellcheck="false">
      <button class="btn btn-ghost btn-sm" type="button" id="live-pause" aria-pressed="false"><?= Display::icon('pause') ?><span>Pause</span></button>
      <span class="live-status small muted" id="live-status" aria-live="polite">Connecting...</span>
    </div>
  </header>

  <div class="seg live-tabs" role="tablist" aria-label="Board column">
    <?php $first = true; foreach ($cols as $k => $c): ?>
      <button type="button" role="tab" id="tab-<?= $k ?>" aria-controls="col-<?= $k ?>" aria-selected="<?= $first ? 'true' : 'false' ?>" data-tab="<?= $k ?>"><span class="long"><?= e($c[0]) ?></span><span class="short"><?= e($c[2]) ?></span> <span class="count" data-count="<?= $k ?>"></span></button>
    <?php $first = false; endforeach; ?>
  </div>

  <div class="live-board">
    <?php $first = true; foreach ($cols as $k => $c): ?>
      <section class="live-col<?= $first ? ' is-active' : '' ?>" id="col-<?= $k ?>" role="tabpanel" aria-labelledby="tab-<?= $k ?>" data-col="<?= $k ?>">
        <header class="live-col-head">
          <h2><?= e($c[0]) ?> <span class="count" data-count="<?= $k ?>"></span></h2>
          <p><?= e($c[1]) ?></p>
        </header>
        <ol class="live-list" aria-live="off" aria-busy="true">
          <?php for ($i = 0; $i < 5; $i++): ?>
            <li class="live-card is-skeleton" aria-hidden="true"><span class="sk" style="width:44px;height:44px;border-radius:50%"></span><span class="grow"><span class="sk sk-line" style="width:55%"></span><span class="sk sk-line" style="width:80%"></span><span class="sk sk-line" style="width:40%"></span></span></li>
          <?php endfor; ?>
        </ol>
      </section>
    <?php $first = false; endforeach; ?>
  </div>
  <p class="figure-foot" style="margin-top:16px"><span>Cards link to the full token check. Odds are census base rates for similar tokens, not predictions, and nothing here is advice.</span><span><?= Display::attribution() ?></span></p>
</div>
