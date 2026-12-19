# Перенос на прод (деплой): ручной перенос архивом

Стандартный способ выкладки в проекте — **без Git**: локально делается дамп БД (`./modx-starter/tools/db-dump.sh`), файлы из корня проекта упаковываются в архив и переносятся на сервер вручную, распаковываются в корень сайта; на сервере создаётся БД, импортируется дамп и запускается скрипт `modx-starter/tools/deploy-prod.php`, который применяет прод-настройки. Git на сервере не используется.

`deploy-prod.php` закрывает основные ручные узкие места: правит `.env` и `core/config/<key>.inc.php`, перезаписывает в БД `site_url`/`http_host` (в локальном дампе остаётся локальный домен вида `<проект>.localhost`), сбрасывает или настраивает почту вместо MailHog, чистит локальный мусор, обновляет `.htaccess`, запускает bootstrap и проверки. Подробное описание скрипта — §5.

## Кратко: что сделать перед выкладкой

Ручная упаковка архива не используется — пакет собирается локально скриптом `prepare-deploy.sh`, на сервере применяется `deploy-prod.php`. Подробности — в разделах ниже.

Из корня проекта (нужны запущенные контейнеры `php`/`db`, при необходимости сначала `./start-local.sh`):

```bash
./modx-starter/tools/prepare-deploy.sh --allow-placeholders
```

Найденные контентные заглушки деплой **не** останавливают — скрипт выведет их список и продолжит. (Предварительно посмотреть план без изменений: `./modx-starter/tools/prepare-deploy.sh --dry-run`.)

На выходе появится каталог пакета `../<проект>-deploy-YYYYMMDD-HHMMSS/` (рядом с корнем проекта, вне его) с `site.tar.gz`, `db/modx-YYYYMMDD-HHMMSS.sql`, `SHA256SUMS` и `README.txt`.

## Кратко: как выложить на прод

1. Загрузить `site.tar.gz` в корень сайта и распаковать (находясь в корне сайта):

   ```bash
   tar -xzf site.tar.gz
   ```

2. Создать БД (MySQL 8, `utf8mb4`) и импортировать дамп из пакета:

   ```bash
   mysql -u <user> -p -e "CREATE DATABASE <db> CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u <user> -p <db> < /путь/к/пакету/db/modx-YYYYMMDD-HHMMSS.sql
   ```

3. **До запуска скрипта вручную** прописать доступы к БД в `core/config/<MODX_CONFIG_KEY>.inc.php` (`$database_server`, `$dbase`, `$database_user`, `$database_password`, `$database_dsn`; `$table_prefix` должен совпадать с дампом) — см. §4.3. Опции `--db-*` не передаются.

4. Из корня сайта запустить (домен — реальный, без схемы и слэша):

   ```bash
   php modx-starter/tools/deploy-prod.php --domain=ваш-домен.ru --clean
   ```

   `--clean` спросит подтверждение, перенесёт дамп из `dumps/` в backup-каталог вне webroot и почистит локальный мусор (включая лишние файлы в `modx-starter/`). Для неинтерактивного запуска добавить `--yes`. Скрипт обновит `.env`, `$http_host` в конфиге, `.htaccess`, применит настройки в БД через `site-bootstrap.php` и выполнит `verify.php`. Предупреждение про MailHog при запуске — ожидаемо. На shared-хостинге запускать от вашего SSH-пользователя, без `sudo`/`--web-user` (проверка пользователя — §4.5). Для домена в зоне `.рф` и других кириллических IDN указывайте в `--domain` только Punycode (`--domain=xn--...`), см. §4.5.

5. После запуска вручную:
   - **SMTP** для почты — указать в **System Settings** (админка MODX);
   - **пароль `admin`** — сменить в **менеджере** (Пользователи → admin);
   - проверить сайт: `VERIFY_SKIP_GIT=1 ./modx-starter/tools/verify.sh`;
   - убрать backup-каталог с сервера после проверки (в нём секреты).

## 1. Требования к серверу

- PHP 8.2 с расширениями: `pdo_mysql`, `mbstring`, `intl` (нужен для punycode/кириллических доменов в email), `gd` с WebP **или** `imagick` с WebP, `curl`, `openssl`, `fileinfo`, `xml`.
- PHP CLI на сервере (`php` в PATH) — для `deploy-prod.php`, `site-bootstrap.php`, `verify.php`.
- MySQL 8.0 (или MySQL 5.7+ / MariaDB 10.x), кодировка `utf8mb4`.
- Apache с `mod_rewrite` и `AllowOverride All` (`.htaccess` должен работать); `mod_headers` желателен (без него security headers для статики не отдаются, но динамические страницы получают их от плагина `site_security_headers`).
- Права на запись: `core/cache/`, `assets/resourcefiles/`, `assets/components/phpthumbof/cache/`, при необходимости `assets/image-cache/`.
- PHP-лимиты под `upload_maxsize` (25 МБ): `upload_max_filesize >= 25M`, `post_max_size >= 25M`; разумные `memory_limit`, `max_execution_time`.
- HTTPS-сертификат и DNS домена; для почты — доступ к SMTP-серверу.
- Желательно наличие `ru_RU.UTF-8` (если нет — bootstrap сам подставит `C.utf8`, чтобы не было предупреждений; русские даты форматируются сниппетом `site_date`).

## 2. Перед выкладкой (локально)

Локальную подготовку выполняет оркестратор `modx-starter/tools/prepare-deploy.sh` (запускать из корня проекта, нужны Docker/`dl` и запущенные контейнеры `php`/`db` — при необходимости сначала `./start-local.sh`):

Основная команда при деплое (найденные контентные заглушки деплой **не** останавливают — скрипт только выведет их список и продолжит сборку пакета):

```bash
./modx-starter/tools/prepare-deploy.sh --allow-placeholders
```

