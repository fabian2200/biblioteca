# INVENTARIO DE MÓDULOS — BiblioPED

Estado de revisión: **Inventariado (Fase 1)**. Ninguna funcionalidad ha sido probada en ejecución; "Estado funcional" se completará en la Fase 2.
Cobertura: lectura de rutas, firmas de controladores, colecciones usadas y componentes Vue; **no** se ha leído línea a línea todo el código.

| # | Módulo | Rutas SPA | Endpoints principales (`/api`) | Backend | Usuarios | Estado |
|---|---|---|---|---|---|---|
| M01 | Búsqueda y resultados (texto, imágenes, videos, mentefactos) | `/`, `/resultado-*` | busqueda, paginacion, paginacion-multimedia, check-connection | MongoController | Todos | Inventariado |
| M02 | Visor de contenido (documento y video) | `/contenido/:id/:tipo`, `/contenido-video/...` | busqueda-contenido, busqueda-apunte | MongoController | Todos | Inventariado |
| M03 | Autenticación y registro | modales en `vue.blade.php` | login, registrar, cerrar-sesion, verificarLogin, session-data | UsuarioController | Todos | Inventariado |
| M04 | Perfil de usuario | `/mi-perfil` | mis-datos, editar-usuario-estudiante, cambiar-password | UsuarioController | Est./Doc. | Inventariado |
| M05 | Historial de búsquedas | `/historial` | historial, eliminar-historial, borrar-busquedas-seleccionadas | MongoController | Est./Doc. | Inventariado |
| M06 | Favoritos | `/mis-favoritos` | agregar/verificar/eliminar/mis-favoritos | FavoritosController | Est./Doc. | Inventariado |
| M07 | Apuntes y exportación PDF | `/apuntes`, `/ver-apunte/:id/:tipo` | guardar-seleccion, listarApuntes, eliminar-apunte, pdf-apuntes | UsuarioController, ExportarController | Est./Doc. | Inventariado |
| M08 | Recomendaciones / compartir contenido | `/recomendaciones-docente`, `/recomendaciones-estudiante` | estudiantes-compartir, compartir-contenido, recomendaciones-* | UsuarioController | Doc.→Est. | Inventariado |
| M09 | Notificaciones | cabecera | notificaciones, cambiarestadoNotificacion | UsuarioController (+ Foros/Comunidad las generan) | Est./Doc. | Inventariado |
| M10 | Foros (estudiante y docente) | `/foros`, `/foro/:id`, `/foros-profesor` | foros, foro, crear-foro, guardar-respuesta(-comentario), editar-foro, cambiar-estado, comentarios-foro, eliminar-respuesta*, editar-* | ForosController, UsuarioController | Est./Doc. | Inventariado |
| M11 | Mi Comunidad (red social) | `/mi-comunidad`, `/publicacion/:id` | guardar/listar/editar/eliminar-publicacion, comentarios, respuestas, me-gusta*, info-post, numero-posts, listar-usuarios-comunidad | ComunidadController | Est./Doc. | Inventariado |
| M12 | Banco de mentefactos | `/banco-mentefactos` | listar-mentefactos | MongoController | Todos | Inventariado |
| M13 | Gestión de contenido (alta/edición/baja) | `/lista-contenido`, `/agregar-contenido`, `/editar-contenido` | guardar-contenido, listar-contenido-registrado, editar-contenido, eliminar-contenido, corregir-texto | AdminController | Docente/Admin | Inventariado |
| M14 | Gestión de docentes | `/admin` | registro-docente, listar-docentes, editar-docente | AdminController | Admin | Inventariado |
| M15 | Gestión de estudiantes | `/admin` | registro-estudiante, listar-estudiantes, editar-estudiante | AdminController | Admin | Inventariado |
| M16 | Dashboard y estadísticas (incl. mapa de calor) | `/dashboard`, `/admin` | datosDashboard, estadisticaData | AdminController | Admin | Inventariado |
| M17 | Información institucional (logo/portada) | `/admin` | info-colegio, editar-info-colegio | AdminController | Admin | Inventariado |
| M18 | Diccionario / corrección ortográfica / tildes | (interno) | diccionario, corregir-cadena, buscar-palabra-diccionario, agregar-tildes… | DiccionarioController, PalabrasBDController | Sistema | Inventariado |
| M19 | Carga/migración de datos y optimización de imágenes | — | copiar, crear-tabla-contenido, migrar-videos, migrar-metafactos, bajar-peso, insertar-* , limpiar-bd | DatosController, ImagenController, Diccionario/PalabrasBD | Mantenimiento | Inventariado (expuesto como rutas HTTP) |
| M20 | Asistente IA de resumen | dentro de `contenido.vue` | — (Ollama directo desde el navegador) | `services/ia.js` | Est./Doc. | Inventariado |
| M21 | Manuales | `/manuales` | — | `manuales.vue`, PDF en `public/manual` | Todos | Inventariado |
| M22 | Módulo 3D | `/modulo-3d`, `public/modulo3d` | — | `adminModulo3d.vue` (28 líneas, embebe `public/modulo3d`) | Admin | Pendiente de información |
| M23 | Acceso denegado | `/sitioProhibido` | — | `sitioProhibido.vue` | Todos | Inventariado |
| M24 | Laravel base (User, migraciones, Sanctum, `/api/user`, `/api/verificar-conexion`) | — | /user, /verificar-conexion (`routes/api.php`) | plantilla | — | Inventariado (sin uso aparente) |

## Funcionalidades según completitud (preliminar)
- **Aparentemente completas** (flujo front↔back existe): M01–M17, M21.
- **Posibles redundantes/obsoletas**: M24 (plantilla), `check-connection` vs `/verificar-conexion`, `corregir-cadena` backend vs corrector externo del navegador (la llamada backend está comentada en `busqueda.js`), `/dashboard` y `/admin` apuntan al mismo componente.
- **Con anomalías a verificar**: M18 (método `insertarImagenes` duplicado), M19 (operaciones masivas por GET).
- **Servicios de `services/*.js` que referencian rutas sin coincidencia en `web.php`**: `estadistica`, `datos`, `listar-mentafactos` (el backend es `listar-mentefactos`), `eliminar-recomendacion`, `listar`, `verificar` — **por validar** (pueden ser prefijos truncados por la extracción).

| M25 | Servicio corrector ortográfico (Python/FastAPI, fuera del repo: `/Users/angelpenaloza/corrector`) | — (consumido desde `busqueda.js`) | POST `http://192.168.1.80:9000/corregir` | `server_4.py` + Hunspell `es_CO` | Todos (búsqueda) | Revisado (estático) |

## Estado de cobertura
25 módulos identificados · 24 inventariados · 1 pendiente de información (M22) · 0 auditados.
