<?php
/**
 * Entry point for the starter bootstrap.
 *
 * Stage 3–5: applies base settings, Fenom, media source, content types,
 * ClientConfig, base resources and TVs.
 *
 * Usage: php tools/site-bootstrap.php [--dry-run] [--force]
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "site-bootstrap: CLI only\n");
    exit(1);
}

$root = dirname(__DIR__);
$envFile = $root . '/.env';
if (!is_file($envFile)) {
    fwrite(STDERR, "site-bootstrap: .env not found\n");
    exit(1);
}

require __DIR__ . '/bootstrap/lib.php';

$dryRun = false;
$force = false;
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--dry-run') {
        $dryRun = true;
    } elseif ($arg === '--force') {
        $force = true;
    } else {
        fwrite(STDERR, "site-bootstrap: unknown argument {$arg}\n");
        exit(1);
    }
}

foreach (starter_load_env($envFile) as $key => $value) {
    if (getenv($key) === false) {
        putenv($key . '=' . $value);
    }
}

$configKey = starter_env('MODX_CONFIG_KEY', 'config');
$configFile = $root . '/core/config/' . $configKey . '.inc.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "site-bootstrap: MODX is not installed ({$configFile} missing)\n");
    exit(1);
}

define('MODX_API_MODE', true);
require_once $root . '/index.php';

if (!isset($modx) || !($modx instanceof \MODX\Revolution\modX)) {
    fwrite(STDERR, "site-bootstrap: cannot initialize MODX\n");
    exit(1);
}

try {
    $settings = require __DIR__ . '/bootstrap/settings.php';
    $count = starter_apply_settings($modx, $settings, $dryRun);
    echo "[site-bootstrap] settings: {$count}\n";

    $fenom = require __DIR__ . '/bootstrap/fenom.php';
    $count = starter_apply_settings($modx, $fenom, $dryRun);
    echo "[site-bootstrap] fenom: {$count}\n";

    $media = require __DIR__ . '/bootstrap/media-sources.php';
    $count = starter_apply_media_sources($modx, $media, $root, $dryRun);
    echo "[site-bootstrap] media-sources: {$count}\n";

    $contentTypes = require __DIR__ . '/bootstrap/content-types.php';
    $count = starter_apply_content_types($modx, $contentTypes, $dryRun);
    echo "[site-bootstrap] content-types: {$count}\n";

    $clientConfig = require __DIR__ . '/bootstrap/clientconfig.php';
    $count = starter_apply_clientconfig($modx, $clientConfig, $dryRun, $force);
    echo "[site-bootstrap] clientconfig: {$count}\n";

    if (!$dryRun && !empty($modx->context)) {
        // Перечитываем context settings, чтобы container_suffix/use_alias_path
        // применились к URI ресурсов в этом же запуске.
        $modx->context->prepare(true);
    }

    $resources = require __DIR__ . '/bootstrap/resources.php';
    $count = starter_apply_resources($modx, $resources, $dryRun, $force);
    echo "[site-bootstrap] resources: {$count}\n";

    $tvs = require __DIR__ . '/bootstrap/tvs.php';
    $count = starter_apply_tvs($modx, $tvs, $dryRun);
    echo "[site-bootstrap] tvs: {$count}\n";

    if (!$dryRun) {
        $modx->cacheManager->refresh();
    }

    echo "[site-bootstrap] done" . ($dryRun ? ' (dry-run)' : '') . "\n";
    if ($force) {
        echo "[site-bootstrap] --force accepted (settings are always applied)\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, '[site-bootstrap] ERROR: ' . $e->getMessage() . "\n");
    exit(1);
}
