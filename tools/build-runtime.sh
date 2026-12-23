#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
root=$(pwd)
staging=$(mktemp -d)
trap 'rm -rf "$staging"' EXIT
# Keep the locked dependency graph and make the PSR-4 path relative to the plugin package.
php -r '$manifest = json_decode(file_get_contents("composer.json"), true, 512, JSON_THROW_ON_ERROR); $manifest["autoload"]["psr-4"]["CorporateSso\\"] = "src/"; unset($manifest["autoload-dev"], $manifest["scripts"]); file_put_contents($argv[1], json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));' "$staging/composer.json"
cp composer.lock "$staging/composer.lock"
composer --working-dir="$staging" install --no-dev --no-interaction --no-plugins --no-scripts --prefer-dist
composer --working-dir="$staging" check-platform-reqs --no-dev
# Publish only the generated runtime tree after a successful install.
mkdir -p "$root/plugin/vendor"
rsync -a --delete "$staging/vendor/" "$root/plugin/vendor/"
