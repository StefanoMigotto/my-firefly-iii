#!/usr/bin/env bash
#
# update-server.sh
# Updates a Firefly III installation from a git clone of this fork that lives
# in a separate folder (for example ~/my-firefly-iii, with the app in /opt/firefly).
#
# The official release archive contains files that are not in git (translations
# for all languages, frontend i18n files, the PHP vendor folder). So the update
# is built in three layers:
#   1. the official release of the same version (downloaded once, checksum verified),
#   2. the code of this fork on top of it, with the frontend built from source,
#   3. the result is copied into the installation, keeping .env and storage.
#
# Usage (as root, inside the container):
#   bash ~/my-firefly-iii/deploy/update-server.sh
#
# Settings can be overridden with environment variables, for example:
#   APP_DIR=/var/www/firefly BRANCH=main bash ~/my-firefly-iii/deploy/update-server.sh
#
# Everything runs inside main(), so bash reads the whole file before starting:
# the git pull below may replace this very script while it runs.
set -euo pipefail

# remember this script, to restart it when a git pull changes it
SCRIPT_PATH="$(realpath "${BASH_SOURCE[0]}")"
SCRIPT_HASH="$(sha256sum "$SCRIPT_PATH" | cut -d' ' -f1)"

# the clone is the folder this script lives in (deploy/..)
REPO_DIR="${REPO_DIR:-$(cd "$(dirname "$SCRIPT_PATH")/.." && pwd)}"
APP_DIR="${APP_DIR:-/opt/firefly}"
BRANCH="${BRANCH:-feature/shadcn-restyle}"
WEB_USER="${WEB_USER:-www-data}"
BACKUP_DIR="${BACKUP_DIR:-/opt/firefly-backups}"
CACHE_DIR="${CACHE_DIR:-$HOME/.cache/firefly-releases}"

step() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }
fail() { printf '\n\033[1;31m!! %s\033[0m\n' "$1" >&2; exit 1; }

