<?php
/**
 * SEO Suite defaults (docs/decisions/tz.md §12.2).
 *
 * Applied only when the seosuite namespace is installed. Per-resource
 * SEO fields are edited on the SEO Suite tab; these are defaults only.
 */

return [
    'seosuite.default_media_source' => '1',
    'seosuite.meta.default_meta_title' => '[[+pagetitle]] | [[++site_name]]',
    'seosuite.meta.default_meta_description' => '[[+description]]',
    'seosuite.tab_social.og_types' => 'website',
    'seosuite.tab_social.default_og_image' => '',
    'seosuite.tab_social.default_twitter_image' => '',
    'seosuite.tab_seo_default_index_type' => '1',
    'seosuite.tab_seo_default_follow_type' => '1',
    'seosuite.tab_seo_default_sitemap' => '1',
];
