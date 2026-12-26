#!/bin/sh
# La web usa un rol sin privilegios de administración: solo es dueña de su propia base de datos.
set -eu

psql -v ON_ERROR_STOP=1 -U postgres -d postgres -v password="$(cat /run/secrets/db_password)" <<'SQL'
CREATE ROLE soty LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE PASSWORD :'password';
CREATE DATABASE soty OWNER soty;
REVOKE ALL ON DATABASE soty FROM PUBLIC;
SQL
