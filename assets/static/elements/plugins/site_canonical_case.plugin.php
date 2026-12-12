<?php
/**
 * site_canonical_case
 *
 * OnWebPagePrerender: 301 to the canonical URL when only the letter case differs.
 */

$context = isset($modx->context) && is_object($modx->context)
    ? (string)$modx->context->get('key')
    : '';

if ($context !== 'web') {
    return;
}
if (empty($modx->getOption('friendly_urls', null, false))) {
    return;
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'HEAD'], true)) {
    return;
}

$requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
$parts = parse_url($requestUri);
$path = isset($parts['path']) ? rawurldecode((string)$parts['path']) : '';
if ($path === '') {
    return;
}
$query = isset($parts['query']) ? (string)$parts['query'] : '';

if (!is_object($modx->resource)) {
    return;
}
$id = (int)$modx->resource->get('id');
if ($id < 1 || $id === (int)$modx->getOption('site_start')) {
    return;
}

$canonical = '/' . ltrim((string)$modx->resource->get('uri'), '/');
if ($canonical === '/' || $path === $canonical || strcasecmp($path, $canonical) !== 0) {
    return;
}

$target = rtrim((string)$modx->getOption('site_url'), '/') . $canonical;
if ($query !== '') {
    $target .= '?' . $query;
}

$modx->sendRedirect($target, ['responseCode' => 'HTTP/1.1 301 Moved Permanently']);
