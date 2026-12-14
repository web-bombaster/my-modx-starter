# Оптимизация изображений (ResourceMediaPath)

Автоматическая конвертация загружаемых изображений в WebP с ограничением размеров и удалением оригинала.

## Источники

В starter создаются два источника с одним и тем же динамическим путём `[[!site_resource_media_path? &createFolder=`1`]]` (`assets/resourcefiles/{id}/`):

| Источник | Назначение | `optimize` |
|----------|------------|------------|
| `ResourceMediaPath` (`resource_media_source_name`) | Обычные image/MIGX-поля: конвертация в WebP, лимит 1200×1200, оригинал удаляется | `1` |
| `ResourceMediaPathOriginal` (`resource_media_original_source_name`) | Поля, где нужны оригиналы без сжатия (можно настроить лимиты в свойствах источника) | `0` |

Имя второго источника задаётся в `.env`: `RESOURCE_MEDIA_ORIGINAL_SOURCE_NAME=ResourceMediaPathOriginal`. Для отдельного TV/MIGX-поля источник выбирается в `tvs.php`:

```php
'large_banner' => [
    'type' => 'image',
    'source' => 'resource_media_original_source_name',
    'templates' => ['Home'],
],
```

## Свойства источника ResourceMediaPath

Задаются в `modx-starter/tools/bootstrap/media-sources.php` и редактируются в свойствах источника:

- `optimize` — `1` включить оптимизацию, `0` выключить;
- `max_width` — 1200 (0 — без ограничения);
- `max_height` — 1200;
- `quality` — 92 (рекомендуется 90–95);
- `format` — `webp`;
- `keep_original` — `0` удалять оригинал после успешной конвертации, `1` сохранять.

## Плагин `resource_media_image_optimize`

События: `OnFileManagerUpload`, `OnDocFormSave`.

- На `OnFileManagerUpload` для оптимизируемого источника: `jpg/jpeg/png` (и oversized `webp`) конвертируются в WebP, уменьшаются до лимитов с сохранением пропорций, PNG-палитра переводится в truecolor с альфой, EXIF-ориентация учитывается. При `keep_original=0` оригинал удаляется; дерево файлов после загрузки показывает готовый `.webp`. GIF и SVG не обрабатываются.
- На `OnDocFormSave`: значения image/file-TV и image-полей MIGX нормализуются `*.jpg|jpeg|png` → `*.webp`, если соответствующий `.webp` уже лежит в папке ресурса.
- Обработка использует Imagick (с лимитами ресурсов), если доступен WebP, иначе GD с WebP и проверкой лимита памяти PHP. Если нет ни того, ни другого: bootstrap выставляет `optimize=0`, плагин пропускает загрузку и отключает свойство `optimize` у источника; оригиналы сохраняются, ошибка пишется в лог MODX.
- В `settings.php` установлено `upload_maxsize = 26214400` (25 МБ). На реальном хостинге также проверьте `upload_max_filesize`/`post_max_size` в PHP.

## Массовая обработка существующих файлов

```bash
# план без изменений
dl exec "php modx-starter/tools/optimize-resource-media.php --dry-run"

# применить: конвертировать, удалить оригиналы, обновить TV/MIGX
dl exec "php modx-starter/tools/optimize-resource-media.php"
```

Скрипт читает свойства источника `ResourceMediaPath`, обходит папки `assets/resourcefiles/{id}/`, конвертирует файлы и заменяет в значениях image/MIGX-TV ссылки на новые `.webp`. Доступны опции `--max-width=`, `--max-height=`, `--quality=`, `--keep-original`.

## pThumb / WebP

pThumb 2.3.3 (на базе phpThumb) поддерживает WebP-вход и выход при наличии GD с WebP или Imagick; для получения WebP-превью в опциях указывается `f=webp`. Responsive-версии через pThumb/`srcset` — отдельный этап после перехода на хранение WebP.
