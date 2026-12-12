#!/usr/bin/env bash
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
if [ ! -f "$DIR/modx-starter/start-local.sh" ]; then
    echo "start-local: modx-starter/start-local.sh not found" >&2
    exit 1
fi

exec bash "$DIR/modx-starter/start-local.sh" "$@"
