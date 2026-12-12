#!/usr/bin/env bash
# Project status: containers, URLs, git, error log and verify result.
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"

RUN_VERIFY=1
for arg in "$@"; do
    case "$arg" in
        --no-verify) RUN_VERIFY=0 ;;
        -h|--help)
            echo "Usage: modx-starter/tools/status.sh [--no-verify]"
            exit 0
            ;;
        *) printf '[status] unknown option: %s\n' "$arg" >&2; exit 1 ;;
    esac
done

log() { printf '[status] %s\n' "$*"; }
section() { printf '\n[status] %s\n' "$*"; }

# dl does not use Docker CLI contexts; use the Desktop socket when needed.
if [ -z "${DOCKER_HOST:-}" ] && [ ! -w /var/run/docker.sock ]; then
    endpoint="$(docker context inspect --format '{{.Endpoints.docker.Host}}' 2>/dev/null || true)"
    if [ -n "$endpoint" ] && [ -S "${endpoint#unix://}" ]; then
        export DOCKER_HOST="$endpoint"
    fi
fi

section "Project"
log "path: $ROOT"
if [ -f .env ]; then
    set -a
    # shellcheck disable=SC1091
    . ./.env
    set +a
    log "HTTP_HOST: ${HTTP_HOST:-not set}"
    log "APP_ENV: ${APP_ENV:-local}"
else
    log "WARN .env not found"
fi

section "Git"
if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
    branch="$(git branch --show-current 2>/dev/null || true)"
    changes="$(git status --porcelain 2>/dev/null | wc -l | tr -d ' ')"
    last="$(git log -1 --oneline 2>/dev/null || true)"
    log "branch: ${branch:-detached}, changes: ${changes}"
    log "last: ${last}"
else
    log "not a git repository"
fi

section "URLs"
if [ -n "${HTTP_HOST:-}" ]; then
    site="http://${HTTP_HOST}/"
    manager="http://${HTTP_HOST}/${MODX_MANAGER_DIR:-manager}/"
    site_code="$(curl -sS -o /dev/null -w '%{http_code}' --max-time 5 "$site" 2>/dev/null || true)"
    manager_code="$(curl -sS -o /dev/null -w '%{http_code}' --max-time 5 "$manager" 2>/dev/null || true)"
    log "site: $site (${site_code:-000})"
    log "manager: $manager (${manager_code:-000})"
else
    log "HTTP_HOST not set"
fi

section "Containers"
if command -v dl >/dev/null 2>&1 && [ -f .env ]; then
    if ps_out="$(dl ps 2>&1)"; then
        printf '%s\n' "$ps_out"
    else
        printf '%s\n' "$ps_out"
        log "WARN cannot query containers (run modx-starter/tools/doctor.sh)"
    fi
else
    log "skipped (dl or .env missing)"
fi

section "Last errors"
logfile="$ROOT/core/cache/logs/error.log"
if [ -f "$logfile" ]; then
    if [ -s "$logfile" ]; then
        tail -n 20 "$logfile"
    else
        log "error.log is empty"
    fi
else
    if [ -f "core/config/${MODX_CONFIG_KEY:-config}.inc.php" ]; then
        log "no error.log (no errors yet)"
    else
        log "no error.log (MODX not installed?)"
    fi
fi

section "Verify"
verify_status=0
if [ "$RUN_VERIFY" = "1" ]; then
    if [ -x "$STARTER_ROOT/tools/verify.sh" ]; then
        out="$("$STARTER_ROOT/tools/verify.sh" 2>&1)" && verify_status=0 || verify_status=$?
        printf '%s\n' "$out" | grep -E 'FAIL|PASSED|FAILED' | tail -n 20 || true
        log "exit: $verify_status"
    else
        log "modx-starter/tools/verify.sh not found"
        verify_status=1
    fi
else
    log "skipped (--no-verify)"
fi

exit "$verify_status"
