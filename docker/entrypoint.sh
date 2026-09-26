#!/bin/bash
set -e

# Optional: Datenbank-Migrationen beim Start automatisch ausführen
# php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

echo "Starting PHP-FPM..."
php-fpm -D

echo "Starting Nginx..."
exec nginx -g "daemon off;"
