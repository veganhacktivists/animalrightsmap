# syntax=docker/dockerfile:1

FROM php:8.4-fpm-trixie AS php
RUN apt-get update \
    && apt-get install --yes --no-install-recommends curl nginx supervisor \
    && rm -rf /var/lib/apt/lists/*
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisord.conf
WORKDIR /app

FROM php AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update \
    && apt-get install --yes --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader

FROM php
COPY . /app
COPY --from=vendor /app/vendor /app/vendor
EXPOSE 3000
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl --fail --silent --show-error --output /dev/null http://localhost:3000/ || exit 1
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
