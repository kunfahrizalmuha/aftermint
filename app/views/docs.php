<?php
$base = rtrim(am_abs('/'), '/');
$mcp = am_abs('/mcp');
$code = function ($id, $text) {
    return '<div class="codeblock"><pre class="code" id="' . e($id) . '">' . e($text) . '</pre><button class="copy-btn codeblock-copy" type="button" data-copy="' . e($text) . '" data-copy-msg="Copied" aria-label="Copy code">' . Display::icon('copy') . 'Copy</button></div>';
};
$endpoints = array(
    array('GET', '/api/summary?range=day', 'Half-life and survival overall and per launchpad (range: day, week, all)'),
    array('GET', '/api/launchpads', 'Every tracked launchpad, slug and measured launches'),
    array('GET', '/api/launchpad/pump-fun', 'One launchpad: figures, curve positions, best hours, half-life by day'),
    array('GET', '/api/odds?launchpad=pump-fun&age=600', 'Base rate: share still trading a day later at a given age'),
    array('GET', '/api/range/2026-12-01?view=home', 'Any launch day: survival curves and launchpad table, or the early read for days the census has not reached'),
    array('GET', '/api/daily', "Today's note (early read), with an X thread"),
    array('GET', '/api/daily/2026-12-01', 'A day\'s note: final census or early read'),
    array('GET', '/api/trenches', 'Live board: new, close to graduating, just graduated'),
    array('GET', '/api/sectors', 'Solana sector rotation: share of market cap by sector, now and 1, 7, 30 days ago, with the weekly note'),
    array('GET', '/api/treasuries?company=upexi', 'Solana treasury companies: cost basis, break-even, mNAV, stress, filings'),
    array('GET', '/api/recap', "Today's Solana recap: movers, volume, launches, graduations, X thread"),
    array('GET', '/api/season', 'Solana Season Index: share of the top 50 Solana tokens beating SOL'),
    array('GET', '/api/dexes', 'Solana DEX share: volume and liquidity by DEX, 200 busiest pools'),
    array('GET', '/api/volume?verdict=suspect', 'Volume check: wash trading signals per pool'),
    array('GET', '/api/supply', 'Supply overhang: value not circulating yet, by sector and token'),
    array('GET', '/api/nfts', 'Solana NFT market: top collections, floors, volume, sales'),
    array('GET', '/api/nft/mad-lads', 'One NFT collection: floor, volume, owners, 90 day history'),
    array('GET', '/api/coin/bonk', 'One token: market data, supply, 90 day history, holders, pools'),
    array('GET', '/api/stablecoins', 'Stablecoins on Solana, read from each mint'),
    array('GET', '/api/weekly', 'The weekly report as JSON with Markdown; also /weekly.md and the RSS feed /feed.xml'),
    array('GET', '/api/screener', 'Every Solana token with every metric'),
    array('GET', '/api/risk', 'Beta, correlation and volatility against SOL'),
    array('GET', '/api/drawdowns', 'Distance from the all-time high, by token and sector'),
    array('GET', '/api/holder-growth', 'Holder growth against price, 40 largest tokens'),
    array('GET', '/api/stories', 'Data stories: chapters and what each means'),
    array('GET', '/api/staking', 'Solana liquid staking: SOL held, share, implied yield'),
    array('GET', '/api/perps', 'Perps on SOL and Solana tokens: open interest, funding'),
    array('GET', '/api/sol-markets', 'Where SOL trades: volume, 2% depth, spread, DEX flow'),
    array('GET', '/api/dominance', 'SOL dominance, SOL/BTC and SOL/ETH over a year'),
    array('GET', '/api/trending', 'Trending on Coingecko and what happened next'),
    array('GET', '/api/listings', 'New Coingecko listings, Solana ones since listing'),
    array('GET', '/api/holders', 'Holder concentration of the largest Solana tokens'),
    array('GET', '/api/candles/JUPyiwrYJFskUPiHa7hkeR8VUtAeFoSYbKedZNsDvCN', 'Live chart for any Solana token: candles from the pool it trades in (or the pool it migrated into), price and FDV (refreshed every 30 seconds)'),
    array('GET', '/api/top-holders/JUPyiwrYJFskUPiHa7hkeR8VUtAeFoSYbKedZNsDvCN', 'Top 25 holders of any Solana token: wallet, label, share, value (refreshed every minute)'),
    array('GET', '/api/trades/JUPyiwrYJFskUPiHa7hkeR8VUtAeFoSYbKedZNsDvCN?min=100', 'Newest buys and sells of any Solana token across all pools, with net flow (refreshed every 8 seconds; min = 0, 10, 100 or 1000)'),
    array('GET', '/api/rwa', 'Real-world assets on Solana: by asset type and token, share on Solana'),
    array('GET', '/api/chains', 'Solana against other chains: DEX volume, trades, new pools, base chain coins'),
    array('GET', '/api/narratives', 'Every Coingecko narrative with $50M+: size, 24 hour move, turnover'),
    array('GET', '/api/mood', 'Solana market mood 0 to 100 with its five inputs'),
    array('GET', '/api/today', 'What moved SOL today: market part (beta to bitcoin) and its own move'),
    array('GET', '/api/correlations', 'Correlation matrix: 15 largest Solana tokens, BTC, ETH and SOL'),
    array('GET', '/api/treasury-league', 'SOL, bitcoin and ether treasury companies compared'),
    array('GET', '/api/sector/defi', 'Sector deep dive: every token with returns, beta, float, holders'),
    array('GET', '/api/report/bonk', 'Automatic research note on one token, with Markdown (also /report/{id}.md)'),
    array('GET', '/api/glossary?q=beta', 'Every term and short form on the site, in plain words'),
    array('GET', '/api/thread?topic=launches', 'A ready-to-post X thread, a new version on every call (topics: launches, market, sectors, onchain, capital, mix, day&date=)'),
    array('GET', '/api/thread?topic=market&v=4821', 'The same thread again: pass the version number'),
    array('GET', '/api/statements?topic=onchain', 'Every true statement for a topic, with other wordings, source page and last update'),
    array('GET', '/api/statement', 'One true statement, ready to post on its own'),
    array('GET', '/api/why', 'Why the biggest Solana movers moved, reason by reason, each with its numbers'),
    array('GET', '/api/changes', 'What changed today against yesterday, by fixed rules, with the last 14 days'),
    array('GET', '/api/creator/{mint}', 'Who created a token, what they still hold, and their other launches Coingecko confirms'),
    array('GET', '/api/survivor-holders', 'Wallets most often among the top holders of the launches that lasted'),
    array('GET', '/api/search?q=jup', 'Pages, coins, census tokens and terms matching a word or symbol'),
    array('GET', '/api/reclaim/{address}', 'Empty token accounts a wallet can close now and the SOL rent they lock (read-only)'),
    array('GET', '/api/actions/reclaim', 'The Reclaim Solana Action (Blink): title, icon, button. /actions.json maps /reclaim to it'),
    array('POST', '/api/actions/reclaim', 'Body {"account": "<address>"}: the unsigned Reclaim transaction (base64) to sign in a wallet'),
    array('GET', '/api/solana/status?sig={signature}','Status of a sent transaction: pending, confirmed, finalized or failed'),
    array('GET', '/api/liquidity/pump-fun', 'Real liquidity ($1,000+ in pools and trading) at day 3, 7 and 30'),
    array('GET', '/api/token/{address}', 'Token survival check'),
    array('GET', '/api/wallet/{address}', 'Wallet graveyard check'),
    array('GET', '/api/check?q=bonk', 'What was pasted: a census token, any token, a wallet, or not an address'),
    array('GET', '/api/live', 'Newest launches, the "new" column of the live board'),
    array('GET', '/api/board', 'Every curve and summary behind the site (large)'),
    array('GET', '/api/market', 'Market context: SOL price, the Solana Meme category, trending Solana pools'),
    array('GET', '/api/alerts', 'Telegram bot status: on or off, its link, chats and watched tokens'),
    array('GET', '/api/cohort?date=2026-12-02&launchpad=bags', 'Census tokens of a day, 50 per page'),
    array('GET', '/api/census.csv?date=2026-12-02', 'One CSV row per token of a launch day'),
    array('POST', '/api/agent', 'Ask a question, get a short computed answer'),
    array('POST', '/mcp', 'MCP server, Streamable HTTP'),
);
?>
<div class="container">
  <header class="page-head">
    <h1>Build on the census</h1>
    <p class="lede">Everything on Aftermint is open: a JSON API, a CSV per launch day, live widgets, and an MCP server so Claude, Cursor or any agent can ask about Solana launch survival directly. No key, no sign-up.</p>
    <nav class="toc" aria-label="On this page">
      <a href="#quick">Quick start</a><a href="#endpoints">Endpoints</a><a href="#examples">Examples</a><a href="#mcp">MCP server</a><a href="#agent">Ask API</a><a href="#rules">Limits and credit</a>
    </nav>
  </header>

  <section id="quick" class="docs-quick" aria-label="Quick start">
    <article class="panel">
      <span class="panel-icon"><?= Display::icon('terminal') ?></span>
      <h2>JSON API</h2>
      <p>Survival odds for a ten minute old Pump.fun token:</p>
      <?= $code('q1', 'curl "' . $base . '/api/odds?launchpad=pump-fun&age=600"') ?>
    </article>
    <article class="panel">
      <span class="panel-icon"><?= Display::icon('plug') ?></span>
      <h2 class="h-row"><?= Display::hi('plug', 'purple') ?>MCP server</h2>
      <p>Give Claude Code nine census tools in one line:</p>
      <?= $code('q2', 'claude mcp add --transport http aftermint ' . $mcp) ?>
    </article>
    <article class="panel">
      <span class="panel-icon"><?= Display::icon('embed') ?></span>
      <h2>Embeds</h2>
      <p>A live half-life card for your newsletter, one iframe:</p>
      <?= $code('q3', '<iframe src="' . $base . '/widget/launchpad/pump-fun" width="380" height="250" style="border:0" loading="lazy" title="Aftermint survival card"></iframe>') ?>
      <div class="embed-frame embed-frame-sm is-loading"><iframe src="<?= e(am_url('/widget/launchpad/pump-fun')) ?>" width="380" height="250" loading="lazy" title="Preview: launchpad card" onload="this.parentNode.classList.remove('is-loading')"></iframe></div>
      <a class="small" href="<?= e(am_url('/embed')) ?>">See every embed with a live preview</a>
    </article>
  </section>
