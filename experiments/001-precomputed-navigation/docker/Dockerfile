FROM composer:2.11.4 AS composer
FROM php:8.5.14-fpm-trixie
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip=6.0-29+deb13u1 \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /experiment
