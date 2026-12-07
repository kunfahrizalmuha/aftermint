<?php
// Writes a consistent single-file copy of the database, safe while the site, bot and collector run.
//   php bin/export.php                 writes data/export/aftermint.sqlite
//   php bin/export.php --to=/path/x    writes there instead
// Used to move the census to a server: copy that file to data/aftermint.sqlite on the other machine.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';
@set_time_limit(0);

$opts = getopt('', array('to:'));
$to = isset($opts['to']) ? $opts['to'] : AM_DATA . '/export/aftermint.sqlite';
if (!is_dir(dirname($to)) && !@mkdir(dirname($to), 0775, true)) {
    fwrite(STDERR, "Cannot create " . dirname($to) . "\n");
    exit(1);
}
if (is_file($to) && !@unlink($to)) {
    fwrite(STDERR, "Cannot replace $to\n");
    exit(1);
}

$t = microtime(true);
$pdo = Db::pdo();
// VACUUM INTO (SQLite 3.27+) reads one snapshot and writes a compact copy with no -wal file.
$pdo->exec('VACUUM INTO ' . $pdo->quote($to));

$copy = new PDO('sqlite:' . $to);
$copy->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$ok = $copy->query('PRAGMA integrity_check')->fetchColumn();
$tokens = (int) $copy->query('SELECT COUNT(*) FROM tokens')->fetchColumn();
$copy = null;

printf("%s: %s MB, %s tokens, integrity %s, %.1fs\n", $to, number_format(filesize($to) / 1048576, 1), number_format($tokens), $ok, microtime(true) - $t);
exit($ok === 'ok' ? 0 : 1);
