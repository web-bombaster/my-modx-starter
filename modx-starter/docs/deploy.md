# Деплой на прод

1. **Файлы из Git:** `core/`, manager/connectors, корневые файлы, `assets/` (включая `assets/static/elements/` и `RESOURCE_MEDIA_ROOT`), `modx-starter/` (tools, packages, docs).
2. **`core/config/<MODX_CONFIG_KEY>.inc.php` — вручную.** Настроить БД: host, name, user, password, DSN, `table_prefix`; `site_id`, `site_sessionname`, `uuid`.
3. **БД:** чистая установка или импорт дампа; после импорта выставить `site_url`/`http_host`.
4. **`RESOURCE_MEDIA_ROOT`:** папка должна быть доступна на запись; `.htaccess` на месте.
5. **Админ:** локальные `admin`/`admin123` не использовать; сменить пароль, включить 2FA/ограничение доступа.
6. **После деплоя:** очистить кэш, `php modx-starter/tools/modx-sync-static-elements.php --no-delete --clear-cache`, `./modx-starter/tools/verify.sh`. Для HTTPS/www и security headers выставить `APP_ENV=prod`, `FORCE_HTTPS=1`, `CANONICAL_HOST`, выполнить bootstrap и `php modx-starter/tools/patch-htaccess.php`. Динамические страницы получают security headers от `site_security_headers`; статика — из `.htaccess`, если на сервере включён `mod_headers`.
7. **Загрузки на проде** (`RESOURCE_MEDIA_ROOT`) коммитятся вместе с `assets/` — это часть контента сайта. При большом объёме папку можно исключить отдельным решением и синхронизировать загрузки.
