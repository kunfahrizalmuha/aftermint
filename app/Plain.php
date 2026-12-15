<?php

/**
 * Plain words for people new to crypto. Every page gets the question it answers and how to read it, with no jargon
 * (or the jargon explained right there). The site shows it at the top of each page, the bot shows it on each page
 * screen, and /how-it-works explains the whole product the same way.
 */
class Plain
{
    /** [the question the page answers, what you will see and how to read it]. */
    public static function pages()
    {
        return array(
            '/live' => array('What is being launched right now?', 'A live list of brand-new Solana coins, minutes old. Next to each one: how often coins like it were still being traded an hour, a day and three days later. "Graduating" means a coin got enough buyers to move from its launch site to a normal trading pool; most never do.'),
            '/survival' => array('How long do new Solana coins last?', 'We follow every new coin from its first minute. The chart shows the share still being bought and sold after a minute, an hour, a day. "Half-life" simply means the time it takes for half of them to stop trading.'),
            '/launchpads' => array('Which coin-making sites have the coins that last longest?', 'A launchpad is a website, like Pump.fun, where anyone can create a coin in a minute. This page ranks them by how long their coins keep being traded.'),
            '/themes' => array('Do coins named after dogs, cats or AI last longer?', 'New coins grouped by the theme in their name, and how many of each were still traded an hour after launch.'),
            '/token' => array('Is this coin still alive, and how risky is it?', 'Paste a coin\'s address. You get: is anyone still trading it, how long coins like it usually last, who created it, and a risk score from 0 to 100 with every point explained.'),
            '/wallet' => array('What happened to the coins this wallet bought?', 'A wallet is a crypto account. Paste one to see how many of its coins stopped trading, what it made or lost, and how much SOL it can get back from dead coins.'),
            '/blink' => array('What is a Blink?', 'A Solana button that can live inside a post, a chat or a wallet. This page shows the Aftermint Blink the way those apps show it, and runs it with your own wallet.'),
            '/reclaim' => array('Can I get money back from dead coins?', 'Every coin you ever held keeps a small deposit (0.0008 to 0.002 SOL) locked in your wallet, even after the coin dies. This page finds those deposits and sends them back to you, ' . Solana::MAX_CLOSE . ' at a time, only with your approval.'),
            '/survivors' => array('Who holds the rare new coins that survived?', 'For the few new coins still traded three days after launch, the wallets that show up again and again among their biggest holders.'),
            '/changes' => array('What is different today compared with yesterday?', 'A short list of what changed most since yesterday, each with its numbers. Fixed rules decide what counts as a change, so nothing is picked by hand.'),
            '/why' => array('Why did these coins go up or down so much?', 'For the day\'s biggest moves, the reasons the data shows: the whole market moved, its group of coins moved, unusually heavy trading, big buyers or sellers, a new listing. No guessing.'),
            '/sectors' => array('Which kinds of Solana projects are growing?', 'Projects grouped by what they do (meme coins, finance apps, AI, games and more), and which groups are gaining or losing value against the others.'),
            '/season' => array('Are other coins doing better than SOL itself?', 'A score from 0 to 100: how many of the 50 biggest Solana coins beat SOL, the network\'s own coin. High means most coins are beating SOL; low means SOL is winning.'),
            '/today' => array('Why did the SOL price move today?', 'SOL\'s move split in two: the part the whole crypto market explains (it often follows Bitcoin) and the part that is SOL\'s own.'),
            '/mood' => array('Is the market feeling confident or scared?', 'One number from 0 (scared) to 100 (confident), built from four things anyone can check: the price trend, how many coins are up, today\'s moves and how much traders borrow.'),
            '/dominance' => array('How big is Solana compared with all of crypto?', 'SOL\'s share of the whole crypto market, and its price measured in Bitcoin and in Ether over the past year.'),
            '/narratives' => array('Which crypto trends are hot today?', 'Every crypto category Coingecko tracks (AI, games, real-world assets and more) and how each did in the last day.'),
            '/trending' => array('Does a coin keep rising after it trends?', 'Coins trending on Coingecko today, followed afterwards to see what their price did next.'),
            '/listings' => array('How do newly listed coins do?', 'Coins Coingecko just started listing, and how their price changed since their first day.'),
            '/dexes' => array('Where do people trade Solana coins?', 'A DEX is a trading site that runs on the blockchain itself, with no company in the middle. This shows which ones carry most of the trading.'),
            '/volume' => array('Is the trading on these coins real?', 'Some coins fake busy trading by buying and selling to themselves ("wash trading"). This flags the busy coins whose trading looks fake.'),
            '/stablecoins' => array('How many digital dollars live on Solana?', 'Stablecoins are coins meant to stay at $1, like USDC. This counts them and shows if any slipped below $1.'),
            '/rwa' => array('Are real things like bonds and stocks on Solana?', 'Real-world assets turned into tokens: US Treasury bills, stocks, gold. How much of each sits on Solana.'),
            '/staking' => array('Where do people put SOL to earn interest?', 'Staking means lending your SOL to help run the network, for a yield. Liquid staking also gives you a receipt coin you can still use. Which receipt coins are biggest and what they pay.'),
            '/holders' => array('Do a few wallets own most of these coins?', 'For the 40 biggest Solana coins, how much the 10 largest wallets hold. A high share means a few holders could move the price a lot.'),
            '/chains' => array('How does Solana compare with other blockchains?', 'Trading on Solana, Ethereum, Base and others, side by side.'),
            '/treasuries' => array('Which companies own SOL, and are they up or down?', 'Public companies that bought SOL as an investment: how much, what they paid on average, and whether they are making or losing money on it.'),
            '/treasury-league' => array('Bitcoin, Ether or SOL: whose company treasuries do best?', 'Companies grouped by the coin they hold, and how many of them are at a loss.'),
            '/perps' => array('Are traders betting with borrowed money?', 'Perpetual futures let traders bet on a price with borrowed money. Open interest is the total size of those bets; funding shows which side pays to keep its bet open.'),
            '/supply' => array('How many more coins can still hit the market?', 'Many coins have tokens that are not released yet. This shows the value still locked, which can push prices down when it is released.'),
            '/sol-markets' => array('Where is SOL itself bought and sold?', 'Which exchanges trade the most SOL, and how many orders wait close to the current price.'),
            '/nfts' => array('How are Solana NFT collections doing?', 'NFTs are one-of-a-kind digital items, like collectible art. The top Solana collections, their cheapest price ("floor") and recent sales.'),
            '/screener' => array('Can I filter all Solana coins myself?', 'One big table of every coin Aftermint tracks. Sort it, filter it, download it.'),
            '/compare' => array('How do these coins compare?', 'Pick up to four coins and see their prices and key numbers side by side, with what the differences mean.'),
            '/heatmap' => array('What does the whole market look like right now?', 'Every big Solana coin as a colored box: green went up, red went down, a bigger box is a bigger coin.'),
            '/risk' => array('Which coins swing harder than SOL?', '"Beta" measures it: 2 means a coin tends to move twice as much as SOL, 0.5 means half as much.'),
            '/correlations' => array('Which coins rise and fall together?', 'A grid of which pairs move at the same time. Useful so you do not own the same bet twice without knowing.'),
            '/sector/' => array('How is one kind of project doing?', 'A closer look at one group of coins (finance apps, memes, AI and more): its size, its week, and which members beat SOL.'),
            '/report/' => array('What should I know about this coin?', 'A one-page summary of a coin in plain sentences: size, rank, recent moves, who holds it and the risks.'),
            '/coin/' => array('What should I know about this coin?', 'Its price, size and recent moves, who holds it, the newest trades, and how it compares with SOL.'),
            '/drawdowns' => array('How far are coins from their best price ever?', 'How much each coin is below its all-time high, the highest price it ever reached.'),
            '/holder-growth' => array('Are people buying in or leaving?', 'For the 40 biggest coins: did the number of holders grow or shrink over 30 days, next to what the price did.'),
            '/watchlist' => array('Can I keep an eye on my coins?', 'Save coins to a list in this browser and see them update. Nothing is sent anywhere.'),
            '/datasets' => array('What data is behind this site, and can I use it?', 'Every dataset, where it comes from and how fresh it is. All free to download or query.'),
            '/docs' => array('How do developers get this data?', 'A free API: a web address a program can call to get the numbers as data. No key, no sign-up.'),
            '/methodology' => array('How exactly is every number made?', 'The step-by-step recipe behind every number on the site, so anyone can check it.'),
            '/glossary' => array('What do these crypto words mean?', 'Every term on the site explained in one or two plain sentences.'),
            '/tour' => array('What can I do here, in three minutes?', 'A guided walk through the most useful parts of Aftermint, one stop at a time.'),
            '/threads' => array('Can I post these findings on X?', 'Ready-to-post threads made of true statements, each with its number and source. Tap New thread for a different one.'),
            '/alerts' => array('Can I get this on my phone?', 'A free Telegram bot: check any coin, get a message when a coin you watch dies or jumps, and a short daily summary.'),
            '/recap' => array('What happened on Solana today, in one minute?', 'A 60-second video and a short summary of the day: SOL, the biggest moves, trading and new coins.'),
            '/daily' => array('What happened to the coins launched on a given day?', 'One short note per day: how many coins were launched and how long they lasted.'),
            '/weekly' => array('What happened this week?', 'A weekly report written from the data, ready to read or share.'),
            '/stories' => array('What are the big stories in this data?', 'Longer reads that each answer one question with charts.'),
            '/story/' => array('What is this story about?', 'One question answered with charts, each with its numbers and source.'),
            '/embed' => array('Can I show these charts on my own site?', 'Copy one line of code to show a live chart or card on a website or newsletter.'),
            '/tv' => array('Can I watch it on a big screen?', 'A full-screen view that cycles through the live numbers.'),
            '/brand' => array('Can I use the Aftermint logo?', 'Logos, colors and share images, free to use with a link back.'),
            '/launchpad/' => array('How long do this launchpad\'s coins last?', 'The coins made on one launchpad: how many, how long they kept trading, and how many grew big enough to move to a real market ("graduated").'),
            '/nft/' => array('How is this NFT collection doing?', 'Its cheapest price ("floor"), its value and its recent sales.'),
        );
    }

