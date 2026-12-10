#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."
mkdir -p dumps

# TODO (stage 2): read DB credentials from core/config/${MODX_CONFIG_KEY}.inc.php
# and run mysqldump through dl exec.
echo "[db-dump] TODO: dump MODX database to dumps/modx-$(date +%Y%m%d-%H%M%S).sql"