Перед боевым запуском можно посмотреть план и предупреждения, ничего не меняя (`--dry-run` ничего не запускает и не блокирует; заглушки при этом также только показываются):

```bash
./modx-starter/tools/prepare-deploy.sh --dry-run
```

Что делает скрипт по порядку:

1. проверяет `.env` (`APP_ENV=local`), наличие `core/config/<key>.inc.php`, команды `docker`/`dl`/`bash`/`tar` и запущенные контейнеры проекта; предупреждает о незакоммиченных изменениях в Git (не блокирует — деплой берёт текущие файлы);
2. проверяет в БД явные контентные заглушки (`socials` с `#`, `contact_legal`, `contact_email`, `form_email_from`, `form_email_to`, `emailsender` — пусто/`localhost`/`example.*`), выводит список; без `--allow-placeholders`/`--yes` останавливается, если заглушки найдены;
3. `sync-static.sh import` — импорт шаблонов/чанков/сниппетов/плагинов из `assets/static/elements/`;
4. `site-bootstrap.php` — применение настроек и проектных данных из `bootstrap/*.php`;
5. `build-og-images.php` — только с `--with-og` (если скрипт есть в проекте и менялись обложки новостей/проектов);
6. `verify.sh` — локальная проверка должна завершиться `PASSED`;
7. `db-dump.sh` — свежий дамп: при сборке пакета он создаётся сразу в `db/modx-YYYYMMDD-HHMMSS.sql` пакета (копия в `dumps/` проекта не создаётся), с `--no-package` — в `dumps/` проекта; проверяет, что файл не пустой, содержит `CREATE TABLE` и префикс таблиц из `.env`/конфига;
8. собирает пакет для переноса **вне корня проекта** (по умолчанию `../<проект>-deploy-YYYYMMDD-HHMMSS/`, можно `--out-dir=DIR`):
   - `site.tar.gz` — архив файлов сайта: только необходимое для работы прода (без `.env`, `.env.*`, `dumps/`, `.git/`, `.gitignore`, `.gitattributes`, `.cursor/`, `.idea/`, `.vscode/`, `.detached-from-starter`, `.cache/`, `.docker/`, `verstka/`, `setup/`, `node_modules/`, `AGENTS.md`, `README.md`, `start-local.sh`, `*.log`, `core/cache/`, `core/xpdo/cache/`, `assets/components/phpthumbof/cache/`, `assets/image-cache/`, `assets/cache_image/`, а также локальных файлов `modx-starter/`: `docs/`, `packages/`, `start-local.sh` и локальных инструментов — в `modx-starter/` остаются только `.env.example`, `.htaccess`, `tools/bootstrap/`, `lib.sh`, `deploy-prod.php`, `site-bootstrap.php`, `patch-htaccess.php`, `verify.php`, `verify.sh`, `verify-manifest.php`, `verify-php-lint.php`);
   - `db/modx-YYYYMMDD-HHMMSS.sql` — свежий дамп БД (создаётся сразу в пакете, не в `dumps/`);
   - `SHA256SUMS` — контрольные суммы;
   - `README.txt` — состав и команда запуска на сервере.
   Состав архива проверяется: обязательные файлы (`index.php`, `config.core.php`, `ht.access`, конфиг MODX, `.env.example`, `.htaccess`, `deploy-prod.php`, `site-bootstrap.php`, `patch-htaccess.php`, `verify.php`, `bootstrap/roots.php`) на месте, исключённые и лишние файлы `modx-starter/` не попали. Локальный `dumps/` при сборке пакета не изменяется (дамп сразу пишется в пакет).

Опции (`--help`): `--dry-run`, `--yes`/`-y` (без подтверждений), `--with-og`, `--skip-sync`, `--skip-bootstrap`, `--skip-verify`, `--no-package` (только подготовка и дамп), `--allow-placeholders`, `--out-dir=DIR`.

Что остаётся ручным:

- заполнить реальные ссылки соцсетей, юридические реквизиты, контакты, получателей и отправителя заявок; убедиться, что `form_email_from` — существующий ящик на домене сайта (для доставляемости нужны SPF/DKIM у почтового провайдера), а не `info@localhost`. Скрипт только предупреждает о явных заглушках;
- решить, нужно ли пересобирать OG-картинки (`--with-og`, если в проекте есть `build-og-images.php`);
- локальный `.env` **не менять** — он остаётся `APP_ENV=local`. Прод-`.env` создаётся/правится на сервере скриптом `deploy-prod.php`;
- перенести пакет на сервер; дамп из `db/` не выкладывать в webroot; пакет содержит секреты — передавать защищённым способом и удалить после импорта.

Если нужно выполнить шаги вручную (или без оркестратора):

1. `./modx-starter/tools/sync-static.sh import` и `dl exec "php modx-starter/tools/site-bootstrap.php"` — при изменении шаблонов/чанков/сниппетов или настроек.
2. `dl exec "php modx-starter/tools/build-og-images.php"` — если в проекте есть скрипт и менялись обложки новостей/проектов.
3. `./modx-starter/tools/db-dump.sh` — дамп БД (`dumps/modx-YYYYMMDD-HHMMSS.sql`).
4. Проверить контентные заглушки (см. выше).
5. `./modx-starter/tools/verify.sh` — должен быть `PASSED`.
6. Собрать архив файлов из корня проекта по правилам §3.1; дамп передать отдельно, вне webroot.

## 3. Что переносится архивом, что настраивается на сервере

