<?php
// The Telegram bot without Telegram: 45 flows (DM and group, admin and not, buttons, commands, pasted token and wallet,
// alerts, digest) with every Bot API call captured instead of sent, then each screen audited: Telegram's 4,096
// character limit, balanced HTML tags, escaped text, no dashes, no local links; and no emoji or symbols in the bot's own
// source (Alerts.php, Bot.php).
//   php tests/bot_check.php [token address] [wallet address]
require __DIR__ . '/../app/bootstrap.php';
Alerts::$outbox = array();
$TOKEN = isset($argv[1]) ? $argv[1] : '13qp25B4TbLcFeYY1Rs27mug1fYKDmfCqkzfj9uwpump'; $WALLET = isset($argv[2]) ? $argv[2] : 'DZfQgRFqU6msk7TJxFgwSAbeWfa62Qk4EniW9FRvYh3x';
$dm = 777000111; $grp = -100777000111; $user = array('id' => 555000111, 'is_bot' => false, 'first_name' => 'Tester');
$mid = 50;
function msg($chat, $text, $extra = array()) { global $user, $mid; $type = $chat < 0 ? 'supergroup' : 'private';
  return array('update_id' => 1, 'message' => array('message_id' => ++$mid, 'from' => $user, 'chat' => array('id' => $chat, 'type' => $type, 'title' => 'Test group', 'first_name' => 'Tester'), 'date' => time(), 'text' => $text) + $extra); }
function btn($chat, $data, $msgId = 1001) { global $user;
  return array('update_id' => 2, 'callback_query' => array('id' => 'cb' . mt_rand(), 'from' => $user, 'data' => $data, 'message' => array('message_id' => $msgId, 'chat' => array('id' => $chat, 'type' => $chat < 0 ? 'supergroup' : 'private', 'title' => 'Test group')))); }
$problems = array(); $shown = array();
// The bot's own words use keyboard characters only: no emoji, keycaps, arrows, bullets or middle dots in the files that
// write its messages and buttons. Token names from Coingecko can still carry emoji: they are data, not these files.
foreach (array('Alerts.php', 'Bot.php') as $f) {
  $src = file_get_contents(__DIR__ . '/../app/' . $f);
  if (preg_match_all('/\\\\u\{(?!2212\})[0-9A-Fa-f]{2,6}\}/', $src, $m)) $problems[] = "$f: symbol escapes " . implode(' ', array_unique($m[0]));
  if (preg_match_all('/[\x{00B7}\x{2022}\x{2190}-\x{21FF}\x{2300}-\x{23FF}\x{25A0}-\x{27BF}\x{2B00}-\x{2BFF}\x{1D400}-\x{1D7FF}\x{1F000}-\x{1FAFF}\x{FE0F}\x{20E3}]/u', $src, $m)) $problems[] = "$f: symbols " . implode(' ', array_unique($m[0]));
}
function audit($label) {
  global $problems, $shown;
  foreach (Alerts::$outbox as $c) {
    $m = $c['method'];
    if (isset($c['text'])) {
      $t = $c['text'];
      if (mb_strlen($t) > 4096) $problems[] = "$label: text too long " . mb_strlen($t);
      foreach (array('b', 'i', 'code', 'a') as $tag) { $o = preg_match_all('/<' . $tag . '[ >]/', $t); $cl = substr_count($t, '</' . $tag . '>'); if ($o !== $cl) $problems[] = "$label: unbalanced <$tag> $o/$cl"; }
      if (preg_match('/<(?!\/?(b|i|code|a)[ >])/', $t)) $problems[] = "$label: stray < in text";
      if (preg_match('/&(?!(lt|gt|amp|quot|#\d+);)/', $t)) $problems[] = "$label: raw & in text";
      if (strpos($t, "\u{2014}") !== false || strpos($t, "\u{2013}") !== false) $problems[] = "$label: dash";
      if (stripos($t, 'localhost') !== false) $problems[] = "$label: localhost";
    }
    if (isset($c['reply_markup']['inline_keyboard'])) foreach ($c['reply_markup']['inline_keyboard'] as $row) foreach ($row as $b) {
      if (isset($b['callback_data']) && strlen($b['callback_data']) > 64) $problems[] = "$label: callback too long " . $b['callback_data'];
      if (isset($b['url']) && !preg_match('~^https://~', $b['url'])) $problems[] = "$label: url " . $b['url'];
      if (strpos($b['text'], "\u{2014}") !== false) $problems[] = "$label: dash in button";
    }
  }
  $shown[$label] = Alerts::$outbox;
  Alerts::$outbox = array();
}
function run($label, $u) { $t = microtime(true); Alerts::handle($u); audit($label); echo str_pad($label, 26), round(microtime(true) - $t, 2), "s  calls: ", implode(',', array_map(function ($c) { return $c['method']; }, $GLOBALS['shown'][$label])), "\n"; }

