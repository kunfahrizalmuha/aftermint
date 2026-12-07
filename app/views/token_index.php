<?php
$err = isset($error) ? $error : null;
$val = isset($value) ? $value : '';
$examples = array();
if ($board && empty($board['empty']) && !empty($board['ranges']['week']['survivors'])) {
    $examples = array_slice($board['ranges']['week']['survivors'], 0, 4);
}
?>
<div class="container">
  <header class="page-head">
    <h1>Check any Solana token</h1>
    <p class="lede">Paste a token address. You get whether it still trades, how long it has lasted, and its odds of lasting another day and week, measured against every token from the same launchpad.</p>
  </header>

  <div style="max-width:640px">
    <form class="search-form" action="<?= e(am_url('/token')) ?>" method="get" role="search" aria-label="Check a token">
      <label class="sr-only" for="token-q">Solana token address</label>
      <input class="input" id="token-q" name="address" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Paste a Solana token address" required minlength="32" maxlength="44" value="<?= e($val) ?>"<?= $err ? ' aria-invalid="true" aria-describedby="token-q-err"' : '' ?>>
      <button class="btn" type="submit"><span class="spin" aria-hidden="true"></span>Check token</button>
    </form>
    <?php if ($err): ?><p class="field-error" id="token-q-err" data-for="token-q" role="alert" style="margin-top:8px"><?= e($err) ?></p><?php endif; ?>
    <p class="small muted" style="margin-top:10px">Pasted a wallet by mistake? The <a href="<?= e(am_url('/wallet')) ?>">wallet check</a> takes wallet addresses.</p>
  </div>

  <?php if ($examples): ?>
  <section style="margin-top:40px" aria-labelledby="ex-h">
    <h2 id="ex-h" style="font-size:18px;margin-bottom:8px" class="h-row"><?= Display::hi('trophy', 'green') ?>Or try a token that is still standing</h2>
    <ul class="list-plain feed" style="max-width:640px">
      <?php foreach ($examples as $t): ?>
        <li><span class="grow"><?= Display::tokenCell($t) ?></span><span class="age"><?= e(Launchpads::name($t['lp'])) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
</div>

<section class="section" aria-labelledby="faq-h" style="margin-top:40px">
  <div class="container" style="max-width:860px;margin-left:auto;margin-right:auto">
    <h2 id="faq-h" class="h-row"><?= Display::hi('help', 'blue') ?>Questions about the check</h2>
    <div class="faq">
      <details class="acc" open><summary><?= Display::icon('search') ?>What does the check read?</summary><div class="acc-body"><ul>
        <li>Price, market cap, liquidity, volume and holder count from Coingecko onchain data.</li>
        <li>The launch pool and launchpad, and how far the bonding curve filled.</li>
        <li>Security flags: mint and freeze authority, top 10 holder share, creator holding.</li>
        <li>The time of its last trade. A token with no trade for 24 hours counts as dead.</li>
      </ul></div></details>
      <details class="acc"><summary><?= Display::icon('bulb') ?>How do the odds work?</summary><div class="acc-body"><p>The census follows every launch on the same launchpad. Of the tokens that were still trading at this token's age, it counts the share that kept trading one more day. That is a base rate for tokens like this one, not a prediction about this token.</p></div></details>
      <details class="acc"><summary><?= Display::icon('coin') ?>Why FDV instead of price?</summary><div class="acc-body"><p>Memecoin prices have many zeros after the decimal point, which makes them hard to compare. FDV, the fully diluted value (price times every token that exists), reads in whole dollars, so the chart shows it by default. For launchpad tokens nearly every token is minted at launch, so FDV is close to market cap. You can still switch the chart to price.</p></div></details>
      <details class="acc"><summary><?= Display::icon('wallet') ?>Can I check a wallet instead?</summary><div class="acc-body"><p>Yes. Paste a wallet address in the search box at the top, or open the <a href="<?= e(am_url('/wallet')) ?>">wallet check</a> to connect Phantom, Solflare or Backpack.</p></div></details>
    </div>
  </div>
</section>
