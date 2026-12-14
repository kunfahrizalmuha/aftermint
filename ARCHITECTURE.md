# How Aftermint is built

Six diagrams, from the whole system down to one transaction. GitHub draws them from the text below: hover a
diagram and use its buttons to zoom in and drag it around, or open it full screen.

Everything runs in **one container on Railway**: the website and API, the Telegram bot and the census collector.
The data lives on one disk (a 500 MB volume). The numbers come from the **Coingecko Pro API**; Solana itself is read
for wallets and for the one transaction the site offers, Reclaim.

- [1. The whole system](#1-the-whole-system)
- [2. One request, from the internet to an answer](#2-one-request-from-the-internet-to-an-answer)
- [3. How the census is built, every 15 minutes](#3-how-the-census-is-built-every-15-minutes)
- [4. Checking a coin](#4-checking-a-coin)
- [5. Reclaim, step by step](#5-reclaim-step-by-step)
- [6. How it gets deployed](#6-how-it-gets-deployed)

## 1. The whole system

Who uses Aftermint, what runs inside the container, where the data is kept, and which outside services it reads.

```mermaid
flowchart TB
  subgraph people["People and apps"]
    direction LR
    browser["Web browser<br/>pages, Ask bubble, embeds"]
    wallet["Solana wallet<br/>Phantom, Solflare, Backpack"]
    tg["Telegram<br/>@aftermintbot"]
    agent["AI agents and developers<br/>JSON API, CSV, MCP"]
    blinkapp["Blink apps<br/>Solana Actions"]
  end

  subgraph railway["One container on Railway"]
    direction LR
    web["Website and API<br/>Apache + PHP 8.3"]
    collector["Census collector<br/>every 15 minutes"]
    bot["Telegram bot loop<br/>answers chats, alerts every 5 minutes, daily digest"]
  end

  subgraph disk["Volume, 500 MB"]
    direction LR
    db[("SQLite database<br/>census, early read, snapshots")]
    cache[("File cache<br/>recent Coingecko answers")]
  end

  subgraph outside["Outside services"]
    direction LR
    cg["Coingecko Pro API<br/>over 30 endpoints"]
    rpc["Solana network<br/>public RPC, with a fallback"]
    tgapi["Telegram Bot API"]
  end

  browser & agent & blinkapp --> web
  browser -- "asks the wallet to sign" --> wallet
  wallet -- "sends the signed Reclaim" --> rpc
  tg <--> tgapi
  bot <-- "long polling" --> tgapi
  web & collector & bot --> disk
  web & collector & bot --> cg
  web --> rpc
```

## 2. One request, from the internet to an answer

Every page and API call takes the same path. The checks on the way keep one visitor from using up the shared
Coingecko key or the Solana RPC for everyone else.

```mermaid
flowchart TD
  visitor(["Visitor, app or AI agent"]) --> edge["Railway edge<br/>HTTPS, puts the visitor address in X-Real-IP"]
  edge --> apache["Apache"]
  apache --> htaccess{"Private file?<br/>.env, database, code, tests"}
  htaccess -- "yes" --> deny["403, never served"]
  htaccess -- "no, a real file" --> static["CSS, JS, images, fonts"]
  htaccess -- "no, anything else" --> front["index.php<br/>body over 256 KB refused, odd characters removed"]
  front --> router["Router"]
  router --> pages["Pages<br/>HTML with plain words first"]
  router --> api["JSON API and Solana Actions"]
  router --> mcp["MCP server<br/>52 tools"]
  pages --> limits{"Under this visitor's limits?<br/>lookups, RPC calls, Ask, MCP"}
  api --> limits
  mcp --> limits
  limits -- "no" --> slow["429: wait a minute and try again"]
  limits -- "yes" --> cached{"Fresh copy in the cache?"}
  cached -- "yes" --> answer["Answer"]
  cached -- "no" --> fetch["Coingecko or Solana RPC"]
  fetch --> store["Saved in the cache"]
  store --> answer
```

## 3. How the census is built, every 15 minutes

The core of the project. Every new token on 16 Solana launchpads is seen twice: a first look about two hours after
launch, and the final measure once it is three days old.

```mermaid
flowchart TD
  timer(["Every 15 minutes<br/>start.sh"]) --> due["Find launch windows of 15 minutes<br/>that are now three days old"]
  due --> mf["Coingecko onchain megafilter<br/>one minute at a time, 16 launchpads"]
  mf --> check{"Does every pool belong<br/>to the minute asked for?"}
  check -- "no" --> mf
  check -- "yes" --> multi["Coingecko tokens/multi<br/>last trade, graduation, liquidity"]
  multi --> save[("Census in SQLite<br/>one row per token")]
  timer --> early["Early read<br/>windows about two hours old, for today's note"]
  early --> save
  save --> board["Survival board<br/>half-life, curves, odds"]
  timer --> market["Market pages<br/>sectors, treasuries, season and more"]
  board --> pages(["Pages, API, bot, MCP, videos, threads"])
  market --> pages
  disk{"Data folder near 480 MB?"} -. "yes: the collector pauses" .-> timer
```

## 4. Checking a coin

What happens between pasting an address and reading the answer.

```mermaid
sequenceDiagram
  actor You
  participant Page as Token page
  participant API as Aftermint API
  participant Cache as Cache
  participant CG as Coingecko Pro API
  participant DB as Census (SQLite)
  You->>Page: paste an address, press Check
  Page->>API: GET /api/token/{address}
  API->>Cache: fresh answer for this coin?
  alt in the cache
    Cache-->>API: saved answer
  else not yet
    API->>CG: token, pools, holders, trades, creator
    CG-->>API: data
    API->>Cache: keep it for a short while
  end
  API->>DB: how did coins like it do? same launchpad, same age
  DB-->>API: odds from thousands of real launches
  API-->>Page: still trading?, odds, risk 0 to 100, creator
  Page-->>You: the answer in plain words, every point explained
```

## 5. Reclaim, step by step

Every token a wallet ever held leaves an account that locks 0.0008 to 0.002 SOL. Reclaim closes the empty ones and sends
the SOL back. The server never holds a key and never signs: the wallet shows the transaction first.

```mermaid
sequenceDiagram
  actor You
  participant Page as Reclaim page or Blink
  participant API as Aftermint API
  participant RPC as Solana RPC
  participant Wallet as Your wallet
  You->>Page: connect the wallet
  Page->>API: which accounts are empty?
  API->>RPC: token accounts of this wallet
  RPC-->>API: list of accounts
  API-->>Page: N empty accounts, X SOL locked
  You->>Page: press Reclaim
  Page->>API: POST /api/actions/reclaim
  Note over API: up to 12 CloseAccount instructions, rent back to you,<br/>network fee set, one memo, under 800 bytes
  API->>RPC: simulate it first
  RPC-->>API: it would work
  API-->>Page: the unsigned transaction
  Page->>Wallet: please sign and send
  Wallet-->>You: shows exactly what it does
  You->>Wallet: approve
  Wallet->>RPC: send
  Page->>API: is it confirmed yet?
  API->>RPC: transaction status
  API-->>Page: confirmed
  Page-->>You: N accounts closed, X SOL back in your wallet
```

## 6. How it gets deployed

The code lives on GitHub. One command uploads it to Railway, which builds the Docker image and starts the container.
The Railway settings themselves are kept as code in `.railway/railway.ts`.

```mermaid
flowchart LR
  code["Code on GitHub<br/>kunfahrizalmuha/aftermint"] --> up["railway up"]
  seed["Census seed<br/>deploy/railway/seed"] --> up
  iac[".railway/railway.ts<br/>build, health check, restart, volume"] -- "railway config apply" --> settings["Railway service settings"]
  up --> build["Docker build<br/>php:8.3-apache"]
  settings --> build
  build --> start["start.sh"]
  start --> s1["Empty volume?<br/>load the census seed"]
  start --> s2["Write .env<br/>from Railway variables"]
  start --> s3["Start the Telegram bot loop"]
  start --> s4["Start the collector loop"]
  start --> s5["Start Apache<br/>health check on /robots.txt"]
  s1 --> vol[("Volume /app/data")]
  s3 --> vol
  s4 --> vol
  s5 --> live(["Live site<br/>aftermint-production.up.railway.app"])
```

Code map, for reading the source next to the diagrams:

| Part | Where |
| --- | --- |
| Front door, routing | `index.php`, `app/Router.php`, `.htaccess` |
| Pages and their views | `app/Pages.php`, `app/views/` |
| JSON API, Solana Actions | `app/Api.php`, `app/Solana.php` |
| MCP server and its tools | `app/Mcp.php`, `app/Tools.php` |
| Census and early read | `app/Census.php`, `app/Early.php`, `app/Stats.php`, `bin/collect.php` |
| Coin and wallet checks | `app/TokenCheck.php`, `app/Odds.php`, `app/WalletCheck.php`, `app/Risk.php`, `app/Creator.php` |
| Telegram bot | `app/Alerts.php`, `app/Bot.php`, `bin/telegram.php` |
| Coingecko client, cache, database | `app/CoinGecko.php`, `app/Cache.php`, `app/Db.php` |
| Public evidence for the claims | `app/Proof.php` (`/api/verify`, `/api/verify/survival`, `/api/health`), `Solana::preview` and `Solana::decode` (`/api/reclaim/preview`) |
| Limits and security helpers | `app/helpers.php` (`am_rate`, `am_client_ip`) |
| Container and deploy | `Dockerfile`, `deploy/railway/start.sh`, `.railway/railway.ts` |
| Tests | `tests/` (see [tests/README.md](tests/README.md)) and [AUDIT.md](AUDIT.md) |
