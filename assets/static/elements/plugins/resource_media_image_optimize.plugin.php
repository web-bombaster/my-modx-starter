<?php
/**
 * resource_media_image_optimize
 *
 * - OnFileManagerUpload: converts uploaded images to WebP with max dimensions
 *   and removes originals for an optimized ResourceMediaPath source.
 * - OnDocFormSave: normalizes image TV / MIGX values from jpg/png to webp when
 *   the converted webp file already exists in the resource folder.
 */

$eventName = isset($modx->event->name) ? $modx->event->name : '';
$classFile = rtrim(str_replace('\\', '/', defined('MODX_BASE_PATH') ? MODX_BASE_PATH : (string)$modx->getOption('base_path', null, '')), '/')
    . '/assets/static/elements/lib/SiteImageOptimizer.php';

if (!is_file($classFile)) {
    return;
}
require_once $classFile;

$optimizedSourceName = (string)$modx->getOption('resource_media_source_name', null, 'ResourceMediaPath');
$classExists = static function () use ($modx, $classFile): bool {
    if (!class_exists('SiteImageOptimizer', false)) {
        require_once $classFile;
    }
    return class_exists('SiteImageOptimizer', false);
};

$extractSourceOptions = static function ($source): array {
    $props = $source->get('properties');
    if (is_string($props)) {
        $decoded = json_decode($props, true);
        if (!is_array($decoded)) {
            $decoded = @unserialize($props);
        }
        $props = is_array($decoded) ? $decoded : [];
    }
    return SiteImageOptimizer::readOptions(is_array($props) ? $props : []);
};

if ($eventName === 'OnFileManagerUpload') {
    if (!$classExists()) {
        return;
    }

    $source = $scriptProperties['source'] ?? null;
    if (!is_object($source) || (string)$source->get('name') !== $optimizedSourceName) {
        return;
    }

    $options = $extractSourceOptions($source);
    if (empty($options['optimize'])) {
        return;
    }

    $driver = SiteImageOptimizer::detectDriver();
    if ($driver === null) {
        $modx->log(
            modX::LOG_LEVEL_WARN,
            '[resource_media_image_optimize] WebP driver is unavailable (need Imagick or GD with WebP); upload optimization skipped.'
        );
        // Disable optimization for this source when the host cannot do it.
        $props = $source->get('properties');
        if (is_string($props)) {
            $decoded = json_decode($props, true);
            if (!is_array($decoded)) {
                $decoded = @unserialize($props);
            }
            $props = is_array($decoded) ? $decoded : [];
        }
        if (is_array($props) && isset($props['optimize']) && is_array($props['optimize'])) {
            $props['optimize']['value'] = '0';
            $source->set('properties', $props);
            if ($source->save()) {
                $modx->log(modX::LOG_LEVEL_WARN, '[resource_media_image_optimize] Source "' . $optimizedSourceName . '" optimize disabled.');
            }
        }
        return;
    }

    $files = &$scriptProperties['files'];
    if (!is_array($files)) {
        return;
    }

    $basePath = rtrim(str_replace('\\', '/', (string)$source->getBasePath()), '/');
    if ($basePath === '' || !str_starts_with($basePath, '/')) {
        $basePath = rtrim(str_replace('\\', '/', (string)$modx->getOption('base_path', null, MODX_BASE_PATH)), '/') . '/' . ltrim($basePath, '/');
    }
    $directory = str_replace('\\', '/', (string)($scriptProperties['directory'] ?? ''));
    $directory = trim($directory, '/');

    foreach ($files as $key => &$file) {
        if (!is_array($file) || !empty($file['error']) || empty($file['name'])) {
            continue;
        }
        $name = basename((string)$file['name']);
        $candidates = [];
        if ($directory !== '') {
            $candidates[] = rtrim($directory, '/') . '/' . $name;
            $candidates[] = $basePath . '/' . ltrim($directory, '/') . '/' . $name;
        }
        $candidates[] = $basePath . '/' . $name;

        $path = '';
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $path = $candidate;
                break;
            }
        }
        if ($path === '') {
            continue;
        }

        $result = SiteImageOptimizer::processFile($path, $options, false);
        if ($result['status'] === 'ok') {
            $newName = basename((string)$result['target']);
            $file['name'] = $newName;
            if (is_file($result['target'])) {
                $file['size'] = filesize($result['target']);
            }
            $modx->log(
                modX::LOG_LEVEL_INFO,
                "[resource_media_image_optimize] {$name} -> {$newName} ({$result['width']}x{$result['height']}, {$result['driver']})"
            );
        } elseif ($result['status'] === 'error') {
            $modx->log(modX::LOG_LEVEL_ERROR, "[resource_media_image_optimize] {$name}: " . ($result['reason'] ?? 'error'));
        }
    }
    unset($file);
    return;
}

if ($eventName === 'OnDocFormSave') {
    if (!$classExists()) {
        return;
    }

    $resource = $scriptProperties['resource'] ?? $scriptProperties['object'] ?? null;
    if (!is_object($resource)) {
        return;
    }
    $resourceId = (int)$resource->get('id');
    if ($resourceId < 1) {
        return;
    }

    $pathTpl = (string)$modx->getOption('resource_media_path', null, 'assets/resourcefiles/{id}/');
    $folderRel = str_replace('{id}', (string)$resourceId, $pathTpl);
    $folderAbs = rtrim(str_replace('\\', '/', MODX_BASE_PATH), '/') . '/' . ltrim($folderRel, '/');
    if (!is_dir($folderAbs)) {
        return;
    }

    $optimizedSource = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, ['name' => $optimizedSourceName]);
    if (!$optimizedSource) {
        return;
    }

    $contextKey = (string)($resource->get('context_key') ?: 'web');
    $normalized = 0;

    foreach ($resource->getTemplateVars() as $tv) {
        $tvSource = $tv->getSource($contextKey, false);
        if (!$tvSource || (string)$tvSource->get('name') !== $optimizedSourceName) {
            continue;
        }

        $type = (string)$tv->get('type');
        $value = $tv->getValue($resourceId);
        if ($value === null || $value === '') {
            continue;
        }
        $newValue = $value;
        if (in_array($type, ['image', 'file'], true)) {
            $newValue = SiteImageOptimizer::normalizeFilename((string)$value, $folderAbs);
        } elseif ($type === 'migx') {
            $imageFields = SiteImageOptimizer::migxImageFields($tv->get('input_properties'));
            if ($imageFields) {
                $newValue = SiteImageOptimizer::normalizeMigxValue((string)$value, $folderAbs, $imageFields);
            }
        }

        if ($newValue !== $value) {
            $tv->setValue($resourceId, $newValue);
            if ($tv->save()) {
                $normalized++;
                $modx->log(modX::LOG_LEVEL_INFO, "[resource_media_image_optimize] normalized TV {$tv->get('name')} on resource {$resourceId}");
            }
        }
    }

    if ($normalized > 0) {
        if (method_exists($resource, 'clearCache')) {
            $resource->clearCache();
        }
    }
    return;
}
