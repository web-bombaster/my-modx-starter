# SEO

## SEO Suite

Единственный источник SEO. В `head`:

```fenom
{'!SeoSuiteMeta' | snippet}
```

- title по умолчанию: `[[+pagetitle]] | [[++site_name]]`;
- description по умолчанию: `[[+description]]`;
- для страницы SEO-поля (meta title/description, robots, canonical, OG/Twitter) задаются на вкладке SEO Suite в ресурсе;
- defaults — `modx-starter/tools/bootstrap/seosuite.php` (namespace `seosuite`, применяется только если пакет установлен);
- bootstrap создаёт записи `SeoSuiteResource` для опубликованных `searchable=1` ресурсов — без них sitemap остаётся пустым;
- `seosuite.default_media_source=1` нужен для абсолютного URL OG-картинки.

Не дублировать SEO в TV (`og_*`, `seo_noindex`) и настройках сайта (`seo_*`). Сниппеты `site_robots_meta`, `site_og_image`, `site_canonical` из стартера удалены: их роль выполняет SEO Suite.

## Ресурсы

| Ресурс | Alias | Content type | Особенности |
|--------|-------|--------------|-------------|
| robots | `robots` | Text (`text/plain`) | статический текст, закрывает manager/connectors/core |
| sitemap | `sitemap` | XML (`application/xml`) | контент `[[!SeoSuiteSitemap]]` |
| privacy | `privacy` | HTML (`text/html`) | `searchable=0`, ссылка из форм |

## URL

Публичные адреса заканчиваются `/`, без `.html`/`.php`. `container_suffix` применяется только к контейнерам, поэтому HTML-страницы со слешем создаются с `isfolder=1`. `/alias` → 301 на `/alias/`; `/alias.html` → 404; `?id=` → канонический URL (плагин `site_redirect_canonical`, `OnWebPageInit`). Исключения: `robots.txt`, `sitemap.xml`, manager/connectors, `assets/`.

### Редиректы

- `/index.php`, `/index.html` → 301; блок `starter:seo-redirects` в `ht.access`/`.htaccess`, ставится `modx-starter/tools/patch-htaccess.php` в first-run;
- дубли с другим регистром → 301 на канонический URL (плагин `site_canonical_case`, `OnWebPagePrerender`);
- двойные слеши `//`: Apache схлопывает их до `mod_rewrite` (`MergeSlashes On` по умолчанию), поэтому 301 в `.htaccess` невозможен; canonical уже указывает на нормализованный URL. Для редиректа нужен `MergeSlashes Off` на vhost/proxy;
- HTTPS/www — для прода: `APP_ENV=prod`, `FORCE_HTTPS=1`, `CANONICAL_HOST=example.com`; `patch-htaccess.php` генерирует активные правила (учитывается `X-Forwarded-Proto` за прокси);
- security headers для прода: `X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`, HSTS, `Options -Indexes` — генерируются `patch-htaccess.php`; динамические страницы дополнительно получают их от плагина `site_security_headers`, если `mod_headers` не включён;
- трейлинг-слеш обрабатывает MODX (`container_suffix`, `friendly_urls_strict`).

## Проверка

`curl -I /robots.txt`, `/sitemap.xml`, `/privacy/`; sitemap не содержит manager/connectors/core/robots/sitemap/privacy и `searchable=0`.
