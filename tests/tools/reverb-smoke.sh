#!/bin/sh
set -eu

# Run only inside the existing isolated Compose test service. Never source production .env.
test "${APP_ENV:-}" = testing
test "${DB_HOST:-}" = mysql-test
test "${DB_DATABASE:-}" = atorit_test

export BROADCAST_DRIVER=pusher
export PUSHER_APP_ID=reverb-ci-app
export PUSHER_APP_KEY=reverb-ci-key
export PUSHER_APP_SECRET=reverb-ci-secret
export PUSHER_APP_CLUSTER=eu
export PUSHER_HOST=127.0.0.1
export PUSHER_PORT=8080
export PUSHER_SCHEME=http
export PUSHER_API_HOST=127.0.0.1
export PUSHER_API_PORT=8080
export PUSHER_API_SCHEME=http
export REVERB_SERVER_HOST=127.0.0.1
export REVERB_SERVER_PORT=8080
export REVERB_ALLOWED_ORIGINS=atorit.test
export REVERB_SCALING_ENABLED=false
export CACHE_DRIVER=array
export CACHE_STORE=array
export QUEUE_CONNECTION=sync

log="$(mktemp)"
php artisan reverb:start --host=127.0.0.1 --port=8080 >"$log" 2>&1 &
server=$!
cleanup() {
    code=$?
    kill "$server" 2>/dev/null || true
    wait "$server" 2>/dev/null || true
    if [ "$code" -ne 0 ]; then cat "$log"; fi
    rm -f "$log"
}
trap cleanup EXIT
trap 'exit 1' INT TERM

# Wait for the process to bind, but fail quickly if it exits.
i=0
until php -r '$s = @stream_socket_client("tcp://127.0.0.1:8080", $errno, $errstr, 0.2); if (!$s) exit(1); fclose($s);'; do
    kill -0 "$server"
    i=$((i + 1))
    test "$i" -lt 50
    sleep 0.2
done

php tests/tools/reverb-smoke.php
