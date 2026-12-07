<?php
// A ready-to-post X thread with a "New thread" button. $t comes from Statements::thread(); when it is null the page's
// own thread ($fallback, a list of posts) is shown without the button.
$t = isset($t) ? $t : null;
$posts = $t ? $t['posts'] : (isset($fallback) ? $fallback : array());
if (!$posts) {
    return;
}
$total = count($posts);
?>
<div class="tb" <?= $t ? 'data-thread data-topic="' . e($t['topic']) . '" data-date="' . e((string) $t['date']) . '"' : '' ?>>
  <?php if ($t): ?>
    <div class="tb-bar">
      <p class="tb-meta" aria-live="polite"><b data-tb-version>Version <?= (int) $t['version'] ?></b><span data-tb-count><?= $total ?> posts</span><span>picked from <?= (int) $t['pool'] ?> true statements, <?= (int) $t['variants'] ?> wordings</span></p>
      <button class="btn btn-sm" type="button" data-tb-new><span class="spin" aria-hidden="true"></span><?= Display::icon('refresh') ?>New thread</button>
    </div>
  <?php endif; ?>
  <ol class="thread tb-posts" data-tb-posts>
    <?php foreach ($posts as $i => $p): $src = $t ? $t['sources'][$i] : null; ?>
      <li class="thread-post"><?= e($p) ?><span class="count"><?= $i + 1 ?>/<?= $total ?> &middot; <?= mb_strlen($p) ?> chars<?php if ($src && $src['id'] !== 'source'): ?> &middot; <a href="<?= e(am_url($src['page'])) ?>">source</a><?php endif; ?></span></li>
    <?php endforeach; ?>
  </ol>
  <div class="share-actions tb-actions">
    <button class="btn" type="button" data-copy="<?= e(implode("\n\n", $posts)) ?>" data-copy-msg="Thread copied" data-tb-copy><?= Display::icon('copy') ?>Copy the thread</button>
    <button class="btn btn-ghost" type="button" data-post-x="<?= e($posts[0]) ?>" data-tb-x><?= Display::icon('share') ?>Post the first part on X</button>
    <?php if ($t): ?>
      <button class="btn btn-ghost" type="button" data-copy="<?= e($t['share_url']) ?>" data-copy-msg="Link to this version copied" data-tb-link><?= Display::icon('external') ?>Link to this version</button>
    <?php endif; ?>
  </div>
</div>
