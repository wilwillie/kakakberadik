FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js .
RUN npm run build

FROM dunglas/frankenphp:1-php8.3-bookworm AS app
WORKDIR /app
RUN install-php-extensions pdo_pgsql intl gd zip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts
COPY . .
COPY docker/php-upload.ini /usr/local/etc/php/conf.d/php-upload.ini
COPY --from=frontend /app/public/build public/build
RUN composer dump-autoload --optimize
RUN php artisan event:cache && php artisan view:cache
COPY Caddyfile /etc/frankenphp/Caddyfile
EXPOSE 8080
