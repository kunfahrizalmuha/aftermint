<?php
$d = $data;
$age = time() - $d['updated'];
$st = $d['study'];
$coin = function ($id) {
    return am_url('/coin/' . rawurlencode($id));
};
$days = max(0, round((time() - $d['since']) / 86400, 1));
$res = function ($s, $label) {
    if ($s['n'] < 10) {
        return '<b class="num">pending</b><span>' . e($label) . ': ' . (int) $s['n'] . ' of 10 coins needed have been followed that long</span>';
    }
    return '<b class="num ' . tone($s['median']) . '">' . e(fmt_chg($s['median'])) . '</b><span>' . e($label) . ', median of ' . (int) $s['n'] . ' coins; ' . e(fmt_pct_whole($s['up'])) . ' were up</span>';
};
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('fire') ?>Markets</span><span>Updated <?= $age < 120 ? 'just now' : round($age / 60) . ' min ago' ?></span><a href="#method-h">How it works</a></p>
    <h1 class="h-row"><?= Display::hi('fire', 'orange') ?>Trending, then what?</h1>
    <p class="lede">The coins, NFTs and categories trending on Coingecko right now, and a running study of what happens next: every coin's price the first time it trends, and again 24 and 72 hours later.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= fmt_int($d['tracked']) ?></b><span>coins followed since <?= e(gmdate('M j, H:i', $d['since'])) ?> UTC (<?= e((string) $days) ?> days)</span></div>
    <div><?= $res($st['h24'], '24 hours after first trending') ?></div>
    <div><?= $res($st['h72'], '72 hours after first trending') ?></div>
    <div><?= $res($st['sol24'], 'Solana coins, 24 hours after') ?></div>
  </div>
</div>

<section class="section" aria-labelledby="now-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="now-h" class="h-row"><?= Display::hi('pulse', 'green') ?>Trending coins now</h2><p>Coingecko's trending list, ranked by searches. Solana tokens are marked.</p></div></div>
      <ol class="mover-list">
        <?php foreach ($d['coins'] as $c): ?>
          <li><a class="tok-cell" href="<?= e($coin($c['id'])) ?>"><span class="rank-num"><?= (int) $c['rank'] ?></span><?= Display::avatar($c, 28) ?><span><b><?= e($c['symbol']) ?><?php if ($c['solana']): ?> <span class="chip chip-ok chip-xs">Solana</span><?php endif; ?></b><small><?= e($c['name']) ?><?= $c['mcap_rank'] ? ' &middot; rank #' . (int) $c['mcap_rank'] : '' ?></small></span></a><span class="mv <?= tone($c['ch24']) ?>"><?= e(fmt_chg($c['ch24'])) ?></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('grid', 'purple') ?>Trending NFTs</h2></div></div>
      <ol class="mover-list">
        <?php foreach ($d['nfts'] as $n): $isSol = strtoupper($n['platform']) === 'SOL'; ?>
          <li><?php if ($isSol): ?><a class="tok-cell" href="<?= e(am_url('/nft/' . rawurlencode($n['id']))) ?>"><?php else: ?><span class="tok-cell"><?php endif; ?><?= Display::avatar($n, 28) ?><span><b><?= e($n['name']) ?></b><small><?= $n['floor'] !== null ? e(number_format($n['floor'], $n['floor'] >= 10 ? 1 : 3)) . ' ' . e($n['platform']) . ' floor' : 'floor not listed' ?></small></span><?= $isSol ? '</a>' : '</span>' ?><span class="mv <?= tone($n['ch24']) ?>"><?= e(fmt_chg($n['ch24'])) ?></span></li>
        <?php endforeach; ?>
      </ol>
      <div class="section-head" style="margin-top:20px"><div><h2 class="h-row"><?= Display::hi('tag', 'blue') ?>Trending categories</h2></div></div>
      <ol class="mover-list">
        <?php foreach ($d['categories'] as $c): ?>
          <li><span class="tok-cell"><span><b><?= e($c['name']) ?></b><small><?= $c['coins'] ? fmt_int($c['coins']) . ' coins' : '' ?></small></span></span><span class="mv <?= tone($c['ch24']) ?>"><?= e(fmt_chg($c['ch24'])) ?></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="log-h">
  <div class="container">
    <div class="section-head"><div><h2 id="log-h" class="h-row"><?= Display::hi('list', 'orange') ?>What happened next</h2><p>The latest coins to start trending, with their price change since.</p></div></div>
    <div class="table-wrap"><table class="table table-compact">
      <thead><tr><th class="left" scope="col">Coin</th><th class="left" scope="col">First trending</th><th scope="col">Price then</th><th scope="col">24 h later</th><th scope="col">72 h later</th></tr></thead>
      <tbody>
        <?php foreach ($d['recent'] as $r): $c24 = $r['p24'] !== null && $r['price0'] > 0 ? $r['p24'] / $r['price0'] - 1 : null; $c72 = $r['p72'] !== null && $r['price0'] > 0 ? $r['p72'] / $r['price0'] - 1 : null; ?>
          <tr>
            <td class="left"><a class="tok-cell" href="<?= e($coin($r['coin_id'])) ?>"><?= Display::avatar(array('image' => $r['thumb'], 'name' => $r['name'], 'symbol' => $r['symbol']), 24) ?><span><b><?= e($r['symbol']) ?><?= (int) $r['solana'] ? ' <span class="chip chip-ok chip-xs">Solana</span>' : '' ?></b><small><?= e($r['name']) ?></small></span></a></td>
            <td class="left small"><?= e(gmdate('M j, H:i', (int) $r['first_ts'])) ?> UTC</td>
            <td><?= e(fmt_usd((float) $r['price0'], false)) ?></td>
            <td class="<?= tone($c24) ?>"><?= $c24 === null ? (time() - $r['first_ts'] < 86400 ? 'in ' . max(1, round((86400 - (time() - $r['first_ts'])) / 3600)) . ' h' : 'pending') : e(fmt_chg($c24)) ?></td>
            <td class="<?= tone($c72) ?>"><?= $c72 === null ? (time() - $r['first_ts'] < 259200 ? 'in ' . max(1, round((259200 - (time() - $r['first_ts'])) / 3600)) . ' h' : 'pending') : e(fmt_chg($c72)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="figure-foot"><span>Prices in dollars from Coingecko.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container prose">
    <h2 id="method-h" class="h-row"><?= Display::hi('help', 'gray') ?>How it works</h2>
    <p>Coingecko <code>/search/trending</code> is read at most every 15 minutes. The first time a coin appears, its price is stored. 24 and 72 hours later, <code>/simple/price</code> reads it again. The study starts when Aftermint started reading, so a coin that was already trending counts from the moment it was first seen here. Results show once at least 10 coins have been followed long enough. A coin is marked Solana when its home chain is Solana.</p>
    <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
  </div>
</section>
