#!/bin/sh
# Importa los 32 millones de canciones de MusicBrainz:  docker compose exec -d app soty-canciones
# php.ini prohíbe lanzar programas, para que la web nunca pueda. Aquí hacen falta curl, zstd y tar,
# y se permiten solo en este proceso.
exec php -d disable_functions= artisan catalog:full --no-ansi > "${SOTY_SONGS:-/srv/songs}/progreso.txt" 2>&1
