<p align="center">
  <img src="notes/readme-banner.gif" alt="Animated banner. Aftermint: will this Solana coin last? Half of 139,591 launches stopped trading within 2.2 minutes. A survival census of every Solana launchpad token, built on Coingecko data." width="100%">
</p>

<h1 align="center">Aftermint</h1>

<p align="center">
  <b>What happens to Solana tokens after launch, and where the Solana market is moving.</b><br>
  A census of every token from 16 Solana launchpads, the market around it, and the media made from it, in plain words, built on Coingecko data.
</p>

<p align="center">
  <a href="https://aftermint-production.up.railway.app"><img src="https://img.shields.io/badge/Live_site-Open_Aftermint-0a924b?style=for-the-badge" alt="Live site"></a>
  <a href="https://t.me/aftermintbot"><img src="https://img.shields.io/badge/Telegram-%40aftermintbot-229ED9?style=for-the-badge&logo=telegram&logoColor=white" alt="Telegram bot @aftermintbot"></a>
  <a href="https://aftermint-production.up.railway.app/blink"><img src="https://img.shields.io/badge/Solana-Reclaim_Blink-9945FF?style=for-the-badge&logo=solana&logoColor=white" alt="Solana Reclaim Blink"></a>
  <a href="https://aftermint-production.up.railway.app/docs"><img src="https://img.shields.io/badge/API_%2B_MCP-free%2C_no_key-171D26?style=for-the-badge" alt="Free API and MCP server"></a>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Data-Coingecko_Pro_API-8DC63F?style=flat-square" alt="Data: Coingecko Pro API">
  <img src="https://img.shields.io/badge/Track-Analytics%2C_Data_%26_Media-2F6FDE?style=flat-square" alt="Track: Analytics, Data and Media">
  <img src="https://img.shields.io/badge/Superteam_Earn-Long_Tail_hackathon-D9622B?style=flat-square" alt="Superteam Earn Long Tail hackathon">
  <img src="https://img.shields.io/badge/version-2.5.7-535861?style=flat-square" alt="Version 2.5.7">
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-535861?style=flat-square" alt="License: MIT"></a>
  <a href="AUDIT.md"><img src="https://img.shields.io/badge/Audit-every_claim_tested-0a924b?style=flat-square" alt="Audit: every claim tested"></a>
  <a href="AUDIT.md#security-review"><img src="https://img.shields.io/badge/Security_review-45_findings_fixed-0a924b?style=flat-square" alt="Security review: 45 findings fixed"></a>
</p>

## At a glance

