FROM composer:2.11.4 AS composer
FROM php:8.5.14-fpm-trixie
RUN docker-php-ext-install pdo_mysql
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /experiment
