# INVENTARIO DEL SISTEMA — BiblioPED

Fase 1 · Reconocimiento (solo lectura). Fecha: 2026-11-18. Rama: `main`.

## 1. Resumen
BiblioPED es una biblioteca digital escolar (búsqueda de contenido, documentos, imágenes, videos y "mentefactos"), con perfiles de **estudiante**, **docente** y **administrador**, foros, comunidad social, favoritos, historial, apuntes (exportables a PDF), recomendaciones, notificaciones y un panel de estadísticas. Parece orientada a operar en red local de un colegio (hay IPs privadas, `localhost` y un servicio de IA local en el código).

Es una **SPA Vue 3** servida por una única vista Blade (`resources/views/vue.blade.php`), que consume rutas JSON de Laravel 12 bajo el prefijo `/api` (definidas en `routes/web.php`, no en `routes/api.php`).

## 2. Hechos clave verificados
| Aspecto | Hallazgo |
|---|---|
| Framework | Laravel 12.69.2 (composer.lock), PHP requerido `^8.2`, PHP local 8.2.31 |
| Persistencia real | **MongoDB** (base `ped_biblioteca`) vía `mongodb/mongodb` 1.21.5 directo, sin Eloquent |
| MySQL | Solo migraciones por defecto de Laravel (users, password_resets, failed_jobs, personal_access_tokens); **no se usan en la lógica** |
| Modelos Eloquent | Solo `App\Models\User` (plantilla Laravel, sin uso aparente) |
| Autenticación | Propia, basada en sesión (`Session::put('logueado')`); no usa guards de Laravel ni Sanctum |
| Frontend | Vue 3 + vue-router 4 + axios, compilado con Laravel Mix 6 (webpack); plantilla "Stack Admin" (Pixinvent / Bootstrap 4) en `public/app-assets` |
| Pruebas | Solo los 2 `ExampleTest` por defecto |
| Documentación | README es el de Laravel sin modificar; único manual: `public/manual/MANUAL USUARIO ADMINISTRADOR.pdf` |
| Historial Git | 5 commits; 7 archivos modificados sin confirmar (ver §5) |

## 3. Estructura del repositorio
- `app/Http/Controllers/` — 11 controladores + `conexion.php` (5.444 líneas en `app/Http`).
- `app/Models/User.php` — único modelo.
- `routes/web.php` — todas las rutas funcionales; `routes/api.php` — 2 rutas de ejemplo.
- `resources/js/` — SPA: `router.js`, `components/` (≈45 componentes), `services/` (7 módulos axios).
- `resources/views/` — `vue.blade.php` (1.535 líneas, layout completo + modales + JS inline) y `pdf/apuntes.blade.php`.
- `public/` — assets compilados (`js/app.js`), plantilla `app-assets`, `modulo3d` (visor/editor 3D), `avatars`, `img`, `imagenes_comunidad`, `diccionario-1.txt`, `manual/`.
- `public/videos` y `public/metafactos` están en `.gitignore` (contenido subido por usuarios).
- `database/` — 4 migraciones por defecto, 1 factory, seeder vacío.
- `tests/` — 2 pruebas de ejemplo.

## 4. Entorno de ejecución
- Servidor de desarrollo: `server.php` / `php artisan serve` (backend en `127.0.0.1:8000`).
- Extensiones PHP presentes: `mongodb`, `gd`, `pdo_mysql`, `pdo_pgsql`, `pdo_sqlite`.
- `.env` existe (valores no reproducidos aquí). `.env.example` es el de Laravel 8 (claves obsoletas como `BROADCAST_DRIVER`, `CACHE_DRIVER`) y **no documenta** variables de MongoDB.
- Conexión Mongo **fija en código** (`mongodb://localhost:27017`, BD `ped_biblioteca`) en `app/Http/Controllers/conexion.php`; la entrada `mongodb` de `config/database.php` no es utilizada por la clase de conexión.
- Servicios externos/locales referenciados: Ollama `http://localhost:11434` (modelo `qwen2.5-coder:14b`, resúmenes IA), corrector ortográfico `http://192.168.1.80:9000/corregir`, sitio de juegos `http://192.168.68.111/juegos`, ping a `google.com` para `check-connection`.

## 5. Estado del árbol de trabajo (sin tocar)
Modificados sin commit: `package-lock.json`, `public/js/app.js`, `public/js/canvg.js`, `public/js/pdfmake.js`, `public/js/xlsx.js`, `resources/js/services/busqueda.js` (timeout 3 s y fallback del corrector; cambia texto de error), `resources/js/services/http_services.js` (baseURL `192.168.1.80:8000` → `127.0.0.1:8000`). Los cambios en `public/js/*` son bundles compilados (≈122k líneas). Son cambios de otro desarrollador/entorno: **no se sobrescribirán**.

## 6. Observaciones preliminares (a validar en Fases 2–4; NO son hallazgos confirmados)
1. Las rutas `/api/*` no declaran middleware de autenticación/autorización; la verificación de sesión se hace (si se hace) dentro de cada método (`Session::has('logueado')` aparece solo 2 veces en `UsuarioController`).
2. `loginUsuario` hace `findOne(['correo'=>…, 'password'=>…])`: sugiere contraseñas comparadas directamente (posible almacenamiento sin hash). Requiere verificar.
3. 22 rutas POST están excluidas de CSRF en `VerifyCsrfToken`.
4. Rutas de carga/migración de datos expuestas por GET (`/copiar`, `/crear-tabla-contenido`, `/migrar-videos`, `/limpiar-bd`, `/insertar-palabras*`, `/bajar-peso`, etc.).
5. Acciones destructivas por GET (`eliminar-*`, `cambiar-estado`).
6. `CorsMiddleware` (`*`) existe pero no está registrado en `Kernel.php`.
7. `App\Http\Kernel` y `app/Console/Kernel.php` son estilo Laravel ≤10 con framework 12 (¿se usa `bootstrap/app.php` clásico? verificar arranque).
8. ~~`DiccionarioController` declara `insertarImagenes()` dos veces~~ **Corregido en Fase 3:** la segunda declaración está comentada; `php -l` es limpio. No es defecto (el método activo está vacío).
9. Dos rutas distintas con el mismo nombre `palabraAproximada` y `palabras_tilde`; ruta `editarEstudiante` también duplicada de nombre.
10. `storage/logs/laravel.log` registra un error real: `$regex has to be a string` en una agregación Mongo (2026-11-18 12:14), coherente con búsquedas con parámetros no-string.
11. Subida de archivos con `->move(public_path(...))` (videos, metafactos, imágenes de comunidad, logo del colegio).
12. `APP_DEBUG=true` en `.env.example`; valor real del `.env` pendiente de revisar sin exponerlo.

## 7. Información que falta
- Ruta/estructura real de MongoDB (índices, volumen, usuarios de BD): requiere acceso o un export de esquema.
- Entorno de despliegue (servidor web, HTTPS, red del colegio) y si hay respaldos.
- Reglas de negocio oficiales (roles, estados de usuario, flujo de contenido): solo existe el manual de administrador (PDF, no analizado aún).
- Si el módulo 3D (`public/modulo3d`) es código propio o de terceros.
- Si existen otros desarrolladores con trabajo pendiente en `main`.
