<?php
// Thread studio: $topics, $topic, $date, $days (launch days), $t (Statements::thread or null), $list (statements).
$label = $topic === 'day' ? 'Launch day' : $topics[$topic][0];
$lastDay = $days ? end($days) : null;
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('share') ?>Media</span><span>Every thread is different. Every number is real.</span></p>
    <h1>Thread studio</h1>
    <p class="lede">Pick a topic and get a ready-to-post X thread written from live Coingecko numbers. Press New thread for another version: different statements, order, wording and numbering, so two people rarely post the same thread. Every post links to the page its number comes from.</p>
  </header>
</div>

<section class="section" aria-labelledby="ts-h" style="border-top:0;padding-top:0">
  <div class="container">
    <h2 id="ts-h" class="sr-only">Pick a topic</h2>
    <nav class="ts-topics" aria-label="Thread topics">
      <?php foreach ($topics as $k => $tp): ?>
        <a class="ts-topic" href="<?= e(am_url('/threads?topic=' . $k)) ?>"<?= $topic === $k ? ' aria-current="page"' : '' ?>><b><?= e($tp[0]) ?></b><small><?= e($tp[1]) ?></small></a>
      <?php endforeach; ?>
      <?php if ($lastDay): ?>
        <a class="ts-topic" href="<?= e(am_url('/threads?topic=day&date=' . $lastDay)) ?>"<?= $topic === 'day' ? ' aria-current="page"' : '' ?>><b>Launch day</b><small>One day of launches, any day since Dec 1</small></a>
      <?php endif; ?>
    </nav>
    <?php if ($topic === 'day' && $days): ?>
      <form class="ts-day" action="<?= e(am_url('/threads')) ?>" method="get">
        <input type="hidden" name="topic" value="day">
        <label for="ts-date">Launch day</label>
        <select class="input" id="ts-date" name="date" data-autosubmit>
          <?php foreach (array_reverse($days) as $d): ?>
            <option value="<?= e($d) ?>"<?= $d === $date ? ' selected' : '' ?>><?= e(gmdate('F j, Y', strtotime($d . ' UTC'))) ?><?= $d === gmdate('Y-m-d') ? ' (today, so far)' : '' ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-ghost" type="submit"><span class="spin" aria-hidden="true"></span>Show</button>
      </form>
    <?php endif; ?>
  </div>
</section>

<section class="section" aria-labelledby="th-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="th-h" class="h-row"><?= Display::hi('share', 'blue') ?><?= e($label) ?> thread</h2><p>Each post fits in 280 characters. Copy the thread, or open X with the first post filled in and add the rest as replies.</p></div></div>
      <?php if ($t): ?>
        <?= View::render('thread_block', array('t' => $t)) ?>
      <?php else: ?>
        <p class="empty-note">Not enough data for this topic yet. The datasets fill in with the next collector run; try another topic meanwhile.</p>
      <?php endif; ?>
    </div>
    <aside class="note-card prose" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('shield', 'green') ?>Why you can post it</h2>
      <ul class="small">
        <li><b>Every number is real.</b> Each statement is written by code from the same cached Coingecko data the linked page shows. Nothing is invented or estimated for the thread.</li>
        <li><b>Every thread is yours.</b> A version picks an opening, three to six statements, one of two or three wordings for each, a numbering style and a closing line. Press New thread for another.</li>
        <li><b>Every version can be shared.</b> Link to this version opens the same thread again, so a team can agree on one before posting.</li>
        <li><b>Credit stays in.</b> The last post names the source page and @coingecko.</li>
      </ul>
      <p class="small muted">Prefer it in your own tools? <code>/api/thread?topic=<?= e($topic) ?></code> returns a new version as JSON on every call, and the MCP tool <code>x_thread</code> does the same for AI agents.</p>
    </aside>
  </div>
</section>

<section class="band" aria-labelledby="st-h">
  <div class="container">
    <div class="section-head"><div><h2 id="st-h" class="h-row"><?= Display::hi('list', 'purple') ?>Every statement in this topic</h2><p><?= count($list) ?> single facts, each ready to post on its own, with where it comes from and when that data was last updated.</p></div></div>
    <?php if ($list): ?>
      <ul class="st-list">
        <?php foreach ($list as $s): $post = $s['text'] . "\n\n" . $s['url'] . "\nData: @coingecko"; ?>
          <li class="st-item">
            <p class="st-text"><?= nl2br(e($s['text'])) ?></p>
            <p class="st-meta"><a href="<?= e(am_url($s['page'])) ?>"><?= e($s['page']) ?></a><span>updated <time datetime="<?= e(gmdate('c', $s['as_of'])) ?>" data-ago="<?= (int) $s['as_of'] ?>"><?= e(fmt_ago($s['as_of'])) ?></time></span><?php if (count($s['wordings']) > 1): ?><span><?= count($s['wordings']) ?> wordings</span><?php endif; ?></p>
            <span class="st-btns">
              <button class="btn btn-ghost btn-sm" type="button" data-copy="<?= e($s['text']) ?>" data-copy-msg="Statement copied" aria-label="Copy this statement"><?= Display::icon('copy') ?>Copy</button>
              <button class="btn btn-ghost btn-sm" type="button" data-post-x="<?= e(mb_strlen($post) <= 280 ? $post : $s['text']) ?>" aria-label="Post this statement on X"><?= Display::icon('share') ?>Post</button>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="empty-note">No statements for this topic yet.</p>
    <?php endif; ?>
  </div>
</section>
