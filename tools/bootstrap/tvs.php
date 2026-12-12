<?php
/**
 * Site TVs. Skeleton stage 5: project TVs are added during integration.
 *
 * Every file/image/MIGX TV must:
 * - use source = resource_media_source_name;
 * - have description with the "save resource first" warning.
 */

require_once __DIR__ . '/lib.php';

$warning = 'Перед загрузкой файлов сохраните ресурс хотя бы один раз — папка ресурса создаётся при сохранении.';

return [
    // 'example_image' => [
    //     'type' => 'image',
    //     'source' => 'resource_media_source_name',
    //     'description' => $warning,
    // ],

    // 'example_items' => [
    //     'type' => 'migx',
    //     'caption' => 'Повторяемые элементы',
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
