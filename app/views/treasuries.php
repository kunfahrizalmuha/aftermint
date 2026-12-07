<?php
$C = $data['companies'];
$price = $data['price'];
$minus = "\u{2212}";
$sgn = function ($x) use ($minus) {
    if ($x === null) {
        return 'unknown';
    }
    $v = round($x * 100);
    return ($v > 0 ? '+' : ($v < 0 ? $minus : '')) . abs($v) . '%';
};
$sol = function ($v) {
    if ($v >= 1e6) {
        return round($v / 1e6, 2) . 'M SOL';
    }
    if ($v >= 1e4) {
        return round($v / 1e3) . 'K SOL';
    }
    return fmt_int($v) . ' SOL';
};
$levels = array(
    'high' => array('High stress', 'chip-danger', 'Under water, and its stock trades below the SOL it holds or it sold SOL in the last six months.'),
    'watch' => array('Watch', 'chip-warn', 'Under water at today\'s SOL price.'),
    'low' => array('Low', 'chip-ok', 'In profit at today\'s SOL price.'),
    'unknown' => array('Cost unknown', 'chip-plain', 'No reported cost and not enough filings to rebuild one.'),
    'exited' => array('Sold all', 'chip-plain', 'Holds no SOL any more.'),
);
$basis = array('reported' => 'reported', 'estimated' => 'estimated', 'filings' => 'from filings', 'unknown' => 'unknown');
$active = array_values(array_filter($C, function ($c) {
    return $c['holdings'] > 0;
}));
$maxAvg = $price;
foreach ($active as $c) {
    if ($c['avg_cost'] !== null) {
        $maxAvg = max($maxAvg, $c['avg_cost']);
    }
}
$axisMax = ceil($maxAvg * 1.15 / 50) * 50;
$pos = function ($v) use ($axisMax) {
    return round(min(1, max(0, $v / $axisMax)) * 100, 2);
};
$need = array();
foreach ($active as $c) {
    if ($c['avg_cost'] !== null) {
        $need[] = $c['avg_cost'] / $price - 1;
    }
}
sort($need);
$median = $need ? $need[(int) floor((count($need) - 1) / 2)] : null;
$bars = array();
foreach (array_slice($active, 0, 6) as $c) {
    $bars[] = array(mb_strimwidth(preg_replace('/\s*\(formerly.*\)$/', '', $c['name']), 0, 24, '...'), round($c['holdings']), $c['level'] === 'high' ? 'var(--danger)' : 'var(--s1)', $sol($c['holdings']) . ($c['pnl_pct'] !== null ? ', ' . $sgn($c['pnl_pct']) : ''));
}
$age = time() - $data['updated'];
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('layers') ?>Markets</span><span>Updated <?= $age < 3600 ? max(1, round($age / 60)) . ' min' : round($age / 3600) . ' h' ?> ago</span><a href="#method-h">How it is worked out</a></p>
    <h1 class="h-row"><?= Display::hi('shield', 'orange') ?>Solana treasury companies</h1>
    <p class="lede">Public companies that hold SOL on their balance sheet. What each one paid, how far SOL has to move before it is back in profit, which stocks trade below the SOL they hold, and every purchase with its filing.</p>
  </header>

  <div class="figures four" aria-label="Treasury companies in numbers">
    <div><b class="num"><?= e($sol($data['total_holdings'])) ?></b><span>held by <?= count($active) ?> companies<?= $data['supply_share'] !== null ? ', ' . fmt_pct($data['supply_share']) . ' of all SOL' : '' ?></span></div>
    <div><b class="num"><?= e(fmt_usd($data['total_value'])) ?></b><span>worth today at <?= e(fmt_usd($price)) ?> a SOL</span></div>
    <div><b class="num"><?= $data['avg_cost'] !== null ? e(fmt_usd_whole($data['avg_cost'])) : 'unknown' ?></b><span>average cost per SOL across the <?= (int) $data['known'] ?> companies with a known cost</span></div>
    <div><b class="num <?= $data['under'] ? 'is-down' : 'is-up' ?>"><?= (int) $data['under'] ?> of <?= (int) $data['known'] ?></b><span>under water today. <?= (int) $data['below_nav'] ?> trade below the SOL they hold.</span></div>
  </div>
