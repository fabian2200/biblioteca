#!/usr/bin/env bash
# Copia el proyecto desde el disco externo al servidor (primera instalacion y cada actualizacion):
#   sudo bash copiar-desde-disco.sh /ruta/del/disco/biblioteca
# No toca lo que ya existe en el servidor y no debe pisarse: el archivo .env, los registros, las copias de seguridad,
# el indice del corrector, los PDF generados ni las imagenes que suben los usuarios.
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Ejecuta con sudo."; exit 1; }

ORIGEN="${1:-}"
DESTINO="${RAIZ:-/var/www/biblioteca}"

[ -n "$ORIGEN" ] || { echo "Uso: sudo bash copiar-desde-disco.sh /ruta/del/disco/biblioteca"; exit 1; }
[ -f "$ORIGEN/artisan" ] || { echo "No encuentro el proyecto en: $ORIGEN (debe contener el archivo 'artisan'). Revisa la ruta."; exit 1; }
command -v rsync >/dev/null || { apt-get update && apt-get install -y rsync; }

mkdir -p "$DESTINO"

echo "== Copiando el proyecto (puede tardar unos minutos)"
rsync -rlt --info=progress2 \
  --exclude '/.git' --exclude '/node_modules' --exclude '/vendor' --exclude '/graphify-out' --exclude '/test-results' \
  --exclude '/.env' --exclude '/public/hot' \
  --exclude '/public/avatars' --exclude '/public/imagenes_comunidad' --exclude '/public/pdfgenerados' \
  --exclude '/storage/logs/*' --exclude '/storage/app/respaldos' --exclude '/storage/app/corrector' --exclude '/storage/app/apuntes-pdf' \
  --exclude '/storage/framework/sessions/*' --exclude '/storage/framework/views/*' --exclude '/storage/framework/cache/data' \
  "$ORIGEN"/ "$DESTINO"/

# Archivos de usuarios: se agregan los que falten, pero nunca se reemplazan los que ya hay en el servidor.
for carpeta in public/avatars public/imagenes_comunidad; do
  if [ -d "$ORIGEN/$carpeta" ]; then
    mkdir -p "$DESTINO/$carpeta"
    rsync -rlt --ignore-existing "$ORIGEN/$carpeta"/ "$DESTINO/$carpeta"/
  fi
done

echo "== Corrigiendo saltos de linea (por si el disco se preparo en Windows)"
find "$DESTINO/docs/despliegue" -type f \( -name '*.sh' -o -name '*.conf' -o -name 'cron-*' -o -name '.env*' -o -name '*.md' \) -exec sed -i 's/\r$//' {} +

mkdir -p "$DESTINO/storage/logs" "$DESTINO/storage/framework/sessions" "$DESTINO/storage/framework/views" "$DESTINO/storage/framework/cache/data" "$DESTINO/bootstrap/cache"
chown -R www-data:www-data "$DESTINO"

echo "Copia terminada en $DESTINO"
