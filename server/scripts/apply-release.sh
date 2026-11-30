#!/usr/bin/env bash
# Applies an uploaded release zip on the server (run in cPanel Terminal from the app folder).
#
# Usage: bash scripts/apply-release.sh [maestro-update.zip]
# Use another PHP binary with: PHP=/opt/cpanel/ea-php84/root/usr/bin/php bash scripts/apply-release.sh
#
# Keeps .env, storage/ (uploaded photos) and the database; never seeds or resets data.
set -euo pipefail

cd "$(dirname "$0")/.."
zip_file=${1:-maestro-update.zip}
php=${PHP:-php}

if [ ! -f "$zip_file" ]; then
    echo "Not found: $(pwd)/$zip_file - upload the zip into this folder first."
    exit 1
fi

trap 'echo; echo "Update FAILED. The site is still in maintenance mode."; echo "Fix the error above, then run: $php artisan up"' ERR

"$php" artisan down --retry=60
unzip -o -q "$zip_file"
"$php" artisan migrate --force
"$php" artisan optimize:clear
"$php" artisan optimize
"$php" artisan up
rm -f "$zip_file"

echo
echo "Update finished. Check the site in a private browser window."
