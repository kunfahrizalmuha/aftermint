<?php
// "Ask Aftermint": the chat bubble. Two engines over the same read-only tools as the API and MCP server:
//   built-in  a deterministic router that turns a question into tool calls and writes the answer itself.
//             Needs no key, never invents a number, and is the default.
//   claude    when ANTHROPIC_API_KEY is set, Claude answers with tool use over the same tools.
//             Any failure falls back to the built-in engine, so the bubble always answers.

class Agent
{
    const MAX_TURNS = 12;
    const MAX_CHARS = 1200;

    public static function handle()
    {
        if ((isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET') !== 'POST') {
            am_json(array('error' => 'method', 'message' => 'Send a POST with {"messages":[{"role":"user","text":"..."}]}.'), 405);
        }
        $in = json_decode((string) file_get_contents('php://input'), true);
        $msgs = array();
        if (is_array($in) && isset($in['messages']) && is_array($in['messages'])) {
            foreach (array_slice($in['messages'], -self::MAX_TURNS) as $m) {
                if (!is_array($m) || !isset($m['text'])) {
                    continue;
                }
                $role = isset($m['role']) && $m['role'] === 'assistant' ? 'assistant' : 'user';
                $text = trim(mb_substr((string) $m['text'], 0, self::MAX_CHARS));
                if ($text !== '') {
                    $msgs[] = array('role' => $role, 'text' => $text);
                }
            }
        }
        if (!$msgs || end($msgs)['role'] !== 'user') {
            am_json(array('error' => 'empty', 'message' => 'Ask a question first.'), 400);
        }
        if (!self::allow()) {
            am_json(array('error' => 'busy', 'message' => 'That is a lot of questions in a short time. Try again in a few minutes.'), 429);
        }
        @set_time_limit(90);
        $q = end($msgs)['text'];
        $out = null;
        if (am_env('ANTHROPIC_API_KEY') && am_env('AGENT_MODE', 'auto') !== 'builtin' && self::llmBudgetLeft()) {
            try {
                $out = Claude::answer($msgs);
            } catch (Throwable $ex) {
                am_log('agent claude failed: ' . $ex->getMessage());
                $out = null;
            }
        }
        if (!$out) {
            $out = self::builtin($q);
            $out['engine'] = 'built-in';
        }
        if (!isset($out['suggestions'])) {
            $out['suggestions'] = self::suggestions($q);
        }
        am_json($out);
    }

    /** 30 questions per 10 minutes per visitor. */
    private static function allow()
    {
        return am_rate('ask', 30, 600);
    }

    private static function llmBudgetLeft()
    {
        $u = Cache::get('agent_llm_' . gmdate('Ymd'), 90000);
        return (int) $u < (int) am_env('AGENT_DAILY_LLM_CALLS', 400);
    }

    public static function countLlm()
    {
        $k = 'agent_llm_' . gmdate('Ymd');
        Cache::put($k, (int) Cache::get($k, 90000) + 1);
    }

    private static function reply($text, $links = array(), $suggestions = null)
    {
        $r = array('reply' => $text, 'links' => $links);
        if ($suggestions !== null) {
            $r['suggestions'] = $suggestions;
        }
        return $r;
    }

    private static function link($label, $path)
    {
        return array('label' => $label, 'url' => am_url($path));
    }

    /** Deterministic engine: intent from keywords, numbers from tools, text from templates. */
    public static function builtin($q)
    {
        $t = strtolower($q);
        try {
            if (preg_match('/[1-9A-HJ-NP-Za-km-z]{32,44}/', $q, $m)) {
                return self::address($m[0]);
            }
            if (preg_match('/^\s*(hi|hello|hey|gm|yo|halo|hai)\b/', $t)) {
                return self::reply("Hi. I answer from Aftermint's census of Solana launchpad tokens and live Coingecko data. Ask how long tokens last, which launchpad does best, what is launching now, or paste a token or wallet address.");
            }
            // The first thing many newcomers ask: answer it plainly instead of "I did not catch that".
            if (preg_match('/financial advice|investment advice|should i (buy|sell|invest|ape)|(is|are) (it|this|they|these) (safe|a scam|legit)|will (it|this) (go up|pump|moon|rise)|price prediction|predict the price|guaranteed/', $t)) {
                return self::reply("No, this is not financial advice, and Aftermint does not predict prices. It shows what happened to coins like the one you look at: whether people still trade it, how long similar coins lasted, and its warning signs as a score from 0 to 100, each one explained. A low score is not a promise: most new coins still stop trading. Paste a coin's address to check it.", array(self::link('How it works', '/how-it-works'), self::link('Check a coin', '/token')));
            }
            if (preg_match('/\b(threads?|tweets?|x post|post on x|statements?|fun fact|a fact)\b/', $t)) {
                $topic = 'mix';
                foreach (array('launches' => '/launch|pump\.?fun|graduat|half.?life|surviv/', 'sectors' => '/sector|rotation/', 'onchain' => '/onchain|\bdex|stablecoin|staking|\brwa\b|wash/', 'capital' => '/treasur|perps?\b|funding|supply|unlock|nft|money/', 'market' => '/market|\bsol\b|season|mood|dominance|movers?/') as $k => $re) {
                    if (preg_match($re, $t)) {
                        $topic = $k;
                        break;
                    }
                }
                if (preg_match('/statements?|fun fact|a fact/', $t) && !preg_match('/threads?|tweets/', $t)) {
                    $one = Statements::one(null, $topic);
                    if ($one) {
                        return self::reply($one['text'], array(self::link('Source', $one['page']), self::link('More statements', '/threads?topic=' . $topic)));
                    }
                }
                $th = Statements::thread($topic);
                if ($th) {
                    $txt = 'A ready-to-post thread (version ' . $th['version'] . '), every number from live data:' . "\n\n" . implode("\n\n", array_map(function ($p, $i) {
                        return '**' . ($i + 1) . '.** ' . $p;
                    }, $th['posts'], array_keys($th['posts'])));
                    return self::reply($txt, array(self::link('Open it in the thread studio', '/threads?topic=' . $topic . '&v=' . $th['version'])));
                }
            }
            $lp = self::findLp($t);
            // One word that is a coin's symbol ("bonk", "$wif") means the coin, as in site search, even when the word
            // is also part of a launchpad name (letsbonk.fun). A launchpad's own name ("pump", "bags") stays the launchpad.
            $word = ltrim(trim($t), '$');
            if (preg_match('/^\$?[a-z0-9]{2,15}$/', trim($t)) && !($lp && strpos(strtolower(Launchpads::name($lp)), $word) === 0) && ($cid = self::findCoin(trim($t))) && $cid !== 'solana') {
                Sectors::cached() ?: Sectors::data();
                $r = Explore::report($cid);
                if ($r && empty($r['missing'])) {
                    $txt = '**' . self::plain($r['coin']['name']) . ' (' . self::plain($r['coin']['symbol']) . ')**. ' . $r['paragraphs'][0]['text'];
                    if ($lp) {
                        $txt .= "\nLooking for the " . Launchpads::name($lp) . ' launchpad instead? Ask: how long do ' . Launchpads::name($lp) . ' tokens last?';
                    }
                    return self::reply($txt, array(self::link('Token page', '/coin/' . $cid), self::link('Full research note', '/report/' . $cid)), $lp ? array('How long do ' . Launchpads::name($lp) . ' tokens last?', 'Which launchpad lasts longest?') : null);
                }
            }
            // Survival questions with a duration come first, so "survive an hour" is not read as "best hour".
            if (self::isLastingQuestion($t)) {
                return self::odds($t);
            }
            if (preg_match('/what is|what\'s|whats|what does|stand for|meaning|define|explain|apa itu|apa sih|artinya/', $t) && !self::glossaryTerm($t)) {
                $g = self::glossaryLookup($t);
                if ($g) {
                    return self::reply('**' . $g[0] . ($g[1] !== '' && $g[1] !== $g[0] ? ' (' . $g[1] . ')' : '') . '**: ' . $g[2], array(self::link('Glossary', '/glossary#' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($g[0])), '-'))) + ($g[3] !== '' ? array(1 => self::link('See it in use', $g[3])) : array()));
                }
            }
            if (preg_match('/\b(report|research note|analy[sz]e|analysis of|deep dive on|tell me about)\b/', $t)) {
                $id = self::findCoin($t);
                if ($id) {
                    Sectors::cached() ?: Sectors::data();
                    $r = Explore::report($id);
                    if ($r && empty($r['missing'])) {
                        $txt = '**' . $r['coin']['name'] . ' (' . $r['coin']['symbol'] . ')**. ' . $r['paragraphs'][0]['text'] . (isset($r['paragraphs'][1]) ? ' ' . $r['paragraphs'][1]['text'] : '');
                        if ($r['watch']) {
                            $txt .= "\nWhat to watch:\n" . implode("\n", array_map(function ($w) { return '- ' . $w; }, $r['watch']));
                        }
                        return self::reply($txt, array(self::link('Full research note', '/report/' . $id), self::link('Token page', '/coin/' . $id)));
                    }
                }
            }
            if (preg_match('/top (25 )?holders|who (holds|owns)|largest (holders|wallets)|biggest (holders|wallets)|whales? (of|in|holding)/', $t) && ($fid = self::findCoin($t)) && $fid !== 'solana') {
                $ix = CoinIndex::solAddresses();
                if (isset($ix[$fid])) {
                    $h = Flow::holders($ix[$fid]);
                    if ($h['holders']) {
                        $top = array_map(function ($x) { return am_short_addr($x['address'], 4, 4) . ($x['label'] ? ' (' . $x['label'] . ')' : '') . ' ' . fmt_pct($x['share']); }, array_slice($h['holders'], 0, 5));
                        return self::reply(self::symbolOf($fid) . ': the 10 largest wallets hold **' . fmt_pct($h['top10_share']) . '** of the supply and the top 25 hold ' . fmt_pct($h['top25_share']) . '. Largest: ' . implode(', ', $top) . '.', array(self::link('Top 25 holders, live', '/coin/' . $fid . '#flow'), self::link('Token check', '/token/' . $ix[$fid])));
                    }
                }
            }
            if (preg_match('/latest trades|recent trades|newest trades|who is (buying|selling)|buys and sells|buying or selling|trades (of|for|on)/', $t) && ($fid = self::findCoin($t)) && $fid !== 'solana') {
                $ix = CoinIndex::solAddresses();
                if (isset($ix[$fid])) {
                    $tr = Flow::trades($ix[$fid], 10);
                    $w = $tr['window'];
                    if ($w['trades']) {
                        $mins = max(1, round($w['seconds'] / 60));
                        return self::reply(self::symbolOf($fid) . ', last ' . $mins . ' minutes of $10+ trades: **' . $w['buys'] . ' buys** (' . fmt_usd($w['buy_usd']) . ') against **' . $w['sells'] . ' sells** (' . fmt_usd($w['sell_usd']) . '), net ' . ($w['net_usd'] >= 0 ? '+' : '') . fmt_usd($w['net_usd']) . ' from ' . $w['wallets'] . ' wallets. Newest: ' . $tr['trades'][0]['side'] . ' of ' . fmt_usd($tr['trades'][0]['usd']) . ' on ' . $tr['trades'][0]['dex'] . '.', array(self::link('Live buys and sells', '/coin/' . $fid . '#flow')));
                    }
                }
            }
            if (preg_match('/\brwa\b|real.?world|tokeni[sz]ed|xstocks?|t-?bills?|treasury bills?|money market|tokenized gold/', $t)) {
                $d = Explore::rwa();
                $ty = $d['types'] ? $d['types'][0] : null;
                return self::reply('**' . fmt_usd($d['total']) . '** of tokenized real-world assets live on Solana, ' . fmt_pct($d['share']) . ' of the ' . fmt_usd($d['all_rwa']) . ' Coingecko tracks, across ' . count($d['rows']) . ' tokens.' . ($ty ? ' The biggest asset type is ' . strtolower($ty['name']) . ' at ' . fmt_usd($ty['usd']) . '.' : '') . ($d['rows'] ? ' Largest: ' . $d['rows'][0]['symbol'] . ' with ' . fmt_usd($d['rows'][0]['usd']) . ' on Solana.' : ''), array(self::link('Real-world assets on Solana', '/rwa')));
            }
            if (preg_match('/treasury league|(bitcoin|btc|ether|eth\b|ethereum).{0,30}(treasur|compan)|(treasur|compan).{0,30}(bitcoin|btc|ether|eth\b|ethereum)/', $t)) {
                $d = Explore::treasuryLeague();
                $parts = array();
                foreach ($d['assets'] as $a) {
                    $parts[] = $a['symbol'] . ': ' . $a['companies'] . ' companies, ' . fmt_usd($a['value']) . ($a['known'] ? ', ' . $a['under'] . ' of ' . $a['known'] . ' under water' : '');
                }
                return self::reply('Treasury companies by asset. ' . implode('. ', $parts) . '.', array(self::link('Treasury league', '/treasury-league'), self::link('SOL treasury companies', '/treasuries')));
            }
            if (preg_match('/other chains|which chain|chain share|vs (ethereum|base|bnb|bsc|sui|arbitrum)|(ethereum|base|bnb|sui|arbitrum) vs|compared? to (ethereum|base|bnb|sui)/', $t)) {
                $d = Explore::chains();
                $sol = null;
                foreach ($d['chains'] as $i => $c) {
                    if ($c['net'] === 'solana') {
                        $sol = $c;
                        $rank = $i + 1;
                    }
                }
                return self::reply($sol ? 'In the 100 busiest DEX pools of ' . count($d['chains']) . ' chains, Solana traded **' . fmt_usd($sol['vol']) . '** in 24 hours, ' . fmt_pct($sol['share']) . ' of the total, rank ' . $rank . '. ' . $d['chains'][0]['name'] . ' leads with ' . fmt_usd($d['chains'][0]['vol']) . '. ' . $sol['new'] . ' of Solana\'s busiest pools are less than a day old.' : 'Chain data is still loading.', array(self::link('Solana against other chains', '/chains')));
            }
            if (preg_match('/narrative|categor(y|ies)|what.?s leading|which theme is (up|hot)/', $t)) {
                $d = Explore::narratives();
                $rows = $d['rows'];
                usort($rows, function ($a, $b) { return $b['ch24'] < $a['ch24'] ? -1 : 1; });
                return self::reply('**' . $d['up'] . ' of ' . $d['count'] . '** crypto narratives are up in 24 hours. Leading: ' . implode(', ', array_map(function ($r) { return $r['name'] . ' ' . fmt_chg($r['ch24'], 1); }, array_slice($rows, 0, 3))) . '.', array(self::link('Narratives map', '/narratives')));
            }
            if (preg_match('/mood|fear|greed|sentiment|risk.?on|risk.?off/', $t)) {
                Sectors::cached() ?: Sectors::data();
                $d = Explore::mood();
                if ($d) {
                    return self::reply('The Solana market mood reads **' . $d['score'] . ' of 100: ' . strtolower($d['label']) . '**. ' . implode('; ', array_map(function ($p) { return $p['name'] . ' ' . round($p['value']); }, $d['parts'])) . '.', array(self::link('Market mood', '/mood')));
                }
            }
            if (preg_match('/what moved|why (is|did|has) sol|sol today|sol (up|down|dump|pump)|sol.s (move|drop|rise)/', $t)) {
                Sectors::cached() ?: Sectors::data();
                $d = Explore::today();
                return self::reply('SOL is **' . fmt_chg($d['sol'], 1) . '** in 24 hours. Bitcoin\'s ' . fmt_chg($d['btc'], 1) . ' explains ' . fmt_chg($d['expected'], 1) . ' of it (beta ' . number_format((float) $d['beta'], 2) . '), so SOL\'s own move is **' . fmt_chg($d['own'], 1) . '**.', array(self::link('What moved SOL today', '/today')));
            }
            if (preg_match('/move together|diversif|correlation matrix|which (tokens|coins) (move|correlate)|pairs/', $t)) {
                Sectors::cached() ?: Sectors::data();
                $d = Explore::correlations();
                if ($d && $d['together']) {
                    return self::reply('This week the median correlation between two large Solana tokens is **' . number_format($d['median'], 2) . '**. Most together: ' . $d['together'][0][0] . ' and ' . $d['together'][0][1] . ' (' . number_format($d['together'][0][2], 2) . '). Most apart: ' . $d['apart'][0][0] . ' and ' . $d['apart'][0][1] . ' (' . number_format($d['apart'][0][2], 2) . ').', array(self::link('Correlation matrix', '/correlations')));
                }
            }
            if (preg_match('/\b(defi|memes?|memecoins?|depin|gaming|payments?|infra(structure)?|ai)\b.{0,12}\bsector\b|\bsector\b.{0,12}\b(defi|memes?|depin|gaming|payments?|infra|ai)\b/', $t, $sm)) {
                $k = '';
                foreach (array('defi' => 'defi', 'meme' => 'memes', 'depin' => 'depin', 'gaming' => 'gaming', 'payment' => 'payments', 'infra' => 'infra', ' ai' => 'ai') as $w => $key) {
                    if (strpos(' ' . $t, $w) !== false) {
                        $k = $key;
                        break;
                    }
                }
                Sectors::cached() ?: Sectors::data();
                $d = $k ? Explore::sector($k) : null;
                if ($d) {
                    return self::reply('**' . $d['meta']['name'] . '** on Solana: ' . fmt_usd($d['meta']['mcap']) . ' across ' . $d['meta']['coins'] . ' tokens, ' . fmt_chg($d['meta']['ret7'], 1) . ' this week; ' . $d['beat'] . ' of ' . $d['n7'] . ' larger tokens beat SOL. Median beta ' . ($d['median_beta'] !== null ? number_format($d['median_beta'], 2) : 'n/a') . '.', array(self::link($d['meta']['name'] . ' deep dive', '/sector/' . $k)));
                }
            }
            if (preg_match('/treasur|compan(y|ies)|mnav|balance sheet|cost basis|under ?water|forward industries|upexi|defi dev|sol strateg|who (holds|owns|buys) sol/', $t)) {
                return self::treasury($t);
            }
            if (preg_match('/weekly|newsletter|this week|week in|summary of the week/', $t)) {
                $w = Weekly::data();
                return self::reply("**" . $w['title'] . "**\n" . implode("\n", array_map(function ($x) { return '- ' . $x; }, $w['tldr'])), array(self::link('Read the weekly report', '/weekly')), array('Which tokens are near their all-time high?', 'Which tokens move most with SOL?'));
            }
            if (preg_match('/\bbeta\b|correlat|move with sol|volatil|amplif/', $t)) {
                Sectors::data();
                $r = Research::risk();
                $hi = array_map(function ($x) { return $x['symbol'] . ' ' . number_format($x['beta'], 2); }, array_slice($r['high'], 0, 4));
                return self::reply('The median Solana token has a beta of **' . number_format($r['median_beta'], 2) . '** to SOL this week (correlation ' . number_format($r['median_corr'], 2) . '): it moves about that much for each 1% SOL moves. Highest beta: ' . implode(', ', $hi) . '.', array(self::link('Risk and beta', '/risk')));
            }
            if (preg_match('/all.?time high|\bath\b|drawdown|how far (down|from)/', $t)) {
                Sectors::data();
                $d = Research::drawdowns();
                $near = array_map(function ($x) { return $x['symbol'] . ' ' . fmt_chg($x['dd']); }, array_slice($d['near'], 0, 3));
                return self::reply('The median Solana token is **' . fmt_pct_whole(-$d['median']) . '** below its all-time high, and ' . $d['buckets']['e']['n'] . ' of ' . $d['tokens'] . ' are more than 90% below. Closest to their high: ' . implode(', ', $near) . '.', array(self::link('Road to ATH', '/drawdowns')));
            }
            if (preg_match('/accumulat|holder growth|holders (grow|rising|falling)|distribution/', $t)) {
                $g = Research::holderGrowth();
                $q = $g['quads'];
                return self::reply('Among the 40 largest Solana tokens over 30 days: **' . $q['accumulation'] . '** gained holders while the price fell (accumulation), ' . $q['momentum'] . ' gained both, ' . $q['distribution'] . ' lost holders while the price rose, and ' . $q['exit'] . ' lost both.', array(self::link('Holder growth', '/holder-growth')));
            }
            if (preg_match('/\bcompare\b|\bvs\.?\b|versus/', $t) && !self::findLp($t)) {
                return self::reply('Open the compare tool and pick up to four tokens: you get 90 days of price from the same start, every key number side by side, and what the differences mean.', array(self::link('Compare tokens', '/compare')));
            }
            if (preg_match('/screen|filter tokens|find tokens|low float/', $t)) {
                return self::reply('The screener has every Solana token Aftermint tracks with 14 columns (moves, vs SOL, float, turnover, from high, beta, top 10 holders, perps). Filter and export CSV.', array(self::link('Open the screener', '/screener')));
            }
            if (preg_match('/stablecoin|\busdc\b|\busdt\b|pyusd|dollars? on solana/', $t)) {
                return self::reply(self::stablesText(), array(self::link('Stablecoins on Solana', '/stablecoins')));
            }
            if (preg_match('/liquid staking|\blsts?\b|jitosol|msol|bnsol|jupsol|staking yield|staked sol/', $t)) {
                return self::reply(self::stakingText(), array(self::link('Liquid staking', '/staking')));
            }
            if (preg_match('/funding|perps?\b|perpetual|open interest|leverage|futures/', $t)) {
                return self::reply(self::perpsText(), array(self::link('Perps and funding', '/perps')));
            }
            if (preg_match('/order ?book|depth|where (is )?sol trad|which exchange|binance|coinbase/', $t)) {
                return self::reply(self::marketsText(), array(self::link('Where SOL trades', '/sol-markets')));
            }
            if (preg_match('/dominance|sol\s*\/\s*btc|sol vs (btc|eth|the market)|sol\s*\/\s*eth|share of (the )?crypto/', $t)) {
                return self::reply(self::dominanceText(), array(self::link('SOL vs the market', '/dominance')));
            }
            if (preg_match('/trending|what.?s hot|searched/', $t)) {
                return self::reply(self::trendingText(), array(self::link('Trending, then what?', '/trending')));
            }
            if (preg_match('/new listing|newly listed|listings?\b|just listed/', $t)) {
                return self::reply(self::listingsText(), array(self::link('New listings', '/listings')));
            }
            if (preg_match('/holder|whale|concentrat|top 10 wallets|who owns/', $t)) {
                return self::reply(self::holdersText(), array(self::link('Holder concentration', '/holders')));
            }
            if (preg_match('/season|altseason|alt season|beat(ing)? sol|outperform/', $t)) {
                return self::season();
            }
            if (preg_match('/\bdex(es)?\b|exchange share|pumpswap|orca|meteora share|raydium share/', $t) && !preg_match('/wash|fake|real volume/', $t)) {
                return self::dexes();
            }
            if (preg_match('/wash|fake volume|real volume|volume real|bot volume|is the volume/', $t)) {
                return self::volume();
            }
            if (preg_match('/unlock|locked|fdv|fully diluted|float|overhang|circulating|dilution|supply/', $t)) {
                return self::supply();
            }
            if (preg_match('/\bnfts?\b|floor price|collection|mad lads|claynosaurz/', $t)) {
                return self::nfts();
            }
            if (preg_match('/sector|narrative|rotation|depin|\brwa\b|payment|market share|taking share|ai (tokens|coins|sector)/', $t)) {
                return self::sectors();
            }
            if (preg_match('/recap|mover|gainer|loser|pumping|dumping|top (gain|los)|60 ?sec|video|volume (today|went)|where.*volume|market today/', $t)) {
                return self::recap();
            }
            if (preg_match('/liquidity|\bday ?(7|30)\b|7 days|30 days|real money/', $t) && !preg_match('/wallet/', $t)) {
                return self::liquidity($lp);
            }
            if (preg_match('/theme|\bdogs?\b|\bcats?\b|frog|pepe|\bai\b|politic|meme name/', $t)) {
                return self::themes();
            }
            if (preg_match('/hour|when (to|should)|what time|best time/', $t)) {
                return self::hours();
            }
            if (preg_match('/odds|chance|probab|likely|make it|last (another|a)\b/', $t)) {
                return self::odds($t);
            }
            $term = self::glossaryTerm($t);
            if ($term && !$lp && preg_match('/what is|what\'s|what are|whats|define|meaning|mean\?|explain|apa itu|apa sih/', $t)) {
                return self::glossary($term);
            }
            if (preg_match('/today|daily|note|so far|hari ini/', $t)) {
                return self::daily();
            }
            if (preg_match('/almost|close to|near(ly)? grad|about to grad|bonding/', $t)) {
                return self::live('almost');
            }
            if (preg_match('/just grad|recent(ly)? grad|graduat\w* (now|today|right now)|new grad|migrat/', $t)) {
                return self::live('graduated');
            }
            if (preg_match('/right now|launching|new launch|latest|newest|live|trench/', $t)) {
                return self::live('new');
            }
            if (!$lp && preg_match('/best|longest|slowest|fastest|worst|compare|which launchpad|rank|league|\bvs\b|versus/', $t)) {
                return self::ranking();
            }
            $two = self::findLps($t);
            if (count($two) >= 2) {
                return self::compare($two[0], $two[1]);
            }
            if ($lp) {
                return self::launchpad($lp);
            }
            if (preg_match('/\bapi\b|mcp|docs|curl|developer|endpoint|integrat|claude code|cursor/', $t)) {
                return self::reply("Everything here is open. JSON API: **/api/summary**, **/api/launchpad/{slug}**, **/api/odds**, **/api/daily**, **/api/trenches**, **/api/token/{address}** and a CSV per day. For AI tools there is an MCP server: `claude mcp add --transport http aftermint " . am_abs('/mcp') . "`. Examples with curl, JavaScript and Python are in the docs.", array(self::link('Open the docs', '/docs'), self::link('MCP setup', '/docs#mcp')));
            }
            if (preg_match('/wallet|my picks|graveyard|my tokens|portfolio/', $t)) {
                return self::reply('Paste a Solana wallet address here, or open the wallet check to connect Phantom, Solflare or Backpack. You get how many of its tokens are dead, PnL on dead versus living tokens, and SOL rent you can reclaim.', array(self::link('Open the wallet check', '/wallet')));
            }
            if (preg_match('/graduat/', $t)) {
                return self::graduation();
            }
            if (preg_match('/measure|method|how do you|data|source|coingecko|accurate|trust/', $t)) {
                return self::reply('Every 15-minute launch window is read from the Coingecko megafilter once it is 72 hours old. For each token, Coingecko gives the time of its last trade; a token with no trade for 24 hours counts as dead. Survival curves use the Kaplan-Meier method, and half-life is the median lifespan. Known limits, like batch trades, are listed on the methodology page.', array(self::link('Read the methodology', '/methodology')));
            }
            if (preg_match('/half.?life|how long|survival|die|dead|last\b|lifespan/', $t)) {
                return self::summary();
            }
            if (preg_match('/token|coin|check/', $t)) {
                return self::reply('Paste the token address (32 to 44 letters and numbers) and I will check it: trading or dead, age, launchpad, and its odds of lasting another day.', array(self::link('Open the token check', '/token')));
            }
        } catch (ToolError $ex) {
            return self::reply($ex->getMessage());
        } catch (ApiError $ex) {
            return self::reply('Coingecko did not answer in time. Try again in a moment.');
        }
        return self::reply("I did not catch that. I can answer from the census: how long tokens last, launchpad comparisons, survival odds at a given age, today's note, what is launching or graduating right now, and checks for any token or wallet address.", array(self::link('Survival board', '/survival'), self::link('Live board', '/live')));
    }

    private static function findLp($t)
    {
        foreach (array('pump.fun', 'pumpfun', 'pump fun', 'pump', 'meteora', 'dbc', 'bags', 'letsbonk', 'bonk', 'launchlab', 'raydium', 'moonit', 'boop', 'heaven', 'daos', 'printr', 'stonkfun', 'stonk', 'clanker', 'wavebreak', 'token mill', 'memefun', 'easya') as $w) {
            if (strpos($t, $w) !== false) {
                return Tools::lpId($w);
            }
        }
        return 0;
    }

    /** Every launchpad mentioned, in order of first mention, without repeats. */
    private static function findLps($t)
    {
        $hits = array();
        foreach (array('pump.fun', 'pumpfun', 'pump fun', 'pump', 'meteora', 'dbc', 'bags', 'letsbonk', 'bonk', 'launchlab', 'raydium', 'moonit', 'boop', 'heaven', 'stonkfun', 'stonk', 'clanker') as $w) {
            $pos = strpos($t, $w);
            $id = Tools::lpId($w);
            if ($pos !== false && $id && !isset($hits[$id])) {
                $hits[$id] = $pos;
            }
        }
        asort($hits);
        return array_keys($hits);
    }

    private static function compare($a, $b)
    {
        $x = Tools::launchpadStats(Launchpads::get($a)['slug'], 'all');
        $y = Tools::launchpadStats(Launchpads::get($b)['slug'], 'all');
        $line = function ($s) {
            $f = $s['figures'];
            return '- **' . $s['launchpad'] . '**: half-life ' . ($f['half_life'] ?: 'over 3 days') . ', ' . fmt_pct($f['trading_after_1h']) . ' trading after 1 h, ' . fmt_pct($f['trading_after_24h']) . ' after 24 h, ' . fmt_pct($f['graduated']) . ' graduated (' . fmt_int($f['launches']) . ' launches)' . (!empty($s['batch_trades']) && $s['batch_trades']['share_of_tokens'] >= 0.1 ? ', lifespans are upper bounds because of batch trades' : '');
        };
        $txt = "Whole census:
" . $line($x) . "
" . $line($y);
        return self::reply($txt, array(self::link($x['launchpad'], '/launchpad/' . $x['slug']), self::link($y['launchpad'], '/launchpad/' . $y['slug'])));
    }

    private static function address($a)
    {
        $type = Pages::addressType($a);
        if ($type === 'wallet') {
            $w = Tools::checkWallet($a);
            $known = $w['alive'] + $w['dead'];
            if (!$known) {
                return self::reply('This wallet has no token trading history on Coingecko beyond SOL and stablecoins.', array(self::link('Open the wallet check', '/wallet/' . $a)));
            }
            $txt = '**' . fmt_pct($w['dead'] / $known, 0) . ' of the tokens this wallet traded are dead** (' . fmt_int($w['dead']) . ' of ' . fmt_int($known) . '). PnL on dead tokens: ' . fmt_usd($w['pnl_dead']) . '; on tokens still trading: ' . fmt_usd($w['pnl_alive']) . '.';
            if (!empty($w['rpc']) && empty($w['rpc']['error'])) {
                $txt .= ' It has ' . fmt_int($w['rpc']['empty']) . ' empty token accounts holding ' . number_format($w['rpc']['empty_sol'], 4) . ' SOL of rent it can reclaim.';
            }
            return self::reply($txt, array(self::link('Full wallet report', '/wallet/' . $a)));
        }
        $tk = Tools::checkToken($a);
        $txt = '**' . self::plain($tk['name']) . ($tk['symbol'] ? ' (' . self::plain($tk['symbol']) . ')' : '') . '**: ' . $tk['verdict'];
        foreach ($tk['odds'] as $o) {
            if ($o['p'] !== null) {
                $txt .= ' ' . $o['label'] . ': **' . fmt_pct($o['p']) . '** of similar tokens.';
                break;
            }
        }
        $txt .= ' Liquidity ' . fmt_usd($tk['liquidity']) . ', 24 h volume ' . fmt_usd($tk['vol24']) . '.';
        return self::reply($txt, array(self::link('Full token report', '/token/' . $a)));
    }

    /** Token names are written by their creators: square brackets go, so a name can never read as a markdown link. */
    private static function plain($s)
    {
        return str_replace(array('[', ']', '`', '*'), '', (string) $s);
    }

    private static function symbolOf($id)
    {
        $s = Sectors::cached();
        foreach ($s ? $s['rows'] : array() as $r) {
            if ($r['id'] === $id) {
                return $r['symbol'];
            }
        }
        return $id;
    }

    /** A term from the site glossary named in the question, longest match first. */
    private static function glossaryLookup($t)
    {
        $best = null;
        $len = 0;
        foreach (Explore::glossary() as $items) {
            foreach ($items as $g) {
                $cands = array(strtolower($g[0]));
                foreach (explode(',', strtolower($g[1])) as $sf) {
                    $sf = trim($sf);
                    if (strlen($sf) >= 2) {
                        $cands[] = $sf;
                    }
                }
                foreach ($cands as $c) {
                    if (preg_match('/(^|[^a-z0-9])' . preg_quote($c, '/') . '([^a-z0-9]|$)/', $t) && strlen($c) > $len) {
                        $best = $g;
                        $len = strlen($c);
                    }
                }
            }
        }
        return $best;
    }

    /** A Solana token named in the question by symbol or name, largest first. */
    private static function findCoin($t)
    {
        $s = Sectors::cached();
        if (!$s) {
            return null;
        }
        $rows = $s['rows'];
        usort($rows, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
        foreach ($rows as $r) {
            $sym = strtolower($r['symbol']);
            $name = strtolower($r['name']);
            if ((strlen($sym) >= 3 && preg_match('/(^|[^a-z0-9$])\$?' . preg_quote($sym, '/') . '([^a-z0-9]|$)/', $t)) || (strlen($name) >= 4 && strpos($t, $name) !== false)) {
                return $r['id'];
            }
        }
        if (preg_match('/\b(solana|sol)\b/', $t)) {
            return 'solana';
        }
        return null;
    }

    private static function glossaryTerm($t)
    {
        $map = array(
            'half-life' => '/half.?life/', 'graduated' => '/graduat|migrat/', 'bonding curve' => '/bonding|curve/', 'dead' => '/\bdead\b|\bdie\b/',
            'at risk' => '/at.?risk/', 'census' => '/census/', 'batch trade' => '/batch|sweep/', 'launchpad' => '/launchpad/',
            'early read' => '/early read|early note/', 'rent' => '/\brent\b|reclaim/', 'kaplan-meier' => '/kaplan|meier/',
        );
        foreach ($map as $k => $re) {
            if (preg_match($re, $t)) {
                return $k;
            }
        }
        return null;
    }

    private static function glossary($term)
    {
        $d = array(
            'half-life' => 'Half-life is the time from launch until half of the tokens have made their last trade. It is the median lifespan. Across the latest complete launch day it is shown in big type on the survival board.',
            'graduated' => 'A launchpad token graduates when its bonding curve fills and it moves to a regular AMM pool, for example from Pump.fun to PumpSwap. Coingecko reports this in launchpad_details. On Meteora DBC many pools migrate within seconds by configuration, so graduation there says little.',
            'bonding curve' => 'A bonding curve is the launchpad\'s built-in market: price rises as people buy. When enough has been bought the curve is complete and the token graduates to an AMM pool.',
            'dead' => 'Aftermint calls a token dead when no trade happened on any of its pools for 24 hours. A dead token can revive; a sample of dead tokens is re-checked at day 14 to count that.',
            'at risk' => 'The number at risk is the row under each chart: how many tokens were still trading and still observed at each point in time. Where it falls below 10 the curve stops.',
            'census' => 'The census is Aftermint\'s record of every token launched on 16 Solana launchpads, each measured once, three days after launch, from Coingecko onchain data.',
            'batch trade' => 'A batch trade is when hundreds of long dead tokens all trade within the same ten minutes, far above the usual rate. It looks automated, so those tokens are flagged and their lifespans treated as upper bounds.',
            'launchpad' => 'A launchpad is where a token is created and first traded, such as Pump.fun, Meteora DBC, Bags or letsbonk.fun. Coingecko lists each one as a DEX on Solana.',
            'early read' => 'The early read looks at every launch about two hours after it happens, so today already has a daily note. Final numbers replace it three days later.',
            'rent' => 'Each Solana token account locks a small SOL deposit, called rent. Closing an empty token account returns it. The wallet check counts how much you can reclaim.',
            'kaplan-meier' => 'Kaplan-Meier is the standard way to estimate survival when some subjects are still alive at the end of observation. Tokens still trading when measured count as survivors up to that moment.',
        );
        $links = array(self::link('Methodology', '/methodology'));
        return self::reply($d[$term], $links);
    }

    /** Words that make a question about lasting: "survive a day", "still trading after a week", "die within an hour". */
    const LASTING = '/surviv|\blast(s|ed|ing)?\b(?!\s+(week|day|hour|minute|month|year|night|time|trades?|seen|price|\d))|make it|makes it|still (be )?(trading|alive|around|live|going)|stay(s|ing)? alive|\bdie(s|d)?\b|\bdying\b|\bdead\b|stop(s|ped)? trading/';

    /**
     * Reads the two durations of a survival question. The age is how old the token already is; the horizon is how
     * much longer the question asks about. "Do coins survive a day?" is age 0 with a horizon of a day, while
     * "odds for a 10 min old token" is an age of 10 minutes. Returns array('age' => seconds or null,
     * 'horizon' => seconds or null); null means the question did not say.
     */
    public static function parseOdds($t)
    {
        $t = strtolower((string) $t);
        $unit = array('s' => 1, 'm' => 60, 'h' => 3600, 'd' => 86400, 'w' => 604800, 'mo' => 2592000);
        $word = array('a' => 1, 'an' => 1, 'one' => 1, 'another' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9, 'ten' => 10, 'twelve' => 12, 'fifteen' => 15, 'twenty' => 20, 'thirty' => 30, 'half a' => 0.5, 'half an' => 0.5);
        $re = '/(\d+(?:\.\d+)?)\s*(more\s+|extra\s+|further\s+)?(seconds?|secs?|s|minutes?|mins?|m|hours?|hrs?|h|days?|d|weeks?|wks?|w|months?|mo)\b'
            . '|\b(half an?|an?|one|another|two|three|four|five|six|seven|eight|nine|ten|twelve|fifteen|twenty|thirty)\s+(more\s+|extra\s+|further\s+|full\s+)?(second|minute|hour|day|week|month)s?\b'
            . '|\b(?:the|its|their)\s+first\s+(second|minute|hour|day|week|month)\b/';
        if (!preg_match_all($re, $t, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return array('age' => null, 'horizon' => null);
        }
        $ages = array();
        $hors = array();
        $plain = array();
        foreach ($all as $m) {
            $pos = $m[0][1];
            $len = strlen($m[0][0]);
            $more = false;
            if (isset($m[1]) && $m[1][1] >= 0 && $m[1][0] !== '') {
                $n = (float) $m[1][0];
                $more = trim($m[2][0]) !== '';
                $u = $m[3][0];
            } elseif (isset($m[4]) && $m[4][1] >= 0 && $m[4][0] !== '') {
                $n = $word[$m[4][0]];
                $more = in_array(trim($m[5][0]), array('more', 'extra', 'further'), true);
                $u = $m[6][0];
            } else {
                $n = 1;
                $u = $m[7][0];
            }
            $key = strpos($u, 'mo') === 0 ? 'mo' : $u[0];
            $secs = (int) round($n * $unit[$key]);
            if ($secs <= 0) {
                continue;
            }
            $before = substr($t, max(0, $pos - 60), min(60, $pos));
            $after = substr($t, $pos + $len, 24);
            // "in the last 24 hours" and "over the past day" are time windows, not lifespans.
            if (preg_match('/\b(the|this)\s+(last|past|previous)\s*$/', $before)) {
                continue;
            }
            if (preg_match('/^\s*-?\s*old\b/', $after)
                || preg_match('/\b(aged?|age of|already)\s*$/', $before)
                || preg_match('/\b(that|which|who|once|if|when|after|those|ones)\s+(\w+\s+){0,2}(have\s+|has\s+|had\s+|already\s+)?(surviv\w*|lasted|last|made it|make it|been (trading|alive|around|live)|traded|stayed alive)\s+((for|past|through|beyond|the|its|their|first)\s+){0,3}$/', $before)) {
                $ages[] = $secs;
            } elseif ($more || preg_match('/^\s*(more|longer|later)\b/', $after)
                || strpos($m[0][0], 'another') === 0
                || preg_match('/\b(surviv\w*|lasts?|lasting|live|lives|make it|makes it|making it|stay(s|ing)?( alive| around)?|still( be)?( trading| alive| around| live| going)?|trad(e|es|ing)|alive|die|dies|dying|dead|stop(s|ped)?( trading)?|after|within|past|through|beyond|until|next)\s+((at least|more than|longer than|over|past|through|beyond|the|its|their|first|a full|full|for|in|within|after)\s+){0,3}$/', $before)) {
                $hors[] = $secs;
            } else {
                $plain[] = $secs;
            }
        }
        $age = $ages ? $ages[0] : null;
        $horizon = $hors ? $hors[0] : null;
        // "Of coins still trading after an hour, how many last a day": the first of two horizons is the age.
        if ($age === null && count($hors) >= 2) {
            $age = $hors[0];
            $horizon = $hors[1];
        }
        if ($plain) {
            if ($age === null && $horizon === null) {
                if (preg_match(self::LASTING, $t)) {
                    $horizon = $plain[0];
                } else {
                    $age = $plain[0];
                    $horizon = isset($plain[1]) ? $plain[1] : null;
                }
            } elseif ($horizon === null) {
                $horizon = $plain[0];
            } elseif ($age === null) {
                $age = $plain[0];
            }
        }
        return array('age' => $age, 'horizon' => $horizon);
    }

    /** True for a question about how long tokens last that names a duration: "Do Pump.fun coins survive a day?" */
    private static function isLastingQuestion($t)
    {
        if (!preg_match(self::LASTING, $t) && !preg_match('/odds|chance|probab|likely/', $t)) {
            return false;
        }
        if (preg_match('/theme|liquidity|real money|wallet|best (hour|time)|what time|which hour|launch hour|half.?life|which launchpad|best launchpad|rank|\bvs\b|versus|compare/', $t)) {
            return false;
        }
        $p = self::parseOdds($t);
        return $p['age'] !== null || $p['horizon'] !== null;
    }

    private static function odds($t)
    {
        $lp = self::findLp($t);
        $p = self::parseOdds($t);
        $age = $p['age'] === null ? 0 : $p['age'];
        $horizon = $p['horizon'] === null ? 86400 : $p['horizon'];
        $note = '';
        if ($p['age'] === null && $p['horizon'] === null) {
            $note = ' For a token that is already some minutes old, ask like this: "odds for a 10 min old Pump.fun token".';
        }
        $slug = $lp ? Launchpads::get($lp)['slug'] : '';
        // The census follows each token for its first 3 days, so a longer question gets the 3 day answer.
        $max = Census::MIN_AGE;
        if ($age >= $max) {
            return self::reply('The census follows each token for its first ' . fmt_span($max) . ' after launch, so it cannot say how tokens older than that do.', array(self::link('How long new coins last', '/survival')));
        }
        $cut = '';
        if ($age + $horizon > $max) {
            $cut = ' The census follows each token for its first ' . fmt_span($max) . ', so it cannot say how many last ' . fmt_span($age + $horizon) . ($age ? ' after launch' : '') . '.';
            $horizon = $max - $age;
        }
        $o = Tools::survivalOdds($slug, $age, $horizon);
        $txt = $o['text'];
        // "Do most new coins survive a day?" gets a plain yes or no first.
        if ($o['probability'] !== null && preg_match('/\bmost\b/', $t) && preg_match('/^\s*(do|does|will|would|can|are|is)\b/', $t)) {
            $txt = ($o['probability'] < 0.5 ? 'No, most do not. ' : 'Yes, most do. ') . $txt;
        }
        $txt .= $cut . $note;
        if (!empty($o['note'])) {
            $txt .= ' ' . $o['note'];
        }
        $txt .= ' This is a base rate from the census, not a prediction.';
        return self::reply($txt, array(self::link('Check a specific token', '/token'), self::link('How long new coins last', '/survival')));
    }

    private static function daily()
    {
        $d = Tools::dailyNote(null);
        $txt = implode(' ', array_slice($d['paragraphs'], 0, 2));
        if ($d['status'] === 'early') {
            $txt .= ' Final numbers land three days later.';
        }
        return self::reply($txt, array(self::link("Today's note", '/daily/' . $d['date'])));
    }

    private static function live($col)
    {
        $d = Tools::liveLaunches($col, 5);
        if (!$d['tokens']) {
            return self::reply('Nothing to show in that column right now. Coingecko may be slow; the live board retries on its own.', array(self::link('Live board', '/live')));
        }
        $head = array('new' => 'Newest launches right now', 'almost' => 'Closest to graduating right now', 'graduated' => 'Just graduated');
        $lines = array();
        foreach ($d['tokens'] as $x) {
            $l = '- **' . self::plain($x['name']) . '**' . ($x['symbol'] ? ' (' . self::plain($x['symbol']) . ')' : '') . ($x['lp_name'] ? ' on ' . $x['lp_name'] : '') . ', ' . fmt_dur($x['age_seconds']) . ' old';
            if ($col === 'almost') {
                $l .= ', ' . number_format($x['grad_pct'], 1) . '% of the curve';
            } else {
                $l .= ', MC ' . fmt_usd($x['fdv']);
            }
            $lines[] = $l;
        }
        $txt = $head[$col] . ":\n" . implode("\n", $lines);
        if ($d['tokens'][0]['odds'] && $d['tokens'][0]['odds']['p'] !== null) {
            $txt .= "\n" . $d['tokens'][0]['odds']['text'];
        }
        return self::reply($txt, array(self::link('Open the live board', '/live')));
    }

    private static function sectors()
    {
        $s = Tools::sectorRotation();
        $lines = array();
        foreach (array_slice($s['sectors'], 0, 8) as $r) {
            $d = $r['share_change_7d_points'];
            $lines[] = '- **' . $r['name'] . '**: ' . fmt_pct($r['share_now']) . ' of market cap (' . ($d === null ? 'new' : ($d >= 0 ? '+' : "-") . abs(round($d, 1)) . ' pts in 7 days') . ')';
        }
        $txt = $s['note']['headline'] . ".\n\nShare of Solana token market cap by sector, " . fmt_int($s['universe']['tokens']) . " tokens:\n" . implode("\n", $lines) . "\n\n" . $s['note']['paragraphs'][1];
        return self::reply($txt, array(self::link('Sector rotation', '/sectors'), self::link('Daily recap', '/recap')), array('Which treasury companies hold SOL?', 'Biggest movers today'));
    }

    private static function treasury($t)
    {
        $s = Tools::treasuryCompanies();
        $one = null;
        foreach ($s['companies'] as $c) {
            $short = strtolower(preg_replace('/\s*\(.*$/', '', $c['name']));
            if (strlen($short) >= 4 && strpos($t, $short) !== false) {
                $one = $c;
                break;
            }
        }
        if ($one) {
            $txt = '**' . $one['name'] . '** (' . $one['ticker'] . ') holds ' . fmt_int($one['sol_held']) . ' SOL worth ' . fmt_usd($one['value_usd']) . '. '
                . ($one['average_cost_usd'] !== null ? 'Average cost ' . fmt_usd_whole($one['average_cost_usd']) . ' (' . $one['cost_basis'] . '), so it is ' . fmt_pct_whole(abs($one['unrealized_pnl_pct'])) . ($one['unrealized_pnl_pct'] < 0 ? ' under water' : ' in profit') . ' at ' . fmt_usd($s['sol_price_usd']) . ' SOL. ' : 'Its cost is not known. ')
                . ($one['mnav'] !== null ? 'mNAV ' . number_format($one['mnav'], 2) . 'x. ' : '') . 'Stress level: ' . $one['stress'] . '.';
            return self::reply($txt, array(self::link('Every treasury company', '/treasuries')));
        }
        $lines = array();
        foreach (array_slice($s['companies'], 0, 5) as $c) {
            $lines[] = '- **' . $c['name'] . '**: ' . fmt_int($c['sol_held']) . ' SOL, cost ' . ($c['average_cost_usd'] !== null ? fmt_usd_whole($c['average_cost_usd']) : 'unknown') . ($c['mnav'] !== null ? ', mNAV ' . number_format($c['mnav'], 2) . 'x' : '');
        }
        $txt = 'Public companies hold ' . fmt_int($s['total_sol_held']) . ' SOL (' . fmt_pct($s['share_of_sol_supply']) . ' of supply) at an average cost of ' . fmt_usd_whole($s['average_cost_usd']) . '. With SOL at ' . fmt_usd($s['sol_price_usd']) . ', ' . $s['under_water'] . ' are under water and ' . $s['trade_below_their_sol'] . " trade below the SOL they hold.\n\nLargest holders:\n" . implode("\n", $lines);
        return self::reply($txt, array(self::link('Treasury tracker', '/treasuries')), array('Is Forward Industries under water?', 'Which sectors are taking share?'));
    }

    private static function recap()
    {
        $d = Tools::marketRecap();
        $up = array();
        foreach (array_slice($d['gainers_24h'], 0, 3) as $c) {
            $up[] = $c['symbol'] . ' ' . ($c['change_24h_pct'] >= 0 ? '+' : '') . round($c['change_24h_pct']) . '%';
        }
        $down = array();
        foreach (array_slice($d['losers_24h'], 0, 3) as $c) {
            $down[] = $c['symbol'] . ' ' . "-" . abs(round($c['change_24h_pct'])) . '%';
        }
        $txt = ($d['sol'] ? 'SOL is at ' . fmt_usd($d['sol']['price']) . ' (' . ($d['sol']['ch24'] >= 0 ? '+' : "-") . abs(round($d['sol']['ch24'])) . '% on the day). ' : '')
            . ($up ? 'Up the most: **' . implode(', ', $up) . '**. ' : 'Almost nothing is up today. ')
            . ($down ? 'Down the most: **' . implode(', ', $down) . '**. ' : '')
            . fmt_usd($d['volume']['total_usd']) . ' traded across ' . fmt_int($d['volume']['tokens']) . ' Solana tokens'
            . ($d['launches_today'] ? ', and ' . fmt_int($d['launches_today']['n']) . ' tokens launched on launchpads so far today' : '') . '. There is a 60 second video of it on the recap page.';
        return self::reply($txt, array(self::link('Watch the 60 second recap', '/recap')), array('Which sectors are taking share?', 'What is launching right now?'));
    }

    private static function stablesText()
    {
        $d = Stables::data();
        $top = array();
        foreach (array_slice($d['rows'], 0, 4) as $r) {
            $top[] = $r['symbol'] . ' ' . fmt_usd($r['usd']);
        }
        return 'There are **' . fmt_usd($d['total']) . '** of stablecoins on Solana, ' . fmt_pct($d['share_of_all']) . ' of the 250 largest stablecoins. Biggest: ' . implode(', ', $top) . '. They traded ' . fmt_usd($d['dex_vol']) . ' on Solana DEXes in the last day.';
    }

    private static function stakingText()
    {
        $d = Staking::data();
        $top = array();
        foreach (array_slice($d['rows'], 0, 4) as $r) {
            $top[] = strtoupper($r['symbol']) . ' ' . fmt_pct($r['share']);
        }
        return '**' . round($d['total_sol'] / 1e6, 2) . 'M SOL** sit in Solana liquid staking tokens, ' . fmt_pct($d['share_of_supply']) . ' of circulating SOL. Market share: ' . implode(', ', $top) . '.' . ($d['median_apy'] !== null ? ' The median yield implied by prices over the last year is ' . fmt_pct($d['median_apy']) . '.' : '');
    }

    private static function perpsText()
    {
        $d = Perps::data();
        $sol = null;
        foreach ($d['coins'] as $c) {
            if ($c['id'] === 'solana') {
                $sol = $c;
            }
        }
        return 'Open interest on SOL and Solana token perpetuals is **' . fmt_usd($d['total_oi']) . '** across ' . implode(', ', $d['venues']) . '.' . ($sol ? ' SOL alone: ' . fmt_usd($sol['oi']) . ', funding ' . ($sol['funding'] === null ? 'not listed' : number_format($sol['funding'], 4) . '% per interval (' . ($sol['funding'] > 0 ? 'longs pay' : 'shorts pay') . ')') . '.' : '') . ' In ' . $d['negative'] . ' tokens shorts are paying longs.';
    }

    private static function marketsText()
    {
        $d = SolMarkets::data();
        $v = $d['venues'];
        usort($v, function ($a, $b) {
            return ($b['up2'] + $b['down2']) < ($a['up2'] + $a['down2']) ? -1 : 1;
        });
        return 'SOL traded **' . fmt_usd($d['cex_total']) . '** on exchanges in the last day, plus ' . fmt_usd($d['dex_vol']) . ' against stablecoins on Solana DEXes. ' . fmt_usd($d['depth']) . ' of orders sit within 2% of the price; the deepest book is ' . $v[0]['venue'] . ' (' . fmt_usd($v[0]['up2'] + $v[0]['down2']) . ').';
    }

    private static function dominanceText()
    {
        $d = Dominance::data();
        return 'SOL is **' . number_format($d['dom']['sol'], 2) . '%** of the crypto market' . ($d['dom_ago']['365'] !== null ? ', against ' . number_format($d['dom_ago']['365'], 2) . '% a year ago' : '') . '. Priced in bitcoin it is ' . Season::chg($d['sol_btc']['ch365']) . ' over the year, and in ether ' . Season::chg($d['sol_eth']['ch365']) . '.';
    }

    private static function trendingText()
    {
        $d = Trending::data();
        $now = array();
        foreach (array_slice($d['coins'], 0, 6) as $c) {
            $now[] = $c['symbol'];
        }
        $s = $d['study']['h24'];
        return 'Trending on Coingecko now: **' . implode(', ', $now) . '**. ' . ($s['n'] >= 10 ? 'Across ' . $s['n'] . ' coins followed, the median move 24 hours after first trending is ' . fmt_chg($s['median']) . ', with ' . fmt_pct_whole($s['up']) . ' up.' : 'The study of what happens next has ' . $d['tracked'] . ' coins so far; results show once 10 have been followed for a day.');
    }

    private static function listingsText()
    {
        $d = Listings::data();
        $n = isset($d['chains']['solana']) ? $d['chains']['solana'] : count($d['solana']);
        return '**' . $n . ' of the last ' . $d['total'] . '** Coingecko listings live on Solana.' . ($d['median_since'] !== null ? ' The median Solana listing is ' . fmt_chg($d['median_since']) . ' since its first price, and ' . fmt_pct_whole($d['up_share']) . ' trade above it.' : '');
    }

    private static function holdersText()
    {
        $d = Holders::data();
        $top = array();
        foreach (array_slice($d['rows'], 0, 3) as $r) {
            $top[] = $r['symbol'] . ' ' . fmt_pct_whole($r['top10']);
        }
        return 'Across the ' . count($d['rows']) . ' largest Solana tokens, the top 10 wallets hold a median **' . fmt_pct_whole($d['median_top10']) . '** of supply; in ' . $d['over50'] . ' of them they hold more than half. Most concentrated: ' . implode(', ', $top) . '. Exchange and team wallets count as holders too.';
    }

    private static function season()
    {
        $d = Tools::seasonIndex();
        $w = $d['windows']['30d'];
        $w7 = $d['windows']['7d'];
        $best = array();
        foreach (array_slice($d['best_vs_sol_30d'], 0, 3) as $r) {
            $best[] = $r['symbol'] . ' ' . fmt_chg($r['vs_sol_30d']);
        }
        $txt = 'Solana Season Index: **' . $w['index'] . '** over 30 days (' . strtolower($w['label']) . '): ' . $w['beat_sol'] . ' of the ' . $w['tokens'] . ' largest Solana tokens beat SOL, which is ' . fmt_chg($w['sol_change']) . ' on the month.'
            . ($w7 ? ' Over 7 days it reads ' . $w7['index'] . '.' : '') . ' Best against SOL: ' . implode(', ', $best) . '.';
        return self::reply($txt, array(self::link('Season index', '/season')), array('Which sectors are taking share?', 'How much supply is still locked?'));
    }

    private static function dexes()
    {
        $d = Tools::dexShare();
        $lines = array();
        foreach (array_slice($d['dexes'], 0, 5) as $x) {
            $lines[] = '- **' . $x['dex'] . '**: ' . fmt_pct($x['volume_share']) . ' (' . fmt_usd($x['volume_24h_usd']) . ', ' . $x['pools'] . ' pools)';
        }
        $txt = 'Share of 24 hour volume in the ' . $d['pools'] . " busiest Solana pools (" . fmt_usd($d['volume_24h_usd']) . "):\n" . implode("\n", $lines);
        return self::reply($txt, array(self::link('DEX share', '/dexes'), self::link('Volume check', '/volume')), array('Is the volume real?'));
    }

    private static function volume()
    {
        $d = Tools::volumeCheck('suspect');
        $names = array();
        foreach (array_slice($d['pools'], 0, 3) as $p) {
            $names[] = $p['pool'] . ' (' . fmt_usd($p['volume_24h_usd']) . ' from ' . fmt_int($p['unique_wallets']) . ' wallets)';
        }
        $txt = 'Of ' . fmt_usd($d['token_pool_volume_usd']) . ' traded in the busiest Solana token pools, **' . fmt_pct($d['share_no_signal']) . '** shows no wash signal and **' . fmt_pct($d['share_likely_wash']) . '** looks like wash trading.'
            . ($names ? ' Biggest suspects: ' . implode('; ', $names) . '.' : '') . ' Signals, not proof.';
        return self::reply($txt, array(self::link('Volume check', '/volume')));
    }

    private static function supply()
    {
        $d = Tools::supplyOverhang();
        $t = $d['most_to_come'][0];
        $txt = 'The ' . fmt_int($d['tokens']) . ' Solana tokens tracked are worth ' . fmt_usd($d['market_cap_usd']) . ' today and ' . fmt_usd($d['fully_diluted_usd']) . ' fully diluted, so **' . fmt_usd($d['not_circulating_usd']) . '** is not circulating yet. Biggest overhang: ' . $t['symbol'] . ', ' . fmt_usd($t['not_circulating_usd']) . ' to come with ' . fmt_pct($t['circulating_share']) . ' of its supply out.';
        return self::reply($txt, array(self::link('Supply overhang', '/supply')));
    }

    private static function nfts()
    {
        $d = Tools::nftMarket();
        $top = isset($d['largest'][0]) ? $d['largest'][0] : null;
        $txt = 'The top 100 Solana NFT collections are worth **' . fmt_usd($d['top_100_market_cap_usd']) . '** (' . fmt_int($d['top_100_market_cap_sol']) . ' SOL). ' . fmt_int($d['sales_24h']) . ' sales moved ' . fmt_usd($d['volume_24h_usd']) . ' in the last day.'
            . ($top ? ' Largest: ' . $top['name'] . ', floor ' . $top['floor_sol'] . ' SOL.' : '');
        return self::reply($txt, array(self::link('NFT pulse', '/nfts')));
    }

    private static function liquidity($lp)
    {
        $l = Tools::liquidity(Stats::board(), $lp ? $lp : 0);
        if (!$l) {
            return self::summary();
        }
        $name = $lp ? Launchpads::name($lp) . ' tokens' : 'launchpad tokens';
        $txt = 'Real liquidity means still trading with at least $1,000 in its pools. Of all ' . $name . ' in the census, **' . fmt_pct($l['day3']) . '** had that three days after launch. Day 7: ' . (is_string($l['day7']) ? $l['day7'] : fmt_pct($l['day7'])) . '. Day 30: ' . (is_string($l['day30']) ? $l['day30'] : fmt_pct($l['day30'])) . '. Re-checks fill these in as tokens get older.';
        return self::reply($txt, array(self::link('League table', '/launchpads')));
    }

    private static function ranking()
    {
        $s = Tools::survivalSummary('week');
        $rows = array();
        foreach ($s['launchpads'] as $r) {
            if ($r['launches'] >= 200 && $r['half_life_seconds'] !== null && empty($r['note'])) {
                $rows[] = $r;
            }
        }
        usort($rows, function ($a, $b) {
            return $b['half_life_seconds'] < $a['half_life_seconds'] ? -1 : 1;
        });
        if (!$rows) {
            return self::summary();
        }
        $lines = array();
        foreach ($rows as $i => $r) {
            $lines[] = ($i + 1) . '. **' . $r['launchpad'] . '**: half-life ' . $r['half_life'] . ', ' . fmt_pct($r['trading_after_1h']) . ' still trading after 1 h (' . fmt_int($r['launches']) . ' launches)';
        }
        $txt = 'Launchpads by half-life, ' . $s['range']['label'] . ":\n" . implode("\n", $lines) . "\nLaunchpads with fewer than 200 launches or heavy batch trades are left out.";
        return self::reply($txt, array(self::link('League table', '/launchpads')));
    }

    private static function launchpad($id)
    {
        $s = Tools::launchpadStats(Launchpads::get($id)['slug'], 'all');
        $f = $s['figures'];
        $txt = '**' . $s['launchpad'] . '**, ' . fmt_int($f['launches']) . ' launches measured: half-life ' . ($f['half_life'] ?: 'over 3 days') . ', ' . fmt_pct($f['trading_after_1h']) . ' still trading after 1 hour, ' . fmt_pct($f['trading_after_24h']) . ' after 24 hours, ' . fmt_pct($f['graduated']) . ' graduated.';
        if ($s['best_launch_hour']) {
            $txt .= ' Best launch hour: ' . sprintf('%02d:00', $s['best_launch_hour']['hour_utc']) . ' UTC.';
        }
        if (!empty($s['batch_trades'])) {
            $txt .= ' Note: ' . fmt_pct($s['batch_trades']['share_of_tokens']) . ' of its tokens ended in batch trades, so lifespans are upper bounds.';
        }
        if (!empty($s['graduation_note'])) {
            $txt .= ' ' . $s['graduation_note'];
        }
        return self::reply($txt, array(self::link($s['launchpad'] . ' page', '/launchpad/' . $s['slug'])));
    }

    private static function summary()
    {
        $s = Tools::survivalSummary('day');
        $a = $s['all_launchpads'];
        $txt = 'For ' . $s['range']['label'] . ' launches: ' . fmt_int($a['launches']) . ' tokens, **half-life ' . ($a['half_life'] ?: 'over 3 days') . '**. ' . fmt_pct(1 - $a['trading_after_1m']) . ' never traded again after minute one, ' . fmt_pct($a['trading_after_24h']) . ' were still trading after 24 hours, and ' . fmt_pct($a['doing_1k_daily_volume'], 2) . ' still did $1,000 a day three days later.';
        return self::reply($txt, array(self::link('Survival board', '/survival')));
    }

    private static function hours()
    {
        $b = Stats::board();
        $hrs = array();
        foreach ($b['ranges']['week']['hours'] as $h => $v) {
            if ($v['n'] >= 300) {
                $hrs[$h] = $v['l1h'] / $v['n'];
            }
        }
        if (count($hrs) < 6) {
            return self::reply('Not enough launches yet to compare hours.');
        }
        arsort($hrs);
        $best = key($hrs);
        end($hrs);
        $worst = key($hrs);
        return self::reply('Over the last 7 days, tokens launched at **' . sprintf('%02d:00', $best) . ' UTC** were the most likely to still trade an hour later (' . fmt_pct($hrs[$best]) . '), and ' . sprintf('%02d:00', $worst) . ' UTC the least (' . fmt_pct($hrs[$worst]) . '). Each launchpad page has its own hour heatmap.', array(self::link('Launchpad pages', '/launchpads')));
    }

    private static function themes()
    {
        $b = Stats::board();
        $th = array();
        foreach ($b['ranges']['week']['theme'] as $id => $s) {
            if ($id > 0 && $s['n'] >= 150 && $s['s1h'] !== null) {
                $th[$id] = $s;
            }
        }
        if (!$th) {
            return self::reply('Not enough tagged launches yet.', array(self::link('Themes', '/themes')));
        }
        uasort($th, function ($x, $y) {
            return $y['s1h'] < $x['s1h'] ? -1 : 1;
        });
        $lines = array();
        foreach (array_slice($th, 0, 5, true) as $id => $s) {
            $lines[] = '- **' . Themes::name($id) . '**: ' . fmt_pct($s['s1h']) . ' still trading after 1 h (' . fmt_int($s['n']) . ' launches)';
        }
        return self::reply("Themes most likely to survive their first hour, last 7 days:\n" . implode("\n", $lines) . "\nThemes come from keywords in token names.", array(self::link('All themes', '/themes')));
    }

    private static function graduation()
    {
        $s = Tools::survivalSummary('week');
        $g = Odds::graduates();
        $txt = fmt_pct($s['all_launchpads']['graduated']) . ' of launches in the last 7 days graduated (Meteora DBC included, where most pools migrate within seconds).';
        if ($g) {
            $txt .= ' Of ' . fmt_int($g['n']) . ' graduates in the census, ' . fmt_pct($g['alive_rate']) . ' still traded three days after launch.';
        }
        return self::reply($txt, array(self::link('Tokens graduating now', '/live')));
    }

    public static function suggestions($q)
    {
        $all = array('How long do Pump.fun tokens last?', 'Which launchpad lasts longest?', 'Odds for a 10 min old Pump.fun token', "What happened today?", 'What is launching right now?', 'What is a half-life?', 'Best hour to launch?', 'How do I use the API?');
        $q = strtolower($q);
        $out = array();
        foreach ($all as $s) {
            if (strtolower($s) !== $q) {
                $out[] = $s;
            }
        }
        shuffle($out);
        return array_slice($out, 0, 3);
    }
}