    /** The plain entry for a path: exact match first, then the section it belongs to (/token/<address> uses /token). */
    public static function forPath($path)
    {
        $p = self::pages();
        $path = rtrim((string) $path, '/');
        if ($path === '' || $path === '/how-it-works') {
            return null;
        }
        if (isset($p[$path])) {
            return $p[$path];
        }
        // A result page explains how to read the result, not how to start a search the visitor already made.
        if (strpos($path, '/token/') === 0) {
            return array('How do I read this?', '"Trading" means someone bought or sold this coin in the last 24 hours. The odds below come from thousands of coins of the same launchpad and age. The risk score goes from 0 (few warning signs) to 100 (many), and every point is explained under it.');
        }
        if (strpos($path, '/wallet/') === 0) {
            return array('How do I read this?', 'Every coin this wallet traded, and whether anyone still trades it. "Dead" means no trade in the last 24 hours. Profit and loss come from Coingecko\'s record of this wallet\'s trades.');
        }
        foreach (array('/token/' => '/token', '/wallet/' => '/wallet', '/daily/' => '/daily') as $pre => $key) {
            if (strpos($path, $pre) === 0) {
                return $p[$key];
            }
        }
        foreach ($p as $k => $v) {
            if (substr($k, -1) === '/' && strpos($path, $k) === 0) {
                return $v;
            }
        }
        return null;
    }

