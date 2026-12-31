FROM php:8.3-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libicu-dev libonig-dev \
    && docker-php-ext-install pdo_pgsql mbstring intl zip bcmath opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

ENV PORT=10000
EXPOSE 10000

CMD ["sh", "-c", "APP_DB_URL=\"${DB_URL:-}\"; if [ -n \"${MIGRATION_DB_URL:-}\" ]; then export DB_URL=\"${MIGRATION_DB_URL}\"; fi; php artisan migrate --force || exit $?; export DB_URL=\"${APP_DB_URL}\"; exec php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"]
