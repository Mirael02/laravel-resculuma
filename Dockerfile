# Stage 1: Build aset Vite (CSS/JS)
FROM node:22-alpine AS node-builder
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources/ resources/
COPY vite.config.js ./
RUN npm run build

# Stage 2: Runtime PHP + Nginx
FROM serversideup/php:8.3-fpm-nginx-alpine AS production
USER root
RUN install-php-extensions pdo_mysql intl bcmath gd zip
USER www-data

COPY --chown=www-data:www-data composer.json composer.lock /var/www/html/
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction

COPY --chown=www-data:www-data . /var/www/html/
COPY --from=node-builder --chown=www-data:www-data /app/public/build /var/www/html/public/build

RUN composer dump-autoload --optimize \
    && composer run-script post-autoload-dump

ENV AUTORUN_ENABLED=true
ENV AUTORUN_LARAVEL_MIGRATION=true