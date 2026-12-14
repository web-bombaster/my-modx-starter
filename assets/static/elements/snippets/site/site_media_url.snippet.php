<?php
/**
 * URL of a file/image TV value.
 *
 * Absolute and root-relative values pass through; a bare filename is
 * resolved against the current resource upload folder (ResourceMediaPath).
 */

$file = trim((string)$modx->getOption('file', $scriptProperties, ''));
if ($file === '') {
    return '';
}

if (preg_match('~^(https?:)?//~i', $file) || str_starts_with($file, '/')) {
    return $file;
}

$docid = (int)$modx->getOption('docid', $scriptProperties, 0);
if ($docid < 1) {
    // getImageList sets the "docid" placeholder for its row tpls (including cross-page lists).
    $docid = (int)$modx->getPlaceholder('docid');
}
if ($docid < 1 && is_object($modx->resource)) {
    $docid = (int)$modx->resource->get('id');
}
if ($docid < 1) {
    return '';
}

$base = trim((string)$modx->runSnippet('site_resource_media_path', [
    'docid' => $docid,
    'createFolder' => 0,
]));
if ($base === '') {
    return '';
}
if (!preg_match('~^(https?:)?//~i', $base) && !str_starts_with($base, '/')) {
    $base = '/' . $base;
}

return rtrim($base, '/') . '/' . ltrim($file, '/');
