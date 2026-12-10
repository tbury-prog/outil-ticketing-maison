# Image de l'API Tickets (développement). L'image de production arrive au lot 6.
FROM php:8.3-cli

# gd et zip : exigés par PhpSpreadsheet (export Excel, § 11).
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libicu-dev libpng-dev \
    && docker-php-ext-install pdo_mysql zip intl bcmath gd \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --optimize

EXPOSE 8000
# Serveur PHP intégré appelé directement (et non « artisan serve », qui relit api/.env
# et écraserait les variables DB_* passées par docker-compose).
CMD ["sh", "-c", "cd public && exec php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"]