| Объект | Как попадает на сервер |
|--------|------------------------|
| `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, `index.php`, `config.core.php`, `ht.access`, `modx-starter/` | из архива |
| `assets/` (включая `assets/components/` и `assets/resourcefiles/`) | из архива (в Git их нет) |
| `core/config/<MODX_CONFIG_KEY>.inc.php` | локальный файл в архиве как шаблон; доступы к БД и `$http_host` правит `deploy-prod.php` (или вручную) |
| `.env` | на сервере: создаёт/обновляет `deploy-prod.php` (если файла нет — из `modx-starter/.env.example`) |
| `.htaccess` | из архива или копируется из `ht.access`; блок `starter:seo-redirects` перегенерирует `deploy-prod.php` через `patch-htaccess.php` |
| База данных | дамп из `dumps/` импортируется на сервере в созданную БД (§4.2) |
| Права/владелец | `deploy-prod.php` (`chmod`, `--web-user` для `chown` от root) |

### 3.1. Что попадает в архив, а что исключается (справочно)

Ручная упаковка в этом проекте **не используется**: архив `site.tar.gz` и дамп в `db/` собирает `prepare-deploy.sh` (§2), применяя исключения ниже автоматически; на сервере после распаковки лишнее дополнительно убирает `deploy-prod.php --clean`. Раздел оставлен как справка — что должно попасть в архив и чего не должно остаться в webroot (полезно для проверки состава пакета).

**Включить:** `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, `assets/` (включая `assets/components/`, `assets/resourcefiles/` и `assets/static/` — на static elements сайт ссылается в рантайме), `index.php`, `config.core.php`, `ht.access`, `.htaccess`, `.modx-version`, `modx-starter/` (только `.env.example`, `.htaccess` и прод-инструменты), `robots.txt`/`sitemap.xml` (если это файлы), прочие корневые публичные файлы, локальный `core/config/<key>.inc.php` как шаблон.

**Исключить из архива (или удалить на сервере через `--clean` у `deploy-prod.php`; `prepare-deploy.sh` исключает их сам при упаковке):**

- `dumps/` — дамп БД передавайте отдельно; **в `.htaccess` нет запрета на `/dumps/`**, и SQL-дамп иначе скачивается по HTTP вместе со всей БД. После импорта `--clean` перенесёт SQL в backup-каталог вне webroot и удалит `dumps/`;
- `.git/`, `.gitignore`, `.gitattributes`, `.detached-from-starter` — на проде не используются; `verify.sh` в прод-режиме сам пропускает Git-раздел, если `.git` нет;
- `.cursor/`, `.idea/`, `.vscode/`, `AGENTS.md`, `README.md`, `start-local.sh` — IDE-настройки и локальная документация/обвязка;
- `.cache/`, `.docker/`, `verstka/`, `start.log`, `setup/`, локальный `.env` и `.env.*`, `node_modules/`, `*.log`;
- локальная часть `modx-starter/`: `docs/`, `packages/` (transport-архивы установщика), `start-local.sh`, `tools/bootstrap/integration.example.php` и локальные инструменты (`prepare-deploy.sh`, `sync-static.sh`, `db-dump.sh`, `db-restore.sh`, `doctor.sh`, `fetch-modx.sh`, `first-run.sh`, `generate-setup-config.php`, `import-layout.sh`, `install-extras.php`, `modx-sync-static-elements.php`, `new-project.sh`, `optimize-resource-media.php`, `post-install.php`, `reset.sh`, `status.sh`, проектные сборщики вроде `build-og-images.php`/`build-*.mjs`). В архиве и на проде в `modx-starter/` остаются только `.env.example`, `.htaccess`, `tools/bootstrap/`, `lib.sh`, `deploy-prod.php`, `site-bootstrap.php`, `patch-htaccess.php`, `verify.php`, `verify.sh`, `verify-manifest.php`, `verify-php-lint.php`;
- `core/cache/`, `core/xpdo/cache/`, `assets/components/phpthumbof/cache/`, `assets/image-cache/`, `assets/cache_image/` — пересобираются; `--clean` очистит их после распаковки.

При распаковке «всё как есть» (если что-то всё же попало в webroot) запустите `deploy-prod.php` с `--clean`: он уберёт перечисленное (кроме `.env` — его перезапишет прод-значениями с бэкапом).

## 4. Развёртывание на сервере

### 4.1. Распаковка

Из каталога, который локально создаёт `prepare-deploy.sh` (по умолчанию `../<проект>-deploy-YYYYMMDD-HHMMSS/` рядом с корнем проекта, вне его). Внутри лежат: `site.tar.gz` (архив файлов сайта), `db/modx-YYYYMMDD-HHMMSS.sql` (дамп БД), `SHA256SUMS`, `README.txt`. В `README.txt` также указана команда запуска на сервере.

Перенесите `site.tar.gz` на сервер в корень сайта (например, `/var/www/example.com`). Находясь в корне сайта, распакуйте его:

```bash
tar -xzf site.tar.gz
```

После распаковки лишнее можно удалить по §3.1 или доверить очистку `deploy-prod.php --clean`. Дамп из `db/` в webroot не кладите — импортируйте его напрямую из каталога пакета (§4.2).

### 4.2. База данных и импорт дампа

`db-dump.sh` делает дамп одной БД без `CREATE DATABASE`/`USE` и нормализует collation MySQL 8.0 (`utf8mb4_0900_ai_ci` → `utf8mb4_unicode_ci`, `utf8mb3` → `utf8`), поэтому дамп подходит для MySQL 8, MySQL 5.7 и MariaDB 10.x. Создайте БД и пользователя (кодировка `utf8mb4`, collation `utf8mb4_unicode_ci`) и импортируйте дамп из пакета (`db/modx-YYYYMMDD-HHMMSS.sql`) или из `dumps/`:

```bash
mysql -u <user> -p -e "CREATE DATABASE <db> CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u <user> -p <db> < /путь/к/пакету/db/modx-YYYYMMDD-HHMMSS.sql
# либо, если файл лежит в dumps/ проекта:
mysql -u <user> -p <db> < dumps/modx-YYYYMMDD-HHMMSS.sql
```

