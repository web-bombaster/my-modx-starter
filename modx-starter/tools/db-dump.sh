#!/usr/bin/env bash
# Dump the project database to dumps/modx-YYYYMMDD-HHMMSS.sql.
# Runs mysqldump inside the Deploy Local MySQL container.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"

log() { printf '[db-dump] %s\n' "$*"; }
die() { printf '[db-dump] ERROR: %s\n' "$*" >&2; exit 1; }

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

mkdir -p dumps
DUMP="dumps/modx-$(date +%Y%m%d-%H%M%S).sql"
PARTIAL="${DUMP}.partial"
trap 'rm -f "$PARTIAL"' EXIT

log "dumping ${MYSQL_DATABASE} to ${DUMP}"
if ! docker exec "$CONTAINER" sh -c \
    'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump -h 127.0.0.1 -u"$MYSQL_USER" \
        --single-transaction --quick --skip-lock-tables --no-tablespaces \
        --routines --triggers --default-character-set=utf8mb4 "$MYSQL_DATABASE"' >"$PARTIAL"; then
    die "mysqldump failed"
fi

[ -s "$PARTIAL" ] || die "dump is empty"
mv "$PARTIAL" "$DUMP"
trap - EXIT

log "done: ${DUMP} ($(du -h "$DUMP" | cut -f1))"
