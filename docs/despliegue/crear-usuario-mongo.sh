#!/usr/bin/env bash
# Crea el usuario de la aplicación y de administración en MongoDB (antes de activar `authorization: enabled`).
#   sudo bash crear-usuario-mongo.sh            → pide las claves por teclado; no quedan en el historial ni en el repositorio
set -euo pipefail
read -rsp "Clave del usuario administrador de MongoDB: " CLAVE_ADMIN; echo
read -rsp "Clave del usuario 'biblioteca' (la de MONGO_URI): " CLAVE_APP; echo

mongosh --quiet --eval "
db.getSiblingDB('admin').createUser({user:'admin', pwd:'$CLAVE_ADMIN', roles:[{role:'root', db:'admin'}]});
db.getSiblingDB('ped_biblioteca').createUser({user:'biblioteca', pwd:'$CLAVE_APP', roles:[{role:'readWrite', db:'ped_biblioteca'}]});
print('Usuarios creados. Ahora activa security.authorization en /etc/mongod.conf y reinicia mongod.');
"
