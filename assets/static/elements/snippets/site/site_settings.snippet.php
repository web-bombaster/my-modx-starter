<?php
/**
 * Cached access layer for site settings stored in TVs of the service resource
 * (template "Settings", resource alias "site-settings", setting site_settings_page_id).
 *
 * {'!site_settings' | snippet}
 *   Loads settings and exposes them as $modx->config options / [[++key]] placeholders
 *   (compatible with $_modx->config.key in Fenom).
 * {'!site_settings' | snippet : ['return' => 'socials']}
 *   Returns MIGX rows of the socials TV as an array.
 * {'!site_settings' | snippet : ['return' => 'array']}
 *   Returns flat settings as ['key' => 'value'].
 * {'!site_settings' | snippet : ['return' => 'key', 'key' => 'brand_name']}
 *   Returns a single setting.
 *
 * Cache: cache_key "site_settings", item "data" (lifetime 0); invalidated by the
 * site_settings_cache plugin on resource save / cache refresh.
 */

$cacheItem = 'data';
$cacheOptions = [\xPDO\xPDO::OPT_CACHE_KEY => 'site_settings'];
$mode = trim((string)$modx->getOption('return', $scriptProperties, ''));

$settingsId = (int)$modx->getOption('site_settings_page_id', null, 0);
if ($settingsId < 1) {
    $resource = $modx->getObject(\MODX\Revolution\modResource::class, ['alias' => 'site-settings', 'deleted' => 0]);
    if ($resource) {
        $settingsId = (int)$resource->get('id');
    }
}
if ($settingsId < 1) {
    if ($mode === '') {
        return '';
    }
    return $mode === 'key' ? '' : [];
}

static $memo = [];
if (!isset($memo[$settingsId])) {
    $data = $modx->cacheManager->get($cacheItem, $cacheOptions);
    if (!is_array($data)
        || ($data['resource_id'] ?? 0) !== $settingsId
        || !isset($data['options']) || !is_array($data['options'])
        || !isset($data['socials']) || !is_array($data['socials'])) {

        $options = [];
        $socials = [];

        $tvTable = $modx->getTableName(\MODX\Revolution\modTemplateVarResource::class);
        $varTable = $modx->getTableName(\MODX\Revolution\modTemplateVar::class);
        $stmt = $modx->query(
            "SELECT tv.name, tvr.value
             FROM {$tvTable} tvr
             INNER JOIN {$varTable} tv ON tv.id = tvr.tmplvarid
             WHERE tvr.contentid = " . $settingsId
        );

        if ($stmt) {
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $name = (string)($row['name'] ?? '');
                $value = (string)($row['value'] ?? '');
                if ($name === '') {
                    continue;
                }
                if ($name === 'socials') {
                    $decoded = json_decode($value, true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $item) {
                            if (!is_array($item)) {
                                continue;
                            }
                            $icon = trim((string)($item['icon'] ?? ''));
                            $title = trim((string)($item['title'] ?? ''));
                            $url = trim((string)($item['url'] ?? ''));
                            if ($icon === '' && $url === '') {
                                continue;
                            }
                            $socials[] = [
                                'icon' => $icon,
                                'title' => $title,
                                'url' => $url,
                            ];
                        }
                    }
                } else {
                    $options[$name] = $value;
                }
            }
        }

        $data = [
            'resource_id' => $settingsId,
            'options' => $options,
            'socials' => $socials,
        ];
        $modx->cacheManager->set($cacheItem, $data, 0, $cacheOptions);
    }
    $memo[$settingsId] = $data;
}

$data = $memo[$settingsId];

if ($mode === '') {
    foreach ($data['options'] as $key => $value) {
        $modx->setOption($key, $value);
    }
    $modx->setPlaceholders($data['options'], '+');
    return '';
}

if ($mode === 'socials') {
    return $data['socials'];
}

if ($mode === 'array' || $mode === 'all') {
    return $data['options'];
}

if ($mode === 'key') {
    $key = trim((string)$modx->getOption('key', $scriptProperties, ''));
    return $key !== '' ? ($data['options'][$key] ?? '') : '';
}

if ($mode === 'data') {
    return $data;
}

return '';
