# Kanzlist – Web (Symfony 7.4 LTS)
# Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.

# --- Abhängigkeiten (nur beim Build; zur Laufzeit wird nichts nachgeladen)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative

# --- Laufzeit
FROM php:8.4-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libzip-dev \
 && docker-php-ext-install zip opcache \
 && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/kanzlist.ini
COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    DATA_DIR=/data

WORKDIR /var/www/app
COPY --from=vendor /app /var/www/app
RUN rm -rf docker Dockerfile var .env.local .env.dev \
 && php bin/console cache:warmup \
 && chown -R www-data:www-data var

ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
