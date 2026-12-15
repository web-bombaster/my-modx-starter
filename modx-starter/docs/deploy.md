# Перенос на прод (деплой)

Стартер разворачивает MODX в репозитории проекта: ядро и публичные файлы лежат в Git, а конфиг с доступами к БД, `.env` и `.htaccess` создаются на сервере вручную. Ниже — полный порядок переноса с локального стенда на прод.

## 1. Что переносится из Git, а что настраивается вручную

| Объект | В Git | На проде |
|--------|-------|----------|
| `core/` (включая `core/components/`), каталоги manager/connectors, `index.php`, `config.core.php`, `ht.access` | да | из Git |
| `assets/css`, `assets/js`, `assets/fonts`, `assets/images`, `assets/vendor`, `assets/static/elements/`, `assets/resourcefiles/` | да | из Git (загрузки — часть контента) |
| `modx-starter/` (`tools/`, `docs/`, `packages/`) | да | из Git |
| `core/config/<MODX_CONFIG_KEY>.inc.php` | **нет** (в `.gitignore`) | создать/скопировать шаблон и прописать прод-БД и `$http_host` |
| `.env` | **нет** | создать на сервере из `.env.example`, выставить `APP_ENV=prod`, `FORCE_HTTPS=1`, `CANONICAL_HOST=...` |
| `.htaccess` | **нет** | скопировать `ht.access` → `.htaccess` и применить `patch-htaccess.php` |
| `assets/components/*` | **нет** (игнорируется) | синхронизировать с локального стенда (rsync/scp) или установить extras на проде; проверить `/assets/components/fetchit/js/fetchit.js` и др. |
| `core/cache/`, `dumps/`, `.docker/`, `setup/`, `.modx-version` | нет | локальные/генерируемые, на прод не переносятся |
| `assets/images/og/`, `og-default.jpg`, favicon | да (в проекте) | из Git; при смене обложек пересобрать `build-og-images.php` |

`assets/components` не коммитится намеренно (runtime extras), но фронтенд и менеджер без него работать не будут — это отдельный шаг деплоя.

## 2. Требования к серверу

- PHP 8.2 с расширениями: `pdo_mysql`, `mbstring`, `intl` (нужен для punycode/кириллических доменов в email), `gd` с WebP **или** `imagick` с WebP, `curl`, `openssl`, `fileinfo`, `xml`.
- MySQL 8.0 (кодировка `utf8mb4`).
- Apache с `mod_rewrite`; `mod_headers` желателен (без него security headers для статики не отдаются, но динамические страницы получают их от плагина `site_security_headers`).
- Права на запись: `core/cache/`, `assets/resourcefiles/`, `assets/components/phpthumbof/cache/` (создать/разрешить запись), при необходимости `assets/image-cache/` и `dumps/`.
- PHP-лимиты под `upload_maxsize` (25 МБ): `upload_max_filesize >= 25M`, `post_max_size >= 25M`; разумные `memory_limit`, `max_execution_time`.
- HTTPS-сертификат и DNS домена; для `mail`/SMTP — доступ к почтовому серверу.
- Желательно наличие `ru_RU.UTF-8` (если нет — bootstrap сам подставит `C.utf8`, чтобы не было предупреждений; русские даты форматируются сниппетом `site_date`).

## 3. Перед выкладкой (локально)

1. Убедиться, что рабочее дерево чистое и нужные изменения отправлены:
   ```bash
   git status
   git push
   ```
2. Если менялись шаблоны/чанки/сниппеты или настройки:
   ```bash
   ./modx-starter/tools/sync-static.sh import
   ./modx-starter/tools/site-bootstrap.php
   ```
   На локальном Docker: `dl exec "php modx-starter/tools/site-bootstrap.php"`.
3. Если менялись обложки новостей/проектов — пересобрать OG-картинки (если используется скрипт проекта):
   ```bash
   dl exec "php modx-starter/tools/build-og-images.php"
   ```
4. Сделать дамп БД и убедиться, что он не пустой:
   ```bash
   ./modx-starter/tools/db-dump.sh
   # dumps/modx-YYYYMMDD-HHMMSS.sql
   ```
5. Проверить, что секреты не попали в Git:
   ```bash
   git ls-files .env core/config dumps
   ```
   Список должен быть пустым.
6. Заполнить контент-заглушки: реальные ссылки соцсетей, юридические данные, контакты, получатели и отправитель заявок. Убедиться, что `form_email_from` — существующий ящик на домене сайта (для доставляемости нужны SPF/DKIM у почтового провайдера), а не `info@localhost`.
7. Локально прогнать `./modx-starter/tools/verify.sh` — должен быть `PASSED`.

## 4. Развёртывание на сервере

### 4.1. Код

