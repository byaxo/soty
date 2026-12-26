#!/bin/sh
# PHP-FPM y Caddy en el mismo contenedor. El HTTPS lo pone el alojamiento, que está delante.
set -eu

export SITE_ADDRESS=":${PORT:-10000}" PHP_UPSTREAM=127.0.0.1:9000
# Al contenedor solo se llega a través del proxy del alojamiento, que va detrás de Cloudflare:
# Cloudflare siempre reescribe CF-Connecting-IP, así que nadie puede falsear su IP.
export TRUSTED_PROXIES="${TRUSTED_PROXIES:-0.0.0.0/0 ::/0}" CLIENT_IP_HEADERS="${CLIENT_IP_HEADERS:-CF-Connecting-IP}"

php-fpm &
php=$!
caddy run --config /etc/caddy/Caddyfile --adapter caddyfile &
web=$!
trap 'kill -TERM "$php" "$web" 2>/dev/null; wait; exit 0' TERM INT

# Si uno de los dos se para, el contenedor también, para que se reinicie entero.
while kill -0 "$php" 2>/dev/null && kill -0 "$web" 2>/dev/null; do
    sleep 2 &
    wait $!
done
kill -TERM "$php" "$web" 2>/dev/null || true
exit 1
