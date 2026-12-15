<?php
/**
 * Site TVs. Skeleton stage 5: project TVs are added during integration.
 *
 * File/image/MIGX TVs that store uploads in the resource folder must:
 * - use source = resource_media_source_name (resolved to the actual
 *   ResourceMediaPath media source name from settings);
 * - have description with the "save resource first" warning.
 * TVs with the Filesystem/default source (source 0) must NOT have this warning.
 *
 * Group TVs by page block with 'category' => 'Название блока'. The starter
 * creates modCategory rows and sets rank for categories and TVs in array order.
 * Every block (except global header/footer/menu/popup/video modal) must expose
 * its texts, links and images via TVs; repeated items pulled from another
 * section are not duplicated here, only the block's own heading/description/link.
 *
 * Do not create date TVs (e.g. post_date/post_date_iso): use the resource
 * fields publishedon/pub_date and format them in the chunk with the site_date
 * snippet (format: long/iso/short/datetime).
 */

require_once __DIR__ . '/lib.php';

$warning = 'Перед загрузкой файлов сохраните ресурс хотя бы один раз — папка ресурса создаётся при сохранении.';

$settingsTemplates = ['Settings'];

return [
    'socials' => [
        'type' => 'migx',
        'caption' => 'Соцсети',
        'description' => '',
        'source' => 'SiteIcons',
        'category' => 'Настройки — Соцсети',
        'templates' => $settingsTemplates,
        'input_properties' => starter_migx_config(
            [
                ['field' => 'icon', 'caption' => 'Иконка', 'type' => 'image', 'description' => 'SVG-иконка соцсети из SiteIcons (assets/icons/ui/): квадратный viewBox, цвет через currentColor или без цветов, без скриптов и растровых PNG.'],
                ['title', 'Название (aria-label)'],
                ['url', 'Ссылка'],
            ],
            [['icon', 'Иконка'], ['title', 'Название'], ['url', 'Ссылка']]
        ),
    ],

    // 'example_hero_title' => [
    //     'type' => 'text',
    //     'caption' => 'Заголовок',
    //     'category' => 'Hero',
    //     'templates' => ['Home'],
    // ],

    // 'example_image' => [
    //     'type' => 'image',
    //     'caption' => 'Фон',
    //     'category' => 'Hero',
    //     'source' => 'resource_media_source_name',
    //     'description' => $warning,
    //     'templates' => ['Home'],
    // ],

    // 'example_items' => [
    //     'type' => 'migx',
    //     'caption' => 'Повторяемые элементы',
    //     'category' => 'Блок с элементами',
    //     'source' => 'resource_media_source_name',
    //     'templates' => ['Home'],
    //     'input_properties' => starter_migx_config(
    //         [
    //             ['title', 'Заголовок'],
    //             ['image', 'Изображение', 'image'],
    //         ],
    //         [['title', 'Заголовок'], ['image', 'Изображение']]
    //     ),
    // ],
];
