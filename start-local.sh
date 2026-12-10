#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

log() { printf '[start-local] %s\n' "$*"; }
die() { printf '[start-local] ERROR: %s\n' "$*" >&2; exit 1; }

log "skeleton stage 1"

command -v dl >/dev/null 2>&1 || die "dl not found in PATH"
command -v docker >/dev/null 2>&1 || die "docker not found in PATH"
command -v git >/dev/null 2>&1 || die "git not found in PATH"

if [ ! -f .env ]; then
    cp .env.example .env
    log ".env created from .env.example"
fi

# shellcheck disable=SC1091
set -a
. ./.env
set +a

log "MODX_VERSION=${MODX_VERSION:-latest}"
log "manager=/${MODX_MANAGER_DIR:-manager}/ connectors=/${MODX_CONNECTORS_DIR:-connectors}/"

cat <<'EOF'
[start-local] TODO (stage 2):
  1. dl up
  2. tools/fetch-modx.sh
  3. tools/first-run.sh
  4. commit MODX layout
  5. print site/manager URLs and credentials
EOF

log "skeleton checks passed"
