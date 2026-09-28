FROM php:8.2-fpm

WORKDIR /var/www/html

# Systemabhängigkeiten + Nginx installieren
RUN apt-get update \
    && apt-get install -y \
        git \
        unzip \
        libicu-dev \
        libzip-dev \
        libonig-dev \
        libxml2-dev \
        nginx \
        htop \
    && docker-php-ext-install \
        intl \
        pdo_mysql \
        zip \
        opcache \
    && apt-get clean

# Nginx-Konfiguration für reines API-Backend einrichten
RUN rm -f /etc/nginx/sites-enabled/default \
    && rm -f /etc/nginx/sites-available/default

COPY docker/nginx.conf /etc/nginx/sites-available/default

RUN ln -s /etc/nginx/sites-available/default /etc/nginx/sites-enabled/default

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY . .

RUN composer install \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Berechtigungen für Cache, Logs setzen
RUN mkdir -p var/cache var/log \
    && chown -R www-data:www-data var /var/log/nginx /var/lib/nginx

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
