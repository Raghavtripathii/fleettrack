<?php
declare(strict_types=1);

$roots = [dirname(__DIR__) . '/app', dirname(__DIR__) . '/bin', dirname(__DIR__) . '/config', dirname(__DIR__) . '/public'];
$files = [];
foreach ($roots as $root) {
    if (!is_dir($root)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}
$failed = false;
foreach ($files as $file) {
    passthru(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file), $code);
    if ($code !== 0) {
        $failed = true;
    }
}
exit($failed ? 1 : 0);
