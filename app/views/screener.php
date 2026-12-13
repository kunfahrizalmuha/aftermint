<?php $d = $data; $age = time() - $d['updated']; ?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('search') ?>Research</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span><span><?= fmt_int(count($d['rows'])) ?> tokens</span></p>
    <h1 class="h-row"><?= Display::hi('search', 'blue') ?>Solana token screener</h1>
    <p class="lede">Every Solana coin Aftermint tracks in one table: price moves, how it did against SOL, how much of it is in circulation, how actively it trades, how far it is from its best price, how hard it swings, how much the biggest wallets hold, and how much is bet on it with borrowed money. Sort, filter, download.</p>
  </header>
</div>
<section class="section" style="border-top:0;padding-top:0" aria-label="Screener">
  <div class="container">
    <form class="scr-filters" id="scr-form" onsubmit="return false">
      <label class="field"><span class="label">Search</span><input class="input" id="scr-q" type="search" placeholder="Name or symbol" autocomplete="off"></label>
      <label class="field"><span class="label">Sector</span><select class="input select" id="scr-sector"><option value="">All sectors</option><?php foreach ($d['sectors'] as $s): ?><option><?= e($s) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span class="label">Market cap</span><select class="input select" id="scr-mcap"><option value="0">Any</option><option value="1e7">$10M or more</option><option value="1e8">$100M or more</option><option value="1e9">$1B or more</option></select></label>
      <fieldset class="scr-toggles"><legend class="label">Only tokens that</legend>
        <label><input type="checkbox" id="scr-beat"> beat SOL over 30 days</label>
        <label><input type="checkbox" id="scr-float"> have under half their supply out</label>
        <label><input type="checkbox" id="scr-near"> are within 50% of their high</label>
        <label><input type="checkbox" id="scr-perps"> have perpetual futures</label>
      </fieldset>
    </form>
    <div class="scr-bar"><p class="small" id="scr-count" aria-live="polite">Loading the table...</p><div class="share-actions" style="margin:0"><button class="btn btn-sm" type="button" id="scr-csv"><?= Display::icon('download') ?>Export CSV</button><button class="btn btn-ghost btn-sm" type="button" id="scr-reset">Reset filters</button></div></div>
    <div class="table-wrap"><table class="table table-compact scr-table" id="scr-table">
      <thead><tr>
        <th class="left sticky-col" scope="col"><button type="button" data-sort="symbol">Token</button></th>
        <th class="left" scope="col"><button type="button" data-sort="sector">Sector</button></th>
        <th scope="col"><button type="button" data-sort="price">Price</button></th>
        <th scope="col"><button type="button" data-sort="ch24">24 h</button></th>
        <th scope="col"><button type="button" data-sort="ch7">7 d</button></th>
        <th scope="col"><button type="button" data-sort="ch30">30 d</button></th>
        <th scope="col"><button type="button" data-sort="vs_sol30" title="Price change against SOL over 30 days">vs SOL</button></th>
        <th scope="col" aria-sort="descending"><button type="button" data-sort="mcap">Market cap</button></th>
        <th scope="col"><button type="button" data-sort="float" title="Circulating supply as a share of maximum supply">Circulating</button></th>
        <th scope="col"><button type="button" data-sort="turnover" title="24 hour volume divided by market cap">Turnover</button></th>
        <th scope="col"><button type="button" data-sort="ath" title="Below the all-time high">From high</button></th>
        <th scope="col"><button type="button" data-sort="beta" title="How much it moves when SOL moves, 7 days">Beta</button></th>
        <th scope="col"><button type="button" data-sort="top10" title="Supply held by the top 10 wallets">Top 10</button></th>
        <th scope="col"><button type="button" data-sort="oi" title="Open interest on perpetual futures">Perps OI</button></th>
      </tr></thead>
      <tbody id="scr-body"><tr><td colspan="14" class="left"><span class="sk sk-line" style="width:60%"></span></td></tr></tbody>
    </table></div>
    <p class="figure-foot"><span>Beta from 4-hour prices over 7 days. Top 10 for the 40 largest tokens, perps for tokens listed on six venues.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>
<script type="application/json" id="am-data"><?= json_encode(array('rows' => $d['rows']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
