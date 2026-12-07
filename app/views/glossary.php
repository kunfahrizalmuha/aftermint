<?php
$G = $data;
$slug = function ($s) { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-'); };
$count = 0;
foreach ($G as $items) {
    $count += count($items);
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('book') ?>Tools</span><span><?= $count ?> terms</span></p>
    <h1 class="h-row"><?= Display::hi('book', 'blue') ?>Glossary</h1>
    <p class="lede">Every term and short form on Aftermint in plain words: from half-life and bonding curves to beta, FDV and open interest. Anywhere on the site, a dotted underline means you can hover or tap the word for its meaning.</p>
  </header>
  <div class="gloss-bar">
    <label class="sr-only" for="gloss-q">Search the glossary</label>
    <input id="gloss-q" class="input" type="search" placeholder="Search a term, for example beta or FDV" autocomplete="off" data-gloss-q>
    <nav class="gloss-jump" aria-label="Glossary sections">
      <?php foreach ($G as $group => $items): ?><a href="#<?= e($slug($group)) ?>"><?= e($group) ?></a><?php endforeach; ?>
    </nav>
  </div>
</div>

<?php foreach ($G as $group => $items): ?>
<section class="section gloss-sec" aria-labelledby="<?= e($slug($group)) ?>">
  <div class="container">
    <h2 id="<?= e($slug($group)) ?>" class="h-row" style="font-size:1.25rem"><?= e($group) ?></h2>
    <dl class="gloss-list" data-no-abbr>
      <?php foreach ($items as $t): ?>
        <div class="gloss-item" id="<?= e($slug($t[0])) ?>" data-gloss="<?= e(strtolower($t[0] . ' ' . $t[1] . ' ' . $t[2])) ?>">
          <dt><b><?= e($t[0]) ?></b><?php if ($t[1] !== '' && $t[1] !== $t[0]): ?> <code class="gloss-abbr"><?= e($t[1]) ?></code><?php endif; ?></dt>
          <dd><?= e($t[2]) ?><?php if ($t[3] !== ''): ?> <a href="<?= e(am_url($t[3])) ?>">See it in use</a><?php endif; ?></dd>
        </div>
      <?php endforeach; ?>
    </dl>
  </div>
</section>
<?php endforeach; ?>
<div class="container"><p class="small muted" data-gloss-empty hidden style="padding:24px 0">No term matches. Try a shorter word.</p></div>
