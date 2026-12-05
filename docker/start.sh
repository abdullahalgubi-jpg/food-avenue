#!/bin/sh
set -eu

cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
    echo 'APP_KEY is required. Set a stable Laravel key before starting the container.' >&2
    exit 1
fi

mkdir -p bootstrap/cache storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs

php <<'PHP'
<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    $app->make('encrypter');
} catch (Throwable) {
    fwrite(STDERR, "APP_KEY is invalid. Set a stable, generated Laravel key.\n");
    exit(1);
}

if ($app->environment('production')) {
    $driver = $app->make('db')->connection()->getDriverName();
    if (! in_array($driver, ['mysql', 'pgsql'], true)) {
        fwrite(STDERR, "Production requires MySQL or PostgreSQL. Set DB_CONNECTION=mysql or DB_CONNECTION=pgsql.\n");
        exit(1);
    }
}
PHP

if [ ! -L public/storage ] && [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction
fi

php artisan migrate --force --no-interaction

if [ "${SEED_DEMO_MENU:-false}" = true ]; then
    php artisan db:seed --class=DemoMenuSeeder --force --no-interaction
fi

if [ "${SEED_DEMO_USERS:-false}" = true ]; then
    php artisan db:seed --class=DemoUsersSeeder --force --no-interaction
fi

chown -R www-data:www-data bootstrap/cache storage

exec apache2-foreground
