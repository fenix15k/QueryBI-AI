#!/bin/sh
set -e
cd /var/www/html

# 1) APP_KEY persistente: si cambiara, se perderían las sesiones y las contraseñas cifradas de las fuentes.
if [ -z "$APP_KEY" ]; then
  if [ ! -f storage/app_key ]; then
    php artisan key:generate --show > storage/app_key
  fi
  export APP_KEY="$(cat storage/app_key)"
fi

# 2) Esperar a MySQL
echo "Esperando a la base de datos..."
i=0
until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0);} catch (Throwable $e) { exit(1);}' ; do
  i=$((i+1)); [ "$i" -gt 60 ] && echo "No se pudo conectar a la base de datos" && exit 1
  sleep 2
done

# 3) Migraciones y datos iniciales (solo la primera vez)
php artisan migrate --force
if [ ! -f storage/.seeded ]; then
  php artisan db:seed --force
  touch storage/.seeded
fi

php artisan config:cache >/dev/null 2>&1 || true
php artisan route:cache  >/dev/null 2>&1 || true
php artisan view:cache   >/dev/null 2>&1 || true

chown -R www-data:www-data storage bootstrap/cache
exec "$@"
