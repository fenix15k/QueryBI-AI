#!/usr/bin/env bash
# Instalación SIN Docker: crea el proyecto Laravel 11 y superpone el código de QueryBI AI.
# Requisitos: PHP >= 8.2 (pdo_mysql, mbstring, zip), Composer, MySQL 8 / MariaDB 10.6+.
set -euo pipefail
cd "$(dirname "$0")"

if [ ! -f artisan ]; then
  echo "▶ Descargando el esqueleto de Laravel 11..."
  composer create-project laravel/laravel:^11.0 _base --prefer-dist --no-interaction
  # Copiar el esqueleto SIN pisar nuestros archivos
  cp -rn _base/. .
  rm -rf _base
  composer install --no-interaction
fi

[ -f .env ] || { cp .env.example .env; echo "▶ Se creó .env: edítelo (DB_*, claves de IA)."; }
php artisan key:generate --force
echo
echo "Antes de continuar: cree las bases y el usuario de solo lectura (ver README, sección 'Sin Docker')."
echo "Luego ejecute:  php artisan migrate --seed && php artisan serve"