Проверьте, что префикс таблиц в дампе совпадает с `$table_prefix` в конфиге MODX (и `MODX_TABLE_PREFIX` в `.env`). Если на проде используется Deploy Local/Docker, можно `./modx-starter/tools/db-restore.sh --force /путь/к/dumps/modx-YYYYMMDD-HHMMSS.sql`.

Если импорт более старого дампа падает с `#1273 Unknown collation: 'utf8mb4_0900_ai_ci'`, значит на хостинге MariaDB или MySQL < 8.0: замените collation в файле (`sed -i 's/utf8mb4_0900_ai_ci/utf8mb4_unicode_ci/g; s/utf8mb3_general_ci/utf8_general_ci/g; s/CHARACTER SET utf8mb3/CHARACTER SET utf8/g' modx-YYYYMMDD-HHMMSS.sql`) и импортируйте снова.

`site_url` и `http_host` из локального дампа (локальный домен вида `<проект>.localhost`) перезапишет `deploy-prod.php` через `site-bootstrap.php` — отдельно править их в SQL не нужно (вручную — см. §4.6).

### 4.3. Конфиг MODX `core/config/<MODX_CONFIG_KEY>.inc.php`

Файл в Git не хранится, поэтому в архиве должен быть локальный `core/config/<key>.inc.php` как шаблон (либо создайте файл на сервере вручную). `deploy-prod.php`:

- заменяет `$http_host` в CLI-ветке и fallback веб-ветки на прод-домен;
- при передаче `--db-host`, `--db-name`, `--db-user`, `--db-pass` обновляет `$database_server`, `$dbase`, `$database_user`, `$database_password`, `$database_dsn`;
- не меняет `$table_prefix` и переносимые пути (`dirname(__DIR__, 2)`);
- перед записью проверяет результат `php -l`, старый файл сохраняет в backup.

При ручной правке в конфиге должны быть:

```php
$database_type = 'mysql';
$database_server = 'localhost';          // или хост БД хостинга
$database_connection_charset = 'utf8mb4';
$table_prefix = '<MODX_TABLE_PREFIX>';   // из .env; должен совпадать с дампом!
$dbase = 'prod_db_name';
$database_user = 'prod_db_user';
$database_password = 'СЛОЖНЫЙ_ПАРОЛЬ';
$database_dsn = 'mysql:host=localhost;dbname=prod_db_name;charset=utf8mb4';
// $site_id, $site_sessionname, $uuid — оставить из локального; $https_port = '443';
// $http_host = 'example.com' — в CLI-ветке и fallback веб-ветки
```

Проверьте, что `MODX_CONFIG_KEY` в `config.core.php`, `<manager>/config.core.php`, `<connectors>/config.core.php` совпадает с именем файла. Права: `600`/`640`.

### 4.4. `.env` на проде

`.env` рантаймом MODX не читается — он нужен только CLI-инструментам (`deploy-prod.php`, `site-bootstrap.php`, `patch-htaccess.php`, `verify.sh`). Скрипт создаёт его из `modx-starter/.env.example` (если файла нет) или обновляет существующий, сохраняя остальные строки и комментарии; права `600`. Значения:

```dotenv
APP_ENV=prod
FORCE_HTTPS=1
CANONICAL_HOST=example.com
HTTP_HOST=example.com
SITE_URL=https://example.com/        # необязательно: выводится из APP_ENV/HTTP_HOST
SITE_NAME="MODX Starter"

# имена из локального .env — те же
MODX_MANAGER_DIR=xf44GrsdzKvq
MODX_CONNECTORS_DIR=PS7YoOo80
MODX_CONFIG_KEY=config-LicVSn
MODX_TABLE_PREFIX=aR4huh_
MODX_VERSION_RESOLVED=3.2.4

RESOURCE_MEDIA_SOURCE_NAME=ResourceMediaPath
RESOURCE_MEDIA_ORIGINAL_SOURCE_NAME=ResourceMediaPathOriginal
RESOURCE_MEDIA_ROOT=assets/resourcefiles/
RESOURCE_MEDIA_PATH=assets/resourcefiles/{id}/
RESOURCE_MEDIA_FALLBACK=assets/resourcefiles/_no-docid/

# опционально — прод-почта (подробно §4.6)
# MAIL_SMTP_HOSTS=smtp.example.com
# MAIL_SMTP_PORT=587
# MAIL_SMTP_AUTH=1
# MAIL_SMTP_USER=user@example.com
# MAIL_SMTP_PASS=secret
# MAIL_SMTP_SECURE=tls
# EMAILSENDER=info@example.com
```

Для кириллического домена (IDN, зона `.рф` и т.п.) `CANONICAL_HOST`, `HTTP_HOST` и `SITE_URL` также записывайте в Punycode (`xn--...`) — так же, как при передаче `--domain`/`--canonical-host` (см. §4.5). В `.env` это обычные ASCII-значения, без кириллицы.

Локальные `MYSQL_*` и `ADMIN_PASSWORD` на прод не переносите как боевые: `MYSQL_*` нужны только `db-dump.sh`/`db-restore.sh` локально, `ADMIN_PASSWORD` используется только при установке (пароль администратора хранится в БД хешем; после импорта дампа локальные `admin`/`admin123` остаются — см. §4.5). Скрипт очищает `ADMIN_PASSWORD=admin123`, если строка приехала из локального `.env`.

### 4.5. Запуск `deploy-prod.php`

Из корня проекта на сервере (обычный `php` CLI, не `dl exec`). Запускайте от пользователя веб-сервера либо от root с `--web-user`.

