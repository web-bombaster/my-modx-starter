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
# shellcheck disable=SC1091
set -a
. ./.env
set +a

: "${MYSQL_DATABASE:?MYSQL_DATABASE is not set in .env}"
: "${MYSQL_USER:?MYSQL_USER is not set in .env}"
: "${MYSQL_PASSWORD:?MYSQL_PASSWORD is not set in .env}"

db_container() {
    local name
    name="$(docker ps -q \
        --filter "label=com.docker.compose.project.working_dir=${ROOT}" \
        --filter "label=com.docker.compose.service=db" | head -n1)"
    if [ -z "$name" ]; then
        # Fallback for environments where compose records a different path.
        name="$(docker ps -q --filter "name=^$(basename "$ROOT")_db$" | head -n1)"
    fi
    printf '%s' "$name"
}

CONTAINER="$(db_container)"
[ -n "$CONTAINER" ] || die "MySQL container is not running; start the project with ./start-local.sh"

if [ "$FORCE" != "1" ]; then
    if [ -t 0 ]; then
        printf '[db-restore] Restore %s into "%s"? Existing tables will be overwritten. [y/N] ' \
            "$DUMP" "$MYSQL_DATABASE"
        read -r answer
        case "$answer" in
            y|Y|yes|YES) ;;
            *) die "cancelled" ;;
        esac
    else
        die "refusing to overwrite the database in non-interactive mode; pass --force"
    fi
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
