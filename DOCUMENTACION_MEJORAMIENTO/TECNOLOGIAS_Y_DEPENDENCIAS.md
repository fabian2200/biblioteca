# TECNOLOGÍAS Y DEPENDENCIAS — BiblioPED

## Backend (composer.lock)
| Paquete | Versión instalada | Uso observado |
|---|---|---|
| php | requerido ^8.2 (local 8.2.31) | — |
| laravel/framework | v12.69.2 | Núcleo |
| mongodb/mongodb | 1.21.5 | **Persistencia principal** (ext-mongodb presente) |
| barryvdh/laravel-dompdf | v3.1.2 | PDF de apuntes |
| ezyang/htmlpurifier | v4.19.0 | Sanitización de HTML (contenido, comunidad, diccionario) |
| intervention/image | 2.7.2 | Reducción de imágenes (`ImageManagerStatic`, API 2.x; rama sin mantenimiento activo) |
| smalot/pdfparser | v2.12.5 | Lectura de PDF (`DiccionarioController`) |
| guzzlehttp/guzzle | 7.15.5 | HTTP (ping a google) |
| laravel/sanctum | v4.3.3 | Instalado; **no se usa** (middleware comentado) |
| laravel/tinker | v2.11.1 | Dev |
| Dev: phpunit 11.5.56, mockery, collision, ignition, sail, faker | — | Solo pruebas de ejemplo |

Ausentes: Pint, PHPStan/Larastan, Pest. (`allow-plugins` menciona pest sin estar instalado.)
Historial: commit `04eb4da` migró composer a Laravel 12. La estructura de `app/` (Kernel HTTP/Console, Handler, Providers) es de Laravel ≤10: **verificar compatibilidad real del arranque** en Fase 3 (no se ejecutó la aplicación).

## Frontend (package.json)
- Compilación: laravel-mix ^6, vue-loader ^16, postcss, lodash.
- Runtime: vue ^3.3.4, vue-router ^4, axios ^1.4, jquery ^3.7, sweetalert2, chart.js + vue-chartjs, @amcharts/amcharts4, @vueup/vue-quill, vue-loading-overlay 6.0, vue-inner-image-zoom, vue3-emoji-picker, cheerio.
- Librerías cargadas por `<script>` en Blade/`public/js`: tsparticles, jquery.3.6/min, pdfmake, xlsx, canvg (versionadas como archivos, algunas con diffs enormes sin commit).
- Plantilla UI: Stack Admin (Pixinvent) / Bootstrap 4 / Font Awesome 4 y 5.14 / DataTables / Dropzone / Toastr en `public/app-assets`.
- Módulo 3D: `public/modulo3d` (jQuery 3.7.1, bootstrap, Fontawesome propios; origen por confirmar).

## Servidor, despliegue e integraciones
- Servidor: no hay Dockerfile/CI; existe `.htaccess` (Apache) y `server.php`. Sail como dependencia dev únicamente.
- Sesiones: `file`; caché: `file`; colas: `sync`; correo: SMTP/mailhog (no usado).
- Integraciones: Ollama local (`localhost:11434`, `qwen2.5-coder:14b`), corrector ortográfico (`192.168.1.80:9000`), servidor de juegos (`192.168.68.111/juegos`), `google.com` (prueba de conectividad).
- baseURL del frontend codificada en `http_services.js` (cambia por máquina → requiere variable de entorno).

## Base de datos
Ver `INVENTARIO_SISTEMA.md` §2. Colecciones MongoDB detectadas en el código (esquema real **no verificado**, sin acceso a datos):

`usuarios`, `institucion`, `contenido_busqueda`, `cont_documento`, `cont_documento_modulos`, `multimedia`, `busquedas`, `busquedas_globales`, `apuntes`, `favoritos`, `foros`, `respuestas_comentarios`, `publicaciones`, `respuesta_comentario_post`, `notificaciones`, `recomendaciones`, `diccionario`, `palabras`, `palabras_tilde`.

Relaciones: referencias manuales por `_id`/ids de usuario en sesión (sin claves foráneas ni validación de esquema). Migraciones/seeders Laravel (MySQL): 4 migraciones por defecto, sin tablas de negocio.

## Herramientas de calidad disponibles
PHPUnit 11 instalado y configurado (`phpunit.xml` con directorio `tests/`; atributos `CACHE_STORE` pero el proyecto usa `CACHE_DRIVER` en `.env.example`). No se ejecutó ninguna herramienta en esta fase.

## Pendientes de confirmación
Versión de MongoDB del servidor, existencia de índices (incluido text/regex), versión de Apache/Nginx en producción, política de respaldo, uso real de Sanctum y del paquete `cheerio` en el cliente.