**Обязательный параметр только один — `--domain`** (прод-домен без схемы, например `example.com`; для кириллических доменов — только Punycode `xn--...`, см. ниже). Если его не указать, а STDIN — терминал, скрипт спросит домен интерактивно; в неинтерактивном режиме без `--domain` завершится ошибкой. Все остальные параметры — опциональные, со значениями по умолчанию.

**Проверка пользователя перед запуском.** Скрипт (и запускаемые им `site-bootstrap.php`/`verify.php`) создаёт и перезаписывает `.env`, `core/config/<key>.inc.php`, `.htaccess`, пишет кэш и логи в `core/cache/` — владельцем этих файлов становится пользователь, от имени которого запущен `php`. Желательно, чтобы это был тот же пользователь, от которого работает веб-сервер/PHP-FPM, иначе веб-сервер не сможет писать в кэш/логи и файлы.

Из корня проекта на сервере выполните:

```bash
whoami                        # от кого вы работаете по SSH (ваш текущий пользователь)
stat -c '%U' core/cache       # владелец существующего каталога кэша — обычно это веб-пользователь
```

Как интерпретировать результат:

- **имена совпадают** — типично для shared-хостинга, где PHP-FPM работает от пользователя аккаунта хостинга: просто запускайте `php ...` без опций пользователя и без `sudo`;
- **имена разные** (VPS/выделенный сервер: вы вошли как `deploy`/`ubuntu`, а веб-сервер работает от `www-data`/`apache`/`nginx`) — запустите скрипт от веб-пользователя `sudo -u www-data php ... --domain=example.com` либо от root с `--web-user=www-data` (и при необходимости `--web-group=www-data`), тогда скрипт в конце сделает `chown -R`. При запуске от root **без** `--web-user` созданные файлы останутся принадлежать root, и веб-сервер может не справиться с их записью (скрипт выведет предупреждение);
- `www-data`/`apache` по SSH обычно недоступны (shell `nologin`) — это нормально, к ним переключаются через `sudo`;
- `--web-user` работает только от root; без root скрипт предупреждает и пропускает `chown`, но `chmod` на каталоги кэша всё равно делает;
- если существующие `.env`/конфиг с правами `600` принадлежат другому пользователю, запуск от веб-пользователя не сможет их перечитать/перезаписать — запускайте от их владельца либо от root с `--web-user`.

Минимальный запуск:

```bash
php modx-starter/tools/deploy-prod.php --domain=example.com
```

Такой запуск подойдёт, если конфиг MODX уже отредактирован вручную, почту настроите в System Settings и не нужно менять пароль администратора. Во всех остальных случаях добавьте нужные опции.

**Ручные шаги для текущего проекта (пометки):**

- **Конфиг подключения к БД — настроить вручную до запуска скрипта.** Отредактируйте `core/config/<MODX_CONFIG_KEY>.inc.php` по §4.3 (`$database_server`, `$dbase`, `$database_user`, `$database_password`, `$database_dsn` должны соответствовать созданной на сервере БД; `$table_prefix` — совпадать с дампом). Опции `--db-*` при запуске не передаются — иначе скрипт перезапишет указанные там значения.
- **Настройки SMTP для отправки почты — указать после запуска в System Settings** (админка MODX, группа почтовых настроек: `mail_use_smtp`, `mail_smtp_hosts`, `mail_smtp_port`, `mail_smtp_auth`, `mail_smtp_user`, `mail_smtp_pass`, `mail_smtp_secure`, `emailsender` и т.п.). Опции `--smtp-*`/`--emailsender` не передаются; при запуске bootstrap отключит локальный MailHog (`mail_use_smtp=0`) и выведет предупреждение — это ожидаемо.
- **Пароль `admin` — сменить после запуска в менеджере** (Пользователи → admin). Опция `--admin-password` не передаётся; в дампе остаётся локальный `admin`/`admin123`, скрипт об этом предупредит.
- **Очистка нужна** — команда запускается с `--clean` (в интерактивном терминале подтверждение спросится; для неинтерактивного запуска добавить `--yes`).

Итоговая команда для этого сценария:

```bash
php modx-starter/tools/deploy-prod.php --domain=ваш-домен.ru --clean
```

(в неинтерактивном режиме — с `--yes`; домен подставьте реальный, без схемы и слэша).

**Кириллический домен (IDN, например `русские-медведи.рф`).** В `--domain` и `--canonical-host` указывайте **только Punycode-форму** (`xn--...`), не кириллицу:

```bash
php modx-starter/tools/deploy-prod.php --domain=xn----dtbfbbbcshlz7bna2a.xn--p1ai --clean
```

- `deploy-prod.php` проверяет домен как ASCII (`[A-Za-z0-9.-]`) и с кириллицей завершится `некорректный --domain`;
- браузеры и Apache в `Host`/`HTTP_HOST` передают именно Punycode, поэтому `HTTP_HOST`, `CANONICAL_HOST`, `SITE_URL`, `$http_host` в конфиге и правило редиректа в `.htaccess` должны совпадать с ним;
- перевести кириллический домен в Punycode: `python3 -c "print('русские-медведи.рф'.encode('idna').decode())"` (или `idn2`, онлайн-конвертеры),
- использовать кириллицу можно в почтовых настройках (`form_email_from`, `emailsender`): сниппет `site_email_from` нормализует адрес в Punycode при отправке (`docs/site-settings.md`).

Типовой запуск для этого проекта (все опции, когда они нужны):

```bash
php modx-starter/tools/deploy-prod.php \
  --domain=example.com \
  --db-host=localhost --db-name=prod_db --db-user=prod_user --db-pass \
  --smtp-host=smtp.example.com --smtp-port=587 \
  --smtp-user=info@example.com --smtp-pass --smtp-secure=tls \
  --emailsender=info@example.com \
  --clean --admin-password --yes
```

Это пример — подставляйте только те группы опций, которые нужны в вашей ситуации. Что происходит, если опцию не передать:

