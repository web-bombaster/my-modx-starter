<?php
/**
 * Install transport packages from packages/.
 * Skeleton stage 3: idempotent install by signature, --dry-run.
 */

$root = dirname(__DIR__);
$packages = glob($root . '/packages/*.transport.zip') ?: [];

if (!$packages) {
    fwrite(STDERR, "install-extras: no packages/*.transport.zip\n");
    exit(1);
}

foreach ($packages as $package) {
    echo "[install-extras] TODO install: " . basename($package) . "\n";
}

echo "[install-extras] skeleton: nothing installed\n";
