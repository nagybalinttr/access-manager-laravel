#!/usr/bin/env bash
# Builds the production images for the NAS (linux/amd64), checks the app
# image, and saves both into one file to copy to the NAS:
#
#   deploy/nas/build.sh 1.0.0
#   -> deploy/nas/dist/access-manager-1.0.0.tar
#
# On the NAS: sudo docker load -i access-manager-1.0.0.tar
set -euo pipefail

version="${1:?usage: deploy/nas/build.sh <version>}"
root="$(cd "$(dirname "$0")/../.." && pwd)"
out="$root/deploy/nas/dist/access-manager-$version.tar"

if [ -n "$(git -C "$root" status --porcelain)" ]; then
    echo "Uncommitted changes: commit first, so the version matches a commit." >&2
    exit 1
fi

for target in app web; do
    docker buildx build \
        --platform linux/amd64 \
        --file "$root/docker/prod/Dockerfile" \
        --target "$target" \
        --tag "access-manager-$target:$version" \
        --label "org.opencontainers.image.revision=$(git -C "$root" rev-parse HEAD)" \
        --load \
        "$root"
done

"$root/deploy/nas/check-image.sh" "$version"

mkdir -p "$(dirname "$out")"
docker save "access-manager-app:$version" "access-manager-web:$version" -o "$out"
ls -lh "$out"
