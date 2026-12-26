#!/bin/sh
# Importa los 32 millones de canciones de MusicBrainz:  escribe soty-canciones en la terminal del contenedor "app"
# php.ini prohíbe lanzar programas, para que la web nunca pueda. Aquí hacen falta curl, zstd y tar,
# y se permiten solo en este proceso.
# Sigue en segundo plano aunque se cierre la terminal.
log="${SOTY_SONGS:-/srv/songs}/progreso.txt"
setsid php -d disable_functions= artisan catalog:full --no-ansi > "$log" 2>&1 < /dev/null &
echo "En marcha. Puedes cerrar esta terminal. Para ver cómo va:  cat $log"
