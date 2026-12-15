<?php
/**
 * Entry point for the starter bootstrap.
 *
 * Stage 3–5: applies base settings, Fenom, media source, content types,
 * ClientConfig, base resources and TVs.
 *
 * Usage: php modx-starter/tools/site-bootstrap.php [--dry-run] [--force] [--prune] [--yes]
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "site-bootstrap: CLI only\n");
    exit(1);
}

require_once __DIR__ . '/bootstrap/roots.php';
$envFile = $root . '/.env';
if (!is_file($envFile)) {
    fwrite(STDERR, "site-bootstrap: .env not found\n");
    exit(1);
}

require_once __DIR__ . '/bootstrap/lib.php';

$dryRun = false;
$force = false;
$prune = false;
$yes = false;
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--dry-run') {
        $dryRun = true;
    } elseif ($arg === '--force') {
        $force = true;
    } elseif ($arg === '--prune') {
        $prune = true;
    } elseif ($arg === '--yes') {
        $yes = true;
    } else {
        fwrite(STDERR, "site-bootstrap: unknown argument {$arg}\n");
        exit(1);
    }
}

starter_apply_env($root);

$configKey = starter_env('MODX_CONFIG_KEY', 'config');
$configFile = starter_config_file($root, $configKey);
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

    $media = require __DIR__ . '/bootstrap/media-sources.php';
    $count = starter_apply_media_sources($modx, $media, $root, $dryRun);
    echo "[site-bootstrap] media-sources: {$count}\n";

    $seosuiteFile = __DIR__ . '/bootstrap/seosuite.php';
    if (is_file($seosuiteFile) && $modx->getObject(\MODX\Revolution\modNamespace::class, ['name' => 'seosuite'])) {
        $seosuite = require $seosuiteFile;
        $count = starter_apply_settings($modx, $seosuite, $dryRun);
        echo "[site-bootstrap] seosuite: {$count}\n";
    }

    $fenom = require __DIR__ . '/bootstrap/fenom.php';
    $count = starter_apply_settings($modx, $fenom, $dryRun);
    echo "[site-bootstrap] fenom: {$count}\n";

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
    if (!$dryRun) {
        $settingsResource = $modx->getObject(\MODX\Revolution\modResource::class, ['alias' => 'site-settings', 'deleted' => 0]);
        if ($settingsResource) {
            starter_apply_settings($modx, ['site_settings_page_id' => (string)$settingsResource->get('id')], false);
        }
    }

    $tvs = require __DIR__ . '/bootstrap/tvs.php';
    $count = starter_apply_tvs($modx, $tvs, $dryRun);
    echo "[site-bootstrap] tvs: {$count}\n";

    $integrationFile = __DIR__ . '/bootstrap/integration.php';
    if (is_file($integrationFile)) {
        $integration = require $integrationFile;
        if (!is_array($integration)) {
            throw new RuntimeException('integration.php must return an array');
        }

        $integrationErrors = starter_validate_integration($modx, $integration);
        if ($integrationErrors) {
            foreach ($integrationErrors as $integrationError) {
                fwrite(STDERR, "[site-bootstrap] integration: {$integrationError}\n");
            }
            throw new RuntimeException('integration.php has ' . count($integrationErrors) . ' error(s)');
        }

        if ($prune) {
            starter_prune_integration($modx, $integration, $dryRun, $yes);
        }

        if (!empty($integration['resources'])) {
            $count = starter_apply_resources($modx, $integration['resources'], $dryRun, $force);
            echo "[site-bootstrap] integration resources: {$count}\n";
        }
        if (!empty($integration['tv_values'])) {
            $count = starter_apply_tv_values($modx, $integration['tv_values'], $dryRun, $force);
            echo "[site-bootstrap] integration tv values: {$count}\n";
        }
        if (!empty($integration['settings'])) {
            $count = starter_apply_settings($modx, $integration['settings'], $dryRun);
            echo "[site-bootstrap] integration settings: {$count}\n";
        }
        if (!empty($integration['resource_ids'])) {
            $ids = [];
            foreach ($integration['resource_ids'] as $settingKey => $alias) {
                $resource = $modx->getObject(\MODX\Revolution\modResource::class, [
                    'alias' => (string)$alias,
                    'deleted' => 0,
                ]);
                if ($resource) {
                    $ids[$settingKey] = (string)$resource->get('id');
                }
            }
            if ($ids) {
                $count = starter_apply_settings($modx, $ids, $dryRun);
                echo "[site-bootstrap] integration ids: {$count}\n";
            }
        }

        starter_update_integration_registry($modx, $integration, $dryRun);
    }

    if ($modx->getObject(\MODX\Revolution\modNamespace::class, ['name' => 'seosuite'])) {
        $count = starter_apply_seosuite_resources($modx, $dryRun);
        echo "[site-bootstrap] seosuite resources: {$count}\n";
    }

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
