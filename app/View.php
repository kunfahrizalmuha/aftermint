<?php

class View
{
    public static function nav()
    {
        return array(
            '/how-it-works' => array('How it works', 'Aftermint explained in plain words, no crypto knowledge needed'),
            '/live' => array('Live', 'New coins launching right now, with the odds they last'),
        );
    }

    /**
     * The site in three parts, after the track it was built for: Analytics (what is happening, measured), Data (the
     * numbers to take away: API, MCP, CSV, feeds) and Media (the numbers turned into posts, video and embeds).
     */
    public static function navGroups()
    {
        return array(
            'Analytics' => array('_cols' => array(
                'Launches' => array(
                    '/survival' => array('Survival board', 'Half-life and survival across Solana launchpads', 'pulse'),
                    '/launchpads' => array('Launchpads', 'League table and one page per launchpad', 'trophy'),
                    '/themes' => array('Launch themes', 'Which memecoin name themes live longest', 'tag'),
                    '/token' => array('Token check', 'Survival odds for any Solana token', 'search'),
                    '/wallet' => array('Wallet check', 'How many of your picks still trade', 'users'),
                    '/reclaim' => array('Reclaim SOL', 'Close empty token accounts, get the rent back', 'wallet'),
                    '/survivors' => array('Survivor holders', 'Wallets behind the launches that lasted', 'users'),
                ),
                'Market' => array(
                    '/changes' => array('What changed today', 'Notable moves against yesterday', 'calendar'),
                    '/why' => array('Why it moved', 'Reasons behind the biggest moves', 'bulb'),
                    '/sectors' => array('Sector rotation', 'Which Solana sectors are taking share', 'layers'),
                    '/season' => array('Season index', 'Are Solana tokens beating SOL?', 'fire'),
                    '/today' => array('What moved SOL today', 'How much was the market, how much SOL', 'pulse'),
                    '/mood' => array('Market mood', 'A 0 to 100 reading you can check', 'pulse'),
                    '/dominance' => array('SOL vs the market', 'Dominance, SOL/BTC and SOL/ETH', 'line'),
                    '/narratives' => array('Narratives map', 'Every crypto narrative, today', 'grid'),
                    '/trending' => array('Trending, then what?', 'Prices after a coin trends', 'fire'),
                    '/listings' => array('New listings', 'Fresh Coingecko listings on Solana', 'rocket'),
                ),
                'Onchain' => array(
                    '/dexes' => array('DEX share', 'Which DEXes carry the volume', 'bars'),
                    '/volume' => array('Volume check', 'Wash trading signals in busy pools', 'shield'),
                    '/stablecoins' => array('Stablecoins', 'Dollars living on Solana', 'coin'),
                    '/rwa' => array('Real-world assets', 'Tokenized stocks, treasuries, gold', 'coin'),
                    '/staking' => array('Liquid staking', 'jitoSOL, bnSOL, mSOL and yield', 'layers'),
                    '/holders' => array('Holder concentration', 'Who holds the biggest tokens', 'users'),
                    '/chains' => array('Solana vs other chains', 'DEX volume and base chain coins', 'bars'),
                ),
                'Money' => array(
                    '/treasuries' => array('Treasury companies', 'Who holds SOL, at what cost', 'shield'),
                    '/treasury-league' => array('Treasury league', 'SOL vs BTC vs ETH companies', 'trophy'),
                    '/perps' => array('Perps and funding', 'Leverage on SOL and Solana tokens', 'pulse'),
                    '/supply' => array('Supply overhang', 'Value not circulating yet', 'coin'),
                    '/sol-markets' => array('Where SOL trades', 'Exchanges, depth and DEX flow', 'bars'),
                    '/nfts' => array('NFT pulse', 'Top Solana collections and floors', 'grid'),
                ),
                'Research' => array(
                    '/screener' => array('Screener', 'Filter every Solana token, export CSV', 'search'),
                    '/compare' => array('Compare', 'Up to four tokens side by side', 'bars'),
                    '/heatmap' => array('Heatmap', 'The market at a glance, by sector', 'grid'),
                    '/risk' => array('Risk and beta', 'Who amplifies SOL, who goes alone', 'pulse'),
                    '/correlations' => array('Correlation matrix', 'Which tokens move together', 'grid'),
                    '/sector/defi' => array('Sector deep dives', 'Every token in one sector', 'layers'),
                    '/report/jupiter-exchange-solana' => array('Research notes', 'An automatic note on any token', 'book'),
                    '/drawdowns' => array('Road to ATH', 'How far each token is from its high', 'line'),
                    '/holder-growth' => array('Holder growth', 'Accumulation or exit', 'users'),
                    '/watchlist' => array('Watchlist', 'Your tokens, in this browser', 'trophy'),
                ),
            )),
            'Data' => array(
                '/datasets' => array('Data catalog', 'Every dataset: source, refresh, last update', 'layers'),
                '/docs' => array('JSON API', 'Free, no key, CORS open, with curl examples', 'terminal'),
                '/docs#mcp' => array('MCP server', 'Every number as a tool for AI agents', 'plug'),
                '/datasets#csv' => array('CSV downloads', 'Every census token, one file per day', 'download'),
                '/feed.xml' => array('RSS feed', 'Weekly report, recap and daily notes', 'share'),
                '/methodology' => array('Methodology', 'How every number is made', 'book'),
                '/glossary' => array('Glossary', 'Every term and short form, explained', 'book'),
            ),
            'Media' => array(
                '/tour' => array('Guided tour', 'Aftermint in three minutes', 'play'),
                '/threads' => array('Thread studio', 'A new X thread every refresh, all true', 'share'),
                '/alerts' => array('Telegram alerts', 'Watch tokens, get the day\'s changes', 'send'),
                '/recap' => array('Daily recap video', 'Solana today in 60 seconds', 'play'),
                '/daily' => array('Daily note', 'Every launch day, written up', 'calendar'),
                '/weekly' => array('Weekly report', 'The Solana week, ready for a newsletter', 'book'),
                '/stories' => array('Data stories', 'One question, chart by chart', 'book'),
                '/embed' => array('Embeds', 'Live charts and cards for your site', 'embed'),
                '/tv' => array('TV mode', 'A full-screen dashboard on a loop', 'play'),
                '/brand' => array('Brand kit', 'Logo, colors and the share card', 'download'),
            ),
        );
    }

