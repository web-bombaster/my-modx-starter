#!/usr/bin/env bash
# Подготовка ручного деплоя (перенос архивом): локальные шаги перед выкладкой.
# Синхронизирует static elements, применяет bootstrap, при необходимости
# пересобирает OG-картинки, проверяет стенд verify.sh, делает дамп БД и
# собирает transfer-пакет (архив сайта + дамп + контрольные суммы) вне webroot.
#
# Использование: ./modx-starter/tools/prepare-deploy.sh [опции]
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"

DRY_RUN=0
ASSUME_YES=0
WITH_OG=0
SKIP_SYNC=0
SKIP_BOOTSTRAP=0
SKIP_VERIFY=0
NO_PACKAGE=0
ALLOW_PLACEHOLDERS=0
OUT_DIR=""

usage() {
    cat <<'EOF'
Использование:
  ./modx-starter/tools/prepare-deploy.sh [опции]

Подготовка локального стенда и сборка пакета для ручного переноса на сервер
(см. modx-starter/docs/deploy.md §2).

Шаги:
  1. проверка .env (APP_ENV=local), конфига MODX и запущенных контейнеров;
  2. проверка контентных заглушек в БД (соцсети, реквизиты, e-mail);
  3. sync-static.sh import (если не --skip-sync);
  4. site-bootstrap.php (если не --skip-bootstrap);
  5. build-og-images.php (только с --with-og, если скрипт есть в проекте);
  6. verify.sh (если не --skip-verify);
  7. db-dump.sh — свежий дамп (при сборке пакета сразу в db/ пакета; с --no-package — в dumps/);
  8. пакет вне корня проекта: site.tar.gz (только прод-файлы), db/<дамп>,
     SHA256SUMS, README.txt (если не --no-package).

Опции:
  --dry-run              Показать план и предупреждения, ничего не запускать
  --yes, -y              Не задавать подтверждений (включая предупреждение о заглушках)
  --with-og              Пересобрать OG-картинки (build-og-images.php, если скрипт есть в проекте)
  --skip-sync            Не запускать sync-static.sh import
  --skip-bootstrap       Не запускать site-bootstrap.php
  --skip-verify          Не запускать verify.sh
  --no-package           Не собирать архив/пакет (только подготовка и дамп в dumps/)
  --allow-placeholders   Продолжить, даже если найдены контентные заглушки
  --out-dir=DIR          Каталог пакета (по умолчанию ../<проект>-deploy-<дата>)
  -h, --help             Показать эту справку
EOF
}

log()  { printf '[prepare-deploy] %s\n' "$*"; }
warn() { printf '[prepare-deploy] ВНИМАНИЕ: %s\n' "$*" >&2; }
die()  { printf '[prepare-deploy] ОШИБКА: %s\n' "$*" >&2; exit 1; }

for arg in "$@"; do
    case "$arg" in
        --dry-run) DRY_RUN=1 ;;
        --yes|-y) ASSUME_YES=1 ;;
        --with-og) WITH_OG=1 ;;
        --skip-sync) SKIP_SYNC=1 ;;
        --skip-bootstrap) SKIP_BOOTSTRAP=1 ;;
        --skip-verify) SKIP_VERIFY=1 ;;
        --no-package) NO_PACKAGE=1 ;;
        --allow-placeholders) ALLOW_PLACEHOLDERS=1 ;;
        --out-dir=*) OUT_DIR="${arg#*=}" ;;
        --out-dir) die "используйте --out-dir=DIR" ;;
        -h|--help) usage; exit 0 ;;
        *) die "неизвестный аргумент: ${arg} (см. --help)" ;;
    esac
done

# Стартер может лежать как в modx-starter/, так и корнем проекта
STARTER_TOOLS="$(cd "$SCRIPT_DIR" && pwd)"
MODX_CONFIG_KEY="${MODX_CONFIG_KEY:-config}"

if [ "$WITH_OG" = "1" ] && [ ! -f "$STARTER_TOOLS/build-og-images.php" ]; then
    die "скрипт build-og-images.php отсутствует в проекте; опция --with-og не применима"
fi

# ---------- Проверки перед запуском ----------

[ -f .env ] || die ".env не найден; сначала запустите ./start-local.sh"
starter_load_env || die "не удалось прочитать .env"

if [ "${APP_ENV:-local}" = "prod" ]; then
    die "в локальном .env указан APP_ENV=prod; локальный стенд должен оставаться APP_ENV=local"
fi

