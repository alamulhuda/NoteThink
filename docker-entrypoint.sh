#!/bin/sh
set -e

mkdir -p /app/storage/framework/cache/data
mkdir -p /app/storage/framework/sessions
mkdir -p /app/storage/framework/views
mkdir -p /app/storage/logs

php artisan migrate --force
php artisan storage:link

exec php artisan serve --host=0.0.0.0 --port=8000
