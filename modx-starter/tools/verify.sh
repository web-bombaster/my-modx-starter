#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib.sh
. "$SCRIPT_DIR/lib.sh"
starter_init "$0"
ROOT="$PROJECT_ROOT"
cd "$ROOT"

fail=0
ok() { printf '[verify] ok: %s\n' "$*"; }
bad() { printf '[verify] FAIL: %s\n' "$*" >&2; fail=1; }
warn() { printf '[verify] warn: %s\n' "$*"; }

check_file() {
    if [ -e "$1" ]; then
        ok "$1"
    else
        bad "$1 missing"
    fi
}

lint_php() {
    local out
    if command -v php >/dev/null 2>&1; then
        out="$(php "$STARTER_REL/tools/verify-php-lint.php" 2>&1)" || true
    elif command -v dl >/dev/null 2>&1; then
        out="$(dl exec "php ${STARTER_REL}/tools/verify-php-lint.php" 2>&1)" || true
    else
        return 2
    fi
    if printf '%s' "$out" | grep -q '^\[lint\] ERROR'; then
        printf '%s\n' "$out" >&2
        return 1
    fi
    if printf '%s' "$out" | grep -qiE 'No such container|Cannot connect|permission denied|command not found'; then
        return 2
    fi
    return 0
}

run_manifest() {
    if command -v php >/dev/null 2>&1; then
        php "$STARTER_REL/tools/verify-manifest.php"
    elif command -v dl >/dev/null 2>&1; then
        dl exec "php ${STARTER_REL}/tools/verify-manifest.php"
    else
        return 2
    fi
}

if [ ! -f .env ]; then
    bad ".env not found; run cp ${STARTER_REL}/.env.example .env"
    exit "$fail"
fi

# shellcheck disable=SC1091
set -a
. ./.env
set +a

# Прод-архив (prepare-deploy.sh) не содержит локальной обвязки разработки:
# там проверяем только то, что нужно для работы сайта и деплоя.
check_file "$STARTER_ROOT/.env.example"
if [ "${APP_ENV:-local}" = "prod" ]; then
    check_file "$STARTER_ROOT/.htaccess"
    check_file "$STARTER_ROOT/tools/lib.sh"
    check_file "$STARTER_ROOT/tools/site-bootstrap.php"
    check_file "$STARTER_ROOT/tools/verify.php"
    check_file "$STARTER_ROOT/tools/verify-manifest.php"
    check_file "$STARTER_ROOT/tools/verify-php-lint.php"
    check_file "$STARTER_ROOT/tools/patch-htaccess.php"
    check_file "$STARTER_ROOT/tools/deploy-prod.php"
    check_file "$STARTER_ROOT/tools/bootstrap/roots.php"
    check_file assets/static/elements/manifest.json
    check_file assets/static/.htaccess
else
    check_file .gitignore
    check_file start-local.sh
    check_file "$STARTER_ROOT/tools/fetch-modx.sh"
    check_file "$STARTER_ROOT/tools/first-run.sh"
    check_file "$STARTER_ROOT/tools/generate-setup-config.php"
    check_file "$STARTER_ROOT/tools/install-extras.php"
    check_file "$STARTER_ROOT/tools/modx-sync-static-elements.php"
    check_file "$STARTER_ROOT/tools/post-install.php"
    check_file "$STARTER_ROOT/tools/site-bootstrap.php"
    check_file "$STARTER_ROOT/tools/verify.php"
    check_file "$STARTER_ROOT/tools/verify-manifest.php"
    check_file "$STARTER_ROOT/tools/verify-php-lint.php"
    check_file "$STARTER_ROOT/tools/patch-htaccess.php"
    check_file "$STARTER_ROOT/tools/deploy-prod.php"
    check_file "$STARTER_ROOT/tools/prepare-deploy.sh"
    check_file "$STARTER_ROOT/tools/status.sh"
    check_file "$STARTER_ROOT/tools/reset.sh"
    check_file assets/static/elements/manifest.json
    check_file assets/static/.htaccess

    for rule in '.env' 'core/cache/' '/setup/' '.modx-version'; do
        if grep -qF "$rule" .gitignore; then
            ok ".gitignore has $rule"
        else
            bad ".gitignore misses $rule"
        fi
    done
