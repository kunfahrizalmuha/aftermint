<?php

class Router
{
    public static function dispatch($path)
    {
        $seg = $path === '/' ? array() : explode('/', trim($path, '/'));
        $first = isset($seg[0]) ? $seg[0] : '';

        switch ($first) {
            case '':
                return Pages::hub();
            case 'survival':
                return Pages::home();
            case 'launchpads':
                return Pages::launchpads();
            case 'launchpad':
                return isset($seg[1]) ? Pages::launchpad($seg[1]) : self::redirect('/launchpads');
            case 'daily':
                return Pages::daily(isset($seg[1]) ? $seg[1] : null);
            case 'themes':
                return Pages::themes();
            case 'token':
                if (isset($seg[1])) {
                    return Pages::token($seg[1]);
                }
                if (!empty($_GET['address'])) {
                    return self::redirect('/token/' . rawurlencode(trim($_GET['address'])));
                }
                return Pages::tokenIndex();
            case 'wallet':
                if (isset($seg[1])) {
                    return Pages::wallet($seg[1]);
                }
                if (!empty($_GET['address'])) {
                    return self::redirect('/wallet/' . rawurlencode(trim($_GET['address'])));
                }
                return Pages::walletIndex();
            case 'check':
                return Pages::check(isset($_GET['q']) ? trim($_GET['q']) : '');
            case 'embed':
                return Pages::embed();
            case 'methodology':
                return Pages::methodology();
            case 'widget':
                return Pages::widget(isset($seg[1]) ? $seg[1] : '', isset($seg[2]) ? $seg[2] : '');
            case 'api':
                return Api::dispatch(array_slice($seg, 1));
            case 'mcp':
                return Mcp::handle();
            case 'docs':
                return Pages::docs();
            case 'live':
                return Pages::live();
            case 'sectors':
                return Pages::sectors();
            case 'treasuries':
                return Pages::treasuries();
            case 'recap':
                return Pages::recap();
            case 'season':
                return Pages::season();
            case 'weekly':
                return Pages::weekly();
            case 'weekly.md':
                header('Content-Type: text/markdown; charset=utf-8');
                header('Access-Control-Allow-Origin: *');
                echo Weekly::markdown(Weekly::data());
                return null;
            case 'feed.xml':
                header('Content-Type: application/rss+xml; charset=utf-8');
                header('Cache-Control: public, max-age=900');
                echo Weekly::rss();
                return null;
            case 'stories':
                return Pages::stories();
            case 'story':
                return isset($seg[1]) ? Pages::story($seg[1]) : self::redirect('/stories');
            case 'heatmap':
                return Pages::heatmap();
            case 'screener':
                return Pages::screener();
            case 'compare':
                return Pages::compare();
            case 'risk':
                return Pages::risk();
            case 'drawdowns':
                return Pages::drawdowns();
            case 'holder-growth':
                return Pages::holderGrowth();
            case 'watchlist':
                return Pages::watchlist();
            case 'stablecoins':
                return Pages::stablecoins();
            case 'staking':
                return Pages::staking();
            case 'perps':
                return Pages::perps();
            case 'sol-markets':
                return Pages::solMarkets();
            case 'dominance':
                return Pages::dominance();
            case 'trending':
                return Pages::trending();
            case 'listings':
                return Pages::listings();
            case 'holders':
                return Pages::holders();
            case 'rwa':
                return Pages::rwa();
            case 'chains':
                return Pages::chains();
            case 'narratives':
                return Pages::narratives();
            case 'mood':
                return Pages::mood();
            case 'today':
                return Pages::today();
            case 'correlations':
                return Pages::correlations();
            case 'treasury-league':
                return Pages::treasuryLeague();
            case 'glossary':
                return Pages::glossary();
            case 'tv':
                return Pages::tv();
            case 'sector':
                return isset($seg[1]) ? Pages::sector($seg[1]) : self::redirect('/sectors');
            case 'report':
                return isset($seg[1]) ? Pages::report(strtolower($seg[1])) : self::redirect('/screener');
            case 'coin':
                return isset($seg[1]) ? Pages::coin(strtolower($seg[1])) : self::redirect('/sectors');
            case 'nft':
                return isset($seg[1]) ? Pages::nft(strtolower($seg[1])) : self::redirect('/nfts');
            case 'supply':
                return Pages::supply();
            case 'dexes':
                return Pages::dexes();
            case 'volume':
                return Pages::volume();
            case 'nfts':
                return Pages::nfts();
            case 'openapi.json':
                header('Content-Type: application/json; charset=utf-8');
                header('Access-Control-Allow-Origin: *');
                echo json_encode(OpenApi::spec(), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                return null;
            case 'site.webmanifest':
                header('Content-Type: application/manifest+json; charset=utf-8');
                header('Cache-Control: public, max-age=86400');
                echo json_encode(array(
                    'name' => 'Aftermint', 'short_name' => 'Aftermint',
                    'description' => 'What happens to Solana tokens after launch: survival, graduation and real liquidity for every launchpad token, built on Coingecko data.',
                    'start_url' => am_url('/'), 'scope' => am_url('/'), 'display' => 'standalone',
                    'background_color' => '#f9fafc', 'theme_color' => '#171d26',
                    'icons' => array(
                        array('src' => am_url('/assets/img/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'),
                        array('src' => am_url('/assets/img/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'),
                        array('src' => am_url('/assets/img/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'),
                    ),
                ), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                return null;
            case 'brand':
                return Pages::brand();
            case 'threads':
                return Pages::threads();
            case 'reclaim':
                return Pages::reclaim();
            case 'why':
                return Pages::why();
            case 'changes':
                return Pages::changes();
            case 'survivors':
                return Pages::survivors();
            case 'alerts':
                return Pages::alerts();
            case 'tour':
                return Pages::tour();
            case 'how-it-works':
                return Pages::howItWorks();
            case 'blink':
                // The Blink page: /blink?action=/api/actions/reclaim (or a token Action) renders the card and runs it.
                if (!isset($seg[1])) {
                    Pages::blink();
                    return;
                }
                // Blink card images: /blink/token/{mint}.svg
                $file = isset($seg[2]) ? preg_replace('/\.svg$/', '', $seg[2]) : '';
                if (!isset($seg[1]) || $seg[1] !== 'token' || !am_is_solana_address($file)) {
                    return View::notFound('image');
                }
                header('Content-Type: image/svg+xml; charset=utf-8');
                header('Access-Control-Allow-Origin: *');
                header('Cache-Control: public, max-age=300');
                try {
                    echo Solana::tokenCardSvg($file);
                } catch (Throwable $ex) {
                    am_log('blink svg: ' . $ex->getMessage());
                    http_response_code(503);
                }
                return null;
            case 'actions.json':
                Solana::actionHeaders();
                if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
                    http_response_code(200);
                    return null;
                }
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: public, max-age=300');
                echo json_encode(Solana::actionsJson(), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                return null;
            case 'datasets':
                return Pages::data();
            case 'llms.txt':
                header('Content-Type: text/plain; charset=utf-8');
                echo Pages::llms();
                return null;
            case 'sitemap.xml':
                return Pages::sitemap();
            case 'favicon.ico':
                // Browsers and crawlers ask for /favicon.ico on pages without an icon tag (widgets, plain errors).
                header('Content-Type: image/png');
                header('Cache-Control: public, max-age=2592000');
                readfile(AM_ROOT . '/assets/img/favicon-32.png');
                return null;
            case 'robots.txt':
                header('Content-Type: text/plain; charset=utf-8');
                echo "User-agent: *\nAllow: /\nAllow: /api/verify\nAllow: /api/health\nAllow: /api/reclaim/preview\nAllow: /api/census.csv\nDisallow: /api/\nDisallow: /wallet/\nSitemap: " . am_abs('/sitemap.xml') . "\n";
                return null;
            default:
                return View::notFound();
        }
    }

    public static function redirect($to, $code = 302)
    {
        header('Location: ' . am_url($to), true, $code);
        exit;
    }
}
