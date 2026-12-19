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

### Что делает `./start-local.sh` подробно

Корневой `start-local.sh` — тонкая обёртка: он проверяет наличие `modx-starter/start-local.sh` и запускает его через `exec bash ... "$@"` (аргументы не разбираются). Вся логика — в `modx-starter/start-local.sh`:

1. **Определяет корни проекта**: `ROOT` — папка проекта (родитель `modx-starter/`), `STARTER_REL=modx-starter`; имя проекта и `PROJECT_HOST` (для локального домена вида `<папка>.localhost`).
2. **Проверяет команды** `dl`, `docker`, `git` в `PATH` — без них завершается ошибкой.
3. **Готовит `.env`** (`ensure_env`):
   - если `.env` нет — копирует `modx-starter/.env.example`;
   - если `HTTP_HOST` пустой — прописывает `HTTP_HOST=<проект>.localhost` (существующее значение не меняется);
   - если нет `PHP_VERSION` — дописывает `PHP_VERSION=8.2-apache`.
4. **Загружает `.env`** в переменные окружения.
5. **Проверяет MODX** (`prepare_modx`):
   - нет `core/` — скачивает дистрибутив и `setup/` через `modx-starter/tools/fetch-modx.sh` и запоминает, что MODX устанавливался в этом запуске;
   - `core/` есть, но нет `core/config/<MODX_CONFIG_KEY>.inc.php` — доставляет только runtime `setup/` (`fetch-modx.sh --setup`) для установки в существующее ядро;
   - и `core/`, и конфиг уже есть — пишет `MODX already installed` и ничего не качает.
6. **Запускает контейнеры** командой `dl up` (PHP/Apache, MySQL и локальный прокси для `HTTP_HOST` из `.env`).
7. **Выполняет первичную инициализацию внутри PHP-контейнера**: `dl exec "bash modx-starter/tools/first-run.sh"`. `first-run.sh`:
   - создаёт `.htaccess` из `ht.access` и `core/.htaccess` из `core/ht.access`, если их нет;
   - создаёт и открывает на запись каталоги `core/cache`, `core/cache/<CONFIG_KEY>/setup/`, `core/config`, `core/export`, `core/import`, `core/packages`, `assets/components`;
   - ждёт готовности MySQL (до 60 секунд);
   - если конфига MODX нет — доставляет `setup/` при необходимости, генерирует `setup/config.xml` и запускает `php setup/index.php --installmode=new --config=setup/config.xml`, затем проверяет `core/config/<key>.inc.php` и файлы manager/connectors; если конфиг уже есть — установку MODX пропускает;
   - применяет локальные SEO-редиректы через `patch-htaccess.php` (в `APP_ENV=local` — только `/index.php` и `/index.html` → 301);
   - удаляет временный runtime `setup/`;
   - устанавливает extras из `modx-starter/packages/*.transport.zip` через `install-extras.php` (уже установленные пропускаются);
   - импортирует static elements из `assets/static/elements/` в БД: `modx-sync-static-elements.php --no-delete --clear-cache`;
   - запускает `site-bootstrap.php` (настройки сайта, медиа-источники, Fenom, типы контента, ресурсы, TV и проектные данные из `bootstrap/integration.php`);
   - запускает `post-install.php` и очищает кэш.
8. **Проверяет установку** — наличие `core/config/<MODX_CONFIG_KEY>.inc.php`.
9. **Отвязывает Git от стартера** (`detach_starter_git`): если проекта ещё нет `.git` — создаёт новый репозиторий, маркер `.detached-from-starter` и первый коммит; если репозиторий является клоном стартера — переинициализирует его без remote; если `.detached-from-starter` уже есть — ничего не делает. Режим задаёт `DETACH_STARTER_GIT` (`auto` | `1` | `0`).
10. **Коммитит раскладку MODX** (`commit_layout`) — только если MODX устанавливался в этом запуске и проект не отвязан от Git этим же запуском: добавляет `core/`, каталоги manager/connectors и корневые `index.php`, `config.core.php`, `ht.access` (коммит `chore: add MODX <версия> distribution`). `setup/` не коммитится.
11. **Печатает сводку**: адреса сайта (`https://<HTTP_HOST>/` и `http://<HTTP_HOST>/`), менеджер `/<MODX_MANAGER_DIR>/`, логин/пароль из `ADMIN_USER`/`ADMIN_PASSWORD`, версию MODX и подсказки (`dl down` — остановить, `dl bash` — зайти в контейнер, дальнейшие шаги).

**Повторный запуск** `./start-local.sh` на уже установленном проекте ничего не переустанавливает и не удаляет БД, но заново выполняет шаги `first-run.sh`: синхронизирует static elements из `assets/static/elements/` в БД (с `--no-delete`), применяет bootstrap и post-install. Поэтому шаблоны/чанки/плагины в БД могут быть перезаписаны текущими файлами из `assets/static/elements/`, а настройки — значениями из bootstrap. Скрипт не собирает вёрстку из `verstka/` и не выполняет прод-деплой — для этого есть `verstka/vite` и `prepare-deploy.sh`/`deploy-prod.php`.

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

Деплой — `modx-starter/docs/deploy.md` (ручной перенос архивом): локально `./modx-starter/tools/prepare-deploy.sh` готовит дамп и пакет, на сервере — `php modx-starter/tools/deploy-prod.php --domain=<домен>` (см. §2, §4–5). Для кириллических доменов/IDN (зона `.рф` и т.п.) домен указывается только в Punycode (`xn--...`).

## 9. Ошибки

См. `modx-starter/docs/troubleshooting.md`.
