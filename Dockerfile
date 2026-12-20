FROM php:8.4-cli-bookworm
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libonig-dev unzip \
    && docker-php-ext-install pdo_pgsql \
    && if ! php -m | grep -qi '^mbstring$'; then docker-php-ext-install mbstring; fi \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --prefer-dist --no-interaction --no-progress
COPY . /app/
RUN mkdir -p runtime web/uploads web/assets && chown -R www-data:www-data runtime web/uploads web/assets
USER www-data
EXPOSE 8080
CMD ["sh","-c","php yii setup && exec php -d upload_max_filesize=6M -d post_max_size=60M -S 0.0.0.0:8080 -t web web/index.php"]