```bash
cd /var/www/example.com   # корень сайта
git clone <repo-url> .     # или git pull для обновления
```
- каталоги менеджера и коннекторов уже переименованы (`MODX_MANAGER_DIR`, `MODX_CONNECTORS_DIR` из `.env`) — не создавать `manager/`/`connectors/` заново;
- скопировать `ht.access` → `.htaccess`;
- перенести/синхронизировать `assets/components/` с локального стенда (в нём JS/CSS extras: FetchIt, MIGX, pThumb и др.) или установить extras на проде;
- выставить владельца/права (веб-сервер должен писать в `core/cache/`, `assets/resourcefiles/`, `assets/components/phpthumbof/cache/`).

### 4.2. `.env` для инструментов и прода

`.env` рантаймом MODX не читается, он нужен CLI-инструментам (`verify.sh`, `patch-htaccess.php`, `site-bootstrap.php`). Создать на сервере (не коммитить, `chmod 600`), взяв за основу `.env.example`:

```dotenv
APP_ENV=prod
FORCE_HTTPS=1
CANONICAL_HOST=example.com
HTTP_HOST=example.com
SITE_NAME="Название сайта"

# те же имена, что и локально
MODX_MANAGER_DIR=...
MODX_CONNECTORS_DIR=...
MODX_CONFIG_KEY=...
MODX_TABLE_PREFIX=...
RESOURCE_MEDIA_SOURCE_NAME=ResourceMediaPath
RESOURCE_MEDIA_ROOT=assets/resourcefiles/
RESOURCE_MEDIA_PATH=assets/resourcefiles/{id}/
RESOURCE_MEDIA_FALLBACK=assets/resourcefiles/_no-docid/
```

Прочие локальные переменные (`MYSQL_*`, `ADMIN_PASSWORD`) на прод не переносить как боевые; `ADMIN_PASSWORD` используется только при локальной установке.

### 4.3. Конфиг MODX `core/config/<MODX_CONFIG_KEY>.inc.php`

Файл в Git не хранится. Взять локальный как шаблон и поправить только подключение к БД и хост (пути в нём переносимые — `__DIR__`/`dirname`, их не менять):

```php
$database_type = 'mysql';
$database_server = 'localhost';          // или хост БД хостинга
$database_connection_charset = 'utf8mb4';
$table_prefix = 'A7f2kq_';               // должен совпадать с дампом!
$dbase = 'prod_db_name';
$database_user = 'prod_db_user';
$database_password = 'СЛОЖНЫЙ_ПАРОЛЬ';
$database_dsn = 'mysql:host=localhost;dbname=prod_db_name;charset=utf8mb4';
// $site_id, $site_sessionname, $uuid — оставить/сгенерировать уникальные; $https_port = '443';
// в CLI-ветке $http_host = 'example.com'; для web он берётся из HTTP_HOST запроса
```

Проверить, что `MODX_CONFIG_KEY` в `config.core.php`, `<manager>/config.core.php`, `<connectors>/config.core.php` совпадает с именем файла. Файл закрыть правами `600`/`640`.

### 4.4. База данных и импорт дампа

Создать БД и пользователя (кодировка `utf8mb4`), затем импортировать дамп:

```bash
mysql -u prod_db_user -p -e "CREATE DATABASE prod_db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u prod_db_user -p prod_db_name < dumps/modx-YYYYMMDD-HHMMSS.sql
```

Если на проде используется Deploy Local/Docker:
```bash
./modx-starter/tools/db-restore.sh --force /путь/к/dumps/modx-YYYYMMDD-HHMMSS.sql
```

После импорта:
- проверить `site_url` и `http_host` в системе (в этом стартере URL формируется из запроса и `$http_host` в конфиге; при необходимости обновить System Settings и очистить кэш);
- проверить, что префикс таблиц в дампе совпадает с `$table_prefix` в конфиге;
- проверить, что в `core/config` нет локальных `mysql_starter`-доступов.

### 4.5. Bootstrap, static elements и `.htaccess`

Из корня проекта на сервере (PHP CLI должен видеть проект):

```bash
php modx-starter/tools/modx-sync-static-elements.php --no-delete --clear-cache
php modx-starter/tools/site-bootstrap.php
php modx-starter/tools/patch-htaccess.php
```

- `site-bootstrap.php` применит настройки из прод-`.env`: `APP_ENV=prod`, `locale`, настройки SeoSuite/SiteAssets, ресурс `site-settings`; **`--force` не использовать без необходимости** (он перезапишет контентные TV-значения значениями из `integration.php`).
- `patch-htaccess.php` сгенерирует HTTPS/www-редиректы и security headers в `.htaccess`/`ht.access` по `APP_ENV`, `FORCE_HTTPS`, `CANONICAL_HOST`.
- После bootstrap очищается кэш; дополнительно можно очистить `core/cache/` вручную, если менялись шаблоны/настройки.

### 4.6. Почта на проде

Локальные SMTP-настройки (MailHog `mail:1025`) применяются только при `APP_ENV=local`. На проде настроить в MODX System Settings (или через bootstrap-настройки проекта) реальный почтовый транспорт:

