<?php
/**
 * Invalidate the site_settings cache when the service settings resource is
 * saved (OnDocFormSave) or the site cache is refreshed (OnSiteRefresh).
 *
 * Uses event params instead of $modx->event->name: a nested
 * pdoToolsOnFenomInit event during first-time CLI initialization can replace
 * the shared event object.
 */
$resource = $scriptProperties['resource'] ?? null;
$isResourceSave = is_object($resource);

if ($isResourceSave) {
    $settingsId = (int)$modx->getOption('site_settings_page_id', null, 0);
    if ($settingsId < 1) {
        $settingsResource = $modx->getObject(\MODX\Revolution\modResource::class, [
            'alias' => 'site-settings',
            'deleted' => 0,
        ]);
        $settingsId = $settingsResource ? (int)$settingsResource->get('id') : 0;
    }
    if ((int)$resource->get('id') !== $settingsId) {
        return;
    }
}

$modx->cacheManager->delete('data', [\xPDO\xPDO::OPT_CACHE_KEY => 'site_settings']);
if ($isResourceSave) {
    $modx->cacheManager->delete('', [\xPDO\xPDO::OPT_CACHE_KEY => 'resource']);
}
