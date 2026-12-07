<?php
$D = $data['dexes'];
$T = $data['total'];
$age = time() - $data['updated'];
$top = $D[0];
$new = 0;
foreach ($D as $d) {
    $new += $d['new_pools'];
}
$palette = array('var(--s1)', 'var(--s2)', 'var(--s3)', 'var(--s4)', 'var(--s5)', 'var(--s6)', 'var(--s7)', 'var(--s8)');
$color = array();
foreach ($D as $i => $d) {
    $color[$d['dex']] = $i < 8 ? $palette[$i] : 'var(--dead)';
}
$maxLiq = 0.0001;
foreach ($D as $d) {
    $maxLiq = max($maxLiq, $d['liq_share'], $d['vol_share']);
}
$bars = array();
foreach (array_slice($D, 0, 6) as $d) {
    $bars[] = array($d['name'], round($d['vol_share'] * 1000) / 10, $color[$d['dex']], fmt_pct($d['vol_share']) . ' of volume');
}
$split = function ($field) use ($D, $color) {
    $tot = 0.0;
    foreach ($D as $d) {
        $tot += $d[$field];
    }
    $rows = $D;
    usort($rows, function ($a, $b) use ($field) {
        return $b[$field] < $a[$field] ? -1 : 1;
    });
    $h = '<div class="mix-bar mix-single" role="img" aria-label="Share by DEX">';
    foreach ($rows as $d) {
        $v = $tot > 0 ? $d[$field] / $tot : 0;
        if ($v < 0.003) {
            continue;
        }
        $h .= '<i style="flex-basis:' . round($v * 100, 2) . '%;background:' . $color[$d['dex']] . '" title="' . e($d['name'] . ': ' . fmt_pct($v)) . '" tabindex="0">' . ($v >= 0.09 ? '<span>' . e($d['name']) . ' ' . fmt_pct($v, 0) . '</span>' : '') . '</i>';
    }
    return $h . '</div>';
};
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('layers') ?>Markets</span><span>Updated <?= $age < 120 ? 'just now' : round($age / 60) . ' min ago' ?></span><a href="#method-h">How it is worked out</a></p>
    <h1 class="h-row"><?= Display::hi('bars', 'blue') ?>Solana DEX share</h1>
    <p class="lede">Which exchanges carry Solana's trading right now. The <?= (int) $data['pools'] ?> busiest Solana pools of the last 24 hours, grouped by DEX: volume, liquidity, trade size, and whether the flow is SOL and stablecoins or new tokens.</p>
  </header>
  <div class="figures four" aria-label="Solana DEX share in numbers">
    <div><b class="num"><?= e(fmt_usd($T['vol'])) ?></b><span>traded in 24 h through the <?= (int) $data['pools'] ?> busiest pools</span></div>
    <div><b class="num"><?= e(fmt_pct($top['vol_share'])) ?></b><span>of it on <?= e($top['name']) ?>, the busiest DEX</span></div>
    <div><b class="num"><?= e(fmt_pct($T['token_vol'] / max(1, $T['vol']))) ?></b><span>in token pools, the rest in SOL, stablecoin and staking pairs</span></div>
    <div><b class="num"><?= (int) $new ?></b><span>of these pools opened in the last 24 hours</span></div>
  </div>
</div>

<section class="section" aria-labelledby="sh-h">
  <div class="container">
    <div class="section-head"><div><h2 id="sh-h" class="h-row"><?= Display::hi('pulse', 'green') ?>Who carries which flow</h2><p>Share of 24 hour volume by DEX, for all pools, for SOL and stablecoin pairs, and for token pools. Hover or tap a segment.</p></div></div>
    <div class="mix">
      <div class="mix-row"><span class="mix-label">All volume</span><?= $split('vol') ?></div>
      <div class="mix-row"><span class="mix-label">SOL and stables</span><?= $split('major_vol') ?></div>
      <div class="mix-row"><span class="mix-label">Token pools</span><?= $split('token_vol') ?></div>
      <div class="mix-row"><span class="mix-label">Liquidity</span><?= $split('reserve') ?></div>
    </div>
    <ul class="legend mix-legend">
      <?php foreach (array_slice($D, 0, 8) as $d): ?><li><span class="key key-sq" style="background:<?= $color[$d['dex']] ?>"></span><?= e($d['name']) ?></li><?php endforeach; ?>
      <?php if (count($D) > 8): ?><li><span class="key key-sq" style="background:var(--dead)"></span>Others</li><?php endif; ?>
    </ul>
  </div>
</section>

