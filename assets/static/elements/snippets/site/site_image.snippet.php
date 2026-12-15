<?php
/**
 * URL of a file/image TV value, resized/cropped with pThumb when available.
 *
 * Кроп под контейнер (object-fit: cover):
 * {'site_image' | snippet : ['file' => $tv.image, 'w' => 800, 'h' => 600, 'zc' => 1]}
 *
 * Вписывание без кропа (object-fit: contain) — только одна сторона:
 * {'site_image' | snippet : ['file' => $image, 'h' => 340]}
 *
 * Формат вывода по умолчанию берётся из расширения исходника
 * (webp/png/gif, остальные — jpeg); можно переопределить опцией 'f'.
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
$hasFormat = false;
foreach (['w', 'h', 'zc', 'q', 'f', 'bg', 'far', 'iar', 'dpi'] as $key) {
    $value = $modx->getOption($key, $scriptProperties, '');
    if ($value !== '' && $value !== null) {
        $options[] = $key . '=' . rawurlencode((string)$value);
        if ($key === 'f') {
            $hasFormat = true;
        }
    }
}
if ($options === []) {
    return $url;
}

if (!$hasFormat) {
    $extension = strtolower(pathinfo((string)parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
    $inferredFormat = match ($extension) {
        'webp', 'png', 'gif' => $extension,
        default => 'jpeg',
    };
    $options[] = 'f=' . $inferredFormat;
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