| Опция / группа | Поведение, если не указана |
|----------------|----------------------------|
| `--domain=HOST` | **Единственная обязательная.** Без неё — интерактивный вопрос или ошибка. Для кириллических доменов — Punycode (`xn--...`), не кириллицей |
| `--db-host` / `--db-name` / `--db-user` / `--db-pass` | Учётные данные БД в `core/config/<key>.inc.php` остаются без изменений (конфиг должен быть уже правлен вручную). Передавать нужно **либо все четыре**, либо ни одного; неполный набор — ошибка |
| `--smtp-host` и остальные `--smtp-*` | Почта не настраивается: `site-bootstrap.php` отключит MailHog (`mail_use_smtp=0`) и выведет предупреждение; настройте транспорт в System Settings или повторите `site-bootstrap.php` после правки `MAIL_SMTP_*` в `.env`. Если передаёте SMTP-опции, обязателен `--smtp-host`; `--smtp-pass` без него — ошибка |
| `--emailsender=EMAIL` | Настройка `emailsender` не меняется |
| `--clean` | Очистка не выполняется: локальные `.git`/кэши/`verstka`/`dumps/*.sql` остаются на месте. Скрипт об этом сообщает |
| `--yes` | Нужен только для неинтерактивного запуска с `--clean`: без него очистка спросит подтверждение, а при отсутствии TTY откажется с сообщением `отказ без --yes` |
| `--admin-password` | Пароль пользователя `admin` не меняется. Если в БД остался локальный `admin`/`admin123`, скрипт предупредит (и очистит `ADMIN_PASSWORD=admin123` из `.env`) — смените пароль в менеджере или перезапустите скрипт с этой опцией |
| `--web-user=USER` / `--web-group=GROUP` | `chown -R` не выполняется. При запуске от root скрипт предупредит, что созданные CLI-файлы будут принадлежать root; при запуске от пользователя веб-сервера — всё в порядке |
| `--backup-dir=DIR` | Backup-каталог по умолчанию: `<родитель проекта>/<папка>-backup-<YYYYMMDD-HHMMSS>/` (вне webroot) |
| `--canonical-host=HOST` | Совпадает с `--domain` (для IDN — тоже Punycode) |
| `--site-url=URL` | `https://<домен>/` (или `http://<домен>/` при `--no-force-https`) |
| `--no-force-https` | `FORCE_HTTPS=1` и HTTPS-редиректы включены |
| `--no-smtp` | Не используется; явно сбрасывает `MAIL_SMTP_HOSTS` в `.env` (почта отключается), конфликтует с `--smtp-host` |
| `--skip-verify` | `verify.php` запускается в конце и проверяет результат |
| `--dry-run` | Не используется; при передаче показывает план и ничего не меняет |

Детали по вводу секретов и флагам:

- значения без `=` (`--db-pass`, `--smtp-pass`, `--admin-password`) запрашиваются скрытым вводом (TTY, пароль не виден и не попадает в историю shell); в неинтерактивном режиме такие флаги передавать без значения нельзя — передайте `--db-pass=ПАРОЛЬ` и т.п.;
- если конфиг MODX уже отредактирован вручную — уберите `--db-*`; если почту настроите в System Settings — уберите `--smtp-*` (bootstrap выставит `mail_use_smtp=0` и сбросит MailHog-остатки);
- без `--clean` локальные `.git`/кэши/`verstka` останутся; без `--admin-password` смените пароль `admin` в менеджере;
- `--yes` нужен для неинтерактивного запуска с `--clean`; без него очистка спросит подтверждение;
- перед боевым запуском полезно выполнить `--dry-run` — покажет план и ничего не изменит; полный список флагов — `--help` и §5.

Скрипт обновит `.env`, конфиг, `.htaccess`, выполнит очистку (если `--clean`), запустит `site-bootstrap.php`, при необходимости сменит пароль администратора, выставит права и запустит `verify.php`. **`--force` у bootstrap не используется** (он перезаписывает контентные TV-значения из `integration.php`).

### 4.6. Почта и `site_url`/`http_host`

- **`site_url`/`http_host`** — настройки в БД (System Settings), а не в `.env`/конфиге. `settings.php` при bootstrap берёт их из `SITE_URL`/`HTTP_HOST` (`https://<домен>/` и `<домен>` для `prod`) и перезаписывает локальные значения из дампа. `verify.php` их сверяет. При ручной правке — System Settings или:
  ```sql
  UPDATE <MODX_TABLE_PREFIX>system_settings SET value = 'https://example.com/' WHERE `key` = 'site_url';
  UPDATE <MODX_TABLE_PREFIX>system_settings SET value = 'example.com' WHERE `key` = 'http_host';
  ```
  после чего сбросить кэш (`site-bootstrap.php` или менеджер).
  Для кириллического домена (IDN) `site_url` и `http_host` хранятся в Punycode (`https://xn--.../`, `xn--...`), как и `HTTP_HOST`/`CANONICAL_HOST`/`SITE_URL` в `.env` (см. §4.5).
- **Почта.** При `APP_ENV=local` bootstrap ставит MailHog (`mail:1025`), и эти настройки попадают в локальный дамп. При `APP_ENV=prod`:
  - если в `.env` задан `MAIL_SMTP_HOSTS`, `settings.php` применяет `MAIL_SMTP_*` (`mail_use_smtp`, `mail_smtp_hosts`, `mail_smtp_port`, `mail_smtp_auth`, `mail_smtp_user`, `mail_smtp_pass`, `mail_smtp_secure`, `mail_smtp_autotls`) и `EMAILSENDER` → `emailsender`;
  - если `MAIL_SMTP_HOSTS` не задан — сбрасываются MailHog-остатки (`mail_use_smtp=0`, пустой хост, порт `25`); скрипт печатает предупреждение. После этого настройте транспорт в System Settings или через `MAIL_SMTP_*` в `.env` + повторный `site-bootstrap.php`.

  Проверить отправку тестовой заявки: письмо должно прийти на `form_email_to` (при нескольких адресах — первый `To`, остальные `CC`), а отправитель — `form_email_from` (из настроек сайта, группа «Настройки — Формы»). В почтовых настройках (`form_email_from`, `emailsender`) кириллический домен использовать можно: при отправке `site_email_from` сам преобразует адрес в Punycode (`docs/site-settings.md`); это не относится к `--domain`/`--canonical-host` — там всегда Punycode.

