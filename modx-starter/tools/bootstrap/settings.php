<?php
/**
 * Base system settings (docs/decisions/tz.md §7.1–§7.4).
 * Skeleton stage 3: applied by site-bootstrap.php.
 */

require_once __DIR__ . '/lib.php';

return [
    // 7.1 URL и ЧПУ
    'friendly_urls' => '1',
    'use_alias_path' => '1',
    'friendly_urls_strict' => '1',
    'request_method_strict' => '1',
    'link_tag_scheme' => 'full',
    'automatic_alias' => '1',
    'friendly_alias_realtime' => '1',
    'friendly_alias_restrict_chars' => 'alphanumeric',
    'global_duplicate_uri_check' => '1',
    'friendly_alias_translit' => 'russian',
    'friendly_alias_translit_class' => 'modx.translit.modTransliterate',
    'friendly_alias_translit_class_path' => '{core_path}components/translit/model/',
    'friendly_alias_lowercase_only' => '1',
    'container_suffix' => '/',
    'use_weblink_target' => '1',

    // 7.2 Сайт, локаль, manager
    // site_start (1) и default_template (ID шаблона Base) назначает post-install.php.
    'site_name' => starter_env('SITE_NAME', 'MODX Starter'),
    'app_env' => starter_env('APP_ENV', 'local'),
    'cultureKey' => 'ru',
    'manager_language' => 'ru',
    'locale' => 'ru_RU.utf8',
    'date_timezone' => 'Europe/Moscow',
    'modx_charset' => 'utf-8',
    'manager_date_format' => 'd-m-Y',
    'manager_week_start' => '1',
    'allow_multiple_emails' => '0',
    'default_media_source' => '1',
    'which_editor' => 'TinyMCE',
    'which_element_editor' => 'Ace',
    'auto_check_pkg_updates' => '0',
    'send_powered_by_header' => '0',

    // 7.3 Загрузка файлов
    'upload_maxsize' => '26214400',
    'upload_translit' => '1',
    // upload_files не переопределяем: остаётся значение MODX по умолчанию (без php/tpl).

    // 7.4 Manager, публикация, уведомления
    'hidemenu_default' => '1',
    'publish_default' => '1',
    'resource_tree_node_tooltip' => 'alias',
    'tvs_below_content' => '1',
    'welcome_screen' => '0',
    'feed_modx_news_enabled' => '0',
    'feed_modx_security_enabled' => '0',
    'log_deprecated' => '0',
];
