<?php
/**
 * Generate setup/config.xml for the MODX Advanced installer.
 * Skeleton stage 2: paths and inplace/unpacked flags are read from .env.
 */

$root = dirname(__DIR__);
$envFile = $root . '/.env';
if (!is_file($envFile)) {
    fwrite(STDERR, "generate-setup-config: .env not found\n");
    exit(1);
}
require_once __DIR__ . '/bootstrap/lib.php';

$env = starter_load_env($envFile);
$get = static fn(string $key, string $default = ''): string => (string)($env[$key] ?? $default);

$managerDir = $get('MODX_MANAGER_DIR', 'manager');
$connectorsDir = $get('MODX_CONNECTORS_DIR', 'connectors');
$configKey = $get('MODX_CONFIG_KEY', 'config');
$prefix = $get('MODX_TABLE_PREFIX', 'modx_');
// Deploy Local задаёт MYSQL_*; используем их же для MODX, чтобы не дублировать доступы.
$db = [
    'host' => $get('MYSQL_HOST', 'db'),
    'name' => $get('MYSQL_DATABASE', 'modx_starter'),
    'user' => $get('MYSQL_USER', 'modx_starter'),
    'pass' => $get('MYSQL_PASSWORD', 'modx_starter_local'),
];

$xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<config>
  <database_type>mysql</database_type>
  <database_server>{$db['host']}</database_server>
  <database>{$db['name']}</database>
  <database_user>{$db['user']}</database_user>
  <database_password>{$db['pass']}</database_password>
  <table_prefix>{$prefix}</table_prefix>
  <database_connection_charset>utf8mb4</database_connection_charset>
  <config_key>{$configKey}</config_key>
  <context_mgr_path>{$managerDir}</context_mgr_path>
  <context_mgr_url>/{$managerDir}/</context_mgr_url>
  <context_connectors_path>{$connectorsDir}</context_connectors_path>
  <context_connectors_url>/{$connectorsDir}/</context_connectors_url>
  <inplace>0</inplace>
  <unpacked>0</unpacked>
</config>
XML;

$setupDir = $root . '/setup';
if (!is_dir($setupDir)) {
    mkdir($setupDir, 0775, true);
}
file_put_contents($setupDir . '/config.xml', $xml);
echo "setup/config.xml written\n";
