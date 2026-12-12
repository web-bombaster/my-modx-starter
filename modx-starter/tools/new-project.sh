#!/usr/bin/env bash
# Create a new project from the starter (isolated or legacy layout).
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
STARTER_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
if [ "$(basename "$STARTER_ROOT")" = "modx-starter" ]; then
    STARTER_PROJECT="$(cd "$STARTER_ROOT/.." && pwd)"
else
    STARTER_PROJECT="$STARTER_ROOT"
fi

TMP_DIR="$(mktemp -d "${TMPDIR:-/tmp}/new-project.XXXXXX")"
cleanup() { rm -rf "$TMP_DIR"; }
trap cleanup EXIT

log() { printf '[new-project] %s\n' "$*"; }
die() { printf '[new-project] ERROR: %s\n' "$*" >&2; exit 1; }
usage() {
    cat <<'EOF'
Usage: modx-starter/tools/new-project.sh <target-dir> [options]

Options:
  --layout <path|git-url>  Copy layout into verstka/ (git clone uses --depth 1)
  --host <domain>          Set HTTP_HOST (default: <folder>.localhost)
  --site-name <name>       Set SITE_NAME (default: folder name)
  --starter <path|url>     Starter source (default: this repository)
  --no-install             Prepare the project; do not run start-local.sh
  -h, --help               Show this help
EOF
}

TARGET=""
LAYOUT=""
HOST=""
SITE_NAME=""
STARTER_ARG=""
NO_INSTALL=0

while [ $# -gt 0 ]; do
    case "$1" in
        --layout) LAYOUT="${2:-}"; shift 2 ;;
        --host) HOST="${2:-}"; shift 2 ;;
        --site-name) SITE_NAME="${2:-}"; shift 2 ;;
        --starter) STARTER_ARG="${2:-}"; shift 2 ;;
        --no-install) NO_INSTALL=1; shift ;;
        -h|--help) usage; exit 0 ;;
        -*) die "unknown option: $1" ;;
        *)
            [ -z "$TARGET" ] || die "only one target directory is allowed"
            TARGET="$1"
            shift
            ;;
    esac
done

[ -n "$TARGET" ] || { usage; exit 1; }
command -v tar >/dev/null 2>&1 || die "tar not found"

resolve_source() {
    local source="$1"
    case "$source" in
        git@*|ssh://*|http://*|https://*|*.git)
            command -v git >/dev/null 2>&1 || die "git not found"
            local dest="$TMP_DIR/source"
            log "cloning starter: $source"
            git clone --depth 1 "$source" "$dest" >/dev/null 2>&1 || die "cannot clone starter: $source"
            printf '%s' "$dest"
            ;;
        *)
            (cd "$(dirname "$source")" && printf '%s/%s' "$(pwd)" "$(basename "$source")")
            ;;
    esac
}

if [ -n "$STARTER_ARG" ]; then
    STARTER_SRC="$(resolve_source "$STARTER_ARG")"
else
    [ -f "$STARTER_PROJECT/.detached-from-starter" ] && \
        die "current directory is a detached project; run from the starter or pass --starter"
    STARTER_SRC="$STARTER_PROJECT"
fi

if [ -d "$STARTER_SRC/modx-starter" ]; then
    SRC_LAYOUT="isolated"
    SRC_STARTER="$STARTER_SRC/modx-starter"
else
    SRC_LAYOUT="legacy"
    SRC_STARTER="$STARTER_SRC"
fi

[ -f "$SRC_STARTER/start-local.sh" ] || die "not a starter (start-local.sh missing): $STARTER_SRC"
[ -f "$SRC_STARTER/.env.example" ] || die "not a starter (.env.example missing): $STARTER_SRC"

target_parent="$(dirname "$TARGET")"
mkdir -p "$target_parent"
TARGET_ABS="$(cd "$target_parent" && pwd)/$(basename "$TARGET")"

if [ -e "$TARGET_ABS" ] && [ ! -d "$TARGET_ABS" ]; then
    die "target exists and is not a directory: $TARGET_ABS"
fi
if [ -d "$TARGET_ABS" ] && [ -n "$(find "$TARGET_ABS" -mindepth 1 -maxdepth 1 -print -quit)" ]; then
    die "target directory is not empty: $TARGET_ABS"
fi
mkdir -p "$TARGET_ABS"

log "copying starter to $TARGET_ABS (${SRC_LAYOUT} layout)"
tar -C "$STARTER_SRC" \
    --exclude='./.git' \
    --exclude='./.env' \
    --exclude='./core' \
    --exclude='./manager' \
    --exclude='./connectors' \
    --exclude='./setup' \
    --exclude='./.docker' \
    --exclude='./.cache' \
    --exclude='./.detached-from-starter' \
    --exclude='./start.log' \
    --exclude='./verify.log' \
    --exclude='./dumps/*.sql' \
    --exclude='./dumps/*.gz' \
    --exclude='./assets/components/*' \
    --exclude='./assets/resourcefiles/*' \
    --exclude='./verstka/*' \
    --exclude='./docs/tz-integration.md' \
    --exclude='./modx-starter/docs/tz-integration.md' \
    -cf - . | tar -C "$TARGET_ABS" -xf -

