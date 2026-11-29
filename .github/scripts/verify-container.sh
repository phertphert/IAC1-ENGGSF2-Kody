#!/usr/bin/env bash
set -euo pipefail

image="ghcr.io/${GITHUB_REPOSITORY,,}"
tag="$image:$GITHUB_SHA"

DOCKER_BUILDKIT=1 docker build --pull \
    --file main/Dockerfile \
    --label "org.opencontainers.image.source=$GITHUB_SERVER_URL/$GITHUB_REPOSITORY" \
    --label "org.opencontainers.image.revision=$GITHUB_SHA" \
    --tag "$tag" \
    main

docker run --rm --network none "$tag" php artisan route:list --path=up
docker run --rm --network none "$tag" php artisan view:cache
docker run --rm --network none "$tag" test -s public/build/manifest.json
# The demo uses this exact image and disposable volumes. The account manifest is
# generated outside the build context and mounted only into the setup container.
demo_tmp=$(mktemp -d)
export KODY_DEMO_ACCOUNTS_PATH="$demo_tmp/accounts.json"
export KODY_DEMO_IMAGE="$tag"
export KODY_DEMO_APP_KEY="base64:$(openssl rand -base64 32)"
export KODY_DEMO_DB_PASSWORD="$(openssl rand -hex 24)"
demo=(docker compose -p kody-ci-demo -f main/compose.demo.yaml)
cleanup() {
    local status=$?
    if (( status != 0 )); then
        "${demo[@]}" ps --all || true
        "${demo[@]}" logs --no-color app seed || true
    fi
    "${demo[@]}" down --volumes --remove-orphans || true
    rm -f -- "$KODY_DEMO_ACCOUNTS_PATH"
    rmdir -- "$demo_tmp"
}
trap cleanup EXIT
python3 - <<'PY'
import json, os, secrets
slots = ['learner1', 'learner2', 'learner3', 'contributor', 'instructor', 'moderator', 'administrator']
with os.fdopen(os.open(os.environ['KODY_DEMO_ACCOUNTS_PATH'], os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600), 'w') as f:
    json.dump({slot: {'email': f'{slot}@example.test', 'password': secrets.token_urlsafe(24)} for slot in slots}, f)
PY
"${demo[@]}" up --no-build -d app
"${demo[@]}" exec -T app test ! -e /run/secrets/kody_demo_accounts
base_url=http://localhost:8010
curl --fail --silent --show-error --retry 20 --retry-delay 2 --retry-connrefused --retry-all-errors --max-time 5 "$base_url/up"
curl --fail --silent --show-error "$base_url/ready"
curl --fail --silent --show-error "$base_url/login" > /dev/null
asset=$("${demo[@]}" exec -T app php -r '$manifest = json_decode(file_get_contents("public/build/manifest.json"), true, flags: JSON_THROW_ON_ERROR); echo $manifest[array_key_first($manifest)]["file"];')
curl --fail --silent --show-error "$base_url/build/$asset" > /dev/null
for path in /.htaccess /composer.json /storage/logs/laravel.log; do
    status=$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' "$base_url$path")
    case "$status" in
        403|404) ;;
        *) echo "Unexpected HTTP $status for private path $path" >&2; exit 1 ;;
    esac
done
"${demo[@]}" run --rm --no-deps seed
sql() {
    "${demo[@]}" exec -T db psql -X -U kody_demo -d kody_demo -At -v ON_ERROR_STOP=1 -c "$1"
}
test "$(sql "SELECT string_agg(account_role || ':' || n, ',' ORDER BY account_role) FROM (SELECT account_role, count(*) AS n FROM users GROUP BY account_role) AS roles")" = 'Admin:1,Contributor:1,Instructor:1,Learner:3,Moderator:1'
test "$(sql 'SELECT count(*) FROM tower_levels')" = 80
test "$(sql "SELECT count(*) FROM learning_courses WHERE status = 'Published'")" = 3
test "$(sql "SELECT count(*) FROM learning_modules WHERE status = 'Published'")" = 14
echo "KODY_IMAGE=$image" >> "$GITHUB_ENV"
