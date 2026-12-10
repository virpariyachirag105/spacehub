#!/bin/sh
set -e

echo "Preparing Laravel runtime directories..."

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

if [ ! -f .env ] && [ -f .env.example ]; then
    echo "Creating .env from .env.example..."
    cp .env.example .env
fi

if [ -f .env ] && ! grep -q '^APP_KEY=base64:' .env; then
    echo "Generating application key..."
    php artisan key:generate --force --no-interaction
fi

echo "Waiting for database..."

until php -r '
try {
    new PDO(
        "mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"),
        getenv("DB_USERNAME"),
        getenv("DB_PASSWORD")
    );
} catch (Throwable $e) {
    exit(1);
}
'; do
    sleep 2
done

echo "Running database migrations..."
php artisan migrate --force --no-interaction

echo "Running database seeders..."
php artisan db:seed --force --no-interaction

echo "Starting application..."
exec "$@"
