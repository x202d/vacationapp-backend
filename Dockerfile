FROM php:8.2-fpm-alpine

WORKDIR /var/www/app

RUN apk add --no-cache \
    bash \
    git \
    unzip \
    libzip-dev \
    icu-dev \
    oniguruma-dev \
    libpng-dev \
    libxml2-dev \
    $PHPIZE_DEPS \
    && docker-php-ext-configure zip \
    && docker-php-ext-install pdo_mysql zip intl opcache \
    && curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

COPY composer.json composer.lock* ./
RUN composer install --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader

COPY . .

RUN composer dump-autoload --optimize --no-interaction \
    && php bin/console cache:clear --env=prod --no-debug \
    && chown -R www-data:www-data var public

EXPOSE 9000

CMD ["php-fpm"]
