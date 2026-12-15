<?php
$err = isset($error) ? $error : null;
?>
<div class="container" id="wallet-root" data-address="<?= e($addr ? $addr : '') ?>" data-per-tx="<?= (int) Solana::MAX_CLOSE ?>">
  <header class="page-head">
    <?php if ($addr): ?>
      <p class="meta-line"><a href="<?= e(am_url('/wallet')) ?>">Check another wallet</a></p>
      <h1>Wallet graveyard</h1>
      <div class="addr-row"><span class="mono" style="overflow-wrap:anywhere"><?= e($addr) ?></span><button class="copy-btn" type="button" data-copy="<?= e($addr) ?>" data-copy-msg="Address copied" aria-label="Copy wallet address"><?= Display::icon('copy') ?>Copy</button></div>
    <?php else: ?>
      <h1>How many of your tokens are still alive?</h1>
      <p class="lede">Connect a wallet or paste any Solana address. Aftermint reads its trading history from Coingecko, checks the last trade of every token it touched, and counts the SOL rent locked in empty token accounts.</p>
    <?php endif; ?>
  </header>

  <?php if (!$addr): ?>
  <div class="wallet-connect" id="wallet-connect" style="max-width:640px">
    <div class="wallet-buttons" id="wallet-buttons">
      <span class="btn btn-ghost" aria-busy="true" style="pointer-events:none"><span class="spin" aria-hidden="true"></span>Looking for a wallet</span>
    </div>
    <p class="small muted" id="wallet-note">Connecting shares only your public address.</p>
    <p class="divider-text">or paste an address</p>
    <form class="search-form" action="<?= e(am_url('/check')) ?>" method="get" role="search" aria-label="Check a wallet" data-path="/wallet/">
      <label class="sr-only" for="wallet-q">Solana wallet address</label>
      <input class="input" id="wallet-q" name="q" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Paste a Solana wallet address" required minlength="32" maxlength="44"<?= $err ? ' aria-invalid="true" aria-describedby="wallet-q-err"' : '' ?>>
      <button class="btn" type="submit"><span class="spin" aria-hidden="true"></span>Check wallet</button>
    </form>
    <?php if ($err): ?><p class="field-error" id="wallet-q-err" data-for="wallet-q" role="alert"><?= e($err) ?></p><?php endif; ?>
    <p class="example-line">No wallet? <a href="<?= e(am_url('/wallet/' . Solana::EXAMPLE_WALLETS[0])) ?>">Try an example wallet</a>, a public one that traded hundreds of launchpad tokens.</p>
  </div>

  <section class="section" aria-labelledby="what-h" style="margin-top:48px">
    <div class="grid-2">
      <div class="prose">
        <h2 id="what-h" style="margin-top:0" class="h-row"><?= Display::hi('list', 'blue') ?>What you get</h2>
        <ul>
          <li>How many tokens you traded are dead, meaning no trade in 24 hours.</li>
          <li>Profit and loss on dead tokens versus the ones still trading.</li>
          <li>Value stuck in tokens with no trading or under $1,000 of liquidity.</li>
          <li>SOL you can reclaim by closing empty token accounts, read straight from Solana.</li>
        </ul>
      </div>
      <div>
        <h2 style="margin-top:0" class="h-row"><?= Display::hi('help', 'purple') ?>Questions</h2>
        <div class="faq">
          <details class="acc"><summary><?= Display::icon('shield') ?>Is my wallet safe?</summary><div class="acc-body"><p>Wallet pages are not indexed by search engines. There are no accounts or profiles: a wallet's result is cached on the server so a repeat view is fast, and it is rebuilt from fresh data after five minutes. Checking a wallet never asks for a signature. The only transaction Aftermint offers is <a href="<?= e(am_url('/reclaim')) ?>">Reclaim</a>, which closes empty token accounts after you approve it in your wallet.</p></div></details>
          <details class="acc"><summary><?= Display::icon('coin') ?>What is token account rent?</summary><div class="acc-body"><p>Every token a wallet has ever held keeps a small token account that locks 0.0008 to 0.002 SOL. Closing an empty account returns that SOL. <a href="<?= e(am_url('/reclaim')) ?>">Reclaim</a> closes up to <?= (int) Solana::MAX_CLOSE ?> in each transaction that you sign in your own wallet; Aftermint never moves funds on its own.</p></div></details>
          <details class="acc"><summary><?= Display::icon('skull') ?>When is a token dead?</summary><div class="acc-body"><p>When it had no trade on any pool for 24 hours. A dead token can come back, so the census re-checks a sample of them later.</p></div></details>
        </div>
      </div>
    </div>
  </section>
  <?php else: ?>

  <div id="wallet-stage" aria-busy="true">
    <div class="panel" style="max-width:560px">
      <div id="wallet-steps"><ul class="loading-steps"><li><span class="ic"><span class="spin"></span></span>Reading trading PnL from Coingecko</li></ul></div>
      <p class="tiny muted" style="margin-top:12px">Busy wallets take up to 30 seconds: every token's last trade is checked.</p>
      <noscript><p class="small" style="margin-top:12px">This check runs in your browser. Turn on JavaScript, or read the raw JSON at <a href="<?= e(am_url('/api/wallet/' . $addr)) ?>"><?= e(am_url('/api/wallet/' . $addr)) ?></a>.</p></noscript>
    </div>
    <div id="wallet-error" style="margin-top:16px;max-width:640px"></div>
  </div>

  <div id="wallet-out" hidden>
    <p class="verdict" id="w-headline"></p>
    <p class="lede" id="w-sub" style="margin-top:8px" data-ask-avoid></p>

    <div class="odds" id="w-figs" style="margin-top:24px"></div>

    <div class="grid-2" style="margin-top:40px">
      <div>
        <h2 style="font-size:20px;margin-bottom:8px" class="h-row"><?= Display::hi('coin', 'orange') ?>Rent locked in token accounts</h2>
        <div id="w-rpc"></div>
      </div>
      <div>
        <h2 style="font-size:20px;margin-bottom:8px" class="h-row"><?= Display::hi('share', 'blue') ?>Share your graveyard</h2>
        <p class="small muted" style="margin-bottom:12px">Posts the dead share only, never your address.</p>
        <div class="share-actions">
          <button class="btn" type="button" id="w-share"><?= Display::icon('share') ?>Share on X</button>
          <button class="btn btn-ghost" type="button" data-copy="<?= e(am_abs('/wallet/' . $addr)) ?>" data-copy-msg="Link copied"><?= Display::icon('copy') ?>Copy link</button>
        </div>
      </div>
    </div>

    <section style="margin-top:40px" aria-labelledby="wt-h">
      <div class="section-head">
        <div><h2 id="wt-h" style="font-size:20px" class="h-row"><?= Display::hi('list', 'gray') ?>Every token this wallet traded</h2><p class="small" id="w-lps"></p></div>
        <div class="field" style="min-width:200px">
          <label class="label" for="w-filter">Show</label>
          <select class="input select" id="w-filter">
            <option value="all">All tokens</option>
            <option value="dead">Dead</option>
            <option value="alive">Still trading</option>
          </select>
        </div>
      </div>
      <div class="table-wrap"><table class="table">
        <thead><tr><th class="left sticky-col" scope="col">Token</th><th class="left" scope="col">Status</th><th scope="col">PnL</th><th scope="col">Last trade</th><th scope="col">Bought</th><th scope="col">Buys / sells</th><th class="left" scope="col">Launchpad</th></tr></thead>
        <tbody id="w-rows"></tbody>
      </table></div>
      <button class="btn btn-ghost" type="button" id="w-more" hidden style="margin-top:16px">Show 50 more</button>
      <p class="figure-foot" style="margin-top:8px"><span id="w-count"></span><span><?= Display::attribution() ?></span></p>
    </section>
    <p class="tiny muted" style="margin-top:16px">PnL comes from Coingecko's wallet PnL data in USD at trade time. Dead means no trade on any pool in the last 24 hours.</p>
  </div>
  <?php endif; ?>
</div>
