#!/bin/sh
# Starts the application for browser tests on port 8001 with its own SQLite database,
# files, sessions and cache in a temporary directory. The development data is never used.
set -eu

cd "$(dirname "$0")/../.."

DIR=$(mktemp -d)
mkdir -p "$DIR/storage/app" "$DIR/storage/logs" "$DIR/storage/framework/cache" \
    "$DIR/storage/framework/sessions" "$DIR/storage/framework/views"
touch "$DIR/database.sqlite"

# These win over .env. A cached configuration would ignore them, so its path changes too.
export APP_ENV=local APP_DEBUG=false APP_URL=http://127.0.0.1:8001
export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
export APP_CONFIG_CACHE="$DIR/config.php" APP_ROUTES_CACHE="$DIR/routes.php" APP_EVENTS_CACHE="$DIR/events.php"
export LARAVEL_STORAGE_PATH="$DIR/storage" VIEW_COMPILED_PATH="$DIR/storage/framework/views"
export DB_CONNECTION=sqlite DB_DATABASE="$DIR/database.sqlite" DATABASE_URL=
export CACHE_DRIVER=file SESSION_DRIVER=file QUEUE_CONNECTION=sync MAIL_MAILER=array LOG_CHANNEL=single
export SESSION_SECURE_COOKIE=false BCRYPT_ROUNDS=4

# Stop instead of touching another database.
CONNECTED=$(php -d variables_order=EGPCS -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo $app["db"]->connection()->getDatabaseName();
')
if [ "$CONNECTED" != "$DIR/database.sqlite" ]; then
    echo "Unexpected database: $CONNECTED" >&2
    exit 1
fi

php -d variables_order=EGPCS artisan migrate --seed --force

# A video holds its connection open, so one worker is not enough.
export PHP_CLI_SERVER_WORKERS=4
cd public
exec php -d variables_order=EGPCS -d upload_max_filesize=200M -d post_max_size=210M \
    -S 0.0.0.0:8001 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
