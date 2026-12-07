<?php
// What changed today: $d from Changes::data(), $history from Changes::history().
$items = $d && !empty($d['items']) ? $d['items'] : array();
$topicName = array('launches' => 'Launches', 'market' => 'Market', 'onchain' => 'Onchain', 'capital' => 'Money');
$card = function ($it) use ($topicName) {
    $post = $it['title'] . '. ' . $it['text'] . "\n" . am_abs($it['page']) . "\nData: @coingecko";
    ob_start(); ?>
    <li class="chg-item">
      <span class="chg-arrow <?= $it['tone'] === 'up' ? 'is-up' : ($it['tone'] === 'down' ? 'is-down' : '') ?>" aria-hidden="true"><?= $it['tone'] === 'up' ? '&#9650;' : ($it['tone'] === 'down' ? '&#9660;' : '&#9679;') ?></span>
      <div class="chg-body">
        <p class="chg-title"><b><?= e($it['title']) ?></b><span class="chip chip-plain"><?= e(isset($topicName[$it['topic']]) ? $topicName[$it['topic']] : $it['topic']) ?></span></p>
        <p class="chg-text"><?= e($it['text']) ?></p>
        <p class="chg-links"><a href="<?= e(am_url($it['page'])) ?>">See the numbers</a><button class="btn btn-ghost btn-sm" type="button" data-post-x="<?= e(mb_strlen($post) <= 280 ? $post : $it['title'] . '. ' . $it['text']) ?>" aria-label="Post this change on X"><?= Display::icon('share') ?>Post</button></p>
      </div>
    </li>
    <?php return ob_get_clean();
};
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('pulse') ?>Analytics</span><span><?= $d ? 'Checked ' . e(fmt_ago($d['updated'])) . ', every 30 minutes' : 'Being built' ?></span></p>
    <h1>What changed on Solana today</h1>
    <p class="lede">Every dataset on the site compared with the day before, by fixed rules. What crossed a threshold is listed here with its numbers, biggest change first. A quiet day has a short list; nothing is padded.</p>
  </header>
</div>

<section class="section" aria-labelledby="chg-h" style="border-top:0;padding-top:0">
  <div class="container grid-7-5">
    <div>
      <h2 id="chg-h" class="sr-only">Today's changes</h2>
      <?php if ($items): ?>
        <ol class="chg-list"><?php foreach ($items as $it) { echo $card($it); } ?></ol>
      <?php else: ?>
        <p class="empty-note">Nothing crossed a threshold yet today. The comparison needs two days of each dataset; it fills in as the day goes on.</p>
      <?php endif; ?>
      <?php if ($history): ?>
        <h2 class="h-row" style="margin-top:40px"><?= Display::hi('calendar', 'blue') ?>Earlier days</h2>
        <?php foreach ($history as $date => $list): ?>
          <details class="acc">
            <summary><?= e(gmdate('l, F j', strtotime($date . ' UTC'))) ?> <span class="muted">(<?= count($list) ?>)</span></summary>
            <div class="acc-body"><ol class="chg-list"><?php foreach ($list as $it) { echo $card($it); } ?></ol></div>
          </details>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <aside class="note-card prose" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('list', 'purple') ?>What counts as a change</h2>
      <ul class="small">
        <?php foreach (Changes::rules() as $r): ?><li><?= e($r) ?></li><?php endforeach; ?>
      </ul>
      <p class="small">Get these on Telegram every morning: <a href="<?= e(am_url('/alerts')) ?>">alerts</a>. As JSON: <code>/api/changes</code>. For AI agents: the MCP tool <code>what_changed</code>.</p>
    </aside>
  </div>
</section>
