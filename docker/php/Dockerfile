FROM php:8.4-fpm-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libzip-dev libicu-dev libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev libsodium-dev mariadb-client \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql intl gd zip sodium pcntl posix bcmath opcache \
 && pecl install redis && docker-php-ext-enable redis \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/entrypoint.sh /usr/local/bin/simbintal-entrypoint
RUN chmod +x /usr/local/bin/simbintal-entrypoint
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/zz-uploads.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/zz-opcache.ini
WORKDIR /var/www/html
ENTRYPOINT ["simbintal-entrypoint"]
CMD ["php-fpm"]
