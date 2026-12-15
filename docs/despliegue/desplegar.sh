#!/usr/bin/env bash
# Despliegue y actualización (en el servidor):
#   sudo bash /var/www/biblioteca/docs/despliegue/desplegar.sh [rama]
# Se ejecuta como root; los comandos de la aplicación (git, composer, npm, artisan) corren como www-data.
# Idempotente: sirve para el primer despliegue y para cada actualización posterior.
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Ejecuta con sudo."; exit 1; }
RAMA="${1:-main}"
# OMITIR_RESPALDO=1 solo en el primer despliegue (aún no hay datos que respaldar).
OMITIR_RESPALDO="${OMITIR_RESPALDO:-0}"
RAIZ="${RAIZ:-/var/www/biblioteca}"
cd "$RAIZ"

w() { runuser -u www-data -- env HOME=/var/www "$@"; }   # ejecutar como www-data

[ -f .env ] || { echo "Falta $RAIZ/.env (parte de docs/despliegue/.env.produccion.ejemplo)."; exit 1; }
chown -R www-data:www-data "$RAIZ"
grep -q '^APP_KEY=base64:' .env || w php artisan key:generate --force

# Reglas: (1) nunca se actualiza sin respaldo previo; (2) la búsqueda por significado exige el modelo de embeddings.
bandera() { grep -qE "^$1=true" .env; }
if bandera BUSQUEDA_SEMANTICA && ! grep -qE '^IA_MODELO_EMBEDDINGS=.+' .env; then
  echo "BUSQUEDA_SEMANTICA=true exige IA_MODELO_EMBEDDINGS=bge-m3 en .env (y ollama pull bge-m3)."; exit 1
fi
if [ "$OMITIR_RESPALDO" != "1" ] && [ -f vendor/autoload.php ]; then
  echo "== Respaldo previo (se aborta si falla)"
  w php artisan mongo:respaldar
fi

echo "== Código ($RAMA)"
w git fetch --all --prune
w git checkout "$RAMA"
w git pull --ff-only origin "$RAMA"

echo "== Dependencias PHP"
w composer install --no-dev --optimize-autoloader --no-interaction

echo "== Frontend"
w npm ci
w npm run build

echo "== Laravel"
w php artisan config:cache
w php artisan route:cache
w php artisan mongo:indices

# Datos derivados, solo si la bandera correspondiente está encendida
if bandera BUSQUEDA_MODERNA;   then w php artisan busqueda:reconstruir || echo "AVISO: busqueda:reconstruir falló"; fi
if bandera CORRECTOR_INTERNO;  then w php artisan corrector:construir  || echo "AVISO: corrector:construir falló"; fi
if bandera BUSQUEDA_SEMANTICA; then w php artisan busqueda:vectorizar  || echo "AVISO: busqueda:vectorizar falló"; fi

echo "== Permisos y recarga"
chown -R www-data:www-data storage bootstrap/cache
systemctl reload php8.2-fpm   # limpia OPcache (validate_timestamps=0)
systemctl reload nginx

echo "== Verificación"
w php artisan tareas:estado || echo "AVISO: la cola tiene pendientes o fallidas"
echo "Despliegue terminado."
