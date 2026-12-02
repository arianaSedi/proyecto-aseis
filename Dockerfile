FROM php:8.4-apache-bookworm AS laravel

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl git unzip libicu-dev libpng-dev libpq-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" bcmath exif gd intl pcntl pdo_mysql pdo_pgsql zip \
    && a2enmod rewrite headers expires \
    && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' \
        /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\nOptions FollowSymLinks\nAllowOverride All\nRequire all granted\n</Directory>\n' \
        > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# La carpeta usa distintas mayúsculas en Git y en el directorio de Windows.
COPY ["Servidor */apache/evidencias.ini", "/usr/local/etc/php/conf.d/evidencias.ini"]

ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY artisan phpunit.xml ./
COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY database/ database/
COPY public/ public/
COPY resources/ resources/
COPY routes/ routes/
COPY tests/ tests/

RUN mkdir -p bootstrap/cache storage/app/private storage/app/public \
        storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-interaction --optimize \
    && ln -s ../storage/app/public public/storage \
    && chown -R www-data:www-data bootstrap/cache storage

FROM node:24-bookworm-slim AS assets
WORKDIR /var/www/html

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY --from=laravel /var/www/html/app/ app/
COPY --from=laravel /var/www/html/resources/ resources/
COPY --from=laravel /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views/ \
    vendor/laravel/framework/src/Illuminate/Pagination/resources/views/
RUN npm run build && test -s public/build/manifest.json

FROM laravel
COPY --from=assets /var/www/html/public/build/ public/build/