</div>

<section class="section" id="endpoints" aria-labelledby="ep-h">
  <div class="container">
    <div class="section-head">
      <div><h2 id="ep-h" class="h-row"><?= Display::hi('terminal', 'blue') ?>Endpoints</h2><p>Base URL <span class="mono"><?= e($base) ?></span>. Responses are JSON with CORS open. Numbers are raw: seconds, shares from 0 to 1, USD.</p></div>
      <div class="share-actions"><a class="btn btn-ghost btn-sm" href="<?= e(am_url('/openapi.json')) ?>">OpenAPI spec</a><a class="btn btn-ghost btn-sm" href="<?= e(am_url('/llms.txt')) ?>">llms.txt</a></div>
    </div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th class="left" scope="col">Method</th><th class="left" scope="col">Path</th><th class="left" scope="col">Returns</th><th scope="col">Try</th></tr></thead>
      <tbody>
        <?php foreach ($endpoints as $ep): $try = $ep[0] === 'GET' && strpos($ep[1], '{') === false; ?>
          <tr>
            <td class="left"><span class="chip <?= $ep[0] === 'GET' ? 'chip-plain' : 'chip-grad' ?>"><?= $ep[0] ?></span></td>
            <td class="left mono small"><?= e($ep[1]) ?></td>
            <td class="left"><?= e($ep[2]) ?></td>
            <td><?php if ($try): ?><a href="<?= e(am_url($ep[1])) ?>" target="_blank" rel="noopener">Open</a><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</section>

<section class="section" id="examples" aria-labelledby="ex-h">
  <div class="container grid-2">
    <div>
      <h2 id="ex-h" class="h-row"><?= Display::hi('code', 'green') ?>Examples</h2>
      <p class="muted" style="margin:8px 0 16px">How long do Pump.fun tokens last this week?</p>
      <div class="tabs" data-tabs>
        <div class="seg" role="tablist" aria-label="Language">
          <button type="button" role="tab" aria-selected="true" data-tab-btn="curl">curl</button>
          <button type="button" role="tab" aria-selected="false" data-tab-btn="js">JavaScript</button>
          <button type="button" role="tab" aria-selected="false" data-tab-btn="py">Python</button>
        </div>
        <div data-tab-panel="curl"><?= $code('e1', 'curl -s "' . $base . '/api/launchpad/pump-fun?range=week" | jq \'.figures | {half_life, trading_after_1h, graduated}\'') ?></div>
        <div data-tab-panel="js" hidden><?= $code('e2', "const r = await fetch('" . $base . "/api/launchpad/pump-fun?range=week');\nconst { figures } = await r.json();\n" . 'console.log(`Half-life ${figures.half_life}, ${(figures.trading_after_1h * 100).toFixed(1)}% trade past 1 h`);') ?></div>
        <div data-tab-panel="py" hidden><?= $code('e3', "import requests\n\nf = requests.get('" . $base . "/api/launchpad/pump-fun', params={'range': 'week'}).json()['figures']\nprint(f\"Half-life {f['half_life']}, {f['trading_after_1h']:.1%} trade past 1 h\")") ?></div>
      </div>
    </div>
    <div>
      <h2 class="h-row"><?= Display::hi('search', 'blue') ?>Check a token from a script</h2>
      <p class="muted" style="margin:8px 0 16px">Status, age, launchpad, odds and security flags in one call.</p>
      <?= $code('e4', 'curl -s "' . $base . '/api/token/<MINT_ADDRESS>" | jq \'{name, alive, verdict, odds}\'') ?>
      <h3 style="margin:24px 0 8px;font-size:17px">A whole launch day as CSV</h3>
      <?= $code('e5', 'curl -o day.csv "' . $base . '/api/census.csv?date=2026-12-01"') ?>
    </div>
  </div>
