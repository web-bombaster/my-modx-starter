# Системные настройки

Источник правды — `modx-starter/docs/decisions/tz.md` §7.1–§7.5. Реализация — `modx-starter/tools/bootstrap/settings.php` и `fenom.php`.

## Группы

- **URL/ЧПУ:** `friendly_urls`, `use_alias_path`, `friendly_urls_strict`, `request_method_strict`, `container_suffix=/`, HTML без `.html`.
- **Сайт/локаль:** `cultureKey=ru`, `locale=ru_RU.utf8`, `manager_date_format=d-m-Y`, `manager_week_start=1`, `which_editor=TinyMCE`, `which_element_editor=Ace`, `default_media_source=1`.
- **Загрузки:** `upload_maxsize=6291456`, `upload_translit=1`; `upload_files` не переопределяется — остаётся значение MODX по умолчанию (без `php`/`tpl`).
- **Manager:** `hidemenu_default`, `publish_default`, `resource_tree_node_tooltip=alias`, `tvs_below_content`, `welcome_screen=0`, фиды выключены, `log_deprecated=0`.
- **Fenom:** `pdotools_fenom_*`, `auto_escape=false`.

## Окружение: `APP_ENV` (`local` / `prod`)

`APP_ENV` — переменная стартера, а не MODX. Она задаётся **вручную** в `.env` (или скриптом `deploy-prod.php` на проде; локальные скрипты её не меняют). Если переменной нет — действует `local`; сравнение строгое, любое значение кроме `prod` ведёт себя как `local`. `.env` не читается рантаймом MODX — его используют только CLI-инструменты и bootstrap-скрипты.

| Что | `APP_ENV=local` | `APP_ENV=prod` |
| --- | --- | --- |
| `patch-htaccess.php` | только редиректы `/index.php`, `/index.html` → 301; блок прода закомментирован | HTTPS-редирект (`FORCE_HTTPS=1`) и редирект на `CANONICAL_HOST`, security headers (`nosniff`, `Referrer-Policy`, `SAMEORIGIN`, `HSTS`), `Options -Indexes` |
| `settings.php` | `site_url`/`http_host` из `SITE_URL`/`HTTP_HOST`; локальный SMTP MailHog (`mail:1025`, без авторизации); `app_env=local` | `site_url`/`http_host` из `SITE_URL`/`HTTP_HOST`; почта из `MAIL_SMTP_*` (если `MAIL_SMTP_HOSTS` не задан — `mail_use_smtp=0` и MailHog-настройки из дампа сбрасываются); `app_env=prod` |
| `fenom.php` | кэш Fenom выключен (`pdotools_fenom_cache=0`), `pdotools_fenom_save_on_errors=1` | кэш Fenom включён (`pdotools_fenom_cache=1`), `pdotools_fenom_save_on_errors=0` |
| `verify.sh` | — | предупреждение, если остался `ADMIN_PASSWORD=admin123` |
| `status.sh` | печатает текущее значение | печатает текущее значение |

### `site_url` и `http_host`

Это настройки в БД (System Settings), а не в `core/config`. `settings.php` пишет их при каждом bootstrap:

- `http_host` — из `HTTP_HOST` (схема и слеш отбрасываются, порт сохраняется);
- `site_url` — из `SITE_URL`, если задан; иначе `https://<HTTP_HOST>/` для `prod` и `http://<HTTP_HOST>/` для `local`;
- если и `HTTP_HOST`, и `SITE_URL` пустые (дефолтный `.env.example`), ключи не добавляются и установщик сам выставляет их локально.

При переносе локального дампа на прод `site-bootstrap.php` перезаписывает локальные значения (например, `<проект>.localhost`) значениями из прод-`.env`, а `verify.php` сверяет их как обычные настройки. Для нестандартной схемы/порта задайте `SITE_URL` явно.

### Прод-почта

При `APP_ENV=prod`:

- если в `.env` задан `MAIL_SMTP_HOSTS`, применяются `mail_use_smtp` (`MAIL_USE_SMTP`, по умолчанию `1`), `mail_smtp_hosts`, `mail_smtp_port` (`MAIL_SMTP_PORT`, по умолчанию `587`), `mail_smtp_auth` (`MAIL_SMTP_AUTH`, по умолчанию `1` при заданном пользователе), `mail_smtp_user`, `mail_smtp_pass`, `mail_smtp_secure`, `mail_smtp_autotls`; `EMAILSENDER` → `emailsender`, если задан;
- если `MAIL_SMTP_HOSTS` не задан — `mail_use_smtp=0`, пустой SMTP-хост и порт `25`: это сбрасывает MailHog-настройки (`mail:1025`), которые могли приехать из локального дампа. Такой `prod` без почты `verify.php` пропустит, но формы не будут отправляться — задайте `MAIL_SMTP_*` в `.env` и перезапустите `site-bootstrap.php` или настройте почту в System Settings.

Пароль (`mail_smtp_pass`) маскируется в выводе `verify.php` и `site-bootstrap.php --dry-run`. Не коммитить `.env`.

Как выбрать режим:

- **Локально** — оставить `APP_ENV=local` (значение по умолчанию в `.env.example`).
- **На сервере** — запустить `php modx-starter/tools/deploy-prod.php --domain=<домен>` (подробно — `modx-starter/docs/deploy.md` §5; для кириллического домена/IDN — только Punycode `xn--...`): скрипт сам выставит `APP_ENV=prod`, `FORCE_HTTPS=1`, `CANONICAL_HOST`, `HTTP_HOST`, `SITE_URL`, `MAIL_*`, поправит конфиг/`.htaccess` и перезапустит bootstrap. Вручную: создать `.env` из `.env.example` (`chmod 600`), выставить значения и перезапустить `site-bootstrap.php` и `patch-htaccess.php`.
- **После смены** значения перезапустить инструменты, читающие `.env`: `site-bootstrap.php` (настройки MODX/Fenom/SMTP/URL) и `patch-htaccess.php` (редиректы и заголовки), затем `verify.sh`.

## Файлы ресурса

`resource_media_source_name`, `resource_media_root`, `resource_media_path`, `resource_media_fallback` — runtime-настройки источника файлов. `.env` только заполняет их при bootstrap; см. `modx-starter/docs/media-sources.md`.

## Проверка

`modx-starter/tools/verify.php` сверяет значения с ожидаемыми; `modx-starter/tools/verify.sh` проверяет окружение и HTTP.