MODX_CONFIG_KEY="${MODX_CONFIG_KEY:-config}"
CONFIG_FILE="core/config/${MODX_CONFIG_KEY}.inc.php"
[ -f "$CONFIG_FILE" ] || die "MODX не установлен (нет ${CONFIG_FILE}); запустите ./start-local.sh"

require_cmd() {
    command -v "$1" >/dev/null 2>&1 || die "команда '$1' не найдена в PATH"
}

require_cmd docker
require_cmd dl
require_cmd bash
if [ "$NO_PACKAGE" != "1" ]; then
    require_cmd tar
fi

# Калибровка Docker Desktop (как в остальных инструментах стартера)
starter_ensure_docker_host || true

CONTAINERS_OK=0
check_containers() {
    local services
    if ! docker info >/dev/null 2>&1; then
        return 1
    fi
    services="$(docker ps \
        --filter "label=com.docker.compose.project.working_dir=${ROOT}" \
        --format '{{.Label "com.docker.compose.service"}}' 2>/dev/null || true)"
    if printf '%s\n' "$services" | grep -qx 'php' \
        && printf '%s\n' "$services" | grep -qx 'db'; then
        CONTAINERS_OK=1
        return 0
    fi
    return 1
}

if check_containers; then
    :
elif [ "$DRY_RUN" = "1" ]; then
    warn "контейнеры php/db проекта не запущены (в dry-run это не блокирует план)"
else
    die "контейнеры php/db проекта не запущены; выполните ./start-local.sh"
fi

# Предупреждение о незакоммиченных изменениях (не блокирует: деплой архивом)
if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
    changes="$(git status --porcelain 2>/dev/null | wc -l | tr -d ' ')"
    if [ "${changes:-0}" -gt 0 ]; then
        warn "в Git есть незакоммиченные изменения (${changes}); в архив попадут текущие файлы"
    fi
fi

