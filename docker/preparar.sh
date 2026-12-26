#!/bin/sh
# Lo primero que arranca. Crea las claves la primera vez y deja cada carpeta de datos/ a nombre
# del único servicio que la usa. Nunca sobrescribe una clave que ya exista.
set -eu
umask 077

random() { head -c 32 /dev/urandom | base64 | tr -d '\n'; }

# create <archivo> <valor>
create() {
    [ -e "/datos/claves/$1" ] && return
    printf '%s' "$2" > "/datos/claves/$1.nueva"
    mv "/datos/claves/$1.nueva" "/datos/claves/$1"
    echo "Creada datos/claves/$1"
}

# own <usuario> <carpeta>...
own() {
    user="$1"; shift
    mkdir -p "$@"
    chown "$user:$user" "$@"
    chmod 700 "$@"
}

mkdir -p /datos/claves/app /datos/claves/db
create app/app_key "base64:$(random)"
create app/db_password "$(random | tr '+/' '-_')"
create app/spotify_client_secret ""
create db/db_admin_password "$(random | tr '+/' '-_')"
# La misma en los dos lados: la base de datos la usa una vez, al crearse.
cp /datos/claves/app/db_password /datos/claves/db/db_password

chown -R 82:82 /datos/claves/app
chown -R 70:70 /datos/claves/db
own 70 /datos/db
own 82 /datos/portadas /datos/canciones
own 1000 /datos/clave-android /datos/caddy /datos/caddy/data /datos/caddy/config
own 1000 /datos/apk
chmod 755 /datos/apk

echo "Todo listo. Guarda una copia de datos/claves/app/app_key: sin ella no se pueden leer las reseñas."
touch /tmp/listo

# Se queda esperando, sin gastar nada: los gestores como Dockge dan por parado
# un proyecto entero si uno de sus contenedores termina.
exec sleep infinity
