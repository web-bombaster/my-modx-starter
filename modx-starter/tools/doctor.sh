#!/usr/bin/env bash
# Preflight checks before start-local.sh.
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"

ONLINE=0
for arg in "$@"; do
    case "$arg" in
        --online) ONLINE=1 ;;
        -h|--help)
            cat <<'EOF'
Usage: modx-starter/tools/doctor.sh [--online]

Checks commands, Docker/dl access, .env keys, packages, containers, disk and ports.
--online also checks the MODX download host and GitHub SSH.
EOF
            exit 0
            ;;
        *) printf '[doctor] unknown option: %s\n' "$arg" >&2; exit 1 ;;
    esac
done

ok_count=0
warn_count=0
fail_count=0
dl_ok=0
ok() { printf '[doctor] OK   %s\n' "$*"; ok_count=$((ok_count + 1)); }
warn() { printf '[doctor] WARN %s\n' "$*"; warn_count=$((warn_count + 1)); }
fail() { printf '[doctor] FAIL %s\n' "$*"; fail_count=$((fail_count + 1)); }
section() { printf '\n[doctor] %s\n' "$*"; }

section "Commands"
for cmd in bash git docker dl curl unzip tar; do
    if command -v "$cmd" >/dev/null 2>&1; then
        ok "$cmd"
    elif [ "$cmd" = "curl" ] || [ "$cmd" = "unzip" ] || [ "$cmd" = "tar" ]; then
        warn "$cmd not found (needed for the first run / new-project.sh)"
    else
        fail "$cmd not found"
    fi
done

