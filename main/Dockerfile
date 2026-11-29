## Stage 1
FROM node:22-bookworm-slim AS frontend

WORKDIR /app

COPY package*.json .npmrc ./
RUN npm ci

COPY . .
RUN npm run build

## Stage 2
FROM php:8.4-apache-bookworm AS application

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libpq-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libicu-dev \
    libzip-dev \
    libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd intl pdo_pgsql pgsql zip opcache pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . .

RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --optimize-autoloader \
    && mkdir -p storage/app/private \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY --from=frontend /app/public/ ./public/

COPY docker/kody-uploads.ini /usr/local/etc/php/conf.d/kody-uploads.ini
COPY docker/kody-apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/kody-entrypoint.sh /usr/local/bin/kody-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/kody-entrypoint \
    && chmod 755 /usr/local/bin/kody-entrypoint \
    && printf '%s\n' 'Listen ${PORT}' > /etc/apache2/ports.conf

ENV PORT=8000
RUN apache2ctl configtest
EXPOSE 8000

CMD ["kody-entrypoint"]

