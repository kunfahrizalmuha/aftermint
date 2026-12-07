<?php
$d = $data;
$md = Weekly::markdown($d);
$html = Weekly::emailHtml($d);
$mix = $d['sector_mix'];
?>
<div class="container">
  <header class="page-head news-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('book') ?>Weekly report</span><span>Issue of <?= e($d['issue']) ?></span><span>Rebuilt every day from the site's data</span><a href="<?= e(am_url('/feed.xml')) ?>">RSS feed</a></p>
    <h1><?= e($d['title']) ?></h1>
    <p class="lede">The whole Solana week in one read: what moved, where the money sits, what launched and what it all means. Written by the code from the numbers, ready to paste into a newsletter.</p>
    <div class="share-actions">
      <button class="btn" type="button" data-copy="<?= e($html) ?>" data-copy-msg="Email HTML copied. Paste it into your newsletter tool."><?= Display::icon('copy') ?>Copy as email HTML</button>
      <button class="btn btn-ghost" type="button" data-copy="<?= e($md) ?>" data-copy-msg="Markdown copied"><?= Display::icon('code') ?>Copy as Markdown</button>
      <a class="btn btn-ghost" href="<?= e(am_url('/weekly.md')) ?>" download="aftermint-weekly-<?= e(gmdate('Y-m-d', $d['updated'])) ?>.md"><?= Display::icon('download') ?>Download .md</a>
      <?= Display::shareButton(array('kicker' => 'The Solana week', 'title' => $d['title'], 'stats' => array(), 'bars' => array_values(array_map(function ($s) { return array($s['name'], round($s['share']['now'] * 1000) / 10, $s['color'], fmt_pct($s['share']['now'])); }, array_slice($mix, 0, 6))), 'file' => 'aftermint-weekly-' . gmdate('Y-m-d', $d['updated']), 'url' => am_abs('/weekly')), 'Share image', 'btn btn-ghost') ?>
    </div>
  </header>
</div>

<section class="section news" aria-labelledby="tldr-h">
  <div class="container news-grid">
    <article class="news-body">
      <div class="news-tldr">
        <h2 id="tldr-h">In short</h2>
        <ul><?php foreach ($d['tldr'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
      </div>
      <?php if ($mix): ?>
        <figure class="news-fig">
          <figcaption>Chart of the week: share of Solana token market cap by sector</figcaption>
          <div class="mix-bar mix-single mix-tall" role="img" aria-label="Share of Solana token market cap by sector">
            <?php foreach ($mix as $s): if ($s['share']['now'] < 0.004) continue; ?><i style="flex-basis:<?= round($s['share']['now'] * 100, 2) ?>%;background:<?= $s['color'] ?>" title="<?= e($s['name'] . ': ' . fmt_pct($s['share']['now'])) ?>" tabindex="0"><?php if ($s['share']['now'] >= 0.08): ?><span><?= e($s['name']) ?> <?= fmt_pct($s['share']['now'], 0) ?></span><?php endif; ?></i><?php endforeach; ?>
          </div>
        </figure>
      <?php endif; ?>
      <?php foreach ($d['sections'] as $i => $s): ?>
        <section class="news-sec" id="w-<?= e($s['key']) ?>">
          <h2 class="h-row"><?= Display::hi($s['icon'], array('blue', 'green', 'orange', 'purple')[$i % 4]) ?><?= e($s['title']) ?></h2>
          <p><?= e($s['lead']) ?><?= $s['more'] ? ' ' . e($s['more']) : '' ?></p>
          <p class="news-means"><b>What it means.</b> <?= e($s['means']) ?></p>
          <a class="news-more" href="<?= e(am_url($s['url'])) ?>">Open the data <?= Display::icon('chevron') ?></a>
        </section>
      <?php endforeach; ?>
      <p class="small muted" style="margin-top:32px">Not financial advice. Every number comes from Aftermint's datasets, built on <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a> data.</p>
    </article>
    <aside class="news-aside">
      <div class="news-toc">
        <p class="label">In this issue</p>
        <ol><?php foreach ($d['sections'] as $s): ?><li><a href="#w-<?= e($s['key']) ?>"><?= e($s['title']) ?></a></li><?php endforeach; ?></ol>
      </div>
      <div class="news-toc">
        <p class="label">Get it every week</p>
        <p class="small">Subscribe in any feed reader, or let your newsletter tool pull it: <a href="<?= e(am_url('/feed.xml')) ?>">RSS</a>, <a href="<?= e(am_url('/weekly.md')) ?>">Markdown</a>, <a href="<?= e(am_url('/api/weekly')) ?>">JSON</a>.</p>
      </div>
    </aside>
  </div>
</section>
