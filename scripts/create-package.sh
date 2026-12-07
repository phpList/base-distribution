#!/usr/bin/env bash
# Creates a .tar.gz package of this distribution (the steps from the README).
#
# Usage: scripts/create-package.sh [version] [output-dir]
#   version     the version to package, defaults to 4.0.x-dev
#   output-dir  where to put the archive, defaults to the current directory
set -euo pipefail

VERSION="${1:-4.0.x-dev}"
OUTPUT_DIR="$(mkdir -p "${2:-.}" && cd "${2:-.}" && pwd)"
ARCHIVE="phplist-base-distribution-${VERSION}.tar.gz"

for command in composer tar; do
    command -v "$command" > /dev/null || { echo "Error: \"$command\" is required but not installed." >&2; exit 1; }
done

WORK_DIR="$(mktemp -d)"
trap 'rm -rf "$WORK_DIR"' EXIT

(
    cd "$WORK_DIR"
    composer create-project phplist/base-distribution phplist "$VERSION" --prefer-dist --no-dev -s dev
    # create-project warms the cache and writes logs; they are environment specific and do not belong in the package
    tar --exclude='phplist/var/cache' --exclude='phplist/var/logs' -czf "$OUTPUT_DIR/$ARCHIVE" phplist
)

echo "Created $OUTPUT_DIR/$ARCHIVE"
