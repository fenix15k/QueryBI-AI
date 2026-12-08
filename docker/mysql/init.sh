#!/bin/bash
# Se ejecuta UNA vez al crear el volumen de MySQL.
# Crea la base de ejemplo y el usuario de SOLO LECTURA con el que la app consulta (mínimo privilegio).
set -e
DEMO_DB="${DEMO_DB_DATABASE:-ventas_demo}"
RO_USER="${DEMO_DB_RO_USERNAME:-querybi_ro}"
RO_PASS="${DEMO_DB_RO_PASSWORD:-querybi_ro_secret}"

mysql -uroot -p"${MYSQL_ROOT_PASSWORD}" <<SQL
CREATE DATABASE IF NOT EXISTS \`${DEMO_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON \`${DEMO_DB}\`.* TO '${MYSQL_USER}'@'%';
CREATE USER IF NOT EXISTS '${RO_USER}'@'%' IDENTIFIED BY '${RO_PASS}';
GRANT SELECT ON \`${DEMO_DB}\`.* TO '${RO_USER}'@'%';
FLUSH PRIVILEGES;
SQL