<section class="band" aria-labelledby="tb-h">
  <div class="container">
    <div class="section-head"><div><h2 id="tb-h" class="h-row"><?= Display::hi('list', 'purple') ?>Every DEX in the top <?= (int) $data['pools'] ?></h2><p>Turnover is volume divided by liquidity: how many times the money in its pools changed hands in a day.</p></div></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th class="left sticky-col" scope="col">DEX</th><th scope="col">Pools</th><th scope="col">24 h volume</th><th scope="col">Share</th><th scope="col">Liquidity</th><th scope="col">Avg trade</th><th scope="col">Turnover</th><th scope="col">Token pools</th><th class="left" scope="col">Busiest pool</th></tr></thead>
      <tbody>
        <?php foreach ($D as $d): ?>
          <tr>
            <td class="left sticky-col"><span class="lp-cell"><span class="key key-sq" style="background:<?= $color[$d['dex']] ?>"></span><?= e($d['name']) ?></span></td>
            <td><?= (int) $d['pools'] ?></td>
            <td><?= e(fmt_usd($d['vol'])) ?></td>
            <td><span class="bar-cell"><i style="width:<?= max(2, round($d['vol_share'] / $maxLiq * 90)) ?>px;background:<?= $color[$d['dex']] ?>"></i><?= fmt_pct($d['vol_share']) ?></span></td>
            <td><?= $d['reserve'] >= 1000 ? e(fmt_usd($d['reserve'])) : 'not reported' ?></td>
            <td><?= $d['avg_trade'] !== null ? e(fmt_usd_whole($d['avg_trade'])) : 'none' ?></td>
            <td><?= $d['reserve'] >= 10000 ? round($d['turnover'], 1) . 'x' : 'not reported' ?></td>
            <td><?= e(fmt_pct_whole($d['vol'] > 0 ? $d['token_vol'] / $d['vol'] : 0)) ?></td>
            <td class="left small"><?= e($d['top']['name']) ?>, <?= e(fmt_usd($d['top']['vol'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="figure-foot"><span>Pools with under $1,000 of reported liquidity count as not reported. Coingecko reports almost no liquidity for some busy pools.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="section" aria-labelledby="note-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="note-h" class="h-row"><?= Display::hi('book', 'green') ?>What it says</h2><p>Written by the code from the numbers above.</p></div></div>
      <article class="prose note-card">
        <p><?= e($top['name']) ?> carried <?= e(fmt_pct($top['vol_share'])) ?> of the volume in Solana's <?= (int) $data['pools'] ?> busiest pools over the last day, <?= e(fmt_usd($top['vol'])) ?> across <?= (int) $top['pools'] ?> pools<?= isset($D[1]) ? ', ahead of ' . e($D[1]['name']) . ' at ' . e(fmt_pct($D[1]['vol_share'])) : '' ?>.</p>
        <?php
        $maj = $D;
        usort($maj, function ($a, $b) {
            return $b['major_vol'] < $a['major_vol'] ? -1 : 1;
        });
        $tok = $D;
        usort($tok, function ($a, $b) {
            return $b['token_vol'] < $a['token_vol'] ? -1 : 1;
        });
        ?>
        <p>SOL and stablecoin trading runs mostly through <?= e($maj[0]['name']) ?> (<?= e(fmt_pct($maj[0]['major_vol'] / max(1, $T['major_vol']))) ?> of it), while new tokens trade mostly on <?= e($tok[0]['name']) ?> (<?= e(fmt_pct($tok[0]['token_vol'] / max(1, $T['token_vol']))) ?>).</p>
        <p>The average trade is <?= e(fmt_usd_whole($T['vol'] / max(1, $T['txs']))) ?>; <?= (int) $new ?> of the <?= (int) $data['pools'] ?> busiest pools did not exist a day ago.</p>
      </article>
      <div class="share-actions" style="margin-top:16px">
        <?= Display::shareButton(array(
            'kicker' => 'Solana DEX share',
            'title' => $top['name'] . ' carried ' . fmt_pct($top['vol_share']) . ' of the volume in Solana\'s busiest pools today',
            'stats' => array(array(fmt_usd($T['vol']), '24 h volume, top ' . $data['pools'] . ' pools'), array(fmt_pct($T['token_vol'] / max(1, $T['vol'])), 'in token pools'), array((string) $new, 'pools opened in 24 h')),
            'bars' => $bars,
            'file' => 'aftermint-solana-dex-share-' . gmdate('Y-m-d', $data['updated']),
            'url' => am_abs('/dexes'),
        ), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/volume')) ?>"><?= Display::icon('shield') ?>Is this volume real?</a>
      </div>
    </div>
    <div class="prose">
      <h2 id="method-h" class="h-row" style="font-size:1.2rem"><?= Display::hi('help', 'gray') ?>How it is worked out</h2>
      <p class="small">Coingecko <code>/onchain/networks/solana/pools</code>, sorted by 24 hour volume, <?= (int) (Pools::PAGES) ?> pages of 20: the <?= (int) $data['pools'] ?> busiest pools on Solana (the smallest did <?= e(fmt_usd($data['min_vol'])) ?>). Each pool counts toward its DEX. The long tail of quieter pools is not included, so shares describe where the big flow goes. SOL and stablecoin pairs are pools where both sides are SOL, a stablecoin, a liquid staking token or wrapped BTC or ETH. Refreshed every 20 minutes.</p>
      <p class="small muted">Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a>.</p>
    </div>
  </div>
</section>
