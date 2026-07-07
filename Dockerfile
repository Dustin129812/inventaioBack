# ==========================
# Stage 1 - Composer
# ==========================

FROM composer:2 AS composer

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-scripts \
    --optimize-autoloader \
    --ignore-platform-reqs

COPY . .

RUN composer dump-autoload --optimize


# ==========================
# Stage 2 - Runtime
# ==========================

FROM dunglas/frankenphp:php8.4

WORKDIR /app

ENV SERVER_ROOT=/app/public

RUN install-php-extensions \
    pdo_pgsql \
    gd \
    zip \
    opcache \
    intl \
    bcmath


COPY --from=composer /app/vendor ./vendor

COPY . .


RUN chown -R www-data:www-data \
    storage \
    bootstrap/cache
