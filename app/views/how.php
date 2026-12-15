<?php
// How Aftermint works, in plain words: $board (Stats::board()).
$f = Plain::facts();
$n = $f['n'];
$hlText = $f['half_life'];
$day3 = $f['day3'];
$span = $f['span'];
$perDay = $f['per_day'];
$tg = Alerts::link();
?>
<div class="container how-page">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('chat') ?>Start here</span><span>No crypto knowledge needed. About five minutes to read.</span></p>
    <h1>How Aftermint works, in plain words</h1>
    <p class="lede">Aftermint counts every new coin from 16 Solana launch sites and checks which ones are still traded days later. That census answers one question with real numbers: <b>how long do coins like this one last?</b> It also explains, in short sentences, what is happening in the Solana market today.</p>
  </header>

  <section aria-labelledby="short-h">
    <h2 id="short-h" class="h-row"><?= Display::hi('bulb', 'green') ?>The short version</h2>
    <div class="how-facts">
      <div class="how-fact"><b class="num"><?= $perDay ? fmt_int(round($perDay)) : 'Thousands' ?></b><p>new coins are created on Solana <b>every day</b>. Anyone can make one in about a minute, for a few dollars.</p></div>
      <div class="how-fact"><b class="num"><?= e($hlText) ?></b><p>is all it took for <b>half of them</b> to stop being traded<?= $n ? ' (' . fmt_int($n) . ' coins, ' . e($span) . ')' : '' ?>.<?= $day3 !== null ? ' After three days, only <b>' . e(fmt_pct($day3)) . '</b> were still traded.' : '' ?></p></div>
      <div class="how-fact"><b class="num">Any coin</b><p>you paste here gets <b>the census answer for coins like it</b>: how many coins from the same launch site, at the same age, were still traded a day later, whether anyone still trades this one, and its warning signs.</p></div>
    </div>
  </section>

  <section aria-labelledby="do-h">
    <h2 id="do-h" class="h-row"><?= Display::hi('check', 'blue') ?>What you can do here</h2>
    <div class="how-do">
      <a class="how-card" href="<?= e(am_url('/token')) ?>"><b>1. Check a coin</b><span>Paste its address (the long code you copy from Pump.fun, a wallet or an explorer). You get a plain verdict, the odds from coins like it, and a 0 to 100 risk score with every point explained.</span></a>
      <a class="how-card" href="<?= e(am_url('/changes')) ?>"><b>2. Understand today's market</b><span>"What changed today" and "Why it moved" answer in a few sentences, each with its numbers. No charts to decode.</span></a>
      <a class="how-card" href="<?= e(am_url('/alerts')) ?>"><b>3. Get it on your phone</b><span>A free Telegram bot does all of this in a chat, and messages you when a coin you watch dies or jumps.</span></a>
      <a class="how-card" href="<?= e(am_url('/wallet')) ?>"><b>4. Look at your own wallet</b><span>See which of your coins died, and get back the small deposit (0.0008 to 0.002 SOL each) that dead coins keep locked in your wallet.</span></a>
    </div>
    <p class="small muted">Everything else on the site (58 pages) goes deeper on one question each. Every page starts with an "In plain words" box that says what it answers.</p>
  </section>

  <section aria-labelledby="steps-h">
    <h2 id="steps-h" class="h-row"><?= Display::hi('layers', 'orange') ?>How it works, step by step</h2>
    <ol class="how-steps">
      <li><b>Coingecko sees every new coin.</b> Coingecko is one of the largest crypto data companies. Aftermint reads its data through its API: a door that lets a program ask for numbers directly.</li>
      <li><b>Every 15 minutes, Aftermint writes down the new coins.</b> Name, launch time, the site it was made on, its price and trading.</li>
      <li><b>Three days later, it checks each coin again.</b> Did anyone buy or sell it in the last 24 hours? If not, it counts as dead, and Aftermint knows how long it lived.</li>
      <li><b>Counting thousands of coins gives the odds.</b> Of coins like yours (same launch site, same age), how many were still traded an hour, a day, three days later.</li>
      <li><b>The same numbers feed everything.</b> The website, the Telegram bot, the ready-to-post X threads, the daily video and the free data files all read from one place, so they always agree.</li>
    </ol>
  </section>

  <section aria-labelledby="tech-h">
    <h2 id="tech-h" class="h-row"><?= Display::hi('chat', 'blue') ?>The technology, without the jargon</h2>
    <dl class="how-qa">
      <div><dt>Where do the numbers come from?</dt><dd>From Coingecko's paid data service, read every few minutes. Aftermint only adds the counting and the plain sentences. Each page says which Coingecko data it uses.</dd></div>
      <div><dt>Does an AI write the answers?</dt><dd>No. Every sentence is a fixed template filled with a real number, so nothing can be made up. The same answer engine powers the Ask button and the Telegram bot.</dd></div>
      <div><dt>What happens when I "connect a wallet"?</dt><dd>The site sees your public address, the same one anyone can look up. It never sees your password (the secret phrase) and cannot move anything. The only action, Reclaim, asks your wallet app for approval first.</dd></div>
      <div><dt>What is a Blink?</dt><dd>A Solana button that works inside a post on X or a chat: you can approve an action, like Reclaim, without opening this site.</dd></div>
      <div><dt>Is it free? Do I need an account?</dt><dd>Free, with no account and no sign-up. The data is free to download too, for anyone who wants to check our work.</dd></div>
      <div><dt>Is this financial advice?</dt><dd>No. Aftermint shows what happened to coins like yours; it does not predict prices. A low risk score is not a promise: most new coins still stop trading.</dd></div>
    </dl>
  </section>

  <section aria-labelledby="words-h">
    <h2 id="words-h" class="h-row"><?= Display::hi('book', 'green') ?>Ten words you will see</h2>
    <dl class="how-words">
      <?php foreach (Plain::words() as $wd): ?>
        <div><dt><?= e($wd[0]) ?></dt><dd><?= e($wd[1]) ?></dd></div>
      <?php endforeach; ?>
    </dl>
    <p class="small"><a href="<?= e(am_url('/glossary')) ?>">Every other word, in the glossary</a></p>
  </section>

  <section class="how-cta" aria-labelledby="cta-h">
    <h2 id="cta-h">Try it now</h2>
    <form class="search-form" action="<?= e(am_url('/check')) ?>" method="get" role="search">
      <label class="sr-only" for="how-q">Paste a Solana coin address, or ask a question</label>
      <input class="input" id="how-q" name="q" type="search" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Paste a coin address, or type a question" required maxlength="60" data-qs>
      <button class="btn" type="submit"><span class="spin" aria-hidden="true"></span>Check it</button>
    </form>
    <div class="share-actions">
      <a class="btn btn-ghost" href="<?= e(am_url('/tour')) ?>"><?= Display::icon('play') ?>Take the 3 minute tour</a>
      <?php if ($tg): ?><a class="btn btn-ghost" href="<?= e($tg) ?>" target="_blank" rel="noopener"><?= Display::icon('send') ?>Open the Telegram bot</a><?php endif; ?>
      <button class="btn btn-ghost" type="button" data-ask="What is a half-life?"><?= Display::icon('chat') ?>Ask a question</button>
    </div>
  </section>
</div>
