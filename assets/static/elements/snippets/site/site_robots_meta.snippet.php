<?php
/**
 * meta robots for the current page.
 *
 * Uses ClientConfig seo_noindex_site and optional page-level flag.
 */

$noindex = (bool)$modx->getOption('seo_noindex_site', null, false);
$pageNoindex = (bool)$modx->getOption('page', $scriptProperties, false);

if ($pageNoindex) {
    $noindex = true;
}

return $noindex
    ? '<meta name="robots" content="noindex,nofollow">'
    : '<meta name="robots" content="index,follow">';
