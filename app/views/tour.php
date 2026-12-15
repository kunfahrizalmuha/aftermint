<?php
// Guided tour: the 3-minute story with live numbers, and the demo script that goes with it.
$wk = $board && empty($board['empty']) ? $board['ranges']['week'] : null;
$a = $wk ? $wk['all'] : null;
$early = null;
$why = null;
$chg = null;
$bank = array();
$sample = null;
try {
    $early = Early::day(gmdate('Y-m-d'));
    $why = Why::data();
    $chg = Changes::data();
    $bank = Statements::bank();
} catch (Throwable $ex) {
    am_log('tour: ' . $ex->getMessage());
}
if ($early && !empty($early['top'])) {
    $sample = $early['top'][0];
}
$sampleUrl = $sample ? '/token/' . $sample['address'] : '/token';
$perHour = $early && !empty($early['windows']) ? round($early['n'] / max(1, ($early['last_window'] + 900 - strtotime(gmdate('Y-m-d') . ' UTC')) / 3600)) : null;
$topMover = $why && !empty($why['movers']) ? $why['movers'][0] : null;
$topChange = $chg && !empty($chg['items']) ? $chg['items'][0] : null;
$scenes = array(
    array('0:00', 'The question', 'What happens to a Solana token after launch? Aftermint follows every token from 16 launchpads until it dies or graduates.',
        $a && $a['half_life'] !== null ? 'Half of ' . fmt_int($a['n']) . ' tokens stopped trading within ' . Statements::words($a['half_life']) : null, '/survival', 'Open the survival board',
        'Open the survival board. Point at the curve: it falls off a cliff in the first minutes. Read the half-life out loud, then the share that graduated.'),
    array('0:45', 'Launches, live', 'The live board shows tokens launching right now, close to graduating and just graduated, each with the census odds of still trading tomorrow.',
        $perHour ? fmt_int($perHour) . ' launches an hour today' : null, '/live', 'Open the live board',
        'Switch to the live board. Pick one fresh card and read its odds: this is the base rate before any chart.'),
    array('0:56', 'Check any token', 'Paste an address: survival odds for its age, a risk read with every point explained, who created it and what else they launched, live holders and trades.',
        $sample ? 'Most traded launch today: ' . Display::safeName($sample['name']) : null, $sampleUrl, 'Check a token',
        'Open a token. Scroll to the risk read and the creator: "this creator launched N other tokens, M are dead". Show the Blink button.'),
    array('1:14', 'Your wallet, then Reclaim', 'Connect a wallet to see how many of your tokens are dead, then close their empty accounts and get the SOL rent back, up to ' . Solana::MAX_CLOSE . ' accounts in each transaction you sign in your wallet. The same action is a Blink.',
        '0.0008 to 0.002 SOL per empty account', '/reclaim', 'Open Reclaim',
        'Connect Phantom in the header. Open Reclaim: the scan shows the SOL locked. Press Reclaim, approve in the wallet, wait for "Done". Then open it as a Blink.'),
    array('1:33', 'The market around it', 'Sectors taking share, the season index, what moved SOL, why the biggest movers moved, and what changed since yesterday.',
        $topMover ? '$' . $topMover['symbol'] . ' ' . fmt_chg($topMover['ch24']) . ': ' . $topMover['summary_lc'] : ($topChange ? $topChange['title'] : null), '/why', 'Why it moved',
        'Open Why it moved: each reason has a number. Then What changed today, the list a writer would start from.'),
    array('1:57', 'Post it', 'Thread studio writes a new X thread from true statements on every refresh. The 60 second recap plays in the browser and downloads as a video. Every page has a share image.',
        $bank ? count($bank) . ' true statements to draw from' : null, '/threads', 'Open the thread studio',
        'Press New thread twice to show it changes. Copy it. Open the recap and play five seconds of the video.'),
    array('2:14', 'Take the data', 'Every dataset with its Coingecko endpoints and freshness, a free JSON API, a CSV of every census token, an MCP server for AI agents, and Telegram alerts.',
        count(Tools::catalog()) . ' MCP tools, ' . count(Pages::datasets()) . ' datasets', '/datasets', 'Open the data catalog',
        'Show the data catalog, then one curl call and the MCP line. Close on the survival curve: "Data provided by Coingecko".'),
);
?>
<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('play') ?>Tour</span><span>Seven stops, in the order of the 2 minute 53 second demo video</span></p>
    <h1>Aftermint in under three minutes</h1>
    <p class="lede">Seven stops, each with a live number and a link. Follow them in order to see the whole product: analytics on every Solana launch and the market, the data behind it, and the media made from it.</p>
  </header>

  <ol class="tour">
    <?php foreach ($scenes as $i => $s): ?>
      <li class="tour-step" id="stop-<?= $i + 1 ?>">
        <span class="tour-n" aria-hidden="true"><?= $i + 1 ?></span>
        <div class="tour-body">
          <p class="tour-time"><?= e($s[0]) ?></p>
          <h2><?= e($s[1]) ?></h2>
          <p><?= e($s[2]) ?></p>
          <?php if ($s[3]): ?><p class="tour-num"><?= e($s[3]) ?></p><?php endif; ?>
          <p class="tour-actions"><a class="btn" href="<?= e(am_url($s[4])) ?>"><?= e($s[5]) ?></a><?php if ($i < count($scenes) - 1): ?><a class="btn btn-ghost btn-sm" href="#stop-<?= $i + 2 ?>">Next stop</a><?php endif; ?></p>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>

  <section class="section" aria-labelledby="script-h">
    <details class="acc">
      <summary id="script-h"><?= Display::icon('play') ?>Demo script, scene by scene</summary>
      <div class="acc-body prose">
        <ol>
          <?php foreach ($scenes as $s): ?><li><b><?= e($s[0]) ?>, <?= e($s[1]) ?>.</b> <?= e($s[6]) ?></li><?php endforeach; ?>
        </ol>
        <p class="small muted">Live numbers above change with the data; read them from the screen while recording.</p>
      </div>
    </details>
  </section>
</div>
