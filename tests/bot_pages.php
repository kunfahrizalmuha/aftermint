<?php
// Every page of the site as a bot screen (Explore), every deep link (t.me/aftermintbot?start=...) and inline mode,
// with Bot API calls captured instead of sent.
//   php tests/bot_pages.php
require __DIR__ . '/../app/bootstrap.php';
$bad = array();
function check($label, $s) {
  global $bad;
  if (!$s) { $bad[] = "$label: null"; return; }
  $t = $s[0];
  if (mb_strlen($t) > 4096) $bad[] = "$label: long " . mb_strlen($t);
  foreach (array('b', 'i', 'code', 'a') as $tag) { $o = preg_match_all('/<' . $tag . '[ >]/', $t); $c = substr_count($t, '</' . $tag . '>'); if ($o !== $c) $bad[] = "$label: <$tag> $o/$c"; }
  if (preg_match('/<(?!\/?(b|i|code|a)[ >])/', $t)) $bad[] = "$label: stray <";
  if (preg_match('/&(?!(lt|gt|amp|quot|#\d+);)/', $t)) $bad[] = "$label: raw &";
  if (preg_match("/\u{2014}|\u{2013}/u", $t)) $bad[] = "$label: dash";
  if (stripos($t, 'I did not catch that') !== false) $bad[] = "$label: fallback answer";
  foreach ($s[1] as $row) foreach ($row as $b) {
    if (isset($b['callback_data']) && strlen($b['callback_data']) > 64) $bad[] = "$label: cb too long";
    if (isset($b['url']) && !preg_match('~^https://~', $b['url'])) $bad[] = "$label: url " . $b['url'];
  }
}
foreach (Bot::pages() as $i => $p) {
  $t0 = microtime(true);
  $s = Alerts::render('p:' . $i, 0);
  check("p:$i " . $p[0], $s);
  printf("p:%-3d %-24s %4.1fs %s\n", $i, $p[0], microtime(true) - $t0, $s ? mb_substr(preg_replace('/\s+/', ' ', strip_tags($s[0])), 0, 70) : 'NULL');
}
foreach (array('e', 'eg:0', 'eg:5', 'eg:6', 'th', 'th:launches', 'th:sectors', 'th:onchain', 'th:capital', 'th:mix', 'dc', 'csv', 'sv', 'tour', 'sec', 'rn', 'dn', 'ask') as $d) { check($d, Alerts::render($d, 0)); }
for ($i = 0; $i < 25; $i++) check("ds:$i", Alerts::render('ds:' . $i, 0));
$g = array(); for ($i = 0; $i < 6; $i++) { $s = Alerts::render('gl', 0); preg_match('/<b>(.*?)<\/b>/', $s[0], $m); $g[] = $m[1]; } echo "glossary picks: ", implode(' | ', $g), "\n";
foreach (array('why', 'p_treasury-league', 'p_sector_defi', 'p_datasets_csv', 't_H89FpCTBk2Czdka6tMeGkXH4fR8bPCQyA2hbw8ySSTNK', 'r_jupiter-exchange-solana', 'th_market', 'nope') as $p) echo "start $p -> ", var_export(Bot::startData($p), true), "\n";
foreach (array('/why', '/treasury-league', '/sector/memes', '/token/H89FpCTBk2Czdka6tMeGkXH4fR8bPCQyA2hbw8ySSTNK', '/coin/bonk', '/', '/nope') as $p) echo "deep $p -> ", var_export(Bot::deepLink($p), true), "\n";
$r = Bot::inline(array('query' => '')); echo "inline empty: ", count($r), " results, ", implode(' / ', array_map(function ($x) { return $x['title']; }, $r)), "\n";
$r = Bot::inline(array('query' => 'H89FpCTBk2Czdka6tMeGkXH4fR8bPCQyA2hbw8ySSTNK')); echo "inline token: ", $r[0]['title'], ' btns ', json_encode(array_map(function ($row) { return array_map(function ($b) { return $b['text']; }, $row); }, $r[0]['reply_markup']['inline_keyboard']), JSON_UNESCAPED_UNICODE), "\n";
$r = Bot::inline(array('query' => 'stablecoins')); echo "inline ask: ", $r[0]['title'], "\n";
echo "\nBAD: ", $bad ? "\n" . implode("\n", $bad) : 'none', "\n";