fi

if [ -f .htaccess ]; then
    if grep -q "starter:seo-redirects" .htaccess; then
        ok "SEO redirects in .htaccess"
    else
        warn "SEO redirects not in .htaccess (run: php ${STARTER_REL}/tools/patch-htaccess.php)"
    fi
fi

if lint_php; then
    ok "PHP syntax"
else
    lint_status=$?
    if [ "$lint_status" -eq 2 ]; then
        warn "PHP lint skipped (php/dl unavailable or containers not running)"
    else
        bad "PHP syntax errors"
    fi
fi

if [ -f assets/js/site.js ]; then
    if command -v node >/dev/null 2>&1; then
        if node --check assets/js/site.js >/dev/null 2>&1; then
            ok "JS syntax (site.js)"
        else
            bad "JS syntax errors (site.js)"
        fi
    else
        warn "JS syntax check skipped (node unavailable)"
    fi
fi

manifest_out="$(run_manifest 2>&1)" && manifest_status=0 || manifest_status=$?
if printf '%s' "$manifest_out" | grep -q '^\[manifest\] ERROR'; then
    bad "manifest.json"
    printf '%s\n' "$manifest_out" >&2
elif [ "$manifest_status" -eq 2 ] || printf '%s' "$manifest_out" | grep -qiE 'No such container|Cannot connect'; then
    warn "manifest.json check skipped (php/dl unavailable)"
elif [ "$manifest_status" -ne 0 ]; then
    bad "manifest.json"
    printf '%s\n' "$manifest_out" >&2
else
    ok "manifest.json"
fi

if [ "${APP_ENV:-local}" = "prod" ] && [ "${ADMIN_PASSWORD:-}" = "admin123" ]; then
    warn "APP_ENV=prod with default ADMIN_PASSWORD=admin123; change it"
fi

CONFIG_KEY="${MODX_CONFIG_KEY:-config}"
MANAGER_DIR="${MODX_MANAGER_DIR:-manager}"
CONNECTORS_DIR="${MODX_CONNECTORS_DIR:-connectors}"
RESOURCE_MEDIA_ROOT="${RESOURCE_MEDIA_ROOT:-assets/resourcefiles/}"
RESOURCE_MEDIA_ROOT="${RESOURCE_MEDIA_ROOT%/}"
CONFIG_FILE="core/config/${CONFIG_KEY}.inc.php"
INSTALLED=0
[ -f "$CONFIG_FILE" ] && INSTALLED=1

if [ "$INSTALLED" = "1" ]; then
    ok "MODX installed ($CONFIG_FILE)"
else
    bad "MODX is not installed ($CONFIG_FILE missing); run ./start-local.sh"
fi

core_version() {
    local file="core/docs/version.inc.php" version major minor
    [ -f "$file" ] || return 0
    version="$(grep -m1 "\\['version'\\]" "$file" | sed -E "s/.*'([^']+)'.*/\1/")"
    major="$(grep -m1 "\\['major_version'\\]" "$file" | sed -E "s/.*'([^']+)'.*/\1/")"
    minor="$(grep -m1 "\\['minor_version'\\]" "$file" | sed -E "s/.*'([^']+)'.*/\1/")"
    [ -n "$version" ] || return 0
    printf '%s' "$version"
    [ -n "$major" ] && printf '.%s' "$major"
    [ -n "$minor" ] && printf '.%s' "$minor"
}

expected_version="${MODX_VERSION_RESOLVED:-}"
if [ -z "$expected_version" ] && [ -f .modx-version ]; then
    expected_version="$(tr -d '[:space:]' < .modx-version)"
fi
actual_version="$(core_version)"
if [ -n "$expected_version" ] && [ -n "$actual_version" ]; then
    if [ "$expected_version" = "$actual_version" ]; then
        ok "MODX version $actual_version"
    else
        bad "MODX version mismatch: expected $expected_version, got $actual_version"
    fi
elif [ -n "$actual_version" ]; then
    warn "MODX version $actual_version (MODX_VERSION_RESOLVED/.modx-version absent)"
