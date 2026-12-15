<?php
$has = $board && empty($board['empty']);
$wk = $has ? $board['ranges']['week'] : null;
$sol = $recap && !empty($recap['sol']) ? $recap['sol'] : ($sectors && !empty($sectors['sol']) ? array('price' => $sectors['sol']['price'], 'ch24' => $sectors['sol']['ch24']) : null);
$secHead = null;
$secTop = null;
if ($sectors) {
    $n = Sectors::note($sectors);
    $secHead = $n['headline'];
}
$s30 = $season && $season['windows'][30] ? $season['windows'][30] : null;
$topDex = $pools && !empty($pools['dexes']) ? $pools['dexes'][0] : null;
$washShare = null;
if ($pools) {
    $tv = $pools['verdicts']['organic']['vol'] + $pools['verdicts']['watch']['vol'] + $pools['verdicts']['suspect']['vol'];
    $washShare = $tv > 0 ? $pools['verdicts']['suspect']['vol'] / $tv : null;
}
$perHour = $early && !empty($early['windows']) ? $early['n'] / max(1, ($early['last_window'] - strtotime(gmdate('Y-m-d') . ' UTC')) / 3600) : null;
$tools = count(Tools::catalog());
$x = function ($k) {
    static $memo = array();
    if (!array_key_exists($k, $memo)) {
        $d = Cache::read($k . '_v1');
        $memo[$k] = $d ? $d['v'] : null;
    }
    return $memo[$k];
};
$y = function ($key) {
    $d = Cache::read($key);
    return $d ? $d['v'] : null;
};
$moodNow = null;
try {
    $moodNow = $sectors ? Explore::mood() : null;
} catch (Throwable $ex) {
    $moodNow = null;
}
$chainSol = null;
if ($y('chains_v1')) {
    foreach ($y('chains_v1')['chains'] as $c) {
        if ($c['net'] === 'solana') {
            $chainSol = $c;
        }
    }
}
$tlSol = null;
if ($y('tleague_v1')) {
    foreach ($y('tleague_v1')['assets'] as $a) {
        if ($a['id'] === 'solana') {
            $tlSol = $a;
        }
    }
}
$topCoin = null;
if ($sectors) {
    $rowsTmp = $sectors['rows'];
    usort($rowsTmp, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
    $topCoin = $rowsTmp ? $rowsTmp[0] : null;
}
$q = function ($v, $fallback) {
    return $v !== null && $v !== '' ? $v : $fallback;
};

$hubWhy = null;
$hubChg = null;
try {
    $wTmp = Why::data();
    $hubWhy = $wTmp && !empty($wTmp['movers']) ? $wTmp['movers'][0] : null;
    $cTmp = Changes::data();
    $hubChg = $cTmp && !empty($cTmp['items']) ? $cTmp['items'][0] : null;
} catch (Throwable $ex) {
    am_log('hub today: ' . $ex->getMessage());
}
$groups = array(
    array('Launches', 'Every token from launchpad to death or graduation', array(
        array('/survival', 'pulse', 'green', 'Survival board', 'How long new coins keep trading, for every launchpad and any day.', $wk ? 'Half stop within ' . fmt_hl($wk['all']) . ', last 7 days' : null),
        array('/live', 'fire', 'orange', 'Live board', 'Coins launching right now, with the odds that a coin like each one lasts.', $perHour ? fmt_int(round($perHour)) . ' launches an hour today' : null),
        array('/launchpads', 'trophy', 'purple', 'Launchpads', 'The sites where new coins are made, ranked by how long their coins last.', $liq ? fmt_pct($liq['day3']) . ' still had real money in them at day 3' : null),
        array('/themes', 'tag', 'blue', 'Launch themes', 'Do dog, cat or AI coins last longer? Every name theme, measured.', 'Every theme, every launchpad'),
        array('/token', 'search', 'blue', 'Token check', 'Is it still trading, how old is it, what are its odds of lasting a day?', 'Live holders and trades'),
        array('/wallet', 'users', 'green', 'Wallet check', 'How many of your picks are dead, and what they cost you.', 'Connect a wallet or paste one'),
        array('/reclaim', 'wallet', 'orange', 'Reclaim SOL', 'Get back the SOL locked in your empty token accounts. Your wallet signs, we never hold a key.', '0.0008 to 0.002 SOL per account'),
        array('/survivors', 'users', 'purple', 'Survivor holders', 'Wallets that keep turning up among the holders of the coins that lasted.', 'Exchange and program wallets left out'),
    )),
    array('Today', 'What moved and what changed, with the reasons', array(
        array('/changes', 'calendar', 'green', 'What changed today', 'What is different from yesterday, on every page of the site.', $hubChg ? $hubChg['title'] : null),
        array('/why', 'bulb', 'orange', 'Why it moved', 'The biggest Solana moves today, and the reasons the numbers show.', $hubWhy ? '$' . $hubWhy['symbol'] . ' ' . fmt_chg($hubWhy['ch24']) . ': ' . $hubWhy['summary_lc'] : null),
        array('/today', 'pulse', 'blue', 'What moved SOL today', 'How much of SOL\'s move today came from the whole market, and how much from SOL itself.', $y('today_v1') ? 'SOL ' . fmt_chg($y('today_v1')['sol'], 1) . ', of which SOL alone ' . fmt_chg($y('today_v1')['own'], 1) : null),
        array('/mood', 'pulse', 'orange', 'Market mood', 'One score from 0 (fear) to 100 (greed) for the Solana market, from five numbers you can check.', $moodNow ? 'Today: ' . $moodNow['score'] . ', ' . strtolower($moodNow['label']) : null),
        array('/season', 'fire', 'purple', 'Season index', 'Are other Solana coins doing better than SOL itself? Counted over the largest ones.', $s30 ? $s30['beat'] . ' of ' . $s30['n'] . ' beat SOL in 30 days: ' . strtolower($s30['label']) : null),
    )),
    array('Market', 'The Solana market around the launches', array(
        array('/sectors', 'layers', 'blue', 'Sector rotation', 'AI, payments, memes and more: which group of coins is growing, week on week.', $secHead),
        array('/narratives', 'grid', 'purple', 'Narratives map', 'Every crypto theme Coingecko tracks: where the money is and what moved today.', $y('narratives_v2') ? $y('narratives_v2')['up'] . ' of ' . $y('narratives_v2')['count'] . ' up today' : null),
        array('/chains', 'bars', 'green', 'Solana vs other chains', 'How trading on Solana compares with five other blockchains.', $chainSol ? 'Solana has ' . fmt_pct($chainSol['share']) . ' of the trading' : null),
        array('/dominance', 'line', 'blue', 'SOL vs the market', 'SOL\'s share of all crypto, and SOL against bitcoin and ether over a year.', $x('dominance') ? 'SOL is ' . number_format($x('dominance')['dom']['sol'], 2) . '% of crypto' : null),
        array('/trending', 'fire', 'orange', 'Trending, then what?', 'What happens to a coin after it trends on Coingecko.', $x('trending') ? fmt_int($x('trending')['tracked']) . ' trending coins followed' : null),
        array('/listings', 'rocket', 'purple', 'New listings', 'Coins just added to Coingecko, and how they did since.', $x('listings') ? (isset($x('listings')['chains']['solana']) ? $x('listings')['chains']['solana'] : 0) . ' of the last ' . $x('listings')['total'] . ' listings are Solana' : null),
    )),
    array('Onchain', 'Read from Solana itself', array(
        array('/dexes', 'bars', 'blue', 'DEX share', 'Which trading sites on Solana (DEXes) get the most trading.', $topDex ? $topDex['name'] . ' has ' . fmt_pct($topDex['vol_share']) : null),
        array('/volume', 'shield', 'orange', 'Volume check', 'How much trading is fake: the same wallets buying and selling to themselves, in the 200 busiest pools.', $washShare !== null ? fmt_pct($washShare) . ' of token trading looks fake' : null),
        array('/stablecoins', 'coin', 'green', 'Stablecoins', 'The dollars living on Solana, read from each mint.', $x('stables') ? fmt_usd($x('stables')['total']) . ' on Solana' : null),
        array('/rwa', 'coin', 'orange', 'Real-world assets', 'Tokenized stocks, treasury funds, gold and credit living on Solana.', $y('rwa_v3') ? fmt_usd($y('rwa_v3')['total']) . ' on Solana' : null),
        array('/staking', 'layers', 'purple', 'Liquid staking', 'SOL that earns a reward while staying tradable (jitoSOL, mSOL and others), and what it pays.', $x('staking') ? round($x('staking')['total_sol'] / 1e6, 1) . 'M SOL in liquid staking' : null),
        array('/holders', 'users', 'blue', 'Holder concentration', 'How much of each big token the top 10 wallets hold.', $x('holders') ? 'Median top 10 holds ' . fmt_pct_whole($x('holders')['median_top10']) : null),
    )),
    array('Money', 'Treasuries, leverage, liquidity and supply', array(
        array('/treasuries', 'shield', 'green', 'Treasury companies', 'Public companies that bought SOL, what they paid, and who is at a loss.', $treasury ? $treasury['under'] . ' of ' . $treasury['known'] . ' at a loss' : null),
        array('/treasury-league', 'trophy', 'orange', 'Treasury league', 'Companies holding SOL, bitcoin or ether, side by side.', $tlSol ? fmt_usd($tlSol['value']) . ' of SOL held by ' . $tlSol['companies'] . ' companies' : null),
        array('/perps', 'pulse', 'orange', 'Perps and funding', 'Borrowed bets on SOL and Solana coins: how much is open and who pays whom.', $x('perps') ? fmt_usd($x('perps')['total_oi']) . ' in open bets' : null),
        array('/supply', 'coin', 'purple', 'Supply overhang', 'Coins that are not on the market yet but will be, and what they are worth.', $supply ? fmt_usd($supply['locked']) . ' not circulating yet' : null),
        array('/sol-markets', 'bars', 'green', 'Where SOL trades', 'Which exchanges trade SOL, and how much can be bought or sold without moving the price much.', $x('solmarkets') ? fmt_usd($x('solmarkets')['depth']) . ' ready to trade within 2% of the price' : null),
        array('/nfts', 'grid', 'purple', 'NFT pulse', 'The largest Solana NFT collections and their cheapest price (the floor).', $nfts ? 'Top 100 worth ' . fmt_usd($nfts['sum']['mcap']) : null),
    )),
    array('Research tools', 'Dig into any token or the whole market', array(
        array('/screener', 'search', 'blue', 'Screener', 'Every Solana token with every metric, filters and CSV export.', $sectors ? fmt_int(count($sectors['rows'])) . ' tokens, 14 columns' : null),
        array('/compare', 'bars', 'purple', 'Compare', 'Up to four tokens side by side, with what the differences mean.', '90 days from the same start'),
        array('/heatmap', 'grid', 'green', 'Heatmap', 'The market at a glance: size is market cap, color is the move.', '24 h, 7 d and 30 d views'),
        array('/risk', 'pulse', 'orange', 'Risk and beta', 'Which coins move more than SOL when it moves, and which go their own way.', 'How much each coin swings'),
        array('/correlations', 'grid', 'orange', 'Correlation matrix', 'Which tokens move together with each other, SOL, bitcoin and ether.', 'The 15 largest, every pair'),
        array('/drawdowns', 'line', 'orange', 'Road to ATH', 'How far every coin is below its all-time high (ATH), and what getting back takes.', 'Every token, by sector'),
        array('/sector/defi', 'layers', 'purple', 'Sector deep dives', 'Every coin in one group, with its returns, holders and how much is on the market.', '8 sectors'),
        array('/report/' . ($topCoin ? $topCoin['id'] : 'jupiter-exchange-solana'), 'book', 'green', 'Research notes', 'An automatic written note on any token, ready to copy as Markdown.', $topCoin ? 'Start with ' . $topCoin['symbol'] : null),
        array('/holder-growth', 'users', 'blue', 'Holder growth', 'Are holders arriving or leaving, and is the price following?', $x('holdergrowth') ? $x('holdergrowth')['quads']['accumulation'] . ' coins gaining holders while the price falls' : null),
    )),
);
$analyticsPages = 0;
foreach ($groups as $g) {
    $analyticsPages += count($g[2]);
}
$finalDays = 0;
foreach (Pages::dayList($board) as $dd) {
    if ($dd['status'] === 'final') {
        $finalDays++;
    }
}
$datasets = count(Pages::datasets());
$glossCount = count(call_user_func_array('array_merge', array_values(Explore::glossary())));
$bank = array();
$statement = null;
try {
    $bank = Statements::bank();
    $statement = Statements::one(null, 'mix');
} catch (Throwable $ex) {
    am_log('hub statements: ' . $ex->getMessage());
}
$dataCards = array(
    array('/datasets', 'layers', 'blue', 'Data catalog', 'Every dataset: its Coingecko endpoints, how often it refreshes, when it last did.', $datasets . ' datasets'),
    array('/docs', 'terminal', 'purple', 'JSON API', 'Every number as JSON, free, no key, CORS open, with curl examples.', 'OpenAPI spec included'),
    array('/docs#mcp', 'plug', 'green', 'MCP server', 'Ask Claude, Cursor or any agent; it calls Aftermint tools for real numbers.', $tools . ' tools'),
    array('/datasets#csv', 'download', 'orange', 'CSV per launch day', 'Every census token with lifespan, graduation, volume and FDV when measured.', $finalDays ? $finalDays . ' day' . ($finalDays === 1 ? '' : 's') . ' ready to download' : 'First file soon'),
    array('/feed.xml', 'share', 'blue', 'RSS feed', 'The weekly report, the recap and every daily note in your reader.', 'Updates every day'),
    array('/weekly.md', 'book', 'purple', 'Markdown', 'The weekly report as Markdown, ready for a newsletter or a repo.', 'Rebuilt from live data'),
    array('/methodology', 'book', 'green', 'Methodology', 'How every number is measured, and every quirk in the data, disclosed.', 'Census rules and limits'),
    array('/glossary', 'book', 'orange', 'Glossary', 'Every term and short form on the site, in plain words.', $glossCount . ' terms'),
);
$mediaCards = array(
    array('/threads', 'share', 'blue', 'Thread studio', 'A ready-to-post X thread on any topic, new on every refresh, every number real.', $bank ? count($bank) . ' true statements to draw from' : null),
    array('/recap', 'play', 'purple', 'Daily recap video', 'Solana today in 60 seconds: play it, download MP4, post the thread.', $sol ? 'SOL ' . fmt_usd($sol['price']) . ', ' . fmt_chg($sol['ch24'] === null ? null : $sol['ch24'] / 100) . ' today' : null),
    array('/daily', 'calendar', 'green', 'Daily note', 'A written note and an X thread for every launch day, today included.', $early ? fmt_int($early['n']) . ' launched so far today' : null),
    array('/weekly', 'book', 'orange', 'Weekly report', 'The Solana week, written from the data, as email HTML, Markdown or RSS.', 'New issue every day'),
    array('/stories', 'book', 'purple', 'Data stories', 'One question, chart by chart, with what each chart means.', '4 stories, live numbers'),
    array('/embed', 'embed', 'orange', 'Embeds', 'Live charts and cards for newsletters and blogs that stay current.', '11 live embeds'),
    array('/tv', 'play', 'blue', 'TV mode', 'A full-screen Solana dashboard on a loop, for a screen or a stream.', 'Ten slides, refreshes itself'),
    array('/brand', 'download', 'green', 'Brand kit', 'The mark, colors and the share card, to credit Aftermint properly.', 'SVG and PNG'),
);
$movers = array();
if ($recap) {
    foreach (array_slice($recap['gainers'], 0, 6) as $c) {
        $movers[] = $c;
    }
    foreach (array_slice($recap['losers'], 0, 6) as $c) {
        $movers[] = $c;
    }
}
$curveSeries = array();
if ($wk) {
    $curveSeries[] = array('name' => 'All launchpads', 'color' => 'var(--text)', 'main' => true, 'curve' => $wk['all']['curve']);
    foreach (Pages::chartLps($wk, 3, 200) as $id) {
        if (isset($wk['lp'][$id])) {
            $curveSeries[] = array('name' => Launchpads::name($id), 'color' => Display::lpColor($id), 'curve' => $wk['lp'][$id]['curve']);
        }
    }
}
?>
<section class="hub-hero" aria-labelledby="hub-h">
  <div class="container hub-hero-grid">
    <div class="hub-hero-copy">
      <p class="hub-eyebrow"><span class="dot-live dot-pulse" aria-hidden="true"></span>A live census of every Solana launch. Free. Data from Coingecko.</p>
      <?php $hb = Stats::board(); $hw = $hb && empty($hb['empty']) ? $hb['ranges']['week']['all'] : null; $hhl = $hw ? $hw['half_life'] : null;
      $hhlText = $hhl === null ? null : ($hhl < 3600 ? rtrim(rtrim(number_format($hhl / 60, 1), '0'), '.') . ' minutes' : rtrim(rtrim(number_format($hhl / 3600, 1), '0'), '.') . ' hours'); ?>
      <h1 id="hub-h"><?= $hhlText !== null ? 'Half of new Solana coins stop trading within ' . e($hhlText) . '.' : 'What happens to new Solana coins after launch?' ?></h1>
      <p class="lede">Aftermint measures every coin from 16 Solana launchpads<?= $hw ? ', ' . e(fmt_int($hw['n'])) . ' in the last 7 days alone,' : '' ?> and turns the census into charts, daily notes, X threads and a 60 second video you can share. Every number can be checked.</p>
      <form class="search-form search-stack hub-search" action="<?= e(am_url('/check')) ?>" method="get" role="search">
        <label class="label" for="hub-q">See how coins like yours ended up: type a name or paste an address</label>
        <div class="search-row">
          <input class="input" id="hub-q" name="q" type="search" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Coin name or address" required maxlength="60" data-qs>
          <button class="btn" type="submit"><span class="spin" aria-hidden="true"></span>Check it</button>
        </div>
        <?php
        // The example must show the census answer, so it is a census coin that was still trading when measured
        // (the most traded one of the latest census day, else of the week). Old coins like BONK are outside the census.
        $ex = null;
        foreach (array('day', 'week') as $rk) {
            if (!$hb || !empty($hb['empty']) || empty($hb['ranges'][$rk]['survivors'])) {
                continue;
            }
            foreach ($hb['ranges'][$rk]['survivors'] as $sv) {
                if (Display::safeName($sv['name']) !== 'Name hidden (offensive)') {
                    $ex = $sv;
                    break 2;
                }
            }
        }
        ?>
        <?php if ($ex): ?>
        <p class="small muted">No coin in mind? Try it with <a href="<?= e(am_url('/token/' . $ex['address'])) ?>"><?= e(Display::safeName($ex['name'])) ?></a>, a coin from this week's census.</p>
        <?php else: ?>
        <p class="small muted">No coin in mind? <a href="<?= e(am_url('/token/13qp25B4TbLcFeYY1Rs27mug1fYKDmfCqkzfj9uwpump')) ?>">Try it with a coin from the census</a></p>
        <?php endif; ?>
      </form>
      <div class="hub-quick">
        <a class="chip chip-plain hub-new" href="<?= e(am_url('/how-it-works')) ?>"><?= Display::icon('help') ?>New here? How it works</a>
        <a class="chip chip-plain" href="<?= e(am_url('/live')) ?>"><?= Display::icon('fire') ?>New coins right now</a>
        <a class="chip chip-plain" href="<?= e(am_url('/recap')) ?>"><?= Display::icon('play') ?>Watch today in 60 seconds</a>
      </div>
    </div>
    <aside class="hub-today" aria-labelledby="today-h">
      <div class="hub-today-head"><h2 id="today-h">Today on Solana</h2><span><?= e(gmdate('M j, H:i', time())) ?> UTC</span></div>
      <?php $gr = $recap && !empty($recap['graduations']) && $recap['graduations']['n'] !== null ? $recap['graduations'] : null; ?>
      <dl class="hub-today-list">
        <a href="<?= e(am_url('/coin/solana')) ?>"><dt>SOL price</dt><dd><?= $sol ? e(fmt_usd($sol['price'])) . ' <span class="' . tone($sol['ch24'] === null ? null : $sol['ch24'] / 100) . '">' . e(fmt_chg($sol['ch24'] === null ? null : $sol['ch24'] / 100)) . '</span>' : 'loading' ?></dd></a>
        <a href="<?= e(am_url('/daily')) ?>"><dt>New coins today, so far</dt><dd><?= $early ? fmt_int($early['n']) . ($perHour ? ' <span class="muted">' . fmt_int(round($perHour)) . ' an hour</span>' : '') : 'pending' ?></dd></a>
        <a href="<?= e(am_url('/survival')) ?>"><dt>Coins that graduated<?= $gr ? ', ' . e(gmdate('M j', strtotime($gr['day'] . ' UTC'))) : '' ?></dt><dd><?= $gr ? fmt_int($gr['n']) . ' <span class="muted">' . e(fmt_pct($gr['rate'])) . '</span>' : 'pending' ?></dd></a>
        <a href="<?= e(am_url('/season')) ?>"><dt>Big coins beating SOL, 30 days</dt><dd><?= $s30 ? (int) $s30['index'] . '% <span class="muted">' . e($s30['index'] >= 75 ? 'most beat SOL' : ($s30['index'] <= 25 ? 'SOL leads' : 'mixed')) . '</span>' : 'pending' ?></dd></a>
        <a href="<?= e(am_url('/sectors')) ?>"><dt>Fastest-growing group, 7 days</dt><dd><?= $secHead ? e(preg_replace('/ gains share.*$| holds share.*$/', '', $secHead)) : 'pending' ?></dd></a>
        <a href="<?= e(am_url('/dexes')) ?>"><dt>Busiest trading site</dt><dd><?= $topDex ? e($topDex['name']) . ' <span class="muted">' . fmt_pct($topDex['vol_share']) . '</span>' : 'pending' ?></dd></a>
        <a href="<?= e(am_url('/treasuries')) ?>"><dt>Companies with SOL at a loss</dt><dd><?= $treasury ? (int) $treasury['under'] . ' of ' . (int) $treasury['known'] : 'pending' ?></dd></a>
      </dl>
      <a class="btn hub-today-cta" href="<?= e(am_url('/recap')) ?>"><?= Display::icon('play') ?>Watch the 60 second recap</a>
    </aside>
  </div>
  <?php if ($movers): ?>
    <div class="ticker" aria-label="Biggest Solana movers in the last 24 hours">
      <div class="ticker-track">
        <?php for ($k = 0; $k < 2; $k++): foreach ($movers as $c): ?>
          <a class="ticker-item" href="<?= e(am_url('/coin/' . rawurlencode($c['id']))) ?>"<?= $k ? ' aria-hidden="true" tabindex="-1"' : '' ?> title="<?= e($c['name'] . ': ' . fmt_usd($c['price'], false) . ', ' . fmt_chg($c['ch24'] / 100) . ' in 24 h, market cap ' . fmt_usd($c['mcap']) . ', volume ' . fmt_usd($c['vol']) . '. Open its page.') ?>"><b><?= e($c['symbol']) ?></b><em class="<?= tone($c['ch24'] / 100) ?>"><?= e(fmt_chg($c['ch24'] / 100)) ?></em></a>
        <?php endforeach; endfor; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<section class="pillars-wrap" aria-labelledby="pillars-h">
  <div class="container">
    <h2 id="pillars-h" class="sr-only">Analytics, data and media</h2>
    <div class="pillars">
      <a class="pillar" href="#analytics">
        <span class="pillar-k"><?= Display::hi('line', 'green') ?>Analytics</span>
        <b><?= (int) $analyticsPages ?> pages that measure Solana</b>
        <span>Launch survival, sectors, season, DEXes, stablecoins, treasuries and more, every number live.</span>
        <em><?= $wk ? 'Half-life of a new token: ' . e(fmt_hl($wk['all'])) : 'Census warming up' ?></em>
      </a>
      <a class="pillar" href="#data">
        <span class="pillar-k"><?= Display::hi('layers', 'blue') ?>Data</span>
        <b><?= (int) $datasets ?> datasets, free to take away</b>
        <span>JSON API, an MCP server with <?= (int) $tools ?> tools, a CSV of every census token, RSS and Markdown.</span>
        <em><?= !empty($board['coverage']['tokens']) ? fmt_int($board['coverage']['tokens']) . ' launches measured since ' . e(gmdate('M j', Census::start())) : 'Census warming up' ?></em>
      </a>
      <a class="pillar" href="#media">
        <span class="pillar-k"><?= Display::hi('share', 'orange') ?>Media</span>
        <b>Posts, video and cards from real numbers</b>
        <span>A new X thread on every refresh, a 60 second recap video, share images and live embeds.</span>
        <em><?= $bank ? count($bank) . ' true statements ready to post' : 'Statements loading' ?></em>
      </a>
    </div>
  </div>
</section>

<?php if ($has && $finding): ?>
<section class="section" aria-labelledby="find-h">
  <div class="container hub-finding">
    <div>
      <p class="label">From the census</p>
      <h2 id="find-h" class="hub-finding-h"><?= e($finding['h1']) ?></h2>
      <div class="figures four">
        <div><b class="num"><?= fmt_int($board['coverage']['tokens']) ?></b><span>launches measured three days after launch</span></div>
        <div><b class="num"><?= e(fmt_hl($wk['all'])) ?></b><span>half-life over the last 7 days</span></div>
        <div><b class="num"><?= $liq ? e(fmt_pct($liq['day3'])) : 'pending' ?></b><span>still had real liquidity ($1,000+) at day 3</span></div>
        <div><b class="num"><?= e(fmt_pct($wk['all']['grad_rate'])) ?></b><span>graduated from the bonding curve</span></div>
      </div>
      <p class="hub-actions"><a class="btn" href="<?= e(am_url('/survival')) ?>"><?= Display::icon('pulse') ?>Open the survival board</a><a class="btn btn-ghost" href="<?= e(am_url('/methodology')) ?>"><?= Display::icon('book') ?>How it is measured</a></p>
    </div>
    <figure class="hub-curve">
      <?= Display::svgCurves($curveSeries, 420, 220) ?>
      <figcaption>
        <?php foreach ($curveSeries as $c): ?><span><i style="background:<?= $c['color'] ?>"></i><?= e($c['name']) ?></span><?php endforeach; ?>
        <small>Share still trading by time since launch, last 7 days.</small>
      </figcaption>
    </figure>
  </div>
</section>
<?php endif; ?>

<section class="band pillar-sec" id="analytics" aria-labelledby="explore-h">
  <div class="container">
    <div class="section-head"><div><p class="pillar-eyebrow">Part 1 of 3</p><h2 id="explore-h" class="h-row"><?= Display::hi('line', 'green') ?>Analytics: Solana, measured</h2><p>From the first minute of a launch to the treasury companies holding SOL. Each card shows a live number from its page.</p></div></div>
    <?php foreach ($groups as $g): ?>
      <div class="hub-group">
        <h3><?= e($g[0]) ?><span><?= e($g[1]) ?></span></h3>
        <?php $nc = count($g[2]); ?>
        <div class="hub-cards" style="--cols:<?= $nc % 3 === 0 && $nc % 4 !== 0 ? 3 : ($nc === 5 ? 5 : 4) ?>">
          <?php foreach ($g[2] as $c): ?>
            <a class="hub-card" href="<?= e(am_url($c[0])) ?>">
              <?= Display::hi($c[1], $c[2]) ?>
              <span class="hub-card-body"><b><?= e($c[3]) ?></b><span><?= e($c[4]) ?></span><?php if ($c[5]): ?><em><?= e($c[5]) ?></em><?php endif; ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="section" aria-labelledby="now-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head">
        <div><h2 id="now-h" class="h-row"><?= Display::hi('pulse', 'green') ?>Launching right now</h2><p>The newest pools on tracked launchpads, each with the census odds of still trading tomorrow.</p></div>
        <a class="btn btn-ghost btn-sm" href="<?= e(am_url('/live')) ?>">Live board</a>
      </div>
      <ol class="live-list live-list-compact" id="live-feed" aria-live="polite" aria-busy="true">
        <?php for ($i = 0; $i < 5; $i++): ?><li class="live-card is-skeleton" aria-hidden="true"><span class="sk" style="width:40px;height:40px;border-radius:50%"></span><span class="grow"><span class="sk sk-line" style="width:60%"></span><span class="sk sk-line" style="width:35%"></span></span></li><?php endfor; ?>
      </ol>
      <p class="tiny muted" style="margin-top:8px" id="live-meta">Loading the newest launches from Coingecko...</p>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('layers', 'purple') ?>The market mix</h2><p>Share of Solana token market cap by sector, now.</p></div><a class="btn btn-ghost btn-sm" href="<?= e(am_url('/sectors')) ?>">Sectors</a></div>
      <?php if ($sectors): $mxs = 0.01; foreach ($sectors['sectors'] as $s) { $mxs = max($mxs, $s['share']['now']); } ?>
        <ol class="vol-vs">
          <?php foreach (array_slice($sectors['sectors'], 0, 8) as $s): $d7 = $s['share']['d7'] === null ? null : $s['share']['now'] - $s['share']['d7']; ?>
            <li>
              <span class="db-name"><span class="key key-sq" style="background:<?= $s['color'] ?>"></span><?= e($s['name']) ?></span>
              <span class="vv-bars"><i class="vv-vol" style="width:<?= round($s['share']['now'] / $mxs * 100, 1) ?>%;background:<?= $s['color'] ?>"></i></span>
              <span class="vv-num"><?= fmt_pct($s['share']['now']) ?><small class="<?= tone($d7) ?>"><?= $d7 === null ? 'new' : e(fmt_chg($d7, 1)) . ' pts' ?></small></span>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php else: ?>
        <p class="muted">The sector build runs with the next collector cycle.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section pillar-sec" id="data" aria-labelledby="data-h">
  <div class="container">
    <div class="section-head"><div><p class="pillar-eyebrow">Part 2 of 3</p><h2 id="data-h" class="h-row"><?= Display::hi('layers', 'blue') ?>Data: take the numbers with you</h2><p>Every number above comes from the Coingecko API and is free to reuse with credit: no key, no account.</p></div><a class="btn btn-ghost btn-sm" href="<?= e(am_url('/datasets')) ?>">Data catalog</a></div>
    <div class="hub-cards" style="--cols:4">
      <?php foreach ($dataCards as $c): ?>
        <a class="hub-card" href="<?= e(am_url($c[0])) ?>">
          <?= Display::hi($c[1], $c[2]) ?>
          <span class="hub-card-body"><b><?= e($c[3]) ?></b><span><?= e($c[4]) ?></span><?php if ($c[5]): ?><em><?= e($c[5]) ?></em><?php endif; ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="grid-2 hub-data-row">
      <div>
        <h3 class="h-row"><?= Display::hi('terminal', 'purple') ?>Query it yourself</h3>
        <?php // Line breaks may fall after a slash, a dot or a question mark, never in the middle of a word.
        $wb = function ($s) { return preg_replace('#([/.?])(?=[^/.?])#', '$1<wbr>', e($s)); };
        $site = rtrim(am_abs('/'), '/'); ?>
        <div class="codeblock"><pre class="code code-wrap">curl <?= $wb($site . '/api/season') . "\n" ?>curl "<?= $wb($site . '/api/thread?topic=launches') ?>"
claude mcp add --transport http aftermint <?= $wb(am_abs('/mcp')) ?></pre></div>
      </div>
      <div>
        <h3 class="h-row"><?= Display::hi('coin', 'green') ?>Built on Coingecko</h3>
        <ul class="endpoint-cloud">
          <?php foreach (array('/onchain/pools/megafilter', '/onchain/networks/solana/tokens/multi', '/onchain/networks/solana/pools', '/onchain/.../trades', '/onchain/.../top_holders', '/onchain/.../ohlcv', '/onchain/.../holders_chart', '/coins/markets', '/coins/categories', '/coins/{id}', '/global', '/derivatives/exchanges', '/nfts/markets', '/companies/public_treasury/solana', '/public_treasury/.../transaction_history', '/search/trending') as $ep): ?>
            <li><code><?= $wb($ep) ?></code></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="band pillar-sec" id="media" aria-labelledby="media-h">
  <div class="container">
    <div class="section-head"><div><p class="pillar-eyebrow">Part 3 of 3</p><h2 id="media-h" class="h-row"><?= Display::hi('share', 'orange') ?>Media: the numbers, ready to post</h2><p>Statements, threads, video, images and embeds, all written from the same live data. Nothing is made up to fill a post.</p></div><a class="btn btn-ghost btn-sm" href="<?= e(am_url('/threads')) ?>">Thread studio</a></div>
    <?php if ($statement): ?>
      <div class="st-card" data-statement>
        <p class="label">One true statement, right now</p>
        <blockquote class="st-quote" data-st-text><?= e($statement['text']) ?></blockquote>
        <p class="st-src">Source: <a href="<?= e(am_url($statement['page'])) ?>" data-st-src><?= e($statement['page']) ?></a>, picked from <?= count($bank) ?> statements written from Coingecko data</p>
        <div class="share-actions">
          <button class="btn" type="button" data-st-next><span class="spin" aria-hidden="true"></span><?= Display::icon('refresh') ?>Another statement</button>
          <button class="btn btn-ghost" type="button" data-post-x="<?= e($statement['post']) ?>" data-st-post><?= Display::icon('share') ?>Post on X</button>
          <button class="btn btn-ghost" type="button" data-copy="<?= e($statement['text']) ?>" data-copy-msg="Statement copied" data-st-copy><?= Display::icon('copy') ?>Copy</button>
          <a class="btn btn-ghost" href="<?= e(am_url('/threads')) ?>">Make it a thread</a>
        </div>
      </div>
    <?php endif; ?>
    <div class="hub-cards" style="--cols:4">
      <?php foreach ($mediaCards as $c): ?>
        <a class="hub-card" href="<?= e(am_url($c[0])) ?>">
          <?= Display::hi($c[1], $c[2]) ?>
          <span class="hub-card-body"><b><?= e($c[3]) ?></b><span><?= e($c[4]) ?></span><?php if ($c[5]): ?><em><?= e($c[5]) ?></em><?php endif; ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section band-soft" aria-labelledby="faq-h">
  <div class="container prose">
    <h2 id="faq-h" class="h-row"><?= Display::hi('help', 'gray') ?>Questions</h2>
    <details class="acc"><summary><?= Display::icon('info') ?>What is Aftermint?</summary><div class="acc-body"><p>An analytics site for Solana built on Coingecko data. Its core is a census of every token launched on 16 Solana launchpads, each measured three days after launch and re-checked at day 7, 14 and 30. Around it: sector rotation, a season index, DEX share, a volume check, supply overhang, NFTs, treasury companies and a daily recap.</p></div></details>
    <details class="acc"><summary><?= Display::icon('clock') ?>How fresh is it?</summary><div class="acc-body"><p>The live board refreshes every 15 seconds and the recap every 10 minutes. Pools refresh every 20 minutes, NFTs hourly, sectors every 6 hours and treasury companies every 12 hours. Census windows are measured as they turn three days old, every 15 minutes.</p></div></details>
    <details class="acc"><summary><?= Display::icon('coin') ?>Is it free?</summary><div class="acc-body"><p>Yes: the pages, the API, the CSV files, the embeds and the MCP server need no key and no account. Please credit "Data provided by Coingecko, analysis by Aftermint".</p></div></details>
    <details class="acc"><summary><?= Display::icon('shield') ?>Is it financial advice?</summary><div class="acc-body"><p>No. It reports what happened and what is happening, with base rates from the census. It does not predict what any single token will do.</p></div></details>
  </div>
</section>
