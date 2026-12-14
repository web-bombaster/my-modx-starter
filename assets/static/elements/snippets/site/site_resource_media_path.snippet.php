<?php
/**
 * ResourceMediaPath: path to the current resource upload folder.
 *
 * Used as basePath/baseUrl of the ResourceMediaPath media source.
 * Returns resource_media_fallback and does NOT create it when docid
 * cannot be determined; uploads are blocked by resource_media_cleanup.
 */

$pathTpl = (string)$modx->getOption('resource_media_path', null, 'assets/resourcefiles/{id}/');
$fallback = rtrim((string)$modx->getOption('resource_media_fallback', null, 'assets/resourcefiles/_no-docid/'), '/') . '/';
$root = rtrim((string)$modx->getOption('resource_media_root', null, 'assets/resourcefiles/'), '/') . '/';

$docid = (int)$modx->getOption('docid', $scriptProperties, 0);
if ($docid < 1 && is_object($modx->resource)) {
    $docid = (int)$modx->resource->get('id');
}
if ($docid < 1 && !empty($_REQUEST['id'])) {
    $docid = (int)$_REQUEST['id'];
}
if ($docid < 1 && !empty($_SERVER['HTTP_REFERER'])) {
    // MODX::protect() HTML-escapes HTTP_REFERER: '&' becomes '&amp;'.
    $referer = html_entity_decode((string)$_SERVER['HTTP_REFERER'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $query = parse_url($referer, PHP_URL_QUERY);
    parse_str((string)$query, $params);
    if (!empty($params['id'])) {
        $docid = (int)$params['id'];
    }
}
if ($docid < 1) {
    $docid = (int)$modx->getPlaceholder('docid');
}

if ($docid < 1) {
    return $fallback;
}

$createFolder = (bool)$modx->getOption('createFolder', $scriptProperties, false);
$returned = trim((string)$modx->runSnippet('migxResourceMediaPath', [
    'pathTpl' => $pathTpl,
    'docid' => $docid,
    'createFolder' => $createFolder ? 1 : 0,
]));

if ($returned === '') {
    return $fallback;
}

$returned = rtrim(str_replace('\\', '/', $returned), '/') . '/';
if (!str_starts_with($returned, $root) || str_contains($returned, '..')) {
    return $fallback;
}

$expected = rtrim(str_replace('{id}', (string)$docid, $pathTpl), '/') . '/';
$hasOtherPlaceholders = (bool)preg_match('/\{[a-z_]+\}/i', str_replace('{id}', '', $pathTpl));
if (!$hasOtherPlaceholders && $returned !== $expected) {
    return $fallback;
}

if ($createFolder) {
    $absolute = rtrim(str_replace('\\', '/', MODX_BASE_PATH), '/') . '/' . ltrim($returned, '/');
    if (!is_dir($absolute) && !@mkdir($absolute, 0755, true) && !is_dir($absolute)) {
        $modx->log(MODX_LOG_LEVEL_ERROR, '[site_resource_media_path] cannot create folder: ' . $absolute);
    }
}

return $returned;