run('dm /start', msg($dm, '/start'));
run('dm /start again', msg($dm, '/menu'));
run('dm paste token', msg($dm, 'look at this https://pump.fun/coin/' . $TOKEN));
run('btn t (card)', btn($dm, 't:' . $TOKEN));
run('btn tr (refresh)', btn($dm, 'tr:' . $TOKEN));
run('btn k (risk)', btn($dm, 'k:' . $TOKEN));
run('btn cr (creator)', btn($dm, 'cr:' . $TOKEN));
run('btn w (watch)', btn($dm, 'w:' . $TOKEN));
run('btn l (list)', btn($dm, 'l'));
run('btn lr (live list)', btn($dm, 'lr'));
run('btn u (unwatch)', btn($dm, 'u:' . $TOKEN));
run('btn x (changes)', btn($dm, 'x'));
run('btn y (why)', btn($dm, 'y'));
run('btn y:0', btn($dm, 'y:0'));
run('btn y:8', btn($dm, 'y:8'));
run('btn f (fact)', btn($dm, 'f'));
run('btn d (daily on)', btn($dm, 'd'));
run('btn r (busy launch)', btn($dm, 'r'));
run('btn h (help)', btn($dm, 'h'));
run('btn c (check)', btn($dm, 'c'));
run('dm paste wallet', msg($dm, $WALLET));
run('dm /reclaim', msg($dm, '/reclaim'));
run('dm /reclaim wallet', msg($dm, '/reclaim Fn9n3ftUzjhcmoLwXbTqJdATzamCp3xPEu4LmLSS8ELr'));
run('dm /why', msg($dm, '/why'));
run('dm /fact', msg($dm, '/fact'));
run('dm /watch', msg($dm, '/watch ' . $TOKEN));
run('dm hello', msg($dm, 'hello'));
run('dm /bogus', msg($dm, '/bogus'));
// group
run('grp join', array('update_id' => 3, 'my_chat_member' => array('chat' => array('id' => $grp, 'type' => 'supergroup', 'title' => 'Test group'), 'from' => $user, 'date' => time(),
  'old_chat_member' => array('status' => 'left', 'user' => array('id' => Alerts::botId())), 'new_chat_member' => array('status' => 'member', 'user' => array('id' => Alerts::botId())))));
run('grp /start (dedupe)', msg($grp, '/start@aftermintbot add'));
run('grp promoted', array('update_id' => 4, 'my_chat_member' => array('chat' => array('id' => $grp, 'type' => 'supergroup', 'title' => 'Test group'), 'from' => $user, 'date' => time(),
  'old_chat_member' => array('status' => 'member', 'user' => array('id' => Alerts::botId())), 'new_chat_member' => array('status' => 'administrator', 'user' => array('id' => Alerts::botId())))));
run('grp other bot cmd', msg($grp, '/start@otherbot'));
run('grp chatter', msg($grp, 'gm everyone'));
run('grp paste token', msg($grp, $TOKEN));
Alerts::$fakeMember = 'member';
$user['id'] = 555000222; run('grp /watch non-admin', msg($grp, '/watch@aftermintbot ' . $TOKEN));
run('grp btn w non-admin', btn($grp, 'w:' . $TOKEN));
run('grp btn t non-admin', btn($grp, 't:' . $TOKEN));
Alerts::$fakeMember = 'administrator'; $user['id'] = 555000111;
run('grp /watch admin', msg($grp, '/watch ' . $TOKEN));
run('grp /menu', msg($grp, '/menu@AftermintBot'));
run('grp /daily on', msg($grp, '/daily on'));
// alerts: make the stored state look dead so the live read is a revival
Db::pdo()->prepare("UPDATE tg_watch SET state = ? WHERE chat_id = ?")->execute(array(json_encode(array('name' => 'x', 'symbol' => 'X', 'alive' => false, 'grad' => false, 'liq' => 5000, 'price' => 0.0000001)), $grp));
$t = microtime(true); $n = Alerts::check(); audit('check alerts'); echo "check alerts sent $n\n";
echo Alerts::digest() === '' ? 'empty digest' : "digest ok\n"; Alerts::$outbox = array();
run('grp /stop', msg($grp, '/stop'));
run('dm /stop', msg($dm, '/stop'));
echo "\nPROBLEMS: ", $problems ? "\n" . implode("\n", array_unique($problems)) : 'none', "\n";
file_put_contents(sys_get_temp_dir() . '/aftermint-bot-screens.json', json_encode($shown, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
