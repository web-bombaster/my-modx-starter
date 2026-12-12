<?php
/**
 * MODX-level verification (read-only).
 *
 * Checks settings, content types, resources, templates, admin, ClientConfig,
 * media source, snippets, TVs, plugin events and static elements.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "verify.php: CLI only\n");
    exit(1);
}

$starterRoot = dirname(__DIR__);
$projectRoot = basename($starterRoot) === 'modx-starter' ? dirname($starterRoot) : $starterRoot;
$root = $projectRoot;
require_once __DIR__ . '/bootstrap/lib.php';

$envFile = $root . '/.env';
if (is_file($envFile)) {
    foreach (starter_load_env($envFile) as $key => $value) {
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

$configKey = starter_env('MODX_CONFIG_KEY', 'config');
$configFile = $root . '/core/config/' . $configKey . '.inc.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "[verify.php] FAIL: MODX is not installed ({$configFile} missing)\n");
    exit(1);
}

define('MODX_API_MODE', true);
require_once $root . '/index.php';

if (!isset($modx) || !($modx instanceof \MODX\Revolution\modX)) {
    fwrite(STDERR, "[verify.php] FAIL: cannot initialize MODX\n");
    exit(1);
}
$modx->initialize('mgr');

$checks = 0;
$failures = 0;

$check = static function (string $label, bool $ok, string $detail = '') use (&$checks, &$failures): void {
    $checks++;
    if ($ok) {
        echo "[verify.php] OK {$label}\n";
        return;
    }
    $failures++;
    fwrite(STDERR, "[verify.php] FAIL {$label}" . ($detail !== '' ? " ({$detail})" : '') . "\n");
};

$settingValue = static function (string $key) use ($modx): ?string {
    $object = $modx->getObject(\MODX\Revolution\modSystemSetting::class, ['key' => $key]);
    return $object ? (string)$object->get('value') : null;
};

try {
    $expectedSettings = array_merge(
        require __DIR__ . '/bootstrap/settings.php',
        require __DIR__ . '/bootstrap/fenom.php'
    );
    foreach ($expectedSettings as $key => $expected) {
        $actual = $settingValue($key);
        $check(
            "setting {$key}",
            $actual !== null && $actual === (string)$expected,
            "expected '{$expected}', got '" . ($actual ?? 'missing') . "'"
        );
    }

    $uploadFiles = $settingValue('upload_files') ?? '';
    $allowed = array_map('trim', explode(',', $uploadFiles));
    $check(
        'upload_files excludes php/tpl',
        !in_array('php', $allowed, true) && !in_array('tpl', $allowed, true),
        $uploadFiles
    );

    $expectedTypes = [
        'HTML' => ['text/html', ''],
        'Text' => ['text/plain', '.txt'],
        'XML' => ['application/xml', '.xml'],
    ];
    $contentTypeNames = [];
    foreach ($expectedTypes as $name => [$mime, $extensions]) {
        $type = $modx->getObject(\MODX\Revolution\modContentType::class, ['name' => $name]);
        $check(
            "content type {$name}",
            $type && (string)$type->get('mime_type') === $mime && (string)$type->get('file_extensions') === $extensions,
            $type ? "{$type->get('mime_type')} / {$type->get('file_extensions')}" : 'missing'
        );
        if ($type) {
            $contentTypeNames[(int)$type->get('id')] = $name;
        }
    }

    $managerDir = starter_env('MODX_MANAGER_DIR', 'manager');
    $connectorsDir = starter_env('MODX_CONNECTORS_DIR', 'connectors');
    $resources = [
        'robots' => ['content type' => 'Text', 'uri' => 'robots.txt', 'isfolder' => 0],
        'sitemap' => ['content type' => 'XML', 'uri' => 'sitemap.xml', 'isfolder' => 0],
        'privacy' => ['content type' => 'HTML', 'uri' => 'privacy/', 'isfolder' => 1],
    ];
    $resourceObjects = [];
    foreach ($resources as $alias => $expected) {
        $resource = $modx->getObject(\MODX\Revolution\modResource::class, [
            'alias' => $alias,
            'parent' => 0,
            'deleted' => 0,
        ]);
        $resourceObjects[$alias] = $resource;
        $typeName = $resource ? ($contentTypeNames[(int)$resource->get('content_type')] ?? '') : '';
        $check(
            "resource {$alias}",
            $resource
                && (int)$resource->get('published') === 1
                && (int)$resource->get('hidemenu') === 1
                && (int)$resource->get('searchable') === 0
                && (int)$resource->get('cacheable') === 0
                && (int)$resource->get('isfolder') === $expected['isfolder']
                && (string)$resource->get('uri') === $expected['uri']
                && $typeName === $expected['content type'],
            $resource
                ? "uri={$resource->get('uri')}, type={$typeName}, isfolder={$resource->get('isfolder')}"
                : 'missing'
        );
    }

    $robotsContent = $resourceObjects['robots'] ? (string)$resourceObjects['robots']->get('content') : '';
    $check(
        'robots closes manager/connectors',
        str_contains($robotsContent, "/{$managerDir}/") && str_contains($robotsContent, "/{$connectorsDir}/"),
        'robots content'
    );
    $sitemapContent = $resourceObjects['sitemap'] ? (string)$resourceObjects['sitemap']->get('content') : '';
    $check(
        'sitemap uses SeoSuiteSitemap',
        str_contains($sitemapContent, 'SeoSuiteSitemap'),
        $sitemapContent
    );

    $home = $modx->getObject(\MODX\Revolution\modTemplate::class, ['templatename' => 'Home']);
    $base = $modx->getObject(\MODX\Revolution\modTemplate::class, ['templatename' => 'Base']);
    $check('template Home exists', (bool)$home);
    $check('template Base exists', (bool)$base);
    if ($home) {
        $check('Home template is static', (bool)$home->get('static'));
    }
    if ($base) {
        $check('Base template is static', (bool)$base->get('static'));
        $check(
            'default_template = Base',
            $base && (string)$settingValue('default_template') === (string)$base->get('id'),
            'default_template=' . ($settingValue('default_template') ?? 'missing')
        );
    }

    $startResource = $modx->getObject(\MODX\Revolution\modResource::class, 1);
    $check(
        'site_start resource uses Home',
        $startResource && $home && (int)$startResource->get('template') === (int)$home->get('id') && (string)$settingValue('site_start') === '1',
        $startResource ? "template={$startResource->get('template')}" : 'resource 1 missing'
    );

    $adminUser = starter_env('ADMIN_USER', 'admin');
    $admin = $modx->getObject(\MODX\Revolution\modUser::class, ['username' => $adminUser]);
    $check(
        "admin {$adminUser} active + sudo",
        $admin && (int)$admin->get('active') === 1 && (int)$admin->get('sudo') === 1
    );

    $clientConfigModel = rtrim(MODX_CORE_PATH, '/') . '/components/clientconfig/model/';
    $check('ClientConfig installed', is_dir($clientConfigModel . 'clientconfig'));
    if (is_dir($clientConfigModel . 'clientconfig')) {
        $modx->addPackage('clientconfig', $clientConfigModel);
        $clientConfig = require __DIR__ . '/bootstrap/clientconfig.php';
        $defaultSource = (int)$modx->getOption('default_media_source', null, 1);
        foreach ($clientConfig as $groupLabel => $settings) {
            $group = $modx->getObject('cgGroup', ['label' => $groupLabel]);
            $check("ClientConfig group {$groupLabel}", (bool)$group);
            foreach ($settings as $key => $definition) {
                $ccSetting = $modx->getObject('cgSetting', ['key' => $key]);
                $expectedXtype = starter_clientconfig_xtype((string)($definition[1] ?? 'textfield'));
                $expectedSource = in_array($expectedXtype, ['modx-panel-tv-image', 'modx-panel-tv-file'], true)
                    ? $defaultSource
                    : 0;
                $ok = $ccSetting
                    && (string)$ccSetting->get('xtype') === $expectedXtype
                    && (int)$ccSetting->get('source') === $expectedSource
                    && $group
                    && (int)$ccSetting->get('group') === (int)$group->get('id');
                $check("ClientConfig key {$key}", $ok, $ccSetting ? "xtype={$ccSetting->get('xtype')}" : 'missing');
            }
        }
    }

    $mediaValues = starter_validate_media_settings(starter_media_settings());
    foreach ($mediaValues as $key => $expected) {
        $actual = $settingValue($key);
        $check("media setting {$key}", $actual === $expected, "expected '{$expected}', got '" . ($actual ?? 'missing') . "'");
    }

    $sourceName = $mediaValues['resource_media_source_name'];
    $source = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, ['name' => $sourceName]);
    $check('ResourceMediaPath source exists', (bool)$source);
    if ($source) {
        $properties = $source->get('properties');
        if (is_string($properties)) {
            $properties = json_decode($properties, true) ?: [];
        }
        $basePath = is_array($properties['basePath'] ?? null) ? ($properties['basePath']['value'] ?? '') : '';
        $baseUrl = is_array($properties['baseUrl'] ?? null) ? ($properties['baseUrl']['value'] ?? '') : '';
        $check(
            'ResourceMediaPath class + stream',
            (string)$source->get('class_key') === \MODX\Revolution\Sources\modFileMediaSource::class
                && (int)$source->get('is_stream') === 1
        );
        $check(
            'ResourceMediaPath basePath/baseUrl',
            str_contains((string)$basePath, 'site_resource_media_path')
                && str_contains((string)$baseUrl, 'site_resource_media_path'),
            "basePath={$basePath}, baseUrl={$baseUrl}"
        );
    }

    $mediaRoot = MODX_BASE_PATH . $mediaValues['resource_media_root'];
    $check('RESOURCE_MEDIA_ROOT exists', is_dir($mediaRoot));
    $check('RESOURCE_MEDIA_ROOT writable', is_dir($mediaRoot) && is_writable($mediaRoot));
    $check(
        'resource_media_fallback is absent',
        !is_dir(MODX_BASE_PATH . $mediaValues['resource_media_fallback'])
    );
    $check('assets/migxfallback is absent', !is_dir(MODX_BASE_PATH . 'assets/migxfallback'));

    $mediaSnippet = $modx->getObject(\MODX\Revolution\modSnippet::class, ['name' => 'site_resource_media_path']);
    $check('snippet site_resource_media_path', (bool)$mediaSnippet);
    if ($mediaSnippet) {
        $check('site_resource_media_path is static', (bool)$mediaSnippet->get('static'));
    }
    $migxSnippet = $modx->getObject(\MODX\Revolution\modSnippet::class, ['name' => 'migxResourceMediaPath'])
        ?: $modx->getObject(\MODX\Revolution\modSnippet::class, ['name' => 'migxresourcemediapath']);
    $check('snippet migxResourceMediaPath (MIGX)', (bool)$migxSnippet);

    if ($source) {
        $tvs = $modx->getCollection(\MODX\Revolution\modTemplateVar::class, ['source' => $source->get('id')]);
        foreach ($tvs as $tv) {
            $type = (string)$tv->get('type');
            if (in_array($type, ['image', 'file', 'migx'], true)) {
                $description = (string)$tv->get('description');
                $hasWarning = function_exists('mb_stripos')
                    ? mb_stripos($description, 'сохраните ресурс') !== false
                    : stripos($description, 'сохраните ресурс') !== false;
                $check("TV {$tv->get('name')} description warning", $hasWarning);
            }
        }
    }

    $plugin = $modx->getObject(\MODX\Revolution\modPlugin::class, ['name' => 'resource_media_cleanup']);
    $check('plugin resource_media_cleanup', $plugin && !(int)$plugin->get('disabled'));
    if ($plugin) {
        $events = [];
        foreach ($modx->getCollection(\MODX\Revolution\modPluginEvent::class, ['pluginid' => $plugin->get('id')]) as $event) {
            $events[] = (string)$event->get('event');
        }
        foreach (['OnResourceDelete', 'OnResourceDuplicate', 'OnFileManagerBeforeUpload'] as $requiredEvent) {
            $check("plugin event {$requiredEvent}", in_array($requiredEvent, $events, true), implode(',', $events));
        }
    }

    $redirectPlugin = $modx->getObject(\MODX\Revolution\modPlugin::class, ['name' => 'site_redirect_canonical']);
    $check('plugin site_redirect_canonical', $redirectPlugin && !(int)$redirectPlugin->get('disabled'));
    if ($redirectPlugin) {
        $redirectEvents = [];
        foreach ($modx->getCollection(\MODX\Revolution\modPluginEvent::class, ['pluginid' => $redirectPlugin->get('id')]) as $event) {
            $redirectEvents[] = (string)$event->get('event');
        }
        $check('plugin event OnWebPageInit', in_array('OnWebPageInit', $redirectEvents, true), implode(',', $redirectEvents));
    }

    $head = $modx->getObject(\MODX\Revolution\modChunk::class, ['name' => 'head']);
    $check('static chunk head imported', $head && (bool)$head->get('static'));
} catch (Throwable $e) {
    fwrite(STDERR, '[verify.php] FAIL exception: ' . $e->getMessage() . "\n");
    $failures++;
}

echo "[verify.php] done: {$checks} checks, {$failures} failure(s)\n";
exit($failures > 0 ? 1 : 0);
