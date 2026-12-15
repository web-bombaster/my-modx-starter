<?php
/**
 * Base resources: robots, sitemap, privacy (docs/decisions/tz.md §10).
 * Skeleton stage 4: applied by site-bootstrap.php.
 */

require_once __DIR__ . '/lib.php';

$managerDir = trim(starter_env('MODX_MANAGER_DIR', 'manager'), '/');
$connectorsDir = trim(starter_env('MODX_CONNECTORS_DIR', 'connectors'), '/');

$robotsContent = <<<ROBOTS
User-agent: *
Allow: /

Disallow: /{$managerDir}/
Disallow: /{$connectorsDir}/
Disallow: /core/
Disallow: /assets/components/
Disallow: /setup/

Sitemap: [[++site_url]]sitemap.xml
ROBOTS;

$privacyContent = <<<PRIVACY
<p>Настоящая Политика конфиденциальности определяет порядок обработки и защиты персональных данных пользователей сайта.</p>
<p>Отправляя данные через формы на сайте, пользователь соглашается с настоящей Политикой.</p>
<p>Персональные данные используются только для обработки обращений и не передаются третьим лицам, за исключением случаев, предусмотренных законодательством.</p>
<p>По вопросам обработки персональных данных обращайтесь по контактам, указанным на сайте.</p>
PRIVACY;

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
        'content' => $robotsContent,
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
        'content' => '[[!SeoSuiteSitemap]]',
    ],
    'site_settings' => [
        'pagetitle' => 'Настройки сайта',
        'alias' => 'site-settings',
        'description' => 'Служебный ресурс: настройки сайта и соцсети.',
        'content_type' => 'HTML',
        'template_name' => 'Settings',
        'parent' => 0,
        'isfolder' => 0,
        'published' => 0,
        'hidemenu' => 1,
        'searchable' => 0,
        'cacheable' => 0,
        'richtext' => 0,
        'menuindex' => 99,
    ],
    'privacy' => [
        'pagetitle' => 'Политика конфиденциальности',
        'alias' => 'privacy',
        'content_type' => 'HTML',
        'template' => 0,
        'parent' => 0,
        // Контейнер, чтобы URL был /privacy/ (container_suffix), а не /privacy.
        'isfolder' => 1,
        'published' => 1,
        'hidemenu' => 1,
        'searchable' => 0,
        'cacheable' => 0,
        'richtext' => 0,
        'content' => $privacyContent,
    ],
];
