#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGIN_DIR="$ROOT_DIR/lmnts"
VERSION_FILE="$PLUGIN_DIR/version.php"
DIST_DIR="$ROOT_DIR/dist"

if [[ ! -f "$VERSION_FILE" ]]; then
  echo "Error: $VERSION_FILE not found." >&2
  exit 1
fi

VERSION="$(grep -E '\$plugin->version' "$VERSION_FILE" | sed -E "s/.*=[[:space:]]*([0-9]+).*/\1/")"
RELEASE="$(grep -E '\$plugin->release' "$VERSION_FILE" | sed -E "s/.*=[[:space:]]*['\"]([^'\"]+)['\"].*/\1/")"

if [[ -z "$VERSION" || -z "$RELEASE" ]]; then
  echo "Error: could not parse version or release from $VERSION_FILE." >&2
  exit 1
fi

# Run PHP syntax checks when php CLI is available.
if command -v php >/dev/null 2>&1; then
  echo "Running PHP syntax check..."
  while IFS= read -r -d '' file; do
    php -l "$file" >/dev/null
  done < <(find "$PLUGIN_DIR" -name '*.php' -print0)
  echo "All PHP files passed syntax check."
fi

mkdir -p "$DIST_DIR"

VERSIONED_ZIP="$DIST_DIR/lmnts-moodle-v${RELEASE}-${VERSION}.zip"
LATEST_ZIP="$DIST_DIR/lmnts-moodle.zip"

rm -f "$VERSIONED_ZIP" "$LATEST_ZIP"

(
  cd "$ROOT_DIR"
  zip -rq "$VERSIONED_ZIP" lmnts \
    -x "lmnts/.DS_Store" \
    -x "lmnts/**/.DS_Store" \
    -x "lmnts/.git/*" \
    -x "lmnts/**/__MACOSX/*"
)

cp "$VERSIONED_ZIP" "$LATEST_ZIP"

echo "Built Moodle plugin archive (component: local_lmnts, release: v${RELEASE}, version: ${VERSION}):"
echo "  - $VERSIONED_ZIP"
echo "  - $LATEST_ZIP"
if command -v sha256sum >/dev/null 2>&1; then
  sha256sum "$VERSIONED_ZIP"
fi
