<?php
/**
 * site_security_headers
 *
 * OnHandleRequest: production security headers.
 * Complements .htaccess Header rules when mod_headers is unavailable.
 */

$context = isset($modx->context) && is_object($modx->context)
    ? (string)$modx->context->get('key')
    : '';
if ($context !== 'web') {
    return;
}

$appEnv = (string)$modx->getOption('app_env', null, 'local');
if ($appEnv !== 'prod') {
    return;
}
if (headers_sent()) {
    return;
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
if ($https) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
