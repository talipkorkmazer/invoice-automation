FROM php:8.4-cli-alpine

WORKDIR /var/www/html

RUN apk add --no-cache bash icu-dev libzip-dev sqlite-dev tar \
    && docker-php-ext-install intl pdo pdo_sqlite zip opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts

COPY . .

RUN composer dump-autoload --optimize \
    && chmod +x docker/entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8080"]
