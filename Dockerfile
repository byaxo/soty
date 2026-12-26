# syntax=docker/dockerfile:1

# --- Dependencias de PHP -----------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative --no-scripts

# --- CSS y JavaScript --------------------------------------------------------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# --- Aplicación (PHP-FPM, sin root) ------------------------------------------
FROM php:8.3-fpm-alpine AS app
RUN apk add --no-cache --virtual .build postgresql-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql opcache \
    && apk del .build \
    && apk add --no-cache libpq zstd \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && rm -f /usr/local/etc/php-fpm.d/*.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-soty.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/soty.conf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/soty-entrypoint
COPY --chmod=755 docker/canciones.sh /usr/local/bin/soty-canciones
WORKDIR /srv/soty
# El código es de root: el proceso de PHP puede leerlo, pero no cambiarlo.
COPY --from=vendor /app ./
COPY --from=assets /app/public/build ./public/build
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && php artisan package:discover --ansi \
    && php artisan catalog:build \
    && mkdir /srv/covers /srv/songs /srv/apk \
    && chown -R www-data:www-data storage bootstrap/cache /srv/covers /srv/songs \
    && chown 1000:1000 /srv/apk
USER www-data
ENTRYPOINT ["soty-entrypoint"]
CMD ["php-fpm"]
HEALTHCHECK --interval=15s --timeout=3s --start-period=30s \
    CMD php -r 'exit(@fsockopen("127.0.0.1", 9000) ? 0 : 1);'

# --- Servidor web (HTTPS) ----------------------------------------------------
FROM caddy:2-alpine AS web
# Escucha en puertos altos, así que no necesita ningún permiso especial.
RUN setcap -r /usr/bin/caddy \
    && mkdir -p /data /config && chown -R 1000:1000 /data /config
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY --from=app /srv/soty/public /srv/soty/public
USER 1000:1000
HEALTHCHECK --interval=15s --timeout=3s --start-period=10s \
    CMD wget -q -O /dev/null http://127.0.0.1:2020/ || exit 1
