#!/usr/bin/env bash
# Copy layout assets from verstka/ into assets/.
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"
SOURCE_DIR="$ROOT/verstka"
ASSETS_DIR="$ROOT/assets"
SWIPER_VERSION="11"
DRY_RUN=0
FORCE=0
VENDOR=1
GOOGLE_FONTS=""

# Explicit map for the project. Left side is relative to verstka/,
# right side is relative to assets/.
FILE_MAP=(
    "css/main.css:css/main.css"
    "js/common.js:js/site.js"
)
DIR_MAP=(
    "img:img"
    "fonts:fonts"
)

TMP_DIR="$(mktemp -d "${TMPDIR:-/tmp}/import-layout.XXXXXX")"
cleanup() { rm -rf "$TMP_DIR"; }
trap cleanup EXIT

ok_count=0
warn_count=0
fail_count=0
ok() { printf '[import-layout] ok: %s\n' "$*"; ok_count=$((ok_count + 1)); }
warn() { printf '[import-layout] warn: %s\n' "$*"; warn_count=$((warn_count + 1)); }
bad() { printf '[import-layout] FAIL: %s\n' "$*" >&2; fail_count=$((fail_count + 1)); }
die() { printf '[import-layout] ERROR: %s\n' "$*" >&2; exit 1; }

usage() {
    cat <<'EOF'
Usage: modx-starter/tools/import-layout.sh [options]

Copies CSS/JS/images from verstka/ to assets/ by the map in this script,
vendors Swiper, optionally vendors Google Fonts, and checks CSS url(...)
references.

Options:
  --source <dir>            Layout directory (default: verstka)
  --assets <dir>            Assets directory (default: assets)
  --swiper-version <ver>    Swiper version (default: 11)
  --no-vendor               Do not download Swiper
  --google-fonts <css-url>  Vendor Google Fonts CSS and woff2 files
  --force                   Re-download existing vendor files
  --dry-run                 Show actions without writing
  -h, --help
EOF
}

while [ $# -gt 0 ]; do
    case "$1" in
        --source) SOURCE_DIR="${2:-}"; shift 2 ;;
        --assets) ASSETS_DIR="${2:-}"; shift 2 ;;
        --swiper-version) SWIPER_VERSION="${2:-}"; shift 2 ;;
        --no-vendor) VENDOR=0; shift ;;
        --google-fonts) GOOGLE_FONTS="${2:-}"; shift 2 ;;
        --force) FORCE=1; shift ;;
        --dry-run) DRY_RUN=1; shift ;;
        -h|--help) usage; exit 0 ;;
        *) die "unknown option: $1" ;;
    esac
done

[ -d "$SOURCE_DIR" ] || die "layout directory not found: $SOURCE_DIR"
SOURCE_DIR="$(cd "$SOURCE_DIR" && pwd)"
mkdir -p "$ASSETS_DIR"
ASSETS_DIR="$(cd "$ASSETS_DIR" && pwd)"

[ -f "$SOURCE_DIR/index.html" ] || warn "verstka/index.html not found"

copy_file_map() {
    local entry src dst
    for entry in "${FILE_MAP[@]}"; do
        src="${entry%%:*}"
        dst="${entry#*:}"
        if [ ! -f "$SOURCE_DIR/$src" ]; then
            bad "missing source file: verstka/$src"
            continue
        fi
        if [ "$DRY_RUN" = "1" ]; then
            printf '[import-layout] [dry-run] copy %s -> assets/%s\n' "$src" "$dst"
            continue
        fi
        mkdir -p "$(dirname "$ASSETS_DIR/$dst")"
        cp -a "$SOURCE_DIR/$src" "$ASSETS_DIR/$dst"
        ok "copied $src -> assets/$dst"
    done
}

copy_dir_map() {
    local entry src dst
    for entry in "${DIR_MAP[@]}"; do
        src="${entry%%:*}"
        dst="${entry#*:}"
        if [ ! -d "$SOURCE_DIR/$src" ]; then
            warn "directory not found: verstka/$src (skipped)"
            continue
        fi
        if [ "$DRY_RUN" = "1" ]; then
            printf '[import-layout] [dry-run] copy %s/ -> assets/%s/\n' "$src" "$dst"
            continue
        fi
        mkdir -p "$ASSETS_DIR/$dst"
        cp -a "$SOURCE_DIR/$src/." "$ASSETS_DIR/$dst/"
        ok "copied $src/ -> assets/$dst/"
    done
}

