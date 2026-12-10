<?php
/**
 * URL of a public asset, with filemtime-based cache busting.
 *
 * {'site_asset' | snippet : ['file' => 'css/site.css']}
 */

$file = ltrim((string)$modx->getOption('file', $scriptProperties, ''), '/');
if ($file === '') {
    return '';
}

$path = MODX_ASSETS_PATH . $file;
$url = MODX_ASSETS_URL . $file;

if (is_file($path)) {
    $url .= '?v=' . filemtime($path);
}

return $url;
