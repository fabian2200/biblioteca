#!/usr/bin/env bash
# Despliegue y actualizacion, despues de copiar el proyecto con copiar-desde-disco.sh:
#   sudo bash /var/www/biblioteca/docs/despliegue/desplegar.sh
# Se ejecuta como root; los comandos de la aplicacion (composer, npm, artisan) corren como www-data.
# Idempotente: sirve para el primer despliegue y para cada actualizacion posterior. Necesita internet (descarga dependencias).
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Ejecuta con sudo."; exit 1; }
RAIZ="${RAIZ:-/var/www/biblioteca}"
cd "$RAIZ"

w() { runuser -u www-data -- env HOME=/var/www "$@"; }   # ejecutar como www-data

[ -f artisan ] || { echo "No encuentro el proyecto en $RAIZ. Primero ejecuta copiar-desde-disco.sh."; exit 1; }
[ -f .env ] || { echo "Falta $RAIZ/.env (parte de docs/despliegue/.env.produccion.ejemplo)."; exit 1; }
chown -R www-data:www-data "$RAIZ"
grep -q '^APP_KEY=base64:' .env || w php artisan key:generate --force

echo "== Dependencias PHP"
w composer install --no-dev --optimize-autoloader --no-interaction

echo "== Frontend"
w npm ci
w npm run build

echo "== Laravel"
w php artisan config:cache
w php artisan route:cache
w php artisan mongo:indices

# Datos derivados, solo si la bandera correspondiente esta encendida
bandera() { grep -qE "^$1=true" .env; }
if bandera BUSQUEDA_MODERNA;   then w php artisan busqueda:reconstruir || echo "AVISO: busqueda:reconstruir fallo"; fi
if bandera CORRECTOR_INTERNO;  then w php artisan corrector:construir  || echo "AVISO: corrector:construir fallo"; fi
if bandera BUSQUEDA_SEMANTICA; then w php artisan busqueda:vectorizar  || echo "AVISO: busqueda:vectorizar fallo"; fi

echo "== Permisos y recarga"
chown -R www-data:www-data storage bootstrap/cache
systemctl reload php8.2-fpm   # limpia OPcache (validate_timestamps=0)
systemctl reload nginx

echo "== Verificacion"
w php artisan tareas:estado || echo "AVISO: la cola tiene pendientes o fallidas"
echo "Despliegue terminado."
