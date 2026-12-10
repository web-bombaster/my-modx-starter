<?php
/**
 * MODX-level verification.
 * Skeleton stage 7: read-only checks of settings, resources, TVs, media source,
 * plugin events and ClientConfig.
 */

$root = dirname(__DIR__);
$configKey = getenv('MODX_CONFIG_KEY') ?: 'config-LicVSn';
if (!is_file($root . '/core/config/' . $configKey . '.inc.php')) {
    echo "[verify.php] MODX is not installed yet; skeleton checks skipped\n";
    exit(0);
}

// TODO (stage 7):
// define('MODX_API_MODE', true);
// require $root . '/index.php';
// - settings §7.1–§7.5 and resource_media_*
// - robots/sitemap/privacy, Base/Home, site_start
// - ClientConfig groups
// - ResourceMediaPath source and TV source/description
// - resource_media_cleanup plugin events
// - fallback path absent

echo "[verify.php] skeleton: not implemented\n";
exit(0);
