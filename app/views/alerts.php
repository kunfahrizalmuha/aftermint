<?php
// Telegram alerts: $enabled, $bot, $stats, $changes (Changes::data()).
$top = $changes && !empty($changes['items']) ? array_slice($changes['items'], 0, 3) : array();
$daily = Alerts::link('daily');
$open = Alerts::link();
$group = Alerts::groupLink();
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('send') ?>Media</span><span>Free, on Telegram, in chats and groups</span></p>
    <h1>Aftermint on Telegram</h1>
    <p class="lede">A Telegram bot that checks any Solana token in seconds, watches tokens for you and tells you once a day what changed. It reads the same census and live Coingecko data as the site, so every message has numbers you can check.</p>
  </header>

  <?php if ($enabled): ?>
  <section class="tg-try" aria-labelledby="tg-try-h">
    <div>
      <h2 id="tg-try-h" class="h-row"><?= Display::hi('chat', 'green') ?>Try the bot right here</h2>
      <p>This is the real bot: the same screens and the same live data, running in your browser. Tap a button and its message changes in place, exactly as in Telegram. Type a question, a command, or paste a token or wallet address.</p>
      <ul class="tg-try-list small">
        <li><b>Explore</b>: all <?= count(Bot::pages()) ?> pages of the site, each with its live numbers.</li>
        <li><b>Ask</b>: questions in plain words, answered from the census and Coingecko data, never by a model.</li>
        <li><b>Cards</b>: survival, odds, risk read and creator for a token; launch record and reclaimable SOL for a wallet.</li>
        <li><b>Media</b>: X threads, why it moved, what changed, the daily notes, the tour.</li>
        <li><b>Data</b>: 25 datasets with their JSON endpoints, and a CSV per launch day.</li>
      </ul>
      <p class="small muted">Watching tokens and the daily digest need a chat to message, so they work in Telegram itself.</p>
      <div class="share-actions"><a class="btn" href="<?= e($open) ?>" target="_blank" rel="noopener"><?= Display::icon('send') ?>Continue in Telegram</a></div>
    </div>
    <div class="tg-emu" data-tgemu>
      <div class="tg-top"><span class="tg-ava has-mark" aria-hidden="true"><?= Display::logo() ?></span><div><b>Aftermint</b><small>@<?= e($bot) ?>, live data</small></div></div>
      <div class="tg-chat" id="tg-chat" aria-live="polite"><div class="tg-msg tg-bot is-loading" aria-busy="true"><div class="tg-text">Loading the menu...</div></div></div>
      <form class="tg-form" id="tg-form" autocomplete="off"><input id="tg-q" name="q" maxlength="300" aria-label="Message the bot" placeholder="Ask, paste an address, or /help" enterkeyhint="send"><button class="btn" type="submit">Send</button></form>
    </div>
  </section>
  <?php endif; ?>

  <div class="grid-7-5">
    <section class="rc-card" aria-labelledby="al-h">
      <h2 id="al-h" class="h-row"><?= Display::hi('send', 'blue') ?>Start</h2>
      <?php if ($enabled): ?>
        <p>Open <b>@<?= e($bot) ?></b> and paste a token address, or tap the buttons. Every screen is one message: a button changes it in place, and a new menu replaces the old one, so the chat stays clean.</p>
        <div class="share-actions">
          <a class="btn" href="<?= e($open) ?>" target="_blank" rel="noopener"><?= Display::icon('send') ?>Open @<?= e($bot) ?></a>
          <a class="btn btn-ghost" href="<?= e($group) ?>" target="_blank" rel="noopener">Add to a group</a>
          <a class="btn btn-ghost" href="<?= e($daily) ?>" target="_blank" rel="noopener">Get the daily digest</a>
        </div>
        <p class="small muted"><?= fmt_int($stats['chats']) ?> chat<?= (int) $stats['chats'] === 1 ? '' : 's' ?><?= !empty($stats['groups']) ? ' (' . (int) $stats['groups'] . ' group' . ((int) $stats['groups'] === 1 ? '' : 's') . ')' : '' ?> so far.
          <?php if ((int) $stats['tokens'] > 0): ?>Together they watch <?= fmt_int($stats['tokens']) ?> token<?= (int) $stats['tokens'] === 1 ? '' : 's' ?> right now. Every token page has an "Alert me on Telegram" button.<?php else: ?>No token is on a watchlist at the moment. To start one, open any token page and tap "Alert me on Telegram".<?php endif; ?></p>
      <?php else: ?>
        <div class="notice" role="note"><div><p><b>The bot is not switched on on this server yet.</b> It needs a Telegram bot token, free from @BotFather, set as TELEGRAM_BOT_TOKEN and TELEGRAM_BOT_NAME. Everything else is built and tested: the screens, the token checks and the daily digest below.</p></div></div>
      <?php endif; ?>
      <h3 style="margin:18px 0 6px;font-size:16px">What it does</h3>
      <ul class="al-cmds">
        <li><code>Paste an address</code><span>A token card: still trading or not, census odds for tokens like it, price, liquidity, holders and the 0 to 100 risk read. Buttons open the risk details and the creator check. A wallet address gets its launch record and the SOL it can reclaim, with a Blink.</span></li>
        <li><code>/watch &lt;token&gt;</code><span>A message when it stops trading (no trade in 24 hours), trades again, graduates, drops under $1,000 of liquidity, or moves 50% or more. Up to 20 tokens per chat.</span></li>
        <li><code>/why /changes /fact</code><span>Why the biggest Solana coins moved, what changed today, and one true statement with its source and a Post on X button.</span></li>
        <li><code>/reclaim &lt;wallet&gt;</code><span>Rent SOL locked in empty token accounts, and a Blink that closes them in one signed transaction.</span></li>
        <li><code>/daily /list /stop</code><span>The digest on or off, the watchlist, and forget this chat.</span></li>
      </ul>
      <h3 style="margin:18px 0 6px;font-size:16px">In a group</h3>
      <p class="small">Add the bot and make it an admin: it then answers every token address people paste. The group shares one watchlist and one daily digest, and only group admins can change them. Without admin rights it still answers its commands, such as <code>/check@<?= e($bot ?: 'aftermintbot') ?></code>, and replies to its messages.</p>
    </section>
    <aside class="note-card" style="align-self:start">
      <h2 class="h-row" style="font-size:1.2rem;margin-top:0"><?= Display::hi('calendar', 'green') ?>Today's daily digest</h2>
      <div class="al-msg">
        <p><b>What changed on Solana, <?= e(gmdate('M j')) ?>:</b></p>
        <?php if ($top): foreach ($top as $it): ?>
          <p>- <?= e($it['title']) ?>. <?= e($it['text']) ?></p>
        <?php endforeach; else: ?>
          <p>A quiet day: nothing crossed the change thresholds.</p>
        <?php endif; ?>
      </div>
      <p class="tiny muted" style="margin-top:10px">Built from <a href="<?= e(am_url('/changes')) ?>">What changed today</a>. A token alert reads like: "Alert: $BONK. Stopped trading: no trade in the last 24 hours", with buttons to open its card or stop the alerts.</p>
    </aside>
  </div>
</div>
