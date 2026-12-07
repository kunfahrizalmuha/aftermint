<?php
// A token that is still trading, so every token preview shows live data.
$demo = 'DitosWZWPwMmWCQahxThPRRc75E3MGw6n4Fe45Cmpump';
if ($board && empty($board['empty']) && !empty($board['ranges']['week']['survivors'])) {
    $demo = $board['ranges']['week']['survivors'][0]['address'];
}
$base = rtrim(am_abs('/'), '/');
$gallery = array(
    array('curve', 'line', 'blue', 'Survival curve', 'How many tokens are still trading by time since launch, for all launchpads and the biggest ones. Redrawn from the census on every load.', '/widget/curve/all', 380),
    array('chart', 'coin', 'green', 'Token FDV chart', 'Fully diluted value since launch for any Solana token, with the live value. Swap metric=mc for metric=price or metric=holders.', '/widget/chart/' . $demo, 300),
    array('holders', 'users', 'blue', 'Token holders chart', 'Holder count since launch, every few minutes for the last week, ending with the live count.', '/widget/chart/' . $demo . '?metric=holders', 300),
    array('launchpad', 'trophy', 'orange', 'Launchpad half-life card', 'One launchpad in one card: half-life, survival after an hour and a day, graduation rate, and its curve.', '/widget/launchpad/pump-fun', 250),
    array('token', 'shield', 'purple', 'Token survival card', 'Trading or dead, age, and the census odds of lasting another day, for any token.', '/widget/token/' . $demo, 230),
    array('census', 'grid', 'gray', 'Census card', 'The headline numbers for every tracked launchpad together.', '/widget/census/all', 250),
    array('season', 'fire', 'orange', 'Solana Season Index', 'Share of the 50 largest Solana tokens beating SOL, as a gauge.', '/widget/season', 250),
    array('sectors', 'layers', 'blue', 'Sector mix', 'Share of Solana token market cap by sector, and the change in a week.', '/widget/sectors', 300),
    array('heatmap', 'grid', 'green', 'Market heatmap', 'The 30 largest Solana tokens, sized by market cap, colored by the day\'s move.', '/widget/heatmap', 330),
    array('stablecoins', 'coin', 'green', 'Stablecoins on Solana', 'Dollars living on Solana, by coin, read from each mint.', '/widget/stablecoins', 280),
    array('treasury', 'shield', 'orange', 'SOL treasury companies', 'How many are under water, and what the largest paid per SOL.', '/widget/treasury', 300),
);
?>
<div class="container">
  <header class="page-head">
    <h1 class="h-row"><?= Display::hi('embed', 'green') ?>Embed live charts and cards</h1>
    <p class="lede">For newsletters, blogs and research notes. Every embed reads fresh data each time it loads, so it stays current after you publish. One iframe, no script, no tracking.</p>
    <nav class="toc" aria-label="On this page"><a href="#gallery">Ready to paste</a><a href="#builder">Make your own</a><a href="#api-h">Raw data</a></nav>
  </header>

  <section id="gallery" aria-labelledby="gal-h">
    <h2 id="gal-h" class="h-row"><?= Display::hi('grid', 'blue') ?>Ready to paste</h2>
    <p class="muted" style="margin:6px 0 20px">Each preview below is the real embed, running live. Copy the code under it.</p>
    <div class="embed-gallery">
      <?php foreach ($gallery as $g):
          $src = $base . $g[5];
          $snippet = '<iframe src="' . $src . '" width="380" height="' . $g[6] . '" style="border:0;max-width:100%" loading="lazy" title="Aftermint ' . strtolower($g[3]) . '"></iframe>';
      ?>
        <article class="embed-card">
          <header>
            <h3 class="h-row"><?= Display::hi($g[1], $g[2]) ?><?= e($g[3]) ?></h3>
            <p class="small muted"><?= e($g[4]) ?></p>
          </header>
          <div class="embed-frame is-loading">
            <iframe src="<?= e(am_url($g[5])) ?>" width="380" height="<?= (int) $g[6] ?>" loading="lazy" title="Preview: <?= e($g[3]) ?>" onload="this.parentNode.classList.remove('is-loading')"></iframe>
          </div>
          <details class="acc acc-tight">
            <summary><?= Display::icon('code') ?>Show the code</summary>
            <div class="acc-body"><div class="codeblock"><pre class="code"><?= e($snippet) ?></pre><button class="copy-btn codeblock-copy" type="button" data-copy="<?= e($snippet) ?>" data-copy-msg="Embed code copied"><?= Display::icon('copy') ?>Copy</button></div></div>
          </details>
          <div class="share-actions">
            <button class="btn btn-sm" type="button" data-copy="<?= e($snippet) ?>" data-copy-msg="Embed code copied"><?= Display::icon('copy') ?>Copy embed code</button>
            <a class="btn btn-ghost btn-sm" href="<?= e(am_url($g[5])) ?>" target="_blank" rel="noopener"><?= Display::icon('external') ?>Open</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<section class="section" id="builder" aria-labelledby="build-h" style="margin-top:48px">
  <div class="container">
    <h2 id="build-h" class="h-row"><?= Display::hi('code', 'purple') ?>Make your own</h2>
    <p class="muted" style="margin:6px 0 20px">Pick a type, a launchpad or token, and colors. The preview and the code update as you go.</p>
    <div class="grid-2">
      <form id="embed-form" class="wallet-connect" style="align-content:start">
        <div class="field">
          <label class="label" for="embed-type">Embed</label>
          <select class="input select" id="embed-type">
            <option value="curve">Survival curve</option>
            <option value="chart">Token chart: market cap, price or holders</option>
            <option value="launchpad">Launchpad half-life card</option>
            <option value="token">Token survival card</option>
            <option value="census">Census card, all launchpads</option>
            <option value="season">Solana Season Index</option>
            <option value="sectors">Sector mix</option>
            <option value="heatmap">Market heatmap</option>
            <option value="stablecoins">Stablecoins on Solana</option>
            <option value="treasury">SOL treasury companies</option>
            <option value="statement">One true statement, rotating</option>
          </select>
        </div>
        <div class="field" id="embed-lp-field">
          <label class="label" for="embed-lp">Launchpad</label>
          <select class="input select" id="embed-lp">
            <option value="all">All launchpads</option>
            <?php foreach (Launchpads::all() as $lp): ?>
              <option value="<?= e($lp['slug']) ?>"><?= e($lp['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field" id="embed-range-field">
          <label class="label" for="embed-range">Launches</label>
          <select class="input select" id="embed-range">
            <option value="week">Last 7 days</option>
            <option value="day">Latest complete day</option>
            <option value="all">Whole census</option>
          </select>
        </div>
        <div class="field" id="embed-token-field" hidden>
          <label class="label" for="embed-token">Token address</label>
          <input class="input" id="embed-token" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Paste a Solana token address" maxlength="44" value="<?= e($demo) ?>">
        </div>
        <div class="field" id="embed-metric-field" hidden>
          <label class="label" for="embed-metric">Chart shows</label>
          <select class="input select" id="embed-metric">
            <option value="mc">Market cap</option>
            <option value="holders">Holders</option>
            <option value="price">Price</option>
          </select>
        </div>
        <div class="field">
          <label class="label" for="embed-theme">Colors</label>
          <select class="input select" id="embed-theme">
            <option value="light">Light</option>
            <option value="dark">Dark</option>
          </select>
        </div>
        <div class="field">
          <span class="label" id="embed-code-label">Code to paste</span>
          <pre class="code" id="embed-code" aria-labelledby="embed-code-label"></pre>
        </div>
        <div class="share-actions">
          <button class="btn" type="button" id="embed-copy" data-copy="" data-copy-msg="Embed code copied"><?= Display::icon('copy') ?>Copy code</button>
        </div>
      </form>

      <div>
        <p class="label" style="margin-bottom:8px">Live preview</p>
        <div class="embed-preview">
          <iframe id="embed-frame" title="Widget preview" width="380" height="330" loading="lazy"></iframe>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="api-h">
  <div class="container prose">
    <h2 id="api-h" style="margin-top:0" class="h-row"><?= Display::hi('terminal', 'blue') ?>Prefer raw numbers?</h2>
    <p>The same data is open as JSON and CSV, and as an MCP server for AI tools. No key needed; please cache on your side. Everything is in the <a href="<?= e(am_url('/docs')) ?>">docs</a>.</p>
    <p>Credit line for anything you publish: Data provided by Coingecko, analysis by Aftermint.</p>
  </div>
</section>
