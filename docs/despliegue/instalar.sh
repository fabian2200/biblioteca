#!/usr/bin/env bash
# Instalación inicial en Ubuntu 22.04 (ejecutar UNA vez, con sudo):  sudo bash instalar.sh
# Instala PHP 8.2 + extensión mongodb, Nginx, MongoDB 7, Node 20 y Composer, y copia las configuraciones de esta carpeta.
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Ejecuta con sudo."; exit 1; }
AQUI="$(cd "$(dirname "$0")" && pwd)"
export DEBIAN_FRONTEND=noninteractive

apt-get update
apt-get install -y software-properties-common curl gnupg rsync unzip ca-certificates lsb-release
add-apt-repository -y ppa:ondrej/php

# MongoDB 7 (repositorio oficial, jammy)
curl -fsSL https://www.mongodb.org/static/pgp/server-7.0.asc | gpg --dearmor -o /usr/share/keyrings/mongodb-server-7.0.gpg
echo "deb [ arch=amd64 signed-by=/usr/share/keyrings/mongodb-server-7.0.gpg ] https://repo.mongodb.org/apt/ubuntu jammy/mongodb-org/7.0 multiverse" > /etc/apt/sources.list.d/mongodb-org-7.0.list

# Node 20 (el de Ubuntu 22.04 es demasiado viejo para Vite)
curl -fsSL https://deb.nodesource.com/setup_20.x | bash -

apt-get update
apt-get install -y nginx mongodb-org nodejs \
  php8.2-fpm php8.2-cli php8.2-mbstring php8.2-xml php8.2-zip php8.2-intl php8.2-curl php8.2-sqlite3 php8.2-gd php8.2-dev php-pear

# Extensión mongodb de PHP
pecl channel-update pecl.php.net || true
yes '' | pecl install mongodb || true
echo "extension=mongodb.so" > /etc/php/8.2/mods-available/mongodb.ini
phpenmod -v 8.2 mongodb

# Composer
if ! command -v composer >/dev/null; then
  curl -fsSL https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

# Configuraciones de esta carpeta
mv /etc/php/8.2/fpm/pool.d/www.conf /etc/php/8.2/fpm/pool.d/www.conf.disabled 2>/dev/null || true
install -m 644 "$AQUI/php-fpm-biblioteca.conf" /etc/php/8.2/fpm/pool.d/biblioteca.conf
install -m 644 "$AQUI/nginx-biblioteca.conf" /etc/nginx/sites-available/biblioteca
ln -sf /etc/nginx/sites-available/biblioteca /etc/nginx/sites-enabled/biblioteca
rm -f /etc/nginx/sites-enabled/default
install -m 644 "$AQUI/cron-biblioteca" /etc/cron.d/biblioteca

systemctl enable --now mongod php8.2-fpm nginx || true

# Firewall: solo SSH, HTTP y HTTPS
if command -v ufw >/dev/null; then
  ufw allow OpenSSH; ufw allow 'Nginx Full'; ufw --force enable
fi

cat <<TXT

Listo. Pasos manuales que quedan:
  1. Editar el dominio en /etc/nginx/sites-available/biblioteca y emitir el certificado:
       sudo apt install certbot python3-certbot-nginx && sudo certbot --nginx -d TU_DOMINIO
     (si el nginx aún no arranca por falta del certificado, comenta el bloque 443 y ejecuta certbot primero)
  2. Crear el usuario de MongoDB y activar la autenticación (ver README.md, paso 2).
  3. Copiar el proyecto (sudo bash copiar-desde-disco.sh RUTA), crear el .env y ejecutar:  sudo bash desplegar.sh
TXT