    /** The "In plain words" box that sits at the top of a page. */
    public static function box($path)
    {
        $x = self::forPath($path);
        if (!$x) {
            return '';
        }
        return '<aside class="plain" aria-label="In plain words"><p class="plain-q"><span class="plain-k">In plain words</span><b>' . e($x[0]) . '</b></p><p class="plain-a">' . e($x[1])
            . ' <a href="' . e(am_url('/how-it-works')) . '">New here? How Aftermint works</a></p></aside>';
    }

    /** This week's headline numbers for the plain explainers: coins a day, half-life in words, share alive at day 3. */
    public static function facts()
    {
        $b = Stats::board();
        $w = $b && empty($b['empty']) ? $b['ranges']['week'] : null;
        $all = $w ? $w['all'] : null;
        $at = function ($t) use ($all) {
            $s = null;
            foreach ($all ? (array) $all['curve'] : array() as $p) {
                if ($p[0] > $t) {
                    break;
                }
                $s = $p[1];
            }
            return $s;
        };
        $hl = $all ? $all['half_life'] : null;
        $n = $all ? (int) $all['n'] : null;
        return array(
            'n' => $n,
            'per_day' => $w && $n ? $n / max(1, round(($w['to'] - $w['from']) / 86400)) : null,
            'half_life' => $hl === null ? 'a few minutes' : ($hl < 3600 ? rtrim(rtrim(number_format($hl / 60, 1), '0'), '.') . ' minutes' : rtrim(rtrim(number_format($hl / 3600, 1), '0'), '.') . ' hours'),
            'day3' => $at(259200),
            'span' => $w ? gmdate('M j', $w['from']) . ' to ' . gmdate('M j', $w['to'] - 1) : 'last week',
        );
    }

    /** Ten words people meet first, explained without other jargon. */
    public static function words()
    {
        return array(
            array('Coin, token', 'A digital asset on a blockchain. On Solana anyone can create one in about a minute, for a few dollars.'),
            array('Solana and SOL', 'Solana is a blockchain: a public record of who owns what, kept by thousands of computers. SOL is its own coin.'),
            array('Launchpad', 'A website, like Pump.fun, where anyone can create a coin and people can start trading it at once.'),
            array('Still trading, dead', 'A coin is "still trading" if someone bought or sold it in the last 24 hours. If nobody did, Aftermint counts it as dead.'),
            array('Half-life', 'How long it takes for half of a group of new coins to stop trading. Short half-life, short lives.'),
            array('Graduated', 'A new coin starts on its launchpad. If enough people buy it, it "graduates" and moves to a real trading market.'),
            array('Liquidity', 'The money waiting in a coin\'s trading pool. Little liquidity means even a small sale moves the price a lot.'),
            array('Market cap', 'A coin\'s price times the number of coins out there: what the whole coin is worth today.'),
            array('Wallet', 'A crypto account, shown as a long address. Anyone can look up an address; only its owner can move what is in it.'),
            array('Risk score', 'Aftermint\'s 0 to 100 checklist for one coin. Higher means more warning signs. A low score does not mean safe.'),
        );
    }
}
