<?php
/**
 * Add or update the starter SEO/production block in ht.access and .htaccess.
 *
 * Local: only /index.php and /index.html redirects.
 * Prod:  HTTPS/www redirects by FORCE_HTTPS/CANONICAL_HOST and security headers.
 *
 * Idempotent: the block between starter:seo-redirects markers is replaced.
 * Usage: php modx-starter/tools/patch-htaccess.php [--dry-run]
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "patch-htaccess: CLI only\n");
    exit(1);
}

$starterRoot = dirname(__DIR__);
$projectRoot = basename($starterRoot) === 'modx-starter' ? dirname($starterRoot) : $starterRoot;
$root = $projectRoot;
require_once __DIR__ . '/bootstrap/lib.php';

$dryRun = in_array('--dry-run', $argv, true);
$envFile = $root . '/.env';
$env = is_file($envFile) ? starter_load_env($envFile) : [];

$truthy = static function ($value): bool {
    return in_array(strtolower(trim((string)$value)), ['1', 'true', 'yes', 'on'], true);
};

$appEnv = strtolower(trim((string)($env['APP_ENV'] ?? 'local')));
$forceHttps = $truthy($env['FORCE_HTTPS'] ?? '0');
$canonicalHost = trim((string)($env['CANONICAL_HOST'] ?? ''));
$canonicalHost = (string)preg_replace('~^https?://~i', '', $canonicalHost);
$canonicalHost = rtrim($canonicalHost, '/');

$lines = [
    '# starter:seo-redirects',
    '# SEO redirects (safe for local and production).',
    '',
    '# /index.php -> /',
    'RewriteCond %{THE_REQUEST} \s/+index\.php[\s?/] [NC]',
    'RewriteRule ^index\.php/?$ / [R=301,L]',
    '',
    '# /index.html -> /',
    'RewriteCond %{THE_REQUEST} \s/+index\.html[\s?/] [NC]',
    'RewriteRule ^index\.html/?$ / [R=301,L]',
];

if ($appEnv === 'prod') {
    $lines[] = '';
    $lines[] = '# Production redirects and security headers.';
    if ($canonicalHost !== '') {
        $lines[] = '# Non-canonical host -> CANONICAL_HOST.';
        $lines[] = 'RewriteCond %{HTTP_HOST} !^' . preg_quote($canonicalHost, '~') . '$ [NC]';
        $lines[] = 'RewriteRule ^ https://' . $canonicalHost . '%{REQUEST_URI} [R=301,L]';
        $lines[] = '';
    }
    if ($forceHttps) {
        $lines[] = '# HTTP -> HTTPS (X-Forwarded-Proto is respected behind a proxy).';
        $lines[] = 'RewriteCond %{HTTPS} !=on';
        $lines[] = 'RewriteCond %{HTTP:X-Forwarded-Proto} !https [NC]';
        $lines[] = 'RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]';
        $lines[] = '';
    }
    $lines[] = '# mod_headers is optional: dynamic pages also get these headers';
    $lines[] = '# from the site_security_headers plugin.';
    $lines[] = '<IfModule mod_headers.c>';
    $lines[] = '    Header always setifempty X-Content-Type-Options "nosniff"';
    $lines[] = '    Header always setifempty Referrer-Policy "strict-origin-when-cross-origin"';
    $lines[] = '    Header always setifempty X-Frame-Options "SAMEORIGIN"';
    $lines[] = '    Header always setifempty Strict-Transport-Security "max-age=31536000; includeSubDomains"';
    $lines[] = '</IfModule>';
    $lines[] = 'Options -Indexes';
} else {
    $lines[] = '';
    $lines[] = '# Production redirects and security headers are disabled (APP_ENV=local).';
    $lines[] = '# Set APP_ENV=prod and FORCE_HTTPS/CANONICAL_HOST in .env.';
}

$lines[] = '# starter:seo-redirects-end';
$block = implode("\n", $lines) . "\n";

$targets = [$root . '/ht.access', $root . '/.htaccess'];
$marker = '# starter:seo-redirects';
$endMarker = '# starter:seo-redirects-end';
$friendly = '# The Friendly URLs part';

foreach ($targets as $file) {
    if (!is_file($file)) {
        echo '[patch-htaccess] skip missing: ' . basename($file) . "\n";
        continue;
    }

    $content = file_get_contents($file);
    if ($content === false) {
        fwrite(STDERR, '[patch-htaccess] cannot read: ' . $file . "\n");
        exit(1);
    }

    if (str_contains($content, $marker)) {
        $start = strpos($content, $marker);
        $end = strpos($content, $endMarker, $start);
        if ($end !== false) {
            $end += strlen($endMarker);
            if (isset($content[$end]) && $content[$end] === "\n") {
                $end++;
            }
            $content = substr($content, 0, $start) . $block . substr($content, $end);
        } else {
            // Legacy block without an end marker: replace up to Friendly URLs.
            $legacyEnd = strpos($content, $friendly, $start);
            if ($legacyEnd === false) {
                $content = substr($content, 0, $start) . $block;
            } else {
                $content = substr($content, 0, $start) . $block . "\n" . substr($content, $legacyEnd);
            }
        }
    } else {
        $pos = strpos($content, $friendly);
        if ($pos === false) {
            $content = rtrim($content) . "\n\n" . $block;
        } else {
            $content = substr($content, 0, $pos) . $block . "\n" . substr($content, $pos);
        }
    }

    if ($dryRun) {
        echo '[patch-htaccess] [dry-run] patch: ' . basename($file) . "\n";
        continue;
    }
    if (file_put_contents($file, $content) === false) {
        fwrite(STDERR, '[patch-htaccess] cannot write: ' . $file . "\n");
        exit(1);
    }
    echo '[patch-htaccess] patched: ' . basename($file) . "\n";
}
