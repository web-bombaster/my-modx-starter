<?php
/**
 * ResourceMediaPath media source settings (docs/decisions/tz.md §7.6).
 * Validation, settings, .htaccess and the MODX source are applied by
 * starter_apply_media_sources() / starter_ensure_media_root() in lib.php.
 *
 * Two sources share the same per-resource path:
 * - ResourceMediaPath: automatic image optimization (WebP, max width/height);
 * - ResourceMediaPathOriginal: originals without compression (optimize=0).
 */

require_once __DIR__ . '/lib.php';

$values = starter_media_settings();

$webpAvailable = false;
if (extension_loaded('imagick') && class_exists('Imagick')) {
    try {
        $webpAvailable = !empty(Imagick::queryFormats('WEBP'));
    } catch (Throwable $e) {
        $webpAvailable = false;
    }
}
if (!$webpAvailable && function_exists('imagewebp') && function_exists('gd_info')) {
    $gd = gd_info();
    $webpAvailable = !empty($gd['WebP Support']);
}

$optimizeDefault = $webpAvailable ? '1' : '0';
$pathTpl = '[[!site_resource_media_path? &createFolder=`1`]]';

$optimizationProperties = [
    'optimize' => [
        'name' => 'optimize',
        'desc' => '1 — оптимизировать загруженные изображения (WebP, лимит размеров); 0 — не оптимизировать. При отсутствии Imagick/GD WebP выставляется 0 автоматически.',
        'type' => 'textfield',
        'options' => [],
        'value' => $optimizeDefault,
        'lexicon' => '',
    ],
    'max_width' => [
        'name' => 'max_width',
        'desc' => 'Максимальная ширина изображения в пикселях (0 — без ограничения)',
        'type' => 'textfield',
        'options' => [],
        'value' => '1200',
        'lexicon' => '',
    ],
    'max_height' => [
        'name' => 'max_height',
        'desc' => 'Максимальная высота изображения в пикселях (0 — без ограничения)',
        'type' => 'textfield',
        'options' => [],
        'value' => '1200',
        'lexicon' => '',
    ],
    'quality' => [
        'name' => 'quality',
        'desc' => 'Качество WebP (рекомендуется 90–95)',
        'type' => 'textfield',
        'options' => [],
        'value' => '92',
        'lexicon' => '',
    ],
    'format' => [
        'name' => 'format',
        'desc' => 'Формат результата (webp)',
        'type' => 'textfield',
        'options' => [],
        'value' => 'webp',
        'lexicon' => '',
    ],
    'keep_original' => [
        'name' => 'keep_original',
        'desc' => '1 — сохранять оригинал после конвертации; 0 — удалять оригинал',
        'type' => 'textfield',
        'options' => [],
        'value' => '0',
        'lexicon' => '',
    ],
];

$originalProperties = $optimizationProperties;
$originalProperties['optimize']['value'] = '0';
$originalProperties['max_width']['value'] = '1800';
$originalProperties['max_height']['value'] = '1800';
$originalProperties['optimize']['desc'] = 'Для источника оригиналов оптимизация выключена (0). Можно включить вручную.';

return [
    'settings' => $values,
    'sources' => [
        [
            'name' => $values['resource_media_source_name'],
            'class_key' => 'MODX\\Revolution\\Sources\\modFileMediaSource',
            'basePath' => $pathTpl,
            'baseUrl' => $pathTpl,
            'description' => 'Загрузки TV в папку ресурса с автооптимизацией изображений',
            'properties' => $optimizationProperties,
        ],
        [
            'name' => $values['resource_media_original_source_name'],
            'class_key' => 'MODX\\Revolution\\Sources\\modFileMediaSource',
            'basePath' => $pathTpl,
            'baseUrl' => $pathTpl,
            'description' => 'Оригинальные изображения без сжатия (optimize=0)',
            'properties' => $originalProperties,
        ],
        [
            'name' => 'SiteAssets',
            'class_key' => 'MODX\\Revolution\\Sources\\modFileMediaSource',
            'basePath' => 'assets/',
            'baseUrl' => '/assets/',
            'description' => 'Статические ассеты сайта: изображения, OG-картинки, favicon',
        ],
        [
            'name' => 'SiteIcons',
            'class_key' => 'MODX\\Revolution\\Sources\\modFileMediaSource',
            'basePath' => 'assets/icons/ui/',
            'baseUrl' => 'assets/icons/ui/',
            'description' => 'Общий набор SVG-иконок для выбора в MIGX-полях',
            'properties' => [
                'allowedFileTypes' => [
                    'name' => 'allowedFileTypes',
                    'desc' => 'prop_file.allowedFileTypes_desc',
                    'type' => 'textfield',
                    'options' => [],
                    'value' => 'svg',
                    'lexicon' => 'core:source',
                ],
            ],
        ],
    ],
];
