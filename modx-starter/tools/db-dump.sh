#!/usr/bin/env bash
# Dump the project database to dumps/modx-YYYYMMDD-HHMMSS.sql (or --out-dir=DIR).
# Runs mysqldump inside the Deploy Local MySQL container.
# Normalizes MySQL 8.0-only collations (utf8mb4_0900_ai_ci -> utf8mb4_unicode_ci,
# utf8mb3 -> utf8) so the dump imports on MariaDB / MySQL 5.7 hosts too.
# Usage: ./modx-starter/tools/db-dump.sh [--out-dir=DIR]
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"

log() { printf '[db-dump] %s\n' "$*"; }
die() { printf '[db-dump] ERROR: %s\n' "$*" >&2; exit 1; }

OUT_DIR="dumps"
for arg in "$@"; do
    case "$arg" in
        --out-dir=*) OUT_DIR="${arg#*=}" ;;
        --out-dir) die "используйте --out-dir=DIR" ;;
        -h|--help)
            printf 'Использование: %s [--out-dir=DIR]\n' "$0"
            printf '  --out-dir=DIR   Каталог для дампа (по умолчанию dumps/)\n'
            exit 0
            ;;
        *) die "неизвестный аргумент: ${arg}" ;;
    esac
done

[ -n "$OUT_DIR" ] || die "--out-dir не должен быть пустым"

command -v docker >/dev/null 2>&1 || die "docker not found in PATH"

[ -f .env ] || die ".env not found; run ./start-local.sh first"
starter_load_env || die ".env not found; run ./start-local.sh first"

: "${MYSQL_DATABASE:?MYSQL_DATABASE is not set in .env}"
: "${MYSQL_USER:?MYSQL_USER is not set in .env}"
: "${MYSQL_PASSWORD:?MYSQL_PASSWORD is not set in .env}"

CONTAINER="$(starter_db_container)"
[ -n "$CONTAINER" ] || die "MySQL container is not running; start the project with ./start-local.sh"

OUT_DIR="${OUT_DIR%/}"
mkdir -p "$OUT_DIR"
DUMP="${OUT_DIR}/modx-$(date +%Y%m%d-%H%M%S).sql"
PARTIAL="${DUMP}.partial"
trap 'rm -f "$PARTIAL" "${PARTIAL}.norm"' EXIT

log "dumping ${MYSQL_DATABASE} to ${DUMP}"
if ! docker exec "$CONTAINER" sh -c \
    'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump -h 127.0.0.1 -u"$MYSQL_USER" \
        --single-transaction --quick --skip-lock-tables --no-tablespaces \
        --routines --triggers --default-character-set=utf8mb4 "$MYSQL_DATABASE"' >"$PARTIAL"; then
    die "mysqldump failed"
fi

# MySQL 8.0 пишет COLLATE=utf8mb4_0900_ai_ci, которого нет в MariaDB и MySQL 5.7.
# Меняем только имена collation в DDL на utf8mb4_unicode_ci (как при создании БД),
# чтобы один и тот же дамп импортировался и в MySQL 8, и на shared-хостингах.
if ! sed -E \
    -e 's/utf8mb4_0900_ai_ci/utf8mb4_unicode_ci/g' \
    -e 's/utf8mb3_general_ci/utf8_general_ci/g' \
    -e 's/CHARACTER SET utf8mb3/CHARACTER SET utf8/g' \
    "$PARTIAL" >"${PARTIAL}.norm"; then
    die "failed to normalize dump collations"
fi
mv "${PARTIAL}.norm" "$PARTIAL"

[ -s "$PARTIAL" ] || die "dump is empty"
mv "$PARTIAL" "$DUMP"
trap - EXIT

log "done: ${DUMP} ($(du -h "$DUMP" | cut -f1))"
