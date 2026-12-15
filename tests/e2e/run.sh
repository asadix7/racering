#!/bin/bash
# Browser tests (screenshots, console/network crawl, critical journeys). Needs only Docker.
#
#   bash tests/e2e/run.sh                       run everything (`bin/impact full` does this)
#   bash tests/e2e/run.sh --update-snapshots    accept the current screenshots and console results
#   bash tests/e2e/run.sh --project=journeys    any other Playwright option is passed through
#
# Results go to $IMPACT_RUN_DIR (default build/e2e/<timestamp>): junit-e2e.xml and e2e/*-diff.png.
# The site is served from the current source and the already built public/assets, on an internal
# network with its own throwaway database (atorit_e2e). Nothing is published on the host.

cd "$(dirname "$0")/../.." || exit 1
ROOT=$(pwd)
IMAGE=mcr.microsoft.com/playwright:v1.55.1-jammy
MODULES=atorit-e2e-node-modules
PROJECT=${IMPACT_E2E_PROJECT:-atorit-e2e}

UPDATE=0
for arg in "$@"; do
    case "$arg" in --update-snapshots|-u) UPDATE=1 ;; esac
done

RUN=${IMPACT_RUN_DIR:-$ROOT/build/e2e/$(date +%Y%m%d-%H%M%S)}
mkdir -p "$RUN/e2e" tests/__snapshots__ || exit 1
export E2E_RUN_DIR="$RUN"

compose() {
    docker compose --env-file .env.testing -f docker-compose.test.yml -f docker-compose.e2e.yml -p "$PROJECT" "$@"
}

[ -f .env.testing ] || { echo ".env.testing is missing" >&2; exit 1; }
[ ! -f bootstrap/cache/config.php ] || { echo "bootstrap/cache/config.php exists; a cached config ignores the test environment" >&2; exit 1; }
docker volume inspect atorit-test-vendor > /dev/null 2>&1 || { echo "PHP test dependencies are missing: run bin/test-deps" >&2; exit 1; }

# Playwright itself, kept in a Docker volume. This is the only step that needs the internet, once.
if ! docker run --rm -v "$MODULES:/m:ro" "$IMAGE" grep -q '"version": "1.55.1"' /m/@playwright/test/package.json 2>/dev/null; then
    echo "Installing Playwright into the $MODULES volume..."
    CACHE_ARGS=()
    if [ -n "${ATORIT_NPM_CACHE_DIR:-}" ]; then
        mkdir -p "$ATORIT_NPM_CACHE_DIR" || exit 1
        CACHE_ARGS=(-v "$ATORIT_NPM_CACHE_DIR:/npm-cache" -e npm_config_cache=/npm-cache)
    fi
    docker run --rm "${CACHE_ARGS[@]+"${CACHE_ARGS[@]}"}" -v "$ROOT/tests/e2e:/e2e" -v "$MODULES:/e2e/node_modules" -w /e2e "$IMAGE" npm ci --no-audit --no-fund || exit 1
fi

cleanup() { compose down --remove-orphans > /dev/null 2>&1; }
trap cleanup EXIT
trap 'exit 130' INT TERM

compose down --remove-orphans > /dev/null 2>&1
compose up -d --wait web || { compose logs --tail 40; exit 1; }
compose exec -T web php artisan migrate:fresh --seed --seeder=TestBaselineSeeder --force || exit 1

if [ $UPDATE = 1 ]; then
    # Journeys have no snapshots, so accepting only needs the screenshots and the crawl.
    compose run --rm -T playwright npx playwright test --project=visual --project=crawl "$@"
else
    compose run --rm -T playwright npx playwright test "$@"
fi
CODE=$?

if [ $CODE -ne 0 ]; then
    compose logs --no-log-prefix web 2>/dev/null | grep -E '\.(ERROR|CRITICAL):' | cut -c1-300 > "$RUN/e2e-server-errors.log"
fi
echo "Browser results: $RUN"
exit $CODE
