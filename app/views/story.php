<?php $s = $data; ?>
<article class="story">
  <div class="container story-wrap">
    <header class="page-head story-head">
      <p class="meta-line"><a href="<?= e(am_url('/stories')) ?>">Data stories</a><span><?= count($s['chapters']) ?> charts</span><span>Numbers as of <?= e(gmdate('M j, H:i', time())) ?> UTC</span></p>
      <h1><?= e($s['title']) ?></h1>
      <p class="lede"><?= e($s['dek']) ?></p>
      <div class="story-hero-big"><b class="num"><?= e($s['hero'][0]) ?></b><span><?= e($s['hero'][1]) ?></span></div>
    </header>
    <?php foreach ($s['chapters'] as $i => $c): ?>
      <section class="story-ch" aria-labelledby="ch-<?= $i ?>">
        <p class="story-num"><?= $i + 1 ?> of <?= count($s['chapters']) ?></p>
        <h2 id="ch-<?= $i ?>"><?= e($c['title']) ?></h2>
        <div class="story-fig"><?= $c['figure'] ?></div>
        <p><?= e($c['text']) ?></p>
        <p class="news-means"><b>What it means.</b> <?= e($c['means']) ?></p>
      </section>
    <?php endforeach; ?>
    <footer class="story-foot">
      <p class="label">The data behind this story</p>
      <p class="tag-row"><?php foreach ($s['sources'] as $u => $l): ?><a class="chip chip-plain" href="<?= e(am_url($u)) ?>"><?= e($l) ?></a> <?php endforeach; ?></p>
      <div class="share-actions">
        <?= Display::shareButton(array('kicker' => 'Aftermint data story', 'title' => $s['title'], 'big' => $s['hero'][0], 'bigLabel' => $s['hero'][1], 'file' => 'aftermint-story-' . $s['slug'], 'url' => am_abs('/story/' . $s['slug'])), 'Share image', 'btn') ?>
        <button class="btn btn-ghost" type="button" data-copy="<?= e($s['title'] . ': ' . $s['hero'][0] . ' ' . $s['hero'][1] . '. ' . am_abs('/story/' . $s['slug'])) ?>" data-copy-msg="Copied, ready to post"><?= Display::icon('copy') ?>Copy a post</button>
        <a class="btn btn-ghost" href="<?= e(am_url('/stories')) ?>">More stories</a>
      </div>
      <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
    </footer>
  </div>
</article>
