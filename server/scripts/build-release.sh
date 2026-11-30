#!/usr/bin/env bash
# Builds an upload-ready zip of the Laravel app from the last commit (run on your Mac).
#
# Usage: server/scripts/build-release.sh [output.zip]   (default: ~/Desktop/maestro-update.zip)
#
# The zip never contains .env, storage/, tests, node_modules or local databases,
# so extracting it on the server replaces code only.
set -euo pipefail

repo=$(git -C "$(dirname "$0")" rev-parse --show-toplevel)
out=${1:-"$HOME/Desktop/maestro-update.zip"}
build=$(mktemp -d)
trap 'rm -rf "$build"' EXIT

cd "$repo"
if [ -n "$(git status --porcelain -- server)" ]; then
    echo "Warning: these changes are NOT committed and will NOT be in the zip:"
    git status --short -- server
    read -r -p "Continue with the last commit only? [y/N] " answer
    [[ $answer =~ ^[yY]$ ]] || exit 1
fi
commit=$(git rev-parse --short HEAD)

echo "==> Exporting commit $commit"
git archive --format=tar HEAD server | tar -x -C "$build"
cd "$build/server"

echo "==> Installing production PHP packages"
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress

echo "==> Building CSS and JavaScript"
npm ci --ignore-scripts --no-audit --no-fund --loglevel=error
npm run build
rm -rf node_modules tests public/hot

echo "==> Creating zip"
mkdir -p "$(dirname "$out")"
rm -f "$out"
zip -r -q -X "$out" . -x '.env' 'storage/*' 'database/*.sqlite*' 'public/storage'

echo
echo "Done: $out ($(du -h "$out" | cut -f1), commit $commit)"
echo
echo "Next:"
echo "  1. Upload it with FileZilla into /home/<cpanel-user>/maestro/server"
echo "  2. In cPanel Terminal run:"
echo "     cd ~/maestro/server && unzip -o -q maestro-update.zip scripts/apply-release.sh && bash scripts/apply-release.sh"