vendor_swiper() {
    [ "$VENDOR" = "1" ] || { warn "Swiper vendoring skipped (--no-vendor)"; return; }
    command -v curl >/dev/null 2>&1 || die "curl not found for Swiper download"

    local base="https://cdn.jsdelivr.net/npm/swiper@${SWIPER_VERSION}"
    local dir="$ASSETS_DIR/vendor/swiper"
    local file
    mkdir -p "$dir"
    for file in swiper-bundle.min.css swiper-bundle.min.js; do
        if [ -s "$dir/$file" ] && [ "$FORCE" = "0" ]; then
            ok "vendor exists: swiper/$file"
            continue
        fi
        if [ "$DRY_RUN" = "1" ]; then
            printf '[import-layout] [dry-run] download %s/%s\n' "$base" "$file"
            continue
        fi
        if ! curl -fsSL "$base/$file" -o "$dir/$file"; then
            bad "cannot download Swiper: $file"
            continue
        fi
        if [ -s "$dir/$file" ]; then
            ok "vendored swiper/$file"
        else
            bad "empty vendor file: swiper/$file"
        fi
    done
}

vendor_google_fonts() {
    [ -n "$GOOGLE_FONTS" ] || return 0
    command -v curl >/dev/null 2>&1 || die "curl not found for Google Fonts"

    local css="$TMP_DIR/fonts.css"
    local out_css="$ASSETS_DIR/css/fonts.css"
    local ua="Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36"
    mkdir -p "$ASSETS_DIR/css" "$ASSETS_DIR/fonts"

    if [ "$DRY_RUN" = "1" ]; then
        printf '[import-layout] [dry-run] download Google Fonts CSS -> assets/css/fonts.css\n'
        return 0
    fi

    curl -fsSL -A "$ua" "$GOOGLE_FONTS" -o "$css" || die "cannot download Google Fonts CSS"
    local url file
    while IFS= read -r url; do
        [ -n "$url" ] || continue
        file="$(basename "${url%%\?*}")"
        if ! curl -fsSL "$url" -o "$ASSETS_DIR/fonts/$file"; then
            bad "cannot download font: $file"
            continue
        fi
        sed -i.bak "s|$url|../fonts/$file|g" "$css"
        rm -f "$css.bak"
    done < <(grep -oE "https://fonts\\.gstatic\\.com/[^)\"' ]+" "$css" 2>/dev/null | sort -u || true)

    cp "$css" "$out_css"
    ok "vendored Google Fonts -> assets/css/fonts.css"
}

check_css_assets() {
    local css raw url path abs
    local missing=0
    for css in "$ASSETS_DIR"/css/*.css; do
        [ -f "$css" ] || continue
        while IFS= read -r raw; do
            url="${raw#url(}"
            url="${url%)}"
            url="${url%\"}"; url="${url#\"}"
            url="${url%\'}"; url="${url#\'}"
            case "$url" in
                ''|data:*|http:*|https:*|//*) continue ;;
            esac
            path="${url%%[?#]*}"
            case "$path" in
                /*) abs="$ROOT$path" ;;
                *) abs="$(dirname "$css")/$path" ;;
            esac
            if command -v realpath >/dev/null 2>&1; then
                abs="$(realpath -m "$abs" 2>/dev/null || printf '%s' "$abs")"
            fi
            if [ ! -e "$abs" ]; then
                bad "missing asset referenced by $(basename "$css"): $url"
                missing=1
            fi
        done < <(grep -oE 'url\([^)]*\)' "$css" 2>/dev/null || true)
    done
    [ "$missing" = "0" ] && ok "CSS asset references"
}

copy_file_map
copy_dir_map
vendor_swiper
vendor_google_fonts
check_css_assets

printf '\n[import-layout] summary: %d ok, %d warnings, %d failures\n' "$ok_count" "$warn_count" "$fail_count"
if [ "$fail_count" -ne 0 ]; then
    exit 1
fi
