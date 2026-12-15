<?php
$S = $data['sectors'];
$note = $data['note'];
$minus = "-";
$pts = function ($x) use ($minus) {
    if ($x === null) {
        return 'new';
    }
    $v = round($x * 100, 1);
    if ($v == 0) {
        return '0 points';
    }
    return ($v > 0 ? '+' : $minus) . abs($v) . ' points';
};
$sgn = function ($x) use ($minus) {
    if ($x === null) {
        return 'pending';
    }
    $v = round($x * 100);
    if ($v == 0) {
        return abs($x) < 0.005 ? '0%' : ($x > 0 ? '+<1%' : $minus . '<1%');
    }
    return ($v > 0 ? '+' : $minus) . abs($v) . '%';
};
$tone = function ($x) {
    return $x === null || abs($x) < 0.0005 ? '' : ($x > 0 ? 'is-up' : 'is-down');
};
$periods = array('d1' => 'Last day', 'd7' => 'Last 7 days', 'd30' => 'Last 30 days');
$byDelta = function ($pk) use ($S) {
    $rows = array();
    foreach ($S as $s) {
        $rows[] = array($s, $s['share'][$pk] === null ? 0 : $s['share']['now'] - $s['share'][$pk]);
    }
    usort($rows, function ($a, $b) {
        return $b[1] < $a[1] ? -1 : ($b[1] > $a[1] ? 1 : 0);
    });
    return $rows;
};
// The cards and the weekly note read the same build and both leave "Other" (coins with no sector) out of the biggest
// gain and loss, saying so when Other moved more.
$mv = Sectors::weekMovers($data);
$top = array($mv['up'], Sectors::delta7($mv['up']));
$bottom = array($mv['down'], Sectors::delta7($mv['down']));
$age = time() - $data['updated'];
$cg = function ($id) {
    return am_url('/coin/' . rawurlencode($id));
};
$bars = array();
foreach (array_slice($S, 0, 6) as $s) {
    $bars[] = array($s['name'], round($s['share']['now'] * 1000) / 10, $s['color'], fmt_pct($s['share']['now']) . ' (' . $pts($s['share']['now'] - $s['share']['d7']) . ')');
}
$thread = $note['thread'];
$threadText = implode("\n\n", $thread);
$tb = null;
try {
    $tb = Statements::thread('sectors');
} catch (Throwable $ex) {
    am_log('thread block: ' . $ex->getMessage());
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('layers') ?>Markets</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span><a href="#method-h">How sectors are built</a></p>
    <h1 class="h-row"><?= Display::hi('layers', 'blue') ?>Solana sector rotation</h1>
    <p class="lede">Which kinds of Solana coins are growing their share of the value of all Solana coins, and which are shrinking: AI, DePIN (networks of real-world devices), payments, real-world assets, memes, DeFi (finance apps) and more. <?= fmt_int($data['coins']) ?> coins created on Solana, updated every six hours from Coingecko data, with a weekly note written from the numbers.</p>
  </header>

  <div class="figures four" aria-label="This week in Solana sectors">
    <div><b class="num is-up"><?= e($pts($top[1])) ?></b><span><?= e($top[0]['name']) ?> share of market cap, now <?= fmt_pct($top[0]['share']['now']) ?>. Biggest gain this week.</span></div>
    <div><b class="num is-down"><?= e($pts($bottom[1])) ?></b><span><?= e($bottom[0]['name']) ?>, now <?= fmt_pct($bottom[0]['share']['now']) ?>. Biggest loss this week.</span></div>
    <div><b class="num"><?= e(fmt_usd($data['mcap'])) ?></b><span>market cap of the <?= fmt_int($data['coins']) ?> tokens, <?= e($sgn($data['ret7'])) ?> in 7 days</span></div>
    <div><b class="num"><?= $data['sol'] ? e(fmt_usd($data['sol']['price'])) : 'pending' ?></b><span>SOL price, <?= $data['sol'] ? e($sgn($data['sol']['ch7'] / 100)) : '' ?> in 7 days. SOL itself is not in the shares.</span></div>
  </div>
  <?php if ($mv['other']): ?><p class="small muted" style="margin-top:8px">Coins with no sector, counted as Other, moved <?= e($pts($mv['other']['delta'])) ?> this week and are left out of the biggest gain and loss.</p><?php endif; ?>
</div>

<section class="section" aria-labelledby="mix-h">
  <div class="container">
    <div class="section-head"><div><h2 id="mix-h" class="h-row"><?= Display::hi('bars', 'purple') ?>The mix: 30 days ago, 7 days ago, now</h2><p>Each bar is 100% of Solana token market cap, split by sector. Hover or tap a segment for its share.</p></div></div>
    <div class="mix" role="img" aria-label="Share of Solana token market cap by sector, 30 days ago, 7 days ago and now">
      <?php foreach (array('d30' => '30 days ago', 'd7' => '7 days ago', 'now' => 'Now') as $pk => $label): ?>
        <div class="mix-row">
          <span class="mix-label"><?= e($label) ?></span>
          <div class="mix-bar">
            <?php foreach ($S as $s): $v = $s['share'][$pk]; if (!$v) continue; ?>
              <i style="flex-basis:<?= round($v * 100, 2) ?>%;background:<?= $s['color'] ?>" title="<?= e($s['name'] . ': ' . fmt_pct($v) . ' ' . strtolower($label)) ?>" tabindex="0"><?php if ($v >= 0.06): ?><span class="<?= $v < 0.09 ? 'hide-sm' : '' ?>"><?php if ($v >= 0.1): ?><b class="hide-sm"><?= e($s['name']) ?> </b><?php endif; ?><?= fmt_pct($v, 0) ?></span><?php endif; ?></i>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <ul class="legend mix-legend">
      <?php foreach ($S as $s): ?><li><span class="key key-sq" style="background:<?= $s['color'] ?>"></span><?= e($s['name']) ?></li><?php endforeach; ?>
    </ul>
    <p class="figure-foot"><span>Past shares estimated from each token's price change since then. A token that was not trading yet counts as zero.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="section" aria-labelledby="rot-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="rot-h" class="h-row"><?= Display::hi('pulse', 'green') ?>Who took share, who gave it up</h2><p>Change in each sector's share of market cap, in percentage points. A sector can lose money and still gain share if the rest fell harder.</p></div></div>
      <div class="tabs" data-tabs>
        <div class="seg" role="tablist" aria-label="Period">
          <?php foreach ($periods as $pk => $label): ?>
            <button type="button" role="tab" aria-selected="<?= $pk === 'd7' ? 'true' : 'false' ?>" data-tab-btn="<?= $pk ?>"><?= e($label) ?></button>
          <?php endforeach; ?>
        </div>
        <?php foreach ($periods as $pk => $label):
            $rows = $byDelta($pk);
            $max = 0.0001;
            foreach ($rows as $r) {
                $max = max($max, abs($r[1]));
            }
        ?>
          <div data-tab-panel="<?= $pk ?>"<?= $pk === 'd7' ? '' : ' hidden' ?>>
            <ol class="div-bars" aria-label="Change in share, <?= e(strtolower($label)) ?>">
              <?php foreach ($rows as $r): $s = $r[0]; $d = $r[1]; $wd = round(abs($d) / $max * 50, 2); ?>
                <li>
                  <span class="db-name"><span class="key key-sq" style="background:<?= $s['color'] ?>"></span><?= e($s['name']) ?></span>
                  <span class="db-track"><i class="<?= $d >= 0 ? 'pos' : 'neg' ?>" style="<?= $d >= 0 ? 'left:50%' : 'right:50%' ?>;width:<?= max(0.6, $wd) ?>%"></i></span>
                  <span class="db-val <?= $tone($d) ?>"><?= e($pts($d)) ?><small><?= fmt_pct($s['share']['now']) ?> now</small></span>
                </li>
              <?php endforeach; ?>
            </ol>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('fire', 'orange') ?>Where the trading is</h2><p>Share of the last day's volume against share of market cap. A sector trading far above its size has the market's attention.</p></div></div>
      <ol class="vol-vs">
        <?php
        $vs = array_values($S);
        usort($vs, function ($a, $b) {
            return $b['vol_share'] < $a['vol_share'] ? -1 : 1;
        });
        foreach ($vs as $s): $ratio = $s['share']['now'] > 0 ? $s['vol_share'] / $s['share']['now'] : 0; ?>
          <li>
            <span class="db-name"><span class="key key-sq" style="background:<?= $s['color'] ?>"></span><?= e($s['name']) ?></span>
            <span class="vv-bars"><i class="vv-vol" style="width:<?= round($s['vol_share'] * 100, 1) ?>%;background:<?= $s['color'] ?>"></i><i class="vv-mc" style="width:<?= round($s['share']['now'] * 100, 1) ?>%"></i></span>
            <span class="vv-num"><?= fmt_pct($s['vol_share']) ?><small><?= $ratio >= 1.2 ? round($ratio, 1) . 'x its size' : ($ratio <= 0.8 ? 'quiet' : 'in line') ?></small></span>
          </li>
        <?php endforeach; ?>
      </ol>
      <p class="figure-foot"><span><i class="vv-key"></i>Share of volume <i class="vv-key vv-key-mc"></i>Share of market cap</span></p>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="tbl-h">
  <div class="container">
    <div class="section-head"><div><h2 id="tbl-h" class="h-row"><?= Display::hi('list', 'blue') ?>Every sector and its biggest tokens</h2><p>Open a sector to see its top tokens by market cap. Returns are market cap weighted.</p></div></div>
    <div class="sector-list">
      <?php foreach ($S as $s): $d7 = $s['share']['d7'] === null ? null : $s['share']['now'] - $s['share']['d7']; ?>
        <details class="acc sector-acc">
          <summary>
            <span class="db-name"><span class="key key-sq" style="background:<?= $s['color'] ?>"></span><b><?= e($s['name']) ?></b><span class="small muted"><?= fmt_int($s['coins']) ?> tokens</span></span>
            <span class="sec-figs">
              <span><b><?= fmt_pct($s['share']['now']) ?></b><small>share</small></span>
              <span class="<?= $tone($d7) ?>"><b><?= e($pts($d7)) ?></b><small>vs last week</small></span>
              <span class="<?= $tone($s['ret7']) ?>"><b><?= e($sgn($s['ret7'])) ?></b><small>7 day return</small></span>
              <span class="hide-sm"><b><?= e(fmt_usd($s['mcap'])) ?></b><small>market cap</small></span>
            </span>
            <span class="avatar-stack" aria-hidden="true"><?php foreach (array_slice($s['top'], 0, 4) as $t): ?><?= Display::avatar(array('image' => $t['image'], 'name' => $t['name'], 'symbol' => $t['symbol']), 24) ?><?php endforeach; ?></span>
          </summary>
          <div class="acc-body">
            <div class="table-wrap"><table class="table table-compact">
              <thead><tr><th class="left" scope="col">Token</th><th scope="col">Price</th><th scope="col">24 h</th><th scope="col">7 days</th><th scope="col">30 days</th><th scope="col">Market cap</th><th scope="col">Volume 24 h</th></tr></thead>
              <tbody>
                <?php foreach ($s['top'] as $t): ?>
                  <tr>
                    <td class="left"><a class="tok-cell" href="<?= e($cg($t['id'])) ?>"><?= Display::avatar(array('image' => $t['image'], 'name' => $t['name'], 'symbol' => $t['symbol']), 24) ?><span><b><?= e($t['symbol']) ?></b><small><?= e(Display::safeName($t['name'])) ?></small></span></a></td>
                    <td><?= e(fmt_usd($t['price'], false)) ?></td>
                    <td class="<?= $tone($t['ch24'] === null ? null : $t['ch24'] / 100) ?>"><?= e($sgn($t['ch24'] === null ? null : $t['ch24'] / 100)) ?></td>
                    <td class="<?= $tone($t['ch7'] === null ? null : $t['ch7'] / 100) ?>"><?= e($sgn($t['ch7'] === null ? null : $t['ch7'] / 100)) ?></td>
                    <td class="<?= $tone($t['ch30'] === null ? null : $t['ch30'] / 100) ?>"><?= $t['ch30'] === null ? 'new' : e($sgn($t['ch30'] / 100)) ?></td>
                    <td><?= e(fmt_usd($t['mcap'])) ?></td>
                    <td><?= e(fmt_usd($t['vol'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table></div>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
    <p class="figure-foot"><span>Each token opens its own page with a 90 day chart.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="band" aria-labelledby="movers-h">
  <div class="container">
    <div class="section-head"><div><h2 id="movers-h" class="h-row"><?= Display::hi('rocket', 'purple') ?>Biggest movers</h2><p>Solana tokens with at least $5M market cap and $250K daily volume.</p></div></div>
    <div class="tabs" data-tabs>
      <div class="seg" role="tablist" aria-label="Period">
        <button type="button" role="tab" aria-selected="true" data-tab-btn="m7">7 days</button>
        <button type="button" role="tab" aria-selected="false" data-tab-btn="m1">24 hours</button>
      </div>
      <?php foreach (array('m7' => array('gain7', 'lose7', 'ch7'), 'm1' => array('gain24', 'lose24', 'ch24')) as $mk => $m): ?>
        <div data-tab-panel="<?= $mk ?>"<?= $mk === 'm7' ? '' : ' hidden' ?> class="grid-2 movers-grid">
          <?php foreach (array($m[0] => 'Up the most', $m[1] => 'Down the most') as $list => $title): ?>
            <div>
              <h3 class="h-sm"><?= e($title) ?></h3>
              <ol class="mover-list">
                <?php foreach ($data['movers'][$list] as $t): $v = $t[$m[2]] / 100; ?>
                  <li><a class="tok-cell" href="<?= e($cg($t['id'])) ?>"><?= Display::avatar(array('image' => $t['image'], 'name' => $t['name'], 'symbol' => $t['symbol']), 28) ?><span><b><?= e($t['symbol']) ?></b><small><?= e($S[$t['sector']]['name']) ?>, <?= e(fmt_usd($t['mcap'])) ?></small></span></a><span class="mv <?= $tone($v) ?>"><?= e($sgn($v)) ?></span></li>
                <?php endforeach; ?>
              </ol>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="note-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="note-h" class="h-row"><?= Display::hi('book', 'green') ?>The weekly note</h2><p>Written by the code from the numbers on this page, every time they refresh.</p></div></div>
      <article class="prose note-card">
        <h3><?= e($note['headline']) ?></h3>
        <?php foreach ($note['paragraphs'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
      </article>
      <div class="share-actions" style="margin-top:16px">
        <?= Display::shareButton(array(
            'kicker' => 'Solana sector rotation',
            'title' => $note['headline'],
            'stats' => array(
                array($pts($top[1]), $top[0]['name'] . ' share, 7 days'),
                array($pts($bottom[1]), $bottom[0]['name'] . ' share, 7 days'),
                array($sgn($data['ret7']), 'Solana tokens, 7 days'),
            ),
            'bars' => $bars,
            'file' => 'aftermint-sectors-' . gmdate('Y-m-d', $data['updated']),
            'url' => am_abs('/sectors'),
        ), 'Download image', 'btn') ?>
      </div>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('share', 'blue') ?>Ready-to-post thread</h2><p>A new version for every reader: press New thread for another. Each post fits in 280 characters.</p></div></div>
      <?= View::render('thread_block', array('t' => $tb, 'fallback' => $thread)) ?>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container prose">
    <h2 id="method-h" class="h-row"><?= Display::hi('help', 'gray') ?>How sectors are built</h2>
    <details class="acc"><summary><?= Display::icon('users') ?>Which tokens are counted</summary><div class="acc-body">
      <p>Every coin in Coingecko's Solana Ecosystem category (the top 1,000 by market cap) whose home chain is Solana and whose market cap is at least $1M. Tokens that started on another chain and were bridged to Solana are left out, so a token like LINK or AAVE does not count its whole market cap here.</p>
      <p>SOL itself is left out, and so are stablecoins, liquid staking tokens, LP tokens, wrapped tokens and yield-bearing dollar tokens: they are parked money, not a narrative. <?= fmt_int($data['excluded']) ?> tokens were left out this way.</p>
    </div></details>
    <details class="acc"><summary><?= Display::icon('tag') ?>How a token gets its sector</summary><div class="acc-body">
      <p>From the categories Coingecko lists for the token, checked in this order, first match wins: Payments, DePIN, AI, RWA and tokenized assets, Gaming and NFTs, Memes, Infrastructure, DeFi. So an AI meme coin counts as AI, and Grass (AI and DePIN) counts as DePIN. Tokens with none of these categories are Other.</p>
    </div></details>
    <details class="acc"><summary><?= Display::icon('clock') ?>How past shares are worked out</summary><div class="acc-body">
      <p>Market cap a day, a week or a month ago is today's market cap divided by one plus the price change since then. That assumes the circulating supply did not change, which is close for most tokens and off for tokens with big unlocks. A token with no price back then was not trading yet and counts as zero.</p>
      <p>From <?= e(gmdate('F j, Y', strtotime(min(array_keys($data['history'] ?: array(gmdate('Y-m-d') => 1))) . ' UTC'))) ?> on, the real shares are also stored every day, so the history becomes measured instead of estimated. They are in the <a href="<?= e(am_url('/docs#endpoints')) ?>">API</a>.</p>
    </div></details>
    <p class="small muted">Not financial advice. Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a>.</p>
  </div>
</section>
