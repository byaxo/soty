#!/bin/sh
set -eu

# Los secretos llegan como ficheros (docker compose "secrets"), no como variables
# visibles en "docker inspect".
for name in APP_KEY DB_PASSWORD SPOTIFY_CLIENT_SECRET; do
    file="/run/secrets/$(echo "$name" | tr '[:upper:]' '[:lower:]')"
    if [ -s "$file" ]; then
        value="$(cat "$file")"
        export "$name=$value"
    fi
done

if [ -z "${APP_KEY:-}" ]; then
    echo "Falta APP_KEY. Ejecuta ./docker/setup.sh antes de arrancar." >&2
    exit 1
fi

# storage y bootstrap/cache son volúmenes en memoria: se preparan en cada arranque.
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

if [ "$1" = "php-fpm" ]; then
    php artisan package:discover --quiet
    php artisan migrate --force
    php artisan optimize --quiet
    # En segundo plano: la web no espera a las portadas.
    php artisan catalog:warm >/dev/null 2>&1 &
fi

exec "$@"
