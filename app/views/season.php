<?php
$w30 = $data['windows'][30];
$w7 = $data['windows'][7];
$w200 = $data['windows'][200];
$cg = function ($id) {
    return am_url('/coin/' . rawurlencode($id));
};
$age = time() - $data['updated'];
$rank = $data['ranking'];
$maxRel = 0.0001;
foreach ($rank as $r) {
    $maxRel = max($maxRel, min(3, abs($r['rel'])));
}
// Basket chart: two lines, top 50 equal weight against SOL, both indexed to 100 seven days ago.
$B = $data['basket'];
$chart = '';
if (count($B) >= 2) {
    $W = 760;
    $H = 260;
    $ml = 44;
    $mr = 84;
    $mt = 14;
    $mb = 28;
    $lo = 1e9;
    $hi = -1e9;
    foreach ($B as $p) {
        $lo = min($lo, $p[1], $p[2]);
        $hi = max($hi, $p[1], $p[2]);
    }
    $lo = floor($lo / 5) * 5;
    $hi = ceil($hi / 5) * 5;
    if ($hi - $lo < 10) {
        $hi = $lo + 10;
    }
    $x0 = $B[0][0];
    $x1 = $B[count($B) - 1][0];
    $X = function ($t) use ($x0, $x1, $ml, $mr, $W) {
        return round($ml + ($t - $x0) / max(1, $x1 - $x0) * ($W - $ml - $mr), 1);
    };
    $Y = function ($v) use ($lo, $hi, $mt, $mb, $H) {
        return round($mt + (1 - ($v - $lo) / ($hi - $lo)) * ($H - $mt - $mb), 1);
    };
    $chart .= '<svg class="season-chart" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Top 50 Solana tokens, equal weight, against SOL over 7 days, both starting at 100">';
    for ($v = $lo; $v <= $hi; $v += ($hi - $lo) / 4) {
        $chart .= '<line x1="' . $ml . '" x2="' . ($W - $mr) . '" y1="' . $Y($v) . '" y2="' . $Y($v) . '" class="' . (abs($v - 100) < 0.01 ? 'g100' : 'g') . '"/><text x="' . ($ml - 8) . '" y="' . ($Y($v) + 4) . '" text-anchor="end">' . round($v) . '</text>';
    }
    for ($d = 0; $d <= 7; $d++) {
        $t = $x0 + $d * 86400;
        if ($t > $x1 + 60) {
            break;
        }
        $chart .= '<text x="' . $X($t) . '" y="' . ($H - 8) . '" text-anchor="middle">' . e(gmdate('M j', $t)) . '</text>';
    }
    foreach (array(array(1, 'var(--s1)', 'Top 50'), array(2, 'var(--text)', 'SOL')) as $s) {
        $d = '';
        foreach ($B as $i => $p) {
            $d .= ($i ? 'L' : 'M') . $X($p[0]) . ' ' . $Y($p[$s[0]]);
        }
        $last = $B[count($B) - 1];
        $chart .= '<path class="ln" d="' . $d . '" stroke="' . $s[1] . '"/><circle cx="' . $X($last[0]) . '" cy="' . $Y($last[$s[0]]) . '" r="4.5" fill="' . $s[1] . '" class="dot-pulse-svg"/>'
            . '<text class="end" x="' . ($X($last[0]) + 8) . '" y="' . ($Y($last[$s[0]]) + 4) . '" fill="' . $s[1] . '">' . e($s[2]) . ' ' . round($last[$s[0]]) . '</text>';
    }
    foreach ($B as $i => $p) {
        if ($i % 3 === 0 || $i === count($B) - 1) {
            $chart .= '<rect class="hit" x="' . ($X($p[0]) - 9) . '" y="' . $mt . '" width="18" height="' . ($H - $mt - $mb) . '"><title>' . e(gmdate('M j, H:i', $p[0]) . ' UTC: top 50 ' . $p[1] . ', SOL ' . $p[2]) . '</title></rect>';
        }
    }
    $chart .= '</svg>';
}
$gauge = function ($w, $big) {
    if (!$w) {
        return '<p class="muted">pending</p>';
    }
    return '<div class="gauge' . ($big ? ' gauge-big' : '') . '" style="--v:' . (int) $w['index'] . '"><b class="num">' . (int) $w['index'] . '</b><span class="gauge-track" aria-hidden="true"><i></i></span><span class="gauge-ends" aria-hidden="true"><em>SOL season</em><em>Token season</em></span></div>';
};
$sectorRows = $data['sectors'];
$bars = array();
foreach (array_slice($rank, 0, 6) as $r) {
    $bars[] = array($r['symbol'], round(max(0.001, $r['rel']) * 100, 1), 'var(--alive)', fmt_chg($r['rel']) . ' vs SOL');
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('layers') ?>Markets</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span><a href="#method-h">How the index works</a></p>
    <h1 class="h-row"><?= Display::hi('fire', 'orange') ?>Solana Season Index</h1>
    <p class="lede">Are Solana tokens beating SOL, or is SOL beating them? Of the <?= (int) $data['n'] ?> largest tokens whose home chain is Solana, the share that did better than SOL. 75 or more is token season, 25 or less is SOL season.</p>
  </header>

  <div class="season-top">
    <div class="season-main">
      <p class="label">Last 30 days</p>
      <?= $gauge($w30, true) ?>
      <p class="season-verdict"><b><?= $w30 ? e($w30['label']) : 'pending' ?></b><?= $w30 ? ': ' . (int) $w30['beat'] . ' of ' . (int) $w30['n'] . ' tokens beat SOL, which is ' . e(fmt_chg($w30['sol'])) . ' over the month.' : '' ?></p>
    </div>
    <div class="season-side">
      <div><p class="label">Last 7 days</p><?= $gauge($w7, false) ?></div>
      <div><p class="label">Last 200 days</p><?= $gauge($w200, false) ?></div>
    </div>
  </div>
</div>

<section class="section" aria-labelledby="bk-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="bk-h" class="h-row"><?= Display::hi('line', 'blue') ?>Top 50 tokens against SOL, last 7 days</h2><p>An equal-weight basket of the <?= (int) $data['basket_n'] ?> largest Solana tokens with a 7 day price history, and SOL, both starting at 100. Tap or hover for values.</p></div></div>
      <div class="chart-box"><?= $chart ?: '<p class="muted">The 7 day history is still loading.</p>' ?></div>
      <p class="figure-foot"><span>Prices every four hours, from Coingecko 7 day sparklines.</span><span><?= Display::attribution() ?></span></p>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('layers', 'purple') ?>By sector</h2><p>Share of each sector's tokens in the top 50 that beat SOL over 30 days.</p></div></div>
      <ol class="vol-vs">
        <?php foreach ($sectorRows as $s): $sh = $s['n'] ? $s['beat'] / $s['n'] : 0; ?>
          <li>
            <span class="db-name"><span class="key key-sq" style="background:<?= $s['color'] ?>"></span><?= e($s['name']) ?></span>
            <span class="vv-bars"><i class="vv-vol" style="width:<?= max(2, round($sh * 100)) ?>%;background:<?= $s['color'] ?>"></i></span>
            <span class="vv-num"><?= (int) $s['beat'] ?> of <?= (int) $s['n'] ?><small><?= fmt_pct_whole($sh) ?> beat SOL</small></span>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="rk-h">
  <div class="container">
    <div class="section-head"><div><h2 id="rk-h" class="h-row"><?= Display::hi('trophy', 'green') ?>Every token against SOL, 30 days</h2><p>Price change relative to SOL: +20% means the token did 20% better than holding SOL. Green bars beat SOL.</p></div></div>
    <?php
    $renderRank = function ($list) use ($cg) {
        $maxRel = 0.0001;
        foreach ($list as $r) {
            $maxRel = max($maxRel, min(3, abs($r['rel'])));
        }
        $h = '<ol class="div-bars rank-bars">';
        foreach ($list as $r) {
            $wd = round(min(3, abs($r['rel'])) / $maxRel * 50, 2);
            $h .= '<li><a class="tok-cell" href="' . e($cg($r['id'])) . '">' . Display::avatar($r, 24) . '<span><b>' . e($r['symbol']) . '</b><small>' . e(fmt_chg($r['ch30'])) . ' in USD</small></span></a>'
                . '<span class="db-track"><i class="' . ($r['rel'] >= 0 ? 'pos' : 'neg') . '" style="' . ($r['rel'] >= 0 ? 'left:50%' : 'right:50%') . ';width:' . max(0.6, $wd) . '%"></i></span>'
                . '<span class="db-val ' . tone($r['rel']) . '">' . e(fmt_chg($r['rel'])) . '<small>vs SOL</small></span></li>';
        }
        return $h . '</ol>';
    };
    ?>
    <div class="grid-2">
      <div><h3 class="h-sm">Beat SOL the most</h3><?= $renderRank(array_slice($rank, 0, 10)) ?></div>
      <div><h3 class="h-sm">Lagged SOL the most</h3><?= $renderRank(array_reverse(array_slice($rank, -10))) ?></div>
    </div>
    <?php if (count($rank) > 20): ?>
      <details class="acc" style="margin-top:16px"><summary><?= Display::icon('list') ?>All <?= count($rank) ?> tokens</summary><div class="acc-body" style="padding-left:16px"><?= $renderRank($rank) ?></div></details>
    <?php endif; ?>
  </div>
</section>

<section class="section" aria-labelledby="note-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="note-h" class="h-row"><?= Display::hi('book', 'green') ?>What it says</h2><p>Written by the code from the numbers above.</p></div></div>
      <article class="prose note-card"><?php foreach ($data['note'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?></article>
      <div class="share-actions" style="margin-top:16px">
        <?= Display::shareButton(array(
            'kicker' => 'Solana Season Index',
            'title' => $w30 ? $w30['beat'] . ' of the ' . $w30['n'] . ' largest Solana tokens beat SOL over 30 days' : 'Solana Season Index',
            'big' => $w30 ? (string) $w30['index'] : '',
            'bigLabel' => $w30 ? $w30['label'] . ', 30 day index' : '',
            'bars' => $bars,
            'file' => 'aftermint-solana-season-' . gmdate('Y-m-d', $data['updated']),
            'url' => am_abs('/season'),
        ), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/season')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('calendar', 'blue') ?>Recorded every day</h2><p>The index is stored daily, so its history is measured from the first run on.</p></div></div>
      <div class="table-wrap"><table class="table table-compact">
        <thead><tr><th class="left" scope="col">Day</th><th scope="col">7 days</th><th scope="col">30 days</th><th scope="col">200 days</th></tr></thead>
        <tbody>
          <?php foreach (array_reverse($data['history'], true) as $d => $h): ?>
            <tr><td class="left"><?= e($d === gmdate('Y-m-d') ? 'Today' : gmdate('M j', strtotime($d . ' UTC'))) ?></td><td><?= $h['i7'] === null ? 'pending' : (int) $h['i7'] ?></td><td><b><?= $h['i30'] === null ? 'pending' : (int) $h['i30'] ?></b></td><td><?= $h['i200'] === null ? 'pending' : (int) $h['i200'] ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container prose">
    <h2 id="method-h" class="h-row"><?= Display::hi('help', 'gray') ?>How the index works</h2>
    <details class="acc"><summary><?= Display::icon('users') ?>Which tokens</summary><div class="acc-body"><p>The <?= (int) $data['n'] ?> largest coins by market cap in Coingecko's Solana Ecosystem category whose home chain is Solana. SOL, stablecoins, liquid staking, LP and wrapped tokens are left out, the same universe as the <a href="<?= e(am_url('/sectors')) ?>">sector rotation</a>.</p></div></details>
    <details class="acc"><summary><?= Display::icon('pulse') ?>The score</summary><div class="acc-body"><p>A token beats SOL when its price change over the window, in dollars, is higher than SOL's. The index is the share that did, from 0 to 100. Windows of 7, 30 and 200 days use Coingecko's price change fields; tokens without a price that far back are skipped for that window.</p></div></details>
    <p class="small muted">Not financial advice. Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a>.</p>
  </div>
</section>
