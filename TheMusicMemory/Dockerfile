# ---- Étape 1 : build des assets front (Vite) ----
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json bun.lock ./
RUN npm install
COPY resources resources
COPY vite.config.js ./
RUN npm run build

# ---- Étape 2 : application PHP ----
FROM php:8.4-cli
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-scripts --no-interaction

COPY . .
COPY --from=assets /app/public/build public/build

RUN mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && php artisan package:discover --ansi

ENV APP_ENV=production \
    APP_DEBUG=false

EXPOSE 8000
CMD ["sh", "-c", "php artisan serve --no-reload --host=0.0.0.0 --port=${PORT:-8000}"]