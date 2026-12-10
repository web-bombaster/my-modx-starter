<?php
/**
 * ResourceMediaPath media source (docs/decisions/tz.md §7.6).
 * Skeleton stage 3: validation and MODX upsert are implemented later.
 */

require_once __DIR__ . '/lib.php';

$values = starter_media_settings();

// TODO (stage 3):
// - validate: root inside assets/, path/fallback inside root, path contains {id};
// - ensure root exists and .htaccess is present;
// - upsert resource_media_* system settings;
// - upsert modMediaSource with basePath/baseUrl = [[!site_resource_media_path? &createFolder=`1`]].

return [
    'settings' => $values,
    'source' => [
        'name' => $values['resource_media_source_name'],
        'class_key' => 'MODX\\Revolution\\Sources\\modFileMediaSource',
        'basePath' => '[[!site_resource_media_path? &createFolder=`1`]]',
        'baseUrl' => '[[!site_resource_media_path? &createFolder=`1`]]',
        'description' => 'Загрузки TV в папку ресурса',
    ],
];
