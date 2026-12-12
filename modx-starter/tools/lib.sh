#!/usr/bin/env bash
# Resolve starter/project paths for isolated and legacy layouts.

starter_init() {
    local script_path="$1"
    local script_dir
    script_dir="$(cd "$(dirname "$script_path")" && pwd)"
    STARTER_ROOT="$(cd "$script_dir/.." && pwd)"
    if [ "$(basename "$STARTER_ROOT")" = "modx-starter" ]; then
        PROJECT_ROOT="$(cd "$STARTER_ROOT/.." && pwd)"
        STARTER_REL="modx-starter"
    else
        PROJECT_ROOT="$STARTER_ROOT"
        STARTER_REL="."
    fi
    ROOT="$PROJECT_ROOT"
    export STARTER_ROOT PROJECT_ROOT STARTER_REL ROOT
}
