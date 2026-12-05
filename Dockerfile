FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev unzip \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql pdo_pgsql opcache \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

ENV APP_ENV=production \
    APP_DEBUG=false \
    MEAL_UPLOADS_ENABLED=false \
    LOG_CHANNEL=stderr \
    PORT=10000 \
    COMPOSER_ALLOW_SUPERUSER=1

COPY . .
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/start.sh /usr/local/bin/food-avenue-start

RUN printf '%s\n' 'Listen 0.0.0.0:${PORT}' > /etc/apache2/ports.conf \
    && sed -i 's/\r$//' /usr/local/bin/food-avenue-start \
    && chmod 0755 /usr/local/bin/food-avenue-start \
    && mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && composer check-platform-reqs --no-dev \
    && chown -R www-data:www-data bootstrap/cache storage

EXPOSE 10000

CMD ["food-avenue-start"]
