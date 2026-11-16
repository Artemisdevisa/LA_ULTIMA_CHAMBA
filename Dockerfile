# ---------- 1) compila los assets del frontend (Vite) ----------
FROM node:22-slim AS assets
WORKDIR /app
COPY package*.json ./
RUN npm install
COPY . .
RUN npm run build

# ---------- 2) imagen de la aplicación (PHP-FPM + Laravel) ----------
FROM php:8.4-fpm AS app
RUN apt-get update && apt-get install -y --no-install-recommends unzip \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .
COPY --from=assets /app/public/build ./public/build

RUN composer install --no-dev --no-interaction --optimize-autoloader \
    && php -r "file_exists('.env') || copy('.env.example', '.env');" \
    && php artisan key:generate --ansi \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

CMD until php -r "new PDO('mysql:host='.getenv('DB_HOST').';port='.getenv('DB_PORT'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" >/dev/null 2>&1; do sleep 2; done \
    && php artisan migrate --force \
    && php artisan db:seed --force \
    && php-fpm

# ---------- 3) imagen web (Nginx sirviendo los assets + proxy a PHP-FPM) ----------
FROM nginx:1.27-alpine AS web
COPY --from=app /var/www/html/public /var/www/html/public
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
