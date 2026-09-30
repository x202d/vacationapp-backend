#!/bin/bash
set -e

MAX_TRIES=15
TRIES=0

echo "Warte auf Datenbank..."
until php bin/console dbal:run-sql "SELECT 1" > /dev/null 2>&1; do
    TRIES=$((TRIES + 1))
    if [ $TRIES -ge $MAX_TRIES ]; then
        echo "Fehler: Die Datenbank ist nach 30 Sekunden immer noch nicht erreichbar. Abbruch."
        exit 1
    fi
    sleep 2
done

echo "Datenbank ist erreichbar. Führe Migrationen aus..."
php bin/console doctrine:migrations:migrate --no-interaction

echo "Starte cache"
php bin/console cache:clear --env=prod

#rechte setzen
chown -R www-data:www-data var/

echo "Starte PHP-FPM..."
php-fpm -D

echo "Starte Nginx..."
exec nginx -g "daemon off;"
