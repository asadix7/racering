#!/usr/bin/env bash
# Audit the committed dependency graphs, not vendor/ or node_modules.
# Network access is required only to query public advisory registries.
set -euo pipefail
cd "$(dirname "$0")/../.."
root="$PWD"
out="$root/build/ci/audit"
mkdir -p "$out"
result=0
record() {
    local name="$1"
    shift
    local code=0
    "$@" > "$out/$name.json" 2> "$out/$name.stderr.log" || code=$?
    printf '%s\t%s\n' "$name" "$code" >> "$out/exit-codes.tsv"
    if [ "$code" -ne 0 ]; then
        echo "::error::$name audit returned $code (advisories, abandoned packages, or audit error); inspect reports"
        result=1
    fi
    if ! python3 -m json.tool "$out/$name.json" >/dev/null; then
        echo "::error::$name did not return a valid JSON audit report"
        result=1
    fi
}
composer_audit() {
    local project="$1"
    docker run --rm --entrypoint composer \
        --mount "type=bind,source=$project/composer.json,target=/app/composer.json,readonly" \
        --mount "type=bind,source=$project/composer.lock,target=/app/composer.lock,readonly" \
        --workdir /app composer:2 \
        audit --locked --format=json --no-interaction --no-plugins --no-scripts
}
npm_audit() {
    local project="$1"
    (cd "$project" && npm audit --package-lock-only --json --ignore-scripts --audit-level=low)
}
printf 'audit\texit_code\n' > "$out/exit-codes.tsv"
record composer-app composer_audit "$root"
record composer-phpstan composer_audit "$root/tests/tools/phpstan"
record npm-app npm_audit "$root"
record npm-playwright npm_audit "$root/tests/e2e"
cat "$out/exit-codes.tsv"
exit "$result"
