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
- description, canonical, OG;
- meta robots с учётом `seo_noindex_site` и страничного TV;
- JSON-LD из общих данных.

## Проверка

`curl -I /robots.txt`, `/sitemap.xml`, `/privacy/`; sitemap не содержит manager/connectors/core/robots/sitemap/privacy и `searchable=0`.
