#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

DUMP="${1:-}"
if [ -z "$DUMP" ] || [ ! -f "$DUMP" ]; then
    echo "Usage: tools/db-restore.sh dumps/modx-YYYYMMDD-HHMMSS.sql" >&2
    exit 1
fi

# TODO (stage 2): read DB credentials and import dump through dl exec.
echo "[db-restore] TODO: restore $DUMP"
