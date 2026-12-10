#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

MODE="${1:-}"
case "$MODE" in
    import)
        dl exec "php tools/modx-sync-static-elements.php --no-delete --clear-cache"
        ;;
    export)
        dl exec "php tools/modx-sync-static-elements.php --export --clear-cache"
        ;;
    *)
        echo "Usage: tools/sync-static.sh import|export" >&2
        exit 1
        ;;
esac
