# Quickstart: как пользоваться стартером

> Этап 8: стартер готов. `./modx-starter/tools/verify.sh` проверяет установку, настройки, БД и HTTP.

## 1. Требования

- `bash`, `git`, `docker`, `dl`;
- `curl`, `unzip` — для первой загрузки MODX;
- Windows — WSL2/Git Bash.

## 2. Клонирование и `.env`

Быстрый способ из папки стартера:

```bash
./modx-starter/tools/new-project.sh ../my-project --layout <path|git-url>
```

Скрипт копирует стартер, переносит вёрстку в `verstka/`, создаёт `.env`, запускает `doctor.sh` и `start-local.sh`. С `--no-install` — только подготовка проекта.

Вручную:

```bash
git clone <repo> my-project
cd my-project
cp modx-starter/.env.example .env
```

Ключевые переменные: `SITE_NAME`, `HTTP_HOST`, `PHP_VERSION`, `APP_ENV`, `FORCE_HTTPS`, `CANONICAL_HOST`, `MODX_LANGUAGE`, `MODX_MANAGER_DIR`, `MODX_CONNECTORS_DIR`, `MODX_TABLE_PREFIX`, `MODX_CONFIG_KEY`, `ADMIN_USER`, `ADMIN_PASSWORD`, `ADMIN_EMAIL`, `MYSQL_*`, `RESOURCE_MEDIA_*`.

`APP_ENV` (`local` | `prod`, по умолчанию `local`) задаётся вручную и переключает локальные/прод-настройки SMTP, кэш Fenom, редиректы и security headers — см. `modx-starter/docs/settings.md`.

## 3. Запуск

```bash
./modx-starter/tools/doctor.sh
./start-local.sh
```

`doctor.sh` проверяет команды, доступ `dl` к Docker, ключи `.env`, пакеты, диск и порты. Пайплайн установки: fetch → install → extras → static → bootstrap → post-install.

## 4. Адреса и вход

- сайт: адрес печатает `start-local.sh`;
- manager: `/<MODX_MANAGER_DIR>/`;
- локальный админ: `admin` / `admin123`;
- сменить: manager → Пользователи. На проде доступы меняются.

## 5. Вёрстка и элементы

- макет — в `verstka/`, интеграция по `modx-starter/docs/ai/layout-integration.md`;
- ассеты — `./modx-starter/tools/import-layout.sh` (CSS/JS/изображения, Swiper; карта в скрипте);
- шаблоны/чанки/сниппеты/плагины — в `assets/static/elements/`;
- после правок: `./modx-starter/tools/sync-static.sh import`.

## 6. Клиентские данные и файлы

- контакты, соцсети и бренд — служебный ресурс «Настройки сайта» (`site_settings`); SEO — только SEO Suite;
- файлы TV — источник `ResourceMediaPath`, папка ресурса создаётся после первого сохранения; подробности — `modx-starter/docs/media-sources.md`.

## 7. Проверка

```bash
./modx-starter/tools/verify.sh
```

### Статус и сброс

```bash
./modx-starter/tools/status.sh          # контейнеры, URL, git, error.log, verify
./modx-starter/tools/reset.sh --dry-run # показать план сброса
./modx-starter/tools/reset.sh --yes     # снести БД/volume, конфиг, кэш и переустановить
```

`reset.sh` удаляет локальную БД и `core/config/*.inc.php`, затем запускает `start-local.sh`. Перед сбросом сделайте дамп (`./modx-starter/tools/db-dump.sh`). `--no-install` — только очистка без переустановки.

## 8. Перенос БД и деплой

```bash
./modx-starter/tools/db-dump.sh
./modx-starter/tools/db-restore.sh dumps/modx-YYYYMMDD-HHMMSS.sql
```

`db-restore.sh` перезаписывает таблицы и спрашивает подтверждение; для неинтерактивного запуска — `--force`.

Деплой — `modx-starter/docs/deploy.md` (ручной перенос архивом): локально `./modx-starter/tools/prepare-deploy.sh` готовит дамп и пакет, на сервере — `php modx-starter/tools/deploy-prod.php --domain=<домен>` (см. §2, §4–5).

## 9. Ошибки

См. `modx-starter/docs/troubleshooting.md`.
