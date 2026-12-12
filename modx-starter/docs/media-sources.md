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
- TV типов `image`, `file`, MIGX получают `source` по имени;
- глобальный `default_media_source` остаётся `1` (Filesystem).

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