- `mail_use_smtp = 1` (или локальный `sendmail`, если он настроен на хостинге),
- `mail_smtp_hosts`, `mail_smtp_port`, `mail_smtp_auth`, `mail_smtp_user`, `mail_smtp_pass`, `mail_smtp_secure`,
- `emailsender` — служебный адрес сайта.

Проверить отправку тестовой заявки: письмо должно прийти на `form_email_to` (при нескольких адресах — первый `To`, остальные `CC`), а отправитель — `form_email_from` (из настроек сайта, группа «Настройки — Формы»).

### 4.7. Проверка после деплоя

```bash
./modx-starter/tools/verify.sh
# при необходимости явно задать протокол/URL:
VERIFY_SCHEME=https ./modx-starter/tools/verify.sh
# или для проверки до выпуска сертификата:
VERIFY_URL=http://example.com ./modx-starter/tools/verify.sh
```

`verify.sh` проверяет PHP/JS-синтаксис, manifest, настройки, БД, статические элементы, HTTP-ответы, редиректы, закрытие `/core/`, `/assets/static/`, `/modx-starter/`, `RESOURCE_MEDIA_ROOT`. Дополнительно вручную:

- сайт и менеджер открываются по HTTPS, `<manager>/` — 200, `/manager/` и `/connectors/` — 404;
- `robots.txt` и `sitemap.xml` содержат прод-домен;
- формы отправляются, письма приходят, ошибки валидации на русском;
- картинки и превью pThumb отдаются, OG-картинки доступны по абсолютным URL;
- favicon загружается; соцсети ведут на реальные профили;
- `core/cache/logs/error.log` (или `core/cache/config-*/logs/error.log`) не пополняется новыми ошибками.

## 5. Безопасность и эксплуатация

- **Сменить пароль администратора** (локальные `admin` / `admin123` на прод не переносить как рабочие). При возможности ограничить доступ в менеджер по IP/VPN или Basic Auth на уровне веб-сервера.
- `.env`, `core/config/<key>.inc.php`, `dumps/*.sql` — не в Git, права `600`/`640`; `dumps/` не должна быть доступна по HTTP (держать вне webroot или закрыть в `.htaccess`).
- Проверить `APP_ENV=prod`, `FORCE_HTTPS=1`, `CANONICAL_HOST`; включённые security headers.
- Убедиться, что `assets/resourcefiles/.htaccess` на месте (запрет исполнения PHP в загрузках), а `assets/components/phpthumbof/cache` доступен только как статика.
- Регулярные резервные копии: дамп БД (`mysqldump`) + `assets/resourcefiles/` + `.env` + `core/config/<key>.inc.php`.
- Обновления контента через менеджер сохраняются в `assets/resourcefiles/`; если они не коммитятся из прода — настроить их синхронизацию/бэкап отдельно.
- pThumb-кэш (`assets/components/phpthumbof/cache/`) можно не переносить: он пересоберётся; при `phpthumbof.check_mod_time=1` превью обновляются при замене файла.

## 6. Откат

1. До выкладки сохранить резервную копию прод-БД и файлов `.env`/`core/config/<key>.inc.php`.
2. При проблеме после релиза:
   ```bash
   git checkout <предыдущий-коммит>   # или git revert нужного коммита
   ```
   восстановить дамп БД, сделанный до релиза, вернуть `.env`/конфиг при необходимости;
3. Очистить `core/cache/` и выполнить `php modx-starter/tools/site-bootstrap.php` (или очистку кэша в менеджере), затем `verify.sh`.

## 7. Чек-лист для текущего проекта «Русские медведи»

- [ ] Заполнить реальные ссылки соцсетей в служебном ресурсе **«Настройки сайта»** (`site-settings`, группа «Соцсети»); сейчас в MIGX-строках стоят `#`.
- [ ] Заменить юридическую заглушку (`contact_legal` и при необходимости текст политики конфиденциальности) на реальные реквизиты.
- [ ] Проверить `form_email_to` (можно несколько адресов через запятую) и `form_email_from` — на проде это должен быть ящик на домене сайта (например, `info@example.ru`), а не localhost-дефолт.
- [ ] Локально выполнить `dl exec "php modx-starter/tools/build-og-images.php"` при изменении обложек новостей/проектов; проверить, что `assets/images/og/` попал в Git.
- [ ] Убедиться, что `assets/images/favicon.ico`, `favicon-32x32.png`, `apple-touch-icon.png`, `og-default.jpg` есть на проде.
- [ ] Проверить `assets/components/fetchit/js/fetchit.js` и другие extras-ассеты на проде (в Git их нет).
- [ ] После переноса проверить отправку формы через реальный SMTP (поле «Время отправки» должно показывать дату в МСК, телефон — в формате `+7 (XXX) XXX-XX-XX`).
- [ ] Сменить пароль `admin`, проверить, что закрыты `/core/`, `/assets/static/`, `/modx-starter/`, `robots.txt`/`sitemap.xml` содержат прод-домен.
