# Системные настройки

Источник правды — `modx-starter/docs/decisions/tz.md` §7.1–§7.5. Реализация — `modx-starter/tools/bootstrap/settings.php` и `fenom.php`.

## Группы

- **URL/ЧПУ:** `friendly_urls`, `use_alias_path`, `friendly_urls_strict`, `request_method_strict`, `container_suffix=/`, HTML без `.html`.
- **Сайт/локаль:** `cultureKey=ru`, `locale=ru_RU.utf8`, `manager_date_format=d-m-Y`, `manager_week_start=1`, `which_editor=TinyMCE`, `which_element_editor=Ace`, `default_media_source=1`.
- **Загрузки:** `upload_maxsize=6291456`, `upload_translit=1`; `upload_files` не переопределяется — остаётся значение MODX по умолчанию (без `php`/`tpl`).
- **Manager:** `hidemenu_default`, `publish_default`, `resource_tree_node_tooltip=alias`, `tvs_below_content`, `welcome_screen=0`, фиды выключены, `log_deprecated=0`.
- **Fenom:** `pdotools_fenom_*`, `auto_escape=false`.

## Файлы ресурса

`resource_media_source_name`, `resource_media_root`, `resource_media_path`, `resource_media_fallback` — runtime-настройки источника файлов. `.env` только заполняет их при bootstrap; см. `modx-starter/docs/media-sources.md`.

## Проверка

`modx-starter/tools/verify.php` сверяет значения с ожидаемыми; `modx-starter/tools/verify.sh` проверяет окружение и HTTP.
