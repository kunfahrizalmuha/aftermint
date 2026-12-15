<?php

/**
 * Telegram bot: token checks, watchlists and a daily digest, in private chats and in groups.
 *
 * Every screen is one message with buttons. A button edits its own message in place, and a command replaces the
 * chat's previous menu, so the chat does not fill up. In a group the bot answers its commands; once it is an admin
 * it also answers any Solana address people paste. A group shares one watchlist and one daily digest, and only its
 * admins can change them. Updates arrive by long polling (php bin/telegram.php), from the collector, or by webhook
 * at /api/telegram (secret in the X-Telegram-Bot-Api-Secret-Token header). Set TELEGRAM_BOT_TOKEN and TELEGRAM_BOT_NAME in .env (free, from @BotFather);
 * without them the bot is off and /alerts says so.
 *
 * Watched tokens are re-read in batches of 30 from Coingecko's tokens/multi endpoint; a message goes out when a
 * token stops trading (no trade in 24 hours), trades again, graduates, drops under $1,000 of liquidity, or moves
 * 50% or more since the last message.
 */
class Alerts
{
    const MAX_WATCH = 20;
    const SETUP = 'v4'; // bump to push new commands and descriptions to Telegram

    public static $outbox = null; // set to an array to capture every Bot API call instead of making it (tests)
    public static $fakeMember = 'administrator'; // what getChatMember answers while $outbox is set
    private static $fakeId = 1000;
    private static $lastError = null;
    private static $admins = array();

    public static function token()
    {
        return trim((string) am_env('TELEGRAM_BOT_TOKEN', ''));
    }

    public static function botName()
    {
        return ltrim(trim((string) am_env('TELEGRAM_BOT_NAME', '')), '@');
    }

    public static function botId()
    {
        $t = self::token();
        $p = strpos($t, ':');
        return $p ? (int) substr($t, 0, $p) : 0;
    }

    public static function enabled()
    {
        return self::token() !== '' && self::botName() !== '';
    }

    /** Deep link that opens the bot with a start payload: daily, or w_{mint} to watch a token. */
    public static function link($payload = '')
    {
        if (!self::enabled()) {
            return null;
        }
        return 'https://t.me/' . rawurlencode(self::botName()) . ($payload !== '' ? '?start=' . rawurlencode($payload) : '');
    }

    /** Deep link that adds the bot to a group and asks to make it an admin, so it sees pasted addresses. */
    public static function groupLink()
    {
        return self::enabled() ? 'https://t.me/' . rawurlencode(self::botName()) . '?startgroup=add&admin=manage_chat' : null;
    }

    private static function tables()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $pdo = Db::pdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS tg_chats (chat_id INTEGER PRIMARY KEY, daily INTEGER NOT NULL DEFAULT 0, created INTEGER)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS tg_watch (chat_id INTEGER NOT NULL, mint TEXT NOT NULL, created INTEGER, state TEXT, PRIMARY KEY (chat_id, mint))');
        $cols = array();
        foreach ($pdo->query('PRAGMA table_info(tg_chats)')->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $cols[$c['name']] = true;
        }
        foreach (array('kind' => 'TEXT', 'title' => 'TEXT', 'panel' => 'INTEGER', 'joined' => 'INTEGER') as $c => $type) {
            if (!isset($cols[$c])) {
                $pdo->exec('ALTER TABLE tg_chats ADD COLUMN ' . $c . ' ' . $type);
            }
        }
        $done = true;
    }

    // ------------------------------------------------------------------ Telegram Bot API

    public static function api($method, $params = array())
    {
        if (is_array(self::$outbox)) {
            self::$outbox[] = array('method' => $method) + $params;
            if ($method === 'sendMessage') {
                return array('message_id' => ++self::$fakeId, 'chat' => array('id' => $params['chat_id']));
            }
            if ($method === 'getChatMember') {
                return array('status' => self::$fakeMember);
            }
            return $method === 'getUpdates' ? array() : true;
        }
        if (!self::enabled()) {
            throw new Exception('Telegram bot is off');
        }
        $wait = isset($params['timeout']) ? (int) $params['timeout'] : 0;
        for ($try = 0; $try < 2; $try++) {
            $ch = curl_init('https://api.telegram.org/bot' . self::token() . '/' . $method);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 20 + $wait,
                CURLOPT_HTTPHEADER => array('content-type: application/json'),
                CURLOPT_POSTFIELDS => json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ));
            $body = curl_exec($ch);
            curl_close($ch);
            $j = $body ? json_decode($body, true) : null;
            if (is_array($j) && !empty($j['ok'])) {
                self::$lastError = null;
                return $j['result'];
            }
            self::$lastError = is_array($j) ? $j : null;
            $retry = isset($j['parameters']['retry_after']) ? (int) $j['parameters']['retry_after'] : 0;
            if ($try === 0 && $retry > 0 && $retry <= 8) {
                sleep($retry);
                continue;
            }
            break;
        }
        throw new Exception('Telegram ' . $method . ' failed' . (is_array($j) && isset($j['description']) ? ': ' . $j['description'] : ''));
    }

    /** The banner shown above the menu: a large link preview of the image, which survives edits in place. */
    public static function banner()
    {
        $f = AM_ROOT . '/assets/img/tg-banner.jpg';
        return is_file($f) ? am_abs('/assets/img/tg-banner.jpg') . '?v=' . filemtime($f) : null;
    }

    private static function preview($banner)
    {
        return $banner ? array('url' => $banner, 'prefer_large_media' => true, 'show_above_text' => true) : array('is_disabled' => true);
    }

    /** Sends a screen, array(text, keyboard[, banner]); returns its message_id, or false. */
    private static function sendScreen($chat, $s, $opts = array())
    {
        if (!empty($s[2])) {
            $opts['link_preview_options'] = self::preview($s[2]);
        }
        return self::send($chat, $s[0], $s[1], $opts);
    }

    /** Puts a screen in an existing message; false when it cannot. */
    private static function editScreen($chat, $id, $s)
    {
        return self::edit($chat, $id, $s[0], $s[1], isset($s[2]) ? $s[2] : null);
    }

    /** Sends an HTML message; returns its message_id, or false. Handles groups that became supergroups. */
    public static function send($chat, $text, $kb = null, $opts = array())
    {
        $p = $opts + array('chat_id' => $chat, 'text' => $text, 'parse_mode' => 'HTML', 'link_preview_options' => array('is_disabled' => true));
        if ($kb) {
            $p['reply_markup'] = array('inline_keyboard' => $kb);
        }
        try {
            $r = self::api('sendMessage', $p);
            return isset($r['message_id']) ? (int) $r['message_id'] : false;
        } catch (Throwable $ex) {
            $err = self::$lastError;
            if (isset($err['parameters']['migrate_to_chat_id'])) {
                $to = (int) $err['parameters']['migrate_to_chat_id'];
                self::migrate($chat, $to);
                $p['chat_id'] = $to;
                try {
                    $r = self::api('sendMessage', $p);
                    return (int) $r['message_id'];
                } catch (Throwable $e2) {
                    $ex = $e2;
                }
            }
            am_log('telegram send ' . $chat . ': ' . $ex->getMessage());
            $m = strtolower($ex->getMessage());
            foreach (array('blocked', 'chat not found', 'kicked', 'deactivated', 'not a member') as $gone) {
                if (strpos($m, $gone) !== false) {
                    self::forget($chat);
                    break;
                }
            }
            return false;
        }
    }

    /** Replaces a message's text and buttons in place. False when it cannot (deleted, too old). */
    public static function edit($chat, $id, $text, $kb = array(), $banner = null)
    {
        $p = array('chat_id' => $chat, 'message_id' => $id, 'text' => $text, 'parse_mode' => 'HTML', 'link_preview_options' => self::preview($banner),
            'reply_markup' => array('inline_keyboard' => $kb ? $kb : array()));
        try {
            self::api('editMessageText', $p);
            return true;
        } catch (Throwable $ex) {
            if (strpos($ex->getMessage(), 'not modified') !== false) {
                return true;
            }
            am_log('telegram edit ' . $chat . ': ' . $ex->getMessage());
            return false;
        }
    }

    private static function editKb($chat, $id, $kb)
    {
        try {
            self::api('editMessageReplyMarkup', array('chat_id' => $chat, 'message_id' => $id, 'reply_markup' => array('inline_keyboard' => $kb)));
        } catch (Throwable $ex) {
            if (strpos($ex->getMessage(), 'not modified') === false) {
                am_log('telegram markup ' . $chat . ': ' . $ex->getMessage());
            }
        }
    }

    private static function answer($id, $text = '', $alert = false)
    {
        try {
            self::api('answerCallbackQuery', array('callback_query_id' => $id, 'text' => $text, 'show_alert' => $alert));
        } catch (Throwable $ex) {
            // A late answer only means the spinner already stopped.
        }
    }

    private static function del($chat, $id)
    {
        try {
            self::api('deleteMessage', array('chat_id' => $chat, 'message_id' => $id));
        } catch (Throwable $ex) {
            // Already gone, or older than 48 hours: nothing to clean up.
        }
    }

    /** Commands and descriptions shown in Telegram's menu; pushed once per SETUP version. */
    public static function setup($force = false)
    {
        if (!self::enabled() || (!$force && Db::meta('tg_setup', '') === self::SETUP . self::botName())) {
            return false;
        }
        $c = function ($cmd, $d) {
            return array('command' => $cmd, 'description' => $d);
        };
        $common = array(
            $c('check', 'Check a token or wallet: /check <address>'),
            $c('watch', 'Watch a token: /watch <address>'),
            $c('list', 'Watchlist'),
            $c('explore', 'Every page of the site, with live numbers'),
            $c('ask', 'Ask in plain words: /ask <question>'),
            $c('thread', 'A ready-to-post X thread'),
            $c('data', 'Datasets, JSON API, MCP and CSV files'),
            $c('why', 'Why the biggest Solana coins moved'),
            $c('changes', 'What changed on Solana today'),
            $c('fact', 'One true statement with its source'),
            $c('reclaim', 'SOL a wallet can reclaim: /reclaim <wallet>'),
            $c('daily', 'Daily digest on or off'),
            $c('menu', 'Main menu'),
            $c('help', 'How it works, in chats and groups'),
        );
        $common[] = $c('how', 'Aftermint explained in plain words');
        $private = array_merge(array($c('start', 'Start: main menu')), $common, array($c('stop', 'Forget this chat')));
        $group = array_merge($common, array($c('stop', 'Forget this group (admins)')));
        self::api('setMyCommands', array('commands' => $private, 'scope' => array('type' => 'default')));
        self::api('setMyCommands', array('commands' => $private, 'scope' => array('type' => 'all_private_chats')));
        self::api('setMyCommands', array('commands' => $group, 'scope' => array('type' => 'all_group_chats')));
        self::api('setMyDescription', array('description' => "\u{1F331} Aftermint checks any Solana token in seconds: still trading or not, how long tokens like it last (from a census of every launchpad token), and a 0 to 100 risk read.\n\n"
            . "\u{1F514} Watch tokens: a ping when one dies, trades again, graduates, runs out of liquidity or moves 50%.\n"
            . "\u{1F4F0} A daily digest of what changed on Solana.\n"
            . "\u{267B}\u{FE0F} See the SOL a wallet can reclaim, with a one-tap Blink.\n"
            . "\u{1F465} Works in groups too: add me and make me an admin.\n\n"
            . 'Data provided by Coingecko. Not financial advice.'));
        self::api('setMyShortDescription', array('short_description' => 'Solana token survival checks, risk reads and alerts from Coingecko data. Works in chats and groups.'));
        Db::setMeta('tg_setup', self::SETUP . self::botName());
        return true;
    }

    /** Uploads assets/img/tg-avatar.jpg as the bot's profile photo when the file changed (Bot API setMyProfilePhoto). */
    public static function profilePhoto($force = false)
    {
        $f = AM_ROOT . '/assets/img/tg-avatar.jpg';
        if (!self::enabled() || !is_file($f) || is_array(self::$outbox)) {
            return false;
        }
        $hash = md5_file($f);
        if (!$force && Db::meta('tg_photo', '') === $hash) {
            return false;
        }
        Db::setMeta('tg_photo', $hash); // one try per image, so a refusal does not repeat on every poll
        $ch = curl_init('https://api.telegram.org/bot' . self::token() . '/setMyProfilePhoto');
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 60,
            CURLOPT_POSTFIELDS => array('photo' => json_encode(array('type' => 'static', 'photo' => 'attach://avatar')), 'avatar' => new CURLFile($f, 'image/jpeg', 'avatar.jpg'))));
        $body = curl_exec($ch);
        curl_close($ch);
        $j = $body ? json_decode($body, true) : null;
        if (!is_array($j) || empty($j['ok'])) {
            throw new Exception('Telegram setMyProfilePhoto failed' . (is_array($j) && isset($j['description']) ? ': ' . $j['description'] : ''));
        }
        return true;
    }

    /** Reads new updates. $wait > 0 long-polls (bin/telegram.php); 0 is one quick call (collector). */
    public static function poll($wait = 0)
    {
        if (!self::enabled()) {
            return 0;
        }
        if ($wait === 0 && Db::meta('tg_mode', 'poll') === 'webhook') {
            return 0; // Telegram delivers to /api/telegram; getUpdates would be refused
        }
        self::setup();
        $offset = (int) Db::meta('tg_offset', 0);
        $res = self::api('getUpdates', array('offset' => $offset, 'timeout' => (int) $wait, 'allowed_updates' => array('message', 'callback_query', 'my_chat_member', 'inline_query')));
        $n = 0;
        foreach ($res as $u) {
            Db::setMeta('tg_offset', (int) $u['update_id'] + 1);
            self::handle($u);
            $n++;
        }
        return $n;
    }

    /**
     * Webhook mode, for hosts that cannot keep bin/telegram.php running: Telegram then posts every update to
     * /api/telegram on the public https APP_URL, with TELEGRAM_WEBHOOK_SECRET in the X-Telegram-Bot-Api-Secret-Token
     * header (never in the URL). A missing secret is created and saved to .env. Off goes back to long polling.
     */
    public static function webhook($on)
    {
        if (!$on) {
            self::api('deleteWebhook', array('drop_pending_updates' => false));
            Db::setMeta('tg_mode', 'poll');
            return null;
        }
        $base = am_abs('/');
        if (strpos($base, 'https://') !== 0 || preg_match('#^https://(localhost|127\.|\[::1\])#', $base)) {
            throw new Exception('Telegram only posts to a public https address. Set APP_URL in .env first (now ' . $base . ').');
        }
        $secret = (string) am_env('TELEGRAM_WEBHOOK_SECRET', '');
        if (!preg_match('/^[A-Za-z0-9_-]{16,}$/', $secret)) {
            $secret = bin2hex(random_bytes(16));
            $env = AM_ROOT . '/.env';
            $txt = is_file($env) ? (string) file_get_contents($env) : '';
            $txt = preg_match('/^TELEGRAM_WEBHOOK_SECRET=.*$/m', $txt)
                ? preg_replace('/^TELEGRAM_WEBHOOK_SECRET=.*$/m', 'TELEGRAM_WEBHOOK_SECRET=' . $secret, $txt)
                : rtrim($txt, "\n") . "\nTELEGRAM_WEBHOOK_SECRET=" . $secret . "\n";
            if (@file_put_contents($env, $txt) === false) {
                throw new Exception('Cannot save TELEGRAM_WEBHOOK_SECRET to .env');
            }
            putenv('TELEGRAM_WEBHOOK_SECRET=' . $secret);
        }
        self::setup();
        self::api('setWebhook', array(
            'url' => am_abs('/api/telegram'),
            'secret_token' => $secret,
            'allowed_updates' => array('message', 'callback_query', 'my_chat_member', 'inline_query'),
            'max_connections' => 3,
        ));
        Db::setMeta('tg_mode', 'webhook');
        return am_abs('/api/telegram') . ' (secret in the X-Telegram-Bot-Api-Secret-Token header)';
    }

    /** What Telegram reports about delivery: mode, pending updates and the last delivery error, if any. */
    public static function webhookInfo()
    {
        $i = self::api('getWebhookInfo');
        return array(
            'mode' => empty($i['url']) ? 'polling' : 'webhook',
            'url' => empty($i['url']) ? '' : preg_replace('#/api/telegram/.*$#', '/api/telegram/(secret)', $i['url']),
            'pending' => isset($i['pending_update_count']) ? (int) $i['pending_update_count'] : 0,
            'last_error' => isset($i['last_error_message']) ? $i['last_error_message'] . ' (' . gmdate('Y-m-d H:i', (int) $i['last_error_date']) . ' UTC)' : '',
        );
    }

    // ------------------------------------------------------------------ chats

    private static function forget($chat)
    {
        self::tables();
        Db::pdo()->prepare('DELETE FROM tg_watch WHERE chat_id = ?')->execute(array($chat));
        Db::pdo()->prepare('DELETE FROM tg_chats WHERE chat_id = ?')->execute(array($chat));
    }

    private static function migrate($from, $to)
    {
        self::tables();
        Db::pdo()->prepare('UPDATE OR REPLACE tg_chats SET chat_id = ? WHERE chat_id = ?')->execute(array($to, $from));
        Db::pdo()->prepare('UPDATE OR REPLACE tg_watch SET chat_id = ? WHERE chat_id = ?')->execute(array($to, $from));
    }

    private static function remember($c)
    {
        self::tables();
        $chat = (int) $c['id'];
        $title = isset($c['title']) ? $c['title'] : (isset($c['first_name']) ? $c['first_name'] : '');
        Db::pdo()->prepare('INSERT OR IGNORE INTO tg_chats (chat_id, daily, created) VALUES (?, 0, ?)')->execute(array($chat, time()));
        Db::pdo()->prepare('UPDATE tg_chats SET kind = ?, title = ? WHERE chat_id = ?')->execute(array(isset($c['type']) ? $c['type'] : 'private', mb_substr($title, 0, 80), $chat));
        return $chat;
    }

    private static function row($chat)
    {
        self::tables();
        $st = Db::pdo()->prepare('SELECT * FROM tg_chats WHERE chat_id = ?');
        $st->execute(array($chat));
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ? $r : array('chat_id' => $chat, 'daily' => 0, 'kind' => $chat > 0 ? 'private' : 'group', 'title' => '', 'panel' => null, 'joined' => null);
    }

    private static function isGroup($chat)
    {
        return (int) $chat < 0;
    }

    /** Private chats: always. Groups: the group's admins, anonymous admins included (cached a minute). */
    private static function canEdit($chat, $uid, $m = null)
    {
        if (!self::isGroup($chat)) {
            return true;
        }
        if ($m && isset($m['sender_chat']['id']) && (int) $m['sender_chat']['id'] === (int) $chat) {
            return true;
        }
        $k = $chat . ':' . $uid;
        if (isset(self::$admins[$k]) && self::$admins[$k][1] > time() - 60) {
            return self::$admins[$k][0];
        }
        try {
            $r = self::api('getChatMember', array('chat_id' => $chat, 'user_id' => (int) $uid));
            $ok = in_array($r['status'], array('creator', 'administrator'), true);
        } catch (Throwable $ex) {
            $ok = false;
        }
        self::$admins[$k] = array($ok, time());
        return $ok;
    }

    private static function botIsAdmin($chat)
    {
        if (!self::isGroup($chat)) {
            return true;
        }
        try {
            $r = self::api('getChatMember', array('chat_id' => $chat, 'user_id' => self::botId()));
            return in_array($r['status'], array('creator', 'administrator'), true);
        } catch (Throwable $ex) {
            return false;
        }
    }

    private static function setDaily($chat, $on)
    {
        self::tables();
        Db::pdo()->prepare('UPDATE tg_chats SET daily = ? WHERE chat_id = ?')->execute(array($on ? 1 : 0, $chat));
    }

    private static function watchCount($chat)
    {
        self::tables();
        $st = Db::pdo()->prepare('SELECT COUNT(*) FROM tg_watch WHERE chat_id = ?');
        $st->execute(array($chat));
        return (int) $st->fetchColumn();
    }

    private static function isWatching($chat, $mint)
    {
        self::tables();
        $st = Db::pdo()->prepare('SELECT 1 FROM tg_watch WHERE chat_id = ? AND mint = ?');
        $st->execute(array($chat, $mint));
        return (bool) $st->fetchColumn();
    }

    /** Starts watching; returns array(ok, message). */
    private static function watch($chat, $mint)
    {
        if (!$mint || !am_is_solana_address($mint)) {
            return array(false, 'Send /watch with a Solana token address.');
        }
        if (self::isWatching($chat, $mint)) {
            return array(true, 'Already watching it.');
        }
        if (self::watchCount($chat) >= self::MAX_WATCH) {
            return array(false, 'This chat already watches ' . self::MAX_WATCH . ' tokens, the limit. Unwatch one first.');
        }
        $now = self::read(array($mint));
        if (!isset($now[$mint])) {
            return array(false, 'Coingecko has no Solana token at that address.');
        }
        Db::pdo()->prepare('INSERT OR REPLACE INTO tg_watch (chat_id, mint, created, state) VALUES (?, ?, ?, ?)')->execute(array($chat, $mint, time(), json_encode($now[$mint])));
        return array(true, 'Watching ' . self::tag($now[$mint]) . '.');
    }

    private static function unwatch($chat, $mint)
    {
        self::tables();
        Db::pdo()->prepare('DELETE FROM tg_watch WHERE chat_id = ? AND mint = ?')->execute(array($chat, (string) $mint));
    }

    // ------------------------------------------------------------------ formatting

    public static function h($s)
    {
        return htmlspecialchars((string) $s, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function cut($s, $n)
    {
        $s = (string) $s;
        return mb_strlen($s) > $n ? rtrim(mb_substr($s, 0, $n - 3)) . '...' : $s;
    }

    public static function b($text, $data)
    {
        return array('text' => $text, 'callback_data' => substr($data, 0, 64));
    }

    /** A link button; null for links Telegram refuses (local addresses), so the row simply drops it. */
    public static function u($text, $url)
    {
        if (!$url || !preg_match('~^https?://~i', $url) || preg_match('~^https?://(localhost|127\.|0\.0\.0\.0|10\.|192\.168\.|\[)~i', $url)) {
            return null;
        }
        return array('text' => $text, 'url' => $url);
    }

    public static function kb($rows)
    {
        $out = array();
        foreach ($rows as $r) {
            $r = array_values(array_filter($r));
            if ($r) {
                $out[] = $r;
            }
        }
        return $out;
    }

    public static function blink($path)
    {
        return Solana::blinkUrl($path);
    }

    /** Dollars, short: $12.3K, $1.23M; whole dollars under $10,000. */
    public static function usd($v)
    {
        if ($v === null) {
            return 'n/a';
        }
        return abs($v) >= 1e4 || abs($v) < 1 ? fmt_usd($v) : fmt_usd_whole($v);
    }

    public static function price($p)
    {
        if ($p === null || $p <= 0) {
            return 'n/a';
        }
        if ($p >= 0.01) {
            return fmt_usd($p);
        }
        $d = (int) min(14, 2 - floor(log10($p)));
        return '$' . rtrim(rtrim(number_format($p, $d, '.', ''), '0'), '.');
    }

    private static function tag($s)
    {
        return !empty($s['symbol']) ? '$' . $s['symbol'] : (string) $s['name'];
    }

    private static function riskDot($label)
    {
        $m = array('Lower' => "\u{1F7E2}", 'Medium' => "\u{1F7E1}", 'High' => "\u{1F7E0}", 'Very high' => "\u{1F534}");
        return isset($m[$label]) ? $m[$label] : "\u{26AA}";
    }

    private static function bar($score)
    {
        $n = (int) round(max(0, min(100, $score)) / 10);
        return str_repeat("\u{25B0}", $n) . str_repeat("\u{25B1}", 10 - $n);
    }

    public static function foot($ts = null)
    {
        return "\n\n<i>" . ($ts ? "\u{1F552} " . gmdate('H:i', (int) $ts) . ' UTC  ·  ' : '') . 'Data provided by Coingecko. Not financial advice.</i>';
    }

    private static function addressIn($s)
    {
        if (!preg_match_all('/[1-9A-HJ-NP-Za-km-z]{32,44}/', (string) $s, $m)) {
            return null;
        }
        foreach ($m[0] as $a) {
            try {
                Solana::key($a);
                return $a;
            } catch (Throwable $ex) {
                // not 32 bytes: not an address
            }
        }
        return null;
    }

    public static function loading($what = 'live data')
    {
        return "\u{23F3} <b>Reading " . self::h($what) . " from Coingecko...</b>\nA few seconds the first time, instant after that.";
    }

    private static function oops($retry)
    {
        return array("\u{26A0}\u{FE0F} <b>Coingecko did not answer in time.</b>\nNothing is lost: try again in a moment.",
            self::kb(array(array(self::b("\u{1F504} Try again", $retry), self::b("\u{2B05}\u{FE0F} Menu", 'm')))));
    }

    // ------------------------------------------------------------------ screens: each returns array(text, keyboard)

    private static function home($chat, $name = '', $notice = '')
    {
        $row = self::row($chat);
        $group = self::isGroup($chat);
        $n = self::watchCount($chat);
        $daily = !empty($row['daily']);
        $census = Cache::remember('tg_census_n', 300, function () {
            return (int) Db::pdo()->query('SELECT COUNT(*) FROM tokens')->fetchColumn();
        });
        $who = $group ? (!empty($row['title']) ? ' ' . $row['title'] : '') : ($name !== '' ? ' ' . $name : '');
        $t = ($notice !== '' ? $notice . "\n\n" : '')
            . "\u{1F331} <b>Aftermint</b>  ·  will this Solana coin last?\n\n"
            . "\u{1F44B} Hi" . self::h($who) . "! Paste any Solana coin's address and I tell you:\n"
            . "\u{2705} if people still trade it, and how long coins like it usually last\n"
            . "\u{1F6E1} its warning signs, as a score from 0 to 100, each one explained\n"
            . "\u{1F464} who created it, and what else they made\n"
            . "\u{267B}\u{FE0F} for a wallet: the SOL it can get back from its dead coins\n"
            . "\u{1F9ED} and everything else on the website: tap Explore, or just ask\n\n"
            . ($census ? "\u{1F4DA} <b>" . fmt_int($census) . "</b> new Solana coins followed from their first minute\n" : '')
            . "\u{1F64B} New to crypto? Tap <b>How it works</b>.\n"
            . "\u{1F514} Watching <b>" . $n . '</b> of ' . self::MAX_WATCH . "  ·  \u{1F4F0} Daily digest <b>" . ($daily ? 'on' : 'off') . "</b>\n"
            . ($group ? "\u{1F465} Group admins change the watchlist and the digest.\n" : '')
            . "\n<i>Data provided by Coingecko. Not financial advice.</i>";
        $kb = array(
            array(self::b("\u{1F50E} Check a token", 'c'), self::b("\u{1F3B2} Busy new launch", 'r')),
            array(self::b("\u{1F9ED} Explore all pages", 'e'), self::b("\u{1F4AC} Ask anything", 'ask')),
            array(self::b("\u{1F680} Why it moved", 'y'), self::b("\u{1F4CA} What changed", 'x')),
            array(self::b("\u{1F9F5} Thread for X", 'th'), self::b("\u{1F4A1} A true fact", 'f')),
            array(self::b("\u{1F514} Watchlist" . ($n ? ' (' . $n . ')' : ''), 'l'), self::b("\u{1F4F0} Digest: " . ($daily ? "ON \u{2705}" : 'OFF'), 'd')),
            array(self::b("\u{1F64B} How it works", 'hw'), self::b("\u{2753} Help", 'h')),
            array($group ? null : self::u("\u{2795} Add to a group", self::groupLink()), self::u("\u{1F310} Website", am_abs('/'))),
        );
        return array($t, self::kb($kb), self::banner());
    }

    private static function help($chat)
    {
        $bot = self::h(self::botName());
        $t = "\u{2753} <b>How to use Aftermint</b>\n\n"
            . "\u{1F64B} New to crypto? Tap <b>How it works</b> below for the plain version.\n\n"
            . "\u{1F50E} <b>Paste a token address</b> (or a pump.fun or Coingecko link): is it still traded, the odds from coins like it, its warning signs and its creator, on one card.\n"
            . "\u{1F45B} <b>Paste a wallet</b>: which of its coins died, and the SOL it can get back.\n\n"
            . "<b>Commands</b>\n"
            . "/check &lt;address&gt;  token or wallet card\n"
            . "/watch &lt;address&gt;  a message when it dies, trades again, graduates, runs low on money to trade, or moves 50%\n"
            . "/list  the watchlist\n"
            . "/explore  every page of the site, with its live numbers\n"
            . "/ask &lt;question&gt;  answers in plain words (in a chat, just type)\n"
            . "/thread  a ready-to-post X thread\n"
            . "/data  datasets, JSON API, MCP and CSV files\n"
            . "/why  why the biggest Solana coins moved\n"
            . "/changes  what changed today\n"
            . "/fact  one true statement with its source\n"
            . "/reclaim &lt;wallet&gt;  rent SOL locked in empty token accounts\n"
            . "/daily  digest on or off  ·  /menu  ·  /stop\n\n"
            . "\u{1F465} <b>In a group</b>\n"
            . "Add me, then make me an admin: I answer every token address people paste, and the group shares one watchlist and one daily digest. Only admins change them.\n"
            . "Not an admin? I still answer commands like /check@" . $bot . " &lt;address&gt; and replies to my messages.\n\n"
            . "\u{2728} <b>Anywhere</b>: type @" . $bot . " and a token address in any chat to share its card.\n\n"
            . "\u{1F518} Buttons change this message in place, and a new menu replaces the old one, so the chat stays clean."
            . self::foot();
        return array($t, self::kb(array(
            array(self::b("\u{1F64B} How it works", 'hw'), self::b("\u{1F9ED} Explore", 'e')),
            array(self::isGroup($chat) ? null : self::u("\u{2795} Add to a group", self::groupLink()), self::u("\u{1F310} Website", am_abs('/'))),
            array(self::b("\u{2B05}\u{FE0F} Menu", 'm')),
        )), self::banner());
    }

    private static function prompt($chat, $what = 'check')
    {
        $group = self::isGroup($chat);
        $t = $what === 'reclaim'
            ? "\u{267B}\u{FE0F} <b>Reclaim SOL</b>\n\nEvery token account holds a small rent deposit, 0.0008 to 0.002 SOL. Empty ones keep it locked.\nPaste a <b>wallet address</b> and I show how much it can get back, with a Blink that closes up to " . Solana::MAX_CLOSE . " of them in each signed transaction."
            : "\u{1F50E} <b>Check a token</b>\n\nPaste a Solana <b>token address</b> here. A pump.fun, Coingecko or explorer link with the address works too.\n\u{1F45B} A <b>wallet address</b> works as well: its launch record and the SOL it can reclaim.";
        if ($group) {
            $t .= "\n\n\u{1F4AC} If I am not an admin here, reply to this message with the address, or send /" . ($what === 'reclaim' ? 'reclaim' : 'check') . '@' . self::h(self::botName()) . ' &lt;address&gt;.';
        }
        return array($t, self::kb(array(array($what === 'reclaim' ? self::u("\u{267B}\u{FE0F} Reclaim page", am_abs('/reclaim')) : self::b("\u{1F3B2} Busy new launch", 'r'), self::b("\u{2B05}\u{FE0F} Menu", 'm')))));
    }

    private static function tokenKb($chat, $mint)
    {
        $on = self::isWatching($chat, $mint);
        return self::kb(array(
            array($on ? self::b("\u{1F515} Unwatch", 'u:' . $mint) : self::b("\u{1F514} Watch", 'w:' . $mint), self::b("\u{1F504} Refresh", 'tr:' . $mint)),
            array(self::b("\u{1F6E1} Why this score", 'k:' . $mint), self::b("\u{1F464} Creator", 'cr:' . $mint)),
            array(self::u("\u{1F310} Full page", am_abs('/token/' . $mint)), self::u("\u{26A1} Blink", self::blink('/api/actions/token/' . $mint))),
            array(self::b("\u{2B05}\u{FE0F} Menu", 'm')),
        ));
    }

    private static function tokenData($mint, $fresh = false)
    {
        if ($fresh && (int) Cache::age('token_' . $mint) > 30) {
            $t = TokenCheck::build($mint);
            Cache::put('token_' . $mint, $t);
            return $t;
        }
        return TokenCheck::run($mint);
    }

    private static function card($chat, $mint, $notice = '', $fresh = false)
    {
        $t = self::tokenData($mint, $fresh);
        if (!empty($t['error'])) {
            return array("\u{1F937} " . self::h($t['message']) . "\n<code>" . self::h($mint) . '</code>',
                self::kb(array(array(self::b("\u{1F45B} Read it as a wallet", 'wl:' . $mint)), array(self::b("\u{2B05}\u{FE0F} Menu", 'm')))));
        }
        $sym = $t['symbol'] ? '$' . $t['symbol'] : $t['name'];
        $tags = array($t['alive'] ? "\u{1F7E2} Trading" : "\u{1F480} Stopped trading");
        if ($t['graduated']) {
            $tags[] = "\u{1F393} Graduated";
        } elseif ($t['graduation_pct'] !== null && $t['launchpad']) {
            $tags[] = "\u{1F4C8} " . round($t['graduation_pct']) . '% to graduation';
        }
        if ($t['launchpad']) {
            $tags[] = "\u{1F680} " . $t['launchpad']['name'];
        }
        $l = array();
        if ($notice !== '') {
            $l[] = $notice;
            $l[] = '';
        }
        $l[] = "\u{1FA99} <b>" . self::h($sym) . '</b>' . ($t['symbol'] && $t['name'] ? '  ' . self::h($t['name']) : '');
        $l[] = implode('  ·  ', $tags);
        $l[] = '<i>' . self::h($t['verdict']) . '</i>';
        $l[] = '';
        $l[] = "\u{1F4B5} " . self::price($t['price']) . ($t['market_cap'] ? '  ·  worth ' . self::usd($t['market_cap']) : ($t['fdv'] ? '  ·  worth ' . self::usd($t['fdv']) . ' (all coins)' : ''));
        $l[] = "\u{1F4A7} Money to trade against " . self::usd($t['liquidity']) . ($t['vol24'] !== null ? "  ·  \u{1F4CA} 24h volume " . self::usd($t['vol24']) : '');
        if ($t['holders'] !== null || $t['top10'] !== null) {
            $l[] = "\u{1F465} " . ($t['holders'] !== null ? fmt_int($t['holders']) . ' holders' : 'Holders n/a') . ($t['top10'] !== null ? '  ·  top 10 wallets own ' . fmt_pct_whole($t['top10'] / 100) : '');
        }
        $odds = array();
        foreach ((array) $t['odds'] as $o) {
            if ($o['p'] !== null) {
                $odds[] = "\u{2022} " . self::h($o['label']) . ': <b>' . Statements::share($o['p']) . '</b>';
            }
        }
        if ($odds) {
            $l[] = '';
            $l[] = "\u{1F4C8} <b>Odds, from coins like this one</b>";
            foreach ($odds as $o) {
                $l[] = $o;
            }
        }
        $l[] = '';
        $l[] = "\u{1F6E1} Warning signs <b>" . $t['risk']['score'] . '/100</b>  ' . self::riskDot($t['risk']['label']) . ' ' . self::h($t['risk']['label']) . ' (higher means more)';
        $l[] = self::bar($t['risk']['score']);
        $l[] = '';
        $l[] = '<code>' . self::h($mint) . '</code>';
        return array(implode("\n", $l) . self::foot($t['fetched']), self::tokenKb($chat, $mint));
    }

    private static function risk($chat, $mint)
    {
        $t = self::tokenData($mint);
        if (!empty($t['error'])) {
            return self::card($chat, $mint);
        }
        $r = $t['risk'];
        $sym = $t['symbol'] ? '$' . $t['symbol'] : $t['name'];
        $l = array("\u{1F6E1} <b>Risk read for " . self::h($sym) . '</b>', self::bar($r['score']) . '  <b>' . $r['score'] . '/100</b>  ' . self::riskDot($r['label']) . ' ' . self::h($r['label']), '');
        foreach ($r['factors'] as $f) {
            $dot = $f['points'] >= 15 ? "\u{1F534}" : ($f['points'] >= 5 ? "\u{1F7E0}" : "\u{1F7E2}");
            $l[] = $dot . ' <b>' . ($f['points'] ? '+' . $f['points'] : '0') . '</b>  ' . self::h($f['label']);
            $l[] = '<i>' . self::h($f['why']) . '</i>';
        }
        $l[] = '';
        $l[] = "\u{2139}\u{FE0F} " . self::h($r['note']);
        return array(implode("\n", $l) . self::foot($t['fetched']), self::kb(array(
            array(self::b("\u{2B05}\u{FE0F} Back to " . self::cut($sym, 20), 't:' . $mint), self::u("\u{1F310} Full page", am_abs('/token/' . $mint))),
        )));
    }

    private static function creator($chat, $mint)
    {
        $c = Creator::check($mint);
        $t = self::tokenData($mint);
        $sym = empty($t['error']) ? ($t['symbol'] ? '$' . $t['symbol'] : $t['name']) : am_short_addr($mint);
        $l = array("\u{1F464} <b>Creator of " . self::h($sym) . '</b>');
        if (!empty($c['developer'])) {
            $l[] = '<code>' . self::h($c['developer']) . '</code>';
            if ($c['holding'] !== null) {
                $l[] = "\u{1F4BC} Holds " . ($c['holding'] > 0 && $c['holding'] < 0.001 ? 'under 0.1%' : Statements::share($c['holding'])) . ' of the supply';
            }
            if (!empty($c['wallet'])) {
                $l[] = "\u{1F9EA} Wallet traded " . fmt_int($c['wallet']['traded']) . " tokens: \u{1F7E2} " . fmt_int($c['wallet']['alive']) . " still trade, \u{1F480} " . fmt_int($c['wallet']['dead']) . ' stopped';
            }
        }
        $l[] = '';
        $l[] = '<i>' . self::h($c['verdict']) . '</i>';
        if (!empty($c['created'])) {
            $l[] = '';
            $l[] = '<b>Other launches Coingecko confirms</b>';
            foreach (array_slice($c['created'], 0, 8) as $x) {
                $dot = $x['status'] === 'dead' ? "\u{1F480}" : ($x['status'] === 'alive' ? "\u{1F7E2}" : "\u{26AA}");
                $l[] = $dot . ' <b>' . self::h($x['symbol'] ? '$' . $x['symbol'] : $x['name']) . '</b>' . ($x['launchpad'] ? '  ·  ' . self::h($x['launchpad']) : '') . ($x['last_trade'] ? '  ·  last trade ' . fmt_ago($x['last_trade']) : '');
            }
        }
        $kb = array();
        if (!empty($c['created'])) {
            $row = array();
            foreach (array_slice($c['created'], 0, 4) as $x) {
                $row[] = self::b("\u{1FA99} " . self::cut($x['symbol'] ? '$' . $x['symbol'] : $x['name'], 14), 't:' . $x['address']);
                if (count($row) === 2) {
                    $kb[] = $row;
                    $row = array();
                }
            }
            if ($row) {
                $kb[] = $row;
            }
        }
        $kb[] = array(!empty($c['developer']) ? self::b("\u{1F45B} Creator wallet", 'wl:' . $c['developer']) : null, self::b("\u{2B05}\u{FE0F} Back to " . self::cut($sym, 16), 't:' . $mint));
        return array(implode("\n", $l) . self::foot(), self::kb($kb));
    }

    private static function wallet($chat, $addr)
    {
        $w = null;
        try {
            $w = WalletCheck::run($addr);
        } catch (Throwable $ex) {
            am_log('tg wallet ' . $addr . ': ' . $ex->getMessage());
        }
        $rc = null;
        try {
            $rc = Solana::scan($addr);
        } catch (Throwable $ex) {
            am_log('tg reclaim ' . $addr . ': ' . $ex->getMessage());
        }
        $l = array("\u{1F45B} <b>Wallet</b>  <code>" . self::h($addr) . '</code>', '');
        if ($w && empty($w['error'])) {
            $l[] = "\u{1F9EA} Traded <b>" . fmt_int($w['traded']) . '</b> Solana tokens' . ($w['analyzed'] < $w['traded'] ? '; the latest ' . fmt_int($w['analyzed']) . ' read:' : '');
            $l[] = "\u{1F7E2} <b>" . fmt_int($w['alive']) . "</b> still trade  ·  \u{1F480} <b>" . fmt_int($w['dead']) . '</b> stopped';
            if ($w['alive_rate'] !== null) {
                $l[] = "\u{1F4CA} " . Statements::share($w['alive_rate']) . ' of its tokens still trade' . ($w['baseline_alive_rate'] !== null ? ', against ' . Statements::share($w['baseline_alive_rate']) . ' across the census' : '');
            }
            $l[] = "\u{1F4B8} Realized " . self::usd($w['realized']) . '  ·  on paper ' . self::usd($w['unrealized']);
            if ($w['stuck_count']) {
                $l[] = "\u{1FAA6} " . self::usd($w['stuck_value']) . ' held in ' . fmt_int($w['stuck_count']) . ' token' . ($w['stuck_count'] == 1 ? '' : 's') . ' with almost no liquidity';
            }
        } else {
            $l[] = "\u{1F937} " . self::h($w && !empty($w['message']) ? $w['message'] : 'Coingecko has no Solana trading history for this address.');
        }
        $l[] = '';
        $kb = array();
        if ($rc && $rc['accounts'] > 0) {
            $sol = rtrim(rtrim(number_format($rc['sol'], 4, '.', ''), '0'), '.');
            $l[] = "\u{267B}\u{FE0F} <b>" . $sol . ' SOL</b> of rent sits in ' . fmt_int($rc['accounts']) . ' empty token account' . ($rc['accounts'] === 1 ? '' : 's') . '.';
            $l[] = 'Close them in ' . ($rc['batches'] > 1 ? fmt_int($rc['batches']) . ' signed transactions (up to ' . Solana::MAX_CLOSE . ' in each)' : 'one signed transaction') . ' and it goes back to the wallet. Only the owner can sign.';
            $kb[] = array(self::u("\u{267B}\u{FE0F} Reclaim " . $sol . ' SOL (Blink)', self::blink('/api/actions/reclaim')));
        } elseif ($rc) {
            $l[] = "\u{2728} No empty token accounts: no rent to reclaim.";
        } else {
            $l[] = "\u{267B}\u{FE0F} Solana RPC did not answer, so reclaimable SOL is unknown right now.";
        }
        $kb[] = array(self::u("\u{1F310} Full wallet check", am_abs('/wallet/' . $addr)), self::u("\u{267B}\u{FE0F} Reclaim page", am_abs('/reclaim')));
        $kb[] = array(self::b("\u{1F504} Refresh", 'wl:' . $addr), self::b("\u{2B05}\u{FE0F} Menu", 'm'));
        return array(implode("\n", $l) . self::foot(), self::kb($kb));
    }

    private static function watchlist($chat, $live = false)
    {
        self::tables();
        $st = Db::pdo()->prepare('SELECT mint, state FROM tg_watch WHERE chat_id = ? ORDER BY created');
        $st->execute(array($chat));
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $head = "\u{1F514} <b>" . (self::isGroup($chat) ? 'Group watchlist' : 'Watchlist') . '</b>  ·  ' . count($rows) . ' of ' . self::MAX_WATCH;
        if (!$rows) {
            return array($head . "\n\nNothing watched yet. Paste a token address, then tap \u{1F514} Watch on its card. Or send /watch &lt;address&gt;.",
                self::kb(array(array(self::b("\u{1F50E} Check a token", 'c'), self::b("\u{2B05}\u{FE0F} Menu", 'm')))));
        }
        $now = $live ? self::read(array_map(function ($r) { return $r['mint']; }, $rows)) : array();
        $l = array($head, '');
        $btn = array();
        foreach ($rows as $r) {
            $s = isset($now[$r['mint']]) ? $now[$r['mint']] : (json_decode((string) $r['state'], true) ?: array());
            $tag = !empty($s) ? self::tag($s) : am_short_addr($r['mint']);
            $dot = empty($s) ? "\u{26AA}" : (!empty($s['alive']) ? "\u{1F7E2}" : "\u{1F480}");
            $l[] = $dot . ' <b>' . self::h($tag) . '</b>  ·  ' . (empty($s) ? 'no data yet' : (!empty($s['alive']) ? 'trading' : 'no trade in 24h') . (!empty($s['grad']) ? " \u{1F393}" : '') . "  ·  \u{1F4A7} " . self::usd(isset($s['liq']) ? $s['liq'] : 0));
            $btn[] = self::b($dot . ' ' . self::cut($tag, 14), 't:' . $r['mint']);
        }
        $l[] = '';
        $l[] = '<i>' . ($live ? "\u{1F552} Live, " . gmdate('H:i') . ' UTC.' : 'As of the last check.') . ' This chat gets a message when one stops trading, trades again, graduates, drops under $1,000 of liquidity, or moves 50%.</i>';
        $kb = array_chunk($btn, 2);
        $kb[] = array(self::b("\u{1F504} Live refresh", 'lr'), self::b("\u{2B05}\u{FE0F} Menu", 'm'));
        return array(implode("\n", $l), self::kb($kb));
    }

    private static function changes($chat)
    {
        $c = Changes::data();
        $items = $c && !empty($c['items']) ? array_slice($c['items'], 0, 6) : array();
        $l = array("\u{1F4CA} <b>What changed on Solana</b>", '<i>Today against yesterday, by fixed rules. Every line has its numbers.</i>', '');
        foreach ($items as $it) {
            $e = $it['tone'] === 'up' ? "\u{1F4C8}" : ($it['tone'] === 'down' ? "\u{1F4C9}" : "\u{1F538}");
            $l[] = $e . ' <b>' . self::h($it['title']) . '</b>';
            $l[] = self::h(self::cut($it['text'], 230));
            $l[] = '';
        }
        if (!$items) {
            $l[] = "\u{1F634} A quiet day: nothing crossed the change thresholds.";
        }
        return array(rtrim(implode("\n", $l)) . self::foot($c ? $c['updated'] : null), self::kb(array(
            array(self::u("\u{1F310} All changes", am_abs('/changes')), self::b("\u{1F680} Why it moved", 'y')),
            array(self::b("\u{1F504} Refresh", 'x'), self::b("\u{2B05}\u{FE0F} Menu", 'm')),
        )));
    }

    private static function whyEmoji($kind)
    {
        $m = array('volume' => "\u{1F525}", 'own' => "\u{1F9ED}", 'market' => "\u{1F30A}", 'sector' => "\u{1F9E9}", 'trending' => "\u{1F4E3}",
            'listing' => "\u{1F195}", 'ath' => "\u{1F3D4}", 'pool' => "\u{1F6D2}", 'whales' => "\u{1F40B}");
        return isset($m[$kind]) ? $m[$kind] : "\u{1F539}";
    }

    private static function why($chat, $i = null)
    {
        $w = Why::data();
        $movers = $w && !empty($w['movers']) ? array_slice($w['movers'], 0, 9) : array();
        if (!$movers) {
            return array("\u{1F680} <b>Why it moved</b>\n\nNo Solana coin with a $5M+ market cap moved enough today to explain.", self::kb(array(array(self::b("\u{2B05}\u{FE0F} Menu", 'm')))));
        }
        $chg = function ($x) {
            return ($x >= 0 ? '+' : '-') . number_format(abs($x), 1) . '%';
        };
        if ($i === null || !isset($movers[$i])) {
            $l = array("\u{1F680} <b>Why it moved</b>", '<i>The biggest Solana moves of the last 24 hours, $5M+ market cap, with the reasons the data shows. SOL: ' . $chg($w['sol'] * 100) . '.</i>', '');
            $btn = array();
            foreach ($movers as $k => $m) {
                $dot = $m['ch24'] >= 0 ? "\u{1F7E2}" : "\u{1F534}";
                $l[] = ($k + 1) . '. ' . $dot . ' <b>$' . self::h($m['symbol']) . '</b> ' . $chg($m['ch24'] * 100) . ': ' . self::h($m['summary_lc']);
                $btn[] = self::b(($k + 1) . ' $' . self::cut($m['symbol'], 10), 'y:' . $k);
            }
            $kb = array_chunk($btn, 3);
            $kb[] = array(self::u("\u{1F310} Full page", am_abs('/why')), self::b("\u{2B05}\u{FE0F} Menu", 'm'));
            return array(implode("\n", $l) . self::foot($w['updated']), self::kb($kb));
        }
        $m = $movers[$i];
        $n = count($movers);
        $l = array(($m['ch24'] >= 0 ? "\u{1F7E2}" : "\u{1F534}") . ' <b>$' . self::h($m['symbol']) . '</b>  ' . self::h($m['name']),
            '<b>' . $chg($m['ch24'] * 100) . '</b> in 24 hours  ·  MC ' . self::usd($m['mcap']) . ($m['sector'] ? "  ·  \u{1F9E9} " . self::h($m['sector']) : ''), '');
        foreach ($m['reasons'] as $r) {
            $l[] = self::whyEmoji($r['kind']) . ' ' . self::h($r['text']);
        }
        $l[] = '';
        $l[] = '<i>No model writes these: every reason is a number from Coingecko data.</i>';
        $kb = array(
            array(self::b("\u{25C0}\u{FE0F}", 'y:' . (($i - 1 + $n) % $n)), self::b(($i + 1) . ' of ' . $n, 'y'), self::b("\u{25B6}\u{FE0F}", 'y:' . (($i + 1) % $n))),
            array(!empty($m['mint']) ? self::b("\u{1FA99} Token card", 't:' . $m['mint']) : null, self::u("\u{1F310} Coin page", am_abs('/coin/' . $m['id']))),
            array(self::b("\u{1F4CB} All movers", 'y'), self::b("\u{2B05}\u{FE0F} Menu", 'm')),
        );
        return array(implode("\n", $l) . self::foot($w['updated']), self::kb($kb));
    }

    private static function fact($chat)
    {
        $s = Statements::one(mt_rand(1, 999999));
        if (!$s) {
            return array("\u{1F4A1} No statements yet: the data is still loading.", self::kb(array(array(self::b("\u{2B05}\u{FE0F} Menu", 'm')))));
        }
        $post = $s['post'] . ' ' . $s['url'];
        $t = "\u{1F4A1} <b>One true statement</b>\n\n" . self::h($s['text']) . "\n\n\u{1F517} Source: <a href=\"" . self::h($s['url']) . '">' . self::h(ltrim($s['page'], '/')) . '</a>'
            . "\n<i>One of " . (int) $s['pool'] . ' statements built from today\'s data. Each one has a source page.</i>' . self::foot($s['as_of']);
        return array($t, self::kb(array(
            array(self::b("\u{1F3B2} Another one", 'f'), self::u("\u{1D54F} Post on X", 'https://x.com/intent/post?text=' . rawurlencode($post))),
            array(self::b("\u{2B05}\u{FE0F} Menu", 'm')),
        )));
    }

    /** One of the busiest recent launches in the census, by 24 hour volume. */
    private static function busyLaunch()
    {
        $pdo = Db::pdo();
        $max = (int) $pdo->query('SELECT MAX(created_ts) FROM tokens')->fetchColumn();
        $st = $pdo->prepare('SELECT address FROM tokens WHERE created_ts >= ? AND vol24 > 0 ORDER BY vol24 DESC LIMIT 12');
        $st->execute(array(max(time(), $max) - 86400));
        $list = $st->fetchAll(PDO::FETCH_COLUMN);
        if (!$list) {
            $st->execute(array($max - 3 * 86400));
            $list = $st->fetchAll(PDO::FETCH_COLUMN);
        }
        return $list ? $list[mt_rand(0, count($list) - 1)] : null;
    }

    private static function alertKb($mint, $watching)
    {
        return self::kb(array(
            array(self::b("\u{1FA99} Open card", 't:' . $mint), $watching ? self::b("\u{1F515} Stop alerts", 'ua:' . $mint) : self::b("\u{1F514} Watch again", 'wa:' . $mint)),
            array(self::u("\u{1F310} Full page", am_abs('/token/' . $mint))),
        ));
    }

    private static function digestKb($on)
    {
        return self::kb(array(
            array(self::u("\u{1F310} All changes", am_abs('/changes')), self::b("\u{1F680} Why it moved", 'y')),
            array($on ? self::b("\u{1F515} Turn off the digest", 'd0') : self::b("\u{1F4F0} Turn the digest back on", 'd1')),
        ));
    }

    // ------------------------------------------------------------------ conversation

    /**
     * Sends a menu and removes the chat's previous one, so commands replace instead of piling up. $screen is a
     * screen, or a function that builds one; with $slow set, a loading message goes out first and becomes the menu.
     */
    private static function panel($chat, $screen, $replyTo = null, $slow = null)
    {
        $row = self::row($chat);
        $opts = $replyTo ? array('reply_parameters' => array('message_id' => (int) $replyTo, 'allow_sending_without_reply' => true)) : array();
        if (is_callable($screen)) {
            $id = $slow !== null ? self::send($chat, self::loading($slow), null, $opts) : false;
            try {
                $screen = call_user_func($screen);
            } catch (Throwable $ex) {
                am_log('tg panel: ' . $ex->getMessage());
                $screen = self::oops('m');
            }
            if ($id && !self::editScreen($chat, $id, $screen)) {
                $id = false;
            }
        } else {
            $id = false;
        }
        if (!$id) {
            $id = self::sendScreen($chat, $screen, $opts);
        }
        if ($id) {
            if (!empty($row['panel']) && (int) $row['panel'] !== $id) {
                self::del($chat, (int) $row['panel']);
            }
            Db::pdo()->prepare('UPDATE tg_chats SET panel = ? WHERE chat_id = ?')->execute(array($id, $chat));
        }
        return $id;
    }

    /** A question in plain words: a loading reply first, then the answer in its place. */
    private static function askReply($chat, $q, $replyTo = null)
    {
        $id = self::send($chat, self::loading('live data'), null, $replyTo ? array('reply_parameters' => array('message_id' => (int) $replyTo, 'allow_sending_without_reply' => true)) : array());
        try {
            $s = Bot::ask($q);
        } catch (Throwable $ex) {
            am_log('tg ask: ' . $ex->getMessage());
            $s = self::oops('ask');
        }
        if (!$id || !self::editScreen($chat, $id, $s)) {
            self::sendScreen($chat, $s);
        }
    }

    /** A card for an address: a loading message first, then the token or wallet card in its place. */
    private static function lookup($chat, $addr, $replyTo = null, $notice = '', $quiet = false)
    {
        $id = self::send($chat, self::loading('this address'), null, $replyTo ? array('reply_parameters' => array('message_id' => (int) $replyTo, 'allow_sending_without_reply' => true)) : array());
        try {
            $type = Pages::addressType($addr);
            $s = $type === 'token' ? self::card($chat, $addr, $notice) : self::wallet($chat, $addr);
        } catch (Throwable $ex) {
            am_log('tg lookup ' . $addr . ': ' . $ex->getMessage());
            $s = self::oops('t:' . $addr);
        }
        if (!$id || !self::editScreen($chat, $id, $s)) {
            self::sendScreen($chat, $s);
        }
    }

    public static function handle($u)
    {
        try {
            // 40 actions per 10 minutes per Telegram user: one person cannot keep the bot busy for everyone or spend
            // the Coingecko key through it. Past it, buttons say so and other updates are dropped.
            $from = null;
            foreach (array('callback_query', 'inline_query', 'message') as $kind) {
                if (isset($u[$kind]['from']['id'])) {
                    $from = (int) $u[$kind]['from']['id'];
                }
            }
            if ($from !== null && self::$outbox === null && !am_rate('tg', 40, 600, 1, 'tg' . $from)) {
                if (isset($u['callback_query']['id'])) {
                    self::answer($u['callback_query']['id'], 'That is a lot of taps. Try again in a few minutes.');
                } elseif (isset($u['inline_query']['id'])) {
                    self::api('answerInlineQuery', array('inline_query_id' => $u['inline_query']['id'], 'results' => array(), 'cache_time' => 30));
                }
                return;
            }
            if (isset($u['callback_query'])) {
                self::onButton($u['callback_query']);
            } elseif (isset($u['inline_query'])) {
                self::api('answerInlineQuery', array('inline_query_id' => $u['inline_query']['id'], 'results' => Bot::inline($u['inline_query']), 'cache_time' => 60));
            } elseif (isset($u['my_chat_member'])) {
                self::onMember($u['my_chat_member']);
            } elseif (isset($u['message'])) {
                self::onMessage($u['message']);
            }
        } catch (Throwable $ex) {
            am_log('telegram handle: ' . $ex->getMessage());
        }
    }

    private static function onMember($u)
    {
        if (empty($u['chat']['id']) || (int) $u['new_chat_member']['user']['id'] !== self::botId()) {
            return;
        }
        $chat = (int) $u['chat']['id'];
        $new = $u['new_chat_member']['status'];
        $old = $u['old_chat_member']['status'];
        if (in_array($new, array('left', 'kicked'), true)) {
            self::forget($chat);
            return;
        }
        if (!in_array($u['chat']['type'], array('group', 'supergroup'), true)) {
            return;
        }
        self::remember($u['chat']);
        $bot = self::h(self::botName());
        if (in_array($old, array('left', 'kicked'), true)) {
            Db::pdo()->prepare('UPDATE tg_chats SET joined = ? WHERE chat_id = ?')->execute(array(time(), $chat));
            $notice = "\u{1F389} <b>Thanks for adding me!</b>\n" . ($new === 'administrator'
                ? "I am an admin here, so I answer every Solana token address people paste."
                : "\u{2B50} Make me an <b>admin</b> and I will answer every Solana token address people paste. Until then, use /check@" . $bot . ' &lt;address&gt; or reply to my messages.');
            self::panel($chat, self::home($chat, '', $notice));
        } elseif ($new === 'administrator' && $old !== 'administrator') {
            self::send($chat, "\u{2705} <b>Thanks for the admin rights!</b>\nI now answer every Solana token address pasted here with a survival card. Nothing else gets posted unless someone asks.");
        } elseif ($old === 'administrator' && $new !== 'administrator') {
            self::send($chat, "\u{2139}\u{FE0F} I am no longer an admin, so I only see commands now. Use /check@" . $bot . ' &lt;address&gt;, or make me an admin again.');
        }
    }

    private static function onMessage($m)
    {
        if (empty($m['chat']['id']) || $m['chat']['type'] === 'channel') {
            return;
        }
        $chat = (int) $m['chat']['id'];
        if (isset($m['migrate_to_chat_id'])) {
            self::migrate($chat, (int) $m['migrate_to_chat_id']);
            return;
        }
        $anon = isset($m['sender_chat']['id']) && (int) $m['sender_chat']['id'] === $chat;
        if (!empty($m['from']['is_bot']) && !$anon) {
            return;
        }
        $text = trim((string) (isset($m['text']) ? $m['text'] : (isset($m['caption']) ? $m['caption'] : '')));
        if ($text === '') {
            return;
        }
        self::remember($m['chat']);
        $group = self::isGroup($chat);
        $reply = $group ? (int) $m['message_id'] : null;
        $uid = isset($m['from']['id']) ? (int) $m['from']['id'] : 0;
        $name = !$group && isset($m['from']['first_name']) ? $m['from']['first_name'] : '';
        if ($text[0] === '/') {
            $parts = preg_split('/\s+/', $text, 2);
            $cmd = $parts[0];
            if (($at = strpos($cmd, '@')) !== false) {
                if (strcasecmp(substr($cmd, $at + 1), self::botName()) !== 0) {
                    return; // a command for another bot
                }
                $cmd = substr($cmd, 0, $at);
            }
            self::command($chat, strtolower($cmd), isset($parts[1]) ? trim($parts[1]) : '', $m, $reply, $uid, $name);
            return;
        }
        $addr = self::addressIn($text);
        if ($addr) {
            self::lookup($chat, $addr, $reply);
            return;
        }
        $toMe = isset($m['reply_to_message']['from']['id']) && (int) $m['reply_to_message']['from']['id'] === self::botId();
        if (!$group || $toMe) {
            self::askReply($chat, $text, $reply);
        }
    }

    private static function denied($chat, $reply)
    {
        self::send($chat, "\u{1F512} Only group admins can change this group's watchlist and digest.", null, $reply ? array('reply_parameters' => array('message_id' => $reply, 'allow_sending_without_reply' => true)) : array());
    }

    private static function command($chat, $cmd, $arg, $m, $reply, $uid, $name)
    {
        switch ($cmd) {
            case '/start':
                if ($arg !== '' && ($d = Bot::startData($arg)) !== null) {
                    self::panel($chat, function () use ($d, $chat, $name) {
                        $s = self::render($d, $chat, $name);
                        return $s ? $s : self::home($chat, $name);
                    }, $reply, self::slow($d));
                    return null;
                }
                if (strpos($arg, 'w_') === 0) {
                    return self::command($chat, '/watch', substr($arg, 2), $m, $reply, $uid, $name);
                }
                if ($arg === 'daily') {
                    return self::command($chat, '/daily', 'on', $m, $reply, $uid, $name);
                }
                $row = self::row($chat);
                if (self::isGroup($chat) && !empty($row['joined']) && time() - (int) $row['joined'] < 60) {
                    return null; // the welcome menu just went out
                }
                self::panel($chat, self::home($chat, $name), $reply);
                return null;
            case '/menu':
                self::panel($chat, self::home($chat, $name), $reply);
                return null;
            case '/how':
            case '/explore':
            case '/thread':
            case '/data':
            case '/tour':
            case '/survivors':
            case '/glossary':
                $map = array('/how' => 'hw', '/explore' => 'e', '/thread' => 'th', '/data' => 'dc', '/tour' => 'tour', '/survivors' => 'sv', '/glossary' => 'gl');
                $d = $map[$cmd];
                if ($cmd === '/thread' && $arg !== '' && isset(Statements::topics()[strtolower($arg)])) {
                    $d = 'th:' . strtolower($arg);
                }
                self::panel($chat, function () use ($d, $chat) {
                    return self::render($d, $chat);
                }, $reply, self::slow($d));
                return null;
            case '/ask':
                if ($arg === '') {
                    self::panel($chat, Bot::render('ask', '', $chat), $reply);
                } elseif (self::addressIn($arg)) {
                    self::lookup($chat, self::addressIn($arg), $reply);
                } else {
                    self::askReply($chat, $arg, $reply);
                }
                return null;
            case '/help':
                self::panel($chat, self::help($chat), $reply);
                return null;
            case '/check':
            case '/reclaim':
                $a = self::addressIn($arg);
                if ($a) {
                    self::lookup($chat, $a, $reply);
                } else {
                    self::panel($chat, self::prompt($chat, $cmd === '/reclaim' ? 'reclaim' : 'check'), $reply);
                }
                return null;
            case '/watch':
                $a = self::addressIn($arg);
                if (!$a) {
                    self::panel($chat, self::prompt($chat), $reply);
                    return null;
                }
                if (!self::canEdit($chat, $uid, $m)) {
                    self::denied($chat, $reply);
                    return null;
                }
                $r = self::watch($chat, $a);
                if (!$r[0]) {
                    self::send($chat, "\u{26A0}\u{FE0F} " . self::h($r[1]), null, $reply ? array('reply_parameters' => array('message_id' => $reply, 'allow_sending_without_reply' => true)) : array());
                    return null;
                }
                self::lookup($chat, $a, $reply, "\u{1F514} <b>" . self::h($r[1]) . "</b> This chat gets a message when it stops trading, trades again, graduates, drops under \$1,000 of liquidity, or moves 50%.");
                return null;
            case '/unwatch':
                $a = self::addressIn($arg);
                if ($a && !self::canEdit($chat, $uid, $m)) {
                    self::denied($chat, $reply);
                    return null;
                }
                if ($a) {
                    self::unwatch($chat, $a);
                }
                self::panel($chat, self::watchlist($chat), $reply);
                return null;
            case '/list':
                self::panel($chat, self::watchlist($chat), $reply);
                return null;
            case '/why':
                self::panel($chat, function () use ($chat) {
                    return self::why($chat);
                }, $reply, Cache::get('why_v1', Why::TTL) === null ? 'the biggest moves' : null);
                return null;
            case '/changes':
                self::panel($chat, function () use ($chat) {
                    return self::changes($chat);
                }, $reply, Cache::get('changes_v1', Changes::TTL) === null ? 'the day\'s changes' : null);
                return null;
            case '/fact':
                self::panel($chat, function () use ($chat) {
                    return self::fact($chat);
                }, $reply, Cache::get('stmt_bank_v1', 120) === null ? 'today\'s data' : null);
                return null;
            case '/daily':
                if (!self::canEdit($chat, $uid, $m)) {
                    self::denied($chat, $reply);
                    return null;
                }
                $a = strtolower($arg);
                $on = $a === 'on' ? true : ($a === 'off' ? false : empty(self::row($chat)['daily']));
                self::setDaily($chat, $on);
                self::panel($chat, self::home($chat, $name, $on ? "\u{1F4F0} <b>Daily digest on.</b> The day's biggest changes on Solana arrive once a day, after 00:30 UTC." : "\u{1F515} <b>Daily digest off.</b>"), $reply);
                return null;
            case '/stop':
                if (!self::canEdit($chat, $uid, $m)) {
                    self::denied($chat, $reply);
                    return null;
                }
                $old = self::row($chat);
                self::forget($chat);
                if (!empty($old['panel'])) {
                    self::del($chat, (int) $old['panel']);
                }
                self::send($chat, "\u{1F44B} <b>Done.</b> Nothing watched, no daily digest, nothing stored for this chat. /start brings me back.");
                return null;
            default:
                if (!self::isGroup($chat)) {
                    self::panel($chat, self::home($chat, $name, "\u{1F914} I do not know that command. Here is the menu."));
                }
                return null;
        }
    }

    private static function onButton($q)
    {
        $id = $q['id'];
        if (empty($q['message']['chat']['id']) || !isset($q['data'])) {
            self::answer($id, 'This message is too old. Send /menu.');
            return;
        }
        $chat = self::remember($q['message']['chat']);
        $mid = (int) $q['message']['message_id'];
        $uid = (int) $q['from']['id'];
        $name = !self::isGroup($chat) && isset($q['from']['first_name']) ? $q['from']['first_name'] : '';
        $p = explode(':', (string) $q['data'], 2);
        $act = $p[0];
        $arg = isset($p[1]) ? $p[1] : '';
        $data = (string) $q['data'];
        if (!in_array($act, array('w', 'wa', 'u', 'ua', 'd', 'd0', 'd1'), true)) {
            return self::show($id, $chat, $mid, function () use ($data, $chat, $name) {
                $s = self::render($data, $chat, $name);
                return $s ? $s : self::home($chat, $name, "\u{2139}\u{FE0F} That button is from an older version. Here is the menu.");
            }, self::slow($data), $act === 'tr' ? "\u{1F504} Updated" : '');
        }
        if (in_array($act, array('w', 'wa', 'u', 'ua'), true) && !am_is_solana_address($arg)) {
            self::answer($id);
            return;
        }
        // Buttons that change settings: private chats always, groups only for admins.
        if (!self::canEdit($chat, $uid)) {
            self::answer($id, "\u{1F512} Only group admins can change this group's watchlist and digest.", true);
            return;
        }
        switch ($act) {
            case 'w':
            case 'wa':
                $r = self::watch($chat, $arg);
                self::answer($id, ($r[0] ? "\u{1F514} " : "\u{26A0}\u{FE0F} ") . $r[1], !$r[0]);
                self::editKb($chat, $mid, $act === 'w' ? self::tokenKb($chat, $arg) : self::alertKb($arg, self::isWatching($chat, $arg)));
                return;
            case 'u':
            case 'ua':
                self::unwatch($chat, $arg);
                self::answer($id, "\u{1F515} Stopped watching it.");
                self::editKb($chat, $mid, $act === 'u' ? self::tokenKb($chat, $arg) : self::alertKb($arg, false));
                return;
            case 'd':
                $on = empty(self::row($chat)['daily']);
                self::setDaily($chat, $on);
                return self::show($id, $chat, $mid, function () use ($chat, $name) {
                    return self::home($chat, $name);
                }, null, $on ? "\u{1F4F0} Daily digest on: once a day after 00:30 UTC." : "\u{1F515} Daily digest off.");
            case 'd0':
            case 'd1':
                self::setDaily($chat, $act === 'd1');
                self::answer($id, $act === 'd1' ? "\u{1F4F0} Daily digest on." : "\u{1F515} Daily digest off.");
                self::editKb($chat, $mid, self::digestKb($act === 'd1'));
                return;
        }
        self::answer($id, 'This button is from an older version. Send /menu.');
    }

    /** Every read-only screen by its button data; deep links, inline mode and the web emulator use it too. */
    public static function render($data, $chat, $name = '')
    {
        $p = explode(':', (string) $data, 2);
        $act = $p[0];
        $arg = isset($p[1]) ? $p[1] : '';
        if (in_array($act, array('t', 'tr', 'k', 'cr', 'wl'), true) && !am_is_solana_address($arg)) {
            return null;
        }
        switch ($act) {
            case 'm':
                return self::home($chat, $name);
            case 'h':
                return self::help($chat);
            case 'c':
                return self::prompt($chat);
            case 'rc':
                return self::prompt($chat, 'reclaim');
            case 'r':
                $a = self::busyLaunch();
                return $a ? self::card($chat, $a, "\u{1F3B2} <b>One of the busiest launches of the last day</b>, by 24 hour volume in the census.") : self::prompt($chat);
            case 't':
                return self::card($chat, $arg);
            case 'tr':
                return self::card($chat, $arg, '', true);
            case 'k':
                return self::risk($chat, $arg);
            case 'cr':
                return self::creator($chat, $arg);
            case 'wl':
                return self::wallet($chat, $arg);
            case 'l':
                return self::watchlist($chat);
            case 'lr':
                return self::watchlist($chat, true);
            case 'x':
                return self::changes($chat);
            case 'y':
                return self::why($chat, $arg === '' ? null : (int) $arg);
            case 'f':
                return self::fact($chat);
        }
        return Bot::render($act, $arg, $chat);
    }

    /** What a screen is loading, when it may take a few seconds; null when it is ready. */
    public static function slow($data)
    {
        $p = explode(':', (string) $data, 2);
        $act = $p[0];
        $arg = isset($p[1]) ? $p[1] : '';
        switch ($act) {
            case 't':
            case 'k':
                return Cache::get('token_' . $arg, 120) === null ? 'the token' : null;
            case 'tr':
                return Cache::get('token_' . $arg, 30) === null ? 'the token' : null;
            case 'cr':
                return Cache::get('creator_v1_' . $arg, 3600) === null ? 'the creator wallet' : null;
            case 'wl':
                return Cache::get('wallet_' . $arg, 300) === null ? 'the wallet' : null;
            case 'r':
                return 'a launch';
            case 'lr':
                return 'the watchlist';
            case 'x':
                return Cache::get('changes_v1', Changes::TTL) === null ? 'the day\'s changes' : null;
            case 'y':
                return Cache::get('why_v1', Why::TTL) === null ? 'the biggest moves' : null;
            case 'f':
                return Cache::get('stmt_bank_v1', 120) === null ? 'today\'s data' : null;
        }
        return Bot::slow($act, $arg);
    }

    /** Answers a button and puts the new screen in the same message; a slow screen shows a loading state first. */
    private static function show($cqId, $chat, $mid, $build, $slow = null, $toast = '')
    {
        if ($slow !== null) {
            self::answer($cqId, $toast !== '' ? $toast : "\u{23F3} Reading " . $slow . '...');
            self::edit($chat, $mid, self::loading($slow), array());
        } else {
            self::answer($cqId, $toast);
        }
        try {
            $s = call_user_func($build);
        } catch (Throwable $ex) {
            am_log('tg screen: ' . $ex->getMessage());
            $s = self::oops('m');
        }
        if (!self::editScreen($chat, $mid, $s)) {
            self::sendScreen($chat, $s);
        }
        return null;
    }

    // ------------------------------------------------------------------ alerts and digest

    /** Current state of tokens, 30 per call. */
    public static function read($mints)
    {
        $out = array();
        foreach (array_chunk(array_values(array_unique($mints)), 30) as $chunk) {
            $r = CoinGecko::instance()->get('/onchain/networks/solana/tokens/multi/' . implode(',', $chunk), array('include_inactive_source' => 'true'), 0);
            foreach (isset($r['data']) ? $r['data'] : array() as $d) {
                $a = $d['attributes'];
                $addr = $a['address'];
                $out[$addr] = array(
                    'name' => Display::safeName(isset($a['name']) ? $a['name'] : ''),
                    'symbol' => Display::safeSymbol(isset($a['symbol']) ? $a['symbol'] : '', isset($a['name']) ? $a['name'] : ''),
                    'alive' => isset($a['volume_usd']['h24']) && am_num($a['volume_usd']['h24']) > 0,
                    'grad' => !empty($a['launchpad_details']['completed']),
                    'liq' => am_num(isset($a['total_reserve_in_usd']) ? $a['total_reserve_in_usd'] : 0),
                    'price' => am_num(isset($a['price_usd']) ? $a['price_usd'] : 0),
                );
            }
        }
        return $out;
    }

    /** Runs $fn only if no other process holds the named lock; otherwise returns 0 (another run is already sending). */
    private static function exclusive($name, $fn)
    {
        $fh = @fopen(AM_DATA . '/' . $name . '.lock', 'c');
        if (!$fh) {
            return $fn();
        }
        if (!flock($fh, LOCK_EX | LOCK_NB)) {
            fclose($fh);
            return 0;
        }
        try {
            return $fn();
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    /** Compare watched tokens with their last state and message the watchers. Returns messages sent. */
    public static function check($limit = 300)
    {
        return self::exclusive('alerts', function () use ($limit) {
            return self::checkNow($limit);
        });
    }

    public static function daily($force = false)
    {
        return self::exclusive('digest', function () use ($force) {
            return self::dailyNow($force);
        });
    }

    private static function checkNow($limit)
    {
        self::tables();
        // Each run checks the next $limit watches and then moves on, so a long list is covered in turns and the oldest
        // watches can never crowd out the newer ones.
        $off = max(0, (int) Db::meta('tg_watch_off', 0));
        $rows = Db::pdo()->query('SELECT chat_id, mint, state FROM tg_watch ORDER BY created, chat_id, mint LIMIT ' . (int) $limit . ' OFFSET ' . $off)->fetchAll(PDO::FETCH_ASSOC);
        Db::setMeta('tg_watch_off', count($rows) < (int) $limit ? 0 : $off + (int) $limit);
        if (!$rows && $off > 0) {
            $rows = Db::pdo()->query('SELECT chat_id, mint, state FROM tg_watch ORDER BY created, chat_id, mint LIMIT ' . (int) $limit)->fetchAll(PDO::FETCH_ASSOC);
        }
        if (!$rows) {
            return 0;
        }
        $now = self::read(array_map(function ($r) { return $r['mint']; }, $rows));
        $sent = 0;
        $upd = Db::pdo()->prepare('UPDATE tg_watch SET state = ? WHERE chat_id = ? AND mint = ?');
        foreach ($rows as $r) {
            if (!isset($now[$r['mint']])) {
                continue;
            }
            $old = json_decode((string) $r['state'], true) ?: array();
            $new = $now[$r['mint']];
            $new['alert_price'] = isset($old['alert_price']) && $old['alert_price'] > 0 ? $old['alert_price'] : ($old ? (isset($old['price']) ? $old['price'] : $new['price']) : $new['price']);
            $ev = array();
            if ($old) {
                if (!empty($old['alive']) && !$new['alive']) {
                    $ev[] = "\u{1F480} <b>Stopped trading</b>: no trade in the last 24 hours.";
                }
                if (empty($old['alive']) && $new['alive']) {
                    $ev[] = "\u{1F7E2} <b>Trading again</b> after a day without trades.";
                }
                if (empty($old['grad']) && $new['grad']) {
                    $ev[] = "\u{1F393} <b>Graduated</b> from its bonding curve to a DEX pool.";
                }
                if (isset($old['liq']) && $old['liq'] >= 1000 && $new['liq'] < 1000) {
                    $ev[] = "\u{1F4A7} <b>Under \$1,000 of liquidity</b> left (" . self::usd($new['liq']) . ').';
                }
                if ($new['alert_price'] > 0 && $new['price'] > 0) {
                    $k = $new['price'] / $new['alert_price'] - 1;
                    if (abs($k) >= 0.5) {
                        $ev[] = ($k > 0 ? "\u{1F680}" : "\u{1F4C9}") . ' <b>' . ($k > 0 ? '+' : '-') . round(abs($k) * 100) . '%</b> since the last alert, now ' . self::price($new['price']) . '.';
                        $new['alert_price'] = $new['price'];
                    }
                }
            }
            if ($ev) {
                $text = "\u{1F6A8} <b>Alert: " . self::h(self::tag($new)) . "</b>\n\n" . implode("\n", $ev)
                    . "\n\n\u{1F4B5} " . self::price($new['price']) . "  ·  \u{1F4A7} " . self::usd($new['liq']) . " liquidity\n<code>" . self::h($r['mint']) . '</code>' . self::foot(time());
                if (self::send((int) $r['chat_id'], $text, self::alertKb($r['mint'], true))) {
                    $sent++;
                }
            }
            $upd->execute(array(json_encode($new), $r['chat_id'], $r['mint']));
        }
        return $sent;
    }

    /** The digest text: the day's biggest changes, each with its numbers. */
    public static function digest()
    {
        $c = Changes::data();
        $l = array("\u{1F4F0} <b>What changed on Solana, " . gmdate('M j') . '</b>', '');
        foreach (array_slice($c && !empty($c['items']) ? $c['items'] : array(), 0, 5) as $it) {
            $e = $it['tone'] === 'up' ? "\u{1F4C8}" : ($it['tone'] === 'down' ? "\u{1F4C9}" : "\u{1F538}");
            $l[] = $e . ' <b>' . self::h($it['title']) . '</b>';
            $l[] = self::h(self::cut($it['text'], 230));
            $l[] = '';
        }
        if (count($l) === 2) {
            $l[] = "\u{1F634} A quiet day: nothing crossed the change thresholds.";
        }
        return rtrim(implode("\n", $l)) . self::foot($c ? $c['updated'] : null);
    }

    /** Once a UTC day, after 00:30: the day's biggest changes to every chat that asked for them. */
    private static function dailyNow($force)
    {
        self::tables();
        $today = gmdate('Y-m-d');
        if (!$force && (Db::meta('tg_daily_last', '') === $today || (int) gmdate('Gi') < 30)) {
            return 0;
        }
        Db::setMeta('tg_daily_last', $today);
        $chats = Db::pdo()->query('SELECT chat_id FROM tg_chats WHERE daily = 1')->fetchAll(PDO::FETCH_COLUMN);
        if (!$chats) {
            return 0;
        }
        $text = self::digest();
        $n = 0;
        foreach ($chats as $chat) {
            if (self::sendScreen((int) $chat, array($text, self::digestKb(true), self::banner()))) {
                $n++;
            }
        }
        return $n;
    }

    /** One step for the collector: read messages (unless bin/telegram.php is already polling), alerts, the digest. */
    public static function tick()
    {
        if (!self::enabled()) {
            return array('enabled' => false);
        }
        $out = array('enabled' => true);
        $loop = (int) Db::meta('tg_loop', 0) > time() - 90;
        foreach (array('updates' => 'poll', 'alerts' => 'check', 'daily' => 'daily') as $k => $m) {
            if ($m === 'poll' && ($loop || Db::meta('tg_mode', 'poll') === 'webhook')) {
                $out[$k] = $loop ? 'live loop' : 'webhook';
                continue;
            }
            try {
                $out[$k] = call_user_func(array('Alerts', $m));
            } catch (Throwable $ex) {
                am_log('alerts ' . $m . ': ' . $ex->getMessage());
            }
        }
        return $out;
    }

    public static function stats()
    {
        try {
            self::tables();
            $pdo = Db::pdo();
            return array(
                'chats' => (int) $pdo->query('SELECT COUNT(*) FROM tg_chats')->fetchColumn(),
                'groups' => (int) $pdo->query('SELECT COUNT(*) FROM tg_chats WHERE chat_id < 0')->fetchColumn(),
                'watching' => (int) $pdo->query('SELECT COUNT(*) FROM tg_watch')->fetchColumn(),
                'tokens' => (int) $pdo->query('SELECT COUNT(DISTINCT mint) FROM tg_watch')->fetchColumn(),
            );
        } catch (Throwable $ex) {
            return array('chats' => 0, 'groups' => 0, 'watching' => 0, 'tokens' => 0);
        }
    }
}
