#!/usr/bin/env bash
# Builds a zip to upload to shared hosting (cPanel): production vendor/,
# compiled Vite assets, no tests or dev tooling. Run it inside Sail:
#
#   ./vendor/bin/sail bash deploy/cpanel/build-release.sh
#
# Output: build/taste-of-indonesia-<commit>.zip (only committed files are
# included, so commit first). The zip has no .env and no uploaded files.
set -euo pipefail

cd "$(dirname "$0")/../.."
root=$(pwd)
version=$(git rev-parse --short HEAD)
work=$(mktemp -d)
zip_path="$root/build/taste-of-indonesia-$version.zip"

if [ -n "$(git status --porcelain)" ]; then
    echo "Note: uncommitted changes are NOT included (the zip is built from HEAD $version)."
fi

echo "→ Exporting HEAD ($version)"
git archive HEAD | tar -x -C "$work"

echo "→ Building front-end assets"
(cd "$work" && PUPPETEER_SKIP_DOWNLOAD=true npm ci --silent --no-audit --no-fund && npm run build --silent && rm -rf node_modules)

echo "→ Installing production PHP dependencies"
(cd "$work" && cp .env.example .env && php -r "file_put_contents('.env', preg_replace('/^APP_KEY=.*/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), file_get_contents('.env')));" \
    && composer install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet \
    && rm .env)

echo "→ Removing files production doesn't need"
(cd "$work" && rm -rf tests .github docker-compose.yml phpunit.xml phpstan.neon phpstan-baseline.neon pint.json \
    package.json package-lock.json vite.config.js tailwind.config.js postcss.config.js \
    bootstrap/cache/*.php storage/logs/*.log)

mkdir -p "$root/build"
rm -f "$zip_path"
(cd "$work" && zip -qr "$zip_path" . -x '*.DS_Store')
rm -rf "$work"

echo "✓ $(du -h "$zip_path" | cut -f1)  $zip_path"
echo "  Upload it, unzip it next to public_html (not inside it), then follow docs/DEPLOY-CPANEL.md."
