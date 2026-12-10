<?php
/**
 * Entry point for the starter bootstrap.
 * Skeleton stage 3: applies settings, fenom, media-sources, ClientConfig,
 * content types, resources and TVs.
 */

$root = dirname(__DIR__);
$envFile = $root . '/.env';
if (!is_file($envFile)) {
    fwrite(STDERR, "site-bootstrap: .env not found\n");
    exit(1);
}

$env = parse_ini_file($envFile, false, INI_SCANNER_RAW);
foreach ($env as $key => $value) {
    if (getenv($key) === false) {
        putenv($key . '=' . $value);
    }
}

require __DIR__ . '/bootstrap/lib.php';

$steps = ['settings', 'fenom', 'media-sources', 'clientconfig', 'content-types', 'resources', 'tvs'];
foreach ($steps as $step) {
    $file = __DIR__ . '/bootstrap/' . $step . '.php';
    echo "[site-bootstrap] {$step}\n";
    if (!is_file($file)) {
        fwrite(STDERR, "missing bootstrap step: {$file}\n");
        exit(1);
    }
    // TODO (stage 3): require MODX and apply the returned config.
}

echo "[site-bootstrap] skeleton: configuration loaded, MODX not touched\n";
