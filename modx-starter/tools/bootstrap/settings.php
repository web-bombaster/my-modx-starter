<?php
/**
 * Базовые системные настройки (docs/decisions/tz.md §7.1–§7.4).
 * Этап скелета 3: применяются site-bootstrap.php.
 */

require_once __DIR__ . '/lib.php';

$preferredLocale = starter_env('LOCALE', 'ru_RU.utf8');
if (@setlocale(LC_ALL, $preferredLocale) === false) {
    foreach (['C.utf8', 'C.UTF-8', 'C'] as $fallbackLocale) {
        if (@setlocale(LC_ALL, $fallbackLocale) !== false) {
            $preferredLocale = $fallbackLocale;
            break;
        }
    }
}

$appEnv = starter_env('APP_ENV', 'local');

$settings = [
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
    'app_env' => $appEnv,
    'cultureKey' => 'ru',
    'manager_language' => 'ru',
    'locale' => $preferredLocale,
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

    // pThumb: пересобирать превью при изменении файла и чистить кэш по настройкам phpThumb
    'phpthumbof.check_mod_time' => '1',
    'pthumb.clean_level' => '1',
];

// site_url и http_host — настройки в БД, а не в конфиге: при переносе дампа
// на прод их нужно перезаписать под HTTP_HOST/SITE_URL из .env.
$httpHost = trim(starter_env('HTTP_HOST', ''));
$httpHost = (string)preg_replace('~^https?://~i', '', $httpHost);
$httpHost = rtrim($httpHost, '/');
if (($slashPos = strpos($httpHost, '/')) !== false) {
    $httpHost = substr($httpHost, 0, $slashPos);
}
$siteUrl = trim(starter_env('SITE_URL', ''));
if ($siteUrl === '' && $httpHost !== '') {
    $siteUrl = ($appEnv === 'prod' ? 'https://' : 'http://') . $httpHost . '/';
}
if ($siteUrl !== '' && !str_ends_with($siteUrl, '/')) {
    $siteUrl .= '/';
}
if ($httpHost === '' && $siteUrl !== '') {
    $parts = parse_url($siteUrl);
    if (!empty($parts['host'])) {
        $httpHost = $parts['host'] . (!empty($parts['port']) ? ':' . $parts['port'] : '');
    }
}
if ($httpHost !== '') {
    $settings['http_host'] = $httpHost;
}
if ($siteUrl !== '') {
    $settings['site_url'] = $siteUrl;
}

// Почта: local — MailHog, prod — MAIL_SMTP_* из .env; если их нет, явно
// сбрасываем MailHog-настройки, которые могли приехать из локального дампа.
if ($appEnv === 'local') {
    $settings = array_merge($settings, [
        'mail_use_smtp' => '1',
        'mail_smtp_hosts' => starter_env('MAIL_SMTP_HOSTS', 'mail'),
        'mail_smtp_port' => starter_env('MAIL_SMTP_PORT', '1025'),
        'mail_smtp_auth' => '0',
        'mail_smtp_secure' => '',
        'mail_smtp_user' => '',
        'mail_smtp_pass' => '',
        'mail_smtp_autotls' => '0',
    ]);
} else {
    $smtpHost = trim(starter_env('MAIL_SMTP_HOSTS', ''));
    if ($smtpHost !== '') {
        $smtpUser = starter_env('MAIL_SMTP_USER', '');
        $settings = array_merge($settings, [
            'mail_use_smtp' => starter_env('MAIL_USE_SMTP', '1'),
            'mail_smtp_hosts' => $smtpHost,
            'mail_smtp_port' => starter_env('MAIL_SMTP_PORT', '587'),
            'mail_smtp_auth' => starter_env('MAIL_SMTP_AUTH', $smtpUser !== '' ? '1' : '0'),
            'mail_smtp_secure' => starter_env('MAIL_SMTP_SECURE', ''),
            'mail_smtp_user' => $smtpUser,
            'mail_smtp_pass' => starter_env('MAIL_SMTP_PASS', ''),
            'mail_smtp_autotls' => starter_env('MAIL_SMTP_AUTOTLS', '0'),
        ]);
    } else {
        $settings = array_merge($settings, [
            'mail_use_smtp' => '0',
            'mail_smtp_hosts' => '',
            'mail_smtp_port' => '25',
            'mail_smtp_auth' => '0',
            'mail_smtp_secure' => '',
            'mail_smtp_user' => '',
            'mail_smtp_pass' => '',
            'mail_smtp_autotls' => '0',
        ]);
    }
}

$emailSender = trim(starter_env('EMAILSENDER', ''));
if ($emailSender !== '') {
    $settings['emailsender'] = $emailSender;
}

return $settings;
