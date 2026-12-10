<?php
/**
 * Base resources: robots, sitemap, privacy (docs/decisions/tz.md §10).
 * Skeleton stage 4: applied by site-bootstrap.php.
 */

return [
    'robots' => [
        'pagetitle' => 'robots.txt',
        'alias' => 'robots',
        'content_type' => 'Text',
        'template' => 0,
        'parent' => 0,
        'published' => 1,
        'hidemenu' => 1,
        'searchable' => 0,
        'cacheable' => 0,
        'richtext' => 0,
    ],
    'sitemap' => [
        'pagetitle' => 'sitemap.xml',
        'alias' => 'sitemap',
        'content_type' => 'XML',
        'template' => 0,
        'parent' => 0,
        'published' => 1,
        'hidemenu' => 1,
        'searchable' => 0,
        'cacheable' => 0,
        'richtext' => 0,
        'content' => '[[!pdoSitemap? &scheme=`full` &cache=`0`]]',
    ],
    'privacy' => [
        'pagetitle' => 'Политика конфиденциальности',
        'alias' => 'privacy',
        'content_type' => 'HTML',
        'template' => 0,
        'parent' => 0,
        'published' => 1,
        'hidemenu' => 1,
        'searchable' => 0,
        'cacheable' => 0,
        'richtext' => 0,
    ],
];