# Префикс таблиц: из .env, иначе из конфига MODX
if [ -z "${MODX_TABLE_PREFIX:-}" ]; then
    MODX_TABLE_PREFIX="$(grep -m1 -oE '\$table_prefix[[:space:]]*=[[:space:]]*'"'"'[^'"'"']*'"'"'' "$CONFIG_FILE" 2>/dev/null \
        | sed -E "s/.*'([^']*)'/\\1/" || true)"
fi

# ---------- Проверка контентных заглушек ----------

PLACEHOLDER_WARNINGS=()

add_placeholder_warning() {
    PLACEHOLDER_WARNINGS+=("$1")
}

db_query() {
    local sql="$1"
    local container
    container="$(starter_db_container)"
    [ -n "$container" ] || return 1
    docker exec "$container" sh -c \
        'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -h 127.0.0.1 -N -B -u"$MYSQL_USER" "$MYSQL_DATABASE" -e "$1"' \
        sh "$sql" 2>&1
}

check_placeholders() {
    if [ "$CONTAINERS_OK" != "1" ]; then
        warn "проверка заглушек пропущена: контейнеры не запущены"
        return 0
    fi
    if ! [[ "${MODX_TABLE_PREFIX:-}" =~ ^[A-Za-z0-9_]+$ ]]; then
        warn "проверка заглушек пропущена: не удалось определить MODX_TABLE_PREFIX"
        return 0
    fi

    local out
    out="$(db_query "SELECT tv.name, REPLACE(REPLACE(tvv.value, CHAR(10), ' '), CHAR(9), ' ') FROM ${MODX_TABLE_PREFIX}site_tmplvar_contentvalues tvv JOIN ${MODX_TABLE_PREFIX}site_tmplvars tv ON tv.id = tvv.tmplvarid JOIN ${MODX_TABLE_PREFIX}site_content c ON c.id = tvv.contentid WHERE c.alias = 'site-settings' AND tv.name IN ('socials','contact_legal','contact_email','form_email_from','form_email_to')")" || {
        warn "проверка заглушек пропущена: не удалось выполнить SQL-запрос к БД"
        return 0
    }

    local name value found_rows=0
    while IFS=$'\t' read -r name value; do
        [ -n "${name:-}" ] || continue
        found_rows=$((found_rows + 1))
        case "$name" in
            socials)
                if printf '%s' "$value" | grep -qE '"url"[[:space:]]*:[[:space:]]*"#"'; then
                    add_placeholder_warning "соцсети: остались ссылки-заглушки '#' (TV socials)"
                fi
                ;;
            contact_legal)
                if printf '%s' "$value" | grep -qiE 'будут добавлены|юридические данные'; then
                    add_placeholder_warning "юридические реквизиты не заполнены (TV contact_legal)"
                fi
                ;;
            contact_email|form_email_from|form_email_to)
                if [ -z "$value" ] || printf '%s' "$value" | grep -qiE 'localhost|@example\.|example\.com|example\.ru'; then
                    add_placeholder_warning "${name}: пусто или похоже на заглушку (${value:-пусто})"
                fi
                ;;
        esac
    done <<< "$out"

    if [ "$found_rows" -eq 0 ]; then
        warn "в ресурсе site-settings не найдены проверяемые TV (заглушки не проверены)"
        return 0
    fi

    local settings_out
    settings_out="$(db_query "SELECT \`key\`, value FROM ${MODX_TABLE_PREFIX}system_settings WHERE \`key\` = 'emailsender'")" || settings_out=""
    if [ -n "$settings_out" ]; then
        while IFS=$'\t' read -r name value; do
            [ "$name" = "emailsender" ] || continue
            if [ -z "$value" ] || printf '%s' "$value" | grep -qiE 'localhost|@example\.|example\.com|example\.ru'; then
                add_placeholder_warning "emailsender: пусто или похоже на заглушку (${value:-пусто})"
            fi
        done <<< "$settings_out"
    fi
}

# ---------- Пакет и пути ----------

if [ -z "$OUT_DIR" ]; then
    OUT_DIR="$(dirname "$ROOT")/$(basename "$ROOT")-deploy-$(date +%Y%m%d-%H%M%S)"
else
    case "$OUT_DIR" in
        /*) ;;
        *) OUT_DIR="$ROOT/$OUT_DIR" ;;
    esac
fi
if command -v realpath >/dev/null 2>&1 && realpath -m / >/dev/null 2>&1; then
    OUT_DIR="$(realpath -m "$OUT_DIR")"
fi
case "$OUT_DIR" in
    "$ROOT"|"$ROOT/"*)
        die "каталог пакета должен быть вне корня проекта (иначе секреты/дамп попадут в webroot): $OUT_DIR"
        ;;
esac

# ---------- Подготовка: проверки и план ----------

log "корень проекта: $ROOT"
log "режим: APP_ENV=${APP_ENV:-local}, конфиг: $CONFIG_FILE"

# Описание шагов плана
PLAN_LINES=()
if [ "$SKIP_SYNC" != "1" ]; then
    PLAN_LINES+=("sync-static.sh import")
fi
if [ "$SKIP_BOOTSTRAP" != "1" ]; then
    PLAN_LINES+=("dl exec \"php ${STARTER_REL}/tools/site-bootstrap.php\"")
fi
if [ "$WITH_OG" = "1" ]; then
    PLAN_LINES+=("dl exec \"php ${STARTER_REL}/tools/build-og-images.php\"")
fi
if [ "$SKIP_VERIFY" != "1" ]; then
    PLAN_LINES+=("verify.sh")
fi
if [ "$NO_PACKAGE" = "1" ]; then
    PLAN_LINES+=("db-dump.sh (в dumps/)")
else
    PLAN_LINES+=("db-dump.sh (в ${OUT_DIR}/db)")
fi
if [ "$NO_PACKAGE" != "1" ]; then
    PLAN_LINES+=("сборка пакета: $OUT_DIR (site.tar.gz, db/<дамп>, SHA256SUMS, README.txt)")
else
    PLAN_LINES+=("пакет не собирается (--no-package)")
fi

log "план:"
for line in "${PLAN_LINES[@]}"; do
    if [ "$DRY_RUN" = "1" ]; then
        printf '  [dry-run] %s\n' "$line"
    else
        printf '  - %s\n' "$line"
    fi
done

# Проверка заглушек
check_placeholders
if [ "${#PLACEHOLDER_WARNINGS[@]}" -gt 0 ]; then
    warn "найдены возможные контентные заглушки:"
    for w in "${PLACEHOLDER_WARNINGS[@]}"; do
        printf '  - %s\n' "$w" >&2
    done
fi

if [ "$DRY_RUN" = "1" ]; then
    log "dry-run завершён: файлы и БД не изменялись, пакет не создан"
    exit 0
fi

# Подтверждение запуска
if [ "$ASSUME_YES" != "1" ]; then
    if [ ! -t 0 ]; then
        die "в неинтерактивном режиме требуется --yes"
    fi
    printf 'Запустить подготовку деплоя? [y/N]: '
    answer=""
    read -r answer || true
    case "$answer" in
        y|Y|yes|YES|д|Д|да|ДА) ;;
        *) log "отменено пользователем"; exit 1 ;;
    esac
fi

# При найденных заглушках предупреждаем отдельно (если не --yes/--allow-placeholders)
if [ "${#PLACEHOLDER_WARNINGS[@]}" -gt 0 ] && [ "$ASSUME_YES" != "1" ] && [ "$ALLOW_PLACEHOLDERS" != "1" ]; then
    if [ ! -t 0 ]; then
        die "найдены заглушки; исправьте их или передайте --allow-placeholders/--yes"
    fi
    printf 'Найдены заглушки. Продолжить выкладку? [y/N]: '
    answer=""
    read -r answer || true
    case "$answer" in
        y|Y|yes|YES|д|Д|да|ДА) ;;
        *) log "остановлено: сначала исправьте заглушки"; exit 1 ;;
    esac
fi

# ---------- Шаги подготовки ----------

run_step() {
    local title="$1"
    shift
    log "$title"
    if ! "$@"; then
        die "шаг не выполнен: $title"
    fi
}

if [ "$SKIP_SYNC" != "1" ]; then
    run_step "импорт static elements (sync-static.sh import)" \
        bash "$STARTER_TOOLS/sync-static.sh" import
fi

if [ "$SKIP_BOOTSTRAP" != "1" ]; then
    run_step "применение bootstrap (site-bootstrap.php)" \
        dl exec "php ${STARTER_REL}/tools/site-bootstrap.php"
fi

if [ "$WITH_OG" = "1" ]; then
    run_step "пересборка OG-картинок (build-og-images.php)" \
        dl exec "php ${STARTER_REL}/tools/build-og-images.php"
fi

if [ "$SKIP_VERIFY" != "1" ]; then
    run_step "проверка локального стенда (verify.sh)" \
        bash "$STARTER_TOOLS/verify.sh"
fi

# ---------- Дамп БД ----------
# При сборке пакета дамп создаётся сразу в <пакет>/db/ и не дублируется в dumps/ проекта.
# С --no-package дамп остаётся в dumps/ проекта.

if [ "$NO_PACKAGE" = "1" ]; then
    DUMP_DIR="$ROOT/dumps"
    DUMP_DIR_REL="dumps"
else
    if [ -e "$OUT_DIR" ]; then
        die "каталог пакета уже существует: $OUT_DIR"
    fi
    if ! mkdir -p "$OUT_DIR/db"; then
        die "не удалось создать каталог пакета: $OUT_DIR"
    fi
    DUMP_DIR="$OUT_DIR/db"
    DUMP_DIR_REL="$OUT_DIR/db"
fi

DUMP_CMD=(bash "$STARTER_TOOLS/db-dump.sh" --out-dir="$DUMP_DIR")
dump_output="$("${DUMP_CMD[@]}" 2>&1)" || {
    printf '%s\n' "$dump_output" >&2
    die "db-dump.sh завершился с ошибкой"
}
printf '%s\n' "$dump_output"
DUMP_BASENAME="$(printf '%s\n' "$dump_output" | grep -oE 'modx-[0-9]{8}-[0-9]{6}\.sql' | tail -n1 || true)"
if [ -z "$DUMP_BASENAME" ]; then
    DUMP_BASENAME="$(ls -t "$DUMP_DIR"/modx-*.sql 2>/dev/null | head -n1 || true)"
fi
[ -n "$DUMP_BASENAME" ] || die "не найден дамп БД в ${DUMP_DIR_REL}"
DUMP_BASENAME="$(basename "$DUMP_BASENAME")"
DUMP_ABS="$DUMP_DIR/$DUMP_BASENAME"
[ -s "$DUMP_ABS" ] || die "не найден непустой дамп БД в ${DUMP_DIR_REL}"
DUMP_REL="${DUMP_ABS#"$ROOT"/}"

if ! grep -q 'CREATE TABLE' "$DUMP_ABS"; then
    die "дамп ${DUMP_REL} не похож на SQL-дамп (нет CREATE TABLE)"
fi
if [ -n "${MODX_TABLE_PREFIX:-}" ] && ! grep -Fq "CREATE TABLE \`${MODX_TABLE_PREFIX}" "$DUMP_ABS"; then
    die "в дампе не найден префикс таблиц ${MODX_TABLE_PREFIX}; проверьте MODX_TABLE_PREFIX и конфиг MODX"
fi
log "дамп БД: ${DUMP_REL} ($(du -h "$DUMP_ABS" | cut -f1))"

# ---------- Сборка пакета ----------

if [ "$NO_PACKAGE" = "1" ]; then
    log "сборка пакета пропущена (--no-package)"
    log "готово: дамп ${DUMP_REL}; локальная БД не изменялась"
    exit 0
fi

ARCHIVE="$OUT_DIR/site.tar.gz"
log "сборка архива: $ARCHIVE"

# В архив попадает только необходимое для работы сайта на проде.
# Локальная обвязка разработки (Git/IDE/доки/локальные инструменты/пакеты
# установщика) исключается; --clean в deploy-prod.php убирает те же пути,
# если они всё же оказались на сервере.
TAR_EXCLUDES="$OUT_DIR/.tar-excludes.tmp"
cat > "$TAR_EXCLUDES" <<'EOF'
./.env
./.env.*
./.git
./.gitignore
./.gitattributes
./.cursor
./.idea
./.vscode
./.detached-from-starter
./.cache
./.docker
./verstka
./setup
./dumps
./AGENTS.md
./README.md
./start-local.sh
./node_modules
./core/cache
./core/xpdo/cache
./assets/components/phpthumbof/cache
./assets/image-cache
./assets/cache_image
*.log
.DS_Store
Thumbs.db
EOF

# modx-starter/ на проде: только .env.example, .htaccess и прод-инструменты.
STARTER_ALLOWED=(.env.example .htaccess tools)
STARTER_TOOLS_ALLOWED=(
    bootstrap
    lib.sh
    deploy-prod.php
    site-bootstrap.php
    patch-htaccess.php
    verify.php
    verify.sh
    verify-manifest.php
    verify-php-lint.php
)

shopt -s nullglob dotglob
for path in "$ROOT"/modx-starter/*; do
    name="${path##*/}"
    allowed=0
    for keep in "${STARTER_ALLOWED[@]}"; do
        if [ "$name" = "$keep" ]; then
            allowed=1
            break
        fi
    done
    if [ "$allowed" = "0" ]; then
        printf './modx-starter/%s\n' "$name" >> "$TAR_EXCLUDES"
    fi
done
for path in "$ROOT"/modx-starter/tools/*; do
    name="${path##*/}"
    allowed=0
    for keep in "${STARTER_TOOLS_ALLOWED[@]}"; do
        if [ "$name" = "$keep" ]; then
            allowed=1
            break
        fi
    done
    if [ "$allowed" = "0" ]; then
        printf './modx-starter/tools/%s\n' "$name" >> "$TAR_EXCLUDES"
    fi
done
printf './modx-starter/tools/bootstrap/integration.example.php\n' >> "$TAR_EXCLUDES"
shopt -u nullglob dotglob

if ! tar -czf "$ARCHIVE" -C "$ROOT" --exclude-from="$TAR_EXCLUDES" .; then
    rm -f "$TAR_EXCLUDES"
    die "не удалось создать архив ${ARCHIVE}"
fi
rm -f "$TAR_EXCLUDES"

# Проверяем состав архива: обязательные прод-файлы на месте, лишнее не попало
LISTING="$OUT_DIR/.tar-listing.tmp"
tar -tzf "$ARCHIVE" > "$LISTING" 2>/dev/null || {
    rm -f "$LISTING"
    die "не удалось прочитать созданный архив ${ARCHIVE}"
}
for need in \
    "./index.php" \
    "./config.core.php" \
    "./ht.access" \
    "./core/config/${MODX_CONFIG_KEY}.inc.php" \
    "./modx-starter/.env.example" \
    "./modx-starter/.htaccess" \
    "./modx-starter/tools/deploy-prod.php" \
    "./modx-starter/tools/site-bootstrap.php" \
    "./modx-starter/tools/patch-htaccess.php" \
    "./modx-starter/tools/verify.php" \
    "./modx-starter/tools/bootstrap/roots.php"; do
    if ! grep -Fxq "$need" "$LISTING"; then
        rm -f "$LISTING"
        die "в архиве отсутствует обязательный файл: ${need}"
    fi
done
if grep -Eq '^\./(\.env($|\.)|dumps/|\.git/|\.gitignore$|\.gitattributes$|\.cursor/|\.idea/|\.vscode/|\.detached-from-starter$|\.cache/|\.docker/|verstka/|setup/|AGENTS\.md$|README\.md$|start-local\.sh$|node_modules/|core/cache/|core/xpdo/cache/|assets/image-cache/|assets/cache_image/|assets/components/phpthumbof/cache/|modx-starter/docs/|modx-starter/packages/|modx-starter/start-local\.sh$|modx-starter/tools/bootstrap/integration\.example\.php$)' "$LISTING"; then
    rm -f "$LISTING"
    die "в архив попали исключённые файлы (проверьте список исключений)"
fi
unexpected_starter="$(grep -E '^\./modx-starter/[^/]+/?$' "$LISTING" \
    | grep -Ev '^\./modx-starter/(\.env\.example|\.htaccess|tools)/?$' || true)"
unexpected_tools="$(grep -E '^\./modx-starter/tools/[^/]+/?$' "$LISTING" \
    | grep -Ev '^\./modx-starter/tools/(bootstrap|lib\.sh|deploy-prod\.php|site-bootstrap\.php|patch-htaccess\.php|verify\.php|verify\.sh|verify-manifest\.php|verify-php-lint\.php)/?$' || true)"
if [ -n "$unexpected_starter$unexpected_tools" ]; then
    printf '%s\n%s\n' "$unexpected_starter" "$unexpected_tools" | sed '/^$/d' >&2
    rm -f "$LISTING"
    die "в архиве есть лишние файлы modx-starter/ (разрешены только прод-инструменты)"
fi
rm -f "$LISTING"

# README для переноса
cat > "$OUT_DIR/README.txt" <<EOF
Пакет для ручного деплоя проекта «$(basename "$ROOT")»
Создан: $(date '+%Y-%m-%d %H:%M:%S')

Состав:
  site.tar.gz           — файлы сайта из корня проекта
  db/${DUMP_BASENAME}   — дамп БД (передавать и импортировать вне webroot!)
  SHA256SUMS            — контрольные суммы
  README.txt            — эта инструкция

На сервере:
  1. Распакуйте site.tar.gz в корень сайта (например, /var/www/example.com):
       cd /var/www/example.com && tar -xzf site.tar.gz
  2. Создайте БД (utf8mb4, MySQL 8) и импортируйте дамп из db/ (в webroot не класть):
       mysql -u <user> -p -e "CREATE DATABASE <db> CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
       mysql -u <user> -p <db> < /путь/к/пакету/db/${DUMP_BASENAME}
     Префикс таблиц: ${MODX_TABLE_PREFIX:-не указан}.
  3. До запуска скрипта вручную пропишите доступы к БД в
     core/config/${MODX_CONFIG_KEY}.inc.php:
       \$database_server, \$dbase, \$database_user, \$database_password, \$database_dsn
     (\$table_prefix должен совпадать с дампом).
  4. Из корня сайта выполните:
       php modx-starter/tools/deploy-prod.php --domain=<ваш-домен> --clean
     (для неинтерактивного запуска добавьте --yes; опции --db-* не нужны).
     Домен — без схемы и слэша; для кириллических доменов/IDN (зона .рф и т.п.)
     указывайте только Punycode (xn--...), не кириллицей.
  5. После запуска: SMTP настроить в System Settings, пароль admin сменить в менеджере,
     проверить сайт: VERIFY_SKIP_GIT=1 ./modx-starter/tools/verify.sh.
     Локальные инструкции по деплою — modx-starter/docs/deploy.md §4–§5 (в архив docs не входят).
  Удалите пакет/дамп с сервера после импорта и проверки (в нём секреты).
EOF

# Контрольные суммы
sha_tool=""
if command -v sha256sum >/dev/null 2>&1; then
    sha_tool="sha256sum"
elif command -v shasum >/dev/null 2>&1; then
    sha_tool="shasum -a 256"
fi
if [ -n "$sha_tool" ]; then
    (cd "$OUT_DIR" && $sha_tool site.tar.gz "db/${DUMP_BASENAME}" > SHA256SUMS)
else
    warn "не найден sha256sum/shasum: SHA256SUMS не создан"
fi

log "готово:"
log "  дамп БД: ${DUMP_REL} ($(du -h "$DUMP_ABS" | cut -f1)); локальный dumps/ не изменялся"
log "  пакет: ${OUT_DIR} ($(du -sh "$OUT_DIR" | cut -f1))"
find "$OUT_DIR" -maxdepth 2 -type f | sort | while IFS= read -r f; do
    printf '    %s\n' "${f#"$OUT_DIR"/}"
done
log "дальше: перенесите пакет на сервер и выполните deploy-prod.php (docs/deploy.md §4)"
