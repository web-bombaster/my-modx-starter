<?php
/**
 * ResourceMediaPath media source settings (docs/decisions/tz.md §7.6).
 * Validation, settings, .htaccess and the MODX source are applied by
 * starter_apply_media_sources() / starter_ensure_media_root() in lib.php.
 */

require_once __DIR__ . '/lib.php';

$values = starter_media_settings();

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
