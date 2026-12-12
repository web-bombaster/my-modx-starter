#!/usr/bin/env bash
# Reset local MODX: stop containers, wipe DB volume/config/cache and reinstall.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"

YES=0
DRY_RUN=0
INSTALL=1
for arg in "$@"; do
    case "$arg" in
        --yes) YES=1 ;;
        --dry-run) DRY_RUN=1 ;;
        --no-install) INSTALL=0 ;;
        -h|--help)
            echo "Usage: modx-starter/tools/reset.sh [--yes] [--dry-run] [--no-install]"
            exit 0
            ;;
        *) printf '[reset] unknown option: %s\n' "$arg" >&2; exit 1 ;;
    esac
done

log() { printf '[reset] %s\n' "$*"; }
die() { printf '[reset] ERROR: %s\n' "$*" >&2; exit 1; }
section() { printf '\n[reset] %s\n' "$*"; }

[ -f .env ] || die ".env not found"
set -a
# shellcheck disable=SC1091
. ./.env
set +a
CONFIG_KEY="${MODX_CONFIG_KEY:-config}"

if [ -z "${DOCKER_HOST:-}" ] && [ ! -w /var/run/docker.sock ]; then
    endpoint="$(docker context inspect --format '{{.Endpoints.docker.Host}}' 2>/dev/null || true)"
    if [ -n "$endpoint" ] && [ -S "${endpoint#unix://}" ]; then
        export DOCKER_HOST="$endpoint"
    fi
fi

db_volume="$ROOT/.docker/volume/db"
config_file="$ROOT/core/config/${CONFIG_KEY}.inc.php"
cache_dir="$ROOT/core/cache"
setup_dir="$ROOT/setup"

section "Reset plan"
log "project: $ROOT"
log "will remove:"
log "  - running containers (dl down)"
log "  - database volume: .docker/volume/db"
log "  - MODX config: core/config/*.inc.php"
log "  - cache: core/cache/*"
log "  - setup/ (if present)"
log "keep: .env, code, assets, dumps, uploads"
log "WARNING: local database data will be deleted; make a dump first (./modx-starter/tools/db-dump.sh)"

if [ "$DRY_RUN" = "1" ]; then
    log "dry-run: nothing removed"
    exit 0
fi

if [ "$YES" != "1" ]; then
    [ -t 0 ] || die "use --yes in non-interactive mode"
    printf '[reset] Type "reset" to continue: '
    if ! read -r -t 30 answer; then
        echo
        die "cancelled"
    fi
    [ "$answer" = "reset" ] || die "cancelled"
fi

section "Containers"
containers_running=0
if command -v dl >/dev/null 2>&1; then
    if ps_out="$(dl ps 2>&1)"; then
        if printf '%s' "$ps_out" | grep -q 'not running'; then
            containers_running=0
        elif printf '%s' "$ps_out" | grep -qi 'running'; then
            containers_running=1
        fi
    else
        die "cannot query containers; run modx-starter/tools/doctor.sh"
    fi
fi

section "Cleanup"
if [ "$containers_running" = "1" ]; then
    log "cleaning runtime files inside the container"
    dl exec "rm -f core/config/*.inc.php && find core/cache -mindepth 1 -delete && rm -rf setup" \
        || log "WARN container cleanup failed; trying host cleanup"
    log "stopping containers"
    dl down || die "cannot stop containers; fix Docker and retry"
else
    log "containers are not running"
fi

if [ -d "$cache_dir" ]; then
    find "$cache_dir" -mindepth 1 -delete 2>/dev/null || log "WARN cannot fully clear core/cache"
fi
rm -f "$ROOT"/core/config/*.inc.php 2>/dev/null || true
rm -rf "$setup_dir" 2>/dev/null || true

if [ -d "$db_volume" ]; then
    case "$db_volume" in
        "$ROOT"/.docker/volume/db) rm -rf "$db_volume" ;;
        *) die "unexpected database volume path: $db_volume" ;;
    esac
    log "removed database volume"
else
    log "database volume not found"
fi

if compgen -G "$ROOT/core/config/*.inc.php" >/dev/null; then
    die "could not remove core/config/*.inc.php (permissions?)"
fi

if [ "$INSTALL" = "1" ]; then
    section "Reinstall"
    ./start-local.sh
else
    log "reset complete; run ./start-local.sh to install"
fi
