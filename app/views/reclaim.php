<?php
// Reclaim: connect a wallet, scan empty token accounts, close them in signed transactions (Solana::MAX_CLOSE each). Also served as a Blink.
$wk = $board && empty($board['empty']) ? $board['ranges']['week']['all'] : null;
$action = am_abs('/api/actions/reclaim');
$page = am_abs('/reclaim');
$blink = Solana::blinkUrl('/api/actions/reclaim');
$post = 'Every dead Solana token leaves up to 0.002 SOL of rent locked in your wallet. Reclaim it with a Solana Blink built on Coingecko and Solana data:';
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('wallet') ?>Solana</span><span>Signed in your own wallet, up to <?= (int) Solana::MAX_CLOSE ?> accounts at a time</span></p>
    <h1>Reclaim the SOL your dead tokens left behind</h1>
    <p class="lede">Connect your wallet below to see how much SOL is locked in empty token accounts.<?php if ($wk && $wk['half_life'] !== null): ?> Half of new launchpad coins stop trading within <?= e(Statements::words($wk['half_life'])) ?>, but the accounts they left in your wallet stay.<?php endif; ?></p>
  </header>

  <div class="grid-7-5 rc-grid">
    <section class="rc-card" aria-labelledby="rc-h">
      <h2 id="rc-h" class="h-row"><?= Display::hi('wallet', 'green') ?>Your wallet</h2>
      <div id="rc-state" class="rc-state" aria-live="polite">
        <p class="muted"><span class="spin" aria-hidden="true"></span> Looking for a Solana wallet in this browser...</p>
      </div>
      <noscript><p class="small">Reclaim runs in your browser with your wallet. Turn on JavaScript, or open the <a href="<?= e($blink) ?>">Blink</a>.</p></noscript>
    </section>
    <aside class="note-card prose" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('shield', 'blue') ?>What the transaction does</h2>
      <ul class="small">
        <li><b>Closes empty token accounts, nothing else.</b> Up to <?= (int) Solana::MAX_CLOSE ?> per transaction, with the SPL Token program's CloseAccount instruction, so your wallet keeps room for its own safety checks. The rent goes back to your wallet.</li>
        <li><b>Cannot touch tokens.</b> Only accounts with a zero balance are included, and the token program itself refuses to close an account that still holds anything.</li>
        <li><b>Says what it did.</b> A memo on the transaction reads, for example, "Aftermint Reclaim: 3 empty accounts, 0.002263 SOL rent back".</li>
        <li><b>Checked twice before you sign.</b> Aftermint simulates it on Solana first, then your wallet shows it to you. You pay only the network fee, about 0.000006 SOL. Aftermint takes nothing.</li>
        <li><b>Your keys stay in your wallet.</b> Aftermint only builds the transaction; your wallet signs and sends it.</li>
        <li><b>See for yourself.</b> <a href="<?= e(am_url('/api/reclaim/preview')) ?>" target="_blank" rel="noopener">An example transaction, decoded and checked</a>, and <a href="https://explorer.solana.com/tx/<?= e(Solana::MAINNET_PROOF) ?>" target="_blank" rel="noopener">one confirmed on Solana</a>.</li>
      </ul>
    </aside>
  </div>
</div>

<section class="band" aria-labelledby="blink-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="blink-h" class="h-row"><?= Display::hi('share', 'orange') ?>Share it as a Blink</h2><p>The same Reclaim button works outside this site. It is a Solana Action: Blink-aware wallets and extensions show it right inside a post, and the Blink page opens it anywhere, on any device.</p></div></div>
      <div class="rc-blink">
        <img src="<?= e(am_url('/assets/img/blink-reclaim.png')) ?>" alt="Blink card: Reclaim the SOL your dead tokens left behind" width="160" height="160" loading="lazy">
        <div>
          <p class="small muted" style="margin:0 0 8px">Action URL</p>
          <div class="codeblock"><pre class="code rc-url"><?= e($action) ?></pre></div>
          <div class="share-actions" style="margin-top:12px">
            <a class="btn" href="<?= e($blink) ?>"><?= Display::icon('external') ?>Open the Blink</a>
            <button class="btn btn-ghost" type="button" data-post-x="<?= e($post . "\n" . $page) ?>"><?= Display::icon('share') ?>Post on X</button>
            <button class="btn btn-ghost" type="button" data-copy="<?= e($page) ?>" data-copy-msg="Blink link copied"><?= Display::icon('copy') ?>Copy link</button>
          </div>
        </div>
      </div>
    </div>
    <aside class="note-card prose" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('terminal', 'purple') ?>For developers</h2>
      <ul class="small">
        <li><code>GET /api/actions/reclaim</code> returns the Action: title, icon, description and its button.</li>
        <li><code>POST /api/actions/reclaim</code> with <code>{"account": "&lt;address&gt;"}</code> returns the base64 transaction to sign.</li>
        <li><code>/actions.json</code> maps this page to the Action, so a shared <code>/reclaim</code> link can unfold into a Blink.</li>
        <li><code>/api/reclaim/{address}</code> is the read-only scan, also the MCP tool <code>reclaimable_rent</code>.</li>
        <li><code>/api/reclaim/preview/{address}</code> returns the transaction decoded, with six safety checks and a Solana Explorer inspector link. A wallet with nothing to close gets an example wallet's transaction.</li>
      </ul>
    </aside>
  </div>
</section>