| | |
| --- | --- |
| **Try it** | [Live site](https://aftermint-production.up.railway.app), [How it works, in plain words](https://aftermint-production.up.railway.app/how-it-works), [Check a token](https://aftermint-production.up.railway.app/token/13qp25B4TbLcFeYY1Rs27mug1fYKDmfCqkzfj9uwpump), [Telegram bot](https://t.me/aftermintbot), [Reclaim Blink](https://aftermint-production.up.railway.app/blink) |
| **Census** | Every token from 16 Solana launchpads, each checked again three days after launch: over 375,000 by December 13, 2026, growing by about 40,000 a day. In the first four days (December 1 to 4, 139,591 launches, the figure in the banner), half stopped trading within 2.2 minutes and 2.0% still had real liquidity. |
| **Analytics** | 40 pages in five groups: launches, market, onchain, money, research. Every number live. |
| **Data** | 25 datasets with their Coingecko endpoints, a free JSON API with an OpenAPI spec, a CSV per launch day, an MCP server with 52 tools. |
| **Media** | X threads that are new on every refresh, a 60 second video recap, share images, 11 live embeds, and [@aftermintbot](https://t.me/aftermintbot): the whole site in Telegram, in groups and inline. |
| **Solana** | Wallet connect, a Reclaim transaction that closes empty token accounts and returns the rent, Solana Actions and Blinks. Sent and confirmed end to end on Solana devnet, through the Blink and through the web page. |
| **Built with** | PHP, SQLite and plain JavaScript, no framework and no build step; one Docker container on Railway runs the site, the collector and the bot. Six diagrams you can zoom and drag, from the whole system down to one Reclaim transaction: [ARCHITECTURE.md](ARCHITECTURE.md). |
| **Proof** | [/api/verify](https://aftermint-production.up.railway.app/api/verify) lists every headline claim with its value now and the URLs that prove it, in a browser, with no key and no wallet: the half-life [recounted from the census rows](https://aftermint-production.up.railway.app/api/verify/survival), the [Reclaim transaction decoded and checked](https://aftermint-production.up.railway.app/api/reclaim/preview), a [Reclaim confirmed on mainnet](https://explorer.solana.com/tx/49HT3y6Cn4BdTTwnKtE35ziCSjMK7JPqSuQfRQQ135dn2AaxvGdhNizzTxVpxAb6afx5cXmvSxCAURXEL5rUDioe) and the [collector's health](https://aftermint-production.up.railway.app/api/health). [AUDIT.md](AUDIT.md) has every claim with its evidence and the command to check it again. An independent script cross-checks the live site against Coingecko and Solana (23 of 23), seven more Reclaim transactions are confirmed on Solana devnet, and four rounds of review (code, a black-box test of the live site, a mainnet report, an automated outside checker) found 45 issues, all fixed. The test scripts are in [tests/](tests/). |
| **Code** | https://github.com/kunfahrizalmuha/aftermint |

## Try it in 2 minutes

No install and no key: everything below runs on the live site and was checked on December 13, 2026.

1. **One coin, in plain words.** Open a [token check](https://aftermint-production.up.railway.app/token/13qp25B4TbLcFeYY1Rs27mug1fYKDmfCqkzfj9uwpump) of a coin from the census, or paste any Solana token address on the [homepage](https://aftermint-production.up.railway.app) (its "No coin in mind?" link opens a coin from this week's census). It says whether the coin still trades, how coins like it usually end up, a risk read with every point explained, and who created it.
2. **What happens to new coins.** The [survival board](https://aftermint-production.up.railway.app/survival) shows how long launches last on each launchpad; the [live board](https://aftermint-production.up.railway.app/live) shows launches as they happen, each with the odds for a coin like it. New to crypto? Start with [How it works](https://aftermint-production.up.railway.app/how-it-works), or take the [guided tour](https://aftermint-production.up.railway.app/tour).
3. **Solana, without signing anything.** On [Reclaim](https://aftermint-production.up.railway.app/reclaim), paste any wallet address to see the SOL locked in its empty token accounts. Connecting a wallet lets it close them: the wallet shows the transaction before anything is sent. The same action is a [Blink](https://aftermint-production.up.railway.app/blink). Testing with a fresh wallet that has no empty accounts? [/api/reclaim/preview/{your wallet}](https://aftermint-production.up.railway.app/api/reclaim/preview) shows the exact transaction built for a public wallet that has some, every instruction decoded and six safety checks run, and [this one](https://explorer.solana.com/tx/49HT3y6Cn4BdTTwnKtE35ziCSjMK7JPqSuQfRQQ135dn2AaxvGdhNizzTxVpxAb6afx5cXmvSxCAURXEL5rUDioe) was built by the live Blink and confirmed on mainnet.
4. **Media made from the data.** The [thread studio](https://aftermint-production.up.railway.app/threads) writes a new X thread from live numbers on every press; the [recap](https://aftermint-production.up.railway.app/recap) plays the 60 second video of the day.
5. **Telegram.** Send a token address to [@aftermintbot](https://t.me/aftermintbot), or try the bot's screens in the browser on [/alerts](https://aftermint-production.up.railway.app/alerts).
6. **The data, from a terminal.** A free JSON API ([reference](https://aftermint-production.up.railway.app/docs)) and an MCP server with 52 tools; add `https://aftermint-production.up.railway.app/mcp` to any MCP client.

   ```bash
   curl -s https://aftermint-production.up.railway.app/api/token/DezXAZ8z7PnrnRJjz3wXBoRgixCa6xjnB7YaB1pPB263
   curl -s https://aftermint-production.up.railway.app/api/board
   curl -s -X POST https://aftermint-production.up.railway.app/mcp -H "Content-Type: application/json" -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'
   ```
7. **Check that it is real.** In a browser: [/api/verify](https://aftermint-production.up.railway.app/api/verify) lists each claim with the URLs that prove it, and [/api/verify/survival](https://aftermint-production.up.railway.app/api/verify/survival) recounts the half-life from the census rows, links the raw CSV of every day and gives random tokens to open on GeckoTerminal. From a terminal: one script with no dependencies (Python 3) reads the live site, Coingecko and Solana on its own and compares them. Without a key, 19 checks run and pass and the Coingecko comparison is skipped; with a Coingecko key, all 23 run. A second script recounts the half-life from the public CSVs with none of the app's code. The evidence for every claim is in [AUDIT.md](AUDIT.md).

   ```bash
   git clone https://github.com/kunfahrizalmuha/aftermint && cd aftermint
   python tests/verify_live.py                              # no key: 19 passed, 1 skipped
   COINGECKO_API_KEY=CG-... python tests/verify_live.py     # with a key: 23 passed
   python tests/check_census.py                             # the half-life, recounted from the CSVs
   ```

To run it on your own machine instead, see [Run it on your machine](#run-it-on-your-machine).

## Contents

1. [Try it in 2 minutes](#try-it-in-2-minutes)
2. [What it is](#what-it-is)
3. [In plain words](#in-plain-words)
4. [Screenshots](#screenshots)
5. [Who it is for](#who-it-is-for)
6. [How it fits the track: Analytics, Data & Media](#how-it-fits-the-track-analytics-data--media)
7. [Features](#features)
   - [Launch survival, sectors, embeds, treasuries and the daily recap](#launch-survival-sectors-embeds-treasuries-and-the-daily-recap)
   - [Solana market structure: season, DEX share, real volume, supply and NFTs](#solana-market-structure-season-dex-share-real-volume-supply-and-nfts)
   - [Token and NFT pages, stablecoins, staking, perps and where SOL trades](#token-and-nft-pages-stablecoins-staking-perps-and-where-sol-trades)
   - [Read, watch and share: reports, stories and research tools](#read-watch-and-share-reports-stories-and-research-tools)
   - [Real-world assets, other chains, market mood and plain-language terms](#real-world-assets-other-chains-market-mood-and-plain-language-terms)
   - [Analytics, Data and Media as the site's shape, and the thread studio](#analytics-data-and-media-as-the-sites-shape-and-the-thread-studio)
   - [Why it moved, risk read, creators, Blinks, the Telegram bot and search](#why-it-moved-risk-read-creators-blinks-the-telegram-bot-and-search)
8. [What is in it](#what-is-in-it)
9. [How it is built](#how-it-is-built)
10. [How Coingecko API is used](#how-coingecko-api-is-used)
11. [How Solana is used](#how-solana-is-used)
12. [API and MCP server](#api-and-mcp-server)
13. [Method in short](#method-in-short)
14. [Run it on your machine](#run-it-on-your-machine)
15. [Verify it yourself](#verify-it-yourself)
16. [Setup](#setup)
    - [Host it free on one small server](#host-it-free-on-one-small-server)
17. [Brand](#brand)
18. [Project layout](#project-layout)
19. [Versions](#versions)
20. [Notes](#notes)
21. [License](#license)

## What it is

Aftermint is a census of every token launched on 16 Solana launchpads. Each launch is measured once it is three days old: did it ever trade again, when was its last trade, did it graduate, does it still have real liquidity. On top of that census sit a live launch board with a reality check on every card, a daily note that exists for today too, and the Solana market around the launches: sector rotation, a Solana Season Index, SOL against the market, a trending study, new listings, DEX share, a wash trading volume check, stablecoins and liquid staking on Solana, holder concentration, where SOL trades, perps and funding, supply overhang, NFTs, the public companies that hold SOL, and a 60 second daily recap you can download as a video. Every token and NFT collection has its own page. To read, watch and share: a weekly report written from the data (email HTML, Markdown, RSS), data stories, a market heatmap and eleven live embeds. To research: a screener, a compare tool, risk and beta to SOL, road to all-time high, holder growth and a watchlist. A homepage ties it together with a live number from every page. Token and wallet checks, a Reclaim transaction that closes empty token accounts (also a Solana Action and Blink), a free API, an MCP server with 52 tools, and an Ask bubble that answers from the data. The site is organized in three parts, after the track: **Analytics** (what is happening, measured), **Data** (every dataset, its Coingecko source and freshness, free to take away) and **Media** (X threads that are new on every refresh, a daily video, share cards and embeds).

Built for the Superteam Earn Long Tail hackathon, track "Analytics, Data & Media with Coingecko Data". Version 2.5.7, December 15, 2026 (see [Versions](#versions)).

## In plain words

- **The problem:** anyone can create a new coin on Solana in about a minute. Tens of thousands appear every day, and half of them stop being traded within a few minutes. A buyer cannot tell which ones will last.
- **What Aftermint does:** it follows every new coin from its first minute and checks it again three days later. Then it answers in short sentences with real numbers: is this coin still traded, how do coins like it usually end up, and what are its warning signs.
- **How you use it:** paste a coin's address on the website or in the Telegram bot (@aftermintbot). You can also ask a question in normal words, like "Is it altseason?".
- **Where the numbers come from:** Coingecko's data, read through its API every few minutes. Every sentence is a template filled with a real number, so nothing is invented by an AI.
- **Start here:** `/how-it-works` explains the product, the steps and the ten words you will meet, with no crypto knowledge needed. Every page opens with an "In plain words" box that says what question it answers.

> Half of the 43,774 tokens launched on Solana launchpads on December 1, 2026 stopped trading within 2.4 minutes. Of 100 typical launches, 36 never traded again after their first minute and fewer than 1 still did $1,000 of daily volume three days later.
> (Census on the live site on December 7, 2026, counting from December 1: 139,591 tokens across 307 fifteen-minute launch windows, December 1 to 4. Half-life over the whole census: 2.2 minutes. Only 2.0% still had real liquidity, trading with $1,000 or more in their pools, three days after launch. The census grows by about 40,000 tokens a day, so the live numbers on the site are higher.)

## Screenshots

Taken from the live site on December 15, 2026.

<p align="center"><b>Check a coin: type its name, pick it, read the answer</b><br><img src="notes/screenshots/check-a-coin.gif" alt="Animation of the homepage. Under the headline Half of new Solana coins stop trading within 2 minutes, someone types PROJECT VIDA into the search box and picks its Pump.fun launch from the list. Its page answers: still trading 12 days after launch, it has outlived 99% of Pump.fun tokens, and 84% of coins like it were still trading a day later, with a note on how these odds work."></p>

<table>
<tr><td width="50%" valign="top"><b>Homepage, led by the census finding</b><br><img src="notes/screenshots/homepage.png" alt="Homepage: the headline says half of new Solana coins stop trading within 2 minutes, with a box to type a coin name or address, today's numbers for Solana, a ticker of the day's movers and the three parts Analytics, Data and Media"></td><td width="50%" valign="top"><b>How it works, in plain words</b><br><img src="notes/screenshots/how-it-works.png" alt="How it works page: the short version in three numbers, four things you can do on the site, and five steps from a new coin to its odds"></td></tr>
<tr><td width="50%" valign="top"><b>Survival board: how long new coins last</b><br><img src="notes/screenshots/survival-board.png" alt="Survival board: half of the 48,827 coins launched on December 11 stopped trading within 1.8 minutes, a chart of the share still trading for each launchpad with the halfway point marked, and a table of how many were still trading at each moment"></td><td width="50%" valign="top"><b>Token check: one coin against its launchpad</b><br><img src="notes/screenshots/token-check.png" alt="Token check for PROJECT VIDA: still trading 12 days after launch and older than 99% of Pump.fun tokens, its last trade, the odds for coins like it, a value chart and its market numbers"></td></tr>
<tr><td width="50%" valign="top"><b>Live launch board: new coins and their odds</b><br><img src="notes/screenshots/live-board.png" alt="Live board: three columns of coins just launched, close to graduating and just graduated, each card with how often coins like it lasted a day or three days, and a warning on a lookalike name"></td><td width="50%" valign="top"><b>Telegram bot, running in the page</b><br><img src="notes/screenshots/telegram-bot.png" alt="The real Telegram bot in the browser: a pasted token address returns its card with the odds for coins like it, its warning signs and buttons"></td></tr>
<tr><td width="50%" valign="top"><b>Reclaim Blink: one Solana button</b><br><img src="notes/screenshots/blink.png" alt="Blink page: the Reclaim button as a post or a wallet would show it, the address apps read, and what it closes and never touches"></td><td width="50%" valign="top"><b>Wallet check: what happened to a wallet's coins</b><br><img src="notes/screenshots/wallet-check.png" alt="Wallet check for the site's example wallet: 90% of the tokens it traded are dead, its profit and loss, the SOL it can get back from its empty token accounts, and every token it traded"></td></tr>
<tr><td width="50%" valign="top"><b>Sector rotation: which kinds of coins are growing</b><br><img src="notes/screenshots/sector-rotation.png" alt="Sector rotation: this week's biggest gain and loss, and bars with each sector's share of Solana token value 30 days ago, 7 days ago and now"></td><td width="50%" valign="top"><b>Treasury companies: where each one breaks even</b><br><img src="notes/screenshots/treasury-tracker.png" alt="All 22 public companies that hold SOL, each with the SOL price it needs to break even against today's price, and a slider to try other prices"></td></tr>
</table>

<p align="center"><b>Ask, on a phone</b><br><img src="notes/screenshots/ask-mobile.png" alt="Ask on a phone: asked how long new coins last, it answers from the census with the half-life of the December 11 launches and a link to the survival board" width="320"></p>

## Who it is for

- **Traders** deciding whether a fresh token is worth a look: the token check and live board put a base rate next to every token ("11% of Pump.fun tokens this age were still trading a day later").
- **Writers and analysts** who post market notes: the thread studio writes a ready-to-post X thread on any topic from live numbers, a different version on every refresh so two people rarely post the same one; every launch day has a written note, including today, plus embeddable live cards and a CSV.
- **Builders and AI agents**: a free JSON API and an MCP server expose the same numbers.

## How it fits the track: Analytics, Data & Media

The site is built the same way. The header opens with **How it works** (the plain-words guide), then three menus, **Analytics**, **Data** and **Media**, then **Live**; the homepage has one section for each part, introduced by three cards right under the headline.

| Part of the track | What Aftermint ships |
| --- | --- |
| **Analytics** | A launchpad survival study run as a live dashboard: Kaplan-Meier survival curves, half-life, graduation, real liquidity, launch hours and themes for every Solana launchpad, any launch day selectable. One level up: sector rotation, a season index against SOL, DEX share, a wash trading check, supply overhang, NFT floors and a treasury company stress tracker. A live board where every token carries a census base rate. |
| **Data** | A census of every launchpad token since December 1 (139,000+ on December 7, about 40,000 more each day) measured three days after launch and re-checked at day 7, 14 and 30, an early read for today, daily snapshots of sector shares, the season index, DEX share, wash share, supply and NFT totals, a CSV per launch day, a free JSON API with an OpenAPI spec, and an MCP server with 52 tools so AI agents can query all of it. A data catalog (`/datasets`) lists all 25 datasets with the Coingecko endpoints each reads, how often it refreshes and when it last did, read live. |
| **Research tools** | A screener over every Solana token with 14 columns and CSV export, a compare tool for up to four tokens with plain-language takeaways, risk and beta to SOL, road to all-time high, holder growth (accumulation or exit), a market heatmap and a personal watchlist. |
| **Media** | A thread studio (`/threads`) that writes a ready-to-post X thread from live numbers on six topics or any launch day, a new version on every refresh. A weekly report written from the data, ready to paste as email HTML or Markdown and delivered by RSS. Data stories that walk through one question chart by chart with what each chart means. A 60 second video recap of the Solana market, drawn in the browser and downloadable as MP4 or WebM. A written note for every launch day, a weekly sector note and a "what it says" note on every market page, with ready-to-post X threads. One click "Download image" cards (1200 x 675 PNG) on every page. Eleven live embeds for newsletters and blogs (survival curve, token charts, launchpad, token and census cards, season gauge, sector mix, market heatmap, stablecoins, treasury companies), each with a live preview. |

## Features

Every feature, grouped by what it does, with the page where you find it.

### Launch survival, sectors, embeds, treasuries and the daily recap

The organizer's suggested projects for this track, all built.

| Feature | Where it is |
| --- | --- |
| Launchpad survival study: how many tokens still have real liquidity after 7 and 30 days, by launchpad | `/survival`, `/launchpads` and every `/launchpad/{slug}`: survival curves, half-life, graduation, and "real liquidity" (still trading with at least $1,000 in its pools) at day 3, 7 and 30. Day 3 is measured for every launch; day 7 and 30 come from re-checks and show "pending, first result Dec 7 / Dec 30" until enough launches are that old. |
| Narrative rotation tracker: which Solana sectors are taking share week on week, with a weekly note | `/sectors`: AI, DePIN, payments, RWA, memes, DeFi, gaming and infrastructure as a share of Solana token market cap, now against 1, 7 and 30 days ago, returns, share of volume, top tokens, movers, and a weekly note plus X thread written by the code. Shares are stored daily from the first run. |
| Live chart embeds: price, liquidity and holder charts for writers | `/embed`: survival curve, token market cap, price and holders charts, launchpad, token and census cards. One iframe each, live data on every load, with a builder. |
| Treasury company risk tracker | `/treasuries`: every public company holding SOL, its average cost (reported, or rebuilt from its filings), how far SOL must rise for it to break even, mNAV, a stress level from public facts, and every purchase or sale with a link to the filing. A slider moves the SOL price and shows who is under water at any price. |
| Daily market recap generator: 60 second video or X thread | `/recap`: SOL, the biggest Solana movers, where the volume went, sector moves, launches so far today, fresh graduations and treasury stress, as a 60 second video (play it, or download MP4/WebM) and as an X thread. Coingecko's AI Coin Insights is not part of the key used here, so the recap does not use it. |

### Solana market structure: season, DEX share, real volume, supply and NFTs

| Feature | Where it is |
| --- | --- |
| Solana Season Index: are Solana tokens beating SOL? | `/season`: share of the 50 largest Solana-native tokens that beat SOL over 7, 30 and 200 days (75+ token season, 25 or less SOL season), an equal-weight basket against SOL over 7 days from Coingecko sparklines, every token ranked against SOL, by sector, and stored every day. |
| Solana DEX share | `/dexes`: the 200 busiest Solana pools of the day grouped by DEX: volume, liquidity, average trade, turnover, and who carries SOL and stablecoin flow versus new-token flow. |
| Is the volume real? A wash trading check | `/volume`: for each of those pools, unique wallets, trades per wallet, volume per wallet and liquidity turnover, five signals (lookalike token, a handful of wallets, few wallets, bot churn, high turnover), a verdict per pool and the share of token-pool volume that looks washed. Two Coingecko data quirks are disclosed instead of used as signals. |
| Supply overhang | `/supply`: market cap against fully diluted value for every Solana token tracked: how much value is not circulating yet, by sector and by token, the lowest-float tokens, and how low-float tokens moved over 30 days compared with fully circulating ones. |
| Solana NFT pulse | `/nfts`: the top Solana collections on Coingecko with floors in SOL and in dollars side by side, market cap, 24 hour volume, sales, owners and the biggest floor moves. |

### Token and NFT pages, stablecoins, staking, perps and where SOL trades

| Feature | Where it is |
| --- | --- |
| Token profiles | `/coin/{id}`: every token gets its own page (no links out to other sites): price, market cap, 90 day price, market cap and "against SOL" charts, performance, supply and float, and for Solana tokens the holder split, mint and freeze authority and busiest pools. |
| NFT collection pages | `/nft/{id}`: floor in SOL and in dollars, 90 day floor, volume and market cap charts, owners, sales, all-time high, and the collection's links. The NFT pulse links here. |
| Stablecoins on Solana | `/stablecoins`: the dollars of each stablecoin that actually live on Solana, read from each Solana mint, its share of the coin's whole supply, its peg and its DEX volume, recorded daily. |
| Liquid staking | `/staking`: SOL held in every Solana liquid staking token, market share, SOL exchange rate, and the staking yield implied by its price against SOL over a year. |
| Perps and funding | `/perps`: open interest, volume and funding on SOL and Solana token perpetuals across Binance, Bybit, OKX, Hyperliquid, Gate and MEXC, and open interest against market cap. |
| Where SOL trades | `/sol-markets`: SOL volume, 2% order book depth and spread on every exchange, quote currencies, SOL flow on Solana DEXes, and a "volume without depth" check. |
| SOL against the market | `/dominance`: SOL's share of the crypto market over a year, and SOL priced in BTC and ETH. |
| Trending, then what? | `/trending`: Coingecko's trending coins, NFTs and categories, and a running study of the price 24 and 72 hours after a coin first trends. |
| New listings | `/listings`: the 200 latest Coingecko listings by home chain, and how every Solana listing has traded since its first price. |
| Holder concentration | `/holders`: holders and the share of supply in the top 10, 20 and 40 wallets for the 40 largest Solana tokens, with mint and freeze authority. |

### Read, watch and share: reports, stories and research tools

The track asks for insight, not just numbers. Every one of these says what the numbers mean.

| Feature | Where it is |
| --- | --- |
| Weekly report (newsletter) | `/weekly`: the Solana week in one read, rebuilt daily from every dataset: a five-point summary, then one section per topic with a "What it means" line. One click copies it as email-safe HTML or Markdown; `/weekly.md` and the RSS feed `/feed.xml` (weekly issue, daily recap, daily notes) let newsletter tools pull it automatically. |
| Data stories | `/stories`: "The first hour decides", "The SOL treasury trade, under water", "Where Solana's money waits", "The listing hangover". Fixed words, live numbers, a chart per chapter and what it means. |
| Market heatmap | `/heatmap`: every Solana token as a box sized by market cap, grouped by sector, colored by its 24 hour, 7 day or 30 day move; a taller layout on phones; each box opens its token page. |
| Screener | `/screener`: every Solana token with price moves, performance against SOL, market cap, circulating share, turnover, distance from the high, beta, top 10 holders and perps open interest. Filters, sorting, CSV export. |
| Compare | `/compare?ids=bonk,dogwifcoin`: up to four tokens, 90 days of price from the same start, every key number side by side, and written takeaways (who did best, who is furthest from its high, who has the most supply still to come, where holders are most concentrated). |
| Risk and beta to SOL | `/risk`: beta, correlation and volatility of every token against SOL from 4-hour prices; a scatter of beta against the week's return; the amplifiers and the tokens that go their own way; medians by sector. |
| Road to all-time high | `/drawdowns`: how far every token is below its high, what it needs to rise to get back, by sector, and the tokens closest to and furthest from their highs. |
| Holder growth | `/holder-growth`: 30 days of holder counts for the 40 largest Solana tokens against their price: accumulation (more holders, lower price), momentum, distribution, or exit. |
| Watchlist | `/watchlist`: a personal list stored only in the browser, with price, a 90 day sparkline, performance against SOL, distance from the high and one line on what it means. |
| More live embeds | Season gauge, sector mix, market heatmap, stablecoins on Solana and treasury companies, each in the `/embed` gallery with a live preview and in the builder. |

And a **homepage** (`/`) that brings it together: "Today on Solana" (SOL, launches so far, graduations, season index, top sector, busiest DEX, treasuries), a ticker of the day's movers, the census headline with its survival curve, a card with a live number for every page, the newest launches, the market mix, and where every number comes from.

### Real-world assets, other chains, market mood and plain-language terms

| Feature | Where it is |
| --- | --- |
| Real-world assets on Solana | `/rwa`: every tokenized stock, treasury fund, gold token and credit token Coingecko tracks with a Solana mint. Value on Solana is the coin's market cap times the share of its supply minted on Solana (a mint can hold tokens that are not circulating, so the value never exceeds the market cap). By asset type, by token, Solana's share of all RWA, recorded daily. |
| Solana against other chains | `/chains`: DEX volume, trades, average trade size, turnover and new pools in the 100 busiest pools of Solana, Ethereum, Base, BNB Chain, Arbitrum and Sui, the same measure on every chain; SOL against other base chain coins over 24 hours to a year. |
| Narratives map | `/narratives`: every Coingecko category with $50M+ market cap as a treemap colored by the day's move, leaders and laggards, the hottest for their size (volume against market cap) and the Solana narratives. Chain ecosystems, architecture groups and indexes are left out. |
| Market mood | `/mood`: a 0 to 100 reading of the Solana market from five published inputs (SOL trend, breadth, tokens up today, OI-weighted funding, launch activity against the week), each shown with its raw value and scale. Recorded daily. |
| What moved SOL today | `/today`: SOL's 24 hour move split into the part bitcoin explains (beta from 90 daily returns) and SOL's own part, with the sectors and tokens that led and lagged. |
| Correlation matrix | `/correlations`: the 15 largest Solana tokens with bitcoin, ether and SOL, every pair from 4-hour returns over a week, the pairs that move most together and most apart. Bitcoin and ether are fetched in the same batch as the Solana universe so the hours line up. |
| Treasury league | `/treasury-league`: public companies holding SOL, bitcoin and ether side by side: value, share of supply, average reported cost, profit or loss and how many are under water. |
| Sector deep dives | `/sector/{defi, memes, infra, gaming, depin, rwa, payments, ai}`: every token in a sector with 24 hour, 7 and 30 day returns, distance from the high, beta, float and top 10 holders, how many beat SOL this week, and the sector's share over time. |
| Token research notes | `/report/{coingecko_id}`: an automatic written note on any token (who it is, price and trend, 90 days against SOL, risk, supply, holders, liquidity, leverage) with a "what to watch" list. Copy as Markdown, `/report/{id}.md`, or print to PDF. |
| TV mode | `/tv`: a full-screen dashboard that rotates through ten slides (mood, SOL today, launches, season, sectors, movers, capital on Solana, chains, trending, narratives), refreshes itself every 10 minutes, keyboard controls. |

And **every short form on the site is explained**: "24 h", "2.4 min", "$1.2M", "1.5x", "OI", "FDV", "ATH", "LST", "DEX", "mNAV" and about 50 more carry a dotted underline and an instant bubble with the full words ("24 hours", "$1.2 million", "open interest: the value of open futures positions"), on every page and on content that loads later. `/glossary` lists 71 terms in plain words, searchable, each with a link to where it is used; the Ask bubble and the `glossary` MCP tool answer "what is FDV?" from the same list.

### Analytics, Data and Media as the site's shape, and the thread studio

| Feature | Where it is |
| --- | --- |
| Three parts | The header menus are Analytics (40 pages in five columns: launches, market, onchain, money, research), Data and Media, between How it works and Live. The homepage opens with one card per part and then one section per part, each with a live number on every card. |
| Statements | `app/Statements.php` writes about 60 short, true sentences from the cached datasets behind the pages (no extra Coingecko calls), each in two or three wordings and tied to the page its number comes from: "Half of the 43,774 tokens launched on Solana launchpads on Dec 1 stopped trading within 2.4 minutes." Statements that need a subject carry it, so each can be posted alone. |
| Thread studio | `/threads`: pick launches, market, sectors, onchain, money, everything, or one launch day. A version picks an opening statement, three to six more (one per idea, at most two per topic in a mix), one wording for each, a numbering style and a closing line with the source page and @coingecko. Press New thread for another version; "Link to this version" reproduces it exactly (`?v=`). Every post shows its character count and a link to its source. Below the thread, every statement in the topic can be copied or posted on its own. |
| New thread everywhere | The thread on `/daily`, `/daily/{date}`, `/recap` and `/sectors` is a fresh version for every reader with the same New thread button. (This also fixed "Post the first part on X", which only worked on `/daily` before.) |
| One statement on the homepage | The Media section shows one true statement with Another statement, Post on X and Copy. |
| Data catalog | `/datasets`: 25 datasets, each with what it holds, its Coingecko endpoints, its refresh schedule and its last update read live, a page link and a JSON link; the CSV of every census token per launch day; the JSON API, MCP and feeds side by side. |
| API, MCP, Ask | `/api/thread?topic=&v=&date=`, `/api/statements?topic=`, `/api/statement`; MCP tools `x_thread` and `statements`; the Ask bubble answers "give me a thread about sectors" or "give me a statement on launches". |

### Why it moved, risk read, creators, Blinks, the Telegram bot and search

| Feature | Where it is |
| --- | --- |
| Why it moved | `/why`: the day's biggest Solana movers ($5M+) with the reasons the data shows, each with its numbers: how much of the move the market explains (beta to SOL), the sector's day, turnover against the sector's usual, trending, listing age, all-time high, buy share in its busiest pool, and every $1,000+ trade Coingecko returns. This replaces AI Coin Insights, which this key cannot reach; no model writes these. Also on `/recap` and in the thread studio. |
| What changed today | `/changes`: every dataset compared with the day before by fixed, published rules (launch half-life and pace, sector share, season, mood, SOL's own move, stablecoins below peg, staking, perps, DEX share, wash-like volume, chains, treasury companies, the biggest mover). Kept per day in SQLite, so the feed builds a history. |
| Creator check | Token pages show who created the token (Coingecko `developer_address`), how much of the supply it still holds, and its other launchpad tokens: taken from the creator wallet's trading history and counted only when Coingecko's own record names the same creator. |
| Risk read | Every token page has a 0 to 100 score with every point explained: census base rate for its launchpad and age, mint and freeze authority, top 10 holders, creator share, liquidity, an empty post-graduation pool, honeypot flag, lookalike name. A checklist, not a prediction. |
| Token Blinks | Every token page is also a Solana Action (`/api/actions/token/{mint}`, matched by `/actions.json` for `/token/*`): the card shows its survival, census odds and risk read as a generated SVG, with the Reclaim button. |
| Survivor holders | `/survivors`: for the latest final census day, the top 25 holders of the 60 busiest survivors, with pools, bonding curves and other program accounts removed by an ed25519 curve check (program-derived addresses have no private key). What is left: wallets that keep showing up among the holders of the launches that lasted. |
| Telegram bot | [@aftermintbot](https://t.me/aftermintbot), `/alerts` and `app/Alerts.php`. Paste a token address for a card (survival, census odds, price, liquidity, holders, risk read) with buttons for the risk details, the creator check, watch, the full page and the token Blink; paste a wallet for its launch record and the SOL it can reclaim, with the Reclaim Blink. `/watch` sends a message when a token stops trading, trades again, graduates, drops under $1,000 of liquidity or moves 50%. `/why`, `/changes`, `/fact`, `/reclaim`, `/daily` (a daily digest). Every screen is one message: buttons edit it in place and a new menu replaces the old one. Works in groups: as an admin it answers every pasted address, and the group shares one watchlist and digest that only its admins change. The whole site is in it too (`app/Bot.php`): `/explore` opens every page of the navigation with its live numbers, `/ask` (or any plain text in a chat) answers from the same engine as the Ask bubble, `/thread` writes an X thread, `/data` lists the 25 datasets with their JSON endpoints and a CSV per day, plus survivor holders, sector notes, research notes, the glossary and the tour. Every page links to its screen in the bot (`t.me/aftermintbot?start=...`), inline mode shares a token card in any chat (`@aftermintbot <address>`), and `/alerts` runs the real bot screens in the browser (`/api/bot`). Live replies with `php bin/telegram.php` (long polling) or, on hosting where nothing can stay running, `php bin/telegram.php --webhook` (Telegram posts to `/api/telegram` with the secret in its `X-Telegram-Bot-Api-Secret-Token` header; `--status` shows delivery); otherwise the collector polls. |
| Statement embed | `/widget/statement`: a live card for newsletters that rotates through true statements, each with its source link. In the embed builder. |
| Quick search | The header box (and Ctrl+K or Cmd+K) finds pages, Coingecko coins on Solana, census tokens by name or symbol, and glossary terms, and still checks any pasted address. |
| Guided tour | `/tour`: seven stops with a live number each, in the order and at the timestamps of the 2 minute 53 second demo video, with the narration for each scene. |

## What is in it

- **Homepage** (`/`): a live summary of everything below, with a search box for any token or wallet.
- **Survival board** (`/survival`): the headline finding, the survival curve with the half-life point marked and the number at risk under it, a "picture 100 tokens" waffle chart, a sortable launchpad league table, computed findings with mini charts, and live launches.
- **Pick any day**: the survival board, league table, launchpad pages and themes have a date picker running from Today and Yesterday back to the first day of the census (December 1, 2026; set by `CENSUS_START` in `.env`, nothing earlier is collected or shown), plus Last 7 days and Whole census. Census days show their own curves; days the census has not reached yet show the early read. Daily notes have the same row of days.
- **Live board** (`/live`): three columns in the style of a trading terminal: just launched (about 60 tokens), close to graduating (40%+ of the bonding curve), just graduated in the last 24 hours. On desktop the board is one screen tall and every column scrolls on its own. Each card shows market cap, trades, buy share, volume, traders and liquidity, plus a census odds chip. Filters by launchpad and name, pause, auto refresh every 15 seconds, tabs on phones.
- **Sector rotation** (`/sectors`): the mix of Solana token market cap by sector 30 days ago, 7 days ago and now; who took share and who gave it up over a day, a week and a month; where the trading is relative to size; every sector with its top tokens; the week's biggest movers; a weekly note and X thread.
- **Treasury companies** (`/treasuries`): break-even chart with a SOL price slider, then every company with holdings, cost, unrealized PnL, mNAV, stress level and its filings.
- **Daily recap** (`/recap`): the 60 second video, movers, volume leaders, launches, graduations, sectors, treasuries, and the thread.
- **Season index** (`/season`), **DEX share** (`/dexes`), **volume check** (`/volume`), **supply overhang** (`/supply`) and **NFT pulse** (`/nfts`): see the table above. Each has a written note, a share image and a JSON endpoint.
- **Real liquidity**: a new league table column and a day 3 / day 7 / day 30 panel on every launchpad page.
- **Daily note** (`/daily`): a written note for every launch day. Days older than three days use the final census; newer days, today included, use the early read (every launch looked at two hours after it happens). Each note has an X thread with every post under 280 characters.
- **Launchpad pages** (`/launchpad/pump-fun`, ...): curve against all launchpads, bonding curve positions, best launch hours heatmap, half-life by day, a browser for every launch of a day.
- **Themes** (`/themes`): which name themes (AI, dogs, cats, politics, ...) live longest.
- **Live holders and trades** on every token page (`/token/<address>` and `/coin/<id>`): the 25 largest wallets with label, share of supply and value (refreshed every minute), and the newest buys and sells across every pool of the token (every 8 seconds), with buys against sells, net flow, unique wallets, the most active wallets, filters by size ($10+, $100+, $1K+) and side, and pause. Coingecko reports a trade's "kind" for the pool's base token, so buy and sell are recomputed from the token's side. Every wallet opens the wallet check.
- **Where a token really trades**: the token page prices a token from the pool it actually trades in, not from whichever pool Coingecko lists first. A graduated token is priced from the pool it migrated into (Coingecko's `migrated_destination_pool_address`), and its chart joins the bonding curve candles to that pool's, so a collapse at migration shows as it happened. Meteora DBC tokens often graduate into a DAMM v2 pool holding a dollar or two (the raised money never arrives, or is pulled minutes later): the page says so, with the liquidity left and the drop from the curve. Near-empty third-party pools (under $500, not the migration pool) are left out of the price, the chart and the trade feed. Tokens too young for candles get a line through every trade, priced at the last trade. FDV is labeled FDV (price times every token), never market cap. The chart refreshes every 30 seconds (`/api/candles/<address>`).
- **Token check** (`/token/<address>`) and **wallet check** (`/wallet/<address>`, with Phantom, Solflare and Backpack connect).
- **Ask bubble** (bottom right on every page): a chat that answers from the census and live data, with links and follow-up suggestions.
- **Embeds** (`/embed`): a gallery of eleven live embeds, each shown running with its code underneath, and a builder for your own (launchpad, token, metric, colors).
- **Share images**: "Download image" on the survival board, daily notes, launchpad pages and token checks draws a 1200 x 675 PNG card in the browser, ready to post.
- **Safety**: tokens whose name or symbol imitates another token with lookalike letters from other alphabets (a fake "USDT" spelled with Armenian and Cyrillic letters, for example) are flagged on every card and kept out of the survivor lists.
- **Docs** (`/docs`): API reference with curl, JavaScript and Python examples, MCP setup, embeds.

Every page has a loading state (skeletons, step lists, a progress bar), works from 320 px phones up, supports light and dark themes, and ships SEO metadata, a sitemap, `llms.txt` and Dataset structured data.

## How it is built

One container on Railway runs the website and API, the Telegram bot and the census collector, all on one 500 MB volume. GitHub draws the diagram below from text: hover it and use its buttons to zoom in and drag it around. Five more diagrams (one request from the internet to an answer, the census every 15 minutes, checking a coin, Reclaim step by step, the deploy) and a map of the code are in **[ARCHITECTURE.md](ARCHITECTURE.md)**.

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

## How Coingecko API is used

Aftermint runs on the Coingecko Pro API: every request goes to `https://pro-api.coingecko.com/api/v3` with the key in the `x-cg-pro-api-key` header (Analyst plan). The key stays on the server and is read from `.env`.

| Endpoint | What Aftermint does with it |
| --- | --- |
| `/onchain/pools/megafilter` | The census and the early read: every 15-minute launch window is fetched one minute at a time (`dexes=` the 16 launchpad DEX ids, `pool_created_hour_min/max`, `sort=pool_created_at_desc`), paging until each minute is exhausted. The live board: newest launchpad pools, `sort=h1_trending` with `tx_count_min`, and new pools on PumpSwap, Meteora DAMM v2 and Raydium with `reserve_in_usd_min`. |
| `/onchain/networks/solana/tokens/multi/{addresses}` | 30 tokens per call with `include_inactive_source=true`: `last_trade_timestamp` (lifespan), `launchpad_details` (graduation, bonding curve progress, migration destination pool), volume, liquidity, FDV. |
| `/onchain/networks/solana/tokens/{address}` with `/info`, `/pools`, `/holders_chart` | Token check: price, launchpad details, mint and freeze authority, holder split, pools, holders over time. |
| `/onchain/networks/solana/pools/{pool}/ohlcv/{timeframe}` | Token check price chart. |
| `/onchain/wallets/{address}/pnl` and `/balances` | Wallet check: every token traded with PnL, and current holdings. |
| `/onchain/networks/solana/trending_pools`, `/simple/price`, `/coins/categories` | Daily note and recap market context. |
| `/coins/markets?category=solana-ecosystem` with `price_change_percentage=24h,7d,14d,30d` | Sector rotation and the recap: market cap, volume and price change of the top 1,000 Solana Ecosystem coins. Past sector shares come from the price changes. |
| `/coins/list?include_platform=true` | Each coin's home chain, so only tokens native to Solana count (a bridged LINK or USDT does not). |
| `/coins/{id}` and `/coins/categories/list` | Each Solana token's categories, which decide its sector (cached a week). |
| `/companies/public_treasury/solana`, `/entities/list` | Every public company holding SOL, with holdings and reported entry value. |
| `/public_treasury/{entity}` and `/public_treasury/{entity}/transaction_history` | mNAV, SOL per share, and every purchase and sale with its source filing, used to rebuild cost basis. |
| `/coins/solana/market_chart?days=max&interval=daily` | SOL price on each filing date, for purchases filed without a dollar amount. |
| `/coins/markets` with `sparkline=true` and `price_change_percentage=...,200d` | Season index (7, 30 and 200 day change against SOL, 7 day basket chart) and supply overhang (circulating, total and max supply, fully diluted valuation). |
| `/onchain/networks/solana/pools?sort=h24_volume_usd_desc` with `include=base_token,quote_token,dex` | DEX share and the volume check: the 200 busiest pools with volume, liquidity, buys, sells and unique traders over 24 hours. |
| `/nfts/markets?asset_platform_id=solana` | NFT pulse: top collections by market cap and by volume, floors in SOL and USD, sales, owners. |
| `/nfts/{id}` and `/nfts/{id}/market_chart` | NFT collection pages: details, 90 day floor, volume and market cap. |
| `/coins/{id}` and `/coins/{id}/market_chart` | Token profiles: market data, supply, categories, 90 day history; with `/onchain/networks/solana/tokens/{mint}/info` and `/pools` for holders, authorities and pools. |
| `/coins/markets?category=stablecoins` with `/onchain/networks/solana/tokens/multi` | Stablecoins on Solana: the supply of each stablecoin's Solana mint. |
| `/coins/markets?category=liquid-staking-tokens` | Liquid staking: SOL held, exchange rate, implied yield. |
| `/derivatives/exchanges/{id}?include_tickers=unexpired` | Perps and funding on six venues. |
| `/coins/solana/tickers?depth=true` | Where SOL trades: volume, spread and 2% depth per market. |
| `/global` and `/global/market_cap_chart` | SOL dominance over a year. |
| `/search/trending` and `/simple/price` | Trending study: price when first trending, 24 and 72 hours later. |
| `/coins/list/new` | New listings. |
| `/onchain/networks/solana/tokens/{mint}/info` | Holder concentration of the 40 largest Solana tokens. |
| `/onchain/networks/solana/tokens/{mint}/holders_chart?days=30` | Holder growth of the 40 largest Solana tokens. |
| `/onchain/networks/solana/tokens/{mint}/top_holders?holders=25` | Live top 25 holders on every token page. |
| `/onchain/networks/solana/tokens/{mint}/trades?trade_volume_in_usd_greater_than=` | Live newest buys and sells on every token page. |
| `/coins/markets` sparklines and `ath`, `ath_date` | Risk and beta (4-hour prices), road to all-time high, the heatmap and the screener. |
| `/coins/markets?category=real-world-assets-rwa` (and the tokenized stock, treasury, gold, commodity and credit categories) with `/onchain/networks/solana/tokens/multi` | Real-world assets on Solana: asset type and the share of each token's supply minted on Solana. |
| `/onchain/networks/{solana, eth, base, bsc, arbitrum, sui-network}/pools?sort=h24_volume_usd_desc` | Solana against other chains: the 100 busiest pools on each. |
| `/coins/categories` | Narratives map: every category's market cap, 24 hour change and volume. |
| `/coins/{solana, bitcoin}/market_chart?days=90&interval=daily` and `/global` | What moved SOL today: SOL's beta to bitcoin and the market's move. |
| `/companies/public_treasury/{bitcoin, ethereum, solana}` | Treasury league. |
| `/coins/markets?ids=bitcoin,ethereum&sparkline=true` | Bitcoin and ether in the correlation matrix, fetched in the same batch as the Solana universe. |

Requests run in parallel with `curl_multi`, retry on 429 and 5xx, and are cached on disk; pages fall back to the last good answer when Coingecko is slow. A daily usage counter slows the live board down if page traffic gets heavy. Census windows are validated: pools returned for a minute must belong to that minute, otherwise the minute is asked again. Every page that shows Coingecko data carries "Data provided by Coingecko" linked to coingecko.com/en/api.

## How Solana is used

- **Onchain data**: the census, the early read and the live board are Solana onchain data: launchpad pools, trades, bonding curves and migrations on Pump.fun, Meteora DBC, Bags, letsbonk.fun, Raydium LaunchLab and 11 more launchpads, read through Coingecko's onchain endpoints.
- **Wallet connect, on every page**: a Wallet button in the header finds every installed Solana wallet through the Wallet Standard (Phantom, Solflare, Backpack and the rest), with a fallback to injected providers, written without any library. It remembers the wallet, opens the wallet report, and on phones reopens the page inside the wallet's browser with a deep link.
- **A real transaction: Reclaim** (`/reclaim`). Every token a wallet ever held leaves a token account that locks 0.0008 to 0.002 SOL (accounts made before Solana lowered rent hold more), and the census shows most launchpad tokens die within minutes, so wallets fill up with empty accounts. Aftermint builds one transaction that closes up to 12 empty accounts with the SPL Token program's `CloseAccount` instruction (Token and Token-2022), rent back to the owner, plus a Memo program note saying what it did. It sets its own network fee (a compute unit limit from measured use and a price from Solana's recent fees, about 0.000006 SOL in all) and stays under 800 bytes, so a wallet has room to add its own safety checks on mainnet. It only includes zero-balance, initialized accounts the wallet owns with no other close authority, simulates the transaction on Solana (`simulateTransaction`) before handing it over, and the wallet signs and sends it (`solana:signAndSendTransaction`). The page then follows it with `getSignatureStatuses` until it is confirmed. The transaction is serialized in PHP (base58, compact-u16, legacy message), no SDK. On December 15, 2026 the live Blink built one for a test wallet, which signed it on mainnet: [3 accounts closed, rent back, finalized](https://explorer.solana.com/tx/49HT3y6Cn4BdTTwnKtE35ziCSjMK7JPqSuQfRQQ135dn2AaxvGdhNizzTxVpxAb6afx5cXmvSxCAURXEL5rUDioe). `/api/reclaim/preview/{address}` decodes the same transaction for any wallet (or for a public example wallet when that one has nothing to close) and links the bytes to the Solana Explorer inspector.
- **Token Blinks**: every token page is a Solana Action too (`/api/actions/token/{mint}`), shown as a generated SVG card with its survival, census odds and risk read, and the Reclaim button.
- **Survivor holders**: pool and program accounts are told apart from wallets with an ed25519 curve check on the address (libsodium), since program-derived addresses have no private key.
- **Solana Action and Blink**: the same Reclaim is a Solana Action at `/api/actions/reclaim` (GET metadata, POST `{"account"}` returns the transaction, CORS and `X-Action-Version` / `X-Blockchain-Ids` headers), with `/actions.json` mapping `/reclaim` to it, so the link works as a Blink on Blink-aware wallets and extensions, and on the site's own Blink page (`/blink`), which draws the Action card and runs it with the visitor's wallet (Dialect's dial.to viewer was paused in late 2026). The Blink page accepts only Aftermint's own Actions.
- **Solana JSON-RPC**: `getTokenAccountsByOwner`, `getLatestBlockhash`, `simulateTransaction` and `getSignatureStatuses`. The wallet check uses the same reads to turn "your tokens died" into "you can reclaim 0.54 SOL today".

## API and MCP server

No key, CORS open, read-only. Full reference with examples at `/docs`, OpenAPI at `/openapi.json`.

```bash
curl "https://<host>/api/odds?launchpad=pump-fun&age=600"   # survival odds for a 10 minute old token
curl "https://<host>/api/launchpad/pump-fun?range=week"     # one launchpad
curl "https://<host>/api/daily"                             # today's note, with an X thread
curl "https://<host>/api/trenches"                          # live board
curl "https://<host>/api/thread?topic=launches"             # a ready-to-post X thread, new version every call
curl "https://<host>/api/statements?topic=onchain"          # every true statement for a topic, with its source
curl "https://<host>/api/verify"                            # every headline claim, its value now and where to check it
curl "https://<host>/api/verify/survival?range=day"         # the half-life recounted from the census rows
curl "https://<host>/api/reclaim/preview/<wallet>"          # the Reclaim transaction, decoded and checked
curl "https://<host>/api/health"                            # collector, census and bot freshness
```

More endpoints: `/api/sectors`, `/api/season`, `/api/dexes`, `/api/volume?verdict=suspect`, `/api/supply`, `/api/nfts`, `/api/nft/{id}`, `/api/coin/{id}`, `/api/stablecoins`, `/api/staking`, `/api/perps`, `/api/sol-markets`, `/api/dominance`, `/api/trending`, `/api/listings`, `/api/holders`, `/api/treasuries?company=upexi`, `/api/recap`, `/api/liquidity/pump-fun`, `/api/weekly`, `/api/screener`, `/api/risk`, `/api/drawdowns`, `/api/holder-growth`, `/api/stories`, `/api/rwa`, `/api/chains`, `/api/narratives`, `/api/mood`, `/api/today`, `/api/correlations`, `/api/treasury-league`, `/api/sector/{sector}`, `/api/report/{id}`, `/api/glossary`, `/api/top-holders/{mint}`, `/api/trades/{mint}?min=10`, `/api/thread`, `/api/statements`, `/api/statement`, `/api/reclaim/{address}`, `/api/actions/reclaim` (Solana Action, GET and POST), `/api/solana/status?sig=`, `/api/why`, `/api/changes`, `/api/creator/{mint}`, `/api/survivor-holders`, `/api/search?q=`, `/api/actions/token/{mint}`, plus `/weekly.md` and the RSS feed `/feed.xml`.

The MCP server (Streamable HTTP) exposes 52 tools: `survival_summary`, `launchpad_stats`, `survival_odds`, `check_token`, `check_wallet`, `daily_note`, `live_launches`, `census_tokens`, `sector_rotation`, `season_index`, `dex_share`, `volume_check`, `supply_overhang`, `nft_market`, `treasury_companies`, `market_recap`, `token_profile`, `nft_collection`, `stablecoins_on_solana`, `liquid_staking`, `perps_funding`, `sol_markets`, `sol_dominance`, `trending_study`, `new_listings`, `holder_concentration`, `weekly_report`, `screen_tokens`, `compare_tokens`, `risk_beta`, `drawdowns`, `holder_growth`, `top_holders`, `latest_trades`, `rwa_on_solana`, `chains_compare`, `narratives`, `market_mood`, `sol_today`, `correlation_matrix`, `treasury_league`, `sector_deep_dive`, `token_report`, `glossary`, `x_thread`, `statements`, `reclaimable_rent`, `why_it_moved`, `what_changed`, `creator_check`, `survivor_holders`, `list_launchpads`.

```bash
claude mcp add --transport http aftermint https://<host>/mcp
```

The Ask bubble and `POST /api/agent` use the same tools. Without any extra key, a built-in engine maps the question to tools and writes the answer from a template, so it never makes up a number. With an optional `ANTHROPIC_API_KEY`, Claude (`claude-opus-5-5`) writes the answers from the same tool results.

## Method in short

- **Population**: every Solana token whose first pool opened on one of 16 tracked launchpads.
- **Measurement**: each 15-minute launch window is measured once, when it is at least 72 hours old. Tokens still trading are re-checked at day 7, 14 and 30; a 3% sample of dead tokens is re-checked at day 14 to count revivals.
- **Dead**: no trade on any pool for 24 hours. **Survival curve**: Kaplan-Meier, with tokens still trading censored at measurement. **Half-life**: the median lifespan.
- **Early read**: every window is also read about two hours after it closes, from megafilter alone, so today has a note. The final census replaces it three days later.
- **Batch trades**: when hundreds of long dead tokens trade within the same ten minutes, far above the local rate, those last trades are flagged and affected launchpads show a half-life range.
- **Graduation odds on the live board**: the census stores bonding curve position when measured, not the peak, so the board records every token it sees at 50%+ and checks a day later whether it graduated.
- **Real liquidity**: still trading, with at least $1,000 in its pools. Day 3 is stored with every launch; each re-check at day 7, 14 and 30 is logged separately, so later checks never overwrite the day 3 value.
- **Sectors**: Solana Ecosystem coins whose home chain is Solana, $1M+ market cap, SOL, stablecoins, staking, LP and wrapped tokens left out. Sector from Coingecko categories in a fixed priority order (Payments, DePIN, AI, RWA, Gaming, Memes, Infrastructure, DeFi). Past shares estimated as market cap / (1 + price change), and stored daily.
- **Season index**: the 50 largest Solana-native tokens; a token beats SOL when its dollar price change over the window is higher than SOL's. **Supply overhang**: fully diluted value minus market cap at today's price; circulating share = circulating / max supply (total supply when there is no max).
- **Volume check**: SOL, stablecoin, liquid staking and wrapped BTC/ETH pairs are not judged (arbitrage bots trade them by design). Likely wash: a lookalike token, $1M+ from fewer than 50 wallets, or two of: few wallets moving $20,000+ each, 60+ trades per wallet, turnover of 100x liquidity. Signals, not proof.
- **Stablecoins on Solana**: the total supply of each coin's Solana mint, times its price. **Implied staking yield**: a liquid staking token's price change against SOL over a year (or 200 days, annualized); values outside 0 to 20% are shown as not clear. **Perps**: funding is per interval as each venue reports it, compared by sign and size, not annualized. **Trending study**: counts from the first time Aftermint saw a coin trending.
- **Risk and beta**: 42 four-hour returns from the 7 day sparkline, against SOL's; beta = covariance / SOL variance. **Holder growth**: Coingecko's daily holder counts over 30 days against the 30 day price change.
- **Treasury cost basis**: the reported entry value when there is one; otherwise purchases at their reported dollar value or, if a filing has none, at the SOL daily price that day (marked as estimated). Stress: high when under water and the stock trades below its SOL (mNAV under 1) or it sold SOL in the last six months; watch when under water; low in profit.

The full method and every known limit are on `/methodology`.

## Run it on your machine

You need PHP 7.2 or newer with `curl`, `pdo_sqlite` and `mbstring`, and a Coingecko Pro API key (Analyst plan or higher; it starts with `CG-`). Without a key the setup stops and says so: use the live site instead.

```
cp .env.example .env                        # or let the setup script do it
php bin/setup.php --key=YOUR_COINGECKO_KEY  # checks PHP, writes .env, creates the database, loads a first sample
php -S 127.0.0.1:8000 index.php             # then open http://127.0.0.1:8000
```

Measured on a fresh clone on December 13, 2026: the setup took 5.5 minutes and about 2,700 Coingecko calls, then every page answered. The sample has 12 launch windows, so the census pages show a small slice until the collector has run for a while.

`bin/setup.php` checks the PHP version and extensions, that `data/` is writable and that the key works with the onchain endpoints, then measures the twelve newest due launch windows, reads the last hours early, and builds every market page (sectors, season, supply, DEX share and volume check, NFTs, treasuries, recap). `php bin/setup.php --check` runs only the checks; `--full` loads the whole census window (about 30 minutes). The key goes into `.env`, which is git-ignored.

## Verify it yourself

Every claim in this README, its evidence and the command to check it again are in **[AUDIT.md](AUDIT.md)**, together with the security review. The test scripts are in [tests/](tests/):

No install needed for the headline claims: [/api/verify](https://aftermint-production.up.railway.app/api/verify) lists each one with its value now and the public URLs that check it.

| Claim | Check it in a browser |
| --- | --- |
| Half of new launchpad tokens stop trading within about two minutes | [/api/verify/survival](https://aftermint-production.up.railway.app/api/verify/survival): the half-life recounted from the rows with plain SQL, next to the site's number, the raw CSV of every day in the range, and random tokens to open on GeckoTerminal. Also `?range=day`, `?range=all` and `?date=YYYY-MM-DD`. |
| Only about 2% still have real liquidity at day 3 | The CSV column `liquidity_usd_at_day3`; [/api/liquidity](https://aftermint-production.up.railway.app/api/liquidity) gives the counts. |
| Reclaim only closes empty accounts and sends the rent to the signer | [/api/reclaim/preview](https://aftermint-production.up.railway.app/api/reclaim/preview) decodes the exact unsigned transaction and runs six checks; [a Reclaim confirmed on mainnet](https://explorer.solana.com/tx/49HT3y6Cn4BdTTwnKtE35ziCSjMK7JPqSuQfRQQ135dn2AaxvGdhNizzTxVpxAb6afx5cXmvSxCAURXEL5rUDioe). |
| The census keeps running every 15 minutes | [/api/health](https://aftermint-production.up.railway.app/api/health): when the collector last ran, how far the census reaches, when the bot last polled. |

```bash
COINGECKO_API_KEY=CG-... python tests/verify_live.py   # independent cross-check of the live site against Coingecko and Solana mainnet and devnet
python tests/check_census.py                           # the half-life recounted from the public CSVs (--range all adds real liquidity)
python tests/api_check.py                              # every API endpoint, MCP tool and internal link
php tests/security_unit.php                            # the security rules on the app code
php tests/unit_checks.php                              # how Ask reads survival questions, and the offensive-name filter
```

The app also audits itself:

```
php bin/audit.php
```

The audit fetches fresh data straight from Coingecko, with no cache, and compares it with what the site shows. It checks:

- SOL price;
- 40 random census tokens re-read onchain, plus one census minute re-counted from megafilter;
- treasury holdings and mNAV, USDC supply on Solana, SOL open interest on Binance;
- BONK holder split, the busiest pool's volume, the Mad Lads floor;
- SOL dominance, new Solana listings, jitoSOL's SOL;
- live board tokens existing onchain, and today's launch count against stored rows.

Small differences come from refresh intervals (the site caches each source for 10 minutes to 12 hours). Numbers that are estimates are labeled as such on their pages:

- past sector shares;
- treasury costs rebuilt from filings;
- implied staking yield.

Numbers that need more time say "pending" instead of guessing:

- day 7 and day 30 liquidity;
- the trending study.

## Setup

Requirements: PHP 7.2 or newer (8.x works) with `curl`, `pdo_sqlite` and `mbstring`; Apache with `mod_rewrite` (or any server that sends unknown paths to `index.php`); a Coingecko API key with Analyst access.

1. Copy the project into your web root or point a virtual host at this folder. It runs at the domain root or in a subfolder.
2. Create the environment file and add your key:
   ```
   cp .env.example .env
   ```
   `COINGECKO_API_KEY` is required. Everything else has a working default. `ANTHROPIC_API_KEY` is optional.
3. Make sure the web server can write to `data/` (SQLite database, cache, log).
4. Backfill the census and the early read (about 25 minutes and 12,000 calls for the census, about 30 minutes for the early read):
   ```
   php bin/collect.php --backfill
   php bin/collect.php --early
   ```
5. Schedule one collector run every 15 minutes:
   - Linux or macOS cron: `*/15 * * * * php /path/to/aftermint/bin/collect.php`
   - Windows: `schtasks /Create /SC MINUTE /MO 15 /TN "Aftermint collector" /TR "wscript.exe //B //Nologo C:\path\to\aftermint\bin\collect-hidden.vbs"` (edit the paths inside the `.vbs` first)
   - No scheduler: call `/api/collect` from any external cron service with the header `X-Cron-Secret: YOUR_CRON_SECRET` (or `?secret=` if the service cannot send headers; it then shows in access logs). The secret needs 16 characters or more. Page visits also trigger a small step at most every 15 minutes, one at a time; set `AM_SCHEDULER=1` once a scheduler runs the collector.
6. Open the site. Until the first windows are measured you see a warm-up page that refreshes itself.

### Host it free on one small server

Aftermint needs what a serverless host such as Vercel does not give: PHP, a disk that keeps the SQLite census and a job every 15 minutes, plus either a bot process that stays on or a public https address for the bot's webhook. One small Linux VM does all three. The free Google Cloud e2-micro or an Oracle Cloud Always Free VM is enough: a census rebuild peaks at about 16 MB of memory and the home page is about 115 KB.

1. On the machine that has the data, pack the code, a consistent copy of the database (`php bin/export.php`) and your `.env` into `aftermint-server.tgz`.
2. On a fresh Ubuntu 22.04 / 24.04 or Debian 12 VM with ports 80 and 443 open:
   ```
   tar xzf aftermint-server.tgz
   sudo bash aftermint/deploy/setup.sh your-name.duckdns.org
   ```
   The script installs Apache and PHP, gets a free Let's Encrypt certificate, sets `APP_URL`, schedules the collector every 15 minutes and runs the Telegram bot as a service that restarts itself. Run it again with a new bundle to update the code; the server keeps its own database and `.env`.
3. Stop the collector and the bot on the old machine, so that only one copy writes the census and answers Telegram.

Railway, free plan with no card: the `Dockerfile` runs everything in one container (Apache and PHP, the Telegram bot, and the collector every 15 minutes in place of cron), with one volume at `/app/data`. `deploy/railway/make-seed.sh` packs the census for the first boot (about 22 MB: the database without the early read rows, which the first cycle reads again, plus the cache); `deploy/railway/start.sh` loads it into the empty volume, writes `.env` from the service variables, trims old cache and logs, and pauses the collector before the data folder reaches `VOLUME_LIMIT_MB` (480 for the 0.5 GB volume). Deploy with `railway up --no-gitignore`: the seed is uploaded, `.railwayignore` keeps `.env` and `data/` out. The service settings (Dockerfile build, health check on `/robots.txt`, restart always, the volume and the variable names) are kept as code in `.railway/railway.ts` and applied with `railway config plan` and `railway config apply`; variable values stay on Railway.

No root and no always-on process (shared PHP hosting with SSH and cron, such as serv00): `bash aftermint/deploy/shared.sh <web folder> <https address>` copies the site, sets `APP_URL`, checks from the internet that `.env` and the database are not downloadable (and removes `.env` if they are), adds the collector to the user's crontab and switches the bot to a webhook (`php bin/telegram.php --webhook`; `--status` shows delivery, the loop switches back to polling).

## Brand

The mark is the product's own chart: a Kaplan-Meier survival curve that drops hard at first, each step about half the one before (the half-life), then a long flat tail, ending in one green dot, the token still trading. Green appears in the mark only there, as on the site, where green only ever means alive. Ink `#171d26`, paper `#f9fafc`, alive `#0a924b` (`#54c57a` on dark). The wordmark is Red Hat Display 750, shipped as outlines.

The brand kit is at `/brand`: the mark on light and dark, a construction drawing, clear space and minimum sizes, colors, type and every file to download. All files come from one geometry: `python bin/brand.py` writes the SVGs (mark, dark, one color, small, wordmark, lockups) and the favicon; `php bin/brand_png.php <dir>` writes the HTML for the PNGs (app icons, maskable icon, Apple touch icon, X avatar and banner, and the share card, which draws the real survival curve from the census with the half-life marked), rendered in a headless browser at exact sizes.

## Project layout

```
ARCHITECTURE.md      six diagrams of how it is built, and a map of the code
AUDIT.md             every claim, its evidence and the command to check it again; the security review
index.php            front controller
app/                 PHP classes and views: Census, Early, Stats, Trenches, Sectors, Season, Supply, Pools, Nfts, Treasury, Recap, Research, Explore (RWA, chains, narratives, mood, reports, glossary), Statements (true sentences and X threads), Tools, Mcp, Agent, CoinGecko client, ...
assets/              CSS, plain JavaScript (hand-built SVG charts, the canvas video recap), self-hosted fonts, images
bin/collect.php      the collector (census, early read, re-checks, sectors every 6 h, treasuries every 12 h, pools, NFTs, daily snapshots)
bin/setup.php        one-command setup and checks
bin/telegram.php     the Telegram bot: long polling loop, or --webhook / --status / --polling
bin/export.php       a consistent single-file copy of the database, to move the census to a server
bin/audit.php        compares what the site shows with fresh Coingecko data
deploy/setup.sh      one-command install on a fresh Ubuntu or Debian VM (Apache, HTTPS, cron, bot service)
deploy/shared.sh     install on shared PHP hosting without root (cron, bot by webhook, exposure check)
deploy/railway/      start.sh and make-seed.sh for the one-container Railway deploy (with Dockerfile)
.railway/            the Railway project as code (railway.ts): Dockerfile build, health check, restart policy, volume, variables
bin/brand.py         brand SVGs from one geometry; bin/brand_png.php for the PNG sources
data/                SQLite database, cache and log (not committed)
notes/               design contract and screenshots
```

No framework, no build step, no client-side dependencies.

## Versions

- **2.5.7** (December 15, 2026): fixes from a review on three phones (iPhone 13 and iPhone SE in Safari, Pixel 7 in Chrome). Ask read "Do most new Pump.fun coins survive a day?" as a question about coins already a day old and answered 39%. It now tells how old a coin already is apart from how much longer the question asks about ("survive a day", "still trading after a week", "coins that are a day old, do they last a week"), answers from launch (about 8% of Pump.fun coins still trade a day later, so no, most do not) and names both durations in the answer; `tests/unit_checks.php` checks these phrasings. `/api/odds` with `age=0` now counts every launch. The offensive-name filter missed names such as "Genocide" and "Jew coin": it now reads whole words, joined words, spacing and digits used as letters, knows more slurs and hate terms, and leaves normal words such as "grape" and "raccoon" alone. Names and symbols are filtered where the data comes in, so pool names, cashtags in threads, new listings, movers, trending coins, the API and the bot are covered too. On phones: the Ask button steps aside while a form or a page's key numbers sit under it, with a ring that keeps it apart from a button of the same color; search suggestions open right under the field instead of behind the keyboard; wide tables fade at the right edge and say they scroll sideways, and the wallet table shows PnL before the last trade; the Back gesture closes the menu or the Ask sheet instead of leaving the page; server-drawn charts get a phone drawing with axis labels about 13 px tall instead of 5; the token and wallet checks keep the footer out of view while they run, so the page no longer jumps; the menu's Close button stays on screen while the list scrolls; Ask uses the phone sheet in landscape; transaction and explorer links, copy buttons and the Telegram simulator are 44 px to tap; texts say "tap" where they said "click" or "hover"; the side padding clears the notch in landscape; and nothing scrolls sideways at 320 px. Also: /wallet offers an example wallet and its result address no longer repeats `?q=`; the /sectors cards and the weekly note read the same numbers, to one decimal, and say when Other (coins with no sector) is left out; /live no longer says the same sentence twice; prices under a millionth of a dollar no longer read $0; holder bars name every part; times on charts and live updates say UTC; the risk read explains a medium score next to a high census share; "outlived 0%" is no longer shown for a coin seconds old; the Telegram simulator shows the brand mark and answers "bonk" with the Bonk coin, as site search does; a bot token card where the top 10 wallets hold under 1% no longer breaks Telegram's formatting with a bare "<"; and the header's wallet button says Wallet at every width.
- **2.5.6** (December 15, 2026): fixes found on the live site. The wallet page counted Reclaim transactions as if one could close 20 accounts, so a wallet with 326 empty accounts read "17 transactions" instead of 28, and 13 to 20 accounts read "one transaction" instead of two. The wallet page, the Reclaim page, the Blink and the Telegram bot now all count with the same limit of 12 accounts per transaction, and the Blink says how many accounts are left after each one. The token page's Market table no longer squeezes its labels to one word per line or lets a value cover its label. The live board shows each column's description in full. The coin page chart keeps its price labels inside the chart at every width, and very small prices read with two significant digits ($0.0000035, not $0.000004). The coin and NFT page titles no longer get pushed off a phone screen. The Blink page no longer repeats its "In plain words" box in the introduction. The homepage example opens a coin from this week's census instead of BONK, so it shows how coins like it ended up. /how-it-works explains the census answer in Aftermint's own words. Shortened addresses use three dots instead of an ellipsis character, and four sentences lost their curly apostrophes. Pages, the weekly email and the Telegram bot use keyboard characters only: the middle dots between facts became commas, semicolons, line breaks or plain spacing, and the bot writes in plain text with no emoji (status, risk level and direction in words, numbered lists, Previous and Next buttons); `tests/bot_check.php` now fails if a symbol comes back into the bot's own code.
- **2.5.5** (December 15, 2026): every headline claim can be checked from a browser. An outside checker with an empty wallet could not see a Reclaim transaction, and could not recount the half-life from the public endpoints. Now [/api/verify](https://aftermint-production.up.railway.app/api/verify) lists each claim with its value and evidence; `/api/verify/survival` recounts the half-life from the census rows (it matches the site within 0.2% for the week), with the raw CSVs and random tokens to open on GeckoTerminal; `/api/reclaim/preview/{address}` decodes the exact Reclaim transaction and runs six safety checks, using a public example wallet when the given one has nothing to close (the Blink's answer for an empty wallet points there too); `/api/health` shows when the collector and the bot last ran. Reclaim was run end to end on mainnet through the live Blink with a test wallet ([confirmed](https://explorer.solana.com/tx/49HT3y6Cn4BdTTwnKtE35ziCSjMK7JPqSuQfRQQ135dn2AaxvGdhNizzTxVpxAb6afx5cXmvSxCAURXEL5rUDioe)). The census CSV gains a `liquidity_usd_at_day3` column, so the real liquidity share can be recounted too, and `tests/check_census.py` does both recounts with none of the app's code. The rent per token account reads "0.0008 to 0.002 SOL": Solana lowered rent, so new accounts hold about 0.00075 SOL and only older ones about 0.002 (the Blink card image too). The survivor holders list no longer freezes a launch day that is still being measured. Details in [AUDIT.md](AUDIT.md#fourth-round-december-15-2026-claims-an-outside-checker-could-not-verify).
- **2.5.4** (December 14, 2026): how it is built, as diagrams, and fewer words only crypto people know. [ARCHITECTURE.md](ARCHITECTURE.md) draws the whole system, one request, the census, a coin check, Reclaim and the deploy as six diagrams GitHub can zoom and drag, with a map of the code; the first one is also under [How it is built](#how-it-is-built). The homepage cards, the live board cards ("9% lasted a day", "2 trades in 1 h", "market cap", "0.7% to graduation" instead of "day-1 odds", "tx 1h", "MC" and "curve") and the token page (the chart, the security flags and the pools each say what they mean, and trading sites show their names) are in plain words. Pages no longer call the census step from the browser where the server already runs it on a timer.
- **2.5.3** (December 13, 2026): clearer for people new to crypto, and easier on a phone. "In plain words" now comes right under every page title, before the technical introduction. The phone menu starts with five tasks and folds the 40 report pages into groups; the footer shows the eight most used pages and folds the rest. Every control is at least 44 px on phones and no text is under 13 px (measured on every page: controls under 44 px went from 13,044 to 706, nearly all of them links drawn inside charts; small text from 4,695 to 195, nearly all chart labels). The homepage search has a visible label and an example, the header buttons have words, the jargon on the live, survival and day pages and in 18 page introductions is rewritten (each term explained where it appears, and no introduction repeating the plain-words box), token ages read "3.9 years" everywhere, and the design brain's scanner passes (no ellipsis, dash or arrow characters, no blur, green only for what still trades).
- **2.5.2** (December 13, 2026): Reclaim fixed on mainnet. Wallets answered "Unexpected error" because a full transaction left no room for the safety checks a wallet adds on mainnet; transactions now close up to 12 accounts and stay under 800 bytes, set their own network fee, use a second public RPC when the first is busy, and every wallet error is explained in plain words. Over a lookup limit, every page now says "wait a minute" instead of a false "not found". Early reads are kept six days instead of ten, so the census keeps running through judging on the 0.5 GB volume. For judges: a "Try it in 2 minutes" section, a fresh-install setup that takes 5.5 minutes instead of 12 (one early read instead of two, a second try for pages refused by Coingecko's per-minute limit), a clear message when the key is still the example value, and token ages in plain units ("3.9 years" instead of "1437 days 13 h"). Details in [AUDIT.md](AUDIT.md#third-round-december-13-2026-reclaim-on-mainnet).
- **2.5.1** (December 10, 2026): second security round. Rate limits now count the real visitor behind Railway's proxy (they could be passed before), a daily Coingecko budget per visitor, limits per Telegram user and per Solana RPC call, the Ask link filter closed against backslash links, PHP 8 errors caught everywhere, indexed search, an MIT license and an animated banner. Details in [AUDIT.md](AUDIT.md#second-round-december-9-2026).
- **2.5.0** (December 7, 2026): ready to host. One-command installs for a VM (`deploy/setup.sh`) and for shared hosting (`deploy/shared.sh`), a one-container deploy for Railway's free plan (`Dockerfile`, `deploy/railway/`), the Telegram bot by webhook (`bin/telegram.php --webhook`), `bin/export.php`. Reliability: SQLite writes no longer fail with "database is locked" while the bot and the collector run together, and Solana RPC calls wait and retry when a public RPC rate-limits. Verified end to end: Reclaim sent and confirmed on Solana devnet through the Blink and through the web page; every page in a real browser at 1280 and 390 px; every API endpoint and MCP tool; PHP 8 compatibility. Fixes: missing NFT images, an Ask answer for "is this financial advice?", the API reference, candles with impossible price jumps left out of token charts (the chart says so and breaks the line there), and a Blink page on the site's own domain after dial.to was paused. Security review ([AUDIT.md](AUDIT.md#security-review)): per-visitor limits on Coingecko calls, Ask, MCP and Solana RPC that a forged header cannot reset, a hard daily cap for web traffic, collector work no visitor can start, alerts that cannot go out twice, Ask links only to known sites, secrets out of URLs, a CSV formula guard, HSTS, and private files refused in any letter case.
- **2.4**: plain words for people new to crypto: `/how-it-works`, an "In plain words" box on every page, plain labels in the bot.
- **2.3**: the Telegram bot covers the whole site (Explore, Ask, threads, data), works in groups, profile photo and banner.
- **2.2**: quick search, why it moved, what changed today, the risk read and creator check, Telegram alerts, the guided tour, survivor holders.
- **2.1**: Solana wallet connect, Reclaim and its Blink.
- **2.0**: the site organized as Analytics, Data and Media; the thread studio and the data catalog.
- **1.0 to 1.9**: the launchpad census and survival board, the live board, token and wallet checks, the Solana market pages (sectors, treasuries, season, supply, DEX share, NFTs and more), research tools, the weekly report and data stories, the API and the MCP server.

## Notes

- Not financial advice. Aftermint reports what happened to tokens like a given one; it does not predict what a token will do.
- Token names are written by their creators. Names and symbols with slurs or hate terms are hidden on screen, in the API, in the Telegram bot and in shared text, whatever their case, spacing or digits for letters (`tests/unit_checks.php` also checks that normal words such as "grape" stay visible). Bidirectional override characters are stripped so names cannot spoof the page; raw names stay in the CSV.
- Data provided by Coingecko.

## License

MIT. See [LICENSE](LICENSE). The data shown on the site belongs to Coingecko and is used under its API terms; the license covers this code.
