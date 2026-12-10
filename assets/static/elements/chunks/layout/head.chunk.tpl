{set $tv = $_modx->getResource($_modx->resource.id, ['includeTVs' => 'og_title,og_description,og_image,seo_noindex'])}
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{($_modx->resource.longtitle ?: $_modx->resource.pagetitle)} — {$_modx->config.brand_name}</title>
    <meta name="description" content="{$_modx->resource.description}">
    {'!site_robots_meta' | snippet : ['page' => $tv.seo_noindex]}
    <link rel="canonical" href="{'!site_canonical' | snippet}">
    <meta property="og:title" content="{$tv.og_title ?: $_modx->resource.longtitle}">
    <meta property="og:description" content="{$tv.og_description ?: $_modx->resource.description}">
    <meta property="og:image" content="{'!site_og_image' | snippet : ['value' => $tv.og_image]}">
    <link rel="stylesheet" href="{'site_asset' | snippet : ['file' => 'css/site.css']}">
</head>
<body>
