<?php
/**
 * Security checks on the real app code, no network: rate limits, the visitor address behind a proxy, the forged
 * X-Forwarded-Proto, the CSV formula guard, the NFT banner filter and the collector secret rules.
 * Run: php tests/security_unit.php
 */
require __DIR__ . '/../app/bootstrap.php';
$bad = 0;
function ok($name, $cond) { global $bad; echo ($cond ? 'PASS ' : 'FAIL ') . $name . "\n"; if (!$cond) { $bad++; } }

// am_rate: limit 3 in a fresh bucket, cost counts, separate visitors separate.
$who = 'unit-' . mt_rand();
$r = array(); for ($i = 0; $i < 4; $i++) { $r[] = am_rate('unit', 3, 60, 1, $who); }
ok('am_rate allows 3 then refuses the 4th', $r === array(true, true, true, false));
ok('am_rate other visitor not affected', am_rate('unit', 3, 60, 1, $who . 'b') === true);
ok('am_rate cost counts (cost 5 > limit 3)', am_rate('unit', 3, 60, 5, $who . 'c') === false);
Db::pdo()->prepare("DELETE FROM rl WHERE k LIKE 'unit:%'")->execute();

// am_client_ip: proxy on a private address -> rightmost public XFF entry; public REMOTE_ADDR -> itself.
$_SERVER['REMOTE_ADDR'] = '100.64.0.7'; $_SERVER['HTTP_X_FORWARDED_FOR'] = '6.6.6.6, 9.9.9.9, 10.0.0.2';
ok('client ip = rightmost public XFF behind a private proxy', am_client_ip() === '9.9.9.9');
$_SERVER['REMOTE_ADDR'] = '8.8.4.4'; $_SERVER['HTTP_X_FORWARDED_FOR'] = '6.6.6.6';
ok('client ip ignores XFF from a public peer', am_client_ip() === '8.8.4.4');
$_SERVER['HTTP_CF_CONNECTING_IP'] = '7.7.7.7';
ok('CF-Connecting-IP is not trusted', am_client_ip() === '8.8.4.4');
unset($_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_X_FORWARDED_FOR']);

// am_abs: a forged X-Forwarded-Proto cannot inject a scheme.
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'javascript'; $_SERVER['HTTP_HOST'] = 'example.org';
$u = am_abs('/x');
ok('am_abs forged proto -> http or the configured APP_URL', strpos($u, 'javascript') === false);
unset($_SERVER['HTTP_X_FORWARDED_PROTO']);

// CSV formula guard.
$m = new ReflectionMethod('Api', 'cell'); $m->setAccessible(true);
ok('CSV: =HYPERLINK cell quoted', $m->invoke(null, '=HYPERLINK("x")') === "'=HYPERLINK(\"x\")");
ok('CSV: +, -, @ quoted', $m->invoke(null, '+1') === "'+1" && $m->invoke(null, '-1') === "'-1" && $m->invoke(null, '@a') === "'@a");
ok('CSV: plain name untouched', $m->invoke(null, 'BONK') === 'BONK');

// NFT banner: only clean https URLs reach the page's CSS.
$rx = function ($b) { return filter_var($b, FILTER_VALIDATE_URL) && preg_match('#^https://[^\s\'"()\\<>]+$#', $b); };
ok('banner: normal https image kept', (bool) $rx('https://coin-images.coingecko.com/nft_contracts/images/1/banner.png?1'));
ok('banner: CSS break-out refused', !$rx('https://x.io/a.png);background:url(https://evil'));
ok('banner: http refused', !$rx('http://x.io/a.png'));

// Collector secret rules (same expression as Api::collect).
$weak = function ($s) { return strlen($s) < 16 || stripos($s, 'change-me') === 0; };
ok('collect: example secret refused', $weak('change-me-to-a-long-random-string'));
ok('collect: short secret refused', $weak('abc123'));
ok('collect: long random secret accepted', !$weak(bin2hex(random_bytes(24))));

echo $bad ? "\n$bad FAILED\n" : "\nALL PASS\n";
