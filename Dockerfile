FROM node:22-bookworm-slim AS assets

WORKDIR /app
COPY . .
RUN npm ci && npm run build

FROM dunglas/frankenphp:1-php8.4-bookworm

RUN install-php-extensions pdo_mysql mbstring intl zip bcmath

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .
COPY --from=assets /app/public/build /app/public/build

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY Caddyfile /etc/frankenphp/Caddyfile

EXPOSE 80
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]