#!/usr/bin/env bash
#
# update-server.sh
# Updates a Firefly III installation that is a git clone of this fork:
# pulls the branch, installs PHP and JS dependencies, builds the frontend,
# upgrades the database and clears the caches.
#
# Usage (as root, inside the container):
#   bash deploy/update-server.sh
#
# Settings can be overridden with environment variables, for example:
#   APP_DIR=/var/www/firefly BRANCH=main bash deploy/update-server.sh
#
set -euo pipefail

APP_DIR="${APP_DIR:-/opt/firefly}"
BRANCH="${BRANCH:-feature/shadcn-restyle}"
WEB_USER="${WEB_USER:-www-data}"
BACKUP_DIR="${BACKUP_DIR:-/opt/firefly-backups}"

step() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }
fail() { printf '\n\033[1;31m!! %s\033[0m\n' "$1" >&2; exit 1; }

cd "$APP_DIR" || fail "Folder $APP_DIR not found (set APP_DIR)."
[ -d .git ] || fail "$APP_DIR is not a git clone."
[ -f .env ] || fail "No .env in $APP_DIR: is this the right installation?"

for tool in git php composer npm; do
    command -v "$tool" >/dev/null 2>&1 || fail "'$tool' is not installed."
done

# never overwrite edits made directly on the server
if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    git status --short --untracked-files=no
    fail "There are local changes in $APP_DIR. Commit or discard them first (git stash)."
fi

step "Backup of .env and storage"
mkdir -p "$BACKUP_DIR"
STAMP="$(date +%Y%m%d-%H%M%S)"
tar -czf "$BACKUP_DIR/firefly-$STAMP.tar.gz" .env storage
echo "Saved to $BACKUP_DIR/firefly-$STAMP.tar.gz (the database is NOT included)"

step "Maintenance mode on"
php artisan down || true
# bring the site back up even if something below fails
trap 'php artisan up >/dev/null 2>&1 || true' EXIT

step "Pull $BRANCH"
git fetch origin
git checkout "$BRANCH"
git pull --ff-only origin "$BRANCH"
git log -1 --format='Now at %h · %s (%ci)'

step "PHP dependencies (composer)"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

step "Frontend build (npm)"
npm ci --no-audit --no-fund
npm run build --workspace resources/assets/v3

step "Database and caches"
php artisan migrate --seed --force
php artisan firefly-iii:upgrade-database
php artisan firefly-iii:laravel-passport-keys
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

step "Permissions"
chown -R "$WEB_USER":"$WEB_USER" storage bootstrap/cache public/build
chmod -R 775 storage bootstrap/cache

step "Maintenance mode off"
php artisan up
trap - EXIT

step "Restart web server"
restarted=0
for service in apache2 nginx $(systemctl list-units --type=service --no-legend 'php*-fpm*' 2>/dev/null | awk '{print $1}'); do
    if systemctl is-active --quiet "$service"; then
        systemctl restart "$service" && echo "restarted $service" && restarted=1
    fi
done
[ "$restarted" = 1 ] || echo "No web server service found: restart it by hand."

printf '\n\033[1;32mDone. Version: %s\033[0m\n' "$(grep -oE "'version' *=> *'[^']+'" config/firefly.php | grep -oE "[0-9][^']*")"
echo "Reload Firefly III in the browser with Ctrl+F5."
