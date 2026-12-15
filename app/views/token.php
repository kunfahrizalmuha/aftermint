<div class="container" id="token-root" data-address="<?= e($addr) ?>">
  <div id="token-stage" class="page-head" aria-busy="true">
    <div class="token-head">
      <span class="avatar avatar-lg" style="width:64px;height:64px" aria-hidden="true"></span>
      <div class="t" style="flex:1">
        <h1 class="sr-only">Checking token <?= e($addr) ?></h1>
        <div class="sk sk-title" aria-hidden="true" style="width:min(320px,70vw)"></div>
        <span class="mono small muted" style="overflow-wrap:anywhere"><?= e($addr) ?></span>
      </div>
    </div>
    <div class="panel" style="max-width:560px">
      <div id="token-steps"><ul class="loading-steps"><li><span class="ic"><span class="spin"></span></span>Reading token data from Coingecko</li></ul></div>
      <noscript><p class="small" style="margin-top:12px">This check runs in your browser. Turn on JavaScript, or read the raw JSON at <a href="<?= e(am_url('/api/token/' . $addr)) ?>"><?= e(am_url('/api/token/' . $addr)) ?></a>.</p></noscript>
    </div>
    <div id="token-error"></div>
  </div>

  <div id="token-out" hidden>
    <header class="page-head" style="padding-bottom:16px">
      <div class="token-head" id="token-head"></div>
      <p class="verdict" id="token-verdict"></p>
    </header>

    <div class="odds odds-icons" id="token-odds"></div>
    <details class="acc acc-inline" id="token-odds-note">
      <summary><?= Display::icon('help') ?>How these odds work</summary>
      <p id="token-odds-text" class="small muted"></p>
    </details>

    <div class="grid-7-5" style="margin-top:40px">
      <figure class="figure">
        <div class="figure-head figure-head-row">
          <div>
            <div class="figure-title"><?= Display::hi('line', 'green') ?><span id="chart-title">Value since launch (FDV)</span></div>
            <div class="figure-sub" id="chart-sub">The price times every token that exists, in dollars.</div>
          </div>
          <div class="seg seg-sm" role="group" aria-label="Chart shows" id="chart-mode">
            <button type="button" data-chart-mode="mc" aria-pressed="true">FDV</button>
            <button type="button" data-chart-mode="price" aria-pressed="false">Price</button>
          </div>
        </div>
        <div class="chart" id="token-price" role="img" aria-label="FDV or price chart"></div>
        <figcaption class="figure-foot"><span id="token-fetched"></span><span><?= Display::attribution() ?></span></figcaption>
      </figure>
      <div>
        <h2 class="h-row"><?= Display::hi('coin', 'orange') ?>Market</h2>
        <dl class="kv" id="token-market"></dl>
      </div>
    </div>

    <div class="grid-7-5" style="margin-top:40px">
      <figure class="figure">
        <div class="figure-head"><div class="figure-title"><?= Display::hi('users', 'blue') ?>Holders over time</div><div class="figure-sub" id="holders-sub">Holder count since launch, ending with the live count.</div></div>
        <div class="chart" id="token-holders" role="img" aria-label="Holder count chart"></div>
      </figure>
      <div>
        <h2 class="h-row"><?= Display::hi('shield', 'purple') ?>Security flags</h2>
        <p class="small muted">What the token itself allows. A tick is good news: no one can print more tokens or freeze yours. A warning sign means someone still can, or that something else needs a closer look.</p>
        <ul class="list-plain" id="token-flags"></ul>
      </div>
    </div>

    <div class="grid-2 tk-risk" style="margin-top:40px">
      <section aria-labelledby="risk-h">
        <h2 id="risk-h" class="h-row"><?= Display::hi('pulse', 'orange') ?>Risk read</h2>
        <div id="token-risk"></div>
        <details class="acc acc-inline" style="margin-top:10px"><summary>How the score adds up</summary><div class="acc-body"><ul class="small">
          <?php foreach (Risk::rules() as $r): ?><li><b><?= e($r[0]) ?>:</b> <?= e($r[1]) ?></li><?php endforeach; ?>
        </ul></div></details>
      </section>
      <section aria-labelledby="creator-h">
        <h2 id="creator-h" class="h-row"><?= Display::hi('users', 'purple') ?>Creator</h2>
        <div id="token-creator" aria-busy="true"><p class="muted small"><span class="spin" aria-hidden="true"></span> Looking up the creator wallet and its other launches...</p></div>
      </section>
    </div>

    <?= View::render('flow', array('mint' => $addr, 'symbol' => 'this token', 'bare' => true)) ?>

    <section style="margin-top:40px" aria-labelledby="pools-h">
      <h2 id="pools-h" class="h-row"><?= Display::hi('layers', 'gray') ?>Pools</h2>
      <p class="small muted">Where this token is bought and sold. Each pool pairs it with another coin, usually SOL or USDC, on one trading site (a DEX). Liquidity is the money in the pool: the more there is, the easier it is to sell.</p>
      <div class="table-wrap"><table class="table">
        <thead><tr><th class="left" scope="col">Pool</th><th class="left" scope="col">DEX</th><th scope="col">Created</th><th scope="col">Liquidity</th><th scope="col">24 h volume</th><th scope="col">Chart</th></tr></thead>
        <tbody id="token-pools"></tbody>
      </table></div>
    </section>

    <div class="share-actions" style="margin-top:32px">
      <button class="btn" type="button" id="token-share"><?= Display::icon('share') ?>Share on X</button>
      <button class="btn btn-ghost" type="button" data-copy="<?= e(am_abs('/token/' . $addr)) ?>" data-copy-msg="Link copied"><?= Display::icon('copy') ?>Copy link</button>
      <button class="btn btn-ghost" type="button" id="token-embed" data-copy-msg="Embed code copied"><?= Display::icon('copy') ?>Copy embed code</button>
      <button class="btn btn-ghost" type="button" id="token-image" data-share-image=""><?= Display::icon('download') ?>Download image</button>
      <a class="btn btn-ghost" href="<?= e(Solana::blinkUrl('/api/actions/token/' . $addr)) ?>"><?= Display::icon('external') ?>Open as a Blink</a>
      <?php if (Alerts::enabled()): ?><a class="btn btn-ghost" href="<?= e(Alerts::link('w_' . $addr)) ?>" target="_blank" rel="noopener"><?= Display::icon('send') ?>Alert me on Telegram</a><?php endif; ?>
    </div>
    <p class="tiny muted" style="margin-top:16px">Not financial advice. Aftermint reports what happened to tokens like this one; it does not say what this token will do.</p>
  </div>
</div>
