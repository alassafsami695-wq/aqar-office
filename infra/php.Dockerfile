FROM php:8.3.28-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev libonig-dev libxml2-dev && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp && docker-php-ext-install -j2 pdo_mysql intl zip gd bcmath pcntl exif mbstring && pecl install redis-6.2.0 && docker-php-ext-enable redis
COPY --from=composer:2.8.12 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY backend/ ./
RUN composer dump-autoload --no-scripts && mkdir -p storage/framework/sessions storage/framework/cache storage/framework/views storage/app storage/logs && php artisan package:discover
