<?php
/**
 * SEO Suite defaults.
 *
 * Applied only when the seosuite namespace is installed. Per-resource SEO
 * fields are edited on the SEO Suite tab; these are defaults only.
 */

$defaultSourceId = '1';
if (isset($modx) && is_object($modx)) {
    $assetsSource = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, ['name' => 'SiteAssets']);
    if ($assetsSource) {
        $defaultSourceId = (string)$assetsSource->get('id');
    }
}

return [
    'seosuite.default_media_source' => $defaultSourceId,
    'seosuite.meta.default_meta_title' => '[[+pagetitle]] | [[++site_name]]',
    'seosuite.meta.default_meta_description' => '[[+description]]',
    'seosuite.tab_social.og_types' => 'website',
    'seosuite.tab_social.default_og_image' => 'images/og-default.jpg',
    'seosuite.tab_social.default_twitter_image' => 'images/og-default.jpg',
    'seosuite.tab_seo_default_index_type' => '1',
    'seosuite.tab_seo_default_follow_type' => '1',
    'seosuite.tab_seo_default_sitemap' => '1',
];
