<?php
// Errors go to the log, never into a page or an API response.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
// Shared bootstrap for the web front controller and the CLI collector.

define('AM_ROOT', dirname(__DIR__));
define('AM_DATA', AM_ROOT . '/data');
define('AM_VERSION', '2.5.1');

date_default_timezone_set('UTC');
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

spl_autoload_register(function ($class) {
    $file = AM_ROOT . '/app/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require AM_ROOT . '/app/helpers.php';

am_load_env(AM_ROOT . '/.env');

foreach (array(AM_DATA, AM_DATA . '/cache', AM_DATA . '/cache/cg') as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}
