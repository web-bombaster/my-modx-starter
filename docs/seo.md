# SEO

## Ресурсы

| Ресурс | Alias | Content type | Особенности |
|--------|-------|--------------|-------------|
| robots | `robots` | Text (`text/plain`) | статический текст, закрывает manager/connectors/core |
| sitemap | `sitemap` | XML (`application/xml`) | `pdoSitemap` с `forceXML=0`, `searchable=0` исключены |
| privacy | `privacy` | HTML (`text/html`) | `searchable=0`, ссылка из форм |

## URL

Публичные адреса заканчиваются `/`, без `.html`/`.php`. `container_suffix` применяется только к контейнерам, поэтому HTML-страницы со слешем создаются с `isfolder=1`. `/alias` и `/alias.html` → 301 на `/alias/`; `?id=` → канонический URL (плагин `site_redirect_canonical`, `OnWebPageInit`). Исключения: `robots.txt`, `sitemap.xml`, manager/connectors, `assets/`.

## Шаблоны

- title из `longtitle ?: pagetitle` + бренд;
- description, canonical и `og:url`;
- OG (`og:type`, `og:locale`, `og:site_name`, title/description/image) и Twitter `summary_large_image`;
- meta robots с учётом `seo_noindex_site` и страничного TV; для индексируемых страниц тег можно не выводить;
- favicon, `theme-color`, подтверждения Яндекс/Google из ClientConfig;

## SEO Suite

Пакет установлен, но базовые шаблоны используют штатные поля ресурса + TV проекта. Не смешивать два подхода: иначе возможны конкурирующие `<title>`/`description`.

## Проверка

`curl -I /robots.txt`, `/sitemap.xml`, `/privacy/`; sitemap не содержит manager/connectors/core/robots/sitemap/privacy и `searchable=0`.
