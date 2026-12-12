#!/usr/bin/env bash
# Bootstrap local MODX starter via Deploy Local (dl) + Docker.
set -euo pipefail

STARTER_ROOT="$(cd "$(dirname "$0")" && pwd)"
if [ "$(basename "$STARTER_ROOT")" = "modx-starter" ]; then
    ROOT="$(cd "$STARTER_ROOT/.." && pwd)"
    STARTER_REL="modx-starter"
else
    ROOT="$STARTER_ROOT"
    STARTER_REL="."
fi
cd "$ROOT"

log() { printf '[start-local] %s\n' "$*"; }
die() { printf '[start-local] ERROR: %s\n' "$*" >&2; exit 1; }

PROJECT_NAME="$(basename "$ROOT")"
PROJECT_HOST="$(printf '%s' "$PROJECT_NAME" | tr '[:upper:]' '[:lower:]' | sed -E 's/^[^a-z0-9]+//; s/[^a-z0-9.-]+/-/g')"
[ -n "$PROJECT_HOST" ] || PROJECT_HOST="modx-starter"
INSTALLED=0
DETACHED=0

require_commands() {
    command -v dl >/dev/null 2>&1 || die "dl not found in PATH (Deploy Local)"
    command -v docker >/dev/null 2>&1 || die "docker not found in PATH"
    command -v git >/dev/null 2>&1 || die "git not found in PATH"
}

ensure_env() {
    if [ ! -f .env ]; then
        [ -f "$STARTER_ROOT/.env.example" ] || die ".env and .env.example are missing"
        cp "$STARTER_ROOT/.env.example" .env
        log "created .env from .env.example"
    fi

    if ! grep -qE '^HTTP_HOST=.+' .env; then
        if grep -qE '^HTTP_HOST=' .env; then
            sed -i.bak -E "s|^HTTP_HOST=.*|HTTP_HOST=${PROJECT_HOST}.localhost|" .env
        else
            printf '\nHTTP_HOST=%s.localhost\n' "$PROJECT_HOST" >>.env
        fi
        rm -f .env.bak
        log "set HTTP_HOST=${PROJECT_HOST}.localhost in .env"
    fi

    if ! grep -qE '^PHP_VERSION=' .env; then
        printf '\n# PHP-образ Deploy Local; без этой переменной dl не поднимает сервис php\nPHP_VERSION=8.2-apache\n' >>.env
        log "set PHP_VERSION=8.2-apache in .env"
    fi
}

load_env() {
    # shellcheck disable=SC1091
    set -a
    . ./.env
    set +a
}

prepare_modx() {
    local config_file="core/config/${MODX_CONFIG_KEY:-config}.inc.php"
    if [ ! -d core ]; then
        log "core/ missing; fetching MODX"
        bash "$STARTER_ROOT/tools/fetch-modx.sh"
        INSTALLED=1
    elif [ ! -f "$config_file" ]; then
        log "MODX core present but not installed; delivering runtime setup/"
        bash "$STARTER_ROOT/tools/fetch-modx.sh" --setup
        INSTALLED=1
    else
        log "MODX already installed"
    fi
    [ -d core ] || die "core/ is still missing after fetch"
}

run_first_run() {
    log "running first-run inside the PHP container"
    if ! dl exec "bash ${STARTER_REL}/tools/first-run.sh"; then
        die "first-run failed inside the container"
    fi
}

check_install() {
    local config_file="core/config/${MODX_CONFIG_KEY:-config}.inc.php"
    [ -f "$config_file" ] || die "MODX is not installed (${config_file} missing)"
    log "MODX config found: ${config_file}"
}

