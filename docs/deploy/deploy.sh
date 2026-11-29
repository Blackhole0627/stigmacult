#!/usr/bin/env bash
#
# Zero-downtime deploy for Stigmacult. Runs on the server as the "deploy" user.
#
#   deploy.sh /tmp/stigmacult-<sha>.tar.gz      # tarball made by CI with git archive
#   deploy.sh --git <repo-url> [ref]           # or clone a ref directly (needs a deploy key)
#
# Layout:
#   /var/www/stigmacult/releases/<timestamp>   one folder per release
#   /var/www/stigmacult/shared/.env            kept between releases
#   /var/www/stigmacult/shared/storage         uploads, logs, backups, sessions
#   /var/www/stigmacult/current -> releases/<timestamp>
#
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/stigmacult}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"
RELEASE="$(date +%Y%m%d%H%M%S)"
RELEASE_DIR="$APP_DIR/releases/$RELEASE"
SHARED="$APP_DIR/shared"

log() { printf '\n\033[1;36m==> %s\033[0m\n' "$*"; }

# One deploy at a time.
exec 9>"$APP_DIR/.deploy.lock"
if ! flock -n 9; then
    echo "Another deploy is running." >&2
    exit 1
fi

cleanup_failed() {
    echo "Deploy failed, the live release was not touched. Removing $RELEASE_DIR" >&2
    rm -rf "$RELEASE_DIR"
}
trap cleanup_failed ERR

log "Release $RELEASE"
mkdir -p "$RELEASE_DIR"
if [[ "${1:-}" == "--git" ]]; then
    REPO="${2:?repo url missing}"
    REF="${3:-main}"
    git clone --depth 1 --branch "$REF" "$REPO" "$RELEASE_DIR"
    rm -rf "$RELEASE_DIR/.git"
elif [[ -f "${1:-}" ]]; then
    tar -xzf "$1" -C "$RELEASE_DIR"
else
    echo "Usage: deploy.sh <release.tar.gz> | deploy.sh --git <repo-url> [ref]" >&2
    exit 1
fi
cd "$RELEASE_DIR"

log "Shared .env and storage"
rm -rf "$RELEASE_DIR/storage"
ln -sfn "$SHARED/storage" "$RELEASE_DIR/storage"
ln -sfn "$SHARED/.env" "$RELEASE_DIR/.env"
mkdir -p "$RELEASE_DIR/bootstrap/cache"

log "Composer"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist

if ! grep -q '^APP_KEY=base64:' "$SHARED/.env"; then
    log "Generating APP_KEY (first deploy)"
    php artisan key:generate --force
fi

log "Frontend build"
npm ci --no-audit --no-fund
npm run build
rm -rf node_modules

log "Database migrations"
php artisan migrate --force

log "Caches"
php artisan storage:link --force
php artisan optimize
php artisan filament:optimize

log "Switching current -> $RELEASE"
ln -sfn "$RELEASE_DIR" "$APP_DIR/current.tmp"
mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"
trap - ERR

sudo /usr/bin/systemctl reload php8.3-fpm
php "$APP_DIR/current/artisan" queue:restart

log "Pruning old releases (keeping $KEEP_RELEASES)"
CURRENT_TARGET="$(readlink -f "$APP_DIR/current")"
ls -1dt "$APP_DIR"/releases/*/ 2>/dev/null | sed 's#/$##' | tail -n +"$((KEEP_RELEASES + 1))" | while read -r old; do
    [[ "$(readlink -f "$old")" == "$CURRENT_TARGET" ]] && continue
    rm -rf "$old"
done

# Remove the uploaded tarball, if any.
if [[ -f "${1:-}" && "${1:-}" == /tmp/* ]]; then
    rm -f "$1"
fi

log "Deployed $RELEASE"