    public static function render($view, $vars = array())
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        include AM_ROOT . '/app/views/' . $view . '.php';
        return ob_get_clean();
    }

    public static function page($view, $vars = array(), $meta = array())
    {
        $meta = array_merge(array(
            'title' => 'Aftermint: what happens to Solana tokens after launch',
            'description' => 'A daily census of every Solana launchpad token. Half-life, survival curves and graduation rates by launchpad, built on Coingecko onchain data.',
            'path' => null,
            'noindex' => false,
            'jsonld' => null,
            'page' => $view,
            'og_image' => am_abs('/assets/img/og.png'),
            'og_type' => 'website',
        ), $meta);
        if ($meta['path'] === null) {
            $uri = isset($_SERVER['REQUEST_URI']) ? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '/';
            $base = am_base();
            $p = ($base !== '' && strpos($uri, $base) === 0) ? substr($uri, strlen($base)) : $uri;
            $meta['path'] = $p === '' ? '/' : $p;
        }
        $meta['canonical'] = am_abs($meta['path']);
        $content = self::render($view, $vars);
        header('Content-Type: text/html; charset=utf-8');
        header('X-Frame-Options: SAMEORIGIN');
        include AM_ROOT . '/app/views/layout.php';
    }

    public static function widget($view, $vars = array(), $title = 'Aftermint widget')
    {
        $content = self::render($view, $vars);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: public, max-age=300');
        include AM_ROOT . '/app/views/widget_layout.php';
    }

    public static function notFound($what = 'page')
    {
        http_response_code(404);
        self::page('error', array('title' => 'Not found', 'message' => 'This ' . $what . ' does not exist. Check the address, or start from the survival board.'), array(
            'title' => 'Not found | Aftermint',
            'noindex' => true,
        ));
    }
}
