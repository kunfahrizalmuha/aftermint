<?php
$d = $data;
$R = $d['solana'];
$age = time() - $d['updated'];
$coin = function ($id) {
    return am_url('/coin/' . rawurlencode($id));
};
$solN = isset($d['chains']['solana']) ? $d['chains']['solana'] : count($R);
$maxC = $d['chains'] ? max($d['chains']) : 1;
$ago = function ($ts) {
    $s = time() - $ts;
    return $s < 3600 ? max(1, round($s / 60)) . ' min ago' : ($s < 172800 ? round($s / 3600) . ' h ago' : round($s / 86400) . ' days ago');
};
$bars = array();
foreach (array_slice($d['chains'], 0, 6, true) as $k => $v) {
    $bars[] = array(ucfirst(str_replace('-', ' ', $k)), $v, $k === 'solana' ? 'var(--s7)' : 'var(--dead)', $v . ' listings');
}
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('rocket') ?>Markets</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span><a href="#method-h">How it is measured</a></p>
    <h1 class="h-row"><?= Display::hi('rocket', 'purple') ?>New listings</h1>
    <p class="lede">The <?= (int) $d['total'] ?> coins Coingecko listed most recently, over the last <?= round($d['window_days']) ?> days: how many live on Solana, and how each Solana listing has done since its first price on Coingecko.</p>
  </header>
  <div class="figures four">
    <div><b class="num"><?= (int) $solN ?> of <?= (int) $d['total'] ?></b><span>new listings live on Solana, more than any other chain<?= $d['chains'] && key($d['chains']) !== 'solana' ? ' except ' . e(key($d['chains'])) : '' ?></span></div>
    <div><b class="num <?= tone($d['median_since']) ?>"><?= $d['median_since'] !== null ? e(fmt_chg($d['median_since'])) : 'pending' ?></b><span>median Solana listing since its first price (<?= (int) $d['since_n'] ?> listed a day or more ago)</span></div>
    <div><b class="num"><?= $d['up_share'] !== null ? e(fmt_pct_whole($d['up_share'])) : 'pending' ?></b><span>of them trade above their first price</span></div>
    <div><b class="num"><?= e(number_format($d['total'] / max(1, $d['window_days']), 1)) ?></b><span>new listings a day on Coingecko</span></div>
  </div>
</div>

<section class="section" aria-labelledby="ch-h">
  <div class="container grid-7-5">
    <div>
      <div class="section-head"><div><h2 id="ch-h" class="h-row"><?= Display::hi('list', 'blue') ?>Every Solana listing</h2><p>Newest first. "Since listing" compares today's price with its first price on Coingecko.</p></div></div>
      <div class="table-wrap"><table class="table table-compact">
        <thead><tr><th class="left" scope="col">Coin</th><th class="left" scope="col">Listed</th><th scope="col">Since listing</th><th scope="col">24 h</th><th scope="col">Market cap</th><th scope="col">Volume</th></tr></thead>
        <tbody>
          <?php foreach ($R as $r): ?>
            <tr>
              <td class="left"><a class="tok-cell" href="<?= e($coin($r['id'])) ?>"><?= Display::avatar($r, 24) ?><span><b><?= e($r['symbol']) ?></b><small><?= e(Display::safeName($r['name'])) ?></small></span></a></td>
              <td class="left small"><?= e($ago($r['listed'])) ?></td>
              <td class="<?= tone($r['since']) ?>"><b><?= $r['since'] !== null ? e(fmt_chg($r['since'])) : 'pending' ?></b></td>
              <td class="<?= tone($r['ch24']) ?>"><?= e(fmt_chg($r['ch24'])) ?></td>
              <td><?= $r['mcap'] ? e(fmt_usd($r['mcap'])) : 'not listed' ?></td>
              <td><?= $r['vol'] !== null ? e(fmt_usd($r['vol'])) : 'not listed' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <div>
      <div class="section-head"><div><h2 class="h-row"><?= Display::hi('layers', 'purple') ?>By home chain</h2><p>The chain each new listing lives on.</p></div></div>
      <ol class="vol-vs">
        <?php foreach ($d['chains'] as $k => $v): ?>
          <li><span class="db-name"><?= e(ucfirst(str_replace('-', ' ', $k))) ?></span><span class="vv-bars"><i class="vv-vol" style="width:<?= max(2, round($v / $maxC * 100)) ?>%;background:<?= $k === 'solana' ? 'var(--s7)' : 'var(--dead)' ?>"></i></span><span class="vv-num"><?= (int) $v ?><small><?= fmt_pct_whole($v / max(1, $d['total'])) ?></small></span></li>
        <?php endforeach; ?>
      </ol>
      <div class="share-actions" style="margin-top:20px">
        <?= Display::shareButton(array('kicker' => 'New listings on Coingecko', 'title' => $solN . ' of the last ' . $d['total'] . ' Coingecko listings live on Solana' . ($d['median_since'] !== null ? '; the median is ' . fmt_chg($d['median_since']) . ' since listing' : ''), 'bars' => $bars, 'file' => 'aftermint-new-listings', 'url' => am_abs('/listings')), 'Download image', 'btn') ?>
        <a class="btn btn-ghost" href="<?= e(am_url('/api/listings')) ?>"><?= Display::icon('code') ?>JSON</a>
      </div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container prose">
    <h2 id="method-h" class="h-row"><?= Display::hi('help', 'gray') ?>How it is measured</h2>
    <p>Coingecko <code>/coins/list/new</code> gives the 200 latest listings with their listing time. The home chain comes from <code>/coins/list?include_platform=true</code>, or from <code>/coins/{id}</code> for coins too new for that list. For Solana listings, <code>/coins/markets</code> gives today's price and <code>/coins/{id}/market_chart?days=30</code> the first price after listing. Coins listed less than a day ago are left out of the median.</p>
    <p class="small muted">Not financial advice. <?= Display::attribution() ?>.</p>
  </div>
</section>
