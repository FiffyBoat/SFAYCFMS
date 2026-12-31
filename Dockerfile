# Stage 1: Install Composer dependencies and publish Filament static assets
FROM php:8.4-cli AS php_vendor

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libicu-dev \
    libpq-dev \
    libzip-dev \
    && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql pgsql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction

COPY . .

RUN mkdir -p \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache/data \
    storage/app/private \
    storage/app/public \
    storage/logs \
    bootstrap/cache \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && php artisan filament:assets

# Stage 2: Build Tailwind CSS + Vite frontend bundle
FROM node:22-alpine AS node_assets

WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
RUN npm ci

COPY resources ./resources
COPY app ./app
COPY --from=php_vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

RUN mkdir -p storage/framework/views && npm run build

# Stage 3: Production Apache + PHP 8.4 runtime
FROM php:8.4-apache

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y --no-install-recommends \
    libicu-dev \
    libpq-dev \
    libzip-dev \
    postgresql-client \
    && docker-php-ext-install -j"$(nproc)" bcmath intl opcache pdo_pgsql pgsql zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && printf '<Directory /var/www/html/public>\n    Options -Indexes +FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

RUN printf 'memory_limit=256M\nupload_max_filesize=16M\npost_max_size=20M\nopcache.enable=1\nopcache.validate_timestamps=0\nopcache.max_accelerated_files=10000\nopcache.memory_consumption=128\n' > /usr/local/etc/php/conf.d/sfyc.ini

COPY --from=php_vendor /var/www/html /var/www/html
COPY --from=node_assets /app/public/build /var/www/html/public/build

RUN sed -i 's/\r$//' /var/www/html/docker/start.sh \
    && chmod +x /var/www/html/docker/start.sh \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 10000

CMD ["/var/www/html/docker/start.sh"]
