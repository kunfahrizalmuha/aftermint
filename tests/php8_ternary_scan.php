<?php
// Flags `a ? b : c ? d : e` style chains (fatal at compile time in PHP 8). Pure `?:` chains are allowed.
$root = isset($argv[1]) ? $argv[1] : dirname(__DIR__);
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$files = 0;
$hits = array();
foreach ($it as $f) {
    $p = str_replace('\\', '/', $f->getPathname());
    if (substr($p, -4) !== '.php' || strpos($p, '/data/') !== false) {
        continue;
    }
    $files++;
    $t = token_get_all(file_get_contents($p));
    $st = array(array(0, false, false)); // per depth: pending '?', in else branch, last was short
    $n = count($t);
    for ($i = 0; $i < $n; $i++) {
        $tok = $t[$i];
        $s = is_array($tok) ? $tok[1] : $tok;
        $id = is_array($tok) ? $tok[0] : null;
        if ($id === T_WHITESPACE || $id === T_COMMENT || $id === T_DOC_COMMENT) {
            continue;
        }
        $d = count($st) - 1;
        if ($s === '(' || $s === '[' || $s === '{' || $id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) {
            $st[] = array(0, false, false);
            continue;
        }
        if ($s === ')' || $s === ']' || $s === '}') {
            if ($d > 0) {
                array_pop($st);
            }
            continue;
        }
        if ($s === ';' || $s === ',' || $id === T_DOUBLE_ARROW || $id === T_CLOSE_TAG || $id === T_OPEN_TAG || $id === T_OPEN_TAG_WITH_ECHO) {
            $st[$d] = array(0, false, false);
            continue;
        }
        if ($s === '?') {
            $j = $i + 1;
            while ($j < $n && is_array($t[$j]) && $t[$j][0] === T_WHITESPACE) {
                $j++;
            }
            $short = ($j < $n && $t[$j] === ':');
            if ($st[$d][1] && !($short && $st[$d][2])) {
                $line = 0;
                for ($k = $i; $k >= 0; $k--) {
                    if (is_array($t[$k])) {
                        $line = $t[$k][2];
                        break;
                    }
                }
                $hits[] = substr($p, strlen($root) + 1) . ':' . $line;
            }
            if ($short) {
                $st[$d] = array(0, true, true);
                $i = $j;
            } else {
                $st[$d][0]++;
                $st[$d][2] = false;
            }
            continue;
        }
        if ($s === ':' && $st[$d][0] > 0) {
            $st[$d][0]--;
            if ($st[$d][0] === 0) {
                $st[$d][1] = true;
            }
            continue;
        }
    }
}
echo "files $files, unparenthesized nested ternaries: " . (count($hits) ? "\n  " . implode("\n  ", $hits) : 'none') . "\n";
