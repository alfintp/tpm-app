# ============================================================
# Dockerfile (DEV) untuk Laravel + Inertia.js + Vue
# ============================================================
# - Source code TIDAK dimasukkan ke image: di-mount dari host
#   (lihat docker-compose.yml), jadi edit PHP/Blade langsung berlaku.
# - Frontend dikerjakan di host: `npm run dev` (HMR) atau `npm run build`.
# - Production ada di cPanel, bukan dari image ini.
# ============================================================

FROM php:8.2-fpm-alpine

WORKDIR /var/www/html

# - libpng-dev, libzip-dev: untuk extension gd & zip
# - mysql-client: untuk artisan dll
RUN apk add --no-cache \
    libpng-dev \
    libzip-dev \
    zip \
    unzip \
    mysql-client \
    && docker-php-ext-install \
    pdo_mysql \
    gd \
    zip \
    bcmath \
    opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Dependency PHP (termasuk dev: tinker, phpunit, mockery).
# Hasilnya dipakai sebagai isi awal volume `vendor-data`.
ENV COMPOSER_HOME=/tmp/composer
COPY composer.json composer.lock ./
RUN --mount=type=cache,target=/tmp/composer/cache \
    composer install --no-interaction --no-scripts --prefer-dist

COPY docker/php/dev.ini /usr/local/etc/php/conf.d/zz-dev.ini
COPY docker/php/fpm.conf /usr/local/etc/php-fpm.d/zz-dev.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000

CMD ["/usr/local/bin/entrypoint.sh"]
