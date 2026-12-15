# Файлы ресурса: ResourceMediaPath

## Настройки

| `.env` | Настройка MODX | По умолчанию |
|--------|----------------|--------------|
| `RESOURCE_MEDIA_SOURCE_NAME` | `resource_media_source_name` | `ResourceMediaPath` |
| `RESOURCE_MEDIA_ROOT` | `resource_media_root` | `assets/resourcefiles/` |
| `RESOURCE_MEDIA_PATH` | `resource_media_path` | `assets/resourcefiles/{id}/` |
| `RESOURCE_MEDIA_FALLBACK` | `resource_media_fallback` | `assets/resourcefiles/_no-docid/` |

Медиа-переменные `.env` читает только `modx-starter/tools/bootstrap/media-sources.php`; сниппет, плагин и verify читают `resource_media_*`.

## Источник

- класс `modFileMediaSource`;
- `basePath`/`baseUrl` = `[[!site_resource_media_path? &createFolder=`1`]]`;
- TV типов `image`, `file`, MIGX с источником `ResourceMediaPath` получают `source` по имени (`'source' => 'resource_media_source_name'` резолвится в значение настройки `resource_media_source_name`) и `description` с предупреждением «сохраните ресурс…»;
- в MODX 3.2 связь TV → источник хранится в `media_sources_elements` (по контекстам, кроме `mgr`); bootstrap `starter_apply_tvs()` создаёт/обновляет эти строки, иначе `getSource($context, false)` (используется MIGX) возвращает `null` и поля падают на Filesystem;
- `site_resource_media_path` определяет `docid` из `$_REQUEST['id']`, `$modx->resource`, плейсхолдера `docid` и `HTTP_REFERER`; реферер предварительно декодируется (`html_entity_decode`), т.к. `MODX::protect()` экранирует `&` в `&amp;`;
- это предупреждение добавляется **только** к TV с источником `ResourceMediaPath`; у TV с источником Filesystem/default (`source` 0) его быть не должно;
- глобальный `default_media_source` остаётся `1` (Filesystem).
- оптимизация изображений и второй источник `ResourceMediaPathOriginal` — см. [image-optimization.md](image-optimization.md).

## Путь и fallback

`site_resource_media_path` определяет `docid` (ресурс, `$_REQUEST['id']`, referer, плейсхолдер), проверяет результат `migxResourceMediaPath` и создаёт папку. Если `docid` не определён — возвращает fallback и **не создаёт** папку. `assets/migxfallback/` не используется.

Для удаления/дублирования путь обязан содержать `{id}`. Плагин `resource_media_cleanup`:

- `OnResourceDelete` — удаляет папку ресурса внутри `resource_media_root`;
- `OnResourceDuplicate` — файлы не копирует, файловые TV дубликата очищает;
- `OnFileManagerBeforeUpload` — отклоняет загрузку в fallback/docid-unknown, даже если папка существует;
- `OnFileManagerUpload` — удаляет файлы, если они всё же были записаны в fallback.

## Значение TV и вывод

Обычно хранится имя файла. URL: `RESOURCE_MEDIA_PATH` с `docid` + `{$file}`. Для MIGX — `{$row.file}`.

## Безопасность

`RESOURCE_MEDIA_ROOT/.htaccess` запрещает `php/phtml/phar`; `upload_files` не разрешает `php`/`tpl`. Папка коммитится вместе с `assets/`.

## Ошибки

- пустой `docid` — сохраните ресурс и повторите;
- нет папки — проверьте `resource_media_*` и `site_resource_media_path`;
- TV пишет не туда — проверьте `source` и `description`;
- MIGX не установлен — bootstrap падает с ошибкой.

## Статические источники (пример `SiteIcons`)

Для глобальных наборов файлов (иконок, логотипов и т. п.) используется отдельный файловый источник без привязки к ресурсу:

- `modFileMediaSource`, `basePath`/`baseUrl` = `assets/icons/ui/`;
- `allowedFileTypes=svg` ограничивает загрузку только SVG;
- MIGX-поле иконки — тип `image` с источником `SiteIcons`, а вывод — инлайном через `site_icon`, чтобы работал `currentColor`.

Подробно — [icons.md](icons.md).

`SiteAssets` (`basePath = assets/`, `baseUrl = /assets/`) — статический источник для изображений/OG/favicon; используется SeoSuite как `seosuite.default_media_source`, а `seosuite.tab_social.default_og_image` хранится относительно него (`images/og-default.jpg`).
