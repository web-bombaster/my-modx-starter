<?php
/**
 * site_redirect_canonical
 *
 * OnWebPageInit: 301 from /?id=N to the canonical friendly URL.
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
if (!isset($_GET['id'])) {
    return;
}

$id = (int)$_GET['id'];
if ($id < 1) {
    return;
}

$resource = $modx->getObject(\MODX\Revolution\modResource::class, [
    'id' => $id,
    'deleted' => 0,
    'published' => 1,
]);
if (!$resource) {
    return;
}

$url = $modx->makeUrl($id, '', '', 'full');
if ($url === '') {
    return;
}

$modx->sendRedirect($url, ['responseCode' => 'HTTP/1.1 301 Moved Permanently']);
