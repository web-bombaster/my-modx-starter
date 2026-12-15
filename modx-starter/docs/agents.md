# Правила для разработчика и ИИ

## Стек

MODX Revolution 3.x, Deploy Local (`dl`), Docker, Fenom, ClientConfig, static elements.

## Источник правды

| Что | Где |
|-----|-----|
| Шаблоны, чанки, сниппеты, плагины | `assets/static/elements/` |
| Настройки и поля | `modx-starter/tools/bootstrap/` |
| Extras | `modx-starter/packages/` |
| Публичные ассеты | `assets/` |
| ТЗ | `modx-starter/docs/decisions/tz.md` |

## Архитектура контента

- меню — `pdoMenu` для многостраничника, якоря для лендинга; пункты не хардкодить;
- хлебные крошки — `pdoCrumbs` + tpl-чанки (разметка проекта);
- готовые паттерны — `modx-starter/docs/integration-recipes.md`;
- формы — FormIt/FetchIt;
- валидация форм: русские сообщения через `validationErrorMessage` и `field.vText*`; имя 2–80 с `use_multibyte=1`; телефон — полный российский номер через `site_validate_phone`, формат в письме — `site_format_phone`; маска на JS сохраняет каретку; ошибка чекбокса показывается через `.checkbox.is-invalid .field__error`; см. `docs/integration-recipes.md`;
- повторяемые блоки — MIGX + `getImageList`;
- простые поля — TV;
- все блоки страницы (кроме сквозных: шапка/topbar, подвал, мобильное меню, попап, модалка видео) настраиваются через TV; тексты, надзаголовки, описания, подписи кнопок, ссылки (текст и URL), изображения и alt редактируются через TV;
- TV группируются по блокам через `'category' => 'Название блока'` в `tvs.php`; `starter_apply_tvs()` создаёт `modCategory` и выставляет `rank` группам и TV;
- повторяющиеся элементы из другого раздела (последние новости, программы, партнёры, награды) не дублируются в TV страницы — только заголовок/описание/ссылка/кнопка блока; повторяемые элементы самого блока — MIGX-TV в его категории;
- даты ресурсов — только штатные поля `publishedon` (публикация) или `pub_date` (плановая), без TV «дата/дата ISO»; формат вывода задаётся в чанке (сниппет `site_date` с `format` `long`/`iso`/`short`/`datetime`), сортировка — `sortby => 'publishedon'`;
- оптимизация изображений — свойства источника (`optimize`, `max_width`, `max_height`, `quality`, `format`, `keep_original`), плагин `resource_media_image_optimize` (`OnFileManagerUpload`/`OnDocFormSave`), второй источник `ResourceMediaPathOriginal` (`optimize=0`) для оригиналов; см. `docs/image-optimization.md`;
- иконки блоков — статические SVG в `assets/icons/ui/`, источник `SiteIcons`, MIGX-поле `image` с этим источником и требованиями в description, вывод инлайном через `site_icon` (`currentColor`); см. `docs/icons.md`;
- изображения в чанках — только через `site_image` (pThumb) с размерами под контейнер вёрстки: `w` + `h` + `zc=1` для `object-fit: cover`, одна сторона (`w` или `h`) для `object-fit: contain`; в галереях `href` — оригинал через `site_media_url`; см. `docs/fenom.md`;
- файловые и изображенческие поля — TV с источником `ResourceMediaPath` (папка ресурса; предупреждение в `description` только у TV с этим источником, а не с Filesystem/default);
- настройки сайта — единое хранилище: служебный ресурс «Настройки сайта» + TV-группы + кэширующий `site_settings` (рекомендуется, в т.ч. для MIGX-соцсетей) или ClientConfig для простых плоских полей; не дублировать между ними и чанками; см. `docs/site-settings.md`;
- проектный контент — `modx-starter/tools/bootstrap/integration.php` (`resources`, `tv_values`, `settings`, `resource_ids`), применяется `site-bootstrap.php`; по умолчанию TV-значения заполняются только если пусты, `--force` — перезаписывает; пример — `modx-starter/tools/bootstrap/integration.example.php`, валидация выполняется до применения.

## Fenom

Только Fenom в шаблонах и чанках. Исключение — чанк формы FormIt (`[[!+fi.*]]`). `{php}` запрещён. Ошибки — `core/cache/logs/error.log`. В pdoResources `{$uri}` относительный: для ссылок — `{$id | url}` или `makeUrl(..., 'full')`.

## ClientConfig

Альтернатива / дополнение: единый служебный ресурс настроек с TV-группами и кэширующим сниппетом `site_settings` — см. `docs/site-settings.md`; соцсети удобнее хранить MIGX-таблицей в этом ресурсе. Не хранить секреты. Не дублировать один ключ в ClientConfig и TV/чанках.

## SEO

SEO Suite — единственный источник: `{'!SeoSuiteMeta' | snippet}` в head, `[[!SeoSuiteSitemap]]` в sitemap, defaults в `modx-starter/tools/bootstrap/seosuite.php`. Не дублировать SEO в TV/ClientConfig. `robots.txt` и `sitemap.xml` — ресурсы; `privacy` — ресурс с `searchable=0`. Публичные URL со слешем, без `.html`/`.php`; HTML-страницы со слешем — `isfolder=1`, `robots`/`sitemap` — `isfolder=0`. `/index.php`, `/index.html` → 301 (`starter:seo-redirects`), регистр → 301 (`site_canonical_case`), `//` Apache схлопывает до rewrite; HTTPS/www и security headers — только прод (`APP_ENV`, `FORCE_HTTPS`, `CANONICAL_HOST`).

## Пакеты

Только последние MODX 3-совместимые версии, проверенные на стенде. Фактические версии — `modx-starter/docs/packages.md`. Запрещены pdoTools 2, FormIt 4, phpThumbOf, AjaxForm, Collections 3, SimpleSearch 2.

## Перед сдачей

1. `./modx-starter/tools/sync-static.sh import`
2. bootstrap
3. `./modx-starter/tools/verify.sh`
4. ручные проверки: сайт, manager, формы, MIGX, загрузка файлов, robots/sitemap.
