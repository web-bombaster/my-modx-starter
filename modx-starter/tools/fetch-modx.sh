#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"

log() { printf '[fetch-modx] %s\n' "$*" >&2; }
die() { printf '[fetch-modx] ERROR: %s\n' "$*" >&2; exit 1; }

usage() {
    cat <<'EOF'
Usage: modx-starter/tools/fetch-modx.sh [--setup] [--force] [--version X.Y.Z]

  (default)   первая установка: скачать архив, распаковать core/ и runtime setup/
  --setup     доставить только runtime setup/ (клон без config-файла)
  --force     восстановить ядро из зафиксированной версии
  --version   явная версия MODX (для первой установки / --setup)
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

[ -f .env ] || die ".env not found; run: cp modx-starter/.env.example .env"
starter_load_env || die ".env not found; run: cp modx-starter/.env.example .env"

DISTRIBUTION="${MODX_DISTRIBUTION:-advanced}"
MANAGER_DIR="${MODX_MANAGER_DIR:-manager}"
CONNECTORS_DIR="${MODX_CONNECTORS_DIR:-connectors}"
CONFIG_KEY="${MODX_CONFIG_KEY:-config}"
DOWNLOAD_BASE="${MODX_DOWNLOAD_BASE:-https://modx.s3.amazonaws.com/releases}"
CACHE_DIR="$ROOT/.cache/modx"

validate_name() {
    local key="$1" value="$2"
    if ! [[ "$value" =~ ^[A-Za-z0-9_-]+$ ]]; then
        die "invalid ${key}: '${value}' (allowed: letters, digits, _ and -)"
    fi
}
validate_name MODX_MANAGER_DIR "$MANAGER_DIR"
validate_name MODX_CONNECTORS_DIR "$CONNECTORS_DIR"
validate_name MODX_CONFIG_KEY "$CONFIG_KEY"

case "$DISTRIBUTION" in
    advanced|traditional) ;;
    *) die "MODX_DISTRIBUTION must be advanced or traditional, got '${DISTRIBUTION}'" ;;
esac

core_version() {
    local file="$ROOT/core/docs/version.inc.php" version major minor
    [ -f "$file" ] || return 0
    version="$(grep -m1 "\\['version'\\]" "$file" | sed -E "s/.*'([^']+)'.*/\1/")"
    major="$(grep -m1 "\\['major_version'\\]" "$file" | sed -E "s/.*'([^']+)'.*/\1/")"
    minor="$(grep -m1 "\\['minor_version'\\]" "$file" | sed -E "s/.*'([^']+)'.*/\1/")"
    [ -n "$version" ] || return 0
    printf '%s' "$version"
    [ -n "$major" ] && printf '.%s' "$major"
    [ -n "$minor" ] && printf '.%s' "$minor"
}

resolve_latest() {
    local tags version
    command -v curl >/dev/null 2>&1 || die "curl not found (needed to resolve latest MODX)"
    tags="$(curl -fsSL --retry 3 'https://api.github.com/repos/modxcms/revolution/tags?per_page=100' || true)"
    version="$(printf '%s' "$tags" \
        | grep -oE '"name"[[:space:]]*:[[:space:]]*"v[0-9]+\.[0-9]+\.[0-9]+-pl"' \
        | sed -E 's/.*"v([0-9]+\.[0-9]+\.[0-9]+)-pl"/\1/' \
        | sort -t. -k1,1n -k2,2n -k3,3n \
        | tail -1)"
    if [ -z "$version" ]; then
        version="${MODX_VERSION_FALLBACK:-3.2.4}"
        log "WARN: cannot resolve latest MODX; using fallback ${version}"
    fi
    printf '%s' "$version"
}

resolve_version() {
    local candidate="$1"
    if [ "$candidate" != "latest" ]; then
        printf '%s' "$candidate"
        return 0
    fi
    if [ -n "${MODX_ZIP_PATH:-}" ]; then
        printf '%s' "${MODX_VERSION_FALLBACK:-3.2.4}"
        return 0
    fi
    resolve_latest
}

case "$MODE" in
    force)
        VERSION="${MODX_VERSION_RESOLVED:-$(core_version)}"
        [ -n "$VERSION" ] || die "--force: cannot determine current MODX version (MODX_VERSION_RESOLVED / core/docs/version.inc.php)"
        ;;
    setup)
        VERSION="${CLI_VERSION:-${MODX_VERSION_RESOLVED:-${MODX_VERSION:-latest}}}"
        VERSION="$(resolve_version "$VERSION")"
        ;;
    *)
        VERSION="${CLI_VERSION:-${MODX_VERSION:-latest}}"
        VERSION="$(resolve_version "$VERSION")"
        ;;
esac

if [ "$MODE" = "install" ] && [ -d "$ROOT/core" ]; then
    log "core/ already exists; install mode skipped (use --force to restore, --setup to deliver installer)"
    exit 0
fi

command -v unzip >/dev/null 2>&1 || die "unzip not found"

if [ "$DISTRIBUTION" = "traditional" ]; then
    ZIP_NAME="modx-${VERSION}-pl.zip"
else
    ZIP_NAME="modx-${VERSION}-pl-advanced.zip"
fi

mkdir -p "$CACHE_DIR"
ZIP_PATH=""
if [ -n "${MODX_ZIP_PATH:-}" ]; then
    [ -f "$MODX_ZIP_PATH" ] || die "MODX_ZIP_PATH not found: ${MODX_ZIP_PATH}"
    ZIP_PATH="$MODX_ZIP_PATH"
    log "using MODX_ZIP_PATH: ${ZIP_PATH}"
elif [ -f "$CACHE_DIR/$ZIP_NAME" ] && unzip -tq "$CACHE_DIR/$ZIP_NAME" >/dev/null 2>&1; then
    ZIP_PATH="$CACHE_DIR/$ZIP_NAME"
    log "using cached archive: ${ZIP_PATH}"
else
    rm -f "$CACHE_DIR/$ZIP_NAME"
    command -v curl >/dev/null 2>&1 || die "curl not found"
    ZIP_URL="${DOWNLOAD_BASE}/${VERSION}/${ZIP_NAME}"
    log "downloading ${ZIP_URL}"
    curl -fL --retry 3 --output "$CACHE_DIR/$ZIP_NAME.part" "$ZIP_URL"
    mv "$CACHE_DIR/$ZIP_NAME.part" "$CACHE_DIR/$ZIP_NAME"
    ZIP_PATH="$CACHE_DIR/$ZIP_NAME"
fi

unzip -tq "$ZIP_PATH" >/dev/null 2>&1 || die "archive is corrupted: ${ZIP_PATH}"

TMP_DIR="$(mktemp -d "$CACHE_DIR/unpack.XXXXXX")"
cleanup() {
    rm -rf "$TMP_DIR"
    rm -f "$CACHE_DIR/$ZIP_NAME.part"
}
trap cleanup EXIT

log "unpacking ${ZIP_PATH}"
unzip -q "$ZIP_PATH" -d "$TMP_DIR"

SRC="$TMP_DIR"
if [ ! -d "$SRC/core" ]; then
    found="$(find "$TMP_DIR" -maxdepth 3 -type d -name core -print -quit)"
    [ -n "$found" ] || die "archive has no core/ directory"
    SRC="$(dirname "$found")"
fi

copy_dir_contents() {
    local src="$1" dst="$2"
    [ -d "$src" ] || die "missing directory in archive: ${src}"
    mkdir -p "$dst"
    cp -a "$src/." "$dst/"
}

copy_core() {
    copy_dir_contents "$SRC/core" "$ROOT/core"
}

copy_setup() {
    [ -d "$SRC/setup" ] || die "archive has no setup/ directory"
    rm -rf "$ROOT/setup"
    cp -a "$SRC/setup" "$ROOT/setup"
}

copy_traditional_layout() {
    copy_dir_contents "$SRC/manager" "$ROOT/$MANAGER_DIR"
    copy_dir_contents "$SRC/connectors" "$ROOT/$CONNECTORS_DIR"
    local file
    for file in index.php config.core.php ht.access; do
        if [ -f "$SRC/$file" ]; then
            cp -a "$SRC/$file" "$ROOT/$file"
        fi
    done
}

patch_config_key() {
    local file="$1"
    [ -f "$file" ] || return 0
    if grep -q "MODX_CONFIG_KEY" "$file"; then
        sed -i.bak -E "s/define[[:space:]]*\([[:space:]]*'MODX_CONFIG_KEY'[[:space:]]*,[[:space:]]*'[^']*'[[:space:]]*\)/define('MODX_CONFIG_KEY', '${CONFIG_KEY}')/" "$file"
        rm -f "$file.bak"
    fi
}

patch_config_keys() {
    patch_config_key "$ROOT/setup/includes/config.core.php"
    patch_config_key "$ROOT/setup/config.core.php"
    patch_config_key "$ROOT/config.core.php"
    patch_config_key "$ROOT/$MANAGER_DIR/config.core.php"
    patch_config_key "$ROOT/$CONNECTORS_DIR/config.core.php"
}

set_env_var() {
    local key="$1" value="$2" file="$ROOT/.env"
    if grep -qE "^${key}=" "$file"; then
        sed -i.bak -E "s|^${key}=.*|${key}=${value}|" "$file"
    elif grep -qE "^# *${key}=" "$file"; then
        sed -i.bak -E "s|^# *${key}=.*|${key}=${value}|" "$file"
    else
        printf '\n%s=%s\n' "$key" "$value" >>"$file"
    fi
    rm -f "$file.bak"
}

write_resolved_version() {
    local resolved
    resolved="$(core_version)"
    [ -n "$resolved" ] || return 0
    printf '%s\n' "$resolved" >"$ROOT/.modx-version"
    set_env_var MODX_VERSION_RESOLVED "$resolved"
    log "core version: ${resolved}"
}

case "$MODE" in
    setup)
        copy_setup
        ;;
    install|force)
        copy_core
        if [ "$DISTRIBUTION" = "traditional" ]; then
            copy_traditional_layout
        fi
        if [ -d "$SRC/setup" ]; then
            copy_setup
        elif [ "$MODE" = "install" ]; then
            die "archive has no setup/ directory"
        fi
        ;;
esac

patch_config_keys
write_resolved_version

log "done (mode=${MODE}, version=${VERSION}, distribution=${DISTRIBUTION})"
