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
 * Export .env values into getenv() without overriding values that are already
 * present in the process environment.
 */
function starter_apply_env(string $root): void
{
    $file = rtrim($root, '/') . '/.env';
    foreach (starter_load_env($file) as $key => $value) {
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

/**
 * Absolute path to the generated MODX config file. Env must already be loaded
 * when $configKey is omitted.
 */
function starter_config_file(string $root, string $configKey = ''): string
{
    if ($configKey === '') {
        $configKey = starter_env('MODX_CONFIG_KEY', 'config');
    }
    return rtrim($root, '/') . '/core/config/' . $configKey . '.inc.php';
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
        'resource_media_original_source_name' => starter_env('RESOURCE_MEDIA_ORIGINAL_SOURCE_NAME', 'ResourceMediaPathOriginal'),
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
    $originalSourceName = trim((string)($values['resource_media_original_source_name'] ?? 'ResourceMediaPathOriginal'));
    if ($originalSourceName === '') {
        throw new RuntimeException('resource_media_original_source_name must not be empty');
    }
    if ($originalSourceName === $sourceName) {
        throw new RuntimeException('resource_media_original_source_name must differ from resource_media_source_name');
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
        'resource_media_original_source_name' => $originalSourceName,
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

function starter_is_secret_setting(string $key): bool
{
    return $key === 'mail_smtp_pass'
        || str_contains($key, 'password')
        || str_contains($key, 'secret');
}

function starter_mask_setting_value(string $key, string $value): string
{
    return starter_is_secret_setting($key) && $value !== '' ? '***' : $value;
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
        } elseif (str_starts_with((string)$key, 'seosuite.')) {
            $namespace = 'seosuite';
            $area = str_starts_with((string)$key, 'seosuite.meta.')
                ? 'seosuite_tab_meta'
                : (str_starts_with((string)$key, 'seosuite.tab_social.') ? 'seosuite_tab_social' : 'seosuite');
        }

        $setting = $modx->getObject(\MODX\Revolution\modSystemSetting::class, ['key' => $key]);
        if (!$setting && $dryRun) {
            echo "[dry-run] create setting {$key}=" . starter_mask_setting_value((string)$key, (string)$value) . "\n";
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
            echo "[dry-run] update setting {$key}=" . starter_mask_setting_value((string)$key, (string)$value) . "\n";
            $count++;
            continue;
        }

        $setting->set('value', (string)$value);
        if (!$setting->save()) {
            throw new RuntimeException("Cannot save system setting: {$key}");
        }
        $modx->setOption($key, (string)$value);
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
    starter_ensure_media_root($projectRoot, $values['resource_media_root'], $dryRun);

    $count = starter_apply_settings($modx, $values, $dryRun);

    $sources = $config['sources'] ?? [];
    if (!is_array($sources) || $sources === []) {
        $sources = !empty($config['source']) && is_array($config['source']) ? [$config['source']] : [];
    }

    $applied = 0;
    foreach ($sources as $sourceData) {
        if (!is_array($sourceData) || empty($sourceData['name'])) {
            continue;
        }
        $name = (string)$sourceData['name'];
        $pathTpl = (string)($sourceData['basePath'] ?? '[[!site_resource_media_path? &createFolder=`1`]]');
        $urlTpl = (string)($sourceData['baseUrl'] ?? $pathTpl);

        $source = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, ['name' => $name]);
        if (!$source && $dryRun) {
            echo "[dry-run] create media source {$name}\n";
            $applied++;
            continue;
        }
        if (!$source) {
            $source = $modx->newObject(\MODX\Revolution\Sources\modFileMediaSource::class);
        }

        if ($dryRun) {
            echo "[dry-run] update media source {$name}\n";
            $applied++;
            continue;
        }

        $source->fromArray([
            'name' => $name,
            'description' => (string)($sourceData['description'] ?? ''),
            'class_key' => \MODX\Revolution\Sources\modFileMediaSource::class,
            'is_stream' => 1,
        ]);

        $properties = [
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
                'value' => $urlTpl,
                'lexicon' => 'core:source',
            ],
        ];

        if (!empty($sourceData['properties']) && is_array($sourceData['properties'])) {
            foreach ($sourceData['properties'] as $propertyKey => $propertyData) {
                if (is_array($propertyData)) {
                    $properties[$propertyKey] = array_merge([
                        'name' => $propertyKey,
                        'desc' => '',
                        'type' => 'textfield',
                        'options' => [],
                        'value' => '',
                        'lexicon' => '',
                    ], $propertyData);
                } else {
                    $properties[$propertyKey] = [
                        'name' => $propertyKey,
                        'desc' => '',
                        'type' => 'textfield',
                        'options' => [],
                        'value' => (string)$propertyData,
                        'lexicon' => '',
                    ];
                }
            }
        }

        $source->set('properties', $properties);

        if (!$source->save()) {
            throw new RuntimeException("Cannot save media source: {$name}");
        }
        $applied++;
    }

    return $count + $applied;
}

function starter_clientconfig_xtype(string $xtype): string
{
    return match ($xtype) {
        'image' => 'modx-panel-tv-image',
        'file' => 'modx-panel-tv-file',
        'checkbox' => 'xcheckbox',
        'text' => 'textfield',
        default => $xtype,
    };
}

function starter_apply_clientconfig($modx, array $groups, bool $dryRun, bool $force): int
{
    $modelPath = rtrim(MODX_CORE_PATH, '/') . '/components/clientconfig/model/';
    if (!is_dir($modelPath . 'clientconfig')) {
        throw new RuntimeException('ClientConfig is not installed; install extras first');
    }
    $modx->addPackage('clientconfig', $modelPath);

    $defaultSource = (int)$modx->getOption('default_media_source', null, 1);
    $count = 0;
    $groupOrder = 0;

    foreach ($groups as $groupLabel => $settings) {
        $groupOrder++;
        $group = $modx->getObject('cgGroup', ['label' => $groupLabel]);
        if ($dryRun) {
            echo "[dry-run] " . ($group ? 'update' : 'create') . " ClientConfig group {$groupLabel}\n";
        } else {
            if (!$group) {
                $group = $modx->newObject('cgGroup');
                $group->set('label', $groupLabel);
                $group->set('description', '');
            }
            $group->set('sortorder', $groupOrder);
            if (!$group->save()) {
                throw new RuntimeException("Cannot save ClientConfig group: {$groupLabel}");
            }
        }

        $settingOrder = 0;
        foreach ($settings as $key => $definition) {
            $settingOrder++;
            $label = (string)($definition[0] ?? $key);
            $xtype = starter_clientconfig_xtype((string)($definition[1] ?? 'textfield'));
            $value = (string)($definition[2] ?? '');
            $source = in_array($xtype, ['modx-panel-tv-image', 'modx-panel-tv-file'], true)
                ? $defaultSource
                : 0;

            $setting = $modx->getObject('cgSetting', ['key' => $key]);
            $isNew = !$setting;

            if ($dryRun) {
                echo "[dry-run] " . ($isNew ? 'create' : 'update') . " ClientConfig setting {$key}\n";
                $count++;
                continue;
            }

            if (!$setting) {
                $setting = $modx->newObject('cgSetting');
                $setting->set('key', $key);
                $setting->set('value', '');
                $setting->set('description', '');
            }

            $setting->set('label', $label);
            $setting->set('xtype', $xtype);
            $setting->set('is_required', 0);
            $setting->set('sortorder', $settingOrder);
            $setting->set('default', $value);
            $setting->set('group', $group ? (int)$group->get('id') : 0);
            $setting->set('options', (string)$setting->get('options'));
            $setting->set('process_options', 0);
            $setting->set('source', $source);

            $currentValue = (string)$setting->get('value');
            if ($isNew || $force || $currentValue === '') {
                $setting->set('value', $value);
            }

            if (!$setting->save()) {
                throw new RuntimeException("Cannot save ClientConfig setting: {$key}");
            }
            $count++;
        }
    }

    if (!$dryRun) {
        $modx->cacheManager->delete('clientconfig', [\xPDO\xPDO::OPT_CACHE_KEY => 'system_settings']);
    }

    return $count;
}

/**
 * Build MIGX input_properties for starter_apply_tvs().
 *
 * Fields:  [name, caption, type?] or ['field' => ..., 'caption' => ..., 'type' => ...]
 * Columns: [name, header, width?] or ['field' => ..., 'header' => ..., 'width' => ...]
 *
 * Image/file fields use the MIGX media source. Duplicate fields and columns
 * that reference unknown fields are rejected.
 *
 * @return array{formtabs: string, columns: string}
 */
function starter_migx_config(array $fields, array $columns, string $tabCaption = 'Элементы'): array
{
    $normalizeField = static function (int $index, mixed $field): array {
        if (is_string($field)) {
            $data = ['field' => $field];
        } elseif (is_array($field)) {
            $data = array_key_exists('field', $field)
                ? $field
                : ['field' => $field[0] ?? '', 'caption' => $field[1] ?? null, 'type' => $field[2] ?? 'text'];
        } else {
            throw new InvalidArgumentException("MIGX field #{$index} must be an array or string");
        }

        $name = trim((string)($data['field'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException("MIGX field #{$index}: name is required");
        }

        return [
            'field' => $name,
            'caption' => trim((string)($data['caption'] ?? '')) ?: $name,
            'type' => (string)($data['type'] ?? 'text'),
            'description' => (string)($data['description'] ?? ''),
        ];
    };

    $normalizeColumn = static function (int $index, mixed $column): array {
        if (is_string($column)) {
            $data = ['field' => $column];
        } elseif (is_array($column)) {
            $data = array_key_exists('field', $column)
                ? $column
                : ['field' => $column[0] ?? '', 'header' => $column[1] ?? null, 'width' => $column[2] ?? ''];
        } else {
            throw new InvalidArgumentException("MIGX column #{$index} must be an array or string");
        }

        $name = trim((string)($data['field'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException("MIGX column #{$index}: field is required");
        }

        return [
            'field' => $name,
            'header' => trim((string)($data['header'] ?? '')) ?: $name,
            'width' => (string)($data['width'] ?? ''),
            'sortable' => (string)($data['sortable'] ?? 'true'),
        ];
    };

    $formFields = [];
    $fieldNames = [];
    $i = 1;
    foreach ($fields as $index => $field) {
        $normalized = $normalizeField((int)$index, $field);
        if (isset($fieldNames[$normalized['field']])) {
            throw new InvalidArgumentException("MIGX field \"{$normalized['field']}\" is duplicated");
        }
        $fieldNames[$normalized['field']] = true;
        $formFields[] = [
            'MIGX_id' => $i++,
            'field' => $normalized['field'],
            'caption' => $normalized['caption'],
            'description' => $normalized['description'],
            'inputTVtype' => $normalized['type'],
            'sourceFrom' => in_array($normalized['type'], ['image', 'file'], true) ? 'migx' : '',
        ];
    }

    $gridColumns = [];
    $columnNames = [];
    $i = 1;
    foreach ($columns as $index => $column) {
        $normalized = $normalizeColumn((int)$index, $column);
        if (!isset($fieldNames[$normalized['field']])) {
            throw new InvalidArgumentException("MIGX column \"{$normalized['field']}\" refers to an unknown field");
        }
        if (isset($columnNames[$normalized['field']])) {
            throw new InvalidArgumentException("MIGX column \"{$normalized['field']}\" is duplicated");
        }
        $columnNames[$normalized['field']] = true;
        $gridColumns[] = [
            'MIGX_id' => $i++,
            'header' => $normalized['header'],
            'dataIndex' => $normalized['field'],
            'width' => $normalized['width'],
            'sortable' => $normalized['sortable'],
        ];
    }

    $formtabs = [[
        'MIGX_id' => 1,
        'caption' => $tabCaption,
        'print_before_tabs' => '0',
        'fields' => $formFields,
    ]];

    return [
        'formtabs' => json_encode($formtabs, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        'columns' => json_encode($gridColumns, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    ];
}

function starter_apply_tvs($modx, array $tvs, bool $dryRun): int
{
    $count = 0;
    $categoryCache = [];
    $categoryRank = 0;
    $tvRankByCategory = [];
    foreach ($tvs as $name => $data) {
        $source = $data['source'] ?? null;
        $sourceId = 0;
        if (is_int($source) || (is_string($source) && ctype_digit($source))) {
            $sourceId = (int)$source;
        } elseif (is_string($source) && $source !== '') {
            // Logical key from .env settings: resolve to the real media source name.
            $sourceName = match ($source) {
                'resource_media_source_name' => (string)$modx->getOption('resource_media_source_name', null, 'ResourceMediaPath'),
                'resource_media_original_source_name' => (string)$modx->getOption('resource_media_original_source_name', null, 'ResourceMediaPathOriginal'),
                default => $source,
            };
            $sourceObject = $modx->getObject(
                \MODX\Revolution\Sources\modMediaSource::class,
                ['name' => $sourceName]
            );
            if (!$sourceObject && !$dryRun) {
                throw new RuntimeException("Media source not found for TV {$name}: {$sourceName}");
            }
            $sourceId = $sourceObject ? (int)$sourceObject->get('id') : 0;
        }

        $tv = $modx->getObject(\MODX\Revolution\modTemplateVar::class, ['name' => $name]);
        $isNew = !$tv;

        if ($dryRun) {
            echo "[dry-run] " . ($isNew ? 'create' : 'update') . " TV {$name}\n";
            $count++;
            continue;
        }

        if (!$tv) {
            $tv = $modx->newObject(\MODX\Revolution\modTemplateVar::class);
            $tv->set('name', $name);
        }

        $categoryId = 0;
        $categoryName = trim((string)($data['category'] ?? ''));
        if ($categoryName !== '' && str_contains($categoryName, ':')) {
            throw new RuntimeException("TV category name must not contain ':' ({$categoryName}); use '—' or '-' instead");
        }
        if ($categoryName !== '') {
            if (!isset($categoryCache[$categoryName])) {
                $category = $modx->getObject(\MODX\Revolution\modCategory::class, ['category' => $categoryName]);
                if (!$category) {
                    $category = $modx->newObject(\MODX\Revolution\modCategory::class);
                    $category->set('category', $categoryName);
                    $category->set('parent', 0);
                }
                $categoryRank++;
                $category->set('rank', $categoryRank);
                if (!$category->save()) {
                    throw new RuntimeException("Cannot save TV category: {$categoryName}");
                }
                $categoryCache[$categoryName] = (int)$category->get('id');
                $tvRankByCategory[$categoryCache[$categoryName]] = 0;
            }
            $categoryId = $categoryCache[$categoryName];
        }
        $tvRankByCategory[$categoryId] = ($tvRankByCategory[$categoryId] ?? 0) + 1;
        $tvRank = $tvRankByCategory[$categoryId];

        $tv->set('type', (string)($data['type'] ?? 'text'));
        $tv->set('caption', (string)($data['caption'] ?? $name));
        $tv->set('description', (string)($data['description'] ?? ''));
        $tv->set('source', $sourceId);
        $tv->set('default_text', (string)($data['default'] ?? ''));
        $tv->set('input_properties', is_array($data['input_properties'] ?? null) ? $data['input_properties'] : []);
        $tv->set('output_properties', is_array($data['output_properties'] ?? null) ? $data['output_properties'] : []);
        if (array_key_exists('elements', $data)) {
            $tv->set('elements', (string)$data['elements']);
        }
        $tv->set('category', $categoryId);
        $tv->set('rank', $tvRank);

        if (!$tv->save()) {
            throw new RuntimeException("Cannot save TV: {$name}");
        }

        if (!empty($data['templates']) && is_array($data['templates'])) {
            foreach ($data['templates'] as $templateName) {
                $template = $modx->getObject(
                    \MODX\Revolution\modTemplate::class,
                    ['templatename' => $templateName]
                );
                if (!$template) {
                    continue;
                }
                $link = $modx->getObject(\MODX\Revolution\modTemplateVarTemplate::class, [
                    'tmplvarid' => $tv->get('id'),
                    'templateid' => $template->get('id'),
                ]);
                if (!$link) {
                    $link = $modx->newObject(\MODX\Revolution\modTemplateVarTemplate::class);
                    $link->set('tmplvarid', $tv->get('id'));
                    $link->set('templateid', $template->get('id'));
                }
                $link->set('rank', $tvRank);
                $link->save();
            }
        }

        // MODX 3.2 stores TV → media source links per context in media_sources_elements.
        // modElement::getSource($context, false) (used by MIGX) relies on these rows.
        foreach ($modx->getCollection(\MODX\Revolution\modContext::class) as $context) {
            $contextKey = (string)$context->get('key');
            if ($contextKey === 'mgr') {
                continue;
            }
            $existingElements = $modx->getCollection(\MODX\Revolution\Sources\modMediaSourceElement::class, [
                'object' => $tv->get('id'),
                'object_class' => $tv->_class,
                'context_key' => $contextKey,
            ]);
            foreach ($existingElements as $existingElement) {
                if ((int)$existingElement->get('source') !== $sourceId) {
                    $existingElement->remove();
                }
            }
            if ($sourceId > 0) {
                $sourceElement = $modx->getObject(\MODX\Revolution\Sources\modMediaSourceElement::class, [
                    'source' => $sourceId,
                    'object' => $tv->get('id'),
                    'object_class' => $tv->_class,
                    'context_key' => $contextKey,
                ]);
                if (!$sourceElement) {
                    $sourceElement = $modx->newObject(\MODX\Revolution\Sources\modMediaSourceElement::class);
                    $sourceElement->set('source', $sourceId);
                    $sourceElement->set('object', $tv->get('id'));
                    $sourceElement->set('object_class', $tv->_class);
                    $sourceElement->set('context_key', $contextKey);
                    $sourceElement->save();
                }
            }
        }

        $count++;
    }
    return $count;
}

function starter_resource_class_key(string $classKey): string
{
    $key = strtolower(trim($classKey));
    return match ($key) {
        '', 'document', 'moddocument' => \MODX\Revolution\modDocument::class,
        'weblink', 'modweblink' => \MODX\Revolution\modWebLink::class,
        'symlink', 'modsymlink' => \MODX\Revolution\modSymLink::class,
        'staticresource', 'modstaticresource' => \MODX\Revolution\modStaticResource::class,
        default => ltrim($classKey, '\\'),
    };
}

function starter_sort_resources(array $resources): array
{
    $aliasByIndex = [];
    $indexByAlias = [];
    foreach ($resources as $index => $data) {
        if (!is_array($data)) {
            continue;
        }
        $alias = trim((string)($data['alias'] ?? ''));
        if ($alias === '') {
            continue;
        }
        if (isset($indexByAlias[$alias])) {
            throw new RuntimeException("Duplicate resource alias: {$alias}");
        }
        $indexByAlias[$alias] = $index;
        $aliasByIndex[$index] = $alias;
    }

    $visited = [];
    $visiting = [];
    $ordered = [];
    $visit = function ($index) use (&$visit, &$visited, &$visiting, &$ordered, $resources, $aliasByIndex, $indexByAlias): void {
        if (isset($visited[$index])) {
            return;
        }
        if (isset($visiting[$index])) {
            $alias = $aliasByIndex[$index] ?? (string)$index;
            throw new RuntimeException("Circular parent_alias dependency at resource \"{$alias}\"");
        }
        $visiting[$index] = true;
        $data = $resources[$index] ?? [];
        $parentAlias = is_array($data) ? trim((string)($data['parent_alias'] ?? '')) : '';
        if ($parentAlias !== '' && isset($indexByAlias[$parentAlias])) {
            if ($indexByAlias[$parentAlias] === $index) {
                $alias = $aliasByIndex[$index] ?? (string)$index;
                throw new RuntimeException("Resource \"{$alias}\" cannot be its own parent");
            }
            $visit($indexByAlias[$parentAlias]);
        }
        unset($visiting[$index]);
        $visited[$index] = true;
        $ordered[] = $index;
    };

    foreach (array_keys($resources) as $index) {
        $visit($index);
    }

    $sorted = [];
    foreach ($ordered as $index) {
        $sorted[] = $resources[$index];
    }

    return $sorted;
}

function starter_apply_resources($modx, array $resources, bool $dryRun, bool $force): int
{
    $resources = starter_sort_resources($resources);

    $typeMap = [];
    foreach ($modx->getCollection(\MODX\Revolution\modContentType::class) as $contentType) {
        $typeMap[(string)$contentType->get('name')] = (int)$contentType->get('id');
    }

    $menuCounters = [];
    $count = 0;
    foreach ($resources as $data) {
        $alias = (string)$data['alias'];
        $typeName = (string)$data['content_type'];
        if (!isset($typeMap[$typeName])) {
            throw new RuntimeException("Content type not found: {$typeName}");
        }

        $parent = (int)($data['parent'] ?? 0);
        if (!empty($data['parent_alias'])) {
            $parentResource = $modx->getObject(\MODX\Revolution\modResource::class, [
                'alias' => (string)$data['parent_alias'],
                'deleted' => 0,
            ]);
            if (!$parentResource) {
                throw new RuntimeException("Parent resource not found: {$data['parent_alias']}");
            }
            $parent = (int)$parentResource->get('id');
        }

        $templateId = (int)($data['template'] ?? 0);
        if (!empty($data['template_name'])) {
            $templateName = (string)$data['template_name'];
            $template = $modx->getObject(\MODX\Revolution\modTemplate::class, [
                'templatename' => $templateName,
            ]);
            if (!$template) {
                foreach ($modx->getCollection(\MODX\Revolution\modTemplate::class) as $candidate) {
                    if (strcasecmp((string)$candidate->get('templatename'), $templateName) === 0) {
                        $template = $candidate;
                        break;
                    }
                }
                if ($template) {
                    echo "[warn] template_name \"{$templateName}\" matches \"{$template->get('templatename')}\" with different case\n";
                }
            } elseif ((string)$template->get('templatename') !== $templateName) {
                echo "[warn] template_name \"{$templateName}\" resolves to \"{$template->get('templatename')}\" (case differs)\n";
            }
            if (!$template) {
                throw new RuntimeException("Template not found: {$templateName}");
            }
            $templateId = (int)$template->get('id');
        }

        $classKey = starter_resource_class_key((string)($data['class_key'] ?? 'document'));
        if (!class_exists($classKey) || !is_a($classKey, \MODX\Revolution\modResource::class, true)) {
            throw new RuntimeException("Invalid class_key: {$classKey}");
        }

        $resource = $modx->getObject(\MODX\Revolution\modResource::class, [
            'alias' => $alias,
            'parent' => $parent,
            'deleted' => 0,
        ]);
        $isNew = !$resource;

        if ($dryRun) {
            echo "[dry-run] " . ($isNew ? 'create' : 'update') . " resource {$alias}\n";
            $count++;
            continue;
        }

        if (!$resource) {
            $resource = $modx->newObject($classKey);
            $resource->set('class_key', $classKey);
            $resource->set('context_key', 'web');
            $resource->set('createdon', time());
            $resource->set('publishedon', time());
            $resource->set('content', '');
        }

        $parentKey = (string)$parent;
        if (array_key_exists('menuindex', $data)) {
            $menuindex = (int)$data['menuindex'];
            $menuCounters[$parentKey] = max($menuCounters[$parentKey] ?? 0, $menuindex + 1);
        } else {
            $menuindex = $menuCounters[$parentKey] ?? 0;
            $menuCounters[$parentKey] = $menuindex + 1;
        }

        $resource->set('pagetitle', (string)$data['pagetitle']);
        $resource->set('longtitle', (string)($data['longtitle'] ?? ''));
        $resource->set('menutitle', (string)($data['menutitle'] ?? ''));
        $resource->set('description', (string)($data['description'] ?? ''));
        $resource->set('introtext', (string)($data['introtext'] ?? ''));
        if (array_key_exists('publishedon', $data)) {
            $resource->set('publishedon', (int)$data['publishedon']);
        }
        $resource->set('alias', $alias);
        $resource->set('parent', $parent);
        $resource->set('template', $templateId);
        $resource->set('content_type', $typeMap[$typeName]);
        $resource->set('isfolder', (int)($data['isfolder'] ?? 0));
        $resource->set('published', (int)($data['published'] ?? 1));
        $resource->set('hidemenu', (int)($data['hidemenu'] ?? 0));
        $resource->set('searchable', (int)($data['searchable'] ?? 1));
        $resource->set('cacheable', (int)($data['cacheable'] ?? 1));
        $resource->set('richtext', (int)($data['richtext'] ?? 0));
        $resource->set('menuindex', $menuindex);

        $content = (string)($data['content'] ?? '');
        $currentContent = (string)$resource->get('content');
        if ($isNew || $force || $currentContent === '') {
            $resource->set('content', $content);
        }

        if (!$resource->save()) {
            throw new RuntimeException("Cannot save resource: {$alias}");
        }
        $count++;
    }

    return $count;
}

function starter_apply_tv_values($modx, array $values, bool $dryRun, bool $force = false): int
{
    $count = 0;
    foreach ($values as $alias => $tvs) {
        $resource = $modx->getObject(\MODX\Revolution\modResource::class, [
            'alias' => (string)$alias,
            'deleted' => 0,
        ]);
        if (!$resource) {
            throw new RuntimeException("Resource not found for TV values: {$alias}");
        }
        $resourceId = (int)$resource->get('id');
        foreach ($tvs as $tvName => $value) {
            $tv = $modx->getObject(\MODX\Revolution\modTemplateVar::class, ['name' => (string)$tvName]);
            if (!$tv) {
                throw new RuntimeException("TV not found: {$tvName}");
            }

            if (!$force) {
                $existing = $modx->getObject(\MODX\Revolution\modTemplateVarResource::class, [
                    'tmplvarid' => $tv->get('id'),
                    'contentid' => $resourceId,
                ]);
                if ($existing && (string)$existing->get('value') !== '') {
                    echo "[skip] TV {$tvName} -> {$alias} (already set)\n";
                    continue;
                }
            }

            if ($dryRun) {
                echo "[dry-run] TV {$tvName} -> {$alias}\n";
                $count++;
                continue;
            }

            $tv->setValue($resourceId, $value);
            if ($tv->save() === false) {
                throw new RuntimeException("Cannot set TV {$tvName} for {$alias}");
            }
            $count++;
        }
    }

    return $count;
}

function starter_confirm(string $prompt = 'Continue? [y/N] ', int $timeout = 30): ?bool
{
    $isTty = function_exists('stream_isatty')
        ? @stream_isatty(STDIN)
        : (function_exists('posix_isatty') && @posix_isatty(STDIN));
    if (!$isTty) {
        return null;
    }

    echo $prompt;
    $read = [STDIN];
    $write = null;
    $except = null;
    $ready = @stream_select($read, $write, $except, $timeout);
    if (!$ready) {
        echo "\n";
        return false;
    }

    $answer = trim((string)fgets(STDIN));
    return in_array(strtolower($answer), ['y', 'yes'], true);
}

function starter_integration_registry($modx): array
{
    $resources = json_decode((string)$modx->getOption('integration_managed_resources', null, ''), true);
    $tvs = json_decode((string)$modx->getOption('integration_managed_tvs', null, ''), true);
    if (!is_array($resources)) {
        $resources = [];
    }
    if (!is_array($tvs)) {
        $tvs = [];
    }

    $cleanResources = [];
    foreach ($resources as $alias) {
        $alias = trim((string)$alias);
        if ($alias !== '') {
            $cleanResources[$alias] = true;
        }
    }

    $cleanTvs = [];
    foreach ($tvs as $alias => $names) {
        $alias = trim((string)$alias);
        if ($alias === '' || !is_array($names)) {
            continue;
        }
        $cleanTvs[$alias] = array_values(array_unique(array_filter(
            array_map('strval', $names),
            static fn($name) => $name !== ''
        )));
    }

    return [array_keys($cleanResources), $cleanTvs];
}

function starter_save_integration_registry($modx, array $resources, array $tvs, bool $dryRun): void
{
    $resources = array_values(array_unique(array_filter(
        array_map('strval', $resources),
        static fn($alias) => $alias !== ''
    )));
    sort($resources);
    ksort($tvs);

    starter_apply_settings($modx, [
        'integration_managed_resources' => json_encode($resources, JSON_UNESCAPED_UNICODE),
        'integration_managed_tvs' => json_encode($tvs, JSON_UNESCAPED_UNICODE),
    ], $dryRun);
}

function starter_integration_current(array $integration): array
{
    $resources = [];
    foreach (($integration['resources'] ?? []) as $data) {
        if (!is_array($data)) {
            continue;
        }
        $alias = trim((string)($data['alias'] ?? ''));
        if ($alias !== '') {
            $resources[$alias] = true;
        }
    }

    $tvs = [];
    foreach (($integration['tv_values'] ?? []) as $alias => $values) {
        $alias = trim((string)$alias);
        if ($alias === '' || !is_array($values)) {
            continue;
        }
        $tvs[$alias] = array_values(array_map('strval', array_keys($values)));
    }

    return [array_keys($resources), $tvs];
}

function starter_update_integration_registry($modx, array $integration, bool $dryRun): void
{
    [$previousResources, $previousTvs] = starter_integration_registry($modx);
    [$currentResources, $currentTvs] = starter_integration_current($integration);

    $resources = array_values(array_unique(array_merge($previousResources, $currentResources)));
    $tvs = $previousTvs;
    foreach ($currentTvs as $alias => $names) {
        $tvs[$alias] = array_values(array_unique(array_merge($tvs[$alias] ?? [], $names)));
    }

    starter_save_integration_registry($modx, $resources, $tvs, $dryRun);
}

function starter_prune_integration($modx, array $integration, bool $dryRun, bool $yes = false): array
{
    [$previousResources, $previousTvs] = starter_integration_registry($modx);
    [$currentResources, $currentTvs] = starter_integration_current($integration);
    $currentResourceSet = array_fill_keys($currentResources, true);

    $resourcePlan = [];
    $keepResources = [];
    $tvsAfter = $currentTvs;

    foreach ($previousResources as $alias) {
        if (isset($currentResourceSet[$alias])) {
            continue;
        }
        $resource = $modx->getObject(\MODX\Revolution\modResource::class, [
            'alias' => $alias,
            'deleted' => 0,
        ]);
        if (!$resource) {
            continue;
        }
        $id = (int)$resource->get('id');
        if ($id === (int)$modx->getOption('site_start')) {
            echo "[prune] skip resource \"{$alias}\": site_start\n";
            continue;
        }
        $children = $modx->getCount(\MODX\Revolution\modResource::class, [
            'parent' => $id,
            'deleted' => 0,
        ]);
        if ($children > 0) {
            echo "[prune] skip resource \"{$alias}\": {$children} child resource(s)\n";
            $keepResources[] = $alias;
            if (isset($previousTvs[$alias])) {
                $tvsAfter[$alias] = $previousTvs[$alias];
            }
            continue;
        }
        $resourcePlan[$alias] = ['resource' => $resource, 'id' => $id];
    }

    $tvPlan = [];
    $tvAliases = array_unique(array_merge(array_keys($currentTvs), array_keys($previousTvs)));
    foreach ($tvAliases as $alias) {
        if (!isset($currentResourceSet[$alias])) {
            continue;
        }
        $stale = array_values(array_diff($previousTvs[$alias] ?? [], $currentTvs[$alias] ?? []));
        if ($stale !== []) {
            $tvPlan[$alias] = $stale;
        }
    }

    if ($resourcePlan === [] && $tvPlan === []) {
        echo "[prune] nothing to delete\n";
        if (!$dryRun) {
            starter_save_integration_registry($modx, array_merge($currentResources, $keepResources), $tvsAfter, false);
        }
        return [];
    }

    echo "[prune] will delete:\n";
    foreach ($resourcePlan as $alias => $item) {
        echo "  resource: {$alias} (id {$item['id']})\n";
    }
    foreach ($tvPlan as $alias => $names) {
        echo "  TV values: {$alias}: " . implode(', ', $names) . "\n";
    }

    if ($dryRun) {
        return [];
    }

    if (!$yes) {
        $confirmed = starter_confirm('[prune] Continue? [y/N] ');
        if ($confirmed === null) {
            throw new RuntimeException('prune requires --yes in non-interactive mode');
        }
        if (!$confirmed) {
            throw new RuntimeException('prune cancelled');
        }
    }

    foreach ($tvPlan as $alias => $names) {
        $resource = $modx->getObject(\MODX\Revolution\modResource::class, [
            'alias' => $alias,
            'deleted' => 0,
        ]);
        if (!$resource) {
            continue;
        }
        $resourceId = (int)$resource->get('id');
        foreach ($names as $tvName) {
            $tv = $modx->getObject(\MODX\Revolution\modTemplateVar::class, ['name' => $tvName]);
            if (!$tv) {
                continue;
            }
            $value = $modx->getObject(\MODX\Revolution\modTemplateVarResource::class, [
                'tmplvarid' => $tv->get('id'),
                'contentid' => $resourceId,
            ]);
            if ($value) {
                $value->remove();
                echo "[prune] cleared TV {$alias}.{$tvName}\n";
            }
        }
    }

    foreach ($resourcePlan as $alias => $item) {
        $resourceId = (int)$item['id'];
        foreach ($modx->getCollection(\MODX\Revolution\modTemplateVarResource::class, ['contentid' => $resourceId]) as $value) {
            $value->remove();
        }
        if ($item['resource']->remove()) {
            echo "[prune] deleted resource {$alias}\n";
        } else {
            echo "[prune] WARN cannot delete resource {$alias}\n";
            $keepResources[] = $alias;
            if (isset($previousTvs[$alias])) {
                $tvsAfter[$alias] = $previousTvs[$alias];
            }
        }
    }

    starter_save_integration_registry($modx, array_merge($currentResources, $keepResources), $tvsAfter, false);

    return [
        'resources' => array_keys($resourcePlan),
        'tvs' => $tvPlan,
    ];
}

function starter_apply_seosuite_resources($modx, bool $dryRun): int
{
    $class = \Sterc\SeoSuite\Model\SeoSuiteResource::class;
    if (!class_exists($class)) {
        return 0;
    }

    $count = 0;
    foreach ($modx->getCollection(\MODX\Revolution\modResource::class, [
        'deleted' => 0,
        'published' => 1,
        'searchable' => 1,
    ]) as $resource) {
        $resourceId = (int)$resource->get('id');
        if ($resourceId < 1 || $modx->getObject($class, ['resource_id' => $resourceId])) {
            continue;
        }
        if ($dryRun) {
            echo "[dry-run] seosuite resource {$resourceId}\n";
            $count++;
            continue;
        }
        $row = $modx->newObject($class);
        $row->fromArray([
            'resource_id' => $resourceId,
            'keywords' => '',
            'use_default_meta' => 1,
            'meta_title' => '',
            'meta_description' => '',
            'index_type' => 1,
            'follow_type' => 1,
            'sitemap' => 1,
            'sitemap_prio' => '',
            'sitemap_changefreq' => '',
            'canonical' => 0,
            'canonical_uri' => '',
        ]);
        if (!$row->save()) {
            throw new RuntimeException("Cannot create SEO Suite row for resource {$resourceId}");
        }
        $count++;
    }

    return $count;
}

function starter_validate_integration($modx, array $integration): array
{
    $errors = [];
    $resources = $integration['resources'] ?? [];
    $tvValues = $integration['tv_values'] ?? [];
    $resourceIds = $integration['resource_ids'] ?? [];
    $settings = $integration['settings'] ?? [];

    if (!is_array($resources)) {
        $errors[] = 'resources must be an array';
        $resources = [];
    }
    if (!is_array($tvValues)) {
        $errors[] = 'tv_values must be an array';
        $tvValues = [];
    }
    if (!is_array($resourceIds)) {
        $errors[] = 'resource_ids must be an array';
        $resourceIds = [];
    }
    if (!is_array($settings)) {
        $errors[] = 'settings must be an array';
        $settings = [];
    }

    $existingByAlias = [];
    foreach ($modx->getCollection(\MODX\Revolution\modResource::class, ['deleted' => 0]) as $resource) {
        $existingByAlias[(string)$resource->get('alias')][] = (int)$resource->get('id');
    }

    $contentTypes = [];
    foreach ($modx->getCollection(\MODX\Revolution\modContentType::class) as $contentType) {
        $contentTypes[(string)$contentType->get('name')] = true;
    }

    $templates = [];
    foreach ($modx->getCollection(\MODX\Revolution\modTemplate::class) as $template) {
        $templates[strtolower((string)$template->get('templatename'))] = true;
    }

    $tvs = [];
    foreach ($modx->getCollection(\MODX\Revolution\modTemplateVar::class) as $tv) {
        $tvs[(string)$tv->get('name')] = (string)$tv->get('type');
    }

    $integrationAliases = [];
    foreach ($resources as $index => $data) {
        if (!is_array($data)) {
            $errors[] = "resources[{$index}]: item must be an array";
            continue;
        }
        $alias = trim((string)($data['alias'] ?? ''));
        if ($alias === '') {
            $errors[] = "resources[{$index}]: alias is required";
            continue;
        }
        if (isset($integrationAliases[$alias])) {
            $errors[] = "resources[{$index}] (alias \"{$alias}\"): duplicate alias";
            continue;
        }
        $integrationAliases[$alias] = $data;
    }

    $exists = static function (string $alias) use ($integrationAliases, $existingByAlias): bool {
        return isset($integrationAliases[$alias]) || isset($existingByAlias[$alias]);
    };
    $ambiguous = static function (string $alias) use ($integrationAliases, $existingByAlias): bool {
        return !isset($integrationAliases[$alias])
            && isset($existingByAlias[$alias])
            && count($existingByAlias[$alias]) > 1;
    };

    foreach ($resources as $index => $data) {
        if (!is_array($data)) {
            continue;
        }
        $alias = trim((string)($data['alias'] ?? ''));
        $label = $alias !== '' ? " (alias \"{$alias}\")" : '';

        if (trim((string)($data['pagetitle'] ?? '')) === '') {
            $errors[] = "resources[{$index}]{$label}: pagetitle is required";
        }

        $type = (string)($data['content_type'] ?? '');
        if (!isset($contentTypes[$type])) {
            $errors[] = "resources[{$index}]{$label}: content_type \"{$type}\" not found";
        }

        if (isset($data['template_name']) && trim((string)$data['template_name']) !== '') {
            $name = strtolower(trim((string)$data['template_name']));
            if (!isset($templates[$name])) {
                $errors[] = "resources[{$index}]{$label}: template_name \"{$data['template_name']}\" not found";
            }
        }

        if (isset($data['class_key']) && trim((string)$data['class_key']) !== '') {
            $classKey = starter_resource_class_key((string)$data['class_key']);
            if (!class_exists($classKey) || !is_a($classKey, \MODX\Revolution\modResource::class, true)) {
                $errors[] = "resources[{$index}]{$label}: class_key \"{$data['class_key']}\" is not a modResource class";
            }
        }

        if (isset($data['parent_alias']) && trim((string)$data['parent_alias']) !== '') {
            $parentAlias = trim((string)$data['parent_alias']);
            if (!$exists($parentAlias)) {
                $errors[] = "resources[{$index}]{$label}: parent_alias \"{$parentAlias}\" not found";
            } elseif ($ambiguous($parentAlias)) {
                $errors[] = "resources[{$index}]{$label}: parent_alias \"{$parentAlias}\" is ambiguous";
            }
        }

        if (isset($data['parent']) && (int)$data['parent'] > 0
            && !$modx->getObject(\MODX\Revolution\modResource::class, (int)$data['parent'])) {
            $errors[] = "resources[{$index}]{$label}: parent ID {$data['parent']} not found";
        }

        if (isset($data['template']) && (int)$data['template'] > 0
            && !$modx->getObject(\MODX\Revolution\modTemplate::class, (int)$data['template'])) {
            $errors[] = "resources[{$index}]{$label}: template ID {$data['template']} not found";
        }
    }

    try {
        starter_sort_resources($resources);
    } catch (Throwable $e) {
        $message = $e->getMessage();
        if (str_contains($message, 'Circular') || str_contains($message, 'own parent')) {
            $errors[] = 'resources: ' . $message;
        }
    }

    foreach ($tvValues as $alias => $values) {
        $alias = (string)$alias;
        if ($alias === '') {
            $errors[] = 'tv_values: resource alias is empty';
            continue;
        }
        if (!$exists($alias)) {
            $errors[] = "tv_values[\"{$alias}\"]: resource alias not found";
            continue;
        }
        if ($ambiguous($alias)) {
            $errors[] = "tv_values[\"{$alias}\"]: resource alias is ambiguous";
            continue;
        }
        if (!is_array($values)) {
            $errors[] = "tv_values[\"{$alias}\"]: must be an array of TV => value";
            continue;
        }
        foreach ($values as $tvName => $value) {
            $tvName = (string)$tvName;
            if (!isset($tvs[$tvName])) {
                $errors[] = "tv_values[\"{$alias}\"][\"{$tvName}\"]: TV not found";
                continue;
            }
            if ($tvs[$tvName] !== 'migx' || $value === '') {
                continue;
            }
            if (!is_string($value)) {
                $errors[] = "tv_values[\"{$alias}\"][\"{$tvName}\"]: MIGX value must be a JSON string";
                continue;
            }
            $decoded = json_decode($value, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $errors[] = "tv_values[\"{$alias}\"][\"{$tvName}\"]: invalid MIGX JSON (" . json_last_error_msg() . ')';
                continue;
            }
            if (!is_array($decoded) || !array_is_list($decoded)) {
                $errors[] = "tv_values[\"{$alias}\"][\"{$tvName}\"]: MIGX value must be a JSON array";
                continue;
            }
            foreach ($decoded as $rowIndex => $row) {
                if (!is_array($row)) {
                    $errors[] = "tv_values[\"{$alias}\"][\"{$tvName}\"][{$rowIndex}]: MIGX row must be an object";
                }
            }
        }
    }

    foreach ($resourceIds as $key => $alias) {
        $key = (string)$key;
        $alias = (string)$alias;
        if ($key === '') {
            $errors[] = 'resource_ids: key is empty';
            continue;
        }
        if ($alias === '' || !$exists($alias)) {
            $errors[] = "resource_ids[\"{$key}\"]: resource alias \"{$alias}\" not found";
            continue;
        }
        if ($ambiguous($alias)) {
            $errors[] = "resource_ids[\"{$key}\"]: resource alias \"{$alias}\" is ambiguous";
        }
    }

    foreach ($settings as $key => $value) {
        $key = (string)$key;
        if ($key === '') {
            $errors[] = 'settings: key is empty';
            continue;
        }
        if (!is_scalar($value) && $value !== null) {
            $errors[] = "settings[\"{$key}\"]: value must be scalar";
        }
    }

    return $errors;
}
