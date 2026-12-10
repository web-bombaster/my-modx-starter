<?php
/**
 * Shared helpers for starter bootstrap.
 * Skeleton stage 3: MODX upsert helpers are implemented later.
 */

function starter_env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

/**
 * Minimal .env reader: supports # comments, blank lines, `export KEY=...`
 * and single/double quoted values. Comments must be on their own line.
 */
function starter_load_env(string $file): array
{
    if (!is_file($file)) {
        return [];
    }

    $env = [];
    foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || $line[0] === ';') {
            continue;
        }
        if (str_starts_with($line, 'export ')) {
            $line = ltrim(substr($line, 7));
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        if ($key === '') {
            continue;
        }
        $value = trim(substr($line, $pos + 1));
        $len = strlen($value);
        if ($len >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[$len - 1] === $value[0]) {
            $value = substr($value, 1, -1);
        }
        $env[$key] = $value;
    }

    return $env;
}

/**
 * Single source for media path settings.
 * .env is read by media-sources.php and written to resource_media_* settings;
 * runtime code must use starter_media_settings(), not getenv().
 */
function starter_media_settings(): array
{
    return [
        'resource_media_source_name' => starter_env('RESOURCE_MEDIA_SOURCE_NAME', 'ResourceMediaPath'),
        'resource_media_root' => starter_env('RESOURCE_MEDIA_ROOT', 'assets/resourcefiles/'),
        'resource_media_path' => starter_env('RESOURCE_MEDIA_PATH', 'assets/resourcefiles/{id}/'),
        'resource_media_fallback' => starter_env('RESOURCE_MEDIA_FALLBACK', 'assets/resourcefiles/_no-docid/'),
    ];
}

function starter_rel_path(string $path): string
{
    $path = str_replace('\\', '/', trim($path));
    $path = ltrim($path, '/');
    $parts = [];
    foreach (explode('/', $path) as $part) {
        $part = trim($part);
        if ($part === '' || $part === '.') {
            continue;
        }
        if ($part === '..') {
            throw new RuntimeException("Path must not contain '..': {$path}");
        }
        $parts[] = $part;
    }
    return $parts === [] ? '' : implode('/', $parts) . '/';
}

function starter_validate_media_settings(array $values): array
{
    $sourceName = trim((string)($values['resource_media_source_name'] ?? ''));
    if ($sourceName === '') {
        throw new RuntimeException('resource_media_source_name must not be empty');
    }

    $root = starter_rel_path((string)($values['resource_media_root'] ?? ''));
    $path = starter_rel_path((string)($values['resource_media_path'] ?? ''));
    $fallback = starter_rel_path((string)($values['resource_media_fallback'] ?? ''));

    if (!str_starts_with($root, 'assets/')) {
        throw new RuntimeException("resource_media_root must be inside assets/: {$root}");
    }
    if (!str_starts_with($path, $root)) {
        throw new RuntimeException("resource_media_path must be inside resource_media_root: {$path}");
    }
    if (!str_starts_with($fallback, $root)) {
        throw new RuntimeException("resource_media_fallback must be inside resource_media_root: {$fallback}");
    }
    if (!str_contains($path, '{id}')) {
        throw new RuntimeException('resource_media_path must contain {id} for delete/duplicate handling');
    }

    return [
        'resource_media_source_name' => $sourceName,
        'resource_media_root' => $root,
        'resource_media_path' => $path,
        'resource_media_fallback' => $fallback,
    ];
}

function starter_ensure_media_root(string $projectRoot, string $rootRel, bool $dryRun): void
{
    $absRoot = rtrim($projectRoot, '/') . '/' . $rootRel;
    if (!is_dir($absRoot)) {
        if ($dryRun) {
            echo "[dry-run] create media root {$absRoot}\n";
            return;
        }
        if (!mkdir($absRoot, 0775, true) && !is_dir($absRoot)) {
            throw new RuntimeException("Cannot create media root: {$absRoot}");
        }
    }

    $htaccess = $absRoot . '.htaccess';
    $deny = "# Resource files are public, but must never execute as PHP.\n"
        . "<FilesMatch \"\\.(php|phtml|phar|php[0-9])$\">\n"
        . "    Require all denied\n"
        . "</FilesMatch>\n";

    if (is_file($htaccess)) {
        $content = (string)file_get_contents($htaccess);
        if (!preg_match('/phtml|phar|php/i', $content)) {
            throw new RuntimeException("Media root .htaccess does not deny PHP execution: {$htaccess}");
        }
    } elseif ($dryRun) {
        echo "[dry-run] create {$htaccess}\n";
    } else {
        if (file_put_contents($htaccess, $deny) === false) {
            throw new RuntimeException("Cannot write {$htaccess}");
        }
    }

    if (!$dryRun && !is_writable($absRoot)) {
        throw new RuntimeException("Media root is not writable: {$absRoot}");
    }
}