section "Docker / Deploy Local"
if command -v docker >/dev/null 2>&1; then
    if docker info >/dev/null 2>&1; then
        ok "docker daemon reachable via Docker CLI"
    else
        fail "docker daemon is not reachable"
    fi

    if command -v dl >/dev/null 2>&1; then
        if [ -n "${DOCKER_HOST:-}" ]; then
            if docker info >/dev/null 2>&1; then
                ok "DOCKER_HOST is reachable"
                dl_ok=1
            else
                fail "DOCKER_HOST is set but not reachable: ${DOCKER_HOST}"
            fi
        elif [ -S /var/run/docker.sock ] && [ -r /var/run/docker.sock ] && [ -w /var/run/docker.sock ]; then
            ok "/var/run/docker.sock is accessible for dl"
            dl_ok=1
        else
            fail "dl cannot access /var/run/docker.sock"
            endpoint="$(docker context inspect --format '{{.Endpoints.docker.Host}}' 2>/dev/null || true)"
            if [ -n "$endpoint" ]; then
                warn "fix: export DOCKER_HOST=${endpoint}"
            fi
        fi
    fi

    endpoint="$(docker context inspect --format '{{.Endpoints.docker.Host}}' 2>/dev/null || true)"
    if printf '%s' "${DOCKER_HOST:-$endpoint}" | grep -q 'docker/desktop'; then
        case "$ROOT" in
            "$HOME"/*) ok "project path is under HOME (shared with Docker Desktop)" ;;
            *) warn "project path is outside HOME; Docker Desktop may not share it" ;;
        esac
    fi
fi

section ".env"
env_file=""
if [ -f .env ]; then
    ok ".env found"
    env_file=".env"
else
    warn ".env not found; run cp modx-starter/.env.example .env (or use modx-starter/tools/new-project.sh)"
    if [ -f "$STARTER_ROOT/.env.example" ]; then
        env_file="$STARTER_ROOT/.env.example"
    else
        fail "modx-starter/.env.example not found"
    fi
fi

if [ -n "$env_file" ]; then
    for key in \
        MODX_CONFIG_KEY MODX_MANAGER_DIR MODX_CONNECTORS_DIR MODX_TABLE_PREFIX \
        PHP_VERSION MYSQL_HOST MYSQL_DATABASE MYSQL_USER MYSQL_PASSWORD \
        RESOURCE_MEDIA_SOURCE_NAME RESOURCE_MEDIA_ROOT RESOURCE_MEDIA_PATH RESOURCE_MEDIA_FALLBACK; do
        if grep -qE "^${key}=" "$env_file"; then
            ok "${env_file}: ${key}"
        else
            fail "${env_file}: missing ${key}"
        fi
    done

    if grep -qE '^PHP_VERSION=.+' "$env_file"; then
        ok "${env_file}: PHP_VERSION is set"
    else
        fail "${env_file}: PHP_VERSION is empty (dl will not start php)"
    fi

    if [ "$env_file" = ".env" ] && ! grep -qE '^HTTP_HOST=.+' .env; then
        warn "HTTP_HOST is empty; start-local.sh will set it from the folder name"
    fi
fi

section "Project"
package_count="$(find "$STARTER_ROOT/packages" -maxdepth 1 -name '*.transport.zip' 2>/dev/null | wc -l | tr -d ' ')"
if [ "${package_count:-0}" -gt 0 ]; then
    ok "${package_count} transport.zip in modx-starter/packages/"
else
    warn "modx-starter/packages/ has no transport.zip; extras will be skipped"
fi

if [ -d core ]; then
    config_key="$(grep -E '^MODX_CONFIG_KEY=' "${env_file:-/dev/null}" 2>/dev/null | head -n1 | cut -d= -f2- | tr -d '"')"
    if [ -n "$config_key" ] && [ -f "core/config/${config_key}.inc.php" ]; then
        ok "MODX is installed"
    else
        warn "core/ present but not installed; start-local.sh will deliver setup/"
    fi
else
    ok "MODX core absent (first run will download it)"
fi

if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
    ok "git repository"
else
    warn "not a git repository"
fi
[ -f .detached-from-starter ] && warn "project is detached from the starter"

if [ -L .docker/volume/db/mysql.sock ] || [ -e .docker/volume/db/mysql.sock ]; then
    warn ".docker/volume/db/mysql.sock exists; if 'dl recreate' fails on chown, remove it while containers are stopped"
fi

section "Containers"
if [ ! -f .env ]; then
    warn "skipped (no .env)"
elif [ "$dl_ok" != "1" ]; then
    warn "skipped (dl cannot reach Docker)"
elif ! command -v dl >/dev/null 2>&1; then
    warn "skipped (dl not found)"
else
    ps_out="$(dl ps 2>&1 || true)"
    if printf '%s' "$ps_out" | grep -q 'not running'; then
        warn "project containers are not running"
    elif printf '%s' "$ps_out" | grep -qi '_db' && printf '%s' "$ps_out" | grep -qi '_php'; then
        if printf '%s' "$ps_out" | grep -qi 'running'; then
            ok "project containers: db and php are present"
        else
            warn "project containers exist but are not running"
        fi
    else
        warn "cannot determine container state (dl ps)"
    fi
fi

section "System"
free_kb="$(df -Pk . 2>/dev/null | awk 'NR==2 {print $4}')"
case "$free_kb" in
    ''|*[!0-9]*) warn "cannot determine free disk space" ;;
    *)
        if [ "$free_kb" -lt 5242880 ]; then
            warn "less than 5 GB free (${free_kb} KB)"
        else
            ok "free disk space: $((free_kb / 1024 / 1024)) GB"
        fi
        ;;
esac

if command -v ss >/dev/null 2>&1; then
    listeners="$(ss -ltn 2>/dev/null | awk 'NR>1 {print $4}')"
    for port in 80 443; do
        if printf '%s\n' "$listeners" | grep -qE "[:.]${port}$"; then
            if docker ps --format '{{.Names}}' 2>/dev/null | grep -qx 'traefik'; then
                ok "port ${port} is used by Traefik"
            else
                warn "port ${port} is already in use"
            fi
        else
            ok "port ${port} is free"
        fi
    done
fi

if [ "$ONLINE" = "1" ]; then
    section "Online"
    if command -v curl >/dev/null 2>&1; then
        code="$(curl -sS -o /dev/null -w '%{http_code}' --max-time 10 https://modx.s3.amazonaws.com/ 2>/dev/null || true)"
        case "$code" in
            2*|3*|403) ok "MODX download host is reachable (HTTP ${code})" ;;
            *) warn "cannot reach MODX download host (HTTP ${code:-000})" ;;
        esac
    fi

    if command -v ssh >/dev/null 2>&1; then
        ssh_out="$(ssh -o BatchMode=yes -o ConnectTimeout=5 -T git@github.com 2>&1 || true)"
        if printf '%s' "$ssh_out" | grep -qi 'successfully authenticated'; then
            ok "GitHub SSH authentication works"
        else
            warn "GitHub SSH is not available (git@github.com)"
        fi
    else
        warn "ssh not found; cannot check GitHub access"
    fi
fi

printf '\n[doctor] summary: %d ok, %d warnings, %d failures\n' "$ok_count" "$warn_count" "$fail_count"
[ "$fail_count" -eq 0 ]