detach_starter_git() {
    local mode="${DETACH_STARTER_GIT:-auto}"
    local slug="${STARTER_REPO_SLUG:-my-modx-starter}"
    local marker="$ROOT/.detached-from-starter"
    local origin=""
    local branch="main"

    if [ -f "$marker" ]; then
        log "project git already detached from starter"
        return 0
    fi

    case "$mode" in
        0|false|no)
            log "skipping git detach (DETACH_STARTER_GIT=${mode})"
            return 0
            ;;
    esac

    init_project_git() {
        if git -C "$ROOT" init -b "$branch" >/dev/null 2>&1; then
            return 0
        fi
        git -C "$ROOT" init >/dev/null
        git -C "$ROOT" symbolic-ref HEAD "refs/heads/${branch}" >/dev/null 2>&1 || true
    }

    commit_all() {
        local message="$1"
        git -C "$ROOT" add -A
        git -C "$ROOT" \
            -c user.email="${GIT_AUTHOR_EMAIL:-dev@localhost}" \
            -c user.name="${GIT_AUTHOR_NAME:-MODX Starter}" \
            commit -m "$message" >/dev/null
    }

    if [ ! -d "$ROOT/.git" ]; then
        log "no .git found — initializing a new project repository"
        init_project_git
        printf 'Detached from %s on %s\n' "$slug" "$(date -u +%Y-%m-%dT%H:%M:%SZ)" >"$marker"
        commit_all "Initial commit from MODX starter"
        DETACHED=1
        log "created new git repository (branch ${branch})"
        return 0
    fi

    origin="$(git -C "$ROOT" remote get-url origin 2>/dev/null || true)"

    if [ "$mode" = "auto" ]; then
        if [ "$PROJECT_NAME" = "$slug" ]; then
            log "skipping git detach (this is the ${slug} repo; set DETACH_STARTER_GIT=1 to force)"
            return 0
        fi
        if [ -z "$origin" ] || ! printf '%s' "$origin" | grep -Fqi -- "$slug"; then
            log "skipping git detach (origin is not ${slug})"
            return 0
        fi
    fi

    log "detaching from starter git (${origin:-no origin})"
    rm -rf "$ROOT/.git"
    init_project_git
    printf 'Detached from %s on %s\nOrigin was: %s\n' \
        "$slug" "$(date -u +%Y-%m-%dT%H:%M:%SZ)" "${origin:-none}" >"$marker"
    commit_all "Initial commit from MODX starter"
    DETACHED=1
    log "new project git ready (branch ${branch}, no remote)"
}

commit_layout() {
    [ "$INSTALLED" = "1" ] || return 0
    if [ "$DETACHED" = "1" ]; then
        log "layout already committed by git detach"
        return 0
    fi

    local slug="${STARTER_REPO_SLUG:-my-modx-starter}"
    if [ "$PROJECT_NAME" = "$slug" ] && [ "${DETACH_STARTER_GIT:-auto}" = "auto" ]; then
        log "starter repo detected; skipping layout commit (clone the starter to create a project)"
        return 0
    fi
    [ -d "$ROOT/.git" ] || return 0

    local version
    version="$(cat .modx-version 2>/dev/null || printf '%s' "${MODX_VERSION_RESOLVED:-MODX}")"
    local paths=(core)
    [ -d "${MODX_MANAGER_DIR:-manager}" ] && paths+=("${MODX_MANAGER_DIR:-manager}")
    [ -d "${MODX_CONNECTORS_DIR:-connectors}" ] && paths+=("${MODX_CONNECTORS_DIR:-connectors}")
    local file
    for file in index.php config.core.php ht.access; do
        [ -f "$file" ] && paths+=("$file")
    done

    git add -A -- "${paths[@]}"
    if git diff --cached --quiet; then
        log "no layout changes to commit"
        return 0
    fi
    git \
        -c user.email="${GIT_AUTHOR_EMAIL:-dev@localhost}" \
        -c user.name="${GIT_AUTHOR_NAME:-MODX Starter}" \
        commit -m "chore: add MODX ${version} distribution" >/dev/null
    log "committed MODX layout (${version})"
}

print_summary() {
    local host="${HTTP_HOST:-${PROJECT_HOST}.localhost}"
    local prefix="$STARTER_REL/"
    [ "$STARTER_REL" = "." ] && prefix=""
    local user="${ADMIN_USER:-admin}"
    local pass="${ADMIN_PASSWORD:-admin123}"
    local version
    version="$(cat .modx-version 2>/dev/null || printf '%s' "${MODX_VERSION_RESOLVED:-unknown}")"

    cat <<EOF

============================================================
MODX starter is ready

  Site:     https://${host}/
            http://${host}/
  Manager:  https://${host}/${MODX_MANAGER_DIR:-manager}/
  User:     ${user}
  Password: ${pass}
  Version:  ${version}

Next:
  - put layout into verstka/ and follow ${prefix}docs/ai/layout-integration.md
  - ./${prefix}tools/sync-static.sh import
  - ./${prefix}tools/verify.sh

Stop:  dl down
Shell: dl bash
============================================================
EOF
}

main() {
    require_commands
    ensure_env
    load_env
    prepare_modx
    log "starting containers (dl up)"
    dl up
    run_first_run
    check_install
    detach_starter_git
    commit_layout
    print_summary
}

main "$@"
