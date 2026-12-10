<?php
/**
 * meta robots for the current page.
 *
 * Uses ClientConfig seo_noindex_site and optional page-level flag.
 * Returns nothing for indexable pages (default is index, follow).
 */

$truthy = static function ($value): bool {
    return in_array(strtolower(trim((string)$value)), ['1', 'true', 'yes', 'on'], true);
};

$noindex = $truthy($modx->getOption('seo_noindex_site', null, '0'));
$pageNoindex = $truthy($modx->getOption('page', $scriptProperties, ''));

if (!$noindex && !$pageNoindex) {
    return '';
}

return '<meta name="robots" content="noindex, nofollow">';
