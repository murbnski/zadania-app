#!/usr/bin/env bash
#
# Deploys one commit of main on the server. deploy.yml sends this file over SSH:
#   bash -s -- <application directory> <commit>
#
# 1. Back up the database. If that fails, nothing on the server changes.
# 2. Release the commit and check that the application answers.
# 3. If the release fails, bring back the previous code and web image, then exit with an error.
#
# The rollback leaves the database as it is, so migrations have to work with the previous code too.

set -euo pipefail

BACKUPS_TO_KEEP=10

backup_database() {
    local name file

    # Outside the application directory, readable only by the deployment user.
    mkdir -p "$BACKUP_DIR"
    chmod 700 "$BACKUP_DIR"
    name="db-$(date -u +%Y%m%d-%H%M%S)-${PREVIOUS_COMMIT:0:7}.sql.gz"
    file="$BACKUP_DIR/$name"

    # The password comes from the container, so it is not in the process list or in the log.
    # An empty or cut off dump is not a backup, so the content is checked too.
    if ! docker compose exec -T db sh -c \
        'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -u root --single-transaction --routines "$MYSQL_DATABASE"' \
        | gzip > "$file.partial" \
        || ! gunzip -c "$file.partial" | grep -c '^CREATE TABLE `migrations`' > /dev/null \
        || ! gunzip -c "$file.partial" | tail -n 1 | grep -c '^-- Dump completed' > /dev/null; then
        rm -f "$file.partial"
        echo 'The database backup failed. Nothing was deployed.' >&2
        return 1
    fi

    mv "$file.partial" "$file"
    BACKUP_FILE="$file"
    echo "Database backup: $file"

    # The names start with the date, so the oldest ones come first.
    find "$BACKUP_DIR" -maxdepth 1 -name 'db-*.sql.gz' | sort | head -n "-$BACKUPS_TO_KEEP" \
        | while IFS= read -r old; do rm -f -- "$old"; done
}

build_frontend() {
    docker run --rm -v "$APP_DIR":/app -w /app node:22-alpine sh -c 'npm ci && npm run build'
}

install_packages() {
    docker compose exec -T web composer install --no-dev --optimize-autoloader --no-interaction
}

cache_application() {
    docker compose exec -T web php artisan config:cache
    docker compose exec -T web php artisan route:cache
    docker compose exec -T web php artisan view:cache
}

check_health() {
    local path

    docker compose ps
    # /up shows that the app starts, /login also needs the session store and the built assets.
    for path in /up /login; do
        docker compose exec -T web curl -fsS -o /dev/null --max-time 10 \
            --retry 10 --retry-delay 3 --retry-all-errors "http://127.0.0.1:8000$path"
    done
    echo 'Health check passed.'
}

release() {
    git reset --hard "$COMMIT"
    build_frontend
    # Newer images bring security fixes for the system packages.
    docker compose build --pull web
    docker compose pull db redis
    docker compose up -d
    install_packages
    docker compose exec -T web php artisan migrate --force
    cache_application
    check_health
}

rollback() {
    git reset --hard "$PREVIOUS_COMMIT"
    docker tag "$PREVIOUS_IMAGE" "$IMAGE_NAME"
    build_frontend
    docker compose up -d
    install_packages
    cache_application
    check_health
}

# Runs a step in its own shell and keeps its exit code in STATUS.
# "if step" or "step ||" would switch off "set -e" inside the step.
run_step() {
    set +e
    (set -e; "$1")
    STATUS=$?
    set -e
}

main() {
    local web_container

    APP_DIR="$1"
    COMMIT="$2"
    BACKUP_DIR="$HOME/zadania-app-backups"
    BACKUP_FILE='none'
    PREVIOUS_IMAGE=''

    cd "$APP_DIR"
    PREVIOUS_COMMIT="$(git rev-parse HEAD)"
    git fetch --prune origin

    if ! git merge-base --is-ancestor "$COMMIT" origin/main; then
        echo "Commit $COMMIT is not on main. Nothing was deployed." >&2
        exit 1
    fi

    # The CI run of an older commit can finish after the run of a newer one.
    if [ "$COMMIT" != "$PREVIOUS_COMMIT" ] && git merge-base --is-ancestor "$COMMIT" "$PREVIOUS_COMMIT"; then
        echo "The server already has a newer commit ($PREVIOUS_COMMIT). Nothing to deploy."
        exit 0
    fi

    # Without vendor/ this is the first deployment: there is no data to save and no version to go back to.
    if [ -f vendor/autoload.php ]; then
        web_container="$(docker compose ps -a -q web)"
        if [ -n "$web_container" ]; then
            PREVIOUS_IMAGE="$(docker inspect --format '{{.Image}}' "$web_container")"
            IMAGE_NAME="$(docker inspect --format '{{.Config.Image}}' "$web_container")"
        fi
        backup_database
    fi

    run_step release
    if [ "$STATUS" -eq 0 ]; then
        echo "Deployed $COMMIT."
        exit 0
    fi

    echo "The release of $COMMIT failed. Database backup: $BACKUP_FILE" >&2
    if [ -z "$PREVIOUS_IMAGE" ]; then
        echo 'There is no previous version to go back to.' >&2
        exit 1
    fi

    echo "Going back to $PREVIOUS_COMMIT." >&2
    run_step rollback
    if [ "$STATUS" -eq 0 ]; then
        echo "The previous version $PREVIOUS_COMMIT works again. The database was not restored." >&2
    else
        echo 'THE ROLLBACK FAILED TOO. The application needs manual repair.' >&2
    fi
    exit 1
}

# bash reads this file from stdin, so the commands must not read from it.
main "$@" < /dev/null
