# syntax=docker/dockerfile:1
# ───────────────────────── Etapa base: PHP-FPM + Laravel 11 + código de QueryBI AI ─────────────────────────
FROM php:8.3-fpm-bookworm AS app

RUN apt-get update && apt-get install -y --no-install-recommends git unzip libzip-dev libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring zip bcmath opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

# Esqueleto oficial de Laravel 11 (el repositorio solo contiene NUESTRO código sobre ese esqueleto)
RUN composer create-project laravel/laravel:^11.0 . --prefer-dist --no-interaction \
    && rm -f .env

# Código de la aplicación (se superpone al esqueleto)
COPY app/ ./app/
COPY bootstrap/app.php ./bootstrap/app.php
COPY config/querybi.php ./config/querybi.php
COPY database/ ./database/
COPY lang/ ./lang/
COPY resources/views/ ./resources/views/
COPY routes/ ./routes/
COPY public/css/ ./public/css/
COPY public/js/ ./public/js/
COPY tests/ ./tests/

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-querybi.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-querybi.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && composer dump-autoload --optimize \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]

# ───────────────────────── Etapa web: Nginx con los archivos públicos ─────────────────────────
FROM nginx:1.27-alpine AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
