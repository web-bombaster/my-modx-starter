#!/usr/bin/env bash
# Restore a dump into the project database.
# Runs the mysql client inside the Deploy Local MySQL container.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"

log() { printf '[db-restore] %s\n' "$*"; }
die() { printf '[db-restore] ERROR: %s\n' "$*" >&2; exit 1; }

FORCE=0
DUMP=""
for arg in "$@"; do
    case "$arg" in
        -f|--force|-y|--yes) FORCE=1 ;;
        -h|--help)
            echo "Usage: modx-starter/tools/db-restore.sh [--force] dumps/modx-YYYYMMDD-HHMMSS.sql"
            exit 0
            ;;
        -*)
            die "unknown option: ${arg}"
            ;;
        *)
            [ -z "$DUMP" ] || die "only one dump path is allowed"
            DUMP="$arg"
            ;;
    esac
done

[ -n "$DUMP" ] || die "Usage: modx-starter/tools/db-restore.sh [--force] dumps/modx-YYYYMMDD-HHMMSS.sql"
[ -f "$DUMP" ] || die "dump not found: ${DUMP}"

command -v docker >/dev/null 2>&1 || die "docker not found in PATH"

[ -f .env ] || die ".env not found; run ./start-local.sh first"
starter_load_env || die ".env not found; run ./start-local.sh first"

: "${MYSQL_DATABASE:?MYSQL_DATABASE is not set in .env}"
: "${MYSQL_USER:?MYSQL_USER is not set in .env}"
: "${MYSQL_PASSWORD:?MYSQL_PASSWORD is not set in .env}"

CONTAINER="$(starter_db_container)"
[ -n "$CONTAINER" ] || die "MySQL container is not running; start the project with ./start-local.sh"

if [ "$FORCE" != "1" ]; then
    [ -t 0 ] || die "refusing to overwrite the database in non-interactive mode; pass --force"
    starter_confirm "[db-restore] Restore ${DUMP} into \"${MYSQL_DATABASE}\"? Existing tables will be overwritten. [y/N] " yes 30 \
        || die "cancelled"
fi

log "restoring ${DUMP} into ${MYSQL_DATABASE}"
docker exec -i "$CONTAINER" sh -c \
    'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -h 127.0.0.1 -u"$MYSQL_USER" \
        --default-character-set=utf8mb4 "$MYSQL_DATABASE"' <"$DUMP"

if command -v dl >/dev/null 2>&1 && dl exec "find core/cache -mindepth 1 -delete" >/dev/null 2>&1; then
    log "cleared core/cache"
else
    log "warning: could not clear core/cache automatically; run: dl exec \"find core/cache -mindepth 1 -delete\""
fi

log "done"