### 4.7. Проверка после деплоя

```bash
VERIFY_SKIP_GIT=1 ./modx-starter/tools/verify.sh
# при необходимости явно задать протокол/URL:
VERIFY_SCHEME=https ./modx-starter/tools/verify.sh
# или для проверки до выпуска сертификата:
VERIFY_URL=http://example.com ./modx-starter/tools/verify.sh
```

`deploy-prod.php` сам запускает `verify.php` (MODX-часть; отключается `--skip-verify`). `verify.sh` дополнительно проверяет PHP/JS-синтаксис, manifest, настройки, БД, статические элементы, HTTP-ответы, редиректы, закрытие `/core/`, `/assets/static/`, `/modx-starter/`, `RESOURCE_MEDIA_ROOT`. В прод-архиве без `.git` и локальных инструментов Git-раздел и локальные проверки файлов пропускаются автоматически; `VERIFY_SKIP_GIT=1` можно не задавать. HTTP-проверки идут на `HTTP_HOST` из `.env`. Дополнительно вручную:

- сайт и менеджер открываются по HTTPS, `<manager>/` — 200, `/manager/` и `/connectors/` — 404;
- `robots.txt` и `sitemap.xml` содержат прод-домен, `/dumps/` недоступен по HTTP;
- формы отправляются, письма приходят, ошибки валидации на русском;
- картинки и превью pThumb отдаются, OG-картинки доступны по абсолютным URL;
- favicon загружается; соцсети ведут на реальные профили;
- `core/cache/logs/error.log` (или `core/cache/config-*/logs/error.log`) не пополняется новыми ошибками.

## 5. Подробно: скрипт `deploy-prod.php`

CLI-скрипт `modx-starter/tools/deploy-prod.php`: идемпотентный, поддерживает `--dry-run` и `--help`. Выполняет шаги по порядку:

1. **Проверяет проект и конфиг.** Нужны `core/config/<MODX_CONFIG_KEY>.inc.php`, `modx-starter/`, PHP CLI. Если `.env` нет — создаёт из `modx-starter/.env.example`.
2. **Обновляет `.env`** (комментарии и прочие строки сохраняются, права `600`, старый файл — в backup):
   - `APP_ENV=prod`;
   - `FORCE_HTTPS=1` (по умолчанию; `--no-force-https` → `0`);
   - `CANONICAL_HOST` (по умолчанию = `--domain`, можно `--canonical-host`);
   - `HTTP_HOST=<домен>`, `SITE_URL=https://<домен>/` (`--site-url` для нестандартной схемы/URL);
   - `MAIL_SMTP_*`, `MAIL_USE_SMTP=1`, `EMAILSENDER` — если заданы `--smtp-host`/`--emailsender` (или `--no-smtp` → пустой `MAIL_SMTP_HOSTS`);
   - очищает локальный `ADMIN_PASSWORD=admin123`; `MYSQL_*` не трогает (только примечание про `MYSQL_HOST=db`).
3. **Патчит `core/config/<MODX_CONFIG_KEY>.inc.php`:** `$http_host` в CLI-ветке и fallback веб-ветки; опционально доступы к БД по `--db-*`; перед записью `php -l`; `$table_prefix` и пути не меняются; backup + `600`.
4. **`.htaccess`:** если файла нет — копирует `ht.access`; делает backup `.htaccess`/`ht.access` и запускает `patch-htaccess.php` (блок `starter:seo-redirects`: HTTPS/www-редиректы, security headers, `Options -Indexes` по обновлённому `.env`).
5. **Очистка — только с `--clean`** (показывает список и спрашивает подтверждение; неинтерактивно нужен `--yes`):
   - очищает `core/cache/`, `core/xpdo/cache/`, `assets/components/phpthumbof/cache/`, `assets/cache_image/` (каталоги остаются);
   - удаляет `.git`, `.gitignore`, `.gitattributes`, `.cursor`, `.idea`, `.vscode`, `.detached-from-starter`, `.cache`, `.docker`, `verstka/`, `setup/`, `node_modules/`, `assets/image-cache/`, `AGENTS.md`, `README.md`, `start-local.sh`, корневые `*.log`;
   - `dumps/*.sql` **не удаляет, а переносит** в `<backup-dir>/dumps/` (вне webroot, `chmod 600`), после чего удаляет `dumps/`;
   - в `modx-starter/` оставляет только `.env.example`, `.htaccess`, `tools/bootstrap/` (кроме `integration.example.php`), `lib.sh`, `deploy-prod.php`, `site-bootstrap.php`, `patch-htaccess.php`, `verify.php`, `verify.sh`, `verify-manifest.php`, `verify-php-lint.php`; `docs/`, `packages/`, `start-local.sh` и локальные инструменты удаляет.
