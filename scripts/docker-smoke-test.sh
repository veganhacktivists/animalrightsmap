#!/usr/bin/env bash
# Builds the production image, starts it with a dummy Mailgun key and checks
# that it serves the site the way production does.
# Usage: [SMOKE_TEST_PORT=8080] scripts/docker-smoke-test.sh
set -euo pipefail

image="animalrightsmap:smoke-test"
container="animalrightsmap-smoke-test"
port="${SMOKE_TEST_PORT:-8080}"
base_url="http://localhost:$port"
mailgun_api_key="smoke-test-not-a-real-key"

fail() {
    echo "FAIL: $*" >&2
    echo "--- container log ---" >&2
    docker logs --tail 50 "$container" >&2 || true
    exit 1
}

cleanup() {
    docker rm --force "$container" > /dev/null 2>&1 || true
}
trap cleanup EXIT

cd "$(dirname "$0")/.."
docker build --tag "$image" .

cleanup
docker run --detach --name "$container" --publish "127.0.0.1:$port:3000" \
    --env MAILGUN_API_KEY="$mailgun_api_key" \
    --add-host api.eu.mailgun.net:127.0.0.1 \
    "$image" > /dev/null

echo "Waiting for the container's health check..."
for _ in $(seq 1 20); do
    status="$(docker inspect --format '{{.State.Health.Status}}' "$container" 2> /dev/null || echo "gone")"
    if [ "$status" = "healthy" ]; then
        break
    fi
    if [ "$status" != "starting" ]; then
        fail "container is $status"
    fi
    sleep 3
done
if [ "$status" != "healthy" ]; then
    fail "container not healthy after 1 minute"
fi

# Checks one request: expected status and a string the body must contain ('' for none).
# Extra arguments go to curl.
check() {
    local path="$1" expected_status="$2" expected_text="$3"
    shift 3
    local body status
    body="$(mktemp)"
    status="$(curl --silent --show-error --output "$body" --write-out '%{http_code}' "$@" "$base_url$path" || true)"
    if [ "$status" != "$expected_status" ]; then
        fail "$path returned $status, expected $expected_status"
    fi
    if [ -n "$expected_text" ] && ! grep --quiet --fixed-strings "$expected_text" "$body"; then
        fail "$path doesn't contain '$expected_text'"
    fi
    rm "$body"
    echo "ok   $path $status"
}

check / 200 'Animal Rights Activism Map'
check /main.css 200 ''
check /robots.txt 200 'Disallow: /mail.php'
check /does-not-exist 404 ''
check /composer.json 404 ''
check /.env 403 ''
check /mail.php 405 'Method Not Allowed'
check /mail.php 400 'Invalid submission' --data 'name='
# Mailgun is unreachable here. PHP notices in the response would turn this into a 200.
check /mail.php 500 '"Error"' --data-urlencode 'name=Test' --data-urlencode 'email=test@example.org' \
    --data-urlencode 'groupNames=Test' --data-urlencode 'socialMediaLinks=https://example.org' \
    --data-urlencode 'regions=Test'

content_type="$(curl --silent --show-error --fail --output /dev/null --write-out '%{content_type}' "$base_url/index.js" || true)"
if [[ "$content_type" != application/javascript* ]]; then
    fail "/index.js served as '$content_type'"
fi
echo "ok   /index.js $content_type"

# mail.php reads the Mailgun key from $_ENV, so php-fpm must pass the container's env through
docker exec "$container" sh -c 'echo "<?php echo \$_ENV[\"MAILGUN_API_KEY\"] ?? \"missing\";" > /app/public/env-check.php'
key_seen_by_php="$(curl --silent --show-error "$base_url/env-check.php" || true)"
docker exec "$container" rm /app/public/env-check.php
if [ "$key_seen_by_php" != "$mailgun_api_key" ]; then
    fail "php-fpm sees MAILGUN_API_KEY as '$key_seen_by_php'"
fi
echo "ok   php-fpm sees MAILGUN_API_KEY"

php_version="$(docker exec "$container" php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')"
if [ "$php_version" != "8.4" ]; then
    fail "PHP $php_version, expected 8.4"
fi
echo "ok   PHP $php_version"

if ! docker exec "$container" php -m | grep --quiet --line-regexp --fixed-strings 'Zend OPcache'; then
    fail "PHP extension OPcache missing"
fi
echo "ok   OPcache"

processes="$(docker exec "$container" supervisorctl status || true)"
for program in php-fpm nginx; do
    if ! grep --quiet "^$program  *RUNNING" <<< "$processes"; then
        fail "$program isn't running: $processes"
    fi
done
echo "ok   supervisor programs running"

SECONDS=0
docker stop "$container" > /dev/null
if [ "$SECONDS" -ge 8 ]; then
    fail "docker stop took ${SECONDS}s, so the container ignores SIGTERM"
fi
echo "ok   stopped in ${SECONDS}s"

echo "Docker smoke test passed"