</div>

<section class="section" aria-labelledby="be-h">
  <div class="container">
    <div class="section-head"><div><h2 id="be-h" class="h-row"><?= Display::hi('line', 'blue') ?>Where each company breaks even</h2><p>Each dot is a company's average cost per SOL. The line is the SOL price. Drag it to see who is under water at any price<?= $median !== null ? '. The median company needs SOL ' . ($median >= 0 ? 'to rise ' . e(fmt_pct_whole($median)) : 'to stay above ' . e(fmt_usd_whole($price * (1 + $median)))) . ' to break even' : '' ?>.</p></div></div>
    <div class="be" data-be data-max="<?= $axisMax ?>" data-price="<?= round($price, 4) ?>">
      <div class="be-controls">
        <label class="label" for="be-price">SOL price</label>
        <input type="range" id="be-price" min="10" max="<?= (int) $axisMax ?>" step="1" value="<?= round($price) ?>" aria-describedby="be-out">
        <div class="seg be-presets" role="group" aria-label="Quick prices">
          <button type="button" data-be-set="<?= round($price, 2) ?>" aria-pressed="true">Today</button>
          <button type="button" data-be-set="<?= round($price * 1.5, 2) ?>" aria-pressed="false">+50%</button>
          <button type="button" data-be-set="<?= round($price * 2, 2) ?>" aria-pressed="false">Doubles</button>
          <button type="button" data-be-set="<?= round($price * 3, 2) ?>" aria-pressed="false">Triples</button>
        </div>
        <p class="be-out" id="be-out" aria-live="polite"><b data-be-price><?= e(fmt_usd($price)) ?></b> <span data-be-summary><?= (int) $data['under'] ?> of <?= (int) $data['known'] ?> companies under water</span></p>
      </div>
      <div class="be-rows" style="--px:<?= $pos($price) ?>%">
        <?php foreach ($active as $c): if ($c['avg_cost'] === null) continue; $a = $pos($c['avg_cost']); $p = $pos($price); $under = $price < $c['avg_cost']; ?>
          <div class="be-row" data-avg="<?= round($c['avg_cost'], 4) ?>" data-hold="<?= round($c['holdings']) ?>">
            <span class="be-name" title="<?= e($c['name']) ?>"><?= e(preg_replace('/\s*\(formerly.*\)$/', '', $c['name'])) ?></span>
            <span class="be-track"><i class="be-gap <?= $under ? 'neg' : 'pos' ?>" style="left:<?= min($a, $p) ?>%;width:<?= abs($a - $p) ?>%"></i><i class="be-dot <?= $under ? 'neg' : 'pos' ?>" style="left:<?= $a ?>%" title="<?= e('Average cost ' . fmt_usd_whole($c['avg_cost'])) ?>"></i></span>
            <span class="be-val"><b><?= e(fmt_usd_whole($c['avg_cost'])) ?></b><small data-be-need><?= $under ? 'needs ' . e($sgn($c['avg_cost'] / $price - 1)) : 'in profit' ?></small></span>
          </div>
        <?php endforeach; ?>
        <div class="be-axis" aria-hidden="true"><span></span><span class="be-ticks"><?php for ($t = 0; $t <= $axisMax; $t += $axisMax / 5): ?><i style="left:<?= $pos($t) ?>%">$<?= round($t) ?></i><?php endfor; ?></span><span></span></div>
      </div>
    </div>
    <p class="figure-foot"><span>Red: how far SOL must rise to reach the company's cost. Green: its cushion above cost.</span><span><?= Display::attribution() ?></span></p>
  </div>
</section>

