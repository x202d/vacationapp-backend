FROM registry.tuemmler.me/konstantin/gitlab-base-image-prod:php8.5

WORKDIR /var/www/html

# Eigener Layer: Die Pakete werden nur neu installiert, wenn sich diese Dateien ändern.
COPY composer.json composer.lock symfony.lock ./
RUN composer install \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-autoloader \
    --no-scripts

COPY . .

RUN composer dump-autoload --optimize

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Berechtigungen für Cache, Logs setzen
RUN mkdir -p var/cache var/log \
    && chown -R www-data:www-data var /var/log/nginx /var/lib/nginx

# Am Ende, weil sich diese Werte bei jedem Build ändern und sonst den Cache ungültig machen.
ARG APP_VERSION=dev
ARG APP_COMMIT=unknown
ARG APP_BRANCH=unknown
ARG APP_BUILD_DATE=unknown

ENV APP_VERSION=${APP_VERSION} \
    APP_COMMIT=${APP_COMMIT} \
    APP_BRANCH=${APP_BRANCH} \
    APP_BUILD_DATE=${APP_BUILD_DATE}

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
