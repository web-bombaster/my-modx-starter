# Деплой на прод

1. **Файлы из Git:** `core/`, manager/connectors, корневые файлы, `assets/` (включая `assets/static/elements/` и `RESOURCE_MEDIA_ROOT`), `tools/`, `packages/`, docs.
2. **`core/config/<MODX_CONFIG_KEY>.inc.php` — вручную.** Настроить БД: host, name, user, password, DSN, `table_prefix`; `site_id`, `site_sessionname`, `uuid`.
3. **БД:** чистая установка или импорт дампа; после импорта выставить `site_url`/`http_host`.
4. **`RESOURCE_MEDIA_ROOT`:** папка должна быть доступна на запись; `.htaccess` на месте.
5. **Админ:** локальные `admin`/`admin123` не использовать; сменить пароль, включить 2FA/ограничение доступа.
6. **После деплоя:** очистить кэш, `tools/modx-sync-static-elements.php --no-delete --clear-cache`, `./tools/verify.sh`.
7. **Загрузки на проде** не попадают в Git — настроить backup/rsync для `RESOURCE_MEDIA_ROOT`.
