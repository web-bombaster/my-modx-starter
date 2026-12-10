<section class="home-hero">
    <div class="container">
        <h1>{$_modx->resource.longtitle ?: $_modx->resource.pagetitle}</h1>
        <p class="home-hero__tagline">{$_modx->config.brand_tagline}</p>
        <div class="home-hero__content">{$_modx->resource.content}</div>
        <a class="button" href="{$_modx->config.layout_header_cta_url}">{$_modx->config.layout_header_cta_text}</a>
    </div>
</section>