<section class="band" aria-labelledby="co-h">
  <div class="container">
    <div class="section-head"><div><h2 id="co-h" class="h-row"><?= Display::hi('list', 'purple') ?>Every company</h2><p>Largest holder first. Open a company for its purchases and sales, each with the filing it came from.</p></div></div>
    <div class="sector-list">
      <?php foreach ($C as $c): $lv = $levels[$c['level']]; ?>
        <details class="acc sector-acc co-acc">
          <summary>
            <span class="db-name"><span class="co-flag" aria-hidden="true"><?= e($c['country']) ?></span><b><?= e(preg_replace('/\s*\(formerly.*\)$/', '', $c['name'])) ?></b><span class="small muted"><?= e($c['symbol']) ?></span></span>
            <span class="sec-figs">
              <span><b><?= e($sol($c['holdings'])) ?></b><small><?= e(fmt_usd($c['value'])) ?> today</small></span>
              <span><b><?= $c['avg_cost'] !== null ? e(fmt_usd_whole($c['avg_cost'])) : 'unknown' ?></b><small>cost, <?= e($basis[$c['basis']]) ?></small></span>
              <span class="<?= $c['pnl_pct'] === null ? '' : ($c['pnl_pct'] < 0 ? 'is-down' : 'is-up') ?>"><b><?= e($sgn($c['pnl_pct'])) ?></b><small><?= $c['pnl'] !== null ? e(fmt_usd($c['pnl'])) : 'no cost known' ?></small></span>
              <span class="hide-sm"><b><?= $c['mnav'] !== null ? number_format($c['mnav'], 2) . 'x' : 'not listed' ?></b><small>mNAV</small></span>
            </span>
            <span class="chip <?= $lv[1] ?>" title="<?= e($lv[2]) ?>"><?= e($lv[0]) ?></span>
          </summary>
          <div class="acc-body co-body">
            <div class="co-side">
              <?php if ($c['signals']): ?>
                <ul class="co-signals"><?php foreach ($c['signals'] as $s): ?><li><?= Display::icon('alert') ?><?= e(ucfirst($s)) ?></li><?php endforeach; ?></ul>
              <?php endif; ?>
              <dl class="kv">
                <?php if ($c['avg_cost'] !== null && $c['holdings'] > 0): ?>
                  <dt>Break-even SOL price</dt><dd><?= e(fmt_usd_whole($c['avg_cost'])) ?></dd>
                  <dt><?= $c['cushion'] < 0 ? 'SOL must rise' : 'SOL can fall' ?></dt><dd><?= e(fmt_pct_whole($c['cushion'] < 0 ? $c['avg_cost'] / $price - 1 : $c['cushion'])) ?></dd>
                <?php endif; ?>
                <?php if ($c['supply_share'] !== null): ?><dt>Share of all SOL</dt><dd><?= e(fmt_pct($c['supply_share'], 2)) ?></dd><?php endif; ?>
                <?php if ($c['per_share']): ?><dt>SOL per share</dt><dd><?= e(number_format($c['per_share'], 4)) ?></dd><?php endif; ?>
                <?php if ($c['sold'] > 0): ?><dt>SOL sold in filings</dt><dd><?= e($sol($c['sold'])) ?></dd><?php endif; ?>
              </dl>
              <?php if (count($c['chart']) >= 2): ?>
                <p class="label" style="margin:14px 0 6px">SOL held over time</p>
                <?= Display::svgLine($c['chart'], function ($v) { return $v >= 1e6 ? round($v / 1e6, 1) . 'M' : ($v >= 1e3 ? round($v / 1e3) . 'K' : (string) round($v)); }, 'var(--s1)', 360, 120) ?>
              <?php endif; ?>
            </div>
            <div class="table-wrap"><table class="table table-compact">
              <caption class="sr-only">Purchases and sales of <?= e($c['name']) ?></caption>
              <thead><tr><th class="left" scope="col">Filed</th><th scope="col">SOL change</th><th scope="col">Holding after</th><th scope="col">Price per SOL</th><th class="left" scope="col">Source</th></tr></thead>
              <tbody>
                <?php if (!$c['timeline']): ?><tr><td colspan="5" class="left muted">No transactions listed by Coingecko.</td></tr><?php endif; ?>
                <?php foreach ($c['timeline'] as $t): ?>
                  <tr>
                    <td class="left"><?= e(gmdate('M j, Y', $t['ts'])) ?></td>
                    <td class="<?= $t['change'] < 0 ? 'is-down' : 'is-up' ?>"><?= $t['change'] < 0 ? $minus : '+' ?><?= fmt_int(abs($t['change'])) ?></td>
                    <td><?= $t['balance'] !== null ? fmt_int($t['balance']) : 'not listed' ?></td>
                    <td><?= $t['per_sol'] ? e(fmt_usd_whole($t['per_sol'])) . ($t['estimated'] ? '<span class="note-mark" title="Estimated: the filing gives no dollar amount, so the SOL price on the filing date is used">*</span>' : '') : 'not listed' ?></td>
                    <td class="left"><?php if ($t['source']): ?><a href="<?= e($t['source']) ?>" target="_blank" rel="noopener nofollow"><?= e(preg_replace('#^www\.#', '', (string) parse_url($t['source'], PHP_URL_HOST))) ?></a><?php else: ?>not listed<?php endif; ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table></div>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
    <p class="figure-foot"><span>* Estimated at the SOL price on the filing date.</span><span><?= Display::attribution() ?></span></p>
    <div class="share-actions" style="margin-top:16px">
      <?= Display::shareButton(array(
          'kicker' => 'Solana treasury companies',
          'title' => (int) $data['under'] . ' of ' . (int) $data['known'] . ' Solana treasury companies are under water at ' . fmt_usd($price) . ' SOL',
          'stats' => array(
              array($sol($data['total_holdings']), 'held by public companies'),
              array($data['avg_cost'] !== null ? fmt_usd_whole($data['avg_cost']) : 'unknown', 'their average cost per SOL'),
              array((string) (int) $data['below_nav'], 'trade below the SOL they hold'),
          ),
          'bars' => $bars,
          'file' => 'aftermint-sol-treasuries-' . gmdate('Y-m-d', $data['updated']),
          'url' => am_abs('/treasuries'),
      ), 'Download image', 'btn') ?>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="method-h">
  <div class="container prose">
    <h2 id="method-h" class="h-row"><?= Display::hi('help', 'gray') ?>How it is worked out</h2>
    <details class="acc"><summary><?= Display::icon('coin') ?>Average cost</summary><div class="acc-body">
      <p>When Coingecko lists a company's total entry value, the average cost is that value divided by the SOL it holds ("reported"). Otherwise the cost is rebuilt from the company's transaction history: each purchase at its reported dollar value, or, when the filing gives no dollar value, at the SOL daily price on the filing date ("estimated"). Sales lower the cost at the running average. A cost is only shown when the filings cover at least 80% of the SOL held.</p>
    </div></details>
    <details class="acc"><summary><?= Display::icon('alert') ?>Stress levels</summary><div class="acc-body">
      <p><b>High stress</b>: under water at today's SOL price, and either the stock trades below the SOL it holds (mNAV under 1, which invites selling SOL to buy back shares) or the company sold SOL in the last six months. <b>Watch</b>: under water. <b>Low</b>: in profit. These are public facts put side by side, not a credit rating.</p>
    </div></details>
    <details class="acc"><summary><?= Display::icon('bars') ?>What mNAV means</summary><div class="acc-body">
      <p>Market value of the company divided by the value of its crypto holdings. At 2x the market pays two dollars for every dollar of SOL inside; under 1x the stock is worth less than the SOL it holds.</p>
    </div></details>
    <p class="small muted">Not financial advice. Data provided by <a href="https://www.coingecko.com/en/api" target="_blank" rel="noopener">Coingecko</a> public treasury endpoints, with source links to each company's filings.</p>
  </div>
</section>
