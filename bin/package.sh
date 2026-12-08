#!/usr/bin/env bash
# Builds build/business-email-field-for-contact-form-7.zip for upload to WordPress.org,
# excluding everything listed in .distignore.
set -euo pipefail

SLUG="business-email-field-for-contact-form-7"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
BUILD="$ROOT/build"

rm -rf "$BUILD"
mkdir -p "$BUILD/$SLUG"

rsync -a --exclude-from="$ROOT/.distignore" "$ROOT/" "$BUILD/$SLUG/"

(cd "$BUILD" && zip -qr "$SLUG.zip" "$SLUG")

echo "Created $BUILD/$SLUG.zip"
