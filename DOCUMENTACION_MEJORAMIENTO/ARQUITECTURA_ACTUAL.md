# ARQUITECTURA ACTUAL — BiblioPED

## 1. Vista general
```
Navegador ── SPA Vue 3 (vue-router, history mode)
   │  axios → baseURL fija en http_services.js
   ▼
Laravel 12 (web middleware: cookies, sesión, CSRF parcial)
   │  GET/POST /api/*  (definidas en routes/web.php)
   ▼
Controladores (acceso directo a MongoDB, sin capa de servicio/modelos)
   ▼
MongoDB `ped_biblioteca` (localhost:27017)       Archivos en public/ (videos, imágenes…)

Externos opcionales: Ollama (IA, desde el navegador), corrector ortográfico (desde el navegador), google.com (ping)
```
Toda URL no `/api` cae en `Route::get('/{any}')` que entrega `vue.blade.php` (SPA catch-all).

## 2. Capas
| Capa | Implementación | Notas |
|---|---|---|
| Presentación | Vue 3 SFC + Blade shell + Bootstrap 4 (Stack admin) + jQuery/DataTables/Dropzone/Toastr en el layout | Mezcla Vue con jQuery y JS inline (1.535 líneas en `vue.blade.php`) |
| Enrutamiento | `routes/web.php` prefijo `api` | `routes/api.php` solo contiene ejemplos |
| Control | 11 controladores "gordos" (Admin 1.175, Mongo 851, Comunidad 768, Usuario 617 líneas) | Lógica de negocio, validación y acceso a datos mezclados |
| Dominio / Servicios | No existen | — |
| Datos | `MongoDB\Client` con conexión estática (`ClaseConexion`) | Eloquent/MySQL sin uso |
| Autenticación | Sesión propia: claves `id`, `nombre`, `correo`, `imagen`, `tipo_registro`, `logueado` | Sin guards, sin policies/gates |
| Middleware | Kernel estilo antiguo; `CorsMiddleware` sin registrar; `VerifyCsrfToken` con 22 excepciones | `auth` alias apunta a `Authenticate` pero no se aplica a rutas |
| Eventos/Jobs/Colas/Scheduler | Sin uso (`QUEUE_CONNECTION=sync`, Kernel de consola vacío) | — |
| Pruebas | Ejemplos por defecto | — |

## 3. Roles identificados
`estudiante`, `docente` (campo `tipo_registro`), y un perfil administrador (rutas `/admin`, `/dashboard`; mecanismo de distinción **por verificar**). Estado de cuenta `estado: Activo/Inactivo` (docentes y estudiantes).

## 4. Controladores y responsabilidades
| Controlador | Responsabilidad | Colecciones Mongo |
|---|---|---|
| `UsuarioController` | login/registro, perfil, password, sesión, compartir contenido, recomendaciones, notificaciones, crear foro, apuntes | usuarios, apuntes, foros, notificaciones, recomendaciones |
| `AdminController` | CRUD docentes/estudiantes, CRUD contenido y multimedia, dashboard, estadísticas, mapa de calor, info colegio, corrección de texto | usuarios, multimedia, cont_documento, cont_documento_modulos, contenido_busqueda, busquedas_globales, apuntes, institucion |
| `MongoController` | búsqueda (texto/imagen/video/mentefacto), paginación, historial, apuntes | busquedas, busquedas_globales, contenido_busqueda, cont_documento(_modulos), multimedia, apuntes |
| `ComunidadController` | publicaciones, comentarios, respuestas, likes, notificaciones | publicaciones, respuesta_comentario_post, usuarios, notificaciones |
| `ForosController` | foros, respuestas, comentarios, estado | foros, respuestas_comentarios, usuarios, notificaciones |
| `FavoritosController` | favoritos | favoritos |
| `ExportarController` | PDF de apuntes (dompdf) | apuntes |
| `DatosController` | migración/carga masiva de contenido, videos y metafactos | cont_*, contenido_busqueda, multimedia |
| `DiccionarioController`, `PalabrasBDController` | diccionario, tildes, corrección aproximada, carga desde txt/pdf | diccionario, palabras, palabras_tilde |
| `ImagenController` | reducción de peso de imágenes (Intervention) | — |
| `conexion.php` | clase `ClaseConexion` (singleton estático) | — |

## 5. Frontend (SPA)
- Entrada: `resources/js/app.js` → `App.vue` + `router.js` (27 rutas).
- Servicios axios en `resources/js/services/`: admin, busqueda, comunidad, foros, ia, mentefactos, usuario, http_services (baseURL fija; cambia entre IPs por desarrollador).
- Componentes mayores: `miComunidad.vue` (1.620 líneas), `contenido.vue` (1.097), `editarContenido.vue` (1.015), `agregarContenido.vue` (923), `publicacion.vue` (901).
- Compilación: Laravel Mix 6 → `public/js/app.js` (versionado en Git).
- Servicios de IA y corrector se invocan **desde el navegador** hacia hosts locales.

## 6. Flujo típico (búsqueda)
`paginaBusqueda.vue` → `corregirCadena` (corrector externo, timeout 3 s) → `GET /api/busqueda` → `MongoController::busquedaMongo` (agregación en `contenido_busqueda`) → `resultadoBusqueda.vue` → `GET /api/busqueda-contenido` → `contenido.vue`; la búsqueda se registra en `busquedas` / `busquedas_globales`.

## 7. Evaluación preliminar de adecuación
La arquitectura es funcional para un sistema local pequeño, pero concentra todo en controladores, sin validación formal ni autorización centralizada. Las recomendaciones se formularán en Fases 2–3; no se propone reemplazo de stack.
