# Troubleshooting

- **`dl`/Docker не запускается** — запустить `./modx-starter/tools/doctor.sh`; проверить `dl --version`, Docker Desktop, права. Если `dl` не видит `/var/run/docker.sock` (Docker Desktop), выполнить `export DOCKER_HOST=unix://$HOME/.docker/desktop/docker.sock`.
- **Docker Desktop не монтирует проект** — проект должен лежать под `$HOME` (например, `/tmp` не входит в общие пути).
- **После `dl recreate` MySQL не стартует (`chown ... mysql.sock`)** — остановить контейнеры и удалить `.docker/volume/db/mysql.sock`, затем снова `dl up`.
- **HTTPS-редирект зацикливается за прокси** — прокси должен передавать `X-Forwarded-Proto: https`; `patch-htaccess.php` учитывает этот заголовок, иначе Apache видит HTTP и снова редиректит.
- **Нет `core/config/<key>.inc.php`** — установщик не завершился; посмотреть `modx-starter/tools/first-run.sh`, `core/cache/logs/error.log`.
- **manager 404** — неверные `MODX_MANAGER_DIR`/`context_mgr_path`; проверить `config.core.php`.
- **Fenom выводит `{include}` сырым текстом** — не загрузился pdoTools/кэш; очистить `core/cache/`.
- **Нет доступа к загрузке файлов** — сохранить ресурс, проверить `resource_media_*`, `site_resource_media_path`, права `RESOURCE_MEDIA_ROOT`.
- **Загрузка в fallback** — `docid` не определён; сохранить ресурс; проверить `OnFileManagerBeforeUpload`.
- **Плагин не появился после sync** — расширить sync на plugins/events или создать плагин через bootstrap.
- **`post-install` не находит `Home`** — статик-элементы не импортированы; выполнить sync до post-install.
- **URL без слеша** — проверить `isfolder=1` у HTML-ресурса (иначе `container_suffix` не применяется), `container_suffix`, `friendly_urls_strict`, правила `.htaccess`/vhost. Адреса с `.html` штатно отдают 404.
- **В URL дублируется алиас родителя** (`/uslugi/uslugi/...`) — в шаблоне pdoResources используется относительный `{$uri}`; заменить на `{$id | url}`. В хлебных крошках — `makeUrl($id, '', '', 'full')`.
- **sitemap отдаёт `text/xml`** — проверить content type XML (`application/xml`); sitemap строится `SeoSuiteSitemap`.
- **Логи MODX** — `core/cache/logs/error.log`.
- **Нужен чистый стенд** — `./modx-starter/tools/status.sh` покажет состояние, `./modx-starter/tools/reset.sh --dry-run` — план сброса; `./modx-starter/tools/reset.sh --yes` сносит локальную БД/volume и переустанавливает проект.
