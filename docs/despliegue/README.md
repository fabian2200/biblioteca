# Despliegue en Ubuntu 22.04 (HPE ProLiant MicroServer Gen11, 24 GB, sin GPU)

Archivos de esta carpeta (se copian al servidor; no contienen contraseñas):

| Archivo | Destino / uso |
|---|---|
| `copiar-desde-disco.sh` | Copia el proyecto del disco externo al servidor (instalación y cada actualización) sin pisar el `.env`, los registros, las copias de seguridad ni las imágenes de los usuarios |
| `instalar.sh` | Una vez, con sudo: PHP 8.2 + mongodb, Nginx, MongoDB 7, Node 20, Composer, cron y firewall |
| `nginx-biblioteca.conf` | `/etc/nginx/sites-available/biblioteca` (lo copia `instalar.sh`) |
| `php-fpm-biblioteca.conf` | `/etc/php/8.2/fpm/pool.d/biblioteca.conf` (lo copia `instalar.sh`) |
| `cron-biblioteca` | `/etc/cron.d/biblioteca`: Scheduler cada minuto (lo copia `instalar.sh`) |
| `mongod-biblioteca.conf` | Fragmento para `/etc/mongod.conf` (se mezcla a mano) |
| `crear-usuario-mongo.sh` | Crea los usuarios de MongoDB pidiendo las claves por teclado |
| `.env.produccion.ejemplo` | Plantilla del `.env` del servidor |
| `desplegar.sh` | Primer despliegue y cada actualización |
| `instalar-ollama.sh` + `ollama-override.conf` | Opcional: asistente de IA y búsqueda por significado (solo CPU) |

## Orden (frente al servidor, con el proyecto en un disco externo)

1. **Copiar el proyecto:** conecta el disco y ejecuta `sudo bash <disco>/biblioteca/docs/despliegue/copiar-desde-disco.sh <disco>/biblioteca`. Queda en `/var/www/biblioteca`.
2. **Servidor limpio:** `cd /var/www/biblioteca/docs/despliegue && sudo bash instalar.sh`.
3. **MongoDB:** `sudo bash crear-usuario-mongo.sh`; después añade a `/etc/mongod.conf` lo de `mongod-biblioteca.conf` (autenticación activa) y `sudo systemctl restart mongod`.
4. **Ajustes:** crea `/var/www/biblioteca/.env` desde `.env.produccion.ejemplo` (pon `MONGO_URI` con la clave del paso 3 y el dominio en `APP_URL` y en Nginx).
5. **HTTPS:** `sudo certbot certonly --standalone -d TU_DOMINIO --pre-hook "systemctl stop nginx" --post-hook "systemctl start nginx"`. Sin dominio, un certificado propio (ver la guía) y `PWA=false`.
6. **Desplegar:** `sudo bash /var/www/biblioteca/docs/despliegue/desplegar.sh` (necesita internet: descarga las dependencias).
7. **Datos:** restaura la copia de la base con `php artisan mongo:restaurar <carpeta> --base=ped_biblioteca --forzar` y repite el paso 6.
8. **IA (opcional):** `sudo bash instalar-ollama.sh` y sigue lo que imprime. Haz un respaldo antes de vectorizar.

## Actualizaciones

Copia la versión nueva con `copiar-desde-disco.sh` y ejecuta `desplegar.sh`. El script reconstruye el frontend, regenera cachés, asegura los índices de MongoDB, recalcula los datos derivados (búsqueda moderna y corrector, si están encendidos) y recarga PHP-FPM y Nginx.

**Importante:** los archivos de esta carpeta deben tener saltos de línea de Linux (LF). `.gitattributes` lo fuerza al extraer; `copiar-desde-disco.sh` los corrige también al copiar. Si aparece `$'\r': command not found`, ejecuta `sed -i 's/\r$//' *.sh` dentro de esta carpeta.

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
