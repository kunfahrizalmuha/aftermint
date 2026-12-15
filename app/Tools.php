<?php
// One set of read-only tools behind the public JSON API, the MCP server and the Ask agent, so all three give
// the same answers. Every tool returns plain arrays; numbers are raw (seconds, shares from 0 to 1, USD) with a
// short human text where it helps. Invalid input throws ToolError with a message meant for the caller.

class Tools
{
    /** Tool catalog in MCP form: name, title, description, JSON Schema for the input. */
    public static function catalog()
    {
        $lp = array('type' => 'string', 'description' => 'Launchpad slug or name, for example pump-fun, meteora-dbc, bags, letsbonk, raydium-launchlab. See list_launchpads.');
        $range = array('type' => 'string', 'enum' => array('day', 'week', 'all'), 'description' => 'day = latest complete UTC launch day, week = last 7 days, all = whole census. Default day.');
        $addr = array('type' => 'string', 'description' => 'Solana address in base58, 32 to 44 characters.');
        return array(
            array('name' => 'survival_summary', 'title' => 'Survival summary', 'description' => 'Half-life and survival of Solana launchpad tokens for a launch range, overall and per launchpad: share still trading after 1 minute, 1 hour, 24 hours, graduation rate, share trading when measured three days later.', 'inputSchema' => array('type' => 'object', 'properties' => array('range' => $range))),
            array('name' => 'launchpad_stats', 'title' => 'Launchpad stats', 'description' => 'Detailed census numbers for one launchpad: survival checkpoints, half-life, graduation, bonding curve positions when measured, best and worst launch hours, half-life by day, batch trade share.', 'inputSchema' => array('type' => 'object', 'properties' => array('launchpad' => $lp, 'range' => $range), 'required' => array('launchpad'))),
            array('name' => 'survival_odds', 'title' => 'Survival odds', 'description' => 'Base rate from the census: of tokens from this launchpad still trading at a given age, the share still trading after a further horizon. Not a prediction for any single token.', 'inputSchema' => array('type' => 'object', 'properties' => array('launchpad' => $lp, 'age_seconds' => array('type' => 'integer', 'minimum' => 0, 'description' => 'Current age of the token in seconds since launch. Use 0 for a question about tokens from launch, such as "do tokens survive a day" (age 0, horizon 86400).'), 'horizon_seconds' => array('type' => 'integer', 'minimum' => 60, 'description' => 'How much longer, in seconds. Default 86400 (one day).')), 'required' => array('age_seconds'))),
            array('name' => 'check_token', 'title' => 'Check a token', 'description' => 'Survival check for any Solana token: trading or dead, age, last trade, launchpad, bonding curve, odds of lasting another day, market data and security flags.', 'inputSchema' => array('type' => 'object', 'properties' => array('address' => $addr), 'required' => array('address'))),
            array('name' => 'check_wallet', 'title' => 'Check a wallet', 'description' => 'Wallet graveyard: how many tokens a Solana wallet traded are dead, PnL on dead versus living tokens, value stuck in illiquid tokens and SOL rent locked in empty token accounts (read from Solana RPC).', 'inputSchema' => array('type' => 'object', 'properties' => array('address' => $addr), 'required' => array('address'))),
            array('name' => 'daily_note', 'title' => 'Daily note', 'description' => 'Written note for one UTC launch day: final census numbers when the day is three days old, otherwise an early read from the first hours of every launch. Includes a ready-to-post X thread.', 'inputSchema' => array('type' => 'object', 'properties' => array('date' => array('type' => 'string', 'description' => 'YYYY-MM-DD in UTC. Default: today.')))),
            array('name' => 'live_launches', 'title' => 'Live launches', 'description' => 'Tokens moving right now on Solana launchpads, with a census base rate on each: newest launches, tokens close to graduating, or tokens that just graduated.', 'inputSchema' => array('type' => 'object', 'properties' => array('column' => array('type' => 'string', 'enum' => array('new', 'almost', 'graduated'), 'description' => 'Default new.'), 'limit' => array('type' => 'integer', 'minimum' => 1, 'maximum' => 20, 'description' => 'Default 10.')))),
            array('name' => 'census_tokens', 'title' => 'Census tokens', 'description' => 'Tokens from one launch day in the census, with lifespan and status when measured. 50 per page.', 'inputSchema' => array('type' => 'object', 'properties' => array('date' => array('type' => 'string', 'description' => 'YYYY-MM-DD, a day covered by the census.'), 'launchpad' => $lp, 'status' => array('type' => 'string', 'enum' => array('all', 'alive', 'dead', 'graduated')), 'page' => array('type' => 'integer', 'minimum' => 1)), 'required' => array('date'))),
            array('name' => 'sector_rotation', 'title' => 'Solana sector rotation', 'description' => 'Share of Solana token market cap by sector (AI, DePIN, payments, RWA, memes, DeFi, gaming, infrastructure) now, 1, 7 and 30 days ago, with sector returns, volume share, top tokens, biggest movers and a written weekly note.', 'inputSchema' => array('type' => 'object', 'properties' => array('sector' => array('type' => 'string', 'description' => 'Optional sector key for its top tokens: ai, depin, payments, rwa, memes, defi, gaming, infra, other.')))),
            array('name' => 'treasury_companies', 'title' => 'Solana treasury companies', 'description' => 'Public companies holding SOL: holdings, average cost (reported or rebuilt from filings), unrealized PnL, how far SOL must rise for each to break even, mNAV, stress level and recent purchases with source links.', 'inputSchema' => array('type' => 'object', 'properties' => array('company' => array('type' => 'string', 'description' => 'Optional company name or ticker for its full purchase history.')))),
            array('name' => 'market_recap', 'title' => 'Solana market recap', 'description' => 'Today in one call: SOL price, biggest Solana movers over 24 hours, volume leaders, sector moves, launches so far today, fresh graduations, treasury summary, and a ready-to-post X thread.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'season_index', 'title' => 'Solana Season Index', 'description' => 'Share of the 50 largest Solana-native tokens that beat SOL over 7, 30 and 200 days (75+ token season, 25 or less SOL season), with every token ranked against SOL and the daily history.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'dex_share', 'title' => 'Solana DEX share', 'description' => 'Volume, liquidity, average trade and turnover by DEX for the 200 busiest Solana pools of the last 24 hours, split into SOL and stablecoin pairs and token pools.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'volume_check', 'title' => 'Volume check', 'description' => 'Wash trading signals for the 200 busiest Solana pools: unique wallets, trades per wallet, volume per wallet, turnover, lookalike tokens, and the share of token-pool volume that looks washed.', 'inputSchema' => array('type' => 'object', 'properties' => array('verdict' => array('type' => 'string', 'enum' => array('suspect', 'watch', 'organic'), 'description' => 'Which pools to list. Default suspect.')))),
            array('name' => 'supply_overhang', 'title' => 'Supply overhang', 'description' => 'Market cap against fully diluted value for Solana tokens: value not circulating yet, overall, by sector and by token, plus how low-float tokens performed over 30 days.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'nft_market', 'title' => 'Solana NFT market', 'description' => 'Top Solana NFT collections: market cap, floors in SOL and USD, 24 hour volume, sales, owners and the biggest floor moves.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'token_profile', 'title' => 'Token profile', 'description' => 'One coin by Coingecko id: price, market cap, supply, 90 day price and market cap history, performance against SOL, and for Solana tokens the holders, authorities and busiest pools.', 'inputSchema' => array('type' => 'object', 'properties' => array('id' => array('type' => 'string', 'description' => 'Coingecko coin id, for example bonk or jupiter-exchange-solana.')), 'required' => array('id'))),
            array('name' => 'nft_collection', 'title' => 'NFT collection', 'description' => 'One NFT collection by Coingecko id: floor in SOL and USD, 90 day floor, volume and market cap history, owners, sales, all-time high.', 'inputSchema' => array('type' => 'object', 'properties' => array('id' => array('type' => 'string', 'description' => 'Coingecko NFT id, for example mad-lads.')), 'required' => array('id'))),
            array('name' => 'stablecoins_on_solana', 'title' => 'Stablecoins on Solana', 'description' => 'Dollars of each stablecoin living on Solana, read from each Solana mint, with share of the coin\'s total supply, peg and DEX volume.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'liquid_staking', 'title' => 'Solana liquid staking', 'description' => 'SOL held in each Solana liquid staking token, market share, SOL exchange rate and the staking yield implied by price.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'perps_funding', 'title' => 'Perps and funding', 'description' => 'Open interest, volume, funding and open interest against market cap for SOL and Solana tokens on Binance, Bybit, OKX, Hyperliquid, Gate and MEXC.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'sol_markets', 'title' => 'Where SOL trades', 'description' => 'SOL volume, 2% order book depth and spread by exchange, quote currencies, and SOL volume on Solana DEXes, with a volume against depth check.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'sol_dominance', 'title' => 'SOL against the market', 'description' => 'SOL share of total crypto market cap over a year, and SOL priced in BTC and ETH.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'trending_study', 'title' => 'Trending, then what?', 'description' => 'Coins, NFTs and categories trending on Coingecko now, and the median price change 24 and 72 hours after a coin first trends.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'new_listings', 'title' => 'New listings', 'description' => 'The 200 latest Coingecko listings by home chain, and every Solana listing with its price change since listing.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'holder_concentration', 'title' => 'Holder concentration', 'description' => 'For the 40 largest Solana tokens: holder count, share of supply held by the top 10, 11 to 20 and 21 to 40 wallets, and mint or freeze authority.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'weekly_report', 'title' => 'Weekly report', 'description' => 'The Solana week written from the data: a short list of takeaways and one section per topic (sectors, season, launches, DEX volume, stablecoins, staking, leverage, treasuries, drawdowns, holders, listings, dominance, risk), each with what it means. Includes Markdown.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'screen_tokens', 'title' => 'Screen Solana tokens', 'description' => 'Filter the Solana token universe: sector, minimum market cap, beating SOL over 30 days, under half the supply circulating, near the all-time high, with perps. Returns up to 50 rows with price moves, float, turnover, beta, top 10 holders and open interest.', 'inputSchema' => array('type' => 'object', 'properties' => array('sector' => array('type' => 'string', 'description' => 'Sector name, for example AI, Memes, DeFi, DePIN.'), 'min_mcap' => array('type' => 'number', 'description' => 'Minimum market cap in USD.'), 'beat_sol' => array('type' => 'boolean'), 'low_float' => array('type' => 'boolean'), 'near_high' => array('type' => 'boolean'), 'has_perps' => array('type' => 'boolean'), 'sort' => array('type' => 'string', 'description' => 'Field to sort by, descending: mcap, ch24, ch7, ch30, vs_sol30, turnover, ath, beta, oi. Default mcap.')))),
            array('name' => 'compare_tokens', 'title' => 'Compare tokens', 'description' => 'Compare two to four coins by Coingecko id: price changes, 90 day return, distance from the all-time high, circulating share, holders and top 10 share.', 'inputSchema' => array('type' => 'object', 'properties' => array('ids' => array('type' => 'array', 'items' => array('type' => 'string'), 'description' => 'Two to four Coingecko coin ids.')), 'required' => array('ids'))),
            array('name' => 'risk_beta', 'title' => 'Risk and beta to SOL', 'description' => 'Beta, correlation and daily volatility against SOL for Solana tokens with $5M+ market cap, from 4-hour prices over 7 days, with the highest-beta and lowest-correlation tokens and medians by sector.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'drawdowns', 'title' => 'Road to all-time high', 'description' => 'Distance from the all-time high for every Solana token: median, distribution, by sector, closest and furthest tokens, and what each needs to rise to get back.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'holder_growth', 'title' => 'Holder growth', 'description' => 'Holder count change over 7 and 30 days for the 40 largest Solana tokens against their price change, classed as accumulation, momentum, distribution or exit.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'top_holders', 'title' => 'Top 25 holders', 'description' => 'The 25 largest wallets holding a Solana token right now: rank, address, label, amount, share of supply, running share and dollar value, plus the top 10 and top 25 shares.', 'inputSchema' => array('type' => 'object', 'properties' => array('address' => array('type' => 'string', 'description' => 'Solana token mint address in base58.')), 'required' => array('address'))),
            array('name' => 'latest_trades', 'title' => 'Latest trades', 'description' => 'The newest buys and sells of a Solana token across all its pools, newest first: side, trader wallet, amount, USD value, price, DEX and transaction, with buys against sells, net flow and unique wallets over the window. Refreshed every few seconds.', 'inputSchema' => array('type' => 'object', 'properties' => array('address' => array('type' => 'string', 'description' => 'Solana token mint address in base58.'), 'min_usd' => array('type' => 'integer', 'enum' => array(0, 10, 100, 1000), 'description' => 'Smallest trade to include, in USD. Default 10.')), 'required' => array('address'))),
            array('name' => 'rwa_on_solana', 'title' => 'Real-world assets on Solana', 'description' => 'Tokenized real-world assets that live on Solana: total value, share of all RWA, value by asset type (stocks, treasuries, gold and commodities, credit) and the largest tokens with the share of each one minted on Solana.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'chains_compare', 'title' => 'Solana against other chains', 'description' => 'DEX volume, trades, average trade size, liquidity and new pools in the 100 busiest pools of Solana, Ethereum, Base, BNB Chain, Arbitrum and Sui, plus SOL against other base chain coins over 24 hours to 1 year.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'narratives', 'title' => 'Narratives map', 'description' => 'Every Coingecko category (narrative) with $50M+ market cap: market cap, 24 hour change, volume, the leaders and laggards today, the hottest for their size, and the Solana narratives.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'market_mood', 'title' => 'Solana market mood', 'description' => 'A 0 to 100 fear and greed reading for Solana from five published inputs (SOL trend, breadth, tokens up today, leverage, launch activity), each with its raw value and scale.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'sol_today', 'title' => 'What moved SOL today', 'description' => "SOL's 24 hour move split into the part bitcoin explains (beta from 90 daily returns) and SOL's own part, with bitcoin, ether, the whole market and Solana sector moves.", 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'correlation_matrix', 'title' => 'Correlation matrix', 'description' => 'Correlation of 4-hour returns over 7 days between the 15 largest Solana tokens, bitcoin, ether and SOL, with the pairs that move most together and most apart.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'treasury_league', 'title' => 'Treasury league', 'description' => 'Public treasury companies holding SOL, bitcoin and ether compared: companies, value held, share of supply, average reported cost, profit or loss and how many are under water.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'sector_deep_dive', 'title' => 'Sector deep dive', 'description' => 'Every Solana-native token in one sector with returns, beta, distance from the high, float and holder concentration, plus sector medians and how many beat SOL this week.', 'inputSchema' => array('type' => 'object', 'properties' => array('sector' => array('type' => 'string', 'enum' => array('defi', 'memes', 'infra', 'gaming', 'depin', 'rwa', 'payments', 'ai'), 'description' => 'Sector key.')), 'required' => array('sector'))),
            array('name' => 'token_report', 'title' => 'Token research note', 'description' => 'An automatic written research note on one token (Coingecko id): who it is, price and trend, against SOL over 90 days, risk, supply, holders, liquidity, leverage and what to watch, with Markdown.', 'inputSchema' => array('type' => 'object', 'properties' => array('id' => array('type' => 'string', 'description' => 'Coingecko coin id, for example jupiter-exchange-solana or bonk.')), 'required' => array('id'))),
            array('name' => 'glossary', 'title' => 'Glossary', 'description' => 'Plain-word meanings of every term and short form used on Aftermint (half-life, graduation, FDV, beta, open interest, funding, mNAV, RWA, 24 h, $1.2M and more). Optional search term.', 'inputSchema' => array('type' => 'object', 'properties' => array('term' => array('type' => 'string', 'description' => 'Optional word to search for.')))),
            array('name' => 'x_thread', 'title' => 'X thread', 'description' => 'A ready-to-post X thread written from live Aftermint numbers: an opening post, three to six true statements and a closing post with the source page. Every call gives a different version unless you pass one; the same version always gives the same thread. Each post fits in 280 characters.', 'inputSchema' => array('type' => 'object', 'properties' => array('topic' => array('type' => 'string', 'enum' => array('launches', 'market', 'sectors', 'onchain', 'capital', 'mix', 'day'), 'description' => 'What the thread is about. Default: mix. Use day with a date for one launch day.'), 'version' => array('type' => 'integer', 'description' => 'Optional version number (1 to 999999) to get the same thread again.'), 'date' => array('type' => 'string', 'description' => 'YYYY-MM-DD in UTC, only for topic day.')))),
            array('name' => 'statements', 'title' => 'Statements', 'description' => 'Every short, true statement Aftermint can make right now for one topic, each with its other wordings, the page its number comes from and when that data was last updated. Good for quoting single facts.', 'inputSchema' => array('type' => 'object', 'properties' => array('topic' => array('type' => 'string', 'enum' => array('launches', 'market', 'sectors', 'onchain', 'capital', 'mix', 'day'), 'description' => 'Default: mix (all topics).'), 'date' => array('type' => 'string', 'description' => 'YYYY-MM-DD in UTC, only for topic day.')))),
            array('name' => 'reclaimable_rent', 'title' => 'Reclaimable rent', 'description' => 'How much SOL a Solana wallet can get back by closing its empty token accounts, read live from Solana: number of closable accounts, SOL locked, how many one transaction closes, and which of them belonged to launchpad tokens in the census. Read-only. The transaction itself is offered by the Solana Action at /api/actions/reclaim and signed in the wallet.', 'inputSchema' => array('type' => 'object', 'properties' => array('address' => array('type' => 'string', 'description' => 'Solana wallet address (base58).')), 'required' => array('address'))),
            array('name' => 'why_it_moved', 'title' => 'Why it moved', 'description' => 'The biggest Solana movers of the last 24 hours ($5M+ market cap) with the reasons the data shows: the market part from beta to SOL, the sector\'s day, trading against the sector\'s usual turnover, trending, listing age, all-time highs, pool buy pressure and $1,000+ trades. No model writes the reasons.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'what_changed', 'title' => 'What changed today', 'description' => 'Notable changes on Solana today against the day before: launch half-life and pace, sector share, season index, mood, SOL\'s own move, stablecoin pegs and supply, staking, perps, DEX share, wash-like volume, treasury companies and the biggest mover. Each with numbers and a page link, plus earlier days.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'creator_check', 'title' => 'Creator check', 'description' => 'Who created a Solana token (Coingecko developer address), how much of the supply that wallet still holds, and which other launchpad tokens it created that Coingecko confirms, with how many have stopped trading.', 'inputSchema' => array('type' => 'object', 'properties' => array('address' => array('type' => 'string', 'description' => 'Solana token mint address.')), 'required' => array('address'))),
            array('name' => 'survivor_holders', 'title' => 'Survivor holders', 'description' => 'Wallets that appear most often among the top 25 holders of the launchpad tokens still trading three days after launch, for the latest final census day (or a date). Pool and program accounts are removed with an ed25519 curve check.', 'inputSchema' => array('type' => 'object', 'properties' => array('date' => array('type' => 'string', 'description' => 'YYYY-MM-DD, a final census day. Default: the latest.')))),
            array('name' => 'list_launchpads', 'title' => 'List launchpads', 'description' => 'Every launchpad the census tracks with its slug, Coingecko DEX id and number of measured launches.', 'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
        );
    }

    public static function call($name, $args)
    {
        $args = is_array($args) ? $args : array();
        switch ($name) {
            case 'survival_summary':
                return self::survivalSummary(self::arg($args, 'range', 'day'));
            case 'launchpad_stats':
                return self::launchpadStats(self::arg($args, 'launchpad', ''), self::arg($args, 'range', 'all'));
            case 'survival_odds':
                return self::survivalOdds(self::arg($args, 'launchpad', ''), (int) self::arg($args, 'age_seconds', 0), (int) self::arg($args, 'horizon_seconds', 86400));
            case 'check_token':
                return self::checkToken(self::arg($args, 'address', ''));
            case 'check_wallet':
                return self::checkWallet(self::arg($args, 'address', ''));
            case 'daily_note':
                return self::dailyNote(self::arg($args, 'date', null));
            case 'live_launches':
                return self::liveLaunches(self::arg($args, 'column', 'new'), (int) self::arg($args, 'limit', 10));
            case 'census_tokens':
                return self::censusTokens(self::arg($args, 'date', ''), self::arg($args, 'launchpad', ''), self::arg($args, 'status', 'all'), (int) self::arg($args, 'page', 1));
            case 'top_holders':
                return Flow::holders(trim((string) self::arg($args, 'address', ''))) + array('url' => am_abs('/token/' . trim((string) self::arg($args, 'address', ''))));
            case 'latest_trades':
                $t = Flow::trades(trim((string) self::arg($args, 'address', '')), (int) self::arg($args, 'min_usd', 10));
                $t['trades'] = array_slice($t['trades'], 0, 30);
                return $t + array('url' => am_abs('/token/' . trim((string) self::arg($args, 'address', ''))));
            case 'rwa_on_solana':
            case 'chains_compare':
            case 'narratives':
            case 'market_mood':
            case 'sol_today':
            case 'correlation_matrix':
            case 'treasury_league':
            case 'sector_deep_dive':
            case 'token_report':
            case 'glossary':
                return self::explore($name, $args);
            case 'x_thread':
                $t = Statements::thread((string) self::arg($args, 'topic', 'mix'), (int) self::arg($args, 'version', 0) ?: null, self::arg($args, 'date', null));
                if (!$t) {
                    throw new ToolError('Not enough data for this topic yet. Try another topic.');
                }
                return $t;
            case 'statements':
                $tp = (string) self::arg($args, 'topic', 'mix');
                $list = Statements::listing($tp, self::arg($args, 'date', null));
                return array('topic' => $tp, 'count' => count($list), 'statements' => $list, 'source' => 'Data provided by Coingecko, analysis by Aftermint');
            case 'reclaimable_rent':
                $addr = trim((string) self::arg($args, 'address', ''));
                if (!am_is_solana_address($addr)) {
                    throw new ToolError('Pass a Solana wallet address.');
                }
                $r = Solana::scan($addr);
                $r['reclaim_page'] = am_abs('/reclaim');
                $r['action'] = am_abs('/api/actions/reclaim');
                return $r;
            case 'why_it_moved':
                $w = Why::data();
                if (!$w) {
                    throw new ToolError('The recap and sector data are still being built.');
                }
                return $w;
            case 'what_changed':
                $c = Changes::data();
                $c['history'] = Changes::history(7);
                $c['url'] = am_abs('/changes');
                return $c;
            case 'creator_check':
                $m = trim((string) self::arg($args, 'address', ''));
                if (!am_is_solana_address($m)) {
                    throw new ToolError('Pass a Solana token address.');
                }
                return Creator::check($m);
            case 'survivor_holders':
                $sv = Survivors::data(self::arg($args, 'date', null));
                if (!$sv) {
                    throw new ToolError('No final census day yet.');
                }
                return $sv;
            case 'list_launchpads':
                return self::listLaunchpads();
            case 'sector_rotation':
                return self::sectorRotation(self::arg($args, 'sector', ''));
            case 'treasury_companies':
                return self::treasuryCompanies(self::arg($args, 'company', ''));
            case 'market_recap':
                return self::marketRecap();
            case 'weekly_report':
                $w = Weekly::data();
                unset($w['sector_mix']);
                $w['markdown'] = Weekly::markdown($w);
                return $w + array('url' => am_abs('/weekly'));
            case 'screen_tokens':
                Sectors::data();
                $sc = Research::screener();
                $rows = array_values(array_filter($sc['rows'], function ($r) use ($args) {
                    if (!empty($args['sector']) && strtolower($r['sector']) !== strtolower($args['sector'])) return false;
                    if (!empty($args['min_mcap']) && $r['mcap'] < (float) $args['min_mcap']) return false;
                    if (!empty($args['beat_sol']) && !($r['vs_sol30'] > 0)) return false;
                    if (!empty($args['low_float']) && !($r['float'] !== null && $r['float'] < 0.5)) return false;
                    if (!empty($args['near_high']) && !($r['ath'] !== null && $r['ath'] > -0.5)) return false;
                    if (!empty($args['has_perps']) && !$r['oi']) return false;
                    return true;
                }));
                $key = isset($args['sort']) && in_array($args['sort'], array('mcap', 'ch24', 'ch7', 'ch30', 'vs_sol30', 'turnover', 'ath', 'beta', 'oi'), true) ? $args['sort'] : 'mcap';
                usort($rows, function ($a, $b) use ($key) { return ($b[$key] === null ? -INF : $b[$key]) < ($a[$key] === null ? -INF : $a[$key]) ? -1 : 1; });
                foreach ($rows as &$r) { unset($r['image'], $r['color']); }
                unset($r);
                return array('matches' => count($rows), 'rows' => array_slice($rows, 0, 50), 'url' => am_abs('/screener'), 'source' => 'Data provided by Coingecko.');
            case 'compare_tokens':
                $ids = isset($args['ids']) && is_array($args['ids']) ? array_slice($args['ids'], 0, 4) : array();
                if (count($ids) < 2) {
                    throw new ToolError('Give two to four Coingecko coin ids.');
                }
                $out = array();
                foreach ($ids as $id) {
                    $c = Coin::data(strtolower((string) $id));
                    if (!$c || !empty($c['missing'])) {
                        throw new ToolError('No coin with id ' . $id . '.');
                    }
                    $p = $c['price_series'];
                    $out[] = array('id' => $c['id'], 'symbol' => $c['symbol'], 'price' => $c['price'], 'market_cap' => $c['mcap'], 'change_24h' => $c['ch24'], 'change_7d' => $c['ch7'], 'change_30d' => $c['ch30'], 'change_1y' => $c['ch1y'],
                        'return_90d' => count($p) > 1 && $p[0][1] > 0 ? end($p)[1] / $p[0][1] - 1 : null, 'from_ath' => $c['ath_chg'],
                        'circulating_share' => $c['circ'] && ($c['max'] ?: $c['total']) ? min(1, $c['circ'] / ($c['max'] ?: $c['total'])) : null,
                        'holders' => $c['onchain'] ? $c['onchain']['holders'] : null, 'top10_share' => $c['onchain'] && !empty($c['onchain']['dist']) ? $c['onchain']['dist']['top10'] / 100 : null);
                }
                return array('tokens' => $out, 'url' => am_abs('/compare?ids=' . implode(',', array_map(function ($x) { return $x['id']; }, $out))), 'source' => 'Data provided by Coingecko.');
            case 'risk_beta':
                Sectors::data();
                $r = Research::risk();
                $strip = function ($x) { return array('symbol' => $x['symbol'], 'id' => $x['id'], 'sector' => $x['sector_name'], 'beta' => round($x['beta'], 3), 'correlation' => round($x['corr'], 3), 'daily_volatility' => round($x['vol_day'], 4), 'return_7d' => round($x['r7'], 4)); };
                return array('median_beta' => $r['median_beta'], 'median_correlation' => $r['median_corr'], 'tight_followers' => $r['tight'], 'sol_return_7d' => $r['sol_r7'],
                    'highest_beta' => array_map($strip, $r['high']), 'lowest_correlation' => array_map($strip, $r['low_corr']), 'by_sector' => $r['sectors'], 'url' => am_abs('/risk'), 'source' => 'Data provided by Coingecko.');
            case 'drawdowns':
                Sectors::data();
                $d = Research::drawdowns();
                unset($d['sol']);
                return $d + array('url' => am_abs('/drawdowns'), 'source' => 'Data provided by Coingecko.');
            case 'holder_growth':
                $d = Research::holderGrowth();
                foreach ($d['rows'] as &$r) { unset($r['series'], $r['image'], $r['color']); }
                unset($r);
                return $d + array('url' => am_abs('/holder-growth'), 'source' => 'Data provided by Coingecko.');
            case 'token_profile':
                $d = Coin::data(strtolower((string) self::arg($args, 'id', '')));
                if (!$d || !empty($d['missing'])) {
                    throw new ToolError('No coin with that Coingecko id.');
                }
                unset($d['vol_series']);
                return $d;
            case 'nft_collection':
                $d = Nfts::detail(strtolower((string) self::arg($args, 'id', '')));
                if (!$d || !empty($d['missing'])) {
                    throw new ToolError('No NFT collection with that Coingecko id.');
                }
                return $d;
            case 'stablecoins_on_solana':
                $d = Stables::data();
                $d['rows'] = array_slice($d['rows'], 0, 25);
                return $d + array('url' => am_abs('/stablecoins'), 'source' => 'Data provided by Coingecko.');
            case 'liquid_staking':
                return Staking::data() + array('url' => am_abs('/staking'), 'source' => 'Data provided by Coingecko.');
            case 'perps_funding':
                $d = Perps::data();
                $d['coins'] = array_slice($d['coins'], 0, 30);
                return $d + array('url' => am_abs('/perps'), 'source' => 'Data provided by Coingecko.');
            case 'sol_markets':
                $d = SolMarkets::data();
                $d['venues'] = array_slice($d['venues'], 0, 30);
                return $d + array('url' => am_abs('/sol-markets'), 'source' => 'Data provided by Coingecko.');
            case 'sol_dominance':
                $d = Dominance::data();
                unset($d['series']);
                return $d + array('url' => am_abs('/dominance'), 'source' => 'Data provided by Coingecko.');
            case 'trending_study':
                return Trending::data() + array('url' => am_abs('/trending'), 'source' => 'Data provided by Coingecko.');
            case 'new_listings':
                return Listings::data() + array('url' => am_abs('/listings'), 'source' => 'Data provided by Coingecko.');
            case 'holder_concentration':
                return Holders::data() + array('url' => am_abs('/holders'), 'source' => 'Data provided by Coingecko.');
            case 'season_index':
                return self::seasonIndex();
            case 'dex_share':
                return self::dexShare();
            case 'volume_check':
                return self::volumeCheck(self::arg($args, 'verdict', 'suspect'));
            case 'supply_overhang':
                return self::supplyOverhang();
            case 'nft_market':
                return self::nftMarket();
        }
        throw new ToolError('Unknown tool: ' . $name);
    }

    private static function arg($args, $k, $default)
    {
        // Only plain values: an array or object sent as an argument counts as not given.
        return isset($args[$k]) && is_scalar($args[$k]) && $args[$k] !== '' ? $args[$k] : $default;
    }

    private static function board()
    {
        $b = Stats::board();
        if (!$b || !empty($b['empty'])) {
            throw new ToolError('The census has no measured launches yet. Try again after the collector has run.');
        }
        return $b;
    }

    /** Launchpad id from a slug, a name or a loose mention such as "pump", "dbc" or "bonk". */
    public static function lpId($text)
    {
        $t = strtolower(trim((string) $text));
        if ($t === '') {
            return 0;
        }
        $norm = preg_replace('/[^a-z0-9]/', '', $t);
        foreach (Launchpads::all() as $id => $lp) {
            if ($t === $lp['slug'] || $t === $lp['dex'] || $norm === preg_replace('/[^a-z0-9]/', '', strtolower($lp['name']))) {
                return $id;
            }
        }
        $aliases = array('pump' => 1, 'pumpfun' => 1, 'dbc' => 2, 'meteora' => 2, 'bags' => 3, 'bag' => 3, 'bonk' => 4, 'letsbonk' => 4, 'launchlab' => 5, 'raydium' => 5, 'moonit' => 6, 'moon' => 6, 'boop' => 7, 'heaven' => 8, 'daos' => 9, 'printr' => 10, 'wavebreak' => 11, 'tokenmill' => 12, 'memefun' => 13, 'stonk' => 14, 'stonkfun' => 14, 'clanker' => 15, 'easya' => 16);
        return isset($aliases[$norm]) ? $aliases[$norm] : 0;
    }

    private static function requireLp($text)
    {
        $id = self::lpId($text);
        if (!$id) {
            throw new ToolError('Unknown launchpad "' . $text . '". Use one of: ' . implode(', ', array_map(function ($l) {
                return $l['slug'];
            }, Launchpads::all())) . '.');
        }
        return $id;
    }

    private static function rangeKey($r)
    {
        return in_array($r, array('day', 'week', 'all'), true) ? $r : 'day';
    }

    /** Compact numbers for one census group (all launchpads, one launchpad, one theme). */
    public static function figures($s)
    {
        return array(
            'launches' => $s['n'],
            'half_life_seconds' => $s['half_life'] !== null ? round($s['half_life'], 1) : null,
            'half_life' => fmt_hl($s),
            'trading_after_1m' => self::r($s['s1m']),
            'trading_after_5m' => self::r($s['s5m']),
            'trading_after_1h' => self::r($s['s1h']),
            'trading_after_24h' => self::r($s['s24h']),
            'trading_after_72h' => self::r($s['s72h']),
            'graduated' => self::r($s['grad_rate']),
            'graduation_median_seconds' => $s['grad_median'] !== null ? (int) $s['grad_median'] : null,
            'trading_when_measured' => self::r($s['alive_rate']),
            'doing_1k_daily_volume' => self::r($s['meaningful_rate']),
            'real_liquidity_day3' => isset($s['liquid_rate']) ? self::r($s['liquid_rate']) : null,
        );
    }

    /** Real liquidity (trading with $1,000+ in pools) at day 3, 7 and 30, whole census, for one launchpad or all. */
    public static function liquidity($b, $lpId = 0)
    {
        if (!$b || empty($b['ranges']['all'])) {
            return null;
        }
        $l = Stats::liquidity($b['ranges']['all']['from'], $b['ranges']['all']['to'], $lpId);
        return array(
            'definition' => 'Still trading, with at least $1,000 in its pools, the given number of days after launch. Share of all launches.',
            'day3' => self::r($l['day3']),
            'tokens' => $l['n'],
            'liquid_day3' => $l['liquid3'],
            'check' => am_abs('/api/verify/survival?range=all'),
            'day7' => $l['day7'] === null ? 'pending, first result ' . gmdate('Y-m-d', $l['first7']) : self::r($l['day7']),
            'day30' => $l['day30'] === null ? 'pending, first result ' . gmdate('Y-m-d', $l['first30']) : self::r($l['day30']),
        );
    }

    public static function sectorRotation($sector = '')
    {
        $d = Sectors::view();
        if (!$d) {
            throw new ToolError('Sector data is not built yet. Try again in a minute.');
        }
        $rows = array();
        foreach ($d['sectors'] as $k => $s) {
            $row = array(
                'key' => $k, 'name' => $s['name'], 'tokens' => $s['coins'], 'market_cap_usd' => $s['mcap'], 'volume_24h_usd' => $s['vol24'],
                'share_now' => self::r($s['share']['now']), 'share_1d_ago' => self::r($s['share']['d1']), 'share_7d_ago' => self::r($s['share']['d7']), 'share_30d_ago' => self::r($s['share']['d30']),
                'share_change_7d_points' => $s['share']['d7'] === null ? null : round(($s['share']['now'] - $s['share']['d7']) * 100, 2),
                'return_24h' => self::r($s['ret24']), 'return_7d' => self::r($s['ret7']), 'return_30d' => self::r($s['ret30']), 'volume_share' => self::r($s['vol_share']),
                'top_tokens' => array_map(function ($t) {
                    return array('coingecko_id' => $t['id'], 'symbol' => $t['symbol'], 'name' => $t['name'], 'market_cap_usd' => round($t['mcap']), 'change_24h_pct' => $t['ch24'] === null ? null : round($t['ch24'], 2), 'change_7d_pct' => $t['ch7'] === null ? null : round($t['ch7'], 2));
                }, $sector !== '' && $sector === $k ? $s['top'] : array_slice($s['top'], 0, 3)),
            );
            if ($sector === '' || $sector === $k) {
                $rows[] = $row;
            }
        }
        if (!$rows) {
            throw new ToolError('Unknown sector "' . $sector . '". Use one of: ' . implode(', ', array_keys($d['sectors'])) . '.');
        }
        $mv = function ($list, $f) {
            return array_map(function ($t) use ($f) {
                return array('symbol' => $t['symbol'], 'name' => $t['name'], 'sector' => $t['sector'], 'change_pct' => round($t[$f], 2), 'market_cap_usd' => round($t['mcap']));
            }, array_slice($list, 0, 5));
        };
        return array(
            'updated' => gmdate('c', $d['updated']),
            'universe' => array('tokens' => $d['coins'], 'market_cap_usd' => $d['mcap'], 'return_7d' => self::r($d['ret7']),
                'rule' => 'Coingecko Solana Ecosystem coins whose home chain is Solana, $1M+ market cap. SOL, stablecoins, staking, LP and wrapped tokens left out.'),
            'sectors' => $rows,
            'movers_7d' => array('up' => $mv($d['movers']['gain7'], 'ch7'), 'down' => $mv($d['movers']['lose7'], 'ch7')),
            'note' => $d['note'],
            'past_shares' => 'Estimated from each token\'s price change since then; recorded daily from ' . (string) min(array_keys($d['history'] ?: array(gmdate('Y-m-d') => 1))) . '.',
            'url' => am_abs('/sectors'),
            'source' => 'Data provided by Coingecko.',
        );
    }

    public static function treasuryCompanies($company = '')
    {
        $d = Treasury::data();
        if (!$d) {
            throw new ToolError('Treasury data is not built yet. Try again in a minute.');
        }
        $q = strtolower(trim((string) $company));
        $rows = array();
        foreach ($d['companies'] as $c) {
            $match = $q !== '' && (strpos(strtolower($c['name']), $q) !== false || strpos(strtolower($c['symbol']), $q) !== false);
            if ($q !== '' && !$match) {
                continue;
            }
            $row = array(
                'name' => $c['name'], 'ticker' => $c['symbol'], 'country' => $c['country'], 'sol_held' => round($c['holdings']), 'value_usd' => round($c['value']),
                'average_cost_usd' => $c['avg_cost'] === null ? null : round($c['avg_cost'], 2), 'cost_basis' => $c['basis'],
                'unrealized_pnl_usd' => $c['pnl'] === null ? null : round($c['pnl']), 'unrealized_pnl_pct' => self::r($c['pnl_pct']),
                'sol_rise_to_break_even' => $c['avg_cost'] && $c['avg_cost'] > $d['price'] ? self::r($c['avg_cost'] / $d['price'] - 1) : 0,
                'mnav' => $c['mnav'], 'stress' => $c['level'], 'signals' => $c['signals'],
            );
            $row['transactions'] = array_map(function ($t) {
                return array('date' => gmdate('Y-m-d', $t['ts']), 'sol_change' => $t['change'], 'sol_after' => $t['balance'], 'usd' => $t['usd'], 'usd_estimated' => $t['estimated'], 'source' => $t['source']);
            }, $match ? $c['timeline'] : array_slice($c['timeline'], 0, 2));
            $rows[] = $row;
        }
        if ($q !== '' && !$rows) {
            throw new ToolError('No Solana treasury company matches "' . $company . '".');
        }
        return array(
            'updated' => gmdate('c', $d['updated']),
            'sol_price_usd' => round($d['price'], 2),
            'total_sol_held' => round($d['total_holdings']),
            'share_of_sol_supply' => self::r($d['supply_share']),
            'average_cost_usd' => $d['avg_cost'] === null ? null : round($d['avg_cost'], 2),
            'under_water' => $d['under'] . ' of ' . $d['known'] . ' companies with a known cost',
            'trade_below_their_sol' => $d['below_nav'],
            'stress_rule' => 'high: under water and (mNAV under 1 or sold SOL in the last 6 months); watch: under water; low: in profit.',
            'companies' => $rows,
            'url' => am_abs('/treasuries'),
            'source' => 'Data provided by Coingecko public treasury endpoints.',
        );
    }

    public static function seasonIndex()
    {
        Sectors::data();
        $d = Season::data();
        if (!$d) {
            throw new ToolError('The season index is not built yet. Try again in a minute.');
        }
        $w = array();
        foreach ($d['windows'] as $days => $x) {
            $w[$days . 'd'] = $x ? array('index' => $x['index'], 'beat_sol' => $x['beat'], 'tokens' => $x['n'], 'label' => $x['label'], 'sol_change' => self::r($x['sol']), 'median_vs_sol' => self::r($x['median_rel'])) : null;
        }
        $row = function ($r) {
            return array('symbol' => $r['symbol'], 'name' => $r['name'], 'coingecko_id' => $r['id'], 'change_30d' => self::r($r['ch30']), 'vs_sol_30d' => self::r($r['rel']));
        };
        return array(
            'updated' => gmdate('c', $d['updated']),
            'rule' => 'Share of the ' . $d['n'] . ' largest Solana-native tokens (SOL, stablecoins and staking tokens left out) whose price change beat SOL. 75+ token season, 25 or less SOL season.',
            'windows' => $w,
            'best_vs_sol_30d' => array_map($row, array_slice($d['ranking'], 0, 5)),
            'worst_vs_sol_30d' => array_map($row, array_slice(array_reverse($d['ranking']), 0, 5)),
            'history' => $d['history'],
            'note' => $d['note'],
            'url' => am_abs('/season'),
            'source' => 'Data provided by Coingecko.',
        );
    }

    public static function dexShare()
    {
        $d = Pools::data();
        return array(
            'updated' => gmdate('c', $d['updated']),
            'pools' => $d['pools'],
            'volume_24h_usd' => round($d['total']['vol']),
            'token_pool_share' => self::r($d['total']['token_vol'] / max(1, $d['total']['vol'])),
            'dexes' => array_map(function ($x) {
                return array('dex' => $x['name'], 'coingecko_dex_id' => $x['dex'], 'pools' => $x['pools'], 'volume_24h_usd' => round($x['vol']), 'volume_share' => self::r($x['vol_share']),
                    'liquidity_usd' => round($x['reserve']), 'avg_trade_usd' => $x['avg_trade'] === null ? null : round($x['avg_trade'], 2), 'sol_stable_volume_usd' => round($x['major_vol']), 'token_volume_usd' => round($x['token_vol']),
                    'pools_opened_24h' => $x['new_pools'], 'busiest_pool' => $x['top']['name']);
            }, $d['dexes']),
            'scope' => 'The 200 busiest Solana pools by 24 hour volume (Coingecko /onchain/networks/solana/pools). The long tail is not included.',
            'url' => am_abs('/dexes'),
            'source' => 'Data provided by Coingecko.',
        );
    }

    public static function volumeCheck($verdict = 'suspect')
    {
        $d = Pools::data();
        if (!in_array($verdict, array('suspect', 'watch', 'organic'), true)) {
            throw new ToolError('verdict must be suspect, watch or organic.');
        }
        $v = $d['verdicts'];
        $tv = max(1, $v['organic']['vol'] + $v['watch']['vol'] + $v['suspect']['vol']);
        $rows = array();
        foreach ($d['rows'] as $r) {
            if ($r['verdict'] === $verdict && count($rows) < 25) {
                $rows[] = array('pool' => $r['name'], 'pool_address' => $r['pool'], 'token_address' => $r['base']['address'], 'dex' => $r['dex_name'], 'volume_24h_usd' => round($r['vol']),
                    'unique_wallets' => $r['traders'], 'trades_per_wallet' => $r['tpt'] === null ? null : round($r['tpt'], 1), 'volume_per_wallet_usd' => $r['per_trader'] === null ? null : round($r['per_trader']),
                    'turnover' => $r['turnover'] === null ? null : round($r['turnover'], 1), 'signals' => $r['flags']);
            }
        }
        $ft = array();
        foreach (Pools::flagText() as $k => $f) {
            $ft[$k] = $f[0] . ': ' . $f[1];
        }
        return array(
            'updated' => gmdate('c', $d['updated']),
            'token_pool_volume_usd' => round($tv),
            'share_no_signal' => self::r($v['organic']['vol'] / $tv),
            'share_one_signal' => self::r($v['watch']['vol'] / $tv),
            'share_likely_wash' => self::r($v['suspect']['vol'] / $tv),
            'signals' => $ft,
            'rule' => 'Likely wash: lookalike token, or $1M+ from fewer than 50 wallets, or two soft signals. SOL and stablecoin pairs are not judged. Signals, not proof.',
            'pools' => $rows,
            'url' => am_abs('/volume'),
            'source' => 'Data provided by Coingecko.',
        );
    }

    public static function supplyOverhang()
    {
        Sectors::data();
        $d = Supply::data();
        if (!$d) {
            throw new ToolError('Supply data is not built yet. Try again in a minute.');
        }
        $tok = function ($r) {
            return array('symbol' => $r['symbol'], 'name' => $r['name'], 'coingecko_id' => $r['id'], 'circulating_share' => self::r($r['float']), 'market_cap_usd' => round($r['mcap']), 'fully_diluted_usd' => round($r['fdv']), 'not_circulating_usd' => round($r['locked']));
        };
        return array(
            'updated' => gmdate('c', $d['updated']),
            'tokens' => $d['tokens'],
            'market_cap_usd' => round($d['mcap']),
            'fully_diluted_usd' => round($d['fdv']),
            'not_circulating_usd' => round($d['locked']),
            'circulating_share' => self::r($d['float']),
            'by_sector' => array_map(function ($s) {
                return array('sector' => $s['name'], 'market_cap_usd' => round($s['mcap']), 'fully_diluted_usd' => round($s['fdv']), 'circulating_share' => self::r($s['float']));
            }, $d['sectors']),
            'most_to_come' => array_map($tok, array_slice($d['top_locked'], 0, 10)),
            'lowest_float' => array_map($tok, array_slice($d['low_float'], 0, 10)),
            'performance_30d' => $d['perf'],
            'note' => $d['note'],
            'url' => am_abs('/supply'),
            'source' => 'Data provided by Coingecko.',
        );
    }

    public static function nftMarket()
    {
        $d = Nfts::data();
        $row = function ($r) {
            return array('name' => $r['name'], 'coingecko_id' => $r['id'], 'floor_sol' => $r['floor_sol'], 'floor_usd' => $r['floor_usd'], 'floor_change_24h_sol_pct' => $r['fp_ch_sol'] === null ? null : round($r['fp_ch_sol'], 2),
                'floor_change_24h_usd_pct' => $r['fp_ch_usd'] === null ? null : round($r['fp_ch_usd'], 2), 'market_cap_usd' => round($r['mcap']), 'volume_24h_usd' => round($r['vol']), 'sales_24h' => $r['sales'], 'owners' => $r['owners']);
        };
        $vis = function ($list) {
            return array_values(array_filter($list, function ($r) {
                return $r['name'] !== 'Name hidden (offensive)';
            }));
        };
        return array(
            'updated' => gmdate('c', $d['updated']),
            'top_100_market_cap_usd' => round($d['sum']['mcap']),
            'top_100_market_cap_sol' => round($d['sum']['mcap_sol']),
            'volume_24h_usd' => round($d['sum']['vol']),
            'sales_24h' => $d['sum']['sales'],
            'median_floor_change_24h_sol_pct' => $d['median_fp_sol'],
            'median_floor_change_24h_usd_pct' => $d['median_fp_usd'],
            'largest' => array_map($row, array_slice($vis($d['top']), 0, 10)),
            'busiest' => array_map($row, array_slice($vis($d['busiest']), 0, 10)),
            'url' => am_abs('/nfts'),
            'source' => 'Data provided by Coingecko.',
        );
    }

    public static function marketRecap()
    {
        $d = Recap::view();
        $tok = function ($c) {
            return array('symbol' => $c['symbol'], 'name' => $c['name'], 'coingecko_id' => $c['id'], 'change_24h_pct' => $c['ch24'] === null ? null : round($c['ch24'], 2), 'market_cap_usd' => round($c['mcap']), 'volume_24h_usd' => round($c['vol']));
        };
        return array(
            'updated' => gmdate('c', $d['updated']),
            'sol' => $d['sol'],
            'gainers_24h' => array_map($tok, $d['gainers']),
            'losers_24h' => array_map($tok, $d['losers']),
            'volume' => array('total_usd' => round($d['volume']['total']), 'tokens' => $d['volume']['coins'], 'leaders' => array_map($tok, $d['volume']['leaders'])),
            'sectors_24h' => array_map(function ($s) {
                return array('sector' => $s['name'], 'return_24h' => round($s['ret24'], 4), 'share' => round($s['share'], 4));
            }, $d['sectors']),
            'launches_today' => $d['launches'],
            'graduations' => $d['graduations'],
            'treasury' => $d['treasury'],
            'thread' => $d['thread'],
            'url' => am_abs('/recap'),
            'source' => 'Data provided by Coingecko.',
        );
    }

    private static function r($v, $d = 4)
    {
        return $v === null ? null : round($v, $d);
    }

    private static function rangeMeta($r)
    {
        return array('label' => Insights::rangeLabel($r), 'from' => gmdate('c', $r['from']), 'to' => gmdate('c', $r['to']), 'windows_measured' => $r['slices'], 'windows_expected' => $r['slices_expected']);
    }

    public static function survivalSummary($range)
    {
        $b = self::board();
        $rk = self::rangeKey($range);
        $r = $b['ranges'][$rk];
        $lps = array();
        foreach ($r['lp'] as $id => $s) {
            $row = array('launchpad' => Launchpads::name($id), 'slug' => Launchpads::get($id)['slug']) + self::figures($s);
            $share = Pages::batchShare($id);
            if ($share >= 0.1) {
                $row['note'] = fmt_pct($share) . ' of its tokens made their last trade in a batch, so its lifespans are upper bounds.';
            }
            $lps[] = $row;
        }
        return array(
            'range' => self::rangeMeta($r),
            'all_launchpads' => self::figures($r['all']),
            'launchpads' => $lps,
            'definitions' => 'A token is dead after 24 hours with no trade. Survival is a Kaplan-Meier estimate; half-life is the median time from launch to last trade.',
            'source' => 'Aftermint census built on Coingecko onchain data. Data provided by Coingecko.',
            'url' => am_abs('/'),
        );
    }

    public static function launchpadStats($text, $range)
    {
        $b = self::board();
        $id = self::requireLp($text);
        $rk = self::rangeKey($range);
        $r = $b['ranges'][$rk];
        if (!isset($r['lp'][$id])) {
            throw new ToolError('No ' . Launchpads::name($id) . ' launches in this range. Try range "all".');
        }
        $s = $r['lp'][$id];
        $hours = array();
        if (isset($r['hours_lp'][$id])) {
            foreach ($r['hours_lp'][$id] as $h => $v) {
                if ($v['n'] >= 30) {
                    $hours[$h] = $v['l1h'] / $v['n'];
                }
            }
        }
        $best = $worst = null;
        if (count($hours) >= 6) {
            arsort($hours);
            $best = array('hour_utc' => key($hours), 'trading_after_1h' => round(reset($hours), 4));
            end($hours);
            $worst = array('hour_utc' => key($hours), 'trading_after_1h' => round(current($hours), 4));
        }
        $daily = array();
        foreach ($b['daily'] as $date => $d) {
            if (isset($d['lp'][$id]) && $d['all']['slices'] >= 90) {
                $daily[] = array('date' => $date, 'launches' => $d['lp'][$id]['n'], 'half_life_seconds' => $d['lp'][$id]['half_life'] !== null ? round($d['lp'][$id]['half_life'], 1) : null);
            }
        }
        $lp = Launchpads::get($id);
        $out = array(
            'launchpad' => $lp['name'],
            'slug' => $lp['slug'],
            'coingecko_dex_id' => $lp['dex'],
            'range' => self::rangeMeta($r),
            'figures' => self::figures($s),
            'bonding_curve_when_measured' => array('at_25_or_more' => $s['p25'], 'at_50_or_more' => $s['p50'], 'at_75_or_more' => $s['p75'], 'graduated' => $s['grad']),
            'best_launch_hour' => $best,
            'worst_launch_hour' => $worst,
            'half_life_by_day' => $daily,
            'real_liquidity' => self::liquidity($b, $id),
            'url' => am_abs('/launchpad/' . $lp['slug']),
            'source' => 'Data provided by Coingecko.',
        );
        $share = Pages::batchShare($id);
        if ($share >= 0.01) {
            $low = isset($b['sweeps']['half_life_low']['lp'][$id]) ? $b['sweeps']['half_life_low']['lp'][$id] : null;
            $out['batch_trades'] = array('share_of_tokens' => round($share, 4), 'half_life_lower_bound_seconds' => $low !== null ? round($low, 1) : null, 'note' => 'These tokens made their last trade in a batch across hundreds of old tokens, so their lifespans are upper bounds.');
        }
        if (!empty($lp['instant_grad'])) {
            $out['graduation_note'] = 'Most pools migrate within seconds by configuration, so the graduation rate does not signal demand.';
        }
        return $out;
    }

    public static function survivalOdds($text, $age, $horizon)
    {
        self::board();
        $id = self::lpId($text);
        if ($text !== '' && !$id) {
            self::requireLp($text);
        }
        $age = max(0, $age);
        $horizon = max(60, $horizon);
        $p = $age > 0 ? Odds::keep($id, $age, $horizon) : Odds::fromLaunch($id, $horizon);
        $name = Odds::curveName($id);
        $who = $name === 'launchpad' ? 'launchpad' : $name;
        $out = array(
            'launchpad' => $id ? Launchpads::name($id) : 'all launchpads',
            'curve_used' => $name === 'launchpad' ? 'all launchpads' : $name,
            'age_seconds' => $age,
            'horizon_seconds' => $horizon,
            'probability' => $p === null ? null : round($p, 4),
        );
        // Age 0 reads "of all tokens"; an older age reads "of tokens still trading at that age", with both
        // durations spelled out so "a day" can never be taken for the age and the horizon at once.
        if ($p === null) {
            $out['text'] = 'The census follows each token for its first 3 days, which is not long enough to say how many are still trading ' . fmt_span($age + $horizon) . ' after launch.';
        } elseif ($age <= 0) {
            $out['text'] = 'Of all ' . $who . ' tokens in the census, ' . fmt_pct($p) . ' were still trading ' . fmt_span($horizon) . ' after launch, and ' . fmt_pct(1 - $p) . ' had stopped by then.';
        } else {
            $out['text'] = 'Of ' . $who . ' tokens still trading ' . fmt_span($age) . ' after launch, ' . fmt_pct($p) . ' were still trading ' . fmt_span($horizon) . ' later (' . fmt_span($age + $horizon) . ' after launch).';
        }
        if ($id && Odds::upperBound($id)) {
            $out['note'] = 'Upper bound: many of this launchpad\'s lifespans end in batch trades.';
        }
        $out['caveat'] = 'A base rate from the census, not a prediction for a single token.';
        return $out;
    }

    private static function requireAddress($a)
    {
        $a = trim((string) $a);
        if (!am_is_solana_address($a)) {
            throw new ToolError('That is not a valid Solana address. It should be 32 to 44 letters and numbers.');
        }
        return $a;
    }

    public static function checkToken($address)
    {
        $t = TokenCheck::run(self::requireAddress($address));
        if (isset($t['error'])) {
            throw new ToolError($t['message']);
        }
        unset($t['chart'], $t['holders_history']);
        $t['url'] = am_abs('/token/' . $t['address']);
        $t['source'] = 'Data provided by Coingecko.';
        return $t;
    }

    public static function checkWallet($address)
    {
        $w = WalletCheck::run(self::requireAddress($address));
        if (isset($w['error'])) {
            throw new ToolError($w['message']);
        }
        $known = $w['alive'] + $w['dead'];
        $w['dead_share'] = $known ? round($w['dead'] / $known, 4) : null;
        $w['tokens'] = array_slice($w['tokens'], 0, 25);
        $w['stuck'] = array_slice($w['stuck'], 0, 10);
        $w['url'] = am_abs('/wallet/' . $w['address']);
        $w['source'] = 'Data provided by Coingecko and Solana JSON-RPC.';
        return $w;
    }

    /** Final note when the census covers the day, otherwise the early read. */
    public static function dailyNote($date)
    {
        $date = $date ? (string) $date : gmdate('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new ToolError('date must look like 2026-12-01.');
        }
        $b = Stats::board();
        $url = am_abs('/daily/' . $date);
        if ($b && isset($b['daily'][$date]) && $b['daily'][$date]['all']['slices'] >= 90) {
            $day = $b['daily'][$date];
            $lps = array();
            foreach ($day['lp'] as $id => $s) {
                $lps[] = array('launchpad' => Launchpads::name($id)) + self::figures($s);
            }
            return array(
                'date' => $date, 'status' => 'final', 'url' => $url,
                'paragraphs' => Insights::dailyParagraphs($date, $day, $b),
                'figures' => self::figures($day['all']),
                'launchpads' => $lps,
                'thread' => Insights::thread($date, $day, $url),
                'csv' => am_abs('/api/census.csv?date=' . $date),
                'source' => 'Data provided by Coingecko.',
            );
        }
        $e = Early::day($date);
        if (!$e) {
            $days = array_keys(Early::days());
            if (strtotime($date . ' UTC') < Census::start()) {
                throw new ToolError('The census starts on ' . gmdate('Y-m-d', Census::start()) . '. Pick that day or later.');
            }
            throw new ToolError('No data for ' . $date . ' yet.' . ($days ? ' Early reads exist for ' . implode(', ', $days) . '.' : ''));
        }
        $lps = array();
        foreach ($e['lp'] as $id => $s) {
            $lps[] = array('launchpad' => Launchpads::name($id), 'launches' => $s['n'], 'trading_in_second_hour' => $s['young'] ? round($s['second'] / $s['young'], 4) : null);
        }
        return array(
            'date' => $date, 'status' => 'early', 'url' => $url,
            'paragraphs' => Early::paragraphs($e),
            'figures' => array('launches' => $e['n'], 'windows_read' => $e['windows'], 'trading_in_second_hour' => self::r($e['second_hour']), 'two_trades_or_fewer' => self::r($e['quiet']), 'drew_50_traders' => self::r($e['busy'])),
            'launchpads' => $lps,
            'most_traded' => array_map(function ($t) {
                return array('address' => $t['address'], 'name' => Display::safeName($t['name']), 'symbol' => Display::safeSymbol($t['symbol'], $t['name']), 'launchpad' => Launchpads::name($t['lp']), 'volume_usd' => $t['vol']);
            }, array_slice($e['top'], 0, 5)),
            'thread' => Early::thread($e, $url),
            'final_census_on' => gmdate('c', $e['final_on']),
            'source' => 'Data provided by Coingecko.',
        );
    }

    public static function liveLaunches($column, $limit)
    {
        $col = in_array($column, array('new', 'almost', 'graduated'), true) ? $column : 'new';
        $d = Trenches::data(array($col));
        $c = $d['columns'][$col];
        $cards = array_slice($c['cards'], 0, max(1, min(20, $limit ?: 10)));
        foreach ($cards as &$x) {
            $x['age_seconds'] = max(0, time() - $x['created']);
            $x['url'] = am_abs('/token/' . $x['address']);
            unset($x['color']);
        }
        unset($x);
        return array('column' => $col, 'fetched' => $c['fetched'] ? gmdate('c', $c['fetched']) : null, 'stale' => !empty($c['stale']), 'tokens' => $cards, 'source' => 'Data provided by Coingecko.');
    }

    public static function censusTokens($date, $lpText, $status, $page)
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
            throw new ToolError('date must look like 2026-12-01.');
        }
        $from = strtotime($date . ' 00:00:00 UTC');
        $lp = $lpText !== '' ? self::requireLp($lpText) : 0;
        $page = max(1, (int) $page);
        $per = 50;
        $where = 'created_ts >= ? AND created_ts < ?';
        $args = array($from, $from + 86400);
        if ($lp) {
            $where .= ' AND lp = ?';
            $args[] = $lp;
        }
        if ($status === 'alive') {
            $where .= ' AND last_trade_ts >= observed_ts - 86400';
        } elseif ($status === 'dead') {
            $where .= ' AND (last_trade_ts IS NULL OR last_trade_ts < observed_ts - 86400)';
        } elseif ($status === 'graduated') {
            $where .= ' AND graduated = 1';
        }
        $pdo = Db::pdo();
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM tokens WHERE ' . $where);
        $cnt->execute($args);
        $total = (int) $cnt->fetchColumn();
        $cnt->closeCursor();
        $order = $status === 'dead' ? '(last_trade_ts - created_ts) DESC' : 'vol24 DESC, (last_trade_ts - created_ts) DESC';
        $st = $pdo->prepare('SELECT address, lp, name, symbol, image, created_ts, last_trade_ts, observed_ts, graduated, vol24, fdv, theme, swept
            FROM tokens WHERE ' . $where . ' ORDER BY ' . $order . ' LIMIT ' . (int) $per . ' OFFSET ' . (int) ((max(1, min(1000000, (int) $page)) - 1) * $per));
        $st->execute($args);
        $rows = array();
        foreach ($st->fetchAll() as $r) {
            $last = $r['last_trade_ts'] === null ? null : (int) $r['last_trade_ts'];
            $hidden = Display::safeName($r['name']) === 'Name hidden (offensive)';
            $rows[] = array(
                'address' => $r['address'],
                'lp' => Launchpads::name((int) $r['lp']),
                'name' => Display::safeName($r['name']),
                'symbol' => Display::safeSymbol($r['symbol'], $r['name']),
                'image' => $hidden ? null : $r['image'],
                'created' => (int) $r['created_ts'],
                'lifespan' => $last === null ? 0 : max(0, $last - (int) $r['created_ts']),
                'alive' => !Census::isDead($last, (int) $r['observed_ts']),
                'graduated' => (int) $r['graduated'] === 1,
                'last_trade_in_batch' => (int) $r['swept'] === 1,
                'vol24' => $r['vol24'] !== null ? (float) $r['vol24'] : null,
                'theme' => Themes::name((int) $r['theme']),
            );
        }
        return array('date' => $date, 'total' => $total, 'page' => $page, 'per_page' => $per, 'rows' => $rows);
    }

    public static function listLaunchpads()
    {
        $b = Stats::board();
        $out = array();
        foreach (Launchpads::all() as $id => $lp) {
            $n = $b && isset($b['ranges']['all']['lp'][$id]) ? $b['ranges']['all']['lp'][$id]['n'] : 0;
            $out[] = array('slug' => $lp['slug'], 'name' => $lp['name'], 'coingecko_dex_id' => $lp['dex'], 'launches_measured' => $n, 'url' => am_abs('/launchpad/' . $lp['slug']));
        }
        return array('launchpads' => $out);
    }

    /** The ten views added in v1.9, shared by the JSON API and the MCP server. */
    public static function explore($name, $args = array())
    {
        $src = 'Data provided by Coingecko.';
        switch ($name) {
            case 'rwa_on_solana':
                $d = Explore::rwa();
                foreach ($d['rows'] as &$r) { unset($r['image'], $r['color']); }
                unset($r);
                $d['rows'] = array_slice($d['rows'], 0, 60);
                return $d + array('url' => am_abs('/rwa'), 'source' => $src);
            case 'chains_compare':
                $d = Explore::chains();
                foreach ($d['l1'] as &$r) { unset($r['image']); }
                unset($r);
                return $d + array('url' => am_abs('/chains'), 'source' => $src, 'note' => 'Volume, trades and liquidity are summed over the 100 busiest pools on each chain.');
            case 'narratives':
                $d = Explore::narratives();
                return $d + array('url' => am_abs('/narratives'), 'source' => $src);
            case 'market_mood':
                Sectors::cached() ?: Sectors::data();
                $d = Explore::mood();
                if (!$d) {
                    throw new ToolError('The mood inputs are not collected yet. Try again in a minute.');
                }
                return $d + array('url' => am_abs('/mood'), 'source' => $src);
            case 'sol_today':
                Sectors::cached() ?: Sectors::data();
                return Explore::today() + array('url' => am_abs('/today'), 'source' => $src);
            case 'correlation_matrix':
                Sectors::cached() ?: Sectors::data();
                $d = Explore::correlations();
                if (!$d) {
                    throw new ToolError('Prices are not collected yet. Try again in a minute.');
                }
                foreach ($d['matrix'] as &$row) { $row = array_map(function ($v) { return $v === null ? null : round($v, 3); }, $row); }
                unset($row);
                return $d + array('url' => am_abs('/correlations'), 'source' => $src);
            case 'treasury_league':
                return Explore::treasuryLeague() + array('url' => am_abs('/treasury-league'), 'source' => $src);
            case 'sector_deep_dive':
                Sectors::cached() ?: Sectors::data();
                $key = strtolower((string) self::arg($args, 'sector', ''));
                $d = Explore::sector($key);
                if (!$d) {
                    throw new ToolError('Unknown sector. Use one of defi, memes, infra, gaming, depin, rwa, payments, ai.');
                }
                foreach ($d['rows'] as &$r) { unset($r['image'], $r['spark']); }
                unset($r);
                unset($d['all']);
                return $d + array('url' => am_abs('/sector/' . $key), 'source' => $src);
            case 'token_report':
                $id = strtolower((string) self::arg($args, 'id', ''));
                if (!CoinIndex::validId($id)) {
                    throw new ToolError('Give a Coingecko coin id, for example bonk.');
                }
                Sectors::cached() ?: Sectors::data();
                $r = Explore::report($id);
                if (!$r || !empty($r['missing'])) {
                    throw new ToolError('No coin with that Coingecko id.');
                }
                return array('id' => $id, 'name' => $r['coin']['name'], 'symbol' => $r['coin']['symbol'], 'paragraphs' => $r['paragraphs'], 'watch' => $r['watch'], 'markdown' => Explore::reportMarkdown($r),
                    'url' => am_abs('/report/' . $id), 'source' => $src);
            case 'glossary':
                $q = strtolower(trim((string) self::arg($args, 'term', '')));
                $out = array();
                foreach (Explore::glossary() as $group => $items) {
                    foreach ($items as $t) {
                        if ($q === '' || strpos(strtolower($t[0] . ' ' . $t[1] . ' ' . $t[2]), $q) !== false) {
                            $out[] = array('group' => $group, 'term' => $t[0], 'short' => $t[1], 'meaning' => $t[2], 'page' => $t[3] !== '' ? am_abs($t[3]) : null);
                        }
                    }
                }
                return array('terms' => $out, 'count' => count($out), 'url' => am_abs('/glossary'));
        }
        throw new ToolError('Unknown tool.');
    }
}
