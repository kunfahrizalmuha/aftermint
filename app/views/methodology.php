<?php
$has = $board && empty($board['empty']);
$cov = $has ? $board['coverage'] : null;
$all = $has ? $board['ranges']['all']['all'] : null;
$lpNames = array();
foreach (Launchpads::all() as $lp) {
    $lpNames[] = $lp['name'];
}
?>
<div class="container">
  <header class="page-head">
    <h1>How Aftermint measures token survival</h1>
    <p class="lede">The definitions, the sampling, the Coingecko endpoints and the known limits behind every number on this site. If a number looks wrong, this page should tell you why.</p>
  </header>

  <?php if ($has): ?>
  <div class="figures four" style="max-width:880px" aria-label="Census status">
    <div><b class="num"><?= fmt_int($cov['tokens']) ?></b><span>tokens measured</span></div>
    <div><b class="num"><?= fmt_int($cov['slices']) ?></b><span>fifteen-minute launch windows</span></div>
    <div><b class="num"><?= e(gmdate('M j', $cov['first_ts'])) ?> to <?= e(gmdate('M j', $cov['end_ts'] - 1)) ?></b><span>launch dates covered (UTC)</span></div>
    <div><b class="num"><?= fmt_int($cov['calls']) ?></b><span>Coingecko API calls so far</span></div>
  </div>
  <?php if ($lastRun): ?>
    <p class="small muted" style="margin-top:10px"><span class="dot-live" aria-hidden="true"></span>Collector last ran <?= e(fmt_ago((int) $lastRun['started_ts'])) ?>: <?= (int) $lastRun['slices'] ?> new windows, <?= (int) $lastRun['rechecks'] ?> re-checks, <?= (int) $lastRun['calls'] ?> calls.</p>
  <?php endif; ?>
  <?php endif; ?>

  <div class="faq meth" style="margin-top:24px">
    <details class="acc" open><summary><?= Display::icon('users') ?>Who is counted</summary><div class="acc-body prose"><p>Every token on Solana whose first pool opened on one of <?= count($lpNames) ?> tracked launchpads: <?= e(implode(', ', $lpNames)) ?>. Coingecko lists each launchpad as a DEX, so a token is attributed to the launchpad of its earliest pool. Tokens launched straight onto an AMM such as Raydium or Orca are outside the census.</p></div></details>
    <details class="acc"><summary><?= Display::icon('layers') ?>How launches are collected</summary><div class="acc-body prose"><p>Time is cut into fifteen-minute launch windows. A window is measured once, when it is at least 72 hours old, so every token gets three full days before it is judged. The collector asks the Coingecko <code>/onchain/pools/megafilter</code> endpoint for the launchpad pools created in each minute of the window, newest first, and pages until the minute is exhausted. Each result is checked against the minute it should belong to, and a minute is retried if Coingecko's clock and ours disagree.</p>
    <p>For the tokens found, <code>/onchain/networks/solana/tokens/multi</code> returns 30 tokens per call with <code>include_inactive_source=true</code>, which keeps tokens whose pools stopped trading. That response gives the last trade time, bonding curve progress, graduation time, 24 hour volume, liquidity and fully diluted value.</p></div></details>
    <details class="acc" open><summary><?= Display::icon('book') ?>Definitions</summary><div class="acc-body prose"><ul>
      <li><b>Lifespan</b>: time from the launch pool's creation to the token's last trade on any pool.</li>
      <li><b>Dead</b>: no trade on any pool for 24 hours when measured. A token can revive later; see re-checks below.</li>
      <li><b>Trading when measured</b>: at least one trade in the 24 hours before the census measured it.</li>
      <li><b>Survival curve</b>: the share of launches still trading at each moment after launch, estimated with the Kaplan-Meier method. Tokens still trading when measured count as survivors up to their measurement time, then leave the sample, so long-lived tokens are not cut short.</li>
      <li><b>Half-life</b>: the time at which the survival curve crosses 50%, the median lifespan.</li>
      <li><b>Number at risk</b>: the row under each chart. It shows how many tokens were still trading and still observed at each point. Up to three days after launch every share is an exact count, because every token is watched at least that long. Past three days the curve stops where fewer than 10 tokens remain, because the estimate is no longer reliable.</li>
      <li><b>Graduated</b>: Coingecko reports the launchpad's bonding curve as completed and the token migrated to an AMM pool.</li>
      <li><b>Still doing $1,000 a day</b>: trading when measured, with at least $1,000 of 24 hour volume.</li>
    </ul></div></details>
    <details class="acc"><summary><?= Display::icon('refresh') ?>Re-checks and revivals</summary><div class="acc-body prose"><p>Tokens still trading when first measured are checked again at day 7, 14 and 30 after launch, which extends their curve. A fixed 3% sample of dead tokens, picked by a hash of the address, is checked again at day 14 to count revivals.<?php if ($has && $all['revival_checked']): ?> So far <?= fmt_int($all['revived']) ?> of <?= fmt_int($all['revival_checked']) ?> sampled dead tokens traded again (<?= fmt_pct($all['revived'] / $all['revival_checked']) ?>).<?php endif; ?></p></div></details>
    <details class="acc"><summary><?= Display::icon('alert') ?>Known limits</summary><div class="acc-body prose"><ul>
      <li>A single trade keeps a token alive, including bot and wash trades. Survival here means "someone still trades it", not "it has a market".</li>
      <li><b>Batch trades.</b> Sometimes hundreds of long dead tokens all trade within the same ten minutes, which organic trading does not do. The census flags a ten-minute window when the number of a launchpad's tokens making their final trade there, an hour or more after launch, reaches at least 30 and beats the median of the surrounding six hours by a wide margin (median + 8 &times; &radic;median + 20), across launch times spread over six hours or more.<?php if ($has && !empty($board['sweeps']['count'])): ?> So far that found <?= fmt_int($board['sweeps']['count']) ?> batches touching <?= fmt_int($board['sweeps']['tokens']) ?> tokens. Their lifespans are upper bounds; launchpad pages show the half-life range, and the CSV marks them in <code>last_trade_in_batch</code>.<?php endif; ?></li>
      <li>Coingecko drops a pool from the megafilter after about seven days without trades, so the census can only start counting launches from roughly a week before it was switched on. Earlier days are not in the data.</li>
      <li>Many Meteora DBC pools are configured to migrate seconds after launch. Their graduation rate does not signal demand, and Meteora DBC is left out of the graduated versus not graduated comparison.</li>
      <li>Theme tags come from keywords in a token's name and symbol. They are rough and listed in full on the <a href="<?= e(am_url('/themes')) ?>">themes page</a>.</li>
      <li>Launch hours and days are in UTC.</li>
      <li>Token names are written by their creators. Names and symbols with slurs or hate terms are hidden on screen, in the API, in the Telegram bot and in shared text, whatever their spelling or spacing; the raw names stay in the CSV.</li>
    </ul></div></details>
    <details class="acc"><summary><?= Display::icon('clock') ?>Early read: a note for today</summary><div class="acc-body prose"><p>The census waits three days before it judges a token, so a second, lighter pass reads every fifteen-minute launch window about two hours after it closes. It uses the megafilter alone: launch counts by launchpad and hour, trades and unique traders so far, volume, and whether the token traded on its launch pool in its second hour (a token that already graduated trades elsewhere, so it does not count here). Daily notes for days the census has not reached yet are built from this pass and say so. When the census arrives, the final note replaces the early one.</p></div></details>
    <details class="acc"><summary><?= Display::icon('pulse') ?>Live board</summary><div class="acc-body prose"><p>The <a href="<?= e(am_url('/live')) ?>">live board</a> reads Coingecko every 15 to 60 seconds: the newest launchpad pools, active launchpad tokens at 40% or more of their bonding curve, and pools on PumpSwap, Meteora DAMM v2 and Raydium that a launchpad reports as its migration destination. Each card carries a base rate. On new launches it is the census odds of still trading a day later for that launchpad and age. On graduates it is the share of census graduates still trading three days after launch.</p>
    <p>For tokens close to graduating, the census cannot help: it stores where a token stood on its curve when measured, not how high it ever got. So the board keeps its own record. Every token it sees at 50% or more of its curve is checked again a day later, and the graduation odds on those cards are the share that graduated within 24 hours. The rate appears once 30 tokens have resolved.</p></div></details>
    <details class="acc"><summary><?= Display::icon('chat') ?>Ask, API and MCP</summary><div class="acc-body prose"><p>The Ask bubble, the <a href="<?= e(am_url('/docs')) ?>">JSON API</a> and the MCP server call the same read-only tools, so they return the same numbers. Without any extra key the bubble answers with a built-in engine that maps a question to those tools and fills in a written template; it never makes up a figure. When an Anthropic API key is configured, Claude writes the answer from the same tool results.</p></div></details>
    <details class="acc"><summary><?= Display::icon('terminal') ?>Every Coingecko endpoint used</summary><div class="acc-body prose"><div class="table-wrap" style="max-width:880px;margin-top:12px"><table class="table">
    <thead><tr><th class="left" scope="col">Endpoint</th><th class="left" scope="col">Used for</th></tr></thead>
    <tbody>
      <tr><td class="left mono small">/onchain/pools/megafilter</td><td class="left">Finding every launchpad pool by creation minute (census and early read); the live board columns, sorted by creation time or one hour trending, filtered by transactions and liquidity</td></tr>
      <tr><td class="left mono small">/onchain/networks/solana/tokens/multi</td><td class="left">Last trade, graduation, bonding curve progress, migration pool, volume and value for 30 tokens per call</td></tr>
      <tr><td class="left mono small">/onchain/networks/solana/tokens/{address}</td><td class="left">Token check: price, liquidity, launchpad details</td></tr>
      <tr><td class="left mono small">/onchain/networks/solana/tokens/{address}/info</td><td class="left">Token check: mint and freeze authority, holder split, score</td></tr>
      <tr><td class="left mono small">/onchain/networks/solana/tokens/{address}/pools</td><td class="left">Token check: every pool and its DEX</td></tr>
      <tr><td class="left mono small">/onchain/networks/solana/tokens/{address}/holders_chart</td><td class="left">Token check: holders over time</td></tr>
      <tr><td class="left mono small">/onchain/networks/solana/pools/{pool}/ohlcv/{timeframe}</td><td class="left">Token check: price chart</td></tr>
      <tr><td class="left mono small">/onchain/wallets/{address}/pnl</td><td class="left">Wallet check: every token traded with realized and unrealized PnL</td></tr>
      <tr><td class="left mono small">/onchain/wallets/{address}/balances</td><td class="left">Wallet check: what is still held and its value</td></tr>
      <tr><td class="left mono small">/onchain/networks/solana/trending_pools</td><td class="left">Daily note: trending pools right now</td></tr>
      <tr><td class="left mono small">/simple/price, /coins/categories</td><td class="left">Daily note: SOL price and the Solana Meme category</td></tr>
    </tbody>
  </table></div></div></details>
    <details class="acc"><summary><?= Display::icon('wallet') ?>What comes from Solana directly</summary><div class="acc-body prose"><p>The wallet check connects to Phantom, Solflare or Backpack to read your public address only, and asks a Solana RPC node for <code>getTokenAccountsByOwner</code> under both the Token and Token-2022 programs. That counts empty token accounts and the SOL rent they hold, which you can reclaim by closing them in your wallet.</p></div></details>
    <details class="acc"><summary><?= Display::icon('download') ?>Open data</summary><div class="acc-body prose"><p>Every launch day is downloadable as CSV from its <a href="<?= e(am_url('/daily')) ?>">daily note</a>, one row per token. All curves and summaries are at <code><?= e(am_abs('/api/board')) ?></code>. Please credit "Data provided by Coingecko, analysis by Aftermint".</p></div></details>
  </div>
</div>