fi

if [ "$INSTALLED" = "1" ]; then
    for file in "config.core.php" "${MANAGER_DIR}/config.core.php" "${CONNECTORS_DIR}/config.core.php"; do
        if [ ! -f "$file" ]; then
            bad "config missing: $file"
            continue
        fi
        if grep -qE '(/var/www/|/home/|/Users/|[A-Za-z]:\\)' "$file"; then
            bad "absolute path in $file"
        else
            ok "portable paths: $file"
        fi
        if grep -qE "MODX_CORE_PATH.*(__DIR__|dirname)" "$file"; then
            ok "MODX_CORE_PATH portable: $file"
        else
            bad "MODX_CORE_PATH is not __DIR__/dirname in $file"
        fi
        if grep -q "MODX_CONFIG_KEY.*${CONFIG_KEY}" "$file"; then
            ok "MODX_CONFIG_KEY matches: $file"
        else
            bad "MODX_CONFIG_KEY mismatch in $file"
        fi
    done

    if [ ! -f "$CONFIG_FILE" ]; then
        bad "config missing: $CONFIG_FILE"
    else
        if grep -qE '(/var/www/|/home/|/Users/|[A-Za-z]:\\)' "$CONFIG_FILE"; then
            bad "absolute path in $CONFIG_FILE"
        else
            ok "portable paths: $CONFIG_FILE"
        fi
        if grep -qE '\$modx_base_path\s*=\s*dirname\(__DIR__, 2\)' "$CONFIG_FILE" && grep -qE '\$modx_core_path\s*=\s*dirname\(__DIR__, 2\)' "$CONFIG_FILE"; then
            ok "core config paths are portable"
        else
            bad "core config paths are not dirname(__DIR__, 2)"
        fi
    fi
fi

for file in core/.htaccess assets/static/.htaccess "${RESOURCE_MEDIA_ROOT}/.htaccess"; do
    if [ ! -f "$file" ]; then
        bad "$file missing"
        continue
    fi
    case "$file" in
        core/.htaccess|assets/static/.htaccess)
            if grep -qE 'Require all denied|Deny from all' "$file"; then
                ok "$file denies access"
            else
                bad "$file has no deny rule"
            fi
            ;;
        *)
            if grep -qE 'php|phtml|phar' "$file"; then
                ok "$file denies PHP execution"
            else
                bad "$file does not deny PHP execution"
            fi
            ;;
    esac
done

if [ -d "$RESOURCE_MEDIA_ROOT" ]; then
    ok "RESOURCE_MEDIA_ROOT exists"
    if [ -w "$RESOURCE_MEDIA_ROOT" ]; then
        ok "RESOURCE_MEDIA_ROOT writable"
    else
        bad "RESOURCE_MEDIA_ROOT is not writable"
    fi
else
    bad "RESOURCE_MEDIA_ROOT missing: $RESOURCE_MEDIA_ROOT"
fi

if [ "${VERIFY_SKIP_GIT:-0}" = "1" ]; then
    warn "git checks skipped (VERIFY_SKIP_GIT=1)"
elif [ "${APP_ENV:-local}" = "prod" ] && ! [ -d .git ]; then
    warn "git checks skipped (prod archive without .git)"
elif git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
    for path in core "$MANAGER_DIR" "$CONNECTORS_DIR"; do
        if [ -n "$(git ls-files -- "$path" | head -1)" ]; then
            ok "tracked in git: $path"
        else
            bad "not tracked in git: $path"
        fi
    done
    forbidden="$(git ls-files | grep -E '^(setup/|core/config/.*\.inc\.php$|core/cache/|\.env$|dumps/.*\.sql$)' || true)"
    if [ -z "$forbidden" ]; then
        ok "git has no setup/config/cache/.env/dumps"
    else
        bad "git tracks forbidden files: $(printf '%s' "$forbidden" | tr '\n' ' ')"
    fi
else
    bad "not a git repository"
fi

if [ "${VERIFY_SKIP_MODX:-0}" = "1" ]; then
    warn "MODX checks skipped (VERIFY_SKIP_MODX=1)"
