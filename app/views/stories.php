<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('book') ?>Data stories</span><span>Numbers refresh every time a story loads</span></p>
    <h1 class="h-row"><?= Display::hi('book', 'purple') ?>Data stories</h1>
    <p class="lede">Short reads that take one question about Solana and walk through it chart by chart, with what each chart means. The words are fixed; the numbers are live.</p>
  </header>
  <div class="story-cards">
    <?php foreach ($data as $s): ?>
      <a class="story-card" href="<?= e(am_url('/story/' . $s['slug'])) ?>">
        <span class="story-kicker"><?= Display::hi($s['icon'], $s['tone']) ?><?= count($s['chapters']) ?> charts</span>
        <b><?= e($s['title']) ?></b>
        <span class="story-dek"><?= e($s['dek']) ?></span>
        <span class="story-hero"><em class="num"><?= e($s['hero'][0]) ?></em> <?= e($s['hero'][1]) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</div>
