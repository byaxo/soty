#!/bin/sh
set -eu

# Los secretos llegan como ficheros (docker compose "secrets"), no como variables
# visibles en "docker inspect".
for name in APP_KEY DB_PASSWORD MAIL_PASSWORD SPOTIFY_CLIENT_SECRET; do
    file="/run/secrets/$(echo "$name" | tr '[:upper:]' '[:lower:]')"
    if [ -s "$file" ]; then
        value="$(cat "$file")"
        export "$name=$value"
    fi
done

# Render genera claves de 32 bytes en base64, pero sin el prefijo que espera Laravel, y da la dirección de la web.
case "${APP_KEY:-base64:}" in
    base64:*) ;;
    *) export APP_KEY="base64:$APP_KEY" ;;
esac
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-https://localhost}}"

if [ -z "${APP_KEY:-}" ]; then
    echo "Falta APP_KEY. Ejecuta ./docker/setup.sh antes de arrancar." >&2
    exit 1
fi

# storage y bootstrap/cache son volúmenes en memoria: se preparan en cada arranque.
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

if [ "$1" = "php-fpm" ] || [ "$1" = "soty-single" ]; then
    php artisan package:discover --quiet
    php artisan migrate --force
    php artisan optimize --quiet
fi

exec "$@"
