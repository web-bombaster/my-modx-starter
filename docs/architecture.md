# Архитектура

## Поток первого запуска

1. `start-local.sh` проверяет окружение, создаёт `.env`, поднимает `dl`.
2. `tools/fetch-modx.sh` определяет версию и доставляет `core/` + runtime `setup/`.
3. `tools/first-run.sh` устанавливает advanced-раскладку, extras, static elements.
4. `tools/site-bootstrap.php` применяет настройки, Fenom, media source и content types; ClientConfig, ресурсы и TV — следующие этапы.
5. `tools/post-install.php` делает пути переносимыми, настраивает админа, `Home`/`Base`.
6. Раскладка `core/`, manager/connectors и корневые файлы коммитится в Git.

## Конфигурация

- `.env` — вход для инструментов и bootstrap; не коммитится;
- `.env.example` — шаблон;
- `core/config/<MODX_CONFIG_KEY>.inc.php` — генерируется установщиком, не коммитится;
- runtime-настройки (включая `resource_media_*`) — в БД MODX.

## Обновление

Обновление ядра стартером не предусмотрено: версия фиксируется при первом запуске, в клоне читается из `core/docs/version.inc.php`.

## Git

Коммитятся `core/`, manager/connectors, корневые файлы, `assets/`, `tools/`, `packages/`, docs. Не коммитятся `.env`, `core/config/*.inc.php`, `core/cache/`, `setup/`, дампы.
