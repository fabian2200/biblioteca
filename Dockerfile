# Imagen de desarrollo/pruebas: PHP 8.2 + extensión mongodb + Node para compilar el frontend.
FROM php:8.2-cli

RUN apt-get update && apt-get install -y --no-install-recommends git unzip libzip-dev libicu-dev nodejs npm \
    && docker-php-ext-install zip intl \
    && pecl install mongodb && docker-php-ext-enable mongodb \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . /app
RUN composer install --no-interaction --prefer-dist && npm ci && npm run build

EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
