#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"

log() { printf '[first-run] %s\n' "$*"; }
die() { printf '[first-run] ERROR: %s\n' "$*" >&2; exit 1; }

[ -f .env ] || die ".env not found"
# shellcheck disable=SC1091
set -a
. ./.env
set +a

CONFIG_KEY="${MODX_CONFIG_KEY:-config}"
MANAGER_DIR="${MODX_MANAGER_DIR:-manager}"
CONNECTORS_DIR="${MODX_CONNECTORS_DIR:-connectors}"
TOOLS="$STARTER_ROOT/tools"
PACKAGES_DIR="$STARTER_ROOT/packages"

[ -d core ] || die "core/ missing; run modx-starter/tools/fetch-modx.sh first"

patch_config_key() {
    local file="$1"
    [ -f "$file" ] || return 0
    if grep -q "MODX_CONFIG_KEY" "$file"; then
        sed -i.bak -E "s/define[[:space:]]*\([[:space:]]*'MODX_CONFIG_KEY'[[:space:]]*,[[:space:]]*'[^']*'[[:space:]]*\)/define('MODX_CONFIG_KEY', '${CONFIG_KEY}')/" "$file"
        rm -f "$file.bak"
    fi
}

patch_config_keys() {
    patch_config_key "setup/includes/config.core.php"
    patch_config_key "setup/config.core.php"
    patch_config_key "config.core.php"
    patch_config_key "${MANAGER_DIR}/config.core.php"
    patch_config_key "${CONNECTORS_DIR}/config.core.php"
}

ensure_htaccess() {
    if [ ! -f .htaccess ] && [ -f ht.access ]; then
        cp ht.access .htaccess
        log "created .htaccess from ht.access"
    fi
    if [ -d core ] && [ ! -f core/.htaccess ] && [ -f core/ht.access ]; then
        cp core/ht.access core/.htaccess
        log "created core/.htaccess from core/ht.access"
    fi
}

apply_seo_redirects() {
    if php "$TOOLS/patch-htaccess.php"; then
        log "applied SEO redirects to ht.access/.htaccess"
    else
        log "WARNING: could not apply SEO redirects to ht.access/.htaccess"
    fi
}

ensure_writable_dirs() {
    local dirs=(
        "core/cache"
        "core/cache/${CONFIG_KEY}/setup"
        "core/config"
        "core/export"
        "core/import"
        "core/packages"
        "assets/components"
    )
    local dir
    for dir in "${dirs[@]}"; do
        mkdir -p "$dir"
    done
    chmod -R u+rwX,g+rwX,o+rwX core/cache core/config core/export core/import core/packages assets/components 2>/dev/null || true
    log "ensured writable dirs"
}

wait_for_mysql() {
    log "waiting for MySQL at ${MYSQL_HOST:-db}..."
    local i=0
    until php -r '
        $h = getenv("MYSQL_HOST") ?: "db";
        $d = getenv("MYSQL_DATABASE") ?: "modx_starter";
        $u = getenv("MYSQL_USER") ?: "modx_starter";
        $p = getenv("MYSQL_PASSWORD") ?: "modx_starter_local";
        try {
            new PDO("mysql:host={$h};dbname={$d};charset=utf8mb4", $u, $p, [PDO::ATTR_TIMEOUT => 2]);
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    '; do
        i=$((i + 1))
        [ "$i" -ge 60 ] && die "MySQL not ready after 60s"
        sleep 1
    done
    log "MySQL is ready"
}

ensure_setup() {
    if [ -f setup/index.php ]; then
        return 0
    fi
    [ -d core ] || die "core/ missing; run modx-starter/tools/fetch-modx.sh first"
    log "runtime setup/ missing; delivering with tools/fetch-modx.sh --setup"
    bash "$TOOLS/fetch-modx.sh" --setup
    [ -f setup/index.php ] || die "setup/index.php is still missing"
}

install_modx() {
    if [ -f "core/config/${CONFIG_KEY}.inc.php" ]; then
        log "MODX already installed (core/config/${CONFIG_KEY}.inc.php present)"
        return 0
    fi

    ensure_setup
    patch_config_keys

    log "generating setup/config.xml"
    php "$TOOLS/generate-setup-config.php"

    log "running MODX CLI install"
    set +e
    php setup/index.php --installmode=new --config=setup/config.xml
    local status=$?
    set -e

    [ -f "core/config/${CONFIG_KEY}.inc.php" ] \
        || die "MODX install failed (missing core/config/${CONFIG_KEY}.inc.php, php exit=${status})"

    local file
    for file in \
        "${MANAGER_DIR}/index.php" \
        "${MANAGER_DIR}/config.core.php" \
        "${CONNECTORS_DIR}/index.php" \
        "${CONNECTORS_DIR}/config.core.php"; do
        [ -f "$file" ] || die "install incomplete: missing ${file}"
    done

    log "MODX installed"
}

remove_runtime_setup() {
    if [ -d setup ]; then
        rm -rf setup
        log "removed runtime setup/"
    fi
}

run_next_steps() {
    shopt -s nullglob
    local packages=("$PACKAGES_DIR"/*.transport.zip)
    shopt -u nullglob

    if [ "${#packages[@]}" -gt 0 ]; then
        log "installing extras from packages/"
        php "$TOOLS/install-extras.php"
    else
        log "packages/ is empty; extras skipped"
    fi

    log "importing static elements"
    if ! php "$TOOLS/modx-sync-static-elements.php" --no-delete --clear-cache; then
        die "static elements sync failed"
    fi

    log "running site bootstrap"
    if ! php "$TOOLS/site-bootstrap.php"; then
        die "site bootstrap failed"
    fi

    log "running post-install"
    if ! php "$TOOLS/post-install.php"; then
        die "post-install failed"
    fi

    log "cache cleared by bootstrap/post-install"
}

ensure_htaccess
ensure_writable_dirs
wait_for_mysql
install_modx
ensure_htaccess
apply_seo_redirects
remove_runtime_setup
run_next_steps

log "done"
