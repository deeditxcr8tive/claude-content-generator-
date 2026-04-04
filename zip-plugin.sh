#!/bin/bash
set -e

PLUGIN_SLUG="claude-content-generator"
OUT="${PLUGIN_SLUG}.zip"

echo "Packaging ${PLUGIN_SLUG}..."

# Remove old zip if exists
rm -f "$OUT"

zip -r "$OUT" "$PLUGIN_SLUG/" \
    --exclude "*.DS_Store" \
    --exclude "*/.git/*" \
    --exclude "*/node_modules/*"

echo "Done → ${OUT}"
