# Aftermint audit

**Version 2.5.6. First audit December 7, 2026; tested again December 9, 10, 13 and 15. Live site https://aftermint-production.up.railway.app**

This page lists every claim that matters, the evidence for it, and the command that lets anyone check it again. The scripts are in [`tests/`](tests/) and run against the live site. Nothing here asks you to take our word for it.

## Verdict

| Area | Result |
| --- | --- |
| It works as described | Every page, API endpoint, MCP tool, bot screen and the Reclaim transaction were exercised on December 7, 2026. Results below. |
| The numbers are real | Every number comes from the Coingecko Pro API. An independent script that shares no code with the app reads Coingecko directly and gets the same numbers. |
| The Solana transaction is safe | The Reclaim transaction is decoded byte by byte: it only closes the signer's own empty token accounts and returns the rent to the signer. Seven such transactions were sent and confirmed on Solana devnet, the last with the December 13 format that leaves room for the wallet's own checks. |
| Secrets stay secret | No key or token is in the code or in any commit; private files are refused by the live server. |
| It is safe to use | Four rounds of review (December 7, 9, 13 and 15): our own checks, an independent AI code reviewer, a black-box test of the live site, a report from mainnet use and an automated outside checker. Together they found 45 issues: 4 high, 15 medium, 24 low and 2 informational. All are fixed, most with a test that proves it. The rest is listed under [Known limits](#known-limits). Details in [Security review](#security-review). |

## Run again on December 9, 2026

Every script was run again against the live site two days later, with the census still growing:

| Script | Result |
| --- | --- |
| `tests/verify_live.py` (with the Coingecko cross-checks) | 18 passed, 0 failed |
| `tests/api_check.py` | 0 problems; 52 MCP tools; 194 of 957 internal links checked, 0 broken |
| `tests/browser_flows.mjs` | 20 of 20 flows passed |
| `tests/browser_check.mjs` | 157 sitemap pages at 1280 px and at 390 px: nothing to look at |
| `tests/bot_check.php`, `tests/bot_pages.php` | no problems, none broken |
| `tests/security_unit.php`, `tests/link_filter_check.mjs`, `tests/security_http.py` | 26 of 26, 15 of 15, 27 of 27 (after the second round of fixes) |
| `tests/php8_ternary_scan.php` | 158 files, none |

## Check it yourself

```bash
# 1. Independent cross-check of the live site (standard library Python). Add a Coingecko Pro key for the data checks.
COINGECKO_API_KEY=CG-... python tests/verify_live.py

# 2. Every API endpoint, Ask, the Blink, all MCP tools, every internal link
python tests/api_check.py

# 3. Every page and twenty user flows in a real browser
chrome --headless=new --remote-debugging-port=9222
node tests/browser_check.mjs out.json 1280 && node tests/browser_check.mjs out.json 390
node tests/browser_flows.mjs

# 4. The census half-life (and with --range all the real liquidity share) recounted from the public CSVs
python tests/check_census.py

# 5. Reclaim on Solana devnet, end to end (a throwaway wallet; see the script header)
php tests/devnet_reclaim.php fund

# 6. Security: the app code, the Ask link filter, and HTTP checks against a local copy (php -S 127.0.0.1:8231 index.php)
php tests/security_unit.php && node tests/link_filter_check.mjs && python tests/security_http.py
```

What each script checks, and its last result, is in [tests/README.md](tests/README.md).

## Proof that it works

| Claim | Evidence (December 7, 2026) | Check it |
| --- | --- | --- |
| The site works on desktop and phone | 161 pages (the 155 in the sitemap, plus two token pages, a wallet, the Reclaim Blink, a search and an NFT page) loaded in Chrome at 1280 px and at 390 px, each scrolled to the bottom so lazy parts load: no JavaScript error, no failed request, no loader left spinning, no `NaN` or `undefined` on screen, no sideways scrolling. | `tests/browser_check.mjs` |
| The features work, not just the pages | 20 of 20 user flows passed, each checked by its result: search, Ask, token check, live holders and trades, wallet check, thread studio, statements, glossary, dark mode, docs tabs, date range, treasury break-even, TV, the recap video on its canvas, screener, compare, the Telegram bot emulator, the phone menu, copy. | `tests/browser_flows.mjs` |
| The numbers come from Coingecko | Read independently from Coingecko at the same moment: SOL price 0.00% apart (the site caches for minutes, so this can drift a little); SOL held by public companies identical (18,822,495 SOL); BONK price 0.00% apart. The app's own audit (`php bin/audit.php`, fresh Coingecko reads, no cache): 15 of 15 checks pass, among them 40 random census tokens re-read onchain, one census minute re-counted, USDC supply on Solana, SOL open interest, BONK top 10 share, the Mad Lads floor. | `tests/verify_live.py`, `bin/audit.php` |
| The census is real | December 2, 2026: 43,507 tokens in the CSV and in the API. Tokens picked at random from that day (8 per run, 20 in one run) each exist on Coingecko with the same name or symbol and the same launch time. The site hides token names with slurs or hate terms (whatever their case, spacing, digits or lookalike letters); such a token is matched by address and launch time, and the CSV keeps the raw name. | `tests/verify_live.py`, `/datasets` |
| Reclaim moves real SOL, correctly | On mainnet: the live Blink built a Reclaim for a test wallet, which signed it ([49HT3y6C...](https://explorer.solana.com/tx/49HT3y6Cn4BdTTwnKtE35ziCSjMK7JPqSuQfRQQ135dn2AaxvGdhNizzTxVpxAb6afx5cXmvSxCAURXEL5rUDioe), December 15: three accounts closed, rent back, finalized). Seven Reclaim transactions confirmed on Solana devnet with a throwaway wallet: three through the Blink as a wallet calls it, three through the web page with a Wallet Standard wallet, and one on December 13 in the current format (network fee set, under 800 bytes). Each closed 4 empty token accounts (3 Token, 1 Token-2022), returned 0.003018 SOL of rent to the signer, paid a 5,000 lamport fee, carried the memo "Aftermint Reclaim", left an account that still held tokens untouched, and nothing else. Links below. | `tests/devnet_reclaim.php`, the explorer links |
| The Blink can only close your own empty accounts | The transaction the live Blink returns for a real mainnet wallet, decoded: up to 12 CloseAccount instructions, each sending the rent to the wallet that signs and owned by it, one memo, and the network fee setting (compute unit limit and price). No transfer, no other program, one signer, at most 800 bytes so the wallet has room for its own safety checks. The server never holds a key; the wallet signs. | `tests/verify_live.py` |
| The Blink follows the Solana Actions spec | `GET /api/actions/reclaim` answers type, icon, title, description, label and actions, with `Access-Control-Allow-Origin: *`, `X-Action-Version` and `X-Blockchain-Ids`; `/actions.json` maps `/reclaim` and `/token/*`. Dialect's dial.to viewer was paused in late 2026, so the site opens its Blinks on its own page, `/blink`. | `tests/verify_live.py` |
| The API and the MCP server are real | 79 endpoints answered with parsed, non-empty JSON and no broken values; bad input gets a clear 4xx. The MCP server lists 52 tools and every one answered with arguments built from its own schema. OpenAPI spec: 73 paths (69 before the fourth round added the proof routes). | `tests/api_check.py` |
| The Telegram bot works | On the live server the bot's log shows each real update handled; Telegram's `getMe` reports inline mode on. Without Telegram, 45 flows (private chat and group, buttons that edit in place, commands, pasted token and wallet, alerts, digest) and every page as a bot screen pass Telegram's limits. | `tests/bot_check.php`, `tests/bot_pages.php` |
| Ask never invents a number | The default engine fills fixed templates with numbers from the same data; no model writes the answer. Twelve questions answered, including "Is this financial advice?" (answer: no). | `tests/api_check.py` |
| No broken links | 192 of 937 internal links checked (every link, plus samples of the token, wallet and coin families): 0 broken. | `tests/api_check.py` |
| It runs on PHP 8 | The live container runs PHP 8.3. Before the move, all 233 pages and endpoints ran under PHP 7.2 with every warning logged (the warnings that become fatal errors in PHP 8): 0. No unparenthesized nested ternary in 155 files. | `tests/php8_ternary_scan.php` |

### Reclaim transactions on Solana devnet

| Path | Transaction |
| --- | --- |
| Blink | [3XWzw3eQ...](https://explorer.solana.com/tx/3XWzw3eQdKKKbNVmhDC5bCjcdswupcmgqGPry2GRwx9Gbche4jzowLRoJuES1539HjReZeSUev8H11YTPagiK3Wg?cluster=devnet) |
| Blink | [5sLdxAky...](https://explorer.solana.com/tx/5sLdxAkyapYxiaAjDhgHE8RrH4snbUrCqmXkwgGgn1m9a76ChxfuQaA9PJxAXPxKWwRJXHS2e9ryV96RLLJpjcyL?cluster=devnet) |
| Blink | [2oJkJviF...](https://explorer.solana.com/tx/2oJkJviFNUSeUdgGzatCDZM6BjBQowNnjLhk4D6qGMhHWroUcKpnh8waEBGQhfFA3z3joj4D5FzshtzcM8rGh4cb?cluster=devnet) |
| Web page | [4yTMntt1...](https://explorer.solana.com/tx/4yTMntt1EFvunDQa3VEDXezGL5j4nFaAy6n6e7g4XEaz4wcRDQvSDTQoUcxj9SY2xccdyM3qGq6rojXdmjyNL58U?cluster=devnet) |
| Web page | [SfZSF3S5...](https://explorer.solana.com/tx/SfZSF3S5bKEwLVN9PxsdFpxCKCA1C13ZgCuXY1vU6ek1M1fL6TnXQemmnEXLFhtRegwEv8PQ7j3o29tukuQcJ7c?cluster=devnet) |
| Web page | [x7V47zY1...](https://explorer.solana.com/tx/x7V47zY1vbZ4NVe9PNuv6QvYDz3Pkd7YSoVPc8KWu5QV4YtRs6urKJqKqa6c24Fi3v6BpTmiy7XbvczPq4hjydN?cluster=devnet) |
| Blink, December 13 format (network fee set, 800 byte cap) | [WYQpxt95...](https://explorer.solana.com/tx/WYQpxt95RjbJotkgNKMfTkcva23KxiHJmbbADs44wY1rFj3pbF2Bx7mLuAWjLuhYBydVRjuS8x7aNphVNrSzBhu?cluster=devnet) |

## Security review

How it was done, on December 7, 2026:

1. **Our own checks**: every database query, every place user text reaches a page, every outgoing request, every secret and the Reclaim transaction were reviewed line by line.
2. **A second, independent review**: a separate AI code reviewer was given only the code and asked to find what an attacker could do. It was not told our own conclusions.
3. **Every finding was fixed**, and every fix but one (the new `.dockerignore`) is proved by a test that anyone can run (right column). The fixes are live.

This is a code review plus tests, not a paid penetration test. What is still open is listed under [Known limits](#known-limits).

### Findings and fixes

| # | Severity | What could go wrong | Fix | Proof |
| --- | --- | --- | --- | --- |
| 1 | High | Anyone could make the site spend the shared Coingecko key without limit: every new token or wallet lookup is a fresh call. | Each visitor gets at most 300 new Coingecko calls per 10 minutes, and all page and API traffic has a hard daily stop (`WEB_HARD_DAILY_CALLS`, 12,000). Past either, pages show what is cached and make no call. The census collector has its own budget. | `tests/security_http.py`: a lookup past the budget makes 0 new Coingecko calls and still answers cleanly. |
| 2 | High | One request to the MCP server could carry thousands of tool calls. | At most 10 messages per request, and 120 per 10 minutes per visitor. | `tests/security_http.py`: a batch of 11 is refused, a batch of 2 works. |
| 3 | Medium | Any visitor could start collector work through `/api/tick`, two runs could overlap, and an alert or the daily digest could go out twice when the bot and the collector both sent it. | Where a scheduler runs the collector (the Railway container and both install scripts set `AM_SCHEDULER=1`), `/api/tick` does nothing. Elsewhere it runs one at a time behind a file lock. Alerts and the digest each run behind their own lock. | `tests/verify_live.py`: the live `/api/tick` answers `{"ran": false, "scheduler": true}`. `tests/bot_check.php`: one alert sent, digest once. |
| 4 | Medium | Rate limits trusted the `CF-Connecting-IP` header, which a visitor can send themselves, and behind Railway's proxy every visitor could share one address. | The visitor's address is the rightmost public entry of `X-Forwarded-For` when the request comes from a private proxy, which is the one the proxy itself added. Headers a client can forge are ignored. | `tests/security_unit.php` (3 checks). `tests/security_http.py`: Ask answers questions 29 and 30, refuses the 31st with 429 while the left part of the header is forged each time, and another visitor is still answered. |
| 5 | Medium | Rate limit counters were files, so a flood from many addresses could fill the disk with them. | Counters live in one SQLite table and old rows are pruned. The container also trims the cache by age (3 days) and by count (20,000 files), and pauses the collector before the volume is full. | `tests/security_unit.php`: limits, separate visitors, cost per request. |
| 6 | Medium | A token name written like a markdown link could put a link to any website into an Ask answer, including `//evil.example` links. | Answers link only to the site itself, Coingecko, GeckoTerminal, Solscan, Solana Explorer and t.me, over https. Anything else stays plain text. | `tests/link_filter_check.mjs`: 10 hostile inputs, among them a fake airdrop link, a protocol-relative link, `javascript:`, a lookalike domain, HTML and a quote in the link. |
| 7 | Low | An install could keep the example `CRON_SECRET`. | `/api/collect` refuses any secret shorter than 16 characters or still the example. Both install scripts write a random one. | `tests/security_unit.php`, `tests/security_http.py`. |
| 8 | Low | A forged `X-Forwarded-Proto` header ended up in absolute links. Structured data (JSON-LD) did not escape `<`. | Only `https` or `http` is accepted. JSON-LD escapes `<`, `>` and `&`. | `tests/security_unit.php`. `tests/security_http.py`: no raw `<` in JSON-LD. |
| 9 | Low | The rules that hide private files were case-sensitive, and a few file types were missing. | Rules ignore case. Database journals, archives, Python and test files, `tests/` and this file are refused too. | `tests/verify_live.py`: 17 private paths, upper and lower case, none served. |
| 10 | Low | An NFT banner address from the data went into the page's CSS unchecked. | Only clean `https` addresses are used: no quotes, brackets, spaces or backslashes. | `tests/security_unit.php` (3 checks). |
| 11 | Low | The census CSV could carry a token name like `=HYPERLINK(...)` that a spreadsheet runs as a formula. | Cells that start with `=`, `+`, `-` or `@` get a leading `'` so spreadsheets show them as text. | `tests/security_unit.php` (3 checks). |
| 12 | Low | Secrets sat in URLs (the Telegram webhook path, `?secret=`), and URLs end up in access logs. | The Telegram webhook now uses Telegram's `X-Telegram-Bot-Api-Secret-Token` header, with no secret in the URL. The collector takes its secret in an `X-Cron-Secret` header. | `tests/security_http.py`: webhook refused without the header and with a wrong one. |
| 13 | Low | No `.dockerignore`: a local build could copy `.env` or the database into an image. | Added: `.env`, `data/` and `.git` never enter an image. | `.dockerignore` |
| 14 | Info | Some pages answered 500 when a query parameter was sent as an array (`?q[]=x`). | Array parameters are turned into empty strings before routing. | `tests/security_http.py` (4 checks). |
| 15 | Info | No HSTS or Permissions-Policy header. | Both sent on every page (HSTS only over https). | `tests/verify_live.py`: security headers. |

The review also checked these, and they were already fine:

- **SQL**: every query that takes outside input uses bound parameters.
- **Server-rendered pages**: user and token text is escaped on output (`e()`, `htmlspecialchars`), and token names are cleaned of bidirectional and zero-width characters.
- **Files**: cache keys are cleaned, so a request cannot reach a path outside `data/`.
- **Outgoing requests**: addresses and ids are validated before any call to Coingecko or Solana, so a visitor cannot make the server fetch an address of their choice.
- **Secrets**: every secret comparison uses `hash_equals`. No secret is in the code or in any commit.
- **Solana**: the server never holds a key and never signs. The Reclaim transaction only closes the signer's own empty token accounts, returns the rent to the signer, sets its network fee, and adds a memo.

### Second round, December 9, 2026

Two days later the site was tested again from both sides.

- **From the outside (black box)**: about 190 requests against the live site, at low volume: a script-injection marker through 36 page and API routes, forged proxy headers on 6 routes, 45 private file and path traversal attempts, unusual HTTP methods, 22 broken or hostile request bodies and 45 hostile query values. Result: no 500, no file served, no markup reflected unescaped.
- **From the inside (code)**: a second AI code reviewer, again given only the code, was asked to check the first 15 fixes for ways around them and to look for new problems. It found no high-severity issue. It found that three earlier fixes were incomplete (1, 6 and 14) and 12 new issues. Testing on the live site then showed that a fourth fix (4) did not hold behind Railway, and that the new limits had a side effect on shared data (32). All 17 are fixed and live:

| # | Severity | What could go wrong | Fix | Proof |
| --- | --- | --- | --- | --- |
| 16 | Medium | Finding 6 could be bypassed: a token named `[Claim airdrop](/\evil.io)` still became a link that leaves the site (browsers read `\` as `/`), and any Telegram account could be linked through `t.me`. | Links with a backslash or a control character are refused, a site link must start with a letter or digit, credentials in a link are refused, and on Telegram only the site's own bot can be linked. Square brackets are also removed from token names in Ask answers. | `tests/link_filter_check.mjs`: 15 hostile inputs. |
| 17 | Medium | Finding 1 left a gap: 300 calls per 10 minutes is 43,200 a day, so one visitor could use up the whole day's 12,000 call budget for everyone. | A daily budget per visitor (2,500 calls, `WEB_VISITOR_DAILY_CALLS`) on top of the 10 minute one. | `app/CoinGecko.php` |
| 18 | Medium | The Telegram bot had no limit per person: one user could keep it busy for everyone and spend Coingecko calls through it. | 40 actions per 10 minutes per Telegram user. In webhook mode Telegram may hold 3 connections, not 8. | `app/Alerts.php` (`handle`) |
| 19 | Medium | The Solana RPC could be reached without its limit through the wallet check and two MCP tools, and one slow RPC call could hold a web worker for over a minute. | Every RPC call made for a visitor counts against that visitor (240 per 10 minutes), wherever it comes from. Page views wait 12 seconds and retry once, not 20 seconds three times. | `app/WalletCheck.php` (`rpc`) |
| 20 | Medium | Finding 14 covered only query parameters: an array sent as an MCP tool argument raised a PHP 8 type error that nothing caught, so the answer was a blank 500. | PHP errors are caught like exceptions everywhere (125 places), and tool arguments must be plain values. | `tests/security_unit.php`, `tests/security_http.py` |
| 21 | Medium | Search read the whole token table on every request, had no limit, and `%` or `_` typed by a visitor matched almost every row. | Two indexed lookups instead of a scan, wildcards matched as plain characters, 90 searches a minute per visitor. | `tests/security_http.py`: three wildcard searches answer in under 5 seconds. |
| 22 | Low | Addresses and coin ids were accepted with a trailing newline, which then reached Coingecko request paths. | The patterns match to the true end of the text, and control characters are removed from every path and query value before routing. | `tests/security_unit.php`, `tests/security_http.py` |
| 23 | Low | `/api/cohort?page=99999999999999999999` answered 500. | The page number is bounded. | `tests/security_unit.php`, `tests/security_http.py` |
| 24 | Low | A visitor over the budget was told "Coingecko did not answer in time" with a 503. | The answer is 429 with its own message and a `Retry-After` header. | `app/Api.php` |
| 25 | Low | Where `APP_URL` is not set, a forged `X-Forwarded-Host` could put another domain into the site's own links, some of them cached. | The header only counts when the request comes from a proxy on a private network. (Railway and both install scripts set `APP_URL`, so the live site was not affected.) | `tests/security_unit.php` |
| 26 | Low | Rate limits were per full address, and one IPv6 customer owns billions of them. | IPv6 visitors are counted by their /64 network. | `tests/security_unit.php` (2 checks) |
| 27 | Low | Alerts only ever checked the 300 oldest watches, so many old watches could starve newer ones. | Each run checks the next 300 and moves on. | `app/Alerts.php` (`checkNow`) |
| 28 | Low | Two wrong status codes: `/api/thread?topic=day` without a date said 503, and `/api/liquidity/{unknown}` answered with every launchpad. | 400 and 404. | `tests/security_http.py` |
| 29 | Low | A token name with a control character produced invalid XML, which broke its Blink card image. A long thread in the bot could be cut in the middle of an escaped character. | Control characters are removed from names. The bot shows whole posts only. | `tests/security_unit.php` |
| 30 | Low | Request bodies had no size limit of their own. | Bodies over 256 KB are refused with 413 before they are read. | `tests/security_http.py` |
| 31 | High | Found by testing the limit on the live site instead of a local copy: behind Railway every rate limit could be passed. Railway rewrites `X-Forwarded-For` so that its last entry is Railway's own edge server, which changes from request to request, so one visitor's requests were counted in many separate buckets and the limit was never reached (34 of 34 Ask questions answered). | On Railway the visitor's address is read from `X-Real-IP`, which Railway sets itself and overwrites if a client sends it (`TRUSTED_IP_HEADER`, set by the container). Verified on live: with new forged `X-Forwarded-For`, `X-Real-IP` and `CF-Connecting-IP` headers on every request, 30 questions are answered and the 31st is refused. | `tests/rate_limit_live.py` (runs against the live site), `tests/security_unit.php` |
| 32 | Medium | Found by the API check right after the limits went live: a visitor over the Coingecko budget who asked for shared data (for example `/api/market`) made the site rebuild it from refused calls and store the nearly empty result, which every visitor then saw for a few minutes. | Past the budget the request stops with an error instead of an empty answer, so the cache keeps and serves its last good copy; that visitor gets the older copy or a 429, everyone else gets fresh data. | `tests/security_http.py`: the over-budget visitor gets the last good copy, the next visitor gets real numbers. |

Checked again in this round and found correct: the Reclaim transaction builder (accounts only from the signer's own token accounts, empty only, rent and authority always the signer, nothing but CloseAccount and one memo), the Blink page (only the site's own two Actions), every place the pages write HTML, the SVG cards, the feeds and the CSV, bot permissions in groups (only admins change a group's watchlist or digest, tampered buttons reach read-only screens), every SQL query, redirects, and what the logs and error messages contain.

Reported and left as they are, on purpose:

- If the database is briefly locked, the rate limiter lets the request through instead of refusing it. Refusing would take the site down for everyone during a busy write.
- `/api/collect?secret=` and `/api/telegram/{secret}` still work beside the header forms, for schedulers that cannot send headers. The live site uses neither.
- The bot's own Coingecko calls are limited per Telegram user, not by the daily web budget.
- Markdown exports (`/report/{id}.md`, `/weekly.md`) carry token names as written. They are served as plain text, so nothing runs; whoever renders them elsewhere should escape them.

### Third round, December 13, 2026: Reclaim on mainnet

Reported from mainnet: Reclaim failed in the wallet with only "Unexpected error". Traced to the root and fixed:

| # | Severity | What went wrong | Fix | Proof |
| --- | --- | --- | --- | --- |
| 33 | High | A full Reclaim transaction (20 accounts) was 1,067 bytes. Solana refuses anything over 1,232 bytes, and on mainnet a wallet adds instructions of its own before it sends: Phantom adds Lighthouse safety checks and, when the transaction has none, a priority fee. With too little room left the wallet gives up and answers only "Unexpected error" (Phantom's code -32603). Devnet tests did not show it: they signed the transaction directly, with no wallet adding anything. | At most 12 accounts and 800 bytes per transaction (781 for 12), leaving over 400 bytes for the wallet. The scan and the build share one rule, so the number the page promises is the number the wallet is asked to close. | `tests/wallet_flow.mjs`: a test wallet that adds its own instructions and refuses like Phantom when they do not fit. The old live code failed it (1,066 bytes); the new code passes (781). `tests/reclaim_mainnet.php`, `tests/verify_live.py`. |
| 34 | Medium | The transaction set no network fee of its own, so the wallet had to add one (using more of the room above), and without a priority fee a transaction can fail to land while Solana is busy. | The transaction sets its own compute unit limit and price: the limit from measured use (a quarter or more of margin, checked by simulation; rebuilt with the measured figure if it ever falls short), the price from Solana's recent fees, kept between 20,000 and 300,000 micro-lamports per unit. Total network fee about 0.000006 SOL. | `tests/reclaim_mainnet.php`: three real mainnet wallets, decoded byte by byte and simulated on mainnet; units used always under the limit. A devnet transaction with the new format, below. |
| 35 | Medium | Solana's free public RPC limits requests per address, and Railway shares its outgoing addresses with many apps. A busy RPC meant "Solana RPC did not answer in time" on the scan or the build. | A second free endpoint takes over at once when the first is busy (built-in mainnet fallbacks only stand in for a mainnet RPC; devnet setups never get mainnet answers). Reclaim makes one simulation instead of two. | `app/WalletCheck.php` (`rpcUrls`, `rpc`); `tests/reclaim_mainnet.php` |
| 36 | Low | Wallet errors were shown as the wallet sent them ("Not sent: Unexpected error"), which says nothing about what to do. A wallet with no SOL for the fee got a generic "would fail" message. | Every known wallet code gets plain words and a next step (cancelled, a request already open, not connected, expired, no SOL for the fee, could not finish); the wallet's own words stay in brackets. A wallet with no SOL is told so before the wallet opens. | `tests/wallet_flow.mjs` |
| 37 | Low | Found by the browser test run, which used up one address's lookup budget: past the limit, a token report said "Coingecko has no token with that id" (404), and the coin, NFT, sector and Blink pages, the bot emulator and the Solana routes said "did not answer in time". Both are false: the visitor was only over the limit. | Over a limit, every page and API now answers 429 "Too many new lookups in a short time. Wait a minute and try again", with a `Retry-After` header. A failed lookup on a token report is no longer called a missing token. | `tests/security_http.py`: report, bot emulator, Solana scan and Reclaim build over their limits. |
| 38 | Low | The `ApiError` class lived inside `CoinGecko.php`, so it existed only after Coingecko code had run. Solana code that raised it first would have stopped with "class not found". | Its own file, which the autoloader finds from any code path. Checked that it is the only class whose file name did not match. | `app/ApiError.php` |
| 39 | Low | Found in the start log after the deploy: the data folder had grown from 121 MB (December 7) to 284 MB of the 480 MB limit, about 27 MB a day, so the collector would have paused itself around December 19 or 20, before judging. A size report of the live volume showed why: early reads (the first look at each launch, 365,800 rows and about 106 MB) were kept ten days, but pages use them only until the census has measured the day, about four days later. | Early reads are kept six days. That frees about 45 MB for new rows and leaves the census about 14 MB a day of growth: roughly 370 MB by December 22. | `app/Early.php` (`KEEP`); the data folder size is in the start log and hourly in the service log. |

What was checked on mainnet (read-only, nothing signed): 15 real wallets with between 1 and 12,522 empty token accounts. Every build decoded to the expected instructions only, and every transaction passed an independent simulation on mainnet with its real blockhash.

On chain, with the new format, on devnet: [WYQpxt95...](https://explorer.solana.com/tx/WYQpxt95RjbJotkgNKMfTkcva23KxiHJmbbADs44wY1rFj3pbF2Bx7mLuAWjLuhYBydVRjuS8x7aNphVNrSzBhu?cluster=devnet). It closed 4 empty accounts (3 Token, 1 Token-2022) and left the account holding 5 tokens alone. The rent came back exactly. The fee was 5,760 lamports: 5,000 base and 760 priority. The memo is there and the transaction is finalized.

Not tested: a real Phantom signature on mainnet. The test wallet above reproduces the reported failure and its fix, but it imitates Phantom's behaviour rather than running Phantom. Since the fourth round a Reclaim is confirmed on mainnet, signed by a script holding a test wallet's key; still not by Phantom itself.

### Fourth round, December 15, 2026: claims an outside checker could not verify

An automated checker that works only with public URLs and a burner wallet reported two claims as unverified. Both were real gaps in the evidence, not in the product, and both are closed. Looking for more of the same found four other issues:

| # | Severity | What went wrong | Fix | Proof |
| --- | --- | --- | --- | --- |
| 40 | Medium | "Reclaim transaction unverified": the checker's burner wallet held no empty token accounts, so the Blink answered "nothing to reclaim" and the checker never saw a transaction to inspect. | `/api/reclaim/preview/{address}` returns the exact unsigned transaction, every account with its role, every instruction in words, six safety checks (unsigned, the wallet is the only signer, known programs only, no System program so no SOL transfer, every CloseAccount sends the rent to the wallet and is authorized by it, under 800 bytes) and a Solana Explorer inspector link for the same bytes. For a wallet with nothing to close it builds the transaction for a public example wallet instead. The Blink's answer for an empty wallet and the Reclaim page's empty state link there. | `tests/verify_live.py` "Reclaim preview" decodes the bytes again, independently |
| 41 | Medium | "Census survival figure unverified": the 2.1 minute half-life could not be recounted from the public endpoints (the checker opened `/api/survivor-holders`, a different dataset). | [`/api/verify/survival`](https://aftermint-production.up.railway.app/api/verify/survival) recounts the half-life from the census rows with plain SQL, separately from the Kaplan-Meier curve the site draws, and gives the raw CSV of every day in the range and random tokens to open on GeckoTerminal. [`/api/verify`](https://aftermint-production.up.railway.app/api/verify) lists every headline claim with its value and evidence; `llms.txt` lists these routes first and `robots.txt` allows them. `tests/check_census.py` recounts from the CSVs alone. | Week of December 4 to 10: 294,338 tokens in the CSVs, recounted half-life 125.0 s, site 124.7 s (0.2% apart) |
| 42 | Low | The real liquidity share (about 2% at day 3) could not be recounted: the CSV had no liquidity column. | The census CSV gains `liquidity_usd_at_day3` as its last column (the others are unchanged); `/api/liquidity` gives the counts. The column keeps the day 3 value on purpose: a later re-check can mark a token stopped, so filtering on today's status would undercount (a first recount that did so got 1.27%). | `tests/check_census.py --range all` on the live site: 10,909 of 464,020 tokens (2.35%), the same as `/api/liquidity`; half-life over the whole census 127.0 s recounted, 126.6 s on the site |
| 43 | Low | Found while testing on mainnet: the pages said every token account locks "about 0.002 SOL". Solana lowered rent, so a new token account holds 754,475 lamports (about 0.00075 SOL); only accounts made before hold about 0.002. The amounts Reclaim shows were always right, because they are read from each account. | The text reads "0.0008 to 0.002 SOL" in all 13 places. | `getMinimumBalanceForRentExemption(165)` on mainnet: 754,475 |
| 45 | Low | Found by opening the URL the checker had tried: `/api/survivor-holders?date=2026-12-10` said 40,752 launches while the census has 43,774 for that day. The list treated a day as final at 90 of its 96 launch windows and then kept it for a week, so it froze while the day was still filling; any `?date=` for an unfinished day did the same. | The cache now follows how many windows of the day are measured (a filling day is rebuilt at most every two hours), the latest day is the newest one with all 96 windows, and an unfinished day says so (`complete`, `windows_measured`, a note). | December 10 now answers 43,774 launches, complete; December 11 answers "82 of 96 launch windows" |
| 44 | Low | Nothing public showed that the collector and the bot keep running. | [`/api/health`](https://aftermint-production.up.railway.app/api/health): when the collector last ran, how far the census reaches, today's early read, when the bot last polled. | `tests/verify_live.py` "collector running" |

Reclaim on mainnet, end to end, with the checker's own burner wallet (its owner provided the key for this test; it was read from a file by the test script and never printed or stored):

1. Three empty token accounts created for the wallet (CreateAccountWithSeed and InitializeAccount3 on the USDC mint): [61KH7MYy...](https://explorer.solana.com/tx/61KH7MYyYhzRnrz24iEM6FYpF3nXGwbeF8f14eEfeFWkNYcYwbeCbEQAurKSQhRauCyemZUiZncA33JLSP7snPmG).
2. The live Blink asked for the Reclaim. Before signing, every instruction was decoded: a compute unit limit (35,000) and price (20,000 micro-lamports), three CloseAccount sending the rent to the wallet, one memo. Nothing else.
3. Signed by the wallet and sent: [49HT3y6C...](https://explorer.solana.com/tx/49HT3y6Cn4BdTTwnKtE35ziCSjMK7JPqSuQfRQQ135dn2AaxvGdhNizzTxVpxAb6afx5cXmvSxCAURXEL5rUDioe), finalized, 429 bytes, 23,238 compute units, 0.002263 SOL of rent back. `/api/solana/status` reported it finalized. The whole test cost the wallet 0.000013 SOL in fees.
4. Three new empty token accounts were then left in the same wallet ([5Na5LgER...](https://explorer.solana.com/tx/5Na5LgERaqgE9dnXx5NWaVHQe8Mdo8ffq7EzLRRRizXoyGGf4xx4h3rVdNKWn42hTooH8s7WJcwoeGtjBUcGCPRr)), so the checker's next run gets its own Reclaim transaction from the Blink (429 bytes, 3 CloseAccount) instead of "nothing to reclaim".

A coincidence a checker may notice: December 1 and December 10 both have exactly 43,774 tokens. Checked: the two CSVs share no token, their launch times fall on their own days, and their launchpad mix differs (Pump.fun 40,284 against 40,929).

### Security tests

```bash
php tests/security_unit.php           # 26 checks on the app code, no network
node tests/link_filter_check.mjs      # 15 hostile links and names through the Ask formatter
php -S 127.0.0.1:8231 index.php       # then, in another terminal:
python tests/security_http.py         # 31 checks over HTTP against that local copy
python tests/rate_limit_live.py       # the Ask limit on the live site, with forged address headers
php tests/reclaim_mainnet.php         # Reclaim built for real mainnet wallets, decoded and simulated (read-only)
node tests/wallet_flow.mjs            # the Reclaim page with a test wallet that behaves like Phantom on mainnet
```

Last results (December 9 and 10, 2026): 26 of 26, 15 of 15 and 31 of 31 passed (December 13), and the live rate limit test passed (refused at request 31). `tests/security_http.py` pre-fills rate limit counters in the local database, which is why it runs against a local copy.

## Secrets

- `.env` is git-ignored and was never committed: a scan of every commit finds no API key, bot token, private key or cron secret, and none of the real values appears anywhere in the history.
- On Railway the keys are service variables, sent through stdin when they were set. The container writes them to `.env` at start, readable by the web server only, and `.htaccess` refuses every dot file.
- The live server answers 403 or 404 for 17 private paths, in upper and lower case: `/.env`, the database and its journal, `/app/...`, `/bin/...`, `/deploy/...`, `/tests/...`, `/Dockerfile`, `/railway.json`, `/.git/config`, `/README.md` and this file (checked by `tests/verify_live.py`).
- The server never holds a Solana key and never signs: it builds an unsigned transaction, the visitor's wallet shows it and signs it.

## Data integrity

- Every Coingecko request goes to `https://pro-api.coingecko.com/api/v3` with the key in the `x-cg-pro-api-key` header (`app/CoinGecko.php`).
- Some new pools carry impossible candles at the source (one graduated token showed a $1.7 billion value for 60 hours on $7 of hourly volume). Token charts leave out any candle more than 1,000 times above the last believable close, break the line there, and say how many candles were left out (`TokenCheck::believable`). A real rise passes step by step.
- Estimates are labeled as estimates on their pages (past sector shares, treasury costs rebuilt from filings, implied staking yield); numbers that need more time say "pending".

## Known limits

- Blinks do not unfold inside X posts right now: Dialect paused dial.to and its registry in late 2026. The Blink works on the site's `/blink` page and in apps that read Solana Actions.
- Reclaim was signed and sent on devnet with a test wallet. On mainnet the transaction is built and simulated for real wallets; a real Phantom signature on mainnet was not part of these tests.
- The site runs on Railway's free plan: $5 of usage a month and a 0.5 GB volume. The collector pauses before the data folder reaches 480 MB. At about 14 MB of census a day that is around the end of December, after judging; the site keeps serving everything measured until then.
- The Coingecko Analyst access used by the census is free until December 31, 2026.
- The census starts on December 1, 2026. A launch is measured once it is three days old; the newest days use the early read until then.
- No Content Security Policy header yet: the pages use inline styles, so a strict policy needs more work. Text is escaped on output and Ask links are filtered (findings 6 and 8), which is what a policy would back up.
- Rate limits are per visitor address. They stop one visitor from using up the Coingecko key or the Solana RPC. They do not stop a large flood from many addresses: the free plan runs 10 web workers, and only Railway's edge sits in front of them.
- The public API sends `Access-Control-Allow-Origin: *` on purpose: it is read-only, holds no user data, and Solana Actions require it.
- The security review was done by us and by an AI reviewer. No outside firm has tested the site.
- The public Solana RPC limits requests; the app switches to a second free endpoint when the first is busy. A free keyed RPC (Helius, no card) in `SOLANA_RPC_URL` removes most of these limits.
