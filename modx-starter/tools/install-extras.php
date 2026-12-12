<?php
/**
 * Install transport packages from modx-starter/packages/ into MODX 3.
 *
 * Idempotent: already-installed packages are skipped.
 * Zips are copied to core/packages/ because modTransportPackage::install()
 * resolves them through the "source" field.
 *
 * Usage: php modx-starter/tools/install-extras.php [--dry-run]
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "install-extras: CLI only\n");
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

$configKey = starter_env('MODX_CONFIG_KEY', 'config');
$configFile = $root . '/core/config/' . $configKey . '.inc.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "install-extras: MODX is not installed ({$configFile} missing)\n");
    exit(1);
}

$packagesDir = $starterRoot . '/packages';
$zips = glob($packagesDir . '/*.transport.zip') ?: [];
if ($zips === []) {
    echo "[install-extras] no packages/*.transport.zip; nothing to do\n";
    exit(0);
}

define('MODX_API_MODE', true);
require_once $root . '/index.php';

if (!isset($modx) || !($modx instanceof \MODX\Revolution\modX)) {
    fwrite(STDERR, "install-extras: cannot initialize MODX\n");
    exit(1);
}
$modx->initialize('mgr');

$workspace = $modx->getObject(\MODX\Revolution\modWorkspace::class, 1);
if (!$workspace) {
    fwrite(STDERR, "install-extras: workspace id=1 not found\n");
    exit(1);
}
$workspaceId = (int)$workspace->get('id');

$corePackages = rtrim(MODX_CORE_PATH, '/') . '/packages/';
if (!is_dir($corePackages) && !$dryRun) {
    if (!mkdir($corePackages, 0775, true) && !is_dir($corePackages)) {
        fwrite(STDERR, "install-extras: cannot create {$corePackages}\n");
        exit(1);
    }
}

$preferredOrder = [
    'pdotools',
    'formit',
    'fetchit',
    'migx',
    'ace',
    'tinymcerte',
    'pthumb',
    'translit',
    'clientconfig',
    'collections',
    'seosuite',
    'simplesearch',
    'backupmodx',
];

$byPackage = [];
foreach ($zips as $zip) {
    $name = basename($zip);
    if (!preg_match('/^(.+)\.transport\.zip$/i', $name, $m)) {
        continue;
    }
    $signature = $m[1];
    if (strcasecmp($signature, 'core') === 0) {
        continue;
    }
    $packageName = strtolower(explode('-', $signature, 2)[0]);
    $byPackage[$packageName] = $zip;
}

$ordered = [];
foreach ($preferredOrder as $packageName) {
    if (isset($byPackage[$packageName])) {
        $ordered[] = $byPackage[$packageName];
        unset($byPackage[$packageName]);
    }
}
ksort($byPackage);
foreach ($byPackage as $zip) {
    $ordered[] = $zip;
}

$packageNames = array_map(static function (string $zip): string {
    return strtolower(explode('-', basename($zip, '.transport.zip'), 2)[0]);
}, $ordered);
$missing = array_diff($preferredOrder, $packageNames);
if ($missing !== []) {
    echo '[install-extras] WARN: missing base packages: ' . implode(', ', $missing) . "\n";
}

$errors = 0;

foreach ($ordered as $zip) {
    $name = basename($zip);
    $signature = basename($zip, '.transport.zip');
    $target = $corePackages . $name;

    if (!is_file($target) || filesize($target) !== filesize($zip)) {
        echo "[install-extras] copy {$name} -> core/packages/\n";
        if (!$dryRun && !copy($zip, $target)) {
            fwrite(STDERR, "install-extras: cannot copy {$name} to {$corePackages}\n");
            $errors++;
            continue;
        }
    }

    $package = $modx->getObject(
        \MODX\Revolution\Transport\modTransportPackage::class,
        ['signature' => $signature]
    );

    if (!$package) {
        echo "[install-extras] create record {$signature}\n";
        if ($dryRun) {
            continue;
        }

        $parts = explode('-', $signature);
        $packageName = $parts[0] ?? '';
        $version = $parts[1] ?? '';
        $release = $parts[2] ?? '';
        $versionParts = array_pad(explode('.', $version), 3, '0');
        $releaseName = $release;
        $releaseIndex = 0;
        if (preg_match('/^(.*?)(\d+)$/', $release, $m)) {
            $releaseName = $m[1];
            $releaseIndex = (int)$m[2];
        }

        $package = $modx->newObject(\MODX\Revolution\Transport\modTransportPackage::class);
        $package->set('signature', $signature);
        $package->set('source', $name);
        $package->set('package_name', $packageName);
        $package->set('version_major', (int)$versionParts[0]);
        $package->set('version_minor', (int)$versionParts[1]);
        $package->set('version_patch', (int)$versionParts[2]);
        $package->set('release', $releaseName);
        $package->set('release_index', $releaseIndex);
        $package->set('state', 1);
        $package->set('workspace', $workspaceId);
        $package->set('created', date('Y-m-d H:i:s'));

        if (!$package->save()) {
            fwrite(STDERR, "install-extras: cannot create package record {$signature}\n");
            $errors++;
            continue;
        }
    }

    $installed = $package->get('installed');
    if (!empty($installed) && $installed !== '0000-00-00 00:00:00') {
        echo "[install-extras] skip {$signature} (installed {$installed})\n";
        continue;
    }

    echo "[install-extras] install {$signature}\n";
    if ($dryRun) {
        continue;
    }

    if (!$package->get('source')) {
        $package->set('source', $name);
        $package->save();
    }

    if (!$package->install(['abort_install_on_unsatisfied_dependency' => false])) {
        fwrite(STDERR, "install-extras: install failed {$signature}\n");
        $errors++;
        continue;
    }
    echo "[install-extras] installed {$signature}\n";
}

if (!$dryRun && $modx->getCacheManager()) {
    $modx->cacheManager->refresh();
}

if ($errors > 0) {
    fwrite(STDERR, "install-extras: done with {$errors} error(s)\n");
    exit(1);
}

echo "[install-extras] done" . ($dryRun ? ' (dry-run)' : '') . "\n";
exit(0);
