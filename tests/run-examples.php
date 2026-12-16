<?php

/*
 * GouveaTech Brazilian Data
 * Copyright (c) 2026 Angelo Gouvêa
 * SPDX-License-Identifier: MIT
 *
 * Runs every file in examples/ and compares its output with the "Expected output" comment at
 * its end. Needs only PHP and the Composer autoloader (no PHPUnit), so CI can also run it on a
 * PHP build without mbstring. Exit code 0 when every example matches.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$failures = 0;
$examples = glob($root . '/examples/*.php') ?: [];
if ($examples === []) {
    fwrite(STDERR, "No examples found.\n");
    exit(1);
}

foreach ($examples as $path) {
    $code = str_replace("\r\n", "\n", (string) file_get_contents($path));
    if (preg_match('~/\* Expected output:\n(.*?)\*/\s*\z~s', $code, $match) !== 1) {
        fwrite(STDERR, basename($path) . ": no expected output comment\n");
        $failures++;
        continue;
    }
    // Started with "php -n" (no ini file): run the examples the same way.
    $noIni = php_ini_loaded_file() === false ? ['-n'] : [];
    $process = proc_open([PHP_BINARY, ...$noIni, '-d', 'error_reporting=-1', $path], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        fwrite(STDERR, basename($path) . ": could not start PHP\n");
        exit(1);
    }
    $output = str_replace("\r\n", "\n", (string) stream_get_contents($pipes[1]));
    $errors = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);
    if ($status !== 0 || $errors !== '' || $output !== $match[1]) {
        fwrite(STDERR, sprintf("%s: FAILED (exit %d)\n--- expected\n%s--- actual\n%s%s\n", basename($path), $status, $match[1], $output, $errors));
        $failures++;
        continue;
    }
    echo basename($path), ": ok\n";
}

echo 'extensions: ', implode(', ', array_intersect(['ctype', 'intl', 'mbstring', 'iconv'], get_loaded_extensions())) ?: 'none of ctype, intl, mbstring, iconv', "\n";
exit($failures === 0 ? 0 : 1);
