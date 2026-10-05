FROM registry.tuemmler.me/konstantin/gitlab-base-image-prod:php8.5

WORKDIR /var/www/html

ARG APP_VERSION=dev
ARG APP_COMMIT=unknown
ARG APP_BRANCH=unknown
ARG APP_BUILD_DATE=unknown

ENV APP_VERSION=${APP_VERSION} \
    APP_COMMIT=${APP_COMMIT} \
    APP_BRANCH=${APP_BRANCH} \
    APP_BUILD_DATE=${APP_BUILD_DATE}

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
