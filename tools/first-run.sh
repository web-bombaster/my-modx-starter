#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

log() { printf '[first-run] %s\n' "$*"; }
die() { printf '[first-run] ERROR: %s\n' "$*" >&2; exit 1; }

[ -f .env ] || die ".env not found"
# shellcheck disable=SC1091
set -a
. ./.env
set +a

log "config key: ${MODX_CONFIG_KEY:-config}"
log "manager dir: ${MODX_MANAGER_DIR:-manager}"
log "connectors dir: ${MODX_CONNECTORS_DIR:-connectors}"

if [ ! -f "core/config/${MODX_CONFIG_KEY:-config}.inc.php" ]; then
    log "TODO (stage 2): generate setup/config.xml and run advanced installer"
    log "TODO (stage 2): verify manager/connectors/config.core.php"
else
    log "config exists; install skipped"
fi

cat <<'EOF'
[first-run] TODO (stage 3+):
  1. install extras from packages/
  2. import static elements
  3. run site-bootstrap.php
  4. run post-install.php
  5. clear cache
EOF