function starter_apply_settings($modx, array $settings, bool $dryRun): int
{
    $count = 0;
    foreach ($settings as $key => $value) {
        $namespace = 'core';
        $area = 'system';
        if (str_starts_with((string)$key, 'pdotools_')) {
            $namespace = 'pdotools';
            $area = 'pdotools';
        }

        $setting = $modx->getObject(\MODX\Revolution\modSystemSetting::class, ['key' => $key]);
        if (!$setting && $dryRun) {
            echo "[dry-run] create setting {$key}={$value}\n";
            $count++;
            continue;
        }
        if (!$setting) {
            $setting = $modx->newObject(\MODX\Revolution\modSystemSetting::class);
            $setting->set('key', $key);
            $setting->set('namespace', $namespace);
            $setting->set('area', $area);
            $setting->set('xtype', 'textfield');
        }

        if ($dryRun) {
            echo "[dry-run] update setting {$key}={$value}\n";
            $count++;
            continue;
        }

        $setting->set('value', (string)$value);
        if (!$setting->save()) {
            throw new RuntimeException("Cannot save system setting: {$key}");
        }
        $count++;
    }
    return $count;
}

function starter_apply_content_types($modx, array $types, bool $dryRun): int
{
    $count = 0;
    foreach ($types as $name => $data) {
        $type = $modx->getObject(\MODX\Revolution\modContentType::class, ['name' => $name]);
        if (!$type && !empty($data['mime_type'])) {
            $type = $modx->getObject(\MODX\Revolution\modContentType::class, ['mime_type' => $data['mime_type']]);
        }
        if (!$type && $dryRun) {
            echo "[dry-run] create content type {$name}\n";
            $count++;
            continue;
        }
        if (!$type) {
            $type = $modx->newObject(\MODX\Revolution\modContentType::class);
            $type->set('name', $name);
            $type->set('binary', 0);
        }

        if ($dryRun) {
            echo "[dry-run] update content type {$name} ({$data['mime_type']}, '{$data['file_extensions']}')\n";
            $count++;
            continue;
        }

        $type->set('mime_type', (string)$data['mime_type']);
        $type->set('file_extensions', (string)$data['file_extensions']);
        if (array_key_exists('binary', $data)) {
            $type->set('binary', (int)$data['binary']);
        }
        if (!$type->save()) {
            throw new RuntimeException("Cannot save content type: {$name}");
        }
        $count++;
    }
    return $count;
}

function starter_apply_media_sources($modx, array $config, string $projectRoot, bool $dryRun): int
{
    $values = starter_validate_media_settings($config['settings'] ?? []);
    $sourceData = $config['source'] ?? [];
    starter_ensure_media_root($projectRoot, $values['resource_media_root'], $dryRun);

    $count = starter_apply_settings($modx, $values, $dryRun);

    $name = (string)$sourceData['name'];
    $pathTpl = (string)$sourceData['basePath'];

    $source = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, ['name' => $name]);
    if (!$source && $dryRun) {
        echo "[dry-run] create media source {$name}\n";
        return $count + 1;
    }
    if (!$source) {
        $source = $modx->newObject(\MODX\Revolution\Sources\modFileMediaSource::class);
    }

    if ($dryRun) {
        echo "[dry-run] update media source {$name}\n";
        return $count + 1;
    }

    $source->fromArray([
        'name' => $name,
        'description' => (string)($sourceData['description'] ?? ''),
        'class_key' => \MODX\Revolution\Sources\modFileMediaSource::class,
        'is_stream' => 1,
    ]);
    $source->set('properties', [
        'basePath' => [
            'name' => 'basePath',
            'desc' => 'prop_file.basePath_desc',
            'type' => 'textfield',
            'options' => [],
            'value' => $pathTpl,
            'lexicon' => 'core:source',
        ],
        'baseUrl' => [
            'name' => 'baseUrl',
            'desc' => 'prop_file.baseUrl_desc',
            'type' => 'textfield',
            'options' => [],
            'value' => $pathTpl,
            'lexicon' => 'core:source',
        ],
    ]);

    if (!$source->save()) {
        throw new RuntimeException("Cannot save media source: {$name}");
    }

    return $count + 1;
}