</section>

<section class="section" id="mcp" aria-labelledby="mcp-h">
  <div class="container">
    <div class="section-head"><div><h2 id="mcp-h">MCP server</h2><p>Aftermint speaks the Model Context Protocol over Streamable HTTP at <span class="mono"><?= e($mcp) ?></span>. Read-only, no key. Add it to your AI tool and ask things like "which Solana launchpad's tokens last longest this week?"</p></div></div>
    <div class="grid-2">
      <div>
        <h3 class="docs-h3">Claude Code</h3>
        <?= $code('m1', 'claude mcp add --transport http aftermint ' . $mcp) ?>
        <details class="acc acc-tight"><summary><?= Display::icon('plug') ?>Cursor (~/.cursor/mcp.json)</summary><div class="acc-body"><?= $code('m2', "{\n  \"mcpServers\": {\n    \"aftermint\": { \"url\": \"" . $mcp . "\" }\n  }\n}") ?></div></details>
        <details class="acc acc-tight"><summary><?= Display::icon('plug') ?>VS Code (.vscode/mcp.json)</summary><div class="acc-body"><?= $code('m3', "{\n  \"servers\": {\n    \"aftermint\": { \"type\": \"http\", \"url\": \"" . $mcp . "\" }\n  }\n}") ?></div></details>
        <details class="acc acc-tight"><summary><?= Display::icon('plug') ?>Claude Desktop and stdio-only clients</summary><div class="acc-body"><?= $code('m4', "{\n  \"mcpServers\": {\n    \"aftermint\": { \"command\": \"npx\", \"args\": [\"-y\", \"mcp-remote\", \"" . $mcp . "\"] }\n  }\n}") ?></div></details>
      </div>
      <div>
        <h3 class="docs-h3">Tools</h3>
        <ul class="list-plain tool-list">
          <?php foreach (Tools::catalog() as $t): ?>
            <li><b class="mono"><?= e($t['name']) ?></b><span><?= e($t['description']) ?></span></li>
          <?php endforeach; ?>
        </ul>
        <h3 class="docs-h3">Raw JSON-RPC</h3>
        <?= $code('m5', "curl -s " . $mcp . " \\\n  -H 'Content-Type: application/json' \\\n  -H 'Accept: application/json, text/event-stream' \\\n  -d '{\"jsonrpc\":\"2.0\",\"id\":1,\"method\":\"tools/call\",\"params\":{\"name\":\"survival_odds\",\"arguments\":{\"launchpad\":\"pump-fun\",\"age_seconds\":600}}}'") ?>
      </div>
    </div>
  </div>
</section>

<section class="section" id="agent" aria-labelledby="ag-h">
  <div class="container grid-2">
    <div>
      <h2 id="ag-h" class="h-row"><?= Display::hi('chat', 'green') ?>Ask API</h2>
      <p class="muted" style="margin:8px 0 16px">The same engine as the Ask bubble on every page. Send the conversation, get a short answer computed from the census and live Coingecko data, with links and follow-up suggestions.</p>
      <?= $code('a1', "curl -s -X POST " . $base . "/api/agent \\\n  -H 'Content-Type: application/json' \\\n  -d '{\"messages\":[{\"role\":\"user\",\"text\":\"Which launchpad lasts longest?\"}]}'") ?>
    </div>
    <div id="rules">
      <h2 class="h-row"><?= Display::hi('info', 'gray') ?>Limits and credit</h2>
      <ul class="prose" style="margin-top:12px">
        <li>Responses are cached on the server for 10 seconds (live board) to 5 minutes (summaries). Please cache on your side too.</li>
        <li>The Ask API allows 30 questions per 10 minutes per visitor.</li>
        <li>Odds are census base rates for similar tokens, never predictions, and nothing here is financial advice.</li>
        <li>Anything you publish with this data: credit "Data provided by Coingecko, analysis by Aftermint".</li>
      </ul>
    </div>
  </div>
</section>
