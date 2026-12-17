#!/usr/bin/env bash
# Read-only post-deployment checks. No test accounts, writes, or database resets.
set -euo pipefail

base="${1:-${ATORIT_SMOKE_URL:-}}"
base="${base%/}"
if [[ ! "$base" =~ ^https://[A-Za-z0-9.-]+(:[0-9]+)?$ ]]; then
    echo "Configure ATORIT_SMOKE_URL as the canonical HTTPS origin (without a path)." >&2
    exit 2
fi

work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

get() {
    local path="$1" kind="$2" response code mime
    response=$(curl --silent --show-error --fail --proto '=https' \
        --connect-timeout 5 --max-time 15 --retry 2 --retry-delay 2 --retry-connrefused \
        --output "$work/body" --write-out '%{http_code} %{content_type}' "$base$path")
    code="${response%% *}"
    mime="${response#* }"
    [[ "$code" == 200 && -s "$work/body" ]] || {
        echo "Smoke failed: $path (HTTP $code or empty body)" >&2; return 1;
    }
    case "$kind:$mime" in
        html:text/html*) ;;
        css:text/css*) ;;
        js:application/javascript*|js:text/javascript*|js:application/x-javascript*) ;;
        font:*)
            local signature
            signature=$(od -An -tx1 -N4 "$work/body" | tr -d '[:space:]')
            [[ "$signature" == 00010000 || "$signature" == 4f54544f ]] || {
                echo "Smoke failed: $path (invalid font signature)" >&2; return 1;
            }
            ;;
        *) echo "Smoke failed: $path (unexpected Content-Type: $mime)" >&2; return 1 ;;
    esac
    echo "OK $path ($code)"
}

get / html
get '/login?tab=login' html
get /assets/css/style.css css
get /assets/js/app.js js
get '/assets/fonts/yekanbakh/Yekan%20Bakh%20FaNum%2004%20Regular.ttf?v=2' font
echo "Post-deployment HTTP smoke checks passed."
