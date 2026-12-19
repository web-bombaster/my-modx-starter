# Архитектура

## Раскладка

Корень проекта — runtime MODX: `core/`, manager/connectors, `assets/`, `.env`, `verstka/`, `dumps/` и обёртка `start-local.sh`. Служебные файлы стартера изолированы в `modx-starter/`: `tools/`, `docs/`, `packages/`, `.env.example`, собственный `start-local.sh` и `.htaccess` с `Require all denied`.

Скрипты определяют `PROJECT_ROOT` и `STARTER_ROOT` автоматически, поэтому поддерживаются обе раскладки: изолированная (`modx-starter/`) и legacy (файлы стартера в корне).

## Общие хелперы

- `modx-starter/tools/lib.sh` — `starter_init`, `starter_load_env`, `starter_ensure_docker_host`, `starter_db_container`, `starter_confirm`;
- `modx-starter/tools/bootstrap/roots.php` — единое определение `$starterRoot`, `$projectRoot`, `$root`;
- `modx-starter/tools/bootstrap/lib.php` — `starter_apply_env()` и `starter_config_file()` для CLI-инструментов.

Новые shell/PHP-инструменты должны использовать эти хелперы, а не дублировать пути, загрузку `.env` и поиск контейнера БД.

## Поток первого запуска

Подробный разбор `./start-local.sh` по шагам (включая повторный запуск и отвязку Git) — в [`quickstart.md`](quickstart.md) §3.

1. Корневой `start-local.sh` вызывает `modx-starter/start-local.sh`; скрипт проверяет окружение, создаёт `.env` из `modx-starter/.env.example`, поднимает `dl`.
2. `modx-starter/tools/fetch-modx.sh` определяет версию и доставляет `core/` + runtime `setup/`.
3. `modx-starter/tools/first-run.sh` устанавливает advanced-раскладку, extras, static elements.
4. `modx-starter/tools/site-bootstrap.php` применяет настройки, Fenom, media sources, content types, служебный ресурс настроек, ресурсы и TV.
5. `modx-starter/tools/post-install.php` делает пути переносимыми, настраивает админа, `Home`/`Base`.
6. Раскладка `core/`, manager/connectors и корневые файлы коммитится в Git.

## Конфигурация

- `.env` — вход для инструментов и bootstrap; не коммитится;
- `modx-starter/.env.example` — шаблон;
- `core/config/<MODX_CONFIG_KEY>.inc.php` — генерируется установщиком, не коммитится;
- runtime-настройки (включая `resource_media_*`) — в БД MODX.

## Обновление

Обновление ядра стартером не предусмотрено: версия фиксируется при первом запуске, в клоне читается из `core/docs/version.inc.php`.

## Git

Коммитятся `core/`, manager/connectors, корневые файлы, `assets/`, `modx-starter/` (tools, packages, docs). Не коммитятся `.env`, `core/config/*.inc.php`, `core/cache/`, `setup/`, дампы.
