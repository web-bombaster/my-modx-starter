# SEO

## Ресурсы

| Ресурс | Alias | Content type | Особенности |
|--------|-------|--------------|-------------|
| robots | `robots` | Text (`text/plain`) | статический текст, закрывает manager/connectors/core |
| sitemap | `sitemap` | XML (`application/xml`) | `pdoSitemap` с `forceXML=0`, `searchable=0` исключены |
| privacy | `privacy` | HTML (`text/html`) | `searchable=0`, ссылка из форм |

## URL

Публичные адреса заканчиваются `/`, без `.html`/`.php`. `container_suffix` применяется только к контейнерам, поэтому HTML-страницы со слешем создаются с `isfolder=1`. `/alias` → 301 на `/alias/`; `/alias.html` → 404; `?id=` → канонический URL (плагин `site_redirect_canonical`, `OnWebPageInit`). Исключения: `robots.txt`, `sitemap.xml`, manager/connectors, `assets/`.

### Редиректы

- `/index.php`, `/index.html` → 301; блок `starter:seo-redirects` в `ht.access`/`.htaccess`, ставится `tools/patch-htaccess.php` в first-run;
- дубли с другим регистром → 301 на канонический URL (плагин `site_canonical_case`, `OnWebPagePrerender`);
- двойные слеши `//`: Apache схлопывает их до `mod_rewrite` (`MergeSlashes On` по умолчанию), поэтому 301 в `.htaccess` невозможен; canonical уже указывает на нормализованный URL. Для редиректа нужен `MergeSlashes Off` на vhost/proxy;
- HTTPS/www — только для прода: примеры в `ht.access` закомментированы, для локальных `.localhost` их не включать;
- трейлинг-слеш обрабатывает MODX (`container_suffix`, `friendly_urls_strict`).

## Шаблоны

- title из `longtitle ?: pagetitle` + бренд;
- description, canonical и `og:url`;
- OG (`og:type`, `og:locale`, `og:site_name`, title/description/image) и Twitter `summary_large_image`;
- meta robots с учётом `seo_noindex_site` и страничного TV; для индексируемых страниц тег можно не выводить;
- favicon из ClientConfig;

## SEO Suite

Пакет установлен, но базовые шаблоны используют штатные поля ресурса + TV проекта. Не смешивать два подхода: иначе возможны конкурирующие `<title>`/`description`.

## Проверка

`curl -I /robots.txt`, `/sitemap.xml`, `/privacy/`; sitemap не содержит manager/connectors/core/robots/sitemap/privacy и `searchable=0`.
