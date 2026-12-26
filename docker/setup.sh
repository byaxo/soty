#!/bin/sh
# Genera una sola vez los secretos que usa compose.yaml. No sobrescribe los que ya existan.
set -eu
cd "$(dirname "$0")"

mkdir -p secrets
chmod 700 secrets

random() { head -c 32 /dev/urandom | base64 | tr -d '\n'; }

create() {
    [ -e "secrets/$1" ] && { echo "Ya existe docker/secrets/$1, no lo toco."; return; }
    printf '%s' "$2" > "secrets/$1"
    # Los contenedores lo leen con su propio usuario; la carpeta 700 lo cierra al resto del equipo.
    chmod 644 "secrets/$1"
    echo "Creado docker/secrets/$1"
}

create app_key "base64:$(random)"
create db_admin_password "$(random | tr '+/' '-_')"
create db_password "$(random | tr '+/' '-_')"
create mail_password ""
create spotify_client_secret ""

if [ ! -e ../.env ]; then
    cp env.example ../.env
    echo "Creado .env a partir de docker/env.example"
fi

echo
echo "Guarda una copia de docker/secrets/app_key en un lugar seguro:"
echo "sin ella no se pueden leer las reseñas ni las dedicatorias."
