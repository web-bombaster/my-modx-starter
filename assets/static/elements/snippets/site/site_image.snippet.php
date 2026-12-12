<?php
/**
 * URL of a file/image TV value, resized with pThumb when available.
 *
 * {'site_image' | snippet : ['file' => $tv.image, 'w' => 600, 'h' => 400, 'zc' => 1]}
 *
 * Falls back to the original URL when pThumb is missing, the input is
 * remote, or no resize options are given.
 */

$file = trim((string)$modx->getOption('file', $scriptProperties, ''));
if ($file === '') {
    return '';
}

$url = trim((string)$modx->runSnippet('site_media_url', [
    'file' => $file,
    'docid' => (int)$modx->getOption('docid', $scriptProperties, 0),
]));
if ($url === '') {
    return '';
}

$options = [];
foreach (['w', 'h', 'zc', 'q', 'f', 'bg', 'far', 'iar', 'dpi'] as $key) {
    $value = $modx->getOption($key, $scriptProperties, '');
    if ($value !== '' && $value !== null) {
        $options[] = $key . '=' . rawurlencode((string)$value);
    }
}
if ($options === []) {
    return $url;
}

if (preg_match('~^(https?:)?//~i', $url)) {
    return $url;
}
if (!str_starts_with($url, '/')) {
    $url = '/' . $url;
}

if (!$modx->getObject(\MODX\Revolution\modSnippet::class, ['name' => 'pthumb'])) {
    return $url;
}

$thumb = trim((string)$modx->runSnippet('pthumb', [
    'input' => $url,
    'options' => implode('&', $options),
]));
if ($thumb === '') {
    return $url;
}
if (!preg_match('~^(https?:)?//~i', $thumb) && !str_starts_with($thumb, '/')) {
    $thumb = '/' . $thumb;
}

return $thumb;
