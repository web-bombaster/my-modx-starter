#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

log() { printf '[fetch-modx] %s\n' "$*"; }
die() { printf '[fetch-modx] ERROR: %s\n' "$*" >&2; exit 1; }

usage() {
    cat <<'EOF'
Usage: tools/fetch-modx.sh [--setup] [--force] [--version X.Y.Z]

  --setup     доставить только runtime setup/ (клон без config-файла)
  --force     восстановить ядро из зафиксированной версии
  --version   явная версия MODX
EOF
}

MODE=install
CLI_VERSION=""
while [ $# -gt 0 ]; do
    case "$1" in
        --setup) MODE=setup ;;
        --force) MODE=force ;;
        --version) shift; CLI_VERSION="${1:-}" ;;
        -h|--help) usage; exit 0 ;;
        *) die "unknown argument: $1" ;;
    esac
    shift
done

[ -f .env ] || die ".env not found; run: cp .env.example .env"
# shellcheck disable=SC1091
set -a
. ./.env
set +a

resolve_latest() {
    local tags version
    tags="$(curl -fsSL 'https://api.github.com/repos/modxcms/revolution/tags?per_page=100' || true)"
    version="$(printf '%s' "$tags" | grep -oE '"name": "v[0-9]+\.[0-9]+\.[0-9]+-pl"' | sed -E 's/.*"v([^"]+)"-pl"/\1/' | sort -t. -k1,1n -k2,2n -k3,3n | tail -1)"
    [ -n "$version" ] || version="${MODX_VERSION_FALLBACK:-3.2.4}"
    printf '%s' "$version"
}

core_version() {
    php -r 'if (file_exists("core/docs/version.inc.php")) { $v = require "core/docs/version.inc.php"; echo $v["full_version"]; }' 2>/dev/null || true
}

VERSION=""
case "$MODE" in
    force)
        VERSION="${MODX_VERSION_RESOLVED:-$(core_version)}"
        [ -n "$VERSION" ] || die "no resolved/current MODX version"
        ;;
    *)
        VERSION="${CLI_VERSION:-${MODX_VERSION:-latest}}"
        [ "$VERSION" = "latest" ] && VERSION="$(resolve_latest)"
        ;;
esac

log "mode=${MODE} version=${VERSION} distribution=${MODX_DISTRIBUTION:-advanced}"
log "TODO (stage 2): download, verify zip, unpack core/ and runtime setup/"
log "planned URL: ${MODX_DOWNLOAD_BASE:-https://modx.s3.amazonaws.com/releases}/${VERSION}/modx-${VERSION}-pl-${MODX_DISTRIBUTION:-advanced}.zip"
