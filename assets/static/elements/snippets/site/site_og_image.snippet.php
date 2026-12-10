<?php
/**
 * Absolute OG image URL: page value, then ClientConfig fallback.
 */

$value = trim((string)$modx->getOption('value', $scriptProperties, ''));
if ($value === '') {
    $value = trim((string)$modx->getOption('seo_og_image', null, ''));
}
if ($value === '') {
    return '';
}

if (preg_match('~^(https?:)?//~i', $value)) {
    return $value;
}

if (str_starts_with($value, '/')) {
    return $value;
}

$value = ltrim($value, '/');
if (!str_starts_with($value, 'assets/')) {
    $value = 'assets/' . $value;
}

return rtrim((string)$modx->getOption('site_url'), '/') . '/' . $value;
