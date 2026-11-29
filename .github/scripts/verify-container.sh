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
echo "KODY_IMAGE=$image" >> "$GITHUB_ENV"
