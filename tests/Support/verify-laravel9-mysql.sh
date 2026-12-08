#!/usr/bin/env bash
# Laravel 9 diagnostic only. The temporary schema additions are not production
# migrations, and the synthetic options do not represent staging defaults.
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/../.."
php_bin=${ATORIT_PHP_BIN:-php}
docker_bin=${ATORIT_DOCKER_BIN:-docker}
docker_socket=${ATORIT_DOCKER_SOCKET:-$HOME/.docker/run/docker.sock}
[[ -S "$docker_socket" ]] || { echo "Set ATORIT_DOCKER_SOCKET to a local Docker socket." >&2; exit 1; }
dx() { "$docker_bin" --host "unix://$docker_socket" "$@"; }

if [[ -f bootstrap/cache/config.php || -f .env.testing ]]; then
    echo "Use an isolated checkout with no cached config or .env.testing." >&2
    exit 1
fi

# Refuse to run if PHPUnit overrides the database target.
if grep -Eq '^[[:space:]]*<(env|server)[[:space:]]+name="(DB_[A-Z_]+|DATABASE_URL)"' phpunit.xml; then
    echo "Remove the PHPUnit database override in the isolated checkout." >&2
    exit 1
fi

logs=$(mktemp -d "${TMPDIR:-/tmp}/atorit-mysql-check.XXXXXX")
echo "Verification logs: $logs"
label=laravel9
export APP_ENV=testing DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_DATABASE=atorit_verify
export DB_USERNAME=atorit_check DB_PASSWORD=local-check DATABASE_URL= DB_SOCKET=
export CACHE_DRIVER=array SESSION_DRIVER=array QUEUE_CONNECTION=sync MAIL_MAILER=array TELESCOPE_ENABLED=false
export LOG_CHANNEL=stderr
export APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=
db_container=
cleanup() {
    if [[ -n "$db_container" ]]; then dx stop "$db_container" >/dev/null; fi
}
trap cleanup EXIT
  db_container=$(dx run --pull=never --rm -d -p 127.0.0.1::3306 -e MYSQL_ROOT_PASSWORD=local-root -e MYSQL_DATABASE=atorit_verify -e MYSQL_USER=atorit_check -e MYSQL_PASSWORD=local-check mysql:8.0)
  export DB_PORT="$(dx port "$db_container" 3306/tcp | awk -F: '/^127\.0\.0\.1:/ { print $2 }')"
  [[ "$DB_PORT" =~ ^[0-9]+$ ]]
  ready=false
  for attempt in {1..60}; do
    if dx exec "$db_container" mysql -h127.0.0.1 -uatorit_check -plocal-check -Datorit_verify -e 'SELECT 1' >/dev/null 2>&1; then ready=true; break; fi
    sleep 2
  done
  "$ready"
  "$php_bin" -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $d = $app["db"]->connection(); if ($d->getDriverName() !== "mysql" || $d->getConfig("host") !== "127.0.0.1" || (string) $d->getConfig("port") !== getenv("DB_PORT") || $d->getDatabaseName() !== "atorit_verify" || $d->selectOne("SELECT DATABASE() AS db")->db !== "atorit_verify") exit(1); echo "Verified isolated MySQL connection\n";' 2>"$logs/$label-bootstrap.log"
  "$php_bin" artisan --version 2>>"$logs/$label-bootstrap.log"
  "$php_bin" artisan migrate --force >"$logs/$label-migrate.log" 2>&1 || { tail -30 "$logs/$label-migrate.log"; exit 1; }
  printf 'Migrations completed: '; grep -cE '^  20[0-9]{2}_.+DONE' "$logs/$label-migrate.log"
  "$php_bin" artisan tinker --execute='\Illuminate\Support\Facades\DB::table("games")->insert(["name" => "Fixture Game", "faName" => "Fixture Game", "slug" => "fixture-game", "publish" => 1]);' >"$logs/$label-seed.log" 2>&1
  dx exec "$db_container" mysql -h127.0.0.1 -uatorit_check -plocal-check -Datorit_verify -e 'ALTER TABLE chats ADD COLUMN creator_id BIGINT UNSIGNED NULL, ADD COLUMN receiver_id BIGINT UNSIGNED NULL; ALTER TABLE orders ADD COLUMN wallet_used BIGINT NOT NULL DEFAULT 0;'
  "$php_bin" artisan db:seed --class='Database\Seeders\OptionsSeeder' --force >"$logs/$label-options.log" 2>&1 || { tail -25 "$logs/$label-options.log"; exit 1; }
  dx exec -i "$db_container" mysql -h127.0.0.1 -uatorit_check -plocal-check -Datorit_verify <<'SQL'
INSERT IGNORE INTO options (`key`,`value`) VALUES ('regularCapacity','100'),('VIPCapacity','500'),('regularEntryPrice','1000000'),('VIPEntryPrice','1000000'),('regularMaxAwards','10000000'),('VIPMaxAwards','10000000');
INSERT INTO users (username,password) VALUES ('atorit-fixture-menu-owner','not-a-login');
SET @fixture_user=LAST_INSERT_ID();
INSERT INTO lists (name,menu_id,user_id) VALUES ('Main menu','main-menu',@fixture_user),('Quick access','quick-access',@fixture_user),('User access','user-access',@fixture_user);
SQL
  test_exit=0
  "$php_bin" vendor/bin/phpunit --do-not-cache-result >"$logs/$label-tests.log" 2>&1 || test_exit=$?
  grep -E '^([0-9]+\) Tests\\|Tests: |OK \(|ERRORS!|FAILURES!)' "$logs/$label-tests.log" || true
  echo "PHPUnit exit $test_exit"
  exit "$test_exit"