elif [ "$INSTALLED" = "1" ]; then
    if command -v dl >/dev/null 2>&1; then
        if dl exec "php ${STARTER_REL}/tools/verify.php"; then
            ok "verify.php"
        else
            bad "verify.php reported failures"
        fi
    elif command -v php >/dev/null 2>&1; then
        if php "$STARTER_REL/tools/verify.php"; then
            ok "verify.php"
        else
            bad "verify.php reported failures"
        fi
    else
        bad "cannot run verify.php (dl/php not found)"
    fi
fi

if [ "${VERIFY_SKIP_HTTP:-0}" = "1" ]; then
    warn "HTTP checks skipped (VERIFY_SKIP_HTTP=1)"
elif [ -z "${HTTP_HOST:-}" ] && [ -z "${VERIFY_URL:-}" ]; then
    warn "HTTP checks skipped (HTTP_HOST/VERIFY_URL not set)"
elif ! command -v curl >/dev/null 2>&1; then
    bad "curl not found for HTTP checks"
else
    scheme="${VERIFY_SCHEME:-https}"
    if [ -z "${VERIFY_SCHEME:-}" ] && [ -z "${VERIFY_URL:-}" ]; then
        if ! curl -sS -o /dev/null --max-time 10 "https://${HTTP_HOST}/" 2>/dev/null; then
            if curl -ksS -o /dev/null --max-time 10 "https://${HTTP_HOST}/" 2>/dev/null; then
                warn "HTTPS certificate is not trusted; using HTTP for checks (set VERIFY_SCHEME=https to force)"
            else
                warn "HTTPS is not reachable; using HTTP for checks"
            fi
            scheme="http"
        fi
    fi
    base="${VERIFY_URL:-${scheme}://${HTTP_HOST}/}"
    base="${base%/}/"

    http_code() {
        local out
        out="$(curl -sS -o /dev/null -w '%{http_code}' --max-time 15 "$1" 2>/dev/null || true)"
        printf '%s' "${out:-000}"
    }
    http_redirect() {
        local out
        out="$(curl -sS -o /dev/null -w '%{http_code} %{redirect_url}' --max-time 15 "$1" 2>/dev/null || true)"
        printf '%s' "${out:-000 }"
    }

    code="$(http_code "${base}")"
    if [ "$code" = "200" ]; then ok "HTTP / -> 200"; else bad "HTTP / -> $code"; fi

    code="$(http_code "${base}robots.txt")"
    if [ "$code" = "200" ]; then ok "HTTP /robots.txt -> 200"; else bad "HTTP /robots.txt -> $code"; fi
    robots_headers="$(curl -sSI --max-time 15 "${base}robots.txt" 2>/dev/null || true)"
    if printf '%s' "$robots_headers" | grep -qiE '^content-type:.*text/plain'; then
        ok "robots.txt content-type text/plain"
    else
        bad "robots.txt content-type is not text/plain"
    fi
    robots_body="$(curl -sS --max-time 15 "${base}robots.txt" 2>/dev/null || true)"
    if printf '%s' "$robots_body" | grep -qF "/${MANAGER_DIR}/" && printf '%s' "$robots_body" | grep -qF "/${CONNECTORS_DIR}/"; then
        ok "robots.txt closes manager/connectors"
    else
        bad "robots.txt does not close manager/connectors"
    fi

    code="$(http_code "${base}sitemap.xml")"
    if [ "$code" = "200" ]; then ok "HTTP /sitemap.xml -> 200"; else bad "HTTP /sitemap.xml -> $code"; fi
    sitemap_headers="$(curl -sSI --max-time 15 "${base}sitemap.xml" 2>/dev/null || true)"
    if printf '%s' "$sitemap_headers" | grep -qiE '^content-type:.*application/xml'; then
        ok "sitemap.xml content-type application/xml"
    else
        bad "sitemap.xml content-type is not application/xml"
    fi
    sitemap_body="$(curl -sS --max-time 15 "${base}sitemap.xml" 2>/dev/null || true)"
    if printf '%s' "$sitemap_body" | head -1 | grep -q '<?xml'; then
        ok "sitemap.xml is XML"
    else
        bad "sitemap.xml is not XML"
    fi

    code="$(http_code "${base}privacy/")"
    if [ "$code" = "200" ]; then ok "HTTP /privacy/ -> 200"; else bad "HTTP /privacy/ -> $code"; fi

    code="$(http_code "${base}${MANAGER_DIR}/")"
    if [ "$code" = "200" ]; then ok "HTTP /${MANAGER_DIR}/ -> 200"; else bad "HTTP /${MANAGER_DIR}/ -> $code"; fi
    code="$(http_code "${base}${CONNECTORS_DIR}/")"
    if [ "$code" = "404" ]; then bad "HTTP /${CONNECTORS_DIR}/ -> 404"; else ok "HTTP /${CONNECTORS_DIR}/ -> $code"; fi
    code="$(http_code "${base}manager/")"
    if [ "$code" = "404" ]; then ok "HTTP /manager/ -> 404"; else bad "HTTP /manager/ -> $code"; fi
    code="$(http_code "${base}connectors/")"
    if [ "$code" = "404" ]; then ok "HTTP /connectors/ -> 404"; else bad "HTTP /connectors/ -> $code"; fi

    read -r code location <<<"$(http_redirect "${base}privacy")"
    if [ "$code" = "301" ] && printf '%s' "$location" | grep -q "/privacy/$"; then
        ok "HTTP /privacy -> 301 /privacy/"
    else
        bad "HTTP /privacy -> $code $location"
    fi
    code="$(http_code "${base}privacy.html")"
    if [ "$code" = "301" ] || [ "$code" = "404" ]; then
        ok "HTTP /privacy.html -> $code"
    else
        bad "HTTP /privacy.html -> $code"
    fi

    for path in index.php index.html; do
        read -r code location <<<"$(http_redirect "${base}${path}")"
        if [ "$code" = "301" ]; then
            ok "HTTP /${path} -> 301"
        else
            bad "HTTP /${path} -> ${code} ${location}"
        fi
    done
    read -r code location <<<"$(http_redirect "${base}Privacy/")"
    if [ "$code" = "301" ] && printf '%s' "$location" | grep -q "/privacy/"; then
        ok "HTTP /Privacy/ -> 301 /privacy/"
    else
        bad "HTTP /Privacy/ -> ${code} ${location}"
    fi

    code="$(http_code "${base}?id=1")"
    if [ "$code" = "301" ]; then ok "HTTP ?id=1 -> 301"; else bad "HTTP ?id=1 -> $code"; fi

    code="$(http_code "${base}core/")"
    if [ "$code" = "403" ] || [ "$code" = "404" ]; then ok "HTTP /core/ denied"; else bad "HTTP /core/ -> $code"; fi
    code="$(http_code "${base}assets/static/elements/manifest.json")"
    if [ "$code" = "403" ] || [ "$code" = "404" ]; then ok "HTTP /assets/static/ denied"; else bad "HTTP /assets/static/ -> $code"; fi
    code="$(http_code "${base}modx-starter/")"
    if [ "$code" = "403" ] || [ "$code" = "404" ]; then ok "HTTP /modx-starter/ denied"; else bad "HTTP /modx-starter/ -> $code"; fi

    verify_test_file="${RESOURCE_MEDIA_ROOT}/verify-check.php"
    if [ -d "$RESOURCE_MEDIA_ROOT" ] && printf '<?php echo "verify";' > "$verify_test_file" 2>/dev/null; then
        code="$(http_code "${base}${verify_test_file}")"
        if [ "$code" = "403" ] || [ "$code" = "404" ]; then
            ok "HTTP RESOURCE_MEDIA_ROOT PHP denied"
        else
            bad "HTTP RESOURCE_MEDIA_ROOT PHP -> $code"
        fi
        rm -f "$verify_test_file"
    else
        warn "cannot create RESOURCE_MEDIA_ROOT verify file"
    fi
fi

if [ "$fail" -eq 0 ]; then
    printf '[verify] PASSED\n'
else
    printf '[verify] FAILED\n' >&2
fi
exit "$fail"
