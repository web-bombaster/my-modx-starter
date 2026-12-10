<?php
/**
 * resource_media_cleanup
 *
 * - OnResourceDelete: remove the resource upload folder inside resource_media_root
 * - OnResourceDuplicate: clear file/image/MIGX TV values on the duplicate
 * - OnFileManagerBeforeUpload: reject uploads to fallback / unknown docid
 * - OnFileManagerUpload: remove files that were written to fallback
 */

$eventName = isset($modx->event->name) ? $modx->event->name : '';

$basePath = rtrim(str_replace('\\', '/', defined('MODX_BASE_PATH') ? MODX_BASE_PATH : (string)$modx->getOption('base_path', null, '')), '/') . '/';
$rootRel = rtrim((string)$modx->getOption('resource_media_root', null, 'assets/resourcefiles/'), '/') . '/';
$rootAbs = $basePath . $rootRel;
$pathTpl = (string)$modx->getOption('resource_media_path', null, 'assets/resourcefiles/{id}/');
$fallbackRel = rtrim((string)$modx->getOption('resource_media_fallback', null, 'assets/resourcefiles/_no-docid/'), '/') . '/';

$isInsideRoot = static function (string $path) use ($rootAbs): bool {
    $realRoot = realpath($rootAbs);
    if ($realRoot === false) {
        return false;
    }
    $realPath = realpath($path);
    if ($realPath === false) {
        return false;
    }
    return $realPath === $realRoot || str_starts_with($realPath . '/', $realRoot . '/');
};

$removePath = static function (string $path) use (&$removePath): void {
    if (is_link($path)) {
        @unlink($path);
        return;
    }
    if (is_file($path)) {
        @unlink($path);
        return;
    }
    if (!is_dir($path)) {
        return;
    }
    $items = scandir($path);
    if ($items !== false) {
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $removePath($path . '/' . $item);
        }
    }
    @rmdir($path);
};

$docidFromRequest = static function () use ($modx): int {
    if (!empty($_REQUEST['id'])) {
        return (int)$_REQUEST['id'];
    }
    if (!empty($_SERVER['HTTP_REFERER'])) {
        $query = parse_url((string)$_SERVER['HTTP_REFERER'], PHP_URL_QUERY);
        parse_str((string)$query, $params);
        if (!empty($params['id'])) {
            return (int)$params['id'];
        }
    }
    return (int)$modx->getPlaceholder('docid');
};

$isResourceMediaSource = static function ($source) use ($modx): bool {
    if (!is_object($source) || !method_exists($source, 'get')) {
        return false;
    }
    $sourceName = (string)$modx->getOption('resource_media_source_name', null, 'ResourceMediaPath');
    return (string)$source->get('name') === $sourceName;
};

if ($eventName === 'OnResourceDelete') {
    if (!str_contains($pathTpl, '{id}')) {
        return;
    }
    if (preg_match('/\{[a-z_]+\}/i', str_replace('{id}', '', $pathTpl))) {
        $modx->log(MODX_LOG_LEVEL_WARN, '[resource_media_cleanup] resource_media_path has placeholders other than {id}; folder cleanup skipped.');
        return;
    }

    $ids = [];
    if (!empty($scriptProperties['id'])) {
        $ids[] = (int)$scriptProperties['id'];
    }
    if (!empty($scriptProperties['children']) && is_array($scriptProperties['children'])) {
        foreach ($scriptProperties['children'] as $child) {
            $ids[] = (int)$child;
        }
    }

    foreach (array_unique($ids) as $id) {
        if ($id < 1) {
            continue;
        }
        $target = $basePath . rtrim(str_replace('{id}', (string)$id, $pathTpl), '/');
        if (is_dir($target) && $isInsideRoot($target)) {
            $removePath($target);
        }
    }
    return;
}

if ($eventName === 'OnResourceDuplicate') {
    $newResource = $scriptProperties['newResource'] ?? null;
    if (!is_object($newResource)) {
        return;
    }
    $newId = (int)$newResource->get('id');
    if ($newId < 1) {
        return;
    }

    $sourceName = (string)$modx->getOption('resource_media_source_name', null, 'ResourceMediaPath');
    $source = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, ['name' => $sourceName]);
    if (!$source) {
        return;
    }

    $tvs = $modx->getCollection(\MODX\Revolution\modTemplateVar::class, ['source' => $source->get('id')]);
    foreach ($tvs as $tv) {
        $values = $modx->getCollection(\MODX\Revolution\modTemplateVarResource::class, [
            'tmplvarid' => $tv->get('id'),
            'contentid' => $newId,
        ]);
        foreach ($values as $value) {
            $value->remove();
        }
    }
    return;
}

if ($eventName === 'OnFileManagerBeforeUpload' || $eventName === 'OnFileManagerUpload') {
    $source = $scriptProperties['source'] ?? null;
    if (!$isResourceMediaSource($source)) {
        return;
    }

    $directory = (string)($scriptProperties['directory'] ?? '');
    $directoryNorm = rtrim(str_replace('\\', '/', $directory), '/') . '/';
    $isFallback = ($directoryNorm === $fallbackRel) || str_ends_with($directoryNorm, $fallbackRel);
    $docid = $docidFromRequest();

    if ($docid > 0 && !$isFallback) {
        return;
    }

    if ($eventName === 'OnFileManagerBeforeUpload') {
        $source->addError('path', 'Save the resource before uploading files: the resource folder is created on save.');
        return;
    }

    $files = $scriptProperties['files'] ?? [];
    if (!is_array($files)) {
        return;
    }
    foreach ($files as $file) {
        $name = isset($file['name']) ? basename((string)$file['name']) : '';
        if ($name === '') {
            continue;
        }
        $target = rtrim($directory, '/') . '/' . $name;
        if (is_file($target) && $isInsideRoot($target)) {
            @unlink($target);
        }
    }
}
