FROM php:8.4-cli-alpine
ENV COMPOSER_ALLOW_SUPERUSER=1
# PHP extensions: pdo_pgsql = talk to PostgreSQL, redis = talk to Redis, pcntl = queue worker
COPY --from=ghcr.io/mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql redis pcntl
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
# Copy only the dependency lists first so Docker can cache this slow step
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-dev \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views \
 storage/logs bootstrap/cache \
 && chmod -R 777 storage bootstrap/cache
EXPOSE 8000
CMD ["php", "artisan", "serve", "--no-reload", "--host=0.0.0.0", "--port=8000"]