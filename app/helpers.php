<?php
// Small global helpers. PHP 7.2 compatible on purpose (XAMPP ships 7.2).

function am_load_env($file)
{
    if (!is_file($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));
        if (strlen($val) > 1 && ($val[0] === '"' || $val[0] === "'") && substr($val, -1) === $val[0]) {
            $val = substr($val, 1, -1);
        }
        if (getenv($key) === false) {
            putenv($key . '=' . $val);
            $_ENV[$key] = $val;
        }
    }
}

function am_env($key, $default = null)
{
    $v = getenv($key);
    if ($v === false || $v === '') {
        return $default;
    }
    return $v;
}

function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function am_is_cli()
{
    return PHP_SAPI === 'cli';
}

/** Base path the app is mounted at, for example "/aftermint" or "". */
function am_base()
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    if (am_is_cli()) {
        return $base = '';
    }
    $dir = str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/'));
    $base = rtrim($dir, '/');
    if ($base === '.') {
        $base = '';
    }
    return $base;
}

function am_url($path = '/')
{
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . $path;
    }
    return am_base() . $path;
}

function am_asset($path)
{
    $file = AM_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : AM_VERSION;
    return am_url('/assets/' . ltrim($path, '/')) . '?v=' . $v;
}

/** Absolute origin plus base, used for canonical links, OG tags and the sitemap. */
function am_abs($path = '/')
{
    $app = am_env('APP_URL');
    if ($app) {
        return rtrim($app, '/') . ($path === '/' ? '/' : '/' . ltrim($path, '/'));
    }
    $proto = 'http';
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $proto = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) === 'https' ? 'https' : 'http';
    } elseif (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        $proto = 'https';
    }
    // X-Forwarded-Host only counts when a proxy on a private network sent the request; a visitor cannot set the
    // site's own links by sending the header. Set APP_URL on a public server and none of this is used.
    $peer = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $proxied = $peer !== '' && !filter_var($peer, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    $host = $proxied && isset($_SERVER['HTTP_X_FORWARDED_HOST']) ? $_SERVER['HTTP_X_FORWARDED_HOST'] : (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost');
    $host = preg_replace('/[^a-z0-9\.\-:]/i', '', $host);
    return $proto . '://' . $host . am_url($path);
}

/**
 * The visitor's address. When the request comes from a proxy on a private network (Railway's edge, a local reverse
 * proxy), the proxy appends the address it saw to X-Forwarded-For: the rightmost public entry is that one, so a client
 * cannot pick its own address by sending the header itself.
 */
function am_client_ip()
{
    $isPublic = function ($ip) {
        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
            && !preg_match('/^100\.(6[4-9]|[7-9][0-9]|1[01][0-9]|12[0-7])\./', $ip);
    };
    $remote = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    // Some platforms rewrite X-Forwarded-For so that its last entry is their own edge server, and give the visitor's
    // address in a header of their own that they overwrite on every request (Railway: X-Real-IP). TRUSTED_IP_HEADER
    // names that header; the Railway container sets it. It only counts when the request comes from the private network.
    $trusted = (string) am_env('TRUSTED_IP_HEADER', '');
    if ($trusted !== '' && !$isPublic($remote)) {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $trusted));
        if (!empty($_SERVER[$key]) && $isPublic(trim((string) $_SERVER[$key]))) {
            return trim((string) $_SERVER[$key]);
        }
    }
    if (!$isPublic($remote) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        foreach (array_reverse(array_map('trim', explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']))) as $ip) {
            if ($isPublic($ip)) {
                return $ip;
            }
        }
    }
    return $remote !== '' ? $remote : 'unknown';
}

/**
 * A lookup refused because this visitor is over the Coingecko budget is not a missing token and not a Coingecko
 * outage: it goes on to the front controller, which answers "slow down, try again in a minute" (429). Pages that
 * catch errors to show their own message call this first.
 */
function am_rethrow_busy($ex)
{
    if ($ex instanceof ApiError && $ex->status === 429) {
        throw $ex;
    }
}

/**
 * What kind of trusted work this web request does, once its secret has been checked: "collector" (census work from
 * /api/collect or /api/tick, counted with the collector's Coingecko calls) or "bot" (a Telegram webhook update: many
 * people arrive from Telegram's few addresses, so there is no per-address budget). Empty for page views and the API.
 */
function am_internal($set = null)
{
    static $kind = '';
    if ($set !== null) {
        $kind = (string) $set;
    }
    return $kind;
}

/**
 * Allows $limit units per $window seconds for this visitor in a named bucket. Counters live in SQLite (one row per
 * visitor and bucket, old rows pruned), so a flood of addresses cannot create files. Fails open if the database is busy.
 */
function am_rate($bucket, $limit, $window, $cost = 1, $who = null)
{
    if ($who === null) {
        $who = am_client_ip();
        // One IPv6 customer owns a whole /64, so the first half of the address is the visitor.
        $bin = strpos($who, ':') !== false ? @inet_pton($who) : false;
        if ($bin !== false && strlen($bin) === 16) {
            $who = 'v6:' . bin2hex(substr($bin, 0, 8));
        }
    }
    $k = $bucket . ':' . substr(sha1((string) $who), 0, 16);
    $now = time();
    try {
        $p = Db::pdo();
        $p->prepare('INSERT INTO rl (k, n, until) VALUES (?, ?, ?) ON CONFLICT(k) DO UPDATE SET n = CASE WHEN until <= ? THEN ? ELSE n + ? END, until = CASE WHEN until <= ? THEN ? ELSE until END')
            ->execute(array($k, $cost, $now + $window, $now, $cost, $cost, $now, $now + $window));
        $st = $p->prepare('SELECT n FROM rl WHERE k = ?');
        $st->execute(array($k));
        $n = (int) $st->fetchColumn();
        $st->closeCursor();
        if (mt_rand(1, 200) === 1) {
            $p->prepare('DELETE FROM rl WHERE until < ?')->execute(array($now));
        }
        return $n <= $limit;
    } catch (Throwable $ex) {
        return true;
    }
}

function am_json($data, $status = 200, $maxAge = 0)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    if ($maxAge > 0) {
        header('Cache-Control: public, max-age=' . (int) $maxAge);
    } else {
        header('Cache-Control: no-store');
    }
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

/** Solana base58 public key check (32 bytes, 32 to 44 chars). */
function am_is_solana_address($s)
{
    return is_string($s) && preg_match('/^[1-9A-HJ-NP-Za-km-z]{32,44}\z/', $s) === 1;
}

function am_num($v)
{
    if ($v === null || $v === '') {
        return null;
    }
    return is_numeric($v) ? (float) $v : null;
}

function am_ts($iso)
{
    if (!$iso) {
        return null;
    }
    $t = strtotime($iso);
    return $t === false ? null : $t;
}

// ---- Number and time formatting (server side mirror of assets/js/app.js) ----

function fmt_int($n)
{
    return number_format((float) $n, 0, '.', ',');
}

function fmt_pct($p, $digits = 1)
{
    if ($p === null) {
        return 'pending';
    }
    $v = $p * 100;
    if ($v > 0 && $v < 0.1 && $digits < 2) {
        return '<0.1%';
    }
    return number_format($v, $digits) . '%';
}

function fmt_usd($v, $compact = true)
{
    if ($v === null) {
        return 'not listed';
    }
    $a = abs($v);
    $sign = $v < 0 ? "-" : '';
    if ($compact && $a >= 1e9) {
        return $sign . '$' . number_format($a / 1e9, 2) . 'B';
    }
    if ($compact && $a >= 1e6) {
        return $sign . '$' . number_format($a / 1e6, 2) . 'M';
    }
    if ($compact && $a >= 1e4) {
        return $sign . '$' . number_format($a / 1e3, 1) . 'K';
    }
    if ($a >= 1) {
        return $sign . '$' . number_format($a, 2);
    }
    if ($a == 0) {
        return '$0';
    }
    // Under a millionth of a dollar, six decimals would print "$0": keep three significant digits instead.
    if ($a < 0.000001) {
        return $sign . '$' . rtrim(rtrim(number_format($a, (int) min(14, 2 - floor(log10($a)))), '0'), '.');
    }
    return $sign . '$' . rtrim(rtrim(number_format($a, 6), '0'), '.');
}

/** Duration in whole units, no decimals: 45 sec, 12 min, 3 h 20 min, 3 days 4 h. */
/**
 * Ages of a week or more in the unit people use: "3.9 years", "5 months", "12 days". Null below a week, where hours
 * still matter. One rule for every duration on the site (fmt_dur, fmt_dur_whole and the same helper in app.js).
 */
function am_long_age($s)
{
    $d = floor($s / 86400);
    if ($d >= 365) {
        return number_format($s / 31557600, 1) . ' years';
    }
    if ($d >= 60) {
        return floor($s / 2629800) . ' months';
    }
    if ($d >= 7) {
        return $d . ' days';
    }
    return null;
}

function fmt_dur_whole($s)
{
    if ($s === null) {
        return 'pending';
    }
    $s = (int) max(0, round($s));
    if ($s < 60) {
        return $s . ' sec';
    }
    if ($s < 3600) {
        return floor($s / 60) . ' min';
    }
    if ($s < 86400) {
        $h = floor($s / 3600);
        $m = floor(($s % 3600) / 60);
        return $h . ' h' . ($m ? ' ' . $m . ' min' : '');
    }
    if (($long = am_long_age($s)) !== null) {
        return $long;
    }
    $d = floor($s / 86400);
    $h = floor(($s % 86400) / 3600);
    return $d . ($d == 1 ? ' day' : ' days') . ($h ? ' ' . $h . ' h' : '');
}

/** Whole dollars with thousands separators, no cents. */
function fmt_usd_whole($v)
{
    if ($v === null) {
        return 'not listed';
    }
    if (abs($v) < 1) {
        return $v == 0 ? '$0' : '<$1';
    }
    return ($v < 0 ? "-" : '') . '$' . number_format(abs($v), 0, '.', ',');
}

/** Short whole dollars: $850, $60K, $193M, no decimals. */
function fmt_usd_short($v)
{
    if ($v === null) {
        return 'not listed';
    }
    $a = abs($v);
    if ($a >= 1e9) {
        return '$' . round($a / 1e9) . 'B';
    }
    if ($a >= 1e6) {
        return '$' . round($a / 1e6) . 'M';
    }
    if ($a >= 1e4) {
        return '$' . round($a / 1e3) . 'K';
    }
    return fmt_usd_whole($v);
}

/** Whole percent, "<1%" for small non-zero shares. */
function fmt_pct_whole($p)
{
    if ($p === null) {
        return 'pending';
    }
    $v = $p * 100;
    if ($v > 0 && $v < 1) {
        return '<1%';
    }
    return round($v) . '%';
}

/** Half-life of a census group: the median, "over 3 days" when more than half still trade, or pending. */
function fmt_hl($s)
{
    if (isset($s['half_life']) && $s['half_life'] !== null) {
        return fmt_dur($s['half_life']);
    }
    if (!empty($s['half_life_over'])) {
        return 'over ' . fmt_dur($s['half_life_over']);
    }
    return 'pending';
}

/** Human duration from seconds: 45 sec, 12 min, 3.4 h, 2.1 days. */
/** A duration in words, at most two parts: "1 day", "2 weeks", "1 hour and 30 minutes". Else as fmt_dur. */
function fmt_span($s)
{
    $s = (int) round(max(0, (float) $s));
    $parts = array();
    $left = $s;
    foreach (array(array(604800, 'week'), array(86400, 'day'), array(3600, 'hour'), array(60, 'minute'), array(1, 'second')) as $u) {
        if ($left >= $u[0]) {
            $n = (int) floor($left / $u[0]);
            $left -= $n * $u[0];
            $parts[] = $n . ' ' . $u[1] . ($n === 1 ? '' : 's');
        }
    }
    if (!$parts || count($parts) > 2) {
        return fmt_dur($s);
    }
    return implode(' and ', $parts);
}

function fmt_dur($s)
{
    if ($s === null) {
        return 'pending';
    }
    $s = max(0, (float) $s);
    if ($s < 60) {
        return round($s) . ' sec';
    }
    $one = function ($v) {
        return $v < 10 ? preg_replace('/\.0$/', '', number_format($v, 1)) : (string) round($v);
    };
    if ($s < 3600) {
        return $one($s / 60) . ' min';
    }
    if ($s < 86400 * 2) {
        return $one($s / 3600) . ' h';
    }
    if (($long = am_long_age($s)) !== null) {
        return $long;
    }
    return $one($s / 86400) . ' days';
}

function fmt_date($ts)
{
    return gmdate('M j, Y', (int) $ts);
}

function fmt_datetime($ts)
{
    return gmdate('M j, H:i', (int) $ts) . ' UTC';
}

function fmt_ago($ts, $now = null)
{
    $now = $now ?: time();
    $d = max(0, $now - (int) $ts);
    if ($d < 60) {
        return 'just now';
    }
    if ($d < 3600) {
        return floor($d / 60) . ' min ago';
    }
    if ($d < 86400) {
        return floor($d / 3600) . ' h ago';
    }
    $days = (int) floor($d / 86400);
    return $days === 1 ? '1 day ago' : $days . ' days ago';
}

function am_short_addr($a, $head = 4, $tail = 4)
{
    if (strlen($a) <= $head + $tail + 1) {
        return $a;
    }
    return substr($a, 0, $head) . '...' . substr($a, -$tail);
}

function am_log($msg)
{
    $line = '[' . gmdate('Y-m-d H:i:s') . '] ' . $msg . "\n";
    if (am_is_cli()) {
        fwrite(STDOUT, $line);
    }
    @file_put_contents(AM_DATA . '/collector.log', $line, FILE_APPEND);
}

/** Signed whole percent of a fraction: +12%, -5%, 0%. "pending" when unknown. */
function fmt_chg($x, $digits = 0)
{
    if ($x === null) {
        return 'pending';
    }
    $v = round($x * 100, $digits);
    if ($v == 0) {
        return abs($x) < 0.0005 ? '0%' : ($x > 0 ? '+<1%' : "-<1%");
    }
    return ($v > 0 ? '+' : "-") . number_format(abs($v), $digits) . '%';
}

/** CSS class for a signed change. */
function tone($x)
{
    return $x === null || abs($x) < 0.0005 ? '' : ($x > 0 ? 'is-up' : 'is-down');
}
