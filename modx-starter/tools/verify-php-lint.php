<?php
/**
 * Syntax-check PHP files in tools/ and static snippets/plugins.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "verify-php-lint: CLI only\n");
    exit(1);
}

$starterRoot = dirname(__DIR__);
$projectRoot = basename($starterRoot) === 'modx-starter' ? dirname($starterRoot) : $starterRoot;
$root = $projectRoot;
$directories = [
    $starterRoot . '/tools',
    $projectRoot . '/assets/static/elements/snippets',
    $projectRoot . '/assets/static/elements/plugins',
];
$errors = [];
$checked = 0;

foreach ($directories as $directory) {
    $path = $directory;
    if (!is_dir($path)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
            continue;
        }

        $checked++;
        $command = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1';
        $lines = [];
        $status = 0;
        exec($command, $lines, $status);
        if ($status !== 0) {
            $errorLines = array_values(array_filter($lines, static function ($line): bool {
                return preg_match('/Parse error|Errors parsing|Fatal error|syntax error/i', $line) === 1;
            }));
            $errors[] = $file->getPathname() . ': ' . implode(' ', $errorLines ?: $lines);
        }
    }
}

if ($errors) {
    foreach ($errors as $error) {
        fwrite(STDERR, "[lint] ERROR {$error}\n");
    }
    exit(1);
}

echo "[lint] ok: {$checked} file(s)\n";
