<?php
// OpenAPI 3.1 description of the public JSON API, served at /openapi.json.

class OpenApi
{
    private static function get($summary, $desc, $params = array(), $tag = 'Census')
    {
        return array('get' => array(
            'summary' => $summary,
            'description' => $desc,
            'tags' => array($tag),
            'parameters' => $params,
            'responses' => array(
                '200' => array('description' => 'JSON', 'content' => array('application/json' => array('schema' => array('type' => 'object')))),
                '400' => array('description' => 'Invalid input: {"error":"bad_request","message":"..."}'),
                '502' => array('description' => 'Coingecko did not answer in time'),
            ),
        ));
    }

    private static function q($name, $desc, $type = 'string', $required = false, $enum = null)
    {
        $schema = array('type' => $type);
        if ($enum) {
            $schema['enum'] = $enum;
        }
        return array('name' => $name, 'in' => 'query', 'required' => $required, 'description' => $desc, 'schema' => $schema);
    }

    private static function p($name, $desc)
    {
        return array('name' => $name, 'in' => 'path', 'required' => true, 'description' => $desc, 'schema' => array('type' => 'string'));
    }

    public static function spec()
    {
        $msg = array('type' => 'object', 'properties' => array('role' => array('type' => 'string', 'enum' => array('user', 'assistant')), 'text' => array('type' => 'string')));
        $agentBody = array('type' => 'object', 'properties' => array('messages' => array('type' => 'array', 'items' => $msg)), 'required' => array('messages'));
        $range = self::q('range', 'day = latest complete launch day, week = last 7 days, all = whole census', 'string', false, array('day', 'week', 'all'));
        return array(
            'openapi' => '3.1.0',
            'info' => array(
                'title' => 'Aftermint API',
                'version' => AM_VERSION,
                'description' => 'Survival census of Solana launchpad tokens, built on Coingecko onchain data. Free, no key, read-only. Please cache on your side and credit "Data provided by Coingecko, analysis by Aftermint".',
            ),
            'servers' => array(array('url' => rtrim(am_abs('/'), '/'))),
            'paths' => array(
                '/api/summary' => self::get('Survival summary', 'Half-life and survival checkpoints overall and per launchpad for a launch range.', array($range)),
                '/api/launchpads' => self::get('List launchpads', 'Every tracked launchpad with slug, Coingecko DEX id and measured launches.'),
                '/api/launchpad/{slug}' => self::get('Launchpad stats', 'Figures, bonding curve positions when measured, best and worst launch hours, half-life by day, batch trade share.', array(self::p('slug', 'pump-fun, meteora-dbc, bags, letsbonk, raydium-launchlab, ...'), $range)),
                '/api/odds' => self::get('Survival odds', 'Of tokens from a launchpad still trading at a given age, the share still trading after a further horizon.', array(self::q('launchpad', 'Launchpad slug; empty for all launchpads'), self::q('age', 'Age in seconds since launch', 'integer', true), self::q('horizon', 'Further seconds, default 86400', 'integer'))),
                '/api/range/{date}' => self::get('One launch day', 'Survival curves, at-risk counts and the launchpad table for a census day, or the early read (launch counts, second hour share) for a day the census has not reached yet.', array(self::p('date', 'YYYY-MM-DD, UTC'), self::q('view', 'Shape of the payload', 'string', false, array('home', 'launchpads', 'launchpad', 'themes')), self::q('lp', 'Launchpad slug, for view=launchpad'))),
                '/api/daily' => self::get('Daily note for today', 'Early read of today, with paragraphs, figures, most traded launches and an X thread.', array(), 'Notes'),
                '/api/daily/{date}' => self::get('Daily note for a date', 'Final census note when the day is three days old, otherwise the early read.', array(self::p('date', 'YYYY-MM-DD, UTC')), 'Notes'),
                '/api/trenches' => self::get('Live launch board', 'Three columns: newest launches, tokens at 40% or more of their bonding curve, tokens that just graduated. Each card has a census base rate.', array(), 'Live'),
                '/api/live' => self::get('Newest launches', 'The "new" column of the live board.', array(), 'Live'),
                '/api/token/{address}' => self::get('Token check', 'Trading or dead, age, last trade, launchpad, bonding curve, odds, market data, security flags, price candles and holder history.', array(self::p('address', 'Solana token mint address')), 'Checks'),
                '/api/check' => self::get('What was pasted', 'Classifies a pasted string: a census token, any other token, a wallet, or not a Solana address. The search box and the bot use it.', array(self::q('q', 'A token address, wallet address, or any text', 'string', true)), 'Checks'),
                '/api/candles/{address}' => self::get('Live chart', 'Price and FDV candles for any Solana token from the pool it trades in (or the pool it migrated into). Cached 15 seconds.', array(self::p('address', 'Solana token mint address')), 'Live'),
                '/api/wallet/{address}' => self::get('Wallet check','Dead share of traded tokens, PnL on dead versus living tokens, stuck value, rent in empty token accounts.', array(self::p('address', 'Solana wallet address')), 'Checks'),
                '/api/cohort' => self::get('Census tokens', 'Tokens of one launch day with lifespan and status, 50 per page.', array(self::q('date', 'YYYY-MM-DD', 'string', true), self::q('launchpad', 'Launchpad slug'), self::q('status', 'Filter', 'string', false, array('all', 'alive', 'dead', 'graduated')), self::q('page', 'Page number', 'integer'))),
                '/api/census.csv' => array('get' => array('summary' => 'Census CSV', 'description' => 'One row per token for a launch day.', 'tags' => array('Census'), 'parameters' => array(self::q('date', 'YYYY-MM-DD', 'string', true)), 'responses' => array('200' => array('description' => 'CSV', 'content' => array('text/csv' => new stdClass()))))),
                '/api/board' => self::get('Full board', 'Every curve and summary behind the site (large).'),
                '/api/market' => self::get('Market context', 'SOL price, Solana Meme category and trending Solana pools.', array(), 'Live'),
                '/api/sectors' => self::get('Solana sector rotation', 'Share of Solana token market cap by sector now, 1, 7 and 30 days ago, returns, volume share, top tokens, 7 day movers and the weekly note.', array(self::q('sector', 'Optional sector key: ai, depin, payments, rwa, memes, defi, gaming, infra, other')), 'Markets'),
                '/api/treasuries' => self::get('Solana treasury companies', 'Public companies holding SOL: holdings, average cost, unrealized PnL, break-even, mNAV, stress level and transactions with sources.', array(self::q('company', 'Optional company name or ticker for its full history')), 'Markets'),
                '/api/recap' => self::get('Daily market recap', 'SOL, 24 hour Solana movers, volume leaders, sector moves, launches today, fresh graduations, treasury summary and an X thread.', array(), 'Markets'),
                '/api/stablecoins' => self::get('Stablecoins on Solana', 'Supply of each stablecoin on Solana, share of total supply, peg, DEX volume.', array(), 'Markets'),
                '/api/staking' => self::get('Liquid staking', 'SOL held in Solana liquid staking tokens, share, exchange rate, implied yield.', array(), 'Markets'),
                '/api/perps' => self::get('Perps and funding', 'Open interest, volume and funding for SOL and Solana tokens.', array(), 'Markets'),
                '/api/sol-markets' => self::get('Where SOL trades', 'SOL volume, depth and spread by exchange, plus DEX volume.', array(), 'Markets'),
                '/api/dominance' => self::get('SOL vs the market', 'SOL dominance, SOL/BTC and SOL/ETH over a year.', array(), 'Markets'),
                '/api/trending' => self::get('Trending study', 'Trending now and price 24 and 72 hours after trending.', array(), 'Markets'),
                '/api/listings' => self::get('New listings', 'Latest Coingecko listings by chain, Solana listings since listing.', array(), 'Markets'),
                '/api/holders' => self::get('Holder concentration', 'Top 10, 20, 40 wallet shares for the largest Solana tokens.', array(), 'Markets'),
                '/api/coin/{id}' => self::get('Token profile', 'One coin by Coingecko id: market data, supply, 90 day history, onchain holders and pools.', array(self::p('id', 'Coingecko coin id')), 'Markets'),
                '/api/nft/{id}' => self::get('NFT collection', 'One NFT collection by Coingecko id: floor, volume, owners, 90 day history.', array(self::p('id', 'Coingecko NFT id')), 'Markets'),
                '/api/weekly' => self::get('Weekly report', 'The Solana week written from the data, with Markdown.', array(), 'Research'),
                '/api/screener' => self::get('Screener', 'Every Solana token with every metric.', array(), 'Research'),
                '/api/risk' => self::get('Risk and beta', 'Beta, correlation and volatility against SOL.', array(), 'Research'),
                '/api/drawdowns' => self::get('Road to ATH', 'Distance from the all-time high.', array(), 'Research'),
                '/api/holder-growth' => self::get('Holder growth', 'Holder change against price, 40 largest tokens.', array(), 'Research'),
                '/api/top-holders/{address}' => self::get('Top 25 holders', 'The 25 largest wallets of a Solana token: rank, address, label, amount, share of supply and USD value, with top 10 and top 25 shares. Cached 60 seconds.', array(array('name' => 'address', 'in' => 'path', 'required' => true, 'description' => 'Solana token mint', 'schema' => array('type' => 'string'))), 'Live'),
                '/api/trades/{address}' => self::get('Latest trades', 'Newest buys and sells of a Solana token across every pool, from the token side, with buys against sells, net flow, unique and most active wallets. Cached 8 seconds.', array(array('name' => 'address', 'in' => 'path', 'required' => true, 'description' => 'Solana token mint', 'schema' => array('type' => 'string')), self::q('min', 'Smallest trade in USD: 0, 10, 100 or 1000. Default 10.', 'integer')), 'Live'),
                '/api/rwa' => self::get('Real-world assets on Solana', 'Tokenized stocks, treasuries, gold and credit on Solana: value by type and token, share of each minted on Solana.', array(), 'Markets'),
                '/api/chains' => self::get('Solana against other chains', 'DEX volume, trades, trade size, liquidity and new pools in the 100 busiest pools of six chains, plus base chain coins.', array(), 'Markets'),
                '/api/narratives' => self::get('Narratives map', 'Every Coingecko category with $50M+ market cap: size, 24 hour change, volume, Solana flag.', array(), 'Markets'),
                '/api/mood' => self::get('Market mood', 'Solana market mood from 0 to 100 and the five readings behind it.', array(), 'Markets'),
                '/api/today' => self::get('What moved SOL today', "SOL's 24 hour move split into the part bitcoin explains and SOL's own part, with sector moves.", array(), 'Markets'),
                '/api/correlations' => self::get('Correlation matrix', 'Correlation of 4-hour returns over 7 days between the 15 largest Solana tokens, BTC, ETH and SOL.', array(), 'Research'),
                '/api/treasury-league' => self::get('Treasury league', 'Treasury companies holding SOL, bitcoin and ether: value, cost, profit or loss, under water.', array(), 'Markets'),
                '/api/sector/{sector}' => self::get('Sector deep dive', 'Every Solana-native token in one sector with returns, beta, float and holder concentration.', array(array('name' => 'sector', 'in' => 'path', 'required' => true, 'description' => 'defi, memes, infra, gaming, depin, rwa, payments or ai', 'schema' => array('type' => 'string'))), 'Research'),
                '/api/report/{id}' => self::get('Token research note', 'An automatic written research note on one token, with Markdown.', array(array('name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Coingecko coin id', 'schema' => array('type' => 'string'))), 'Research'),
                '/api/thread' => self::get('X thread', 'A ready-to-post X thread written from live numbers: an opening post, three to six true statements and a closing post with the source page. A new version on every call unless v is given; the same v always returns the same thread. Every post fits in 280 characters.', array(self::q('topic', 'What the thread is about. Default: mix.', 'string', false, array('launches', 'market', 'sectors', 'onchain', 'capital', 'mix', 'day')), self::q('v', 'Version number from 1 to 999999, to get the same thread again.', 'integer'), self::q('date', 'YYYY-MM-DD in UTC, for topic day only.')), 'Media'),
                '/api/statements' => self::get('Statements', 'Every short, true statement the site can make for a topic, with its other wordings, its source page and when that data last updated.', array(self::q('topic', 'Default: mix (every topic).', 'string', false, array('launches', 'market', 'sectors', 'onchain', 'capital', 'mix', 'day')), self::q('date', 'YYYY-MM-DD in UTC, for topic day only.')), 'Media'),
                '/api/statement' => self::get('One statement', 'One true statement picked at random (or by v), ready to post on its own with its source link.', array(self::q('topic', 'Default: mix.'), self::q('v', 'Version number, to get the same statement again.', 'integer')), 'Media'),
                '/api/why' => self::get('Why it moved', 'The biggest Solana movers of the last 24 hours with the reasons the data shows (market or own move from beta to SOL, sector, turnover, trending, listing, all-time high, pool buys, $1,000+ trades). No model writes them.', array(), 'Markets'),
                '/api/changes' => self::get('What changed today', 'Notable changes against the day before by fixed rules, each with numbers and a page, plus the last 14 days.', array(), 'Markets'),
                '/api/creator/{mint}' => self::get('Creator check', 'The token creator wallet (Coingecko developer address), its share of the supply, and the other launchpad tokens Coingecko confirms it created, dead or alive.', array(self::p('mint', 'Solana token mint address')), 'Census'),
                '/api/survivor-holders' => self::get('Survivor holders', 'Wallets most often among the top 25 holders of the launchpad tokens still trading three days after launch (latest final day). Program accounts removed by an ed25519 curve check.', array(self::q('date', 'YYYY-MM-DD, a final census day')), 'Census'),
                '/api/search' => self::get('Search', 'Pages, Coingecko coins on Solana, census tokens, glossary terms and addresses.', array(self::q('q', 'Words, a symbol or an address', 'string', true)), 'Docs'),
                '/api/alerts' => self::get('Telegram alerts status', 'Whether the Telegram bot is on, its link, and how many chats and tokens it watches.', array(), 'Media'),
                '/api/glossary' => self::get('Glossary', 'Every term and short form used on Aftermint, in plain words.', array(self::q('q', 'Optional search word')), 'Docs'),
                '/api/stories' => self::get('Data stories', 'Story titles, chapters and what each means.', array(), 'Research'),
                '/api/season' => self::get('Solana Season Index', 'Share of the 50 largest Solana tokens that beat SOL over 7, 30 and 200 days, ranking and daily history.', array(), 'Markets'),
                '/api/dexes' => self::get('Solana DEX share', 'Volume, liquidity and trade size by DEX for the 200 busiest Solana pools.', array(), 'Markets'),
                '/api/volume' => self::get('Volume check', 'Wash trading signals for the 200 busiest Solana pools.', array(self::q('verdict', 'suspect (default), watch or organic', 'string', false, array('suspect', 'watch', 'organic'))), 'Markets'),
                '/api/supply' => self::get('Supply overhang', 'Market cap against fully diluted value for Solana tokens, by sector and token.', array(), 'Markets'),
                '/api/nfts' => self::get('Solana NFT market', 'Top Solana NFT collections: floors in SOL and USD, volume, sales.', array(), 'Markets'),
                '/api/liquidity' => self::get('Real liquidity, all launchpads', 'Share of launches still trading with $1,000+ in pools at day 3, 7 and 30.', array(), 'Census'),
                '/api/liquidity/{launchpad}' => self::get('Real liquidity, one launchpad', 'Share of launches still trading with $1,000+ in pools at day 3, 7 and 30.', array(self::p('launchpad', 'Launchpad slug, for example pump-fun')), 'Census'),
                '/api/agent' => array('post' => array(
                    'summary' => 'Ask the agent',
                    'description' => 'Question in, short answer out, computed from the census and Coingecko data.',
                    'tags' => array('Agent'),
                    'requestBody' => array('required' => true, 'content' => array('application/json' => array('schema' => $agentBody))),
                    'responses' => array('200' => array('description' => '{"reply": "...", "links": [...], "suggestions": [...], "engine": "built-in"}')),
                )),
                '/api/actions/reclaim' => array(
                    'get' => array('summary' => 'Reclaim, as a Solana Action', 'description' => 'Solana Action metadata (title, icon, description, button) for the Reclaim Blink. CORS open, X-Action-Version and X-Blockchain-Ids headers set. /actions.json maps /reclaim to it.', 'tags' => array('Solana'), 'responses' => array('200' => array('description' => 'ActionGetResponse'))),
                    'post' => array('summary' => 'Build the Reclaim transaction', 'description' => 'Body {"account": "<base58 address>"}. Returns {"type": "transaction", "transaction": "<base64>", "message": "..."}: an unsigned transaction, fee payer = account, that closes up to 12 empty token accounts with CloseAccount (rent to the owner) plus a memo. Simulated on Solana before it is returned. 422 with {"message"} when there is nothing to close.', 'tags' => array('Solana'),
                        'requestBody' => array('required' => true, 'content' => array('application/json' => array('schema' => array('type' => 'object', 'properties' => array('account' => array('type' => 'string')), 'required' => array('account'))))),
                        'responses' => array('200' => array('description' => 'ActionPostResponse'), '422' => array('description' => 'Nothing to close, or the simulation failed'))),
                ),
                '/api/reclaim/{address}' => self::get('Reclaimable rent', 'Read-only: empty token accounts a wallet can close now, the SOL they lock, the next batch, and which held census tokens. Add ?fresh=1 to skip the 15 second cache.', array(self::p('address', 'Solana wallet address')), 'Solana'),
                '/api/reclaim/preview/{address}' => self::get('Reclaim transaction, decoded', 'The exact unsigned Reclaim transaction for this wallet, decoded: every account with its role, every instruction in words, six safety checks (unsigned, the wallet is the only signer, known programs only, no SOL transfer, all rent to the wallet, under 800 bytes) and a Solana Explorer inspector link for the same bytes. A wallet with no empty token accounts gets the same transaction built for a public example wallet. /api/reclaim/preview alone shows the example.', array(self::p('address', 'Solana wallet address')), 'Solana'),
                '/api/verify' => self::get('Every claim and its evidence', 'Each headline claim of Aftermint, its value now and the public URLs that check it. No key or wallet needed.', array(), 'Proof'),
                '/api/verify/survival' => self::get('Half-life, recounted', 'The census half-life recounted from the rows with plain SQL, next to the number the site shows, with the share stopped within 1, 2 and 5 minutes, 1 hour and 1 day, the raw CSV of every day in the range and random tokens to open on GeckoTerminal.', array(self::q('range', 'week (the homepage figure), day (the latest complete launch day) or all (the whole census, with the real liquidity count)', 'string', false, array('week', 'day', 'all')), self::q('date', 'One launch day, YYYY-MM-DD; overrides range')), 'Proof'),
                '/api/health' => self::get('Health', 'When the census collector last ran (every 15 minutes), how far the census reaches, today\'s early read and when the Telegram bot last polled.', array(), 'Proof'),
                '/api/solana/status' => self::get('Transaction status', 'Where a sent transaction stands: pending, processed, confirmed, finalized or failed.', array(self::q('sig', 'Transaction signature (base58)', 'string', true)), 'Solana'),
                '/mcp' => array('post' => array(
                    'summary' => 'MCP server (Streamable HTTP)',
                    'description' => 'Model Context Protocol endpoint exposing the same tools. Add with: claude mcp add --transport http aftermint ' . am_abs('/mcp'),
                    'tags' => array('Agent'),
                    'responses' => array('200' => array('description' => 'JSON-RPC response'), '202' => array('description' => 'Notification accepted')),
                )),
            ),
        );
    }
}
