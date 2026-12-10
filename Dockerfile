# ---- php dependencies ----
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize

# ---- frontend build ----
FROM node:20-alpine AS assets
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
# the JS imports Ziggy straight from vendor/
COPY --from=vendor /app/vendor/tightenco /app/vendor/tightenco
RUN npm run build

# ---- runtime: FrankenPHP = Caddy (automatic HTTPS) + PHP ----
FROM dunglas/frankenphp:1-php8.3
RUN install-php-extensions pdo_mysql zip bcmath opcache pcntl redis
ENV SERVER_NAME=:80
WORKDIR /app
COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY deploy/Caddyfile /etc/caddy/Caddyfile
COPY deploy/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
ENTRYPOINT ["/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
