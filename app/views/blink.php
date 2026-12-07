<?php
// The Blink page: one of our Solana Actions drawn as the card a wallet or a post shows, and run here with the
// visitor's wallet. $a = Solana::blinkAction(...): path, meta (type, icon, title, description, label, links).
$m = $a['meta'];
$actionUrl = am_abs($a['path']);
$solanaAction = 'solana-action:' . $actionUrl;
$buttons = isset($m['links']['actions']) ? $m['links']['actions'] : array();
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('share') ?>Blink</span><span>A Solana Action, shown the way a wallet shows it</span></p>
    <h1><?= e($m['title']) ?></h1>
    <p class="lede">A Blink is a Solana button that can live inside a post, a chat or a wallet. This is the Aftermint Blink: press the button, approve in your own wallet, and the transaction runs. Nothing is signed without your approval.</p>
  </header>

  <div class="grid-7-5 rc-grid">
    <section class="rc-card blink-card" id="blink-card" aria-labelledby="blink-title">
      <img class="blink-icon" src="<?= e($m['icon']) ?>" alt="" width="600" height="600" loading="eager" decoding="async">
      <div class="blink-body">
        <p class="blink-host small muted"><?= Display::icon('shield') ?><?= e(parse_url($actionUrl, PHP_URL_HOST)) ?></p>
        <h2 id="blink-title" class="blink-title"><?= e($m['title']) ?></h2>
        <p class="blink-desc"><?= e($m['description']) ?></p>
        <div class="blink-actions">
          <?php foreach ($buttons as $b): ?>
            <button class="btn" type="button" data-blink-href="<?= e($b['href']) ?>"><span class="spin" aria-hidden="true"></span><?= e($b['label']) ?></button>
          <?php endforeach; ?>
        </div>
        <div class="blink-wallet" id="blink-wallet" hidden></div>
        <p class="rc-log small" id="blink-log" aria-live="polite"></p>
        <div class="rc-done" id="blink-done" aria-live="polite"></div>
        <noscript><p class="small">The button needs JavaScript and a Solana wallet in this browser. The same action runs on the <a href="<?= e(am_url('/reclaim')) ?>">Reclaim page</a>.</p></noscript>
      </div>
    </section>
    <aside class="note-card prose" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('bulb', 'blue') ?>Use it anywhere</h2>
      <p class="small">Apps that support Solana Actions read this address and draw the same card with the same button:</p>
      <div class="codeblock"><pre class="code rc-url"><?= e($solanaAction) ?></pre></div>
      <div class="share-actions" style="margin-top:12px">
        <button class="btn btn-ghost btn-sm" type="button" data-copy="<?= e($solanaAction) ?>" data-copy-msg="Blink address copied"><?= Display::icon('copy') ?>Copy Blink address</button>
        <a class="btn btn-ghost btn-sm" href="<?= e($actionUrl) ?>" target="_blank" rel="noopener"><?= Display::icon('external') ?>Action JSON</a>
      </div>
      <ul class="small" style="margin-top:14px">
        <li><b>Closes empty token accounts, nothing else.</b> Accounts that still hold tokens are never touched.</li>
        <li><b>Simulated on Solana first</b>, then shown in your wallet. You pay only the network fee, about 0.000005 SOL.</li>
        <li><b>Your keys stay in your wallet.</b> Aftermint only builds the transaction.</li>
      </ul>
      <?php if (!empty($a['mint'])): ?><p class="small"><a href="<?= e(am_url('/token/' . $a['mint'])) ?>">The full check of this token</a></p><?php endif; ?>
    </aside>
  </div>
</div>
