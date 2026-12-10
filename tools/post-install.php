<?php
/**
 * Post-install: portable paths, HTTP_HOST/HTTPS, local admin, Home template.
 * Skeleton stage 2/3: MODX API operations are implemented later.
 */

require_once __DIR__ . '/bootstrap/lib.php';

$env = starter_load_env(dirname(__DIR__) . '/.env');
$adminUser = $env['ADMIN_USER'] ?? 'admin';
$adminPass = $env['ADMIN_PASSWORD'] ?? 'admin123';

echo "[post-install] admin: {$adminUser}\n";
echo "[post-install] TODO: create/update admin only if missing or --force\n";
echo "[post-install] TODO: ensure Home template exists; fail if it is missing\n";
echo "[post-install] TODO: assign Home to resource 1; default_template=Base\n";
echo "[post-install] TODO: rewrite config paths to __DIR__/dirname\n";