main() {
    [ -d "$REPO_DIR/.git" ] || fail "$REPO_DIR is not a git clone (set REPO_DIR)."
    [ -f "$APP_DIR/.env" ] || fail "No .env in $APP_DIR: is this the right installation? (set APP_DIR)"
    [ "$(realpath "$REPO_DIR")" != "$(realpath "$APP_DIR")" ] || fail "REPO_DIR and APP_DIR must be different folders."

    for tool in git php npm rsync curl tar sha256sum; do
        command -v "$tool" >/dev/null 2>&1 || fail "'$tool' is not installed (apt install $tool)."
    done

    # ---------- 1. update and build the clone ----------
    cd "$REPO_DIR"
    if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
        git status --short --untracked-files=no
        fail "There are local changes in $REPO_DIR. Commit or discard them first (git stash)."
    fi

    step "Pull $BRANCH in $REPO_DIR"
    git fetch origin
    git checkout "$BRANCH"
    git pull --ff-only origin "$BRANCH"
    git log -1 --format='Now at %h · %s (%ci)'

    # the pull may have updated this script: restart with the new version
    if [ -z "${FF_UPDATE_REEXEC:-}" ] && [ "$(sha256sum "$SCRIPT_PATH" | cut -d' ' -f1)" != "$SCRIPT_HASH" ]; then
        echo "The update script itself changed: restarting with the new version."
        FF_UPDATE_REEXEC=1 exec bash "$SCRIPT_PATH" "$@"
    fi

    VERSION="$(grep -oE "'version' *=> *'[^']+'" config/firefly.php | grep -oE "[0-9][^']*")"
    [ -n "$VERSION" ] || fail "Could not read the version from config/firefly.php."
    echo "Firefly III version of this fork: $VERSION"

    step "Frontend build (npm)"
    npm ci --no-audit --no-fund
    npm run build --workspace resources/assets/v3

    # ---------- 2. official release + fork code ----------
    step "Official release v$VERSION"
    mkdir -p "$CACHE_DIR"
    ARCHIVE="$CACHE_DIR/FireflyIII-v$VERSION.tar.gz"
    URL="https://github.com/firefly-iii/firefly-iii/releases/download/v$VERSION/FireflyIII-v$VERSION.tar.gz"
    if [ ! -f "$ARCHIVE" ]; then
        echo "Downloading $URL"
        curl -fL --retry 3 -o "$ARCHIVE.part" "$URL"
        curl -fsL -o "$ARCHIVE.sha256" "$URL.sha256"
        expected="$(grep -oE '[0-9a-f]{64}' "$ARCHIVE.sha256" | head -1)"
        actual="$(sha256sum "$ARCHIVE.part" | cut -d' ' -f1)"
        [ -n "$expected" ] && [ "$expected" = "$actual" ] || { rm -f "$ARCHIVE.part"; fail "Checksum of the release archive does not match."; }
        mv "$ARCHIVE.part" "$ARCHIVE"
    else
        echo "Using cached $ARCHIVE"
    fi

    STAGE="$(mktemp -d)"
    trap 'rm -rf "$STAGE"' EXIT
    tar -xzf "$ARCHIVE" -C "$STAGE"
    # some archives contain a single top-level folder
    if [ "$(find "$STAGE" -mindepth 1 -maxdepth 1 | wc -l)" = 1 ] && [ -d "$(find "$STAGE" -mindepth 1 -maxdepth 1)" ]; then
        RELEASE="$(find "$STAGE" -mindepth 1 -maxdepth 1)"
    else
        RELEASE="$STAGE"
    fi
    [ -f "$RELEASE/artisan" ] || fail "The release archive does not look like Firefly III."
    I18N_COUNT="$(find "$RELEASE/public/v3/i18n" -name '*.json' 2>/dev/null | wc -l)"
    echo "Release contains $I18N_COUNT frontend translation files."

    step "Put the fork on top of the release"
    rm -rf "$RELEASE/public/build"
    rsync -a \
        --exclude='.git/' \
        --exclude='node_modules/' \
        --exclude='firefly-restyle.tar.gz' \
        --exclude='.env' \
        --exclude='storage/' \
        "$REPO_DIR/" "$RELEASE/"

    # ---------- 3. copy into the installation ----------
    step "Backup of $APP_DIR (without vendor)"
    mkdir -p "$BACKUP_DIR"
    STAMP="$(date +%Y%m%d-%H%M%S)"
    tar -czf "$BACKUP_DIR/firefly-$STAMP.tar.gz" -C "$(dirname "$APP_DIR")" --exclude="$(basename "$APP_DIR")/vendor" "$(basename "$APP_DIR")"
    echo "Saved to $BACKUP_DIR/firefly-$STAMP.tar.gz (the database is NOT included)"

    cd "$APP_DIR"
    step "Maintenance mode on"
    php artisan down || true
    # bring the site back up (and clean up) even if something below fails
    trap 'rm -rf "$STAGE"; cd "$APP_DIR" && php artisan up >/dev/null 2>&1 || true' EXIT

    step "Copy into $APP_DIR"
    # --delete removes files that no longer exist in the new version;
    # excluded paths (configuration and data) are never touched.
    rsync -a --delete \
        --exclude='.env' \
        --exclude='storage/' \
        --exclude='bootstrap/cache/*' \
        --exclude='public/storage' \
        "$RELEASE/" "$APP_DIR/"

    step "Database and caches"
    php artisan migrate --seed --force
    php artisan firefly-iii:upgrade-database
    php artisan firefly-iii:laravel-passport-keys
    php artisan config:clear
    php artisan route:clear
    php artisan view:clear
    php artisan cache:clear

    step "Permissions"
    chown -R "$WEB_USER":"$WEB_USER" "$APP_DIR"
    chmod -R 775 storage bootstrap/cache

    step "Maintenance mode off"
    php artisan up

    step "Restart web server"
    restarted=0
    for service in apache2 nginx $(systemctl list-units --type=service --no-legend 'php*-fpm*' 2>/dev/null | awk '{print $1}'); do
        if systemctl is-active --quiet "$service"; then
            systemctl restart "$service" && echo "restarted $service" && restarted=1
        fi
    done
    [ "$restarted" = 1 ] || echo "No web server service found: restart it by hand."

    step "Check"
    # receipt scanning hides personal data with a local OCR before anything goes to the AI provider.
    if ! grep -qE '^RECEIPT_SCAN_ENABLED=false' "$APP_DIR/.env" && ! command -v tesseract >/dev/null 2>&1; then
        printf '\033[1;33mTesseract is missing: receipt scanning cannot find and hide personal data.\033[0m\n'
        echo "Install it with: apt install tesseract-ocr tesseract-ocr-ita"
    fi
    echo "Frontend translation files in $APP_DIR/public/v3/i18n: $(find "$APP_DIR/public/v3/i18n" -name '*.json' | wc -l)"
    printf '\n\033[1;32mDone. Firefly III %s with the restyle.\033[0m\n' "$VERSION"
    echo "Reload Firefly III in the browser with Ctrl+F5. If labels still look like firefly.xxx or dates show (DATE ERROR), clear the site data in the browser (translations are cached there)."
}

main "$@"
