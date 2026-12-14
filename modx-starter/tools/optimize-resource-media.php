<?php
/**
 * One-time optimization of existing images in ResourceMediaPath folders.
 *
 * Converts jpg/jpeg/png (and oversized webp) to WebP with max dimensions,
 * removes originals when keep_original=0, then normalizes image TV/MIGX values
 * from old extensions to the new .webp file names.
 *
 * Usage:
 *   dl exec "php modx-starter/tools/optimize-resource-media.php --dry-run"
 *   dl exec "php modx-starter/tools/optimize-resource-media.php"
 *
 * Options:
 *   --dry-run            Show plan without writing/deleting/changing DB
 *   --max-width=<px>     Override source max_width
 *   --max-height=<px>    Override source max_height
 *   --quality=<1-100>    Override source quality
 *   --keep-original      Keep originals (override keep_original)
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "optimize-resource-media: CLI only\n");
    exit(1);
}

require_once __DIR__ . '/bootstrap/roots.php';
require_once __DIR__ . '/bootstrap/lib.php';

$envFile = $root . '/.env';
if (!is_file($envFile)) {
    fwrite(STDERR, "optimize-resource-media: .env not found\n");
    exit(1);
}
starter_apply_env($root);

$configKey = starter_env('MODX_CONFIG_KEY', 'config');
$configFile = starter_config_file($root, $configKey);
if (!is_file($configFile)) {
    fwrite(STDERR, "optimize-resource-media: MODX is not installed ({$configFile} missing)\n");
    exit(1);
}

$dryRun = false;
$cliOverrides = [];
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--dry-run') {
        $dryRun = true;
    } elseif (str_starts_with($arg, '--max-width=')) {
        $cliOverrides['max_width'] = (string)substr($arg, strlen('--max-width='));
    } elseif (str_starts_with($arg, '--max-height=')) {
        $cliOverrides['max_height'] = (string)substr($arg, strlen('--max-height='));
    } elseif (str_starts_with($arg, '--quality=')) {
        $cliOverrides['quality'] = (string)substr($arg, strlen('--quality='));
    } elseif ($arg === '--keep-original') {
        $cliOverrides['keep_original'] = '1';
    } elseif ($arg === '--help' || $arg === '-h') {
        echo "Usage: php modx-starter/tools/optimize-resource-media.php [--dry-run] [--max-width=1200] [--max-height=1200] [--quality=92] [--keep-original]\n";
        exit(0);
    } else {
        fwrite(STDERR, "optimize-resource-media: unknown argument {$arg}\n");
        exit(1);
    }
}

define('MODX_API_MODE', true);
require_once $root . '/index.php';

if (!isset($modx) || !($modx instanceof \MODX\Revolution\modX)) {
    fwrite(STDERR, "optimize-resource-media: cannot initialize MODX\n");
    exit(1);
}

$optimizerFile = MODX_BASE_PATH . 'assets/static/elements/lib/SiteImageOptimizer.php';
if (!is_file($optimizerFile)) {
    fwrite(STDERR, "optimize-resource-media: optimizer class not found: {$optimizerFile}\n");
    exit(1);
}
require_once $optimizerFile;

$driver = SiteImageOptimizer::detectDriver();
if ($driver === null) {
    fwrite(STDERR, "optimize-resource-media: WebP driver unavailable (need Imagick or GD with WebP support)\n");
    exit(1);
}

$sourceName = (string)$modx->getOption('resource_media_source_name', null, 'ResourceMediaPath');
$source = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, ['name' => $sourceName]);
$rawProps = $source ? $source->get('properties') : [];
if (is_string($rawProps)) {
    $decoded = json_decode($rawProps, true);
    if (!is_array($decoded)) {
        $decoded = @unserialize($rawProps);
    }
    $rawProps = is_array($decoded) ? $decoded : [];
}
if (!empty($cliOverrides)) {
    if (!is_array($rawProps)) {
        $rawProps = [];
    }
    foreach ($cliOverrides as $key => $value) {
        if (isset($rawProps[$key]) && is_array($rawProps[$key])) {
            $rawProps[$key]['value'] = $value;
        } else {
            $rawProps[$key] = $value;
        }
    }
}
$options = SiteImageOptimizer::readOptions(is_array($rawProps) ? $rawProps : []);
$options['optimize'] = true;

$mediaRoot = trim((string)$modx->getOption('resource_media_root', null, 'assets/resourcefiles/'), '/') . '/';
$rootAbs = rtrim(str_replace('\\', '/', MODX_BASE_PATH), '/') . '/' . $mediaRoot;
if (!is_dir($rootAbs)) {
    fwrite(STDERR, "optimize-resource-media: media root not found: {$rootAbs}\n");
    exit(1);
}

echo '[optimize-resource-media] driver=' . $driver . ', max=' . $options['max_width'] . 'x' . $options['max_height']
    . ', quality=' . $options['quality'] . ', format=' . $options['format']
    . ', keep_original=' . ($options['keep_original'] ? '1' : '0') . ($dryRun ? ', DRY-RUN' : '') . "\n";

$folderMaps = [];
$stats = [
    'files' => 0,
    'converted' => 0,
    'skipped' => 0,
    'errors' => 0,
    'deleted' => 0,
    'bytes_before' => 0,
    'bytes_after' => 0,
];
$shown = 0;

$directories = glob($rootAbs . '*', GLOB_ONLYDIR) ?: [];
sort($directories);

foreach ($directories as $folderAbs) {
    $folderId = basename($folderAbs);
    if ($folderId === '' || str_starts_with($folderId, '_') || !ctype_digit($folderId)) {
        continue;
    }
    $folderAbs = rtrim(str_replace('\\', '/', $folderAbs), '/') . '/';
    $map = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($folderAbs, FilesystemIterator::SKIP_DOTS)
    );
    $files = [];
    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }
        $abs = str_replace('\\', '/', $fileInfo->getPathname());
        $name = $fileInfo->getFilename();
        if ($name === '' || str_starts_with($name, '.')) {
            continue;
        }
        $files[] = $abs;
    }
    sort($files);

    foreach ($files as $abs) {
        $stats['files']++;
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        if (!SiteImageOptimizer::isOptimizableExtension($ext)) {
            $stats['skipped']++;
            continue;
        }
        $before = @filesize($abs) ?: 0;
        $result = SiteImageOptimizer::processFile($abs, $options, $dryRun);
        if ($result['status'] === 'skipped') {
            $stats['skipped']++;
            continue;
        }
        if ($result['status'] === 'error') {
            $stats['errors']++;
            fwrite(STDERR, "[optimize-resource-media] ERROR {$abs}: " . ($result['reason'] ?? 'error') . "\n");
            continue;
        }

        $stats['converted']++;
        $oldRel = ltrim(substr($abs, strlen($folderAbs)), '/');
        $target = (string)$result['target'];
        $newRel = $target === $abs ? $oldRel : ltrim(substr($target, strlen($folderAbs)), '/');
        if ($newRel !== $oldRel) {
            $map[$oldRel] = $newRel;
        }
        $after = $dryRun ? $before : (@filesize($target) ?: 0);
        $stats['bytes_before'] += $before;
        $stats['bytes_after'] += $after;
        if (!empty($result['original_deleted'])) {
            $stats['deleted']++;
        }

        if ($shown < 30 || $dryRun) {
            echo ($dryRun ? '[dry-run] ' : '') . "{$folderId}/{$oldRel} -> {$folderId}/{$newRel} ("
                . ($result['width'] ?? '?') . 'x' . ($result['height'] ?? '?') . ")\n";
            $shown++;
        }
    }

    if ($map !== []) {
        $folderMaps[(int)$folderId] = $map;
    }
}

$normalizedValues = 0;
if ($folderMaps !== []) {
    $pathTpl = (string)$modx->getOption('resource_media_path', null, 'assets/resourcefiles/{id}/');
    foreach ($folderMaps as $resourceId => $map) {
        $resource = $modx->getObject(\MODX\Revolution\modResource::class, $resourceId);
        if (!$resource) {
            continue;
        }
        $folderAbs = rtrim(str_replace('\\', '/', MODX_BASE_PATH), '/') . '/'
            . ltrim(str_replace('{id}', (string)$resourceId, $pathTpl), '/');
        $contextKey = (string)($resource->get('context_key') ?: 'web');
        foreach ($resource->getTemplateVars() as $tv) {
            $tvSource = $tv->getSource($contextKey, false);
            if (!$tvSource || (string)$tvSource->get('name') !== $sourceName) {
                continue;
            }
            $type = (string)$tv->get('type');
            $value = $tv->getValue($resourceId);
            if ($value === null || $value === '') {
                continue;
            }
            $newValue = $value;
            if (in_array($type, ['image', 'file'], true)) {
                $newValue = SiteImageOptimizer::normalizeFilename((string)$value, $folderAbs, $map);
            } elseif ($type === 'migx') {
                $imageFields = SiteImageOptimizer::migxImageFields($tv->get('input_properties'));
                if ($imageFields) {
                    $newValue = SiteImageOptimizer::normalizeMigxValue((string)$value, $folderAbs, $imageFields, $map);
                }
            }
            if ($newValue !== $value) {
                $normalizedValues++;
                echo ($dryRun ? '[dry-run] ' : '') . "TV {$tv->get('name')} ({$resourceId}): {$value} -> {$newValue}\n";
                if (!$dryRun) {
                    $tv->setValue($resourceId, $newValue);
                    $tv->save();
                }
            }
        }
        if (!$dryRun && method_exists($resource, 'clearCache')) {
            $resource->clearCache();
        }
    }
}

echo '[optimize-resource-media] files=' . $stats['files']
    . ', converted=' . $stats['converted']
    . ', skipped=' . $stats['skipped']
    . ', errors=' . $stats['errors']
    . ', originals_deleted=' . $stats['deleted']
    . ', tv_values_updated=' . $normalizedValues
    . ', bytes=' . $stats['bytes_before'] . '->' . $stats['bytes_after']
    . ($dryRun ? ' (DRY-RUN, no changes applied)' : '') . "\n";
