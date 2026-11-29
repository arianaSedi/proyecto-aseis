FROM node:24-bookworm-slim AS node

FROM php:8.4-apache-bookworm

# Instalar dependencias del sistema
RUN apt-get update && apt-get install -y \
    git nano unzip curl zip \
    libpng-dev libonig-dev libxml2-dev \
    libpq-dev libzip-dev libicu-dev \
    && docker-php-ext-install \
    pdo_mysql pdo_pgsql mbstring exif \
    pcntl bcmath gd zip intl \
    && rm -rf /var/lib/apt/lists/*

# Instalar Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Instalar Node.js y NPM
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules

RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

ENV COMPOSER_ALLOW_SUPERUSER=1

# Activar módulos de Apache
RUN a2enmod rewrite headers expires

# Configurar Laravel
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' \
    /etc/apache2/sites-available/000-default.conf

RUN printf '<Directory /var/www/html/public>\nOptions FollowSymLinks\nAllowOverride All\nRequire all granted\n</Directory>\n' \
    > /etc/apache2/conf-available/z-laravel.conf \
    && a2enconf z-laravel

WORKDIR /var/www/html

EXPOSE 80

CMD ["apache2-foreground"]