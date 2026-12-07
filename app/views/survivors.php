<?php
// Survivor holders: rendered in the browser from /api/survivor-holders (the first build of a day reads 60 tokens).
?>
<div class="container" id="sv-root" data-day="<?= e((string) $day) ?>">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('users') ?>Analytics</span><span><?= $day ? 'Launch day ' . e(gmdate('F j', strtotime($day . ' UTC'))) . ', the latest final census day' : 'Waiting for the first final census day' ?></span></p>
    <h1>Survivor holders</h1>
    <p class="lede">Most launchpad tokens stop trading within minutes. These are the wallets that turn up again and again among the top 25 holders of the ones still trading three days after launch. Pools, bonding curves and other program accounts are removed with a cryptographic check, so what is left are wallets someone controls.</p>
  </header>

  <div id="sv-stage" aria-busy="true">
    <div class="panel" style="max-width:560px">
      <div id="sv-steps"><ul class="loading-steps"><li><span class="ic"><span class="spin"></span></span>Finding the survivors in the census</li></ul></div>
      <p class="tiny muted" style="margin-top:12px">The first visit of a day reads the top holders of 60 survivors from Coingecko: about ten seconds.</p>
    </div>
    <div id="sv-error" style="margin-top:16px;max-width:640px"></div>
  </div>

  <div id="sv-out" hidden>
    <div class="figures four" id="sv-figs"></div>
    <div class="grid-7-5" style="margin-top:32px">
      <div>
        <h2 class="h-row"><?= Display::hi('users', 'blue') ?>Wallets in the most survivors</h2>
        <div class="table-wrap"><table class="table">
          <thead><tr><th class="left" scope="col">Wallet</th><th scope="col">Survivors held</th><th class="left" scope="col">Tokens</th><th scope="col">Value now</th></tr></thead>
          <tbody id="sv-rows"></tbody>
        </table></div>
      </div>
      <aside class="note-card prose" style="align-self:start">
        <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('help', 'gray') ?>Read this carefully</h2>
        <ul class="small">
          <li><b>Not "smart money".</b> A wallet in many survivors can be an early buyer, a fund, a market maker, an exchange or a bot that buys everything. The list shows who holds, not who is right.</li>
          <li><b>Holders today, survivors then.</b> Survivors are the tokens still trading three days after launch; the holders are read now.</li>
          <li><b>Program accounts removed.</b> Pools and bonding curves live at program-derived addresses that sit off the ed25519 curve; no one holds a key for them, so they are dropped.</li>
          <li>Open any wallet to see its full graveyard and what it can reclaim.</li>
        </ul>
      </aside>
    </div>
  </div>
</div>
