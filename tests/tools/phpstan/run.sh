#!/bin/bash
# PHPStan/Larastan in the isolated test container.
#
#   bash tests/tools/phpstan/run.sh                 report new errors
#   bash tests/tools/phpstan/run.sh --baseline      rewrite phpstan-baseline.neon (review the diff)
#   bash tests/tools/phpstan/run.sh --install       fill the Docker volume from composer.lock (needs internet)
set -e
cd "$(dirname "$0")/../../.."

VOLUME=atorit-phpstan
PROJECT=${IMPACT_PROJECT:-atorit-impact}

if [ "$1" = --install ]; then
    docker volume create "$VOLUME" > /dev/null
    CACHE_ARGS=()
    if [ -n "${ATORIT_COMPOSER_CACHE_DIR:-}" ]; then
        mkdir -p "$ATORIT_COMPOSER_CACHE_DIR"
        CACHE_ARGS=(-v "$ATORIT_COMPOSER_CACHE_DIR:/composer-cache" -e COMPOSER_CACHE_DIR=/composer-cache)
    fi
    docker run --rm "${CACHE_ARGS[@]+"${CACHE_ARGS[@]}"}" \
        -v "$PWD/tests/tools/phpstan/composer.json:/opt/phpstan/composer.json:ro" \
        -v "$PWD/tests/tools/phpstan/composer.lock:/opt/phpstan/composer.lock:ro" \
        -v "$VOLUME:/opt/phpstan/vendor" \
        -w /opt/phpstan atorit-php83:latest \
        composer install --no-interaction --no-progress
    # composer leaves the empty mount point behind
    rmdir tests/tools/phpstan/vendor 2> /dev/null || true
    exit 0
fi

if ! docker volume inspect "$VOLUME" > /dev/null 2>&1; then
    echo "PHPStan is not installed. Run: bash tests/tools/phpstan/run.sh --install" >&2
    exit 3
fi

EXTRA=()
if [ "$1" = --baseline ]; then
    EXTRA=(--generate-baseline=phpstan-baseline.neon --allow-empty-baseline)
    shift
fi

exec docker compose --env-file .env.testing -f docker-compose.test.yml -p "$PROJECT" \
    run --rm -T --no-deps -v "$VOLUME:/opt/phpstan/vendor:ro" php \
    php /opt/phpstan/vendor/bin/phpstan analyse --no-progress --memory-limit=1G ${EXTRA[@]+"${EXTRA[@]}"} "$@"
