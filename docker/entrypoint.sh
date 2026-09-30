#!/bin/bash
set -e

MAX_TRIES=15
TRIES=0

echo "Warte auf Datenbank..."

until php bin/console dbal:run-sql "SELECT 1"; do
    TRIES=$((TRIES + 1))

    if [ "$TRIES" -ge "$MAX_TRIES" ]; then
        echo "Fehler: Die Datenbank ist nach 30 Sekunden nicht erreichbar."
        exit 1
    fi

    echo "Datenbank noch nicht bereit... Versuch $TRIES/$MAX_TRIES"
    sleep 2
done

echo "Datenbank ist erreichbar."

echo "Prüfe Migrationen..."
php bin/console doctrine:migrations:status

echo "Führe Migrationen aus..."
php bin/console doctrine:migrations:migrate --no-interaction

echo "Leere Production-Cache..."
php bin/console cache:clear --env=prod

echo "Setze Rechte..."
chown -R www-data:www-data var/

echo "Starte PHP-FPM..."
php-fpm -D

echo "Starte Nginx..."
exec nginx -g "daemon off;"
