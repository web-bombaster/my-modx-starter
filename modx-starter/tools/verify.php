<?php
/**
 * Проверка уровня MODX (только чтение).
 *
 * Проверяет настройки, типы контента, ресурсы, шаблоны, администратора, ClientConfig,
 * источник медиа, сниппеты, TV, события плагинов и статические элементы.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "verify.php: только для CLI\n");
    exit(1);
}

require_once __DIR__ . '/bootstrap/roots.php';
require_once __DIR__ . '/bootstrap/lib.php';

starter_apply_env($root);

$configKey = starter_env('MODX_CONFIG_KEY', 'config');
$configFile = starter_config_file($root, $configKey);
if (!is_file($configFile)) {
    fwrite(STDERR, "[verify.php] FAIL: MODX не установлен (отсутствует {$configFile})\n");
    exit(1);
}

define('MODX_API_MODE', true);
require_once $root . '/index.php';

if (!isset($modx) || !($modx instanceof \MODX\Revolution\modX)) {
    fwrite(STDERR, "[verify.php] FAIL: не удалось инициализировать MODX\n");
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
        $expectedMasked = starter_mask_setting_value((string)$key, (string)$expected);
        $actualMasked = $actual === null ? 'нет' : starter_mask_setting_value((string)$key, $actual);
        $check(
            "настройка {$key}",
            $actual !== null && $actual === (string)$expected,
            "ожидалось '{$expectedMasked}', получено '{$actualMasked}'"
        );
    }

    $uploadFiles = $settingValue('upload_files') ?? '';
    $allowed = array_map('trim', explode(',', $uploadFiles));
    $check(
        'upload_files не содержит php/tpl',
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
            "тип контента {$name}",
            $type && (string)$type->get('mime_type') === $mime && (string)$type->get('file_extensions') === $extensions,
            $type ? "{$type->get('mime_type')} / {$type->get('file_extensions')}" : 'отсутствует'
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
            "ресурс {$alias}",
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
                : 'отсутствует'
        );
    }

    $robotsContent = $resourceObjects['robots'] ? (string)$resourceObjects['robots']->get('content') : '';
    $check(
        'robots закрывает manager/connectors',
        str_contains($robotsContent, "/{$managerDir}/") && str_contains($robotsContent, "/{$connectorsDir}/"),
        'содержимое robots'
    );
    $sitemapContent = $resourceObjects['sitemap'] ? (string)$resourceObjects['sitemap']->get('content') : '';
    $check(
        'sitemap использует SeoSuiteSitemap',
        str_contains($sitemapContent, 'SeoSuiteSitemap'),
        $sitemapContent
    );

    $home = $modx->getObject(\MODX\Revolution\modTemplate::class, ['templatename' => 'Home']);
    $base = $modx->getObject(\MODX\Revolution\modTemplate::class, ['templatename' => 'Base']);
    $check('шаблон Home существует', (bool)$home);
    $check('шаблон Base существует', (bool)$base);
    if ($home) {
        $check('шаблон Home статический', (bool)$home->get('static'));
    }
    if ($base) {
        $check('шаблон Base статический', (bool)$base->get('static'));
        $check(
            'default_template = Base',
            $base && (string)$settingValue('default_template') === (string)$base->get('id'),
            'default_template=' . ($settingValue('default_template') ?? 'отсутствует')
        );
    }

    $startResource = $modx->getObject(\MODX\Revolution\modResource::class, 1);
    $check(
        'ресурс site_start использует Home',
        $startResource && $home && (int)$startResource->get('template') === (int)$home->get('id') && (string)$settingValue('site_start') === '1',
        $startResource ? "template={$startResource->get('template')}" : 'ресурс 1 отсутствует'
    );

    $adminUser = starter_env('ADMIN_USER', 'admin');
    $admin = $modx->getObject(\MODX\Revolution\modUser::class, ['username' => $adminUser]);
    $check(
        "администратор {$adminUser} активен + sudo",
        $admin && (int)$admin->get('active') === 1 && (int)$admin->get('sudo') === 1
    );

    $mediaValues = starter_validate_media_settings(starter_media_settings());
    foreach ($mediaValues as $key => $expected) {
        $actual = $settingValue($key);
        $check("настройка медиа {$key}", $actual === $expected, "ожидалось '{$expected}', получено '" . ($actual ?? 'отсутствует') . "'");
    }

    $sourceName = $mediaValues['resource_media_source_name'];
    $source = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, ['name' => $sourceName]);
    $check('источник ResourceMediaPath существует', (bool)$source);
    if ($source) {
        $properties = $source->get('properties');
        if (is_string($properties)) {
            $properties = json_decode($properties, true) ?: [];
        }
        $basePath = is_array($properties['basePath'] ?? null) ? ($properties['basePath']['value'] ?? '') : '';
        $baseUrl = is_array($properties['baseUrl'] ?? null) ? ($properties['baseUrl']['value'] ?? '') : '';
        $check(
            'ResourceMediaPath: класс + stream',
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
    $check('RESOURCE_MEDIA_ROOT существует', is_dir($mediaRoot));
    $check('RESOURCE_MEDIA_ROOT доступен для записи', is_dir($mediaRoot) && is_writable($mediaRoot));
    $check(
        'resource_media_fallback отсутствует',
        !is_dir(MODX_BASE_PATH . $mediaValues['resource_media_fallback'])
    );
    $check('assets/migxfallback отсутствует', !is_dir(MODX_BASE_PATH . 'assets/migxfallback'));

    $mediaSnippet = $modx->getObject(\MODX\Revolution\modSnippet::class, ['name' => 'site_resource_media_path']);
    $check('сниппет site_resource_media_path', (bool)$mediaSnippet);
    if ($mediaSnippet) {
        $check('site_resource_media_path статический', (bool)$mediaSnippet->get('static'));
    }
    $migxSnippet = $modx->getObject(\MODX\Revolution\modSnippet::class, ['name' => 'migxResourceMediaPath'])
        ?: $modx->getObject(\MODX\Revolution\modSnippet::class, ['name' => 'migxresourcemediapath']);
    $check('сниппет migxResourceMediaPath (MIGX)', (bool)$migxSnippet);

    if ($source) {
        $tvs = $modx->getCollection(\MODX\Revolution\modTemplateVar::class, ['source' => $source->get('id')]);
        foreach ($tvs as $tv) {
            $type = (string)$tv->get('type');
            if (in_array($type, ['image', 'file', 'migx'], true)) {
                $description = (string)$tv->get('description');
                $hasWarning = function_exists('mb_stripos')
                    ? mb_stripos($description, 'сохраните ресурс') !== false
                    : stripos($description, 'сохраните ресурс') !== false;
                $check("предупреждение в описании TV {$tv->get('name')}", $hasWarning);
            }
        }
    }

    $plugin = $modx->getObject(\MODX\Revolution\modPlugin::class, ['name' => 'resource_media_cleanup']);
    $check('плагин resource_media_cleanup', $plugin && !(int)$plugin->get('disabled'));
    if ($plugin) {
        $events = [];
        foreach ($modx->getCollection(\MODX\Revolution\modPluginEvent::class, ['pluginid' => $plugin->get('id')]) as $event) {
            $events[] = (string)$event->get('event');
        }
        foreach (['OnResourceDelete', 'OnResourceDuplicate', 'OnFileManagerBeforeUpload'] as $requiredEvent) {
            $check("событие плагина {$requiredEvent}", in_array($requiredEvent, $events, true), implode(',', $events));
        }
    }

    $redirectPlugin = $modx->getObject(\MODX\Revolution\modPlugin::class, ['name' => 'site_redirect_canonical']);
    $check('плагин site_redirect_canonical', $redirectPlugin && !(int)$redirectPlugin->get('disabled'));
    if ($redirectPlugin) {
        $redirectEvents = [];
        foreach ($modx->getCollection(\MODX\Revolution\modPluginEvent::class, ['pluginid' => $redirectPlugin->get('id')]) as $event) {
            $redirectEvents[] = (string)$event->get('event');
        }
        $check('событие плагина OnWebPageInit', in_array('OnWebPageInit', $redirectEvents, true), implode(',', $redirectEvents));
    }

    $settingsTemplate = $modx->getObject(\MODX\Revolution\modTemplate::class, ['templatename' => 'Settings']);
    $check('шаблон Settings существует', (bool)$settingsTemplate);
    if ($settingsTemplate) {
        $check('шаблон Settings статический', (bool)$settingsTemplate->get('static'));
    }
    $settingsResource = $modx->getObject(\MODX\Revolution\modResource::class, ['alias' => 'site-settings', 'deleted' => 0]);
    $check(
        'ресурс site-settings (скрытый служебный)',
        $settingsResource
            && $settingsTemplate
            && (int)$settingsResource->get('template') === (int)$settingsTemplate->get('id')
            && (int)$settingsResource->get('published') === 0
            && (int)$settingsResource->get('hidemenu') === 1
            && (int)$settingsResource->get('searchable') === 0
            && (int)$settingsResource->get('cacheable') === 0,
        $settingsResource ? "template={$settingsResource->get('template')}, published={$settingsResource->get('published')}" : 'отсутствует'
    );
    if ($settingsResource) {
        $check(
            'настройка site_settings_page_id',
            (string)$settingValue('site_settings_page_id') === (string)$settingsResource->get('id'),
            'ожидалось ' . $settingsResource->get('id') . ', получено ' . ($settingValue('site_settings_page_id') ?? 'отсутствует')
        );
    }

    $siteIconsSource = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, ['name' => 'SiteIcons']);
    $check('источник SiteIcons существует', (bool)$siteIconsSource);
    if ($siteIconsSource) {
        $iconProps = $siteIconsSource->get('properties');
        if (is_string($iconProps)) {
            $iconProps = json_decode($iconProps, true) ?: [];
        }
        $allowedTypes = is_array($iconProps['allowedFileTypes'] ?? null) ? (string)($iconProps['allowedFileTypes']['value'] ?? '') : '';
        $iconBasePath = is_array($iconProps['basePath'] ?? null) ? (string)($iconProps['basePath']['value'] ?? '') : '';
        $iconBaseUrl = is_array($iconProps['baseUrl'] ?? null) ? (string)($iconProps['baseUrl']['value'] ?? '') : '';
        $check(
            'SiteIcons: класс + stream + только svg',
            (string)$siteIconsSource->get('class_key') === \MODX\Revolution\Sources\modFileMediaSource::class
                && (int)$siteIconsSource->get('is_stream') === 1
                && str_contains(strtolower($allowedTypes), 'svg'),
            "allowedFileTypes={$allowedTypes}"
        );
        $check(
            'SiteIcons basePath/baseUrl',
            str_contains($iconBasePath, 'assets/icons/ui') && str_contains($iconBaseUrl, 'assets/icons/ui'),
            "basePath={$iconBasePath}, baseUrl={$iconBaseUrl}"
        );
    }
    $check('каталог assets/icons/ui существует', is_dir(MODX_BASE_PATH . 'assets/icons/ui'));

    $siteAssetsSource = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, ['name' => 'SiteAssets']);
    $check('источник SiteAssets существует', (bool)$siteAssetsSource);
    if ($siteAssetsSource) {
        $assetsProps = $siteAssetsSource->get('properties');
        if (is_string($assetsProps)) {
            $assetsProps = json_decode($assetsProps, true) ?: [];
        }
        $assetsBaseUrl = is_array($assetsProps['baseUrl'] ?? null) ? (string)($assetsProps['baseUrl']['value'] ?? '') : '';
        $check('SiteAssets baseUrl', str_contains($assetsBaseUrl, 'assets'), "baseUrl={$assetsBaseUrl}");
    }
    if ($siteAssetsSource && $modx->getObject(\MODX\Revolution\modNamespace::class, ['name' => 'seosuite'])) {
        $check(
            'источник медиа SeoSuite по умолчанию = SiteAssets',
            (string)$settingValue('seosuite.default_media_source') === (string)$siteAssetsSource->get('id'),
            'ожидалось ' . $siteAssetsSource->get('id') . ', получено ' . ($settingValue('seosuite.default_media_source') ?? 'отсутствует')
        );
        $ogDefault = (string)$settingValue('seosuite.tab_social.default_og_image');
        $check(
            'SeoSuite default_og_image задан относительно SiteAssets',
            $ogDefault !== '' && !str_starts_with($ogDefault, '/') && !str_starts_with($ogDefault, 'assets/'),
            $ogDefault
        );
    }

    $requiredSnippets = ['site_settings', 'site_icon', 'site_email_from', 'site_email_list', 'site_validate_phone', 'site_format_phone'];
    foreach ($requiredSnippets as $snippetName) {
        $snippet = $modx->getObject(\MODX\Revolution\modSnippet::class, ['name' => $snippetName]);
        $check("сниппет {$snippetName} существует + статический", $snippet && (bool)$snippet->get('static'));
    }

    $requiredPlugins = [
        'site_settings_init' => ['OnWebPageInit'],
        'site_settings_cache' => ['OnDocFormSave', 'OnSiteRefresh'],
    ];
    foreach ($requiredPlugins as $pluginName => $requiredEvents) {
        $pluginObj = $modx->getObject(\MODX\Revolution\modPlugin::class, ['name' => $pluginName]);
        $check("плагин {$pluginName}", $pluginObj && !(int)$pluginObj->get('disabled'));
        if ($pluginObj) {
            $events = [];
            foreach ($modx->getCollection(\MODX\Revolution\modPluginEvent::class, ['pluginid' => $pluginObj->get('id')]) as $event) {
                $events[] = (string)$event->get('event');
            }
            foreach ($requiredEvents as $requiredEvent) {
                $check("событие {$requiredEvent} плагина {$pluginName}", in_array($requiredEvent, $events, true), implode(',', $events));
            }
        }
    }

    $socialsTv = $modx->getObject(\MODX\Revolution\modTemplateVar::class, ['name' => 'socials']);
    $check('TV socials существует', (bool)$socialsTv);
    if ($socialsTv && $settingsTemplate && $siteIconsSource) {
        $tvTemplates = [];
        foreach ($modx->getCollection(\MODX\Revolution\modTemplateVarTemplate::class, ['tmplvarid' => $socialsTv->get('id')]) as $link) {
            $tvTemplates[] = (int)$link->get('templateid');
        }
        $check(
            'источник TV socials = SiteIcons + шаблон Settings',
            (string)$socialsTv->get('type') === 'migx'
                && (int)$socialsTv->get('source') === (int)$siteIconsSource->get('id')
                && in_array((int)$settingsTemplate->get('id'), $tvTemplates, true),
            'source=' . $socialsTv->get('source') . ', templates=' . implode(',', $tvTemplates)
        );
    }

    $head = $modx->getObject(\MODX\Revolution\modChunk::class, ['name' => 'head']);
    $check('статический чанк head импортирован', $head && (bool)$head->get('static'));
} catch (Throwable $e) {
    fwrite(STDERR, '[verify.php] FAIL исключение: ' . $e->getMessage() . "\n");
    $failures++;
}

echo "[verify.php] готово: проверок {$checks}, ошибок {$failures}\n";
exit($failures > 0 ? 1 : 0);
