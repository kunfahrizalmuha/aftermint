<?php
// Front controller. Every request that is not a real file lands here (see .htaccess).
// Also works as the router of PHP's built-in server: php -S 127.0.0.1:8000 index.php

if (PHP_SAPI === 'cli-server') {
    $static = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    if (strpos($static, '/assets/') === 0 && strpos($static, '..') === false && is_file(__DIR__ . $static)) {
        return false; // let the built-in server send the file
    }
}

require __DIR__ . '/app/bootstrap.php';

// Query values are plain text: arrays become empty, control characters (a stray newline, a null byte) are removed.
foreach ($_GET as $k => $v) {
    $_GET[$k] = is_array($v) ? '' : preg_replace('/[[:cntrl:]]/', '', (string) $v);
}

$uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
$path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
$base = am_base();
if ($base !== '' && strpos($path, $base) === 0) {
    $path = substr($path, strlen($base));
}
$path = '/' . trim(preg_replace('/[[:cntrl:]]/', '', $path), '/');
if ($path !== '/' && substr($path, -10) === '/index.php') {
    $path = substr($path, 0, -10) ?: '/';
}
if ($path === '/index.php') {
    $path = '/';
}

// No route takes a large body: the biggest real one is a Telegram update or an MCP batch, a few kilobytes.
$bodyLen = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : (isset($_SERVER['HTTP_CONTENT_LENGTH']) ? (int) $_SERVER['HTTP_CONTENT_LENGTH'] : 0);
if ($bodyLen > 262144) {
    am_json(array('error' => 'too_large', 'message' => 'Request body too large.'), 413);
}

try {
    Router::dispatch($path);
} catch (Throwable $ex) {
    if ($ex instanceof ApiError && $ex->status === 429) {
        // This visitor is over the lookup budget and nothing cached could stand in.
        header('Retry-After: 60');
        if (strpos($path, '/api/') === 0) {
            am_json(array('error' => 'busy', 'message' => 'Too many new lookups in a short time. Wait a minute and try again.'), 429);
        }
        http_response_code(429);
        View::page('error', array('message' => 'That is a lot of new lookups in a short time. Wait a minute and try again.'), array(
            'title' => 'Slow down | Aftermint',
            'description' => 'Too many requests.',
            'noindex' => true,
        ));
        exit;
    }
    am_log('web error on ' . $path . ': ' . $ex->getMessage());
    if (strpos($path, '/api/') === 0) {
        am_json(array('error' => 'Something failed on our side. Try again in a minute.'), 500);
    }
    http_response_code(500);
    View::page('error', array('message' => 'Something failed on our side while building this page. Try again in a minute.'), array(
        'title' => 'Something went wrong | Aftermint',
        'description' => 'An error occurred.',
        'noindex' => true,
    ));
}
