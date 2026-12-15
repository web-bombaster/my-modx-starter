<?php
/**
 * Example project content for site-bootstrap.php.
 *
 * Copy to tools/bootstrap/integration.php and adapt.
 *
 * Validation runs before anything is applied: aliases, parents, templates,
 * content types, TVs and MIGX JSON are checked together, so all errors are
 * reported at once.
 *
 * TV values are filled only when empty; run site-bootstrap.php --force to
 * overwrite existing values.
 */

$migx = static fn(array $rows): string => json_encode($rows, JSON_UNESCAPED_UNICODE);

return [
    // Resources are sorted automatically by parent_alias.
    'resources' => [
        'services' => [
            'alias' => 'services',
            'pagetitle' => 'Услуги',
            'description' => 'Список услуг.',
            'content_type' => 'HTML',
            'template_name' => 'Base', // must exist in assets/static/elements/templates/
            'parent' => 0,
            'isfolder' => 1,
            'menuindex' => 2,
        ],
        'service_demo' => [
            'alias' => 'service-demo',
            'pagetitle' => 'Демо-услуга',
            'content' => '<p>Описание услуги.</p>',
            'content_type' => 'HTML',
            'template_name' => 'Base',
            'parent_alias' => 'services',
            'isfolder' => 1,
            'hidemenu' => 1,
            'searchable' => 1,
            'menuindex' => 0,
        ],
        'site_settings' => [
            'alias' => 'site-settings',
            'pagetitle' => 'Настройки сайта',
            'description' => 'Служебный ресурс настроек сайта.',
            'content_type' => 'HTML',
            'template_name' => 'Settings',
            'parent' => 0,
            'published' => 0,
            'hidemenu' => 1,
            'searchable' => 0,
            'cacheable' => 0,
            'menuindex' => 99,
        ],
        'contacts' => [
            'alias' => 'contacts',
            'pagetitle' => 'Контакты',
            'content' => '/#contacts',
            'content_type' => 'HTML',
            'class_key' => 'weblink',
            'template' => 0,
            'parent' => 0,
            'hidemenu' => 0,
            'menuindex' => 5,
        ],
    ],

    // TVs must be defined in tools/bootstrap/tvs.php first.
    // MIGX values are JSON strings; --force overwrites non-empty values.
    //
    // 'tv_values' => [
    //     'index' => [
    //         'hero_title' => 'Заголовок главной',
    //         'items' => $migx([
    //             ['MIGX_id' => 1, 'title' => 'Первый элемент', 'image' => '/assets/img/example.jpg'],
    //         ]),
    //     ],
    //     'service-demo' => [
    //         'service_image' => '/assets/img/example.jpg',
    //     ],
    // ],

    'settings' => [
        'site_name' => 'Example Site',
    ],

    // IDs of integration resources exposed as system settings, e.g. for
    // pdoResources parents in templates.
    'resource_ids' => [
        'services_container_id' => 'services',
        'site_settings_page_id' => 'site-settings',
    ],
];
