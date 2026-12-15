# Despliegue en Ubuntu 22.04 (HPE ProLiant MicroServer Gen11, 24 GB, sin GPU)

Archivos de esta carpeta (se copian al servidor; no contienen contraseñas):

| Archivo | Destino / uso |
|---|---|
| `instalar.sh` | Una vez, con sudo: PHP 8.2 + mongodb, Nginx, MongoDB 7, Node 20, Composer, cron y firewall |
| `nginx-biblioteca.conf` | `/etc/nginx/sites-available/biblioteca` (lo copia `instalar.sh`) |
| `php-fpm-biblioteca.conf` | `/etc/php/8.2/fpm/pool.d/biblioteca.conf` (lo copia `instalar.sh`) |
| `cron-biblioteca` | `/etc/cron.d/biblioteca`: Scheduler cada minuto (lo copia `instalar.sh`) |
| `mongod-biblioteca.conf` | Fragmento para `/etc/mongod.conf` (se mezcla a mano) |
| `crear-usuario-mongo.sh` | Crea los usuarios de MongoDB pidiendo las claves por teclado |
| `.env.produccion.ejemplo` | Plantilla del `.env` del servidor |
| `desplegar.sh` | Primer despliegue y cada actualización |
| `instalar-ollama.sh` + `ollama-override.conf` | Opcional: asistente de IA y búsqueda por significado (solo CPU) |

## Orden

1. **Servidor limpio:** `sudo bash instalar.sh`.
2. **MongoDB:** `sudo bash crear-usuario-mongo.sh`; después añade a `/etc/mongod.conf` lo de `mongod-biblioteca.conf` (autenticación activa, solo `127.0.0.1`, caché de 8 GB) y `sudo systemctl restart mongod`.
   Si ya tienes datos, restáuralos antes: descomprime el zip del respaldo y ejecuta `php artisan mongo:restaurar <carpeta-del-respaldo> --base=ped_biblioteca --forzar` (`--forzar` es obligatorio porque la base no termina en `_test`; se niega si una colección ya tiene datos).
   El servidor tiene **una sola base permanente, `ped_biblioteca`**. No crees `ped_biblioteca_dev` ni ejecutes los E2E allí: Playwright crea y borra su propia base efímera `ped_e2e_dev`, solo en desarrollo y en el CI.
3. **Código:** `sudo git clone <repo> /var/www/biblioteca`, y crea `/var/www/biblioteca/.env` desde `.env.produccion.ejemplo` (pon `MONGO_URI` con la clave del paso 2, el dominio en `APP_URL` y, en Nginx, el mismo dominio).
4. **HTTPS:** `sudo certbot --nginx -d TU_DOMINIO`. Sin HTTPS la PWA no se registra (`PWA=false` si no tienes certificado).
5. **Desplegar:** `sudo bash /var/www/biblioteca/docs/despliegue/desplegar.sh main`.
6. **IA (opcional):** `sudo bash instalar-ollama.sh` y sigue lo que imprime. Haz un respaldo antes de vectorizar.

## Reglas del despliegue

1. **Respaldo antes de actualizar:** `desplegar.sh` ejecuta `mongo:respaldar` y se aborta si falla. Solo el primer despliegue usa `OMITIR_RESPALDO=1`.
2. **Búsqueda por significado:** `BUSQUEDA_SEMANTICA=true` exige `IA_MODELO_EMBEDDINGS=bge-m3` y `ollama pull bge-m3`; sin eso el script se niega a continuar. La primera vectorización de unos 2.700 contenidos tardó pocos minutos en un equipo de desarrollo; en el servidor sin GPU puede tardar más.
3. **Después de restaurar un respaldo antiguo** (anterior al 14 dic 2026 no trae `busqueda_texto` ni `busqueda_vectores`) basta con `desplegar.sh`: crea los índices y regenera los datos derivados.
4. **Nunca** apuntes pruebas, siembras (`e2e:sembrar`) ni borrados (`e2e:limpiar`) a `ped_biblioteca`; el código se niega, pero el servidor tampoco debería tener esas cuentas de prueba.
5. **Copia fuera del servidor:** comprime el respaldo (`zip`) y cópialo a otro equipo; contiene los usuarios reales, trátalo como privado.

## Actualizaciones

`sudo bash /var/www/biblioteca/docs/despliegue/desplegar.sh main`. El script hace un respaldo previo, reconstruye el frontend, regenera cachés, asegura los índices de MongoDB, recalcula los datos derivados (búsqueda moderna y corrector, si están encendidos) y recarga PHP-FPM y Nginx.

## Comprobaciones

```bash
curl -sI https://TU_DOMINIO | head -1                      # 200
curl -s "https://TU_DOMINIO/api/v1/busqueda/total?texto=celula&tipo=contenido&pagina=1"
sudo -u www-data php /var/www/biblioteca/artisan tareas:estado
sudo systemctl status nginx php8.2-fpm mongod
```

## Notas del hardware

- **Sin GPU (llvmpipe):** Ollama corre en CPU. `OLLAMA_NUM_PARALLEL=1` y `MemoryMax=8G` evitan que el asistente sature el servidor. Mide el tiempo de respuesta antes de abrirlo a todos los usuarios.
- **Memoria (24 GB):** MongoDB ~8 GB de caché, PHP-FPM ~2-4 GB (20 procesos), Ollama hasta 8 GB.
- **PHP-FPM:** `pm.max_children = 20`. Cada conexión SSE (`TIEMPO_REAL_SSE=true`) y cada pregunta al asistente ocupan un proceso; sube el valor si ves el error 503 con muchos usuarios.

## Respaldos

`RESPALDO_PROGRAMADO=true` hace el respaldo cada domingo a las 02:00 y rota a las 03:00 (necesita `mongodump`, que viene con `mongodb-org`). **La copia fuera del servidor es manual**: programa un `rsync` o `scp` de la carpeta de respaldos a otro equipo o disco externo.
