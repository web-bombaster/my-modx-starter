<?php
/**
 * Add starter SEO redirects to ht.access and .htaccess.
 *
 * Idempotent: the block is inserted once, before the Friendly URLs rule.
 * Usage: php tools/patch-htaccess.php [--dry-run]
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "patch-htaccess: CLI only\n");
    exit(1);
}

$root = dirname(__DIR__);
$dryRun = in_array('--dry-run', $argv, true);
$marker = '# starter:seo-redirects';

$block = <<<'APACHE'
# starter:seo-redirects
# SEO redirects (safe for local and production).
# HTTPS/www redirects above are production-only: keep them commented for
# local .localhost domains.
#
# /index.php -> /
RewriteCond %{THE_REQUEST} \s/+index\.php[\s?/] [NC]
RewriteRule ^index\.php/?$ / [R=301,L]

# /index.html -> /
RewriteCond %{THE_REQUEST} \s/+index\.html[\s?/] [NC]
RewriteRule ^index\.html/?$ / [R=301,L]

# Duplicate slashes: Apache merges consecutive slashes before mod_rewrite
# (MergeSlashes On is the default), so a 301 cannot be implemented here.
# Canonical points to the normalized URL; configure MergeSlashes Off on the
# vhost/proxy if a redirect is required.

APACHE;

$targets = [$root . '/ht.access', $root . '/.htaccess'];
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
        echo '[patch-htaccess] already patched: ' . basename($file) . "\n";
        continue;
    }

    $needle = '# The Friendly URLs part';
    $pos = strpos($content, $needle);
    if ($pos === false) {
        $content = rtrim($content) . "\n\n" . $block;
    } else {
        $content = substr($content, 0, $pos) . $block . "\n" . substr($content, $pos);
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