6. **Запускает `site-bootstrap.php`** — пишет в БД прод-настройки: `app_env=prod`, `site_url`, `http_host`, почту (из `MAIL_SMTP_*` или сброс MailHog), Fenom (`pdotools_fenom_cache=1`, `save_on_errors=0`), настройки ресурсов/медиаисточников; в конце сбрасывает кэш.
7. **Пароль администратора — опционально:** `--admin-password` (без значения — скрытый ввод) через MODX API меняет пароль пользователя `admin`.
8. **Права:** `chmod` на записываемые каталоги (`0775`/`0664`) и `0600` на `.env`/конфиг; `chown -R` — только по `--web-user` при запуске от root.
9. **`verify.php`** (отключается `--skip-verify`) — сверяет настройки (включая `site_url`, `http_host`, почту; пароль маскируется), контент-типы, ресурсы, TV и т.д.; печатает напоминания (HTTP-проверка, бэкапы, чек-лист).

**Бэкапы:** по умолчанию `<родитель проекта>/<папка>-backup-<YYYYMMDD-HHMMSS>/` вне webroot; можно `--backup-dir=DIR`. Туда сохраняются `.env`, конфиг MODX, `.htaccess`, `ht.access`, перенесённые дампы. Если файл не менялся — не перезаписывается.

**Флаги** (`--help` печатает полный список): `--domain=HOST` (обязателен или интерактивный вопрос; для IDN/кириллицы — только Punycode `xn--...`), `--canonical-host=HOST` (тоже Punycode для IDN), `--site-url=URL`, `--no-force-https`, `--smtp-host/PORT/USER/PASS/SECURE/AUTH/AUTOTLS`, `--emailsender=EMAIL`, `--no-smtp`, `--db-host/NAME/USER/PASS` (пароль можно ввести скрыто: `--db-pass`), `--admin-password`, `--clean`, `--yes`, `--backup-dir=DIR`, `--web-user=USER` / `--web-group=GROUP`, `--skip-verify`, `--dry-run`.

## 6. Безопасность и эксплуатация

- **Сменить пароль администратора** (локальные `admin` / `admin123` из дампа на прод не переносить как рабочие; можно `--admin-password` у `deploy-prod.php`). При возможности ограничить доступ в менеджер по IP/VPN или Basic Auth на уровне веб-сервера.
- `.env`, `core/config/<key>.inc.php`, `dumps/*.sql` — не оставлять в публичном доступе: права `600`/`640`, дампы держать вне webroot; `dumps/` на проде не должна быть доступна по HTTP (в `.htaccess` запрета на `/dumps/` нет — используйте `--clean` или удалите вручную).
- Проверить `APP_ENV=prod`, `FORCE_HTTPS=1`, `CANONICAL_HOST`, включённые security headers.
- Убедиться, что `assets/resourcefiles/.htaccess`, `core/.htaccess`, `assets/static/.htaccess` на месте (запрет доступа/исполнения PHP), а `assets/components/phpthumbof/cache` доступен только как статика.
- Удалить/убрать backup-каталог с сервера после проверки — он вне webroot, но содержит `.env`, конфиг и дампы.
- Регулярные резервные копии: дамп БД (`mysqldump`) + `assets/resourcefiles/` + `.env` + `core/config/<key>.inc.php`.
- Обновления контента через менеджер сохраняются в `assets/resourcefiles/` и БД прода; при ручном переносе архивом они не уезжают обратно автоматически — настройте отдельный бэкап/синхронизацию.
- pThumb-кэш (`assets/components/phpthumbof/cache/`) можно не переносить: он пересоберётся; при `phpthumbof.check_mod_time=1` превью обновляются при замене файла.

## 7. Откат

1. До выкладки сохраните на сервере: свежий дамп прод-БД (`mysqldump`), `.env`, `core/config/<key>.inc.php`, `.htaccess`/`ht.access`, архив текущих файлов. Дополнительно `deploy-prod.php` сохраняет `.env`, конфиг и `.htaccess` в `<backup-dir>`.
2. При проблеме после релиза:
   - вернуть файлы из сохранённого архива (или только изменившиеся `.env`, конфиг, `.htaccess` из `<backup-dir>`);
   - импортировать сохранённый дамп прод-БД;
   - очистить `core/cache/` и выполнить `php modx-starter/tools/site-bootstrap.php` (если менялись `.env`/конфиг);
   - прогнать `VERIFY_SKIP_GIT=1 ./modx-starter/tools/verify.sh`.
3. `git checkout`/`git revert` не применяются — на проде нет Git-репозитория (если вы сознательно не храните `.git` на сервере).

## 8. Чек-лист после деплоя

- [ ] Заполнить реальные ссылки соцсетей в служебном ресурсе **«Настройки сайта»** (`site-settings`, группа «Соцсети»); заглушки с `#` заменить на профили.
- [ ] Заменить юридическую заглушку (`contact_legal` и при необходимости текст политики конфиденциальности) на реальные реквизиты.
- [ ] Проверить `form_email_to` (можно несколько адресов через запятую) и `form_email_from` — на проде это должен быть ящик на домене сайта (например, `info@example.ru`), а не localhost-дефолт.
- [ ] Если в проекте есть `build-og-images.php` и менялись обложки новостей/проектов — пересобрать OG-картинки локально (`--with-og` у `prepare-deploy.sh`) и проверить, что `assets/images/og/` попал в архив.
- [ ] Убедиться, что `favicon.ico`, `favicon-32x32.png`, `apple-touch-icon.png`, `og-default.jpg` (если используются) есть на проде.
- [ ] Проверить, что `assets/components/` (extras-ассеты, например fetchit) попал в архив и доступен на проде.
- [ ] После переноса проверить отправку формы через реальный SMTP (письмо должно прийти на `form_email_to`).
- [ ] Сменить пароль `admin` (или передать `--admin-password` в `deploy-prod.php`), проверить, что закрыты `/core/`, `/assets/static/`, `/modx-starter/`, `/dumps/`, а `robots.txt`/`sitemap.xml` содержат прод-домен.
- [ ] Убрать backup-каталог с сервера после проверки (в нём секреты).
