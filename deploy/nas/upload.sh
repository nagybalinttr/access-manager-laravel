#!/usr/bin/env bash
# Copies a built version and the NAS scripts (update, backup, restore
# test) to the NAS:
#
#   NAS=<user>@<nas-address> deploy/nas/upload.sh 1.0.1
#
# Then on the NAS: sudo sh /volume1/docker/access-manager/update.sh 1.0.1
set -euo pipefail

version="${1:?usage: deploy/nas/upload.sh <version>}"
here="$(cd "$(dirname "$0")" && pwd)"
nas="${NAS:?set NAS=<user>@<nas-address>}"
key="${NAS_KEY:-$HOME/.ssh/nas_ed25519}"
dir=/volume1/docker/access-manager
tar="$here/dist/access-manager-$version.tar"

[ -f "$tar" ] || { echo "Missing $tar: run deploy/nas/build.sh $version first." >&2; exit 1; }

# The NAS has no SFTP, so files go through ssh.
gzip -c "$tar" > "$tar.gz"
ssh -i "$key" "$nas" "umask 077; cat > $dir/access-manager-$version.tar.gz" < "$tar.gz"
for script in update.sh backup.sh restore-test.sh; do
    ssh -i "$key" "$nas" "umask 077; cat > $dir/$script" < "$here/$script"
done

local_sum="$(shasum -a 256 "$tar.gz" | cut -d' ' -f1)"
remote_sum="$(ssh -i "$key" "$nas" "sha256sum $dir/access-manager-$version.tar.gz" | cut -d' ' -f1)"
[ "$local_sum" = "$remote_sum" ] || { echo "Checksum mismatch" >&2; exit 1; }
rm "$tar.gz"

echo "Uploaded. On the NAS: sudo sh $dir/update.sh $version"
