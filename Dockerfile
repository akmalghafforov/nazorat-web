# --- Front-end assets ---
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js ./
# Tailwind scans Blade views and PHP classes for class names.
COPY app ./app
RUN npm run build

# --- PHP dependencies ---
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader --ignore-platform-reqs

# --- Runtime ---
FROM php:8.4-fpm-alpine
RUN apk add --no-cache su-exec postgresql-client tar age icu-libs libzip libpng freetype libjpeg-turbo \
    && apk add --no-cache --virtual .build $PHPIZE_DEPS icu-dev libzip-dev postgresql-dev libpng-dev freetype-dev libjpeg-turbo-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl zip gd opcache bcmath \
    && apk del .build
COPY docker/php.ini /usr/local/etc/php/conf.d/nazorat.ini

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
RUN rm -rf tests node_modules .env \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs storage/app/private \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/nazorat-entrypoint
RUN chmod +x /usr/local/bin/nazorat-entrypoint
ENTRYPOINT ["nazorat-entrypoint"]
CMD ["php-fpm"]
