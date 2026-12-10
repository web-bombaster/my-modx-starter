#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

MODE="${1:-}"
case "$MODE" in
    import|export) ;;
    *) echo "Usage: tools/sync-static.sh import|export" >&2; exit 1 ;;
esac

# TODO (stage 3): pass --elements-path if needed, keep --no-delete for import.
dl exec "php tools/modx-sync-static-elements.php --mode=${MODE} --elements-path=assets/static/elements --no-delete --clear-cache"
