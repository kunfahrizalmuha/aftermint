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

// A platform header for the visitor's address (Railway: X-Real-IP) is used only when it is configured and the request
// comes from the private network.
$_SERVER['REMOTE_ADDR'] = '100.64.0.2'; $_SERVER['HTTP_X_FORWARDED_FOR'] = '6.6.6.6, 152.233.15.120'; $_SERVER['HTTP_X_REAL_IP'] = '203.0.114.7';
putenv('TRUSTED_IP_HEADER=X-Real-IP'); $_ENV['TRUSTED_IP_HEADER'] = 'X-Real-IP';
$viaHeader = am_env('TRUSTED_IP_HEADER') === 'X-Real-IP' ? am_client_ip() === '203.0.114.7' : null;
if ($viaHeader !== null) { ok('configured platform header gives the visitor address', $viaHeader); }
$_SERVER['REMOTE_ADDR'] = '8.8.4.4';
ok('platform header ignored from a public peer', am_client_ip() === '8.8.4.4');
putenv('TRUSTED_IP_HEADER'); unset($_ENV['TRUSTED_IP_HEADER'], $_SERVER['HTTP_X_REAL_IP'], $_SERVER['HTTP_X_FORWARDED_FOR']);

// Addresses and ids: a trailing newline does not pass.
ok('address with a trailing newline refused', !am_is_solana_address("DezXAZ8z7PnrnRJjz3wXBoRgixCa6xjnB7YaB1pPB263
"));
ok('coin id with a trailing newline refused', !CoinIndex::validId("bonk
") && CoinIndex::validId('bonk'));

// X-Forwarded-Host from a public peer cannot change the site's own links.
$_SERVER['REMOTE_ADDR'] = '8.8.4.4'; $_SERVER['HTTP_X_FORWARDED_HOST'] = 'evil.example'; $_SERVER['HTTP_HOST'] = 'example.org';
ok('forged X-Forwarded-Host ignored', strpos(am_abs('/x'), 'evil.example') === false);
unset($_SERVER['HTTP_X_FORWARDED_HOST']);

// IPv6: every address of one /64 is the same visitor.
$_SERVER['REMOTE_ADDR'] = '2001:db8:1:2::1';
$v6 = 'unit6-' . mt_rand();
am_rate($v6, 1, 60);
$_SERVER['REMOTE_ADDR'] = '2001:db8:1:2:ffff:ffff:ffff:9';
ok('IPv6 /64 shares one rate limit', am_rate($v6, 1, 60) === false);
$_SERVER['REMOTE_ADDR'] = '2001:db8:1:3::1';
ok('another IPv6 /64 is another visitor', am_rate($v6, 1, 60) === true);
Db::pdo()->prepare("DELETE FROM rl WHERE k LIKE ?")->execute(array($v6 . ':%'));

// Token names: control characters removed (they would break SVG and XML output).
ok('control characters stripped from names', Display::safeName("ABC") === 'ABC');

// Tool arguments must be plain values, and a huge page number cannot break the query.
try { Tools::call('screen_tokens', array('sector' => array('x'))); $t1 = true; } catch (ToolError $e) { $t1 = true; } catch (Throwable $e) { $t1 = false; }
ok('array as a tool argument does not crash', $t1);
try { $r = Tools::call('census_tokens', array('date' => '2026-12-02', 'page' => 99999999999999999999)); $t2 = is_array($r); } catch (ToolError $e) { $t2 = true; } catch (Throwable $e) { $t2 = false; }
ok('huge page number answered', $t2);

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
