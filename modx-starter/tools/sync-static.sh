#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"

MODE="${1:-}"
case "$MODE" in
    import)
        dl exec "php ${STARTER_REL}/tools/modx-sync-static-elements.php --no-delete --clear-cache"
        ;;
    export)
        dl exec "php ${STARTER_REL}/tools/modx-sync-static-elements.php --export --clear-cache"
        ;;
    *)
        echo "Usage: modx-starter/tools/sync-static.sh import|export" >&2
        exit 1
        ;;
esac