if [ "$SRC_LAYOUT" = "isolated" ]; then
    TARGET_STARTER="$TARGET_ABS/modx-starter"
else
    TARGET_STARTER="$TARGET_ABS"
fi

mkdir -p "$TARGET_ABS/assets/components" "$TARGET_ABS/assets/resourcefiles" "$TARGET_ABS/verstka"
touch "$TARGET_ABS/assets/components/.gitkeep" "$TARGET_ABS/assets/resourcefiles/.gitkeep" "$TARGET_ABS/verstka/.gitkeep"
if [ -f "$STARTER_SRC/assets/resourcefiles/.htaccess" ]; then
    cp "$STARTER_SRC/assets/resourcefiles/.htaccess" "$TARGET_ABS/assets/resourcefiles/.htaccess"
fi

if [ "$SRC_LAYOUT" = "isolated" ]; then
    if [ ! -f "$TARGET_ABS/start-local.sh" ]; then
        cat >"$TARGET_ABS/start-local.sh" <<'EOF'
#!/usr/bin/env bash
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
if [ ! -f "$DIR/modx-starter/start-local.sh" ]; then
    echo "start-local: modx-starter/start-local.sh not found" >&2
    exit 1
fi

exec bash "$DIR/modx-starter/start-local.sh" "$@"
EOF
    fi
fi

LAYOUT_DIR=""
if [ -n "$LAYOUT" ]; then
    case "$LAYOUT" in
        git@*|ssh://*|http://*|https://*|*.git)
            command -v git >/dev/null 2>&1 || die "git not found"
            LAYOUT_DIR="$TMP_DIR/layout"
            log "cloning layout: $LAYOUT"
            git clone --depth 1 "$LAYOUT" "$LAYOUT_DIR" >/dev/null 2>&1 || die "cannot clone layout: $LAYOUT"
            ;;
        *)
            [ -d "$LAYOUT" ] || die "layout directory not found: $LAYOUT"
            LAYOUT_DIR="$(cd "$LAYOUT" && pwd)"
            ;;
    esac
    log "copying layout to verstka/"
    tar -C "$LAYOUT_DIR" --exclude='./.git' -cf - . | tar -C "$TARGET_ABS/verstka" -xf -
fi

project_name="$(basename "$TARGET_ABS")"
default_host="$(printf '%s' "$project_name" | tr '[:upper:]' '[:lower:]' | sed -E 's/^[^a-z0-9]+//; s/[^a-z0-9.-]+/-/g')"
[ -n "$default_host" ] || default_host="project"
HOST="${HOST:-${default_host}.localhost}"
SITE_NAME="${SITE_NAME:-$project_name}"

set_env() {
    local file="$1" key="$2" value="$3"
    value="${value//\"/}"
    awk -v key="$key" -v value="$value" '
        BEGIN { FS=OFS="="; found=0 }
        $1 == key { print key "=\"" value "\""; found=1; next }
        { print }
        END { if (!found) print key "=\"" value "\"" }
    ' "$file" > "$file.tmp"
    mv "$file.tmp" "$file"
}

cp "$TARGET_STARTER/.env.example" "$TARGET_ABS/.env"
set_env "$TARGET_ABS/.env" HTTP_HOST "$HOST"
set_env "$TARGET_ABS/.env" SITE_NAME "$SITE_NAME"
chmod +x "$TARGET_ABS/start-local.sh" "$TARGET_STARTER/start-local.sh" "$TARGET_STARTER"/tools/*.sh 2>/dev/null || true

log "created: $TARGET_ABS"
log "layout: ${LAYOUT_DIR:-none}"
log "host: $HOST"
log "site name: $SITE_NAME"

if [ "$NO_INSTALL" = "1" ]; then
    doctor_rel="modx-starter/tools/doctor.sh"
    [ "$SRC_LAYOUT" = "legacy" ] && doctor_rel="tools/doctor.sh"
    cat <<EOF

Next:
  cd "$TARGET_ABS"
  ./${doctor_rel}
  ./start-local.sh
EOF
    exit 0
fi

# dl does not use Docker CLI contexts; use the Desktop socket when the
# default socket is not accessible.
if [ -z "${DOCKER_HOST:-}" ] && [ ! -w /var/run/docker.sock ]; then
    endpoint="$(docker context inspect --format '{{.Endpoints.docker.Host}}' 2>/dev/null || true)"
    if [ -n "$endpoint" ] && [ -S "${endpoint#unix://}" ]; then
        export DOCKER_HOST="$endpoint"
        log "using DOCKER_HOST=$DOCKER_HOST"
    fi
fi

log "running doctor"
if ! (cd "$TARGET_ABS" && bash "$TARGET_STARTER/tools/doctor.sh"); then
    die "doctor found blocking issues; fix them and run ./start-local.sh"
fi

log "starting installation"
(cd "$TARGET_ABS" && ./start-local.sh)
