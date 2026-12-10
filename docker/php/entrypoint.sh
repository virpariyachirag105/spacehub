#!/bin/sh
set -e

echo "Waiting for database..."

until php artisan db:monitor --databases=mysql >/dev/null 2>&1; do
    sleep 2
done

echo "Running database migrations..."
php artisan migrate --force

echo "Running database seeders..."
php artisan db:seed --force

echo "Starting application..."
exec "$@"
