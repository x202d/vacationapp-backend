#!/bin/sh
set -e

echo "Clearing Symfony cache..."
php bin/console cache:clear --no-warmup

echo "Starting application..."
exec "$@"
