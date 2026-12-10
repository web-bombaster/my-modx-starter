{set $tv = $_modx->getResource($_modx->resource.id, ['includeTVs' => 'og_title,og_description,og_image,seo_noindex'])}
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{($_modx->resource.longtitle ?: $_modx->resource.pagetitle)} — {$_modx->config.brand_name}</title>
    <meta name="description" content="{$_modx->resource.description}">
    {'!site_robots_meta' | snippet : ['page' => $tv.seo_noindex]}
    <meta name="theme-color" content="{$_modx->config.layout_theme_color ?: '#ffffff'}">
    {if $_modx->config.seo_yandex_verification}
        <meta name="yandex-verification" content="{$_modx->config.seo_yandex_verification}">
    {/if}
    {if $_modx->config.seo_google_verification}
        <meta name="google-site-verification" content="{$_modx->config.seo_google_verification}">
    {/if}
    <link rel="icon" href="{'site_asset' | snippet : ['file' => 'favicon.ico']}" sizes="any">
    <link rel="icon" type="image/png" href="{'site_asset' | snippet : ['file' => 'favicon.png']}">
    <link rel="apple-touch-icon" href="{'site_asset' | snippet : ['file' => 'apple-touch-icon.png']}">
    <link rel="canonical" href="{'!site_canonical' | snippet}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="ru_RU">
    <meta property="og:site_name" content="{$_modx->config.brand_name}">
    <meta property="og:title" content="{$tv.og_title ?: $_modx->resource.longtitle}">
    <meta property="og:description" content="{$tv.og_description ?: $_modx->resource.description}">
    <meta property="og:url" content="{'!site_canonical' | snippet}">
    <meta property="og:image" content="{'!site_og_image' | snippet : ['value' => $tv.og_image]}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="{'site_asset' | snippet : ['file' => 'css/site.css']}">
</head>
<body>
