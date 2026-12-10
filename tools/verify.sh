#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

fail=0
check_file() {
    if [ -e "$1" ]; then
        printf '[verify] ok: %s\n' "$1"
    else
        printf '[verify] FAIL: %s\n' "$1" >&2
        fail=1
    fi
}

check_file .env.example
check_file .gitignore
check_file start-local.sh
check_file tools/fetch-modx.sh
check_file tools/first-run.sh
check_file tools/verify.php
check_file assets/static/elements/manifest.json
check_file assets/static/.htaccess
check_file assets/resourcefiles/.htaccess

for rule in '.env' 'core/cache/' '/setup/' '.modx-version'; do
    if grep -qF "$rule" .gitignore; then
        printf '[verify] ok: .gitignore has %s\n' "$rule"
    else
        printf '[verify] FAIL: .gitignore misses %s\n' "$rule" >&2
        fail=1
    fi
done

if [ -f .env ]; then
    printf '[verify] ok: .env present (local)\n'
else
    printf '[verify] warn: .env not found; run cp .env.example .env\n'
fi

cat <<'EOF'
[verify] TODO (stage 7):
  - dl exec "php tools/verify.php"
  - HTTP checks: site, manager, robots.txt, sitemap.xml, privacy, redirects
  - .htaccess deny checks and media-path guard
EOF

exit "$fail"
