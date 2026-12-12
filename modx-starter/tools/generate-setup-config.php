<?php
/**
 * Generate setup/config.xml for the MODX Advanced installer.
 *
 * Runs inside the container: paths are absolute under DOCUMENT_ROOT.
 * inplace/unpacked depend on the distribution and on whether manager/ is
 * already present (clone of an initialized project).
 */

$starterRoot = dirname(__DIR__);
$projectRoot = basename($starterRoot) === 'modx-starter' ? dirname($starterRoot) : $starterRoot;
$root = $projectRoot;
$envFile = $root . '/.env';
if (!is_file($envFile)) {
    fwrite(STDERR, "generate-setup-config: .env not found\n");
    exit(1);
}

require_once __DIR__ . '/bootstrap/lib.php';

$env = starter_load_env($envFile);
$get = static fn(string $key, string $default = ''): string => (string)($env[$key] ?? $default);

$managerDir = trim($get('MODX_MANAGER_DIR', 'manager'), '/');
$connectorsDir = trim($get('MODX_CONNECTORS_DIR', 'connectors'), '/');
$configKey = $get('MODX_CONFIG_KEY', 'config');
$prefix = $get('MODX_TABLE_PREFIX', 'modx_');
$distribution = strtolower(trim($get('MODX_DISTRIBUTION', 'advanced')));

foreach ([
    'MODX_MANAGER_DIR' => $managerDir,
    'MODX_CONNECTORS_DIR' => $connectorsDir,
    'MODX_CONFIG_KEY' => $configKey,
    'MODX_TABLE_PREFIX' => $prefix,
] as $name => $value) {
    if (!preg_match('/^[A-Za-z0-9_-]+$/', $value)) {
        fwrite(STDERR, "generate-setup-config: invalid {$name}: '{$value}'\n");
        exit(1);
    }
}
if (!in_array($distribution, ['advanced', 'traditional'], true)) {
    fwrite(STDERR, "generate-setup-config: MODX_DISTRIBUTION must be advanced or traditional\n");
    exit(1);
}

// Deploy Local задаёт MYSQL_*; используем их же для MODX, чтобы не дублировать доступы.
$db = [
    'host' => $get('MYSQL_HOST', 'db'),
    'name' => $get('MYSQL_DATABASE', 'modx_starter'),
    'user' => $get('MYSQL_USER', 'modx_starter'),
    'pass' => $get('MYSQL_PASSWORD', 'modx_starter_local'),
];

$adminUser = $get('ADMIN_USER', 'admin');
$adminPass = $get('ADMIN_PASSWORD', 'admin123');
$adminEmail = $get('ADMIN_EMAIL', 'admin@example.com');
$language = $get('MODX_LANGUAGE', 'ru');

$basePath = $get('DOCUMENT_ROOT', '');
if ($basePath === '') {
    $basePath = $root . '/';
}
$basePath = rtrim(str_replace('\\', '/', $basePath), '/') . '/';

$httpHost = trim($get('HTTP_HOST', ''));
$httpHost = preg_replace('#^https?://#i', '', $httpHost);
$httpHost = rtrim($httpHost, '/');
if ($httpHost === '') {
    $httpHost = 'localhost';
    fwrite(STDERR, "generate-setup-config: HTTP_HOST is empty; using localhost\n");
}

// Первая установка advanced: 0/0 (установщик создаёт manager/connectors из core).
// Клон инициализированного проекта или traditional: 1/1.
$managerIndex = $root . '/' . $managerDir . '/index.php';
$inplace = ($distribution === 'traditional' || is_file($managerIndex)) ? 1 : 0;
$unpacked = $inplace;

$data = [
    'database_type' => 'mysql',
    'database_server' => $db['host'],
    'database' => $db['name'],
    'database_user' => $db['user'],
    'database_password' => $db['pass'],
    'database_connection_charset' => 'utf8mb4',
    'database_charset' => 'utf8mb4',
    'database_collation' => 'utf8mb4_unicode_ci',
    'table_prefix' => $prefix,
    // MODX_CONFIG_KEY задаётся в config.core.php (его патчит fetch-modx.sh),
    // а не в config.xml; здесь ключ только валидируется и печатается.
    'https_port' => '443',
    'http_host' => $httpHost,
    'inplace' => (string)$inplace,
    'unpacked' => (string)$unpacked,
    'language' => $language,
    'cmsadmin' => $adminUser,
    'cmspassword' => $adminPass,
    'cmsadminemail' => $adminEmail,
    'core_path' => $basePath . 'core/',
    'context_web_path' => $basePath,
    'context_web_url' => '/',
    'context_mgr_path' => $basePath . $managerDir . '/',
    'context_mgr_url' => '/' . $managerDir . '/',
    'context_connectors_path' => $basePath . $connectorsDir . '/',
    'context_connectors_url' => '/' . $connectorsDir . '/',
    'remove_setup_directory' => '0',
];

$xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<modx>\n";
foreach ($data as $key => $value) {
    $xml .= '  <' . $key . '>'
        . htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8')
        . '</' . $key . ">\n";
}
$xml .= "</modx>\n";

$setupDir = $root . '/setup';
if (!is_dir($setupDir) && !mkdir($setupDir, 0775, true) && !is_dir($setupDir)) {
    fwrite(STDERR, "generate-setup-config: cannot create {$setupDir}\n");
    exit(1);
}

$target = $setupDir . '/config.xml';
if (file_put_contents($target, $xml) === false) {
    fwrite(STDERR, "generate-setup-config: cannot write {$target}\n");
    exit(1);
}

printf(
    "setup/config.xml written (host=%s, config_key=%s, inplace=%d, unpacked=%d, core=%s)\n",
    $httpHost,
    $configKey,
    $inplace,
    $unpacked,
    $basePath . 'core/'
);
