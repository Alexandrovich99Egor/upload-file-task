FROM php:8.4-fpm-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql bcmath sockets \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

RUN printf 'upload_max_filesize=10M\npost_max_size=12M\n' \
    > "$PHP_INI_DIR/conf.d/uploads.ini"
