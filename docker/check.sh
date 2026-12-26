#!/usr/bin/env bash
# Run in an isolated checkout. Never use an existing database or .env.
set -euo pipefail
test ! -e .env || { echo "Use a clean checkout"; exit 1; }
export MSYS_NO_PATHCONV=1
export COMPOSE_PROJECT_NAME="finwisecheck$RANDOM$$"
export APP_IMAGE="$COMPOSE_PROJECT_NAME-app" WEB_IMAGE="$COMPOSE_PROJECT_NAME-web"
root=$(pwd)
if command -v cygpath >/dev/null; then root=$(cygpath -m "$root"); fi
docker run --rm -v "$root:/src:ro" zricethezav/gitleaks@sha256:c00b6bd0aeb3071cbcb79009cb16a60dd9e0a7c60e2be9ab65d25e6bc8abbb7f dir --redact /src
sh docker/local-env.sh
export HTTP_PORT=18081
sed -i 's/:8080$/:18081/;s/^ALLOW_REGISTRATION=false/ALLOW_REGISTRATION=true/' .env
dc() { docker compose "$@"; }
trap 'dc down -v' EXIT
dc config -q
dc build app web
docker build --target test -t "$COMPOSE_PROJECT_NAME-test" .
docker build --target browser -t "$COMPOSE_PROJECT_NAME-browser" .
docker run --rm --env-file .env -e APP_ENV=testing "$COMPOSE_PROJECT_NAME-test" sh -ec '
 composer validate --strict
 composer audit
 vendor/bin/pint --test
 vendor/bin/phpstan analyse --no-progress --memory-limit=512M'
docker run --rm "$COMPOSE_PROJECT_NAME-browser" sh -ec '
 npm audit
 npm run lint
 npm run format
 npm run typecheck
 npm test'
dc up -d --wait db redis
dc run --rm --no-deps app php artisan migrate --force
# Rebuild the empty Phase 00 schema on this disposable database only.
dc run --rm --no-deps app php artisan migrate:rollback --force
dc exec -T db psql -U postgres -d finwise -Atc "SELECT tablename FROM pg_tables WHERE schemaname='public'" | grep -x migrations
dc run --rm --no-deps app php artisan migrate --force --path=database/migrations/2026_12_25_000001_create_identity_tables.php
dc run --rm --no-deps app php artisan migrate --force --path=database/migrations/2026_12_25_000002_create_catalog.php
dc run --rm --no-deps app php artisan migrate --force --path=database/migrations/2026_12_25_000003_create_ledger.php
dc run --rm --no-deps -e FEATURE_BUDGETS_ENABLED=true app sh -ec '
 routes=$(php artisan route:list --json)
 if echo "$routes" | grep -q budgets; then exit 1; fi'
echo "Budgets absent before migration"
dc run --rm --no-deps app php artisan migrate --force
docker run --rm --env-file .env -e APP_ENV=testing -e FEATURE_BUDGETS_ENABLED=true --network "${COMPOSE_PROJECT_NAME}_data" "$COMPOSE_PROJECT_NAME-test" php artisan test tests/Budgets
dc up -d --wait --wait-timeout 90
dc exec -T app sh -ec '
 for tool in node npm composer phpize gcc make pecl git; do
   if command -v "$tool"; then exit 1; fi
 done
 test ! -d vendor/phpunit
 test ! -f .env
 php -v
 php artisan route:list'
docker run --rm --env-file .env -e APP_ENV=production "$APP_IMAGE" sh -ec '
 unset ALLOW_REGISTRATION
 routes=$(php artisan route:list --json)
 if echo "$routes" | grep -Eq "register|passkeys|_boost|_inertia"; then exit 1; fi'
echo "Production registration and development routes absent"
dc exec -T web sh -ec '! command -v node && ! command -v npm'
for service in db redis; do
  test -z "$(docker inspect --format '{{json .HostConfig.PortBindings}}' "$(dc ps -q "$service")" | tr -d '{}')"
done
backend() {
 docker run --rm --env-file .env -e APP_ENV=testing -e CACHE_STORE=array --network "${COMPOSE_PROJECT_NAME}_data" "$COMPOSE_PROJECT_NAME-test" php artisan test
}
backend
curl -fsS http://127.0.0.1:18081/ready
for service in db redis; do
 dc stop "$service"
 for path in health ready; do
   response=$(curl -sS --max-time 10 -w '%{http_code}' "http://127.0.0.1:18081/$path")
   test "$response" = '{"ready":false}503'
   echo "$path returned 503 with $service stopped"
 done
 dc up -d --wait "$service"
 curl -fsS http://127.0.0.1:18081/health
done
dc exec -T redis redis-cli set smoke persisted
dc exec -T app sh -c 'echo persisted > storage/app/private/smoke'
dc down
dc up -d --wait --wait-timeout 90
test "$(dc exec -T redis redis-cli get smoke)" = persisted
test "$(dc exec -T app cat storage/app/private/smoke)" = persisted
echo "Redis and private storage survived recreation"
backend
dc exec -T app php artisan migrate --force
backend
sed -i 's/^FEATURE_BUDGETS_ENABLED=false/FEATURE_BUDGETS_ENABLED=true/' .env
dc up -d --force-recreate --no-deps --wait --wait-timeout 90 app web
docker run --rm --env-file .env -e APP_ENV=testing -e CACHE_STORE=array --network "${COMPOSE_PROJECT_NAME}_data" "$COMPOSE_PROJECT_NAME-test" sh -ec '
 php tests/concurrent.php seed
 php tests/concurrent.php post &
 first=$!
 php tests/concurrent.php post
 wait "$first"
 php tests/concurrent.php verify
 php tests/browser-owner.php'
docker run --rm --network "container:$(dc ps -q web)" "$COMPOSE_PROJECT_NAME-browser" npm run e2e
docker stats --no-stream $(dc ps -q)
for image in "$APP_IMAGE" "$WEB_IMAGE"; do
 docker image inspect "$image" --format '{{.Id}}'
 docker save "$image" | docker run --rm -i -v finwise-trivy:/root/.cache --entrypoint sh aquasec/trivy@sha256:6c905f47039ccead7e05e9c452b9a880e02d5a410d7eb6b70fa71fd9f7f54a36 -ec '
   cat > /tmp/image.tar
   trivy image --no-progress --scanners vuln --severity HIGH,CRITICAL --exit-code 1 --input /tmp/image.tar'
done
