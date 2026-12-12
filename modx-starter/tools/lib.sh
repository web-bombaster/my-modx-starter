#!/usr/bin/env bash
# Shared helpers for starter shell tools.

# Resolve starter/project paths for isolated and legacy layouts.
starter_init() {
    local script_path="$1"
    local script_dir
    script_dir="$(cd "$(dirname "$script_path")" && pwd)"
    STARTER_ROOT="$(cd "$script_dir/.." && pwd)"
    if [ "$(basename "$STARTER_ROOT")" = "modx-starter" ]; then
        PROJECT_ROOT="$(cd "$STARTER_ROOT/.." && pwd)"
        STARTER_REL="modx-starter"
    else
        PROJECT_ROOT="$STARTER_ROOT"
        STARTER_REL="."
    fi
    ROOT="$PROJECT_ROOT"
    export STARTER_ROOT PROJECT_ROOT STARTER_REL ROOT
}

# Load the project .env into the current shell. Returns 1 when the file is
# missing; callers decide whether that is fatal.
starter_load_env() {
    local file="${1:-$ROOT/.env}"
    [ -f "$file" ] || return 1
    set -a
    # shellcheck disable=SC1090
    . "$file"
    set +a
}

# dl talks to /var/run/docker.sock directly, while Docker Desktop exposes the
# same daemon through its context socket. Export the context when needed.
starter_ensure_docker_host() {
    command -v docker >/dev/null 2>&1 || return 0
    if [ -z "${DOCKER_HOST:-}" ] && [ ! -w /var/run/docker.sock ]; then
        local endpoint
        endpoint="$(docker context inspect --format '{{.Endpoints.docker.Host}}' 2>/dev/null || true)"
        if [ -n "$endpoint" ] && [ -S "${endpoint#unix://}" ]; then
            export DOCKER_HOST="$endpoint"
        fi
    fi
}

# Resolve the MySQL container for the project. Prints nothing when it is not
# running; the caller decides how to report that.
starter_db_container() {
    command -v docker >/dev/null 2>&1 || return 1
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

# Ask for an exact phrase on a terminal. Used by destructive operations.
starter_confirm() {
    local prompt="$1" expected="$2" timeout="${3:-30}" answer normalized
    [ -t 0 ] || return 1
    printf '%s' "$prompt"
    if ! read -r -t "$timeout" answer; then
        printf '\n' >&2
        return 1
    fi
    normalized="$(printf '%s' "$answer" | tr '[:upper:]' '[:lower:]')"
    if [ "$expected" = "yes" ]; then
        [ "$normalized" = "yes" ] || [ "$normalized" = "y" ]
        return
    fi
    [ "$answer" = "$expected" ]
}
