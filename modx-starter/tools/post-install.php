<?php
/**
 * Post-install:
 * - rewrite config.core.php / core config paths to portable relative paths
 * - ensure local admin from ADMIN_USER / ADMIN_PASSWORD / ADMIN_EMAIL
 * - assign Home to resource 1, default_template = Base
 *
 * Usage: php modx-starter/tools/post-install.php [--force] [--dry-run]
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "post-install: CLI only\n");
    exit(1);
}

$starterRoot = dirname(__DIR__);
$projectRoot = basename($starterRoot) === 'modx-starter' ? dirname($starterRoot) : $starterRoot;
$root = $projectRoot;
require_once __DIR__ . '/bootstrap/lib.php';

$envFile = $root . '/.env';
if (is_file($envFile)) {
    foreach (starter_load_env($envFile) as $key => $value) {
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

$dryRun = in_array('--dry-run', $argv, true);
$force = in_array('--force', $argv, true);

$configKey = starter_env('MODX_CONFIG_KEY', 'config');
$managerDir = trim(starter_env('MODX_MANAGER_DIR', 'manager'), '/');
$connectorsDir = trim(starter_env('MODX_CONNECTORS_DIR', 'connectors'), '/');
$adminUser = starter_env('ADMIN_USER', 'admin');
$adminPass = starter_env('ADMIN_PASSWORD', 'admin123');
$adminEmail = starter_env('ADMIN_EMAIL', 'admin@example.com');

$configFile = $root . '/core/config/' . $configKey . '.inc.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "post-install: MODX is not installed ({$configFile} missing)\n");
    exit(1);
}

$writeFile = static function (string $path, string $content, bool $dryRun): void {
    if ($dryRun) {
        echo "[dry-run] write portable config: " . substr($path, strlen($root) + 1) . "\n";
        return;
    }
    if (file_put_contents($path, $content) === false) {
        throw new RuntimeException("Cannot write {$path}");
    }
};

$configKeyExport = var_export($configKey, true);

try {
    $writeFile(
        $root . '/config.core.php',
        "<?php\n\ndefine('MODX_CORE_PATH', __DIR__ . '/core/');\ndefine('MODX_CONFIG_KEY', {$configKeyExport});\n",
        $dryRun
    );

    foreach (['/' . $managerDir, '/' . $connectorsDir] as $dir) {
        $path = $root . $dir . '/config.core.php';
        if (!is_file($path)) {
            continue;
        }
        $writeFile(
            $path,
            "<?php\n\ndefine('MODX_CORE_PATH', dirname(__DIR__) . '/core/');\ndefine('MODX_CONFIG_KEY', {$configKeyExport});\n",
            $dryRun
        );
    }

    $content = (string)file_get_contents($configFile);
    $replacements = [
        '/\$modx_assets_path\s*=\s*\'[^\']*\';/' => "\$modx_assets_path = dirname(__DIR__, 2) . '/assets/';",
        '/\$modx_assets_url\s*=\s*\'[^\']*\';/' => "\$modx_assets_url = '/assets/';",
        '/\$modx_base_path\s*=\s*\'[^\']*\';/' => "\$modx_base_path = dirname(__DIR__, 2) . '/';",
        '/\$modx_base_url\s*=\s*\'[^\']*\';/' => "\$modx_base_url = '/';",
        '/\$modx_core_path\s*=\s*\'[^\']*\';/' => "\$modx_core_path = dirname(__DIR__, 2) . '/core/';",
        '/\$modx_connectors_path\s*=\s*\'[^\']*\';/' => "\$modx_connectors_path = dirname(__DIR__, 2) . '/{$connectorsDir}/';",
        '/\$modx_connectors_url\s*=\s*\'[^\']*\';/' => "\$modx_connectors_url = '/{$connectorsDir}/';",
        '/\$modx_manager_path\s*=\s*\'[^\']*\';/' => "\$modx_manager_path = dirname(__DIR__, 2) . '/{$managerDir}/';",
        '/\$modx_manager_url\s*=\s*\'[^\']*\';/' => "\$modx_manager_url = '/{$managerDir}/';",
        '/\$modx_processors_path\s*=\s*\'[^\']*\';/' => "\$modx_processors_path = MODX_CORE_PATH . 'src/Revolution/Processors/';",
    ];
    foreach ($replacements as $pattern => $replacement) {
        $content = (string)preg_replace_callback($pattern, static fn() => $replacement, $content);
    }
    if ($content !== '') {
        $writeFile($configFile, $content, $dryRun);
    }

    define('MODX_API_MODE', true);
    require_once $root . '/index.php';

    if (!isset($modx) || !($modx instanceof \MODX\Revolution\modX)) {
        throw new RuntimeException('cannot initialize MODX');
    }
    $modx->initialize('mgr');
    $modx->setOption(\xPDO\xPDO::OPT_SETUP, true);

    $user = $modx->getObject(\MODX\Revolution\modUser::class, ['username' => $adminUser]);
    if ($dryRun) {
        echo $user ? "[dry-run] update admin {$adminUser}\n" : "[dry-run] create admin {$adminUser}\n";
    } else {
        if (!$user) {
            $user = $modx->newObject(\MODX\Revolution\modUser::class);
            $user->set('username', $adminUser);
            $user->set('password', $adminPass);
            $user->set('active', 1);
            $user->setSudo(true);
            if (!$user->save()) {
                throw new RuntimeException("Cannot create admin user {$adminUser}");
            }
        } else {
            $user->set('active', 1);
            $user->setSudo(true);
            if ($force) {
                $user->set('password', $adminPass);
            }
            if (!$user->save()) {
                throw new RuntimeException("Cannot update admin user {$adminUser}");
            }
        }

        $profile = $modx->getObject(\MODX\Revolution\modUserProfile::class, ['internalKey' => $user->get('id')]);
        if (!$profile) {
            $profile = $modx->newObject(\MODX\Revolution\modUserProfile::class);
            $profile->set('internalKey', $user->get('id'));
            $profile->set('fullname', $adminUser);
            $profile->set('blocked', 0);
        }
        if ($profile->get('email') === '' || $profile->get('email') === null || $force) {
            $profile->set('email', $adminEmail);
        }
        if (!$profile->save()) {
            throw new RuntimeException("Cannot save admin profile {$adminUser}");
        }
        echo "[post-install] admin ensured: {$adminUser}\n";
    }

    $home = $modx->getObject(\MODX\Revolution\modTemplate::class, ['templatename' => 'Home']);
    $base = $modx->getObject(\MODX\Revolution\modTemplate::class, ['templatename' => 'Base']);
    if (!$home || !$base) {
        throw new RuntimeException('templates Home/Base are not imported; run static sync before post-install');
    }

    $resource = $modx->getObject(\MODX\Revolution\modResource::class, 1);
    if (!$resource) {
        throw new RuntimeException('resource id=1 (site_start) not found');
    }

    if ($dryRun) {
        echo "[dry-run] assign Home to resource 1, default_template=Base\n";
    } else {
        $resource->set('template', $home->get('id'));
        if (!$resource->save()) {
            throw new RuntimeException('Cannot assign Home template to resource 1');
        }
        starter_apply_settings($modx, [
            'site_start' => '1',
            'default_template' => (string)$base->get('id'),
        ], false);
        echo "[post-install] Home/Base assigned\n";
    }

    if (!$dryRun && $modx->getCacheManager()) {
        $modx->cacheManager->refresh();
    }

    echo "[post-install] done" . ($dryRun ? ' (dry-run)' : '') . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, '[post-install] ERROR: ' . $e->getMessage() . "\n");
    exit(1);
}
