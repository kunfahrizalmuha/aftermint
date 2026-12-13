<?php
/** @var array $meta */
/** @var string $content */
$nav = View::nav();
$cur = $meta['path'];
$isCurrent = function ($href) use ($cur) {
    if ($href === '/') {
        return $cur === '/';
    }
    return strpos($cur, $href) === 0 || ($href === '/launchpads' && strpos($cur, '/launchpad/') === 0);
};
?><!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($meta['title']) ?></title>
<meta name="description" content="<?= e($meta['description']) ?>">
<link rel="canonical" href="<?= e($meta['canonical']) ?>">
<?php if ($meta['noindex']): ?><meta name="robots" content="noindex, follow">
<?php endif; ?>
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#fafbfd" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#121519" media="(prefers-color-scheme: dark)">
<meta property="og:site_name" content="Aftermint">
<meta property="og:type" content="<?= e($meta['og_type']) ?>">
<meta property="og:title" content="<?= e($meta['title']) ?>">
<meta property="og:description" content="<?= e($meta['description']) ?>">
<meta property="og:url" content="<?= e($meta['canonical']) ?>">
<meta property="og:image" content="<?= e($meta['og_image']) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Aftermint survival curve of Solana launchpad tokens">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($meta['title']) ?>">
<meta name="twitter:description" content="<?= e($meta['description']) ?>">
<meta name="twitter:image" content="<?= e($meta['og_image']) ?>">
<link rel="icon" href="<?= e(am_url('/assets/img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="icon" href="<?= e(am_url('/assets/img/favicon-32.png')) ?>" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="<?= e(am_url('/assets/img/apple-touch-icon.png')) ?>">
<link rel="manifest" href="<?= e(am_url('/site.webmanifest')) ?>">
<link rel="preload" href="<?= e(am_url('/assets/fonts/red-hat-text.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(am_url('/assets/fonts/red-hat-display.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(am_asset('css/app.css')) ?>">
<script>(function(){try{var t=localStorage.getItem('am-theme');if(t!=='light'&&t!=='dark'){t=window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}document.documentElement.setAttribute('data-theme',t)}catch(e){}})();</script>
<meta name="am-base" content="<?= e(am_base()) ?>">
<?php if (am_env('AM_SCHEDULER')): ?><meta name="am-scheduler" content="1">
<?php endif; ?>
<?php if ($meta['jsonld']): ?>
<script type="application/ld+json"><?= json_encode($meta['jsonld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>
</head>
<body data-page="<?= e($meta['page']) ?>">
<div id="progress" aria-hidden="true"><span></span></div>
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
  <div class="container header-row">
    <a class="brand" href="<?= e(am_url('/')) ?>" aria-label="Aftermint home"><?= Display::logo() ?><span>Aftermint</span></a>
    <nav class="nav" aria-label="Main">
      <?php $groups = View::navGroups(); $order = array('/how-it-works', 'g:Analytics', 'g:Data', 'g:Media', '/live'); ?>
      <?php foreach ($order as $slot): ?>
        <?php if (strpos($slot, 'g:') === 0): $glabel = substr($slot, 2); $gitems = $groups[$glabel]; $cols = isset($gitems['_cols']) ? $gitems['_cols'] : array('' => $gitems); $gcur = false; foreach ($cols as $cl => $ci) { foreach ($ci as $gh => $gi) { if ($isCurrent($gh)) { $gcur = true; } } } ?>
          <details class="nav-drop<?= isset($gitems['_cols']) ? ' nav-drop-mega nav-drop-xl' : '' ?>" data-nav-drop>
            <summary class="<?= $gcur ? 'is-current' : '' ?>"><?= e($glabel) ?><?php if ($glabel === 'Media'): ?><span class="nav-new">New</span><?php endif; ?></summary>
            <div class="nav-drop-panel">
              <?php foreach ($cols as $cl => $ci): ?>
                <div class="nav-col"><?php if ($cl !== ''): ?><p class="nav-col-h"><?= e($cl) ?></p><?php endif; ?>
                <?php foreach ($ci as $gh => $gi): ?>
                  <a href="<?= e(am_url($gh)) ?>"<?= $isCurrent($gh) ? ' aria-current="page"' : '' ?>><span class="h-ic tone-blue" aria-hidden="true"><?= Display::icon($gi[2]) ?></span><span><b><?= e($gi[0]) ?></b><small><?= e($gi[1]) ?></small></span></a>
                <?php endforeach; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </details>
        <?php else: $item = $nav[$slot]; ?>
          <a href="<?= e(am_url($slot)) ?>"<?= $isCurrent($slot) ? ' aria-current="page"' : '' ?>><?php if ($slot === '/live'): ?><span class="dot-live dot-pulse" aria-hidden="true"></span><?php endif; ?><?= e($item[0]) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="header-tools">
      <form class="search-form header-search" action="<?= e(am_url('/check')) ?>" method="get" role="search">
        <label class="sr-only" for="hq">Search Aftermint, or paste a Solana token or wallet address</label>
        <input class="input" id="hq" name="q" type="search" inputmode="search" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Search, or paste an address" required maxlength="60" data-qs aria-keyshortcuts="Control+K Meta+K">
        <button class="btn btn-sm" type="submit"><span class="spin" aria-hidden="true"></span>Check</button>
      </form>
      <button class="icon-btn wallet-btn" type="button" data-wallet-open aria-haspopup="dialog" aria-expanded="false" aria-controls="wallet-pop" aria-label="Connect a Solana wallet"><?= Display::icon('wallet') ?><span class="wallet-label" data-wallet-label>Connect</span><span class="wallet-short" aria-hidden="true">Wallet</span></button>
      <div class="wallet-pop" id="wallet-pop" role="dialog" aria-label="Solana wallet" hidden></div>
      <button class="icon-btn theme-head" type="button" data-theme-toggle aria-label="Switch between light and dark mode">
        <span class="theme-icon-light"><?= Display::icon('moon') ?></span><span class="theme-icon-dark"><?= Display::icon('sun') ?></span>
      </button>
      <button class="icon-btn menu-btn" type="button" aria-controls="menu" aria-expanded="false" data-menu-open><?= Display::icon('menu') ?><span>Menu</span></button>
    </div>
  </div>
</header>

<div class="menu-sheet" id="menu" hidden role="dialog" aria-modal="true" aria-label="Site menu">
  <div class="container header-row">
    <a class="brand" href="<?= e(am_url('/')) ?>"><?= Display::logo() ?><span>Aftermint</span></a>
    <div class="header-tools"><button class="icon-btn" type="button" data-menu-close><?= Display::icon('close') ?><span>Close</span></button></div>
  </div>
  <div class="menu-search">
    <form class="search-form search-stack" action="<?= e(am_url('/check')) ?>" method="get" role="search">
      <label class="label" for="mq">Check a coin or a wallet</label>
      <div class="search-row">
        <input class="input" id="mq" name="q" type="search" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Coin name or address" required maxlength="60" data-qs>
        <button class="btn" type="submit"><span class="spin" aria-hidden="true"></span>Check</button>
      </div>
    </form>
  </div>
  <nav class="menu-links" aria-label="Main">
    <p class="menu-group">Start here</p>
    <?php foreach (array(
        '/how-it-works' => array('How it works', 'What Aftermint does, in plain words'),
        '/token' => array('Check a coin', 'Is it still traded, and how risky is it?'),
        '/live' => array('New coins right now', 'Coins launched in the last minutes'),
        '/survival' => array('How long new coins last', 'The chart behind every answer'),
        '/reclaim' => array('Get SOL back from dead coins', 'Close empty accounts in your wallet'),
    ) as $href => $item): ?>
      <a href="<?= e(am_url($href)) ?>"<?= $isCurrent($href) ? ' aria-current="page"' : '' ?>><?= e($item[0]) ?><span><?= e($item[1]) ?></span></a>
    <?php endforeach; ?>
    <p class="menu-group">All pages</p>
    <?php foreach (View::navGroups() as $glabel => $gitems): $cols = isset($gitems['_cols']) ? $gitems['_cols'] : array($glabel => $gitems); ?>
      <?php foreach ($cols as $cl => $ci): $open = false; foreach ($ci as $gh => $gi) { if ($isCurrent($gh)) { $open = true; } } ?>
        <details class="menu-fold"<?= $open ? ' open' : '' ?>>
          <summary><?= e($cl === $glabel ? $glabel : $glabel . ': ' . $cl) ?><span><?= count($ci) ?> pages</span></summary>
          <?php foreach ($ci as $gh => $gi): ?>
            <a href="<?= e(am_url($gh)) ?>"<?= $isCurrent($gh) ? ' aria-current="page"' : '' ?>><?= e($gi[0]) ?><span><?= e($gi[1]) ?></span></a>
          <?php endforeach; ?>
        </details>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="menu-foot">
    <button class="btn btn-ghost" type="button" data-theme-toggle><span class="theme-icon-light"><?= Display::icon('moon') ?></span><span class="theme-icon-dark"><?= Display::icon('sun') ?></span><span class="theme-icon-light">Dark mode</span><span class="theme-icon-dark">Light mode</span></button>
  </div>
</div>

<?php
// "In plain words" at the top of every page: inside the page head, or right under the title when there is no head.
$plainBox = Plain::box($meta['path']);
if ($plainBox !== '') {
    if (($cut = strpos($content, '</header>')) !== false) {
        $content = substr_replace($content, $plainBox, $cut, 0);
    } elseif (($cut = strpos($content, '</h1>')) !== false) {
        $content = substr_replace($content, $plainBox, $cut + 5, 0);
    }
}
?>
<main id="main" tabindex="-1">
<?= $content ?>
</main>
<?php $tgLink = $meta['path'] !== '/alerts' ? Bot::deepLink($meta['path']) : null; if ($tgLink): ?>
<div class="tg-band"><div class="container"><a href="<?= e($tgLink) ?>" target="_blank" rel="noopener"><?= Display::icon('send') ?><span>This page works in Telegram too: open it in <b>@<?= e(Alerts::botName()) ?></b></span></a></div></div>
<?php endif; ?>

<footer class="site-footer">
  <div class="container footer-grid">
    <div style="display:grid;gap:10px;max-width:52ch">
      <a class="brand" href="<?= e(am_url('/')) ?>"><?= Display::logo() ?><span>Aftermint</span></a>
      <p>What happens to Solana tokens after launch: a census of every launchpad token, sector rotation, treasury companies and a daily recap. Built for the Long Tail hackathon.</p>
      <p><?= Display::attribution() ?>. Solana onchain data via the Coingecko onchain API and Solana JSON-RPC. Not financial advice.</p>
    </div>
    <nav class="foot-key" aria-label="Most used">
      <a href="<?= e(am_url('/how-it-works')) ?>">How it works</a>
      <a href="<?= e(am_url('/token')) ?>">Check a coin</a>
      <a href="<?= e(am_url('/live')) ?>">New coins right now</a>
      <a href="<?= e(am_url('/survival')) ?>">How long coins last</a>
      <a href="<?= e(am_url('/reclaim')) ?>">Get SOL back</a>
      <a href="<?= e(am_url('/glossary')) ?>">Crypto words explained</a>
      <a href="<?= e(am_url('/alerts')) ?>">Telegram bot</a>
      <a href="<?= e(am_url('/docs')) ?>">Free data and API</a>
    </nav>
    <details class="foot-all" data-foot-all>
      <summary>All pages</summary>
      <div class="foot-cols">
        <nav aria-label="Reports">
          <a href="<?= e(am_url('/survival')) ?>">Survival board</a>
          <a href="<?= e(am_url('/launchpads')) ?>">Launchpads</a>
          <a href="<?= e(am_url('/daily')) ?>">Daily note</a>
          <a href="<?= e(am_url('/themes')) ?>">Themes</a>
        </nav>
        <nav aria-label="Markets">
          <a href="<?= e(am_url('/sectors')) ?>">Sector rotation</a>
          <a href="<?= e(am_url('/season')) ?>">Season index</a>
          <a href="<?= e(am_url('/dexes')) ?>">DEX share</a>
          <a href="<?= e(am_url('/volume')) ?>">Volume check</a>
          <a href="<?= e(am_url('/supply')) ?>">Supply overhang</a>
          <a href="<?= e(am_url('/nfts')) ?>">NFT pulse</a>
          <a href="<?= e(am_url('/treasuries')) ?>">Treasury companies</a>
          <a href="<?= e(am_url('/treasury-league')) ?>">Treasury league</a>
          <a href="<?= e(am_url('/narratives')) ?>">Narratives map</a>
          <a href="<?= e(am_url('/mood')) ?>">Market mood</a>
          <a href="<?= e(am_url('/recap')) ?>">Daily recap</a>
        </nav>
        <nav aria-label="Research and reading">
          <a href="<?= e(am_url('/weekly')) ?>">Weekly report</a>
          <a href="<?= e(am_url('/stories')) ?>">Data stories</a>
          <a href="<?= e(am_url('/screener')) ?>">Screener</a>
          <a href="<?= e(am_url('/compare')) ?>">Compare</a>
          <a href="<?= e(am_url('/heatmap')) ?>">Heatmap</a>
          <a href="<?= e(am_url('/risk')) ?>">Risk and beta</a>
          <a href="<?= e(am_url('/correlations')) ?>">Correlation matrix</a>
          <a href="<?= e(am_url('/sector/defi')) ?>">Sector deep dives</a>
          <a href="<?= e(am_url('/drawdowns')) ?>">Road to ATH</a>
          <a href="<?= e(am_url('/holder-growth')) ?>">Holder growth</a>
          <a href="<?= e(am_url('/watchlist')) ?>">Watchlist</a>
          <a href="<?= e(am_url('/feed.xml')) ?>">RSS feed</a>
        </nav>
        <nav aria-label="Onchain and trading">
          <a href="<?= e(am_url('/stablecoins')) ?>">Stablecoins</a>
          <a href="<?= e(am_url('/rwa')) ?>">Real-world assets</a>
          <a href="<?= e(am_url('/chains')) ?>">Solana vs other chains</a>
          <a href="<?= e(am_url('/staking')) ?>">Liquid staking</a>
          <a href="<?= e(am_url('/holders')) ?>">Holder concentration</a>
          <a href="<?= e(am_url('/perps')) ?>">Perps and funding</a>
          <a href="<?= e(am_url('/sol-markets')) ?>">Where SOL trades</a>
          <a href="<?= e(am_url('/dominance')) ?>">SOL vs the market</a>
          <a href="<?= e(am_url('/today')) ?>">What moved SOL today</a>
          <a href="<?= e(am_url('/trending')) ?>">Trending</a>
          <a href="<?= e(am_url('/listings')) ?>">New listings</a>
        </nav>
        <nav aria-label="Data and media">
          <a href="<?= e(am_url('/tour')) ?>">Guided tour</a>
          <a href="<?= e(am_url('/threads')) ?>">Thread studio</a>
          <a href="<?= e(am_url('/reclaim')) ?>">Reclaim SOL</a>
          <a href="<?= e(am_url('/why')) ?>">Why it moved</a>
          <a href="<?= e(am_url('/changes')) ?>">What changed today</a>
          <a href="<?= e(am_url('/alerts')) ?>">Telegram alerts</a>
          <a href="<?= e(am_url('/datasets')) ?>">Data catalog</a>
          <a href="<?= e(am_url('/token')) ?>">Token check</a>
          <a href="<?= e(am_url('/wallet')) ?>">Wallet check</a>
          <a href="<?= e(am_url('/embed')) ?>">Embed widgets</a>
          <a href="<?= e(am_url('/methodology')) ?>">Methodology and data</a>
          <a href="<?= e(am_url('/glossary')) ?>">Glossary</a>
          <a href="<?= e(am_url('/tv')) ?>">TV mode</a>
          <a href="<?= e(am_url('/brand')) ?>">Brand kit</a>
        </nav>
      </div>
    </details>
  </div>
</footer>

<div class="toast-wrap" id="toasts" aria-live="polite"></div>

<div class="ask" id="ask">
  <button class="ask-fab" type="button" aria-expanded="false" aria-controls="ask-panel" data-ask-open><?= Display::icon('chat') ?><span>Ask</span></button>
  <section class="ask-panel" id="ask-panel" role="dialog" aria-modal="false" aria-labelledby="ask-title" hidden>
    <header class="ask-head">
      <span class="ask-avatar" aria-hidden="true"><?= Display::logo() ?></span>
      <div class="ask-head-t"><h2 id="ask-title">Ask Aftermint</h2><p>Answers from the census and live Coingecko data</p></div>
      <button class="icon-btn" type="button" data-ask-reset aria-label="Start a new chat" title="New chat"><?= Display::icon('refresh') ?></button>
      <button class="icon-btn" type="button" data-ask-close aria-label="Close chat"><?= Display::icon('close') ?></button>
    </header>
    <ol class="ask-log" aria-live="polite" aria-relevant="additions"></ol>
    <div class="ask-suggest" aria-label="Suggested questions"></div>
    <form class="ask-form" autocomplete="off">
      <label class="sr-only" for="ask-input">Your question</label>
      <textarea id="ask-input" rows="1" maxlength="1200" placeholder="Ask about a launchpad, a token or today" enterkeyhint="send"></textarea>
      <button class="btn ask-send" type="submit" aria-label="Send question"><span class="spin" aria-hidden="true"></span><?= Display::icon('send') ?></button>
    </form>
    <p class="ask-foot">Census base rates, not advice. Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a>.</p>
  </section>
</div>
<script src="<?= e(am_asset('js/app.js')) ?>" defer></script>
</body>
</html>
