# Registro de cambios — mejoramiento v2

Rama `mejoramiento/v2`. Cada entrada dice qué se hizo, por qué y qué sigue abierto.

## Fase 0 — Preparación (cerrada)
- Conexión a MongoDB por `.env` (`config/mongo.php`) y base de prueba aislada `ped_biblioteca_test` (forzada en `phpunit.xml`).
- Arnés de pruebas (`Tests\Support\MongoPrueba`, trait `UsaMongoDePrueba`) y pruebas de caracterización de los flujos existentes.
- Respaldo y restauración (`mongo:respaldar`, `mongo:restaurar`); la restauración se niega sobre colecciones no vacías.
- README real del proyecto.

## Fase 1 — Contención (cerrada, a falta de las decisiones del responsable)

| Hallazgo | Qué se hizo | Pruebas |
|---|---|---|
| A2 — rutas de mantenimiento públicas y por GET (algunas escribían/borraban) | 13 rutas pasan a POST con middleware `rol:administrador` (nuevo `ExigirRol`); anónimo `401`, otro rol `403` | `ExigirRolTest`, `RutasMantenimientoTest` |
| A0 — contraseñas en respuestas JSON | `OcultarCredenciales` las quita de toda respuesta de `/api`; la edición de usuarios ya no anula la contraseña si llega vacía | `OcultarCredencialesTest`, `CredencialesOcultasTest` |
| A6 — regex sin escapar, parámetros sin validar, duplicados y escaneo completo | Helper `Entrada` (texto, página, filtro, UTF-8, `patron` con `preg_quote`) aplicado a búsqueda, paginación, historial, favoritos, recomendaciones y foros; paginación en la base con `$limit`; el total se cuenta en la base; el escaneo de la rama de pocos resultados excluye `imagen` y la recupera solo de los 10 finales; ya no se repiten resultados | `EntradaTest`, `BusquedaEntradaTest`, `FiltrosEntradaTest`, `BusquedaPaginacionTest` |
| A7 — subidas sin control | `SubidaSegura`: nombre UUID, extensión por MIME detectado y lista permitida, tamaño máximo; `.htaccess` bloquea scripts en las carpetas de subida | `SubidasSegurasTest` |
| A3 — credencial de Atlas en el código | Líneas comentadas retiradas | `SinSecretosTest` |

**Verificación a escala real** (copia de la base real, `memory_limit=128M`): `busqueda` de «de» responde `200` en 0,2–0,6 s sin agotar memoria; `.*` devuelve `[]`; `paginacion` cuenta 2623 contenidos en la base. Un cliente que enviaba Latin-1 provocaba `500`; ahora es `422`.

### Abierto tras la Fase 1
- La credencial de Atlas **sigue en el historial de Git** (commit `148ce59`): hay que rotarla; limpiar el historial es destructivo y requiere orden expresa.
- `POST /api/diccionario` anónimo da `419` por HTTP real (CSRF) en vez de `401`; el `401` está probado con CSRF desactivado. Se resuelve en la Fase 4.
- `APP_DEBUG=false` en el `.env` local pendiente de autorización.
- Rutas de mantenimiento obsoletas pendientes de retirar del todo (`bajar-peso`, `copiar`, `crear-tabla-contenido`, `migrar-videos`, `migrar-metafactos`, `insertar-*`).
- Contraseñas aún en texto plano en la base (Fase 3); búsqueda sensible a tildes (mejora posterior).

## Fase 2 — Control de acceso (cerrada)

| Hallazgo | Qué se hizo | Pruebas |
|---|---|---|
| Escalada de perfil: `editar-usuario-estudiante` aceptaba `tipo_registro` del cliente (cualquiera se hacía administrador) | El perfil sale siempre de la sesión | `EscaladaPrivilegiosTest` |
| Escalada en el registro público: `registrar` aceptaba `tipo_registro` | El registro público crea siempre `estudiante` | `RutasProtegidasTest` |
| A1 — casi toda la API sin autenticación ni perfiles | Alias `autenticado` y cuatro grupos de rutas (públicas / autenticadas / docente+administrador / administrador); `401` anónimo y `403` por perfil; una prueba «guardia» falla si una ruta nueva queda sin clasificar | `RutasProtegidasTest` |
| A5 — cualquiera editaba o borraba publicaciones, comentarios y respuestas ajenos; `me-gusta` aceptaba `id_usuario` del cuerpo | Helper `Propiedad` (autor o administrador); identidad siempre de la sesión | `PropiedadTest`, `ComunidadAutorizacionTest` |
| A5 — foros: cualquiera leía, respondía, cerraba o reescribía foros ajenos; `editar-info-foro` aceptaba cualquier campo | Participantes leen y responden; solo el profesor dueño o un administrador gestiona; lista blanca de campos | `ForosAutorizacionTest` |
| A5 — apuntes, historial y notificaciones ajenos; guardar un apunte sobrescribía el de otro usuario | Filtros por dueño, ids validados (`422` en vez de `500`) | `RecursosPropiosTest` |
| Ruta demo `GET /api/verificar-conexion` (petición saliente anónima) | Retirada | — |

**Verificación con datos reales** (copia de la base, login por HTTP con CSRF): cada perfil recorre la navegación principal sin `401/403` indebidos; estudiante → `403` en rutas de docente/administrador; otro usuario no borra una publicación ajena y su autora sí; un estudiante que envía `tipo_registro=administrador` sigue sin acceso a `listar-docentes`.

### Abierto tras la Fase 2
- **Contenido** (`editar-contenido`, `eliminar-contenido`): cualquier docente puede modificar el contenido de otro docente, porque es un catálogo institucional compartido. **Decisión pendiente del responsable.**
- CSRF y rutas GET que modifican datos (`eliminar-*`, `cambiar-estado`): Fase 4.
- Contraseñas en texto plano y sin límite de intentos de inicio de sesión: Fase 3.

## Fase 3 — Credenciales y entradas (cerrada)

| Hallazgo | Qué se hizo | Pruebas |
|---|---|---|
| Inyección NoSQL en el login (`{"password":{"$ne":""}}` entraba sin clave) | Entradas tipadas con `LoginRequest`; objeto/arreglo → `422` | `LoginSeguroTest` |
| Contraseñas en texto plano (altas, cambios y edición por administrador) | `Contrasena` (bcrypt); verificación con doble formato y conversión al entrar | `ContrasenaTest`, `ContrasenasHasheadasTest` |
| Sin límite de intentos de login | `RateLimiter` `login`: 5/min por correo+IP → `429` | `LoginSeguroTest` |
| Fijación de sesión | `Session::regenerate()` al iniciar sesión | verificado por HTTP real (el id cambia) |
| XSS almacenado por `nombre`, foros, publicaciones y respuestas | `HtmlSeguro::texto` (quita todo HTML) y `enriquecido` (HTMLPurifier con lista blanca, enlaces `noopener`) al escribir | `HtmlSeguroTest`, `HtmlSaneadoTest` |
| Entradas sin validar y `500` por ids inválidos | 9 `FormRequest` con error unificado `422`; guardia que recorre toda la API con ids `zzz` | `ValidacionEntradasTest`, `IdentificadoresInvalidosTest` |
| El middleware de credenciales borraba `errores.password` | Omite la clave `errores` | `OcultarCredencialesTest` |

**Verificación por HTTP real** (base propia con usuarios de prueba, ya eliminada): la clave en claro del docente pasó a hash tras entrar y volvió a entrar con el hash; `password:{"$ne":""}` → `422`; el 6.º intento fallido → `429`; el nombre `<img onerror>Ana` se guardó como `Ana`; el id de sesión cambió al iniciar sesión.

### Abierto tras la Fase 3
- Las contraseñas antiguas de usuarios que no vuelvan a entrar siguen en claro hasta ejecutar `usuarios:hashear-passwords` (decisión y respaldo del responsable).
- `contenido:sanear --aplicar` sobre los datos reales (idem: respaldo y decisión del responsable).
- DOMPurify en el cliente (Fase 6); CSRF y verbos GET que modifican datos (Fase 4).
- `500` por parámetros obligatorios ausentes, diferidos a la Fase 5 (servicios): `eliminar-favoritos`, `buscar-palabra-diccionario`, `compartir-contenido`, `guardar-contenido`, `editar-contenido`, `editar-info-colegio`.
- La credencial de Atlas sigue en el historial de Git; rutas de mantenimiento obsoletas y decisión sobre ediciones entre docentes: ver Fases 1 y 2.

## Fase 4 — Cambios coordinados (cerrada)

| Hallazgo | Qué se hizo | Pruebas |
|---|---|---|
| B1 — 22 rutas exentas de CSRF (login, registro, borrado de contenido…) | `VerifyCsrfToken::$except` vacío; la SPA (axios, cookie `XSRF-TOKEN`) y `vue.blade.php` (jQuery, `meta csrf-token`) envían el token | `CsrfTest` (toda ruta `POST` de `/api` sin token → `419`) |
| Borrados y cambios de estado por `GET` (un `<img src="…/api/eliminar-post?…">` ajeno los ejecutaba) | 10 rutas más `cerrar-sesion` pasan a `POST` en back y front a la vez | `VerbosSegurosTest` |
| `/api/*` desconocido devolvía la página de la SPA con `200` | El comodín de la SPA excluye `api/`: `404` en rutas inexistentes, `405` en verbo equivocado | `VerbosSegurosTest` |
| B5 — `baseURL` fija a `127.0.0.1` (abrir como `localhost` rompía las cookies y CSRF); hosts de IA y corrector escritos a mano | `MIX_API_URL` (vacío = mismo origen), `MIX_IA_URL`, `MIX_CORRECTOR_URL` | comprobación en navegador |
| CORS abierto a cualquier origen (`*`) | `CORS_ALLOWED_ORIGINS`, por defecto solo `APP_URL` | `CorsTest` |

**Verificación en el navegador** (base propia `ped_biblioteca_dev`, abierta como `localhost:8000`, origen distinto al `baseURL` antiguo): inicio de sesión por el formulario real, `POST` de favoritos `200`, `GET` de borrado `405`, cierre de sesión `200`, `fetch` sin token `419`.

### Abierto tras la Fase 4
- Tras cerrar sesión sin recargar, el token de la página queda caduco y el siguiente `POST` da `419` hasta recargar (la SPA no se recupera sola): Fase 6.
- `usuario.js` llama a `/api/eliminar-recomendacion`, que no existe en el backend (defecto previo; lo usa `recomendacionesDocente.vue`).
- `public/js/app.js` se reconstruyó con `npm run dev`; el cambio local anterior (106 líneas del bundle) quedó respaldado fuera del repositorio.
- `500` por parámetros obligatorios ausentes (Fase 5), DOMPurify en cliente (Fase 6), credencial de Atlas en el historial y datos reales pendientes de las Fases 1–3.

## Fase 5 — API v1 y servicios (cerrada)

| Hallazgo | Qué se hizo | Pruebas |
|---|---|---|
| Controladores gigantes con MongoDB, sesión y reglas mezcladas | Capa Controlador (`Api\V1`) → Servicio → Repositorio por dominio: sesión/perfil, biblioteca personal, foros, comunidad, catálogo/contenido, administración | `tests/Feature/V1/*` |
| Rutas `/api/*` desordenadas y con nombres repetidos | `routes/api_v1.php` (`/api/v1`, nombres `v1.<modulo>.<accion>`, clasificadas por perfil); las viejas se retiraron módulo a módulo | `ContratoApiTest`, `RutasProtegidasTest::test_no_quedan_rutas_api_sin_version` |
| Errores con formas distintas (`[msg, 0]`, `{mensaje}`, `200` con error) | RFC 9457 `application/problem+json` con `ErrorDeNegocio`, `Entrada` y `Propiedad` | `ErroresV1Test` |
| Sin contrato de la API | `docs/api/openapi.yaml`, exigido por pruebas (toda ruta documentada y viceversa) | `ContratoApiTest` |
| `500` por parámetro ausente o mal formado (`eliminar-favoritos`, `buscar-palabra-diccionario`, `compartir-contenido`, `guardar/editar-contenido`, `editar-info-colegio`) | Ahora son `422`/`404` | `CatalogoTest`, `AdministracionTest`, `ForosTest`, `BibliotecaPersonalTest` |
| Docentes podían editar o borrar contenido ajeno; un administrador podía cambiar el perfil de cualquier usuario | Solo el autor (o administrador) modifica contenido; el perfil lo fija la ruta | `CatalogoTest`, `AdministracionTest` |
| `listar-usuarios-comunidad` exponía correo; HTML sin escapar en el diccionario | Proyección pública y mensaje escapado | `ComunidadTest`, `CatalogoTest` |
| Imágenes/mentefactos repetían resultados entre páginas; `loadHTML` rompía con tildes o vacío | `$skip/$limit` correctos y carga UTF-8 segura | `CatalogoTest` |

La SPA llama solo a `/api/v1` mediante `resources/js/services/*.js`; el adaptador `http({compat:true})` convierte los 4xx
`problem+json` al formato antiguo `[detalle, 0]` para no tocar componentes.

### Abierto tras la Fase 5
- Adaptador `compat` y recuperación del token CSRF caduco tras cerrar sesión: Fase 6. El componente de foros falla al abrir un foro ajeno (`foro.profesor` indefinido): Fase 6.
- Rutas de mantenimiento diferidas (`bajar-peso`, `copiar`, `crear-tabla-contenido`, `migrar-*`, `diccionario`, `limpiar-*`, `insertar-*`, `agregar-tildes`): siguen en `routes/web.php`, solo administrador.
- HTML de `contenido` (docente/administrador) se guarda sin sanear; búsqueda por palabras recorre el índice en PHP; numeración de contenido sin protección ante altas concurrentes; índices y N+1: Fase 7.
- `corregir-texto` (método inexistente) y `corregir-cadena` (sin uso; el corrector es externo) se retiraron.
- El primer intento de recorrido final apuntó por error a la base real `ped_biblioteca` en lugar de `ped_biblioteca_dev` (se limpiaron los 4 registros de historial que generaron). El recorrido se rehízo después sobre `ped_biblioteca_dev` (ver abajo), incluido T9.
- Verificación real posterior al cierre (base `ped_biblioteca_dev`, servidor propio, comprobado con una cuenta que solo existe ahí): 178 comprobaciones HTTP reales con los cuatro perfiles (anónimo, estudiante, docente, administrador) y recorrido en navegador con los tres roles (alta/lista/borrado de contenido, búsqueda, favoritos, apuntes, comunidad, foros, alta y edición de docentes y estudiantes, institución, dashboard, estadísticas). Resultado: sin fallos en la API; la base real quedó con los mismos recuentos que antes.
- Hallazgos del recorrido en navegador, anteriores a la Fase 5 y de frontend (a la Fase 6): (1) «Editar»/«Ver» contenido abre el asistente vacío con `JSON.parse(undefined)` porque vue-router 4.6 descarta los `params` que no están en la ruta; (2) la lista de contenido no se refresca tras eliminar (`router.push` al mismo nombre no navega); (3) `/admin`, `/dashboard` y `/lista-contenido` muestran la carcasa sin sesión o con rol insuficiente (los datos sí están protegidos: 401/403); (4) el campo de contraseña del alta de estudiante es `type="password_"` y se ve en claro; (5) los 401/403 aparecen como `AxiosError` sin capturar en consola (adaptador `compat`).
- Comportamientos heredados confirmados, no cambiados: editar contenido lo recrea con otro número (no se migran favoritos ni foros que lo referencian); eliminar contenido no borra el archivo físico de `public/metafactos` o `public/videos`; el corrector externo (`192.168.1.80:9000`) falla por CORS y se usa el texto original.
- La credencial de Atlas sigue en el historial de Git.

## Fase 6 — Frontend (cerrada)

| Hallazgo | Qué se hizo | Pruebas |
|---|---|---|
| Portada de 27,4 MB y 93 peticiones; `app.js` de 10,7 MB; `no_results.gif` (10,5 MB) precargado | Mix → Vite (`vite.config.mjs`, `@vite` en el shell, `VITE_*`); rutas con `import()`; GIF, avatares, `html2pdf` (0,9 MB) y la precarga de 9 imágenes ya no se piden en la portada; `public/js` y `public/css` compilados salen de Git (el build va a `public/build`, ignorado) | Medición real (abajo) |
| Errores de la API: adaptador `compat`, toasts con `undefined`, `AxiosError` sin capturar | `http_services.js` expone `error.problema`/`error.mensaje`, avisa con un toast central (salvo `silencioso` y 401) y los componentes ya no leen `[detalle, 0]` | `errores.spec.js` |
| Token CSRF caduco tras cerrar/abrir sesión | Ante un 419 se pide `GET /api/v1/sesion` y se reintenta una vez (también para login, registro y cierre, que antes eran jQuery sin recuperación) | `errores.spec.js`, `shell.spec.js` |
| Foro ajeno (403) rompía el componente; el toast de `editarInfoForo` mostraba un arreglo | Redirección a `/foros` con aviso; toasts con el texto | `errores.spec.js` |
| Editar/Ver contenido abría el asistente vacío; la lista no se refrescaba al eliminar | El objeto viaja en `history.state`; `listarContenido()` tras eliminar | `contenido.spec.js` |
| `/admin`, `/dashboard`, `/lista-contenido`… mostraban la carcasa sin rol | Guardia global (`meta.roles` + `/api/v1/sesion`): sin sesión → `/`, rol insuficiente → `/sitioProhibido` | `errores.spec.js` |
| `vue.blade.php` de 1.544 líneas con ~890 de JS inline | 888 líneas, sin JS inline: `resources/js/shell/` (sesión, notificaciones, diccionario, navegador). Las notificaciones y las sugerencias del diccionario armaban HTML con datos sin escapar: ahora escapan | `shell.spec.js` |
| Tras iniciar sesión el SPA navegaba a `/build/` (404) | El router no usa `BASE_URL` (Vite la fija en `/build/`) | `shell.spec.js` |
| 8 componentes de 682–1.620 líneas | `<script>` y `<style>` pasan a archivos hermanos (`*.script.js`, `*.css`, enlazados con `src=`); subcomponentes `AvatarModal`, `ImagenZoomModal`, `ComentarioEditModal`; mixins `comunidadComentarios`, `contenidoCompartir`, `editarContenidoTipos`. Máximo: 499 líneas por `.vue`, 412 por script | `componentes.spec.js` |
| 12 `v-html` sin sanear | DOMPurify (`utils/sanear.js`, `$sanear`) en los 12 y en 3 asignaciones a `innerHTML`; iframes solo https | `tests/JS/sanear.test.mjs`, `seguridad.spec.js` |
| Dos jQuery, Chart.js + amCharts, cheerio y lodash en el cliente; 29 `console.log` | Un solo jQuery (el del tema), solo amCharts, `DOMParser` en lugar de cheerio, 0 `console.log` | build |
| UX mínima | `lang="es"`, zoom permitido, typos ("corectamente" también en 4 controladores y 3 pruebas), menú del admin y avatares con teclado | `seguridad.spec.js` |

### Medición (portada anónima, servidor local sin compresión, Chrome)

| | Antes | Después |
|---|---|---|
| Peticiones | 93 | 52 |
| Peso | 27,41 MB | 4,11 MB |
| JS de la SPA | `app.js` 10,74 MB | 0,22 MB inicial (`admin` 1,0 MB, `pdfmake` 1,3 MB y `vfs_fonts` 0,9 MB bajo demanda) |
| `console.log` | 29 | 0 |
| `v-html` sin sanear | 12 | 0 |
| Componente más grande | 1.620 líneas | 499 |
| `vue.blade.php` | 1.544 líneas | 888 |

**Criterio no cumplido: < 40 peticiones.** Quedan 52: ~35 son `<link>`/`<script>` del tema del layout (Stack/Vuexy) más fuentes e imágenes
necesarias. Reducirlo exige empaquetar el CSS/JS del tema (orden y rutas relativas de `url()`): se propone en la Fase 7.

### Verificación
- `vendor/bin/phpunit`: 294 pruebas OK. `npm run test:js`: 4 OK. Playwright (`npm run e2e`, contra `ped_biblioteca_dev`): 21 pruebas OK.
- Una prueba E2E real encontró el fallo de `/build/`; otra, que `cerrar sesión` invalidaba la sesión guardada de las pruebas.

### Abierto tras la Fase 6
- El `.env` local conserva líneas `MIX_*` (inofensivas; ahora se usa `VITE_*`). Producción necesita `npm ci && npm run build` en cada despliegue.
- Peticiones de la portada (52, meta < 40) y `app-email.css` (0,9 MB) cargado en todas las páginas: Fase 7.
- Los componentes siguen en Options API; los estilos no son `scoped` (como antes). `listaForosProfesor` (367 líneas de script) y `miComunidad` (412) siguen siendo grandes, aunque bajo el límite.
- Heredado, sin cambios: el contenido (docente/admin) se purifica en servidor con HTMLPurifier; los iframes del editor solo se permiten con https en cliente.
- La credencial de Atlas sigue en el historial de Git.

## Fase 7 — Dependencias, rendimiento y calidad (cerrada)

Detalle de mediciones en [INFORME_RENDIMIENTO_FASE_7.md](INFORME_RENDIMIENTO_FASE_7.md).

| Tema | Cambio |
|---|---|
| Dependencias | `composer update` y `npm audit fix` dentro de la serie actual (Laravel 12.75): 0 avisos en `composer audit` y `npm audit`. |
| Portada | CSS/JS del tema empaquetados en `public/tema/tema.<hash>.css|js` (`npm run build` ejecuta `scripts/empaquetar-tema.mjs`; mantiene el orden y reescribe `url()`); tsparticles se carga solo si hace falta. 52 → 20 peticiones. |
| Índices MongoDB | `php artisan mongo:indices [--base=]` (idempotente; lista en `app/Support/IndicesMongo.php`). Aplicado en `ped_biblioteca_dev`; en la real, ejecutarlo tras un respaldo. |
| Numeración | Contador atómico en `contadores` (`$max` + `$inc`); ya no se reutilizan números. |
| Panel | Cifras con caché de 5 minutos y consultas más baratas. `/api/check-connection` con timeout 2 s y caché 60 s. |
| Comunidad | Autores memorizados (`Concerns/MemorizaAutores`) y respuestas por lote. |
| Borrados | Sin huérfanos: publicaciones y comentarios borran sus respuestas y avisos; contenido borrado limpia favoritos, recomendaciones y avisos por su `ruta`. |
| Contenido HTML | `HtmlSeguro::contenido()` se aplica en `ContenidoService::registrar` (único punto de alta/edición); `contenido:sanear` cubre también `cont_documento` y `cont_documento_modulos`. **Corrección:** el informe de la Fase 6 decía que el contenido ya se purificaba en servidor; solo se purificaba el texto del índice. |
| PDF | `html2pdf` con `scale: 2` y calidad 0,92; se libera el objectURL y un fallo ya no deja el spinner. No medido en navegador. |
| Calidad | Laravel Pint (`composer lint`, `composer lint:fix`) y Larastan nivel 5 sobre `app/` con `phpstan-baseline.neon` (15 entradas; `composer analyse`). Un pase de formato tocó también los controladores heredados. |
| Respaldo | `mongo:respaldar` + `mongo:restaurar` probados de extremo a extremo hacia otra base (15 colecciones, 173 documentos idénticos); rotación documentada en el README. |

### Verificación
- `vendor/bin/phpunit`: 315 pruebas OK. `npm run test:js`: 4 OK. `npm run build && npm run e2e` (contra `ped_biblioteca_dev`): 21 OK.

### Abierto tras la Fase 7
- La baseline de PHPStan incluye un `Undefined variable $collection` real en `DatosController` (ruta de mantenimiento).
- `app-email.css` (0,9 MB) en todas las páginas; búsqueda por palabras sueltas recorre en PHP; componentes en Options API.
- Rutas de mantenimiento heredadas en `routes/web.php` y la credencial de Atlas en el historial de Git: decisión pendiente.

## Fase 9A — Base operativa (cerrada)

Plan: `docs/superpowers/plans/2026-12-07-fase-9a-base-operativa.md`. Todo aditivo y con bandera en `.env`; con todas apagadas la app se comporta como al cierre de la Fase 7.

| Tema | Cambio |
|---|---|
| Rutas heredadas | Se retiraron las 13 rutas de mantenimiento (`/api/copiar`, `limpiar-bd`, `insertar-*`, `migrar-*`, `bajar-peso`…) y sus cuatro controladores más `conexion.php`: el cliente no las usaba. Responden `404`. La baseline de PHPStan pierde el `Undefined variable $collection` de `DatosController`. |
| Salud (N10) | `GET /up` y `GET /api/v1/salud` (ping a Mongo con espera de 2 s; `503` problem+json si no responde; sin versiones ni URI). Canal de log `json` (`LOG_CHANNEL=json`). `Dockerfile` y `docker-compose.yml` con Mongo 7. |
| Respaldos (N6) | `mongo:rotar-respaldos` (4 últimos + 1 mensual, `--dry-run`, nunca el más reciente ni carpetas ajenas) y programación semanal con `RESPALDO_PROGRAMADO=true`. |
| Calidad (N11) | PHPStan/Larastan nivel 6 (solo se ignora `missingType.iterableValue`: arreglos Mongo y reglas de validación de forma libre); `.github/workflows/ci.yml` (lint, análisis, phpunit con Mongo 7, test:js, build). |
| 2FA (N8) | TOTP opcional (`AUTH_2FA`) para docentes y administradores: activar/confirmar/desactivar, código no reutilizable, login con `codigo`, campo en el modal de login. El secreto no sale en ninguna respuesta. |
| Credenciales | `RUNBOOK_CREDENCIALES.md`: pasos para que el propietario rote la credencial de Atlas (el historial no se reescribe). |

### Verificación
- `vendor/bin/phpunit`: 342 pruebas OK. `npm run test:js`: 4 OK. `npm run build && npx playwright test`: 21 OK. `composer lint` y `composer analyse`: sin errores.

### Decisiones
- **Pest no se adopta** (342 pruebas PHPUnit en verde). **Colas no se activan** (no hay trabajos en servidor). **Sanctum sigue instalado e inactivo**: la sesión de servidor cubre el caso y un segundo mecanismo ampliaría la superficie.
- La política «autor o administrador» ya vivía en `Actor::esAutorOAdmin`; no se creó una clase nueva, se añadió su tabla de pruebas.

### No verificado / abierto tras la 9A
- `docker compose up` (Docker no está instalado en esta máquina) y el flujo de GitHub Actions (no se ejecutó en GitHub; YAML revisado a mano). Los E2E siguen fuera del CI: falta sembrar las cuentas de `ped_biblioteca_dev`.
- El campo de código del login no se probó en navegador con `AUTH_2FA=true` (las pruebas de feature cubren la API). No hay recuperación automática si un docente pierde el teléfono (un administrador debe quitar `dos_factores`).
- La credencial de Atlas **sigue siendo válida hasta que el propietario la rote** (ver el runbook).
- Siguen pendientes los lotes 9B (búsqueda e IA) y 9C (experiencia).

## Fase 9B-1 — Búsqueda moderna y corrector integrado (cerrada)

Plan: `docs/superpowers/plans/2026-12-07-fase-9b1-busqueda-y-corrector.md`. Informe con cifras: `INFORME_BUSQUEDA_FASE_9B1.md`. Todo con bandera en `.env`; apagadas, la app responde como al cierre de la 9A.

| Tema | Cambio |
|---|---|
| Búsqueda (N1) | `BUSQUEDA_MODERNA`: índice de texto en español sobre la colección liviana `busqueda_texto` (`mongo:indices` + `busqueda:reconstruir`), orden por relevancia, estable por `id`, con respaldo al camino actual. Fragmento con `<mark>` generado y escapado en el servidor (`Fragmento`); la imagen pasa a `GET /api/v1/busqueda/imagen/{id}` con caché. Respuesta de ~960 KB a ~5,6 KB por página. |
| Corrector (N2) | `CORRECTOR_INTERNO`: `POST /api/v1/corregir` (SymSpell en SQLite, `corrector:construir`). Cliente: `services/corrector.js` prueba primero el interno y cae al servicio externo; la interfaz muestra «¿Quisiste decir…?» en los empates. |
| Medición | `scripts/bench_busqueda_real.php` y `scripts/bench_corrector_real.php` (solo sobre bases `_test` / `_copia_test`). |

### Verificación
- `vendor/bin/phpunit`: 383 pruebas OK. `npm run test:js`: 10 OK. `npm run build && npx playwright test`: 22 OK. `composer lint` y `composer analyse`: sin errores.

### Decisiones
- Copia liviana `busqueda_texto` en vez de `$text` sobre `contenido_busqueda` (p95 553 ms por las imágenes base64).
- Índice del corrector con borrados por hash y palabras normalizadas, sin lista blanca aparte (una palabra conocida ya queda intacta).
- El servicio Python **no se retira** hasta validar el corrector con uso real.

### No verificado / abierto tras la 9B-1
- Ni el índice de texto ni `corrector:construir` se ejecutaron sobre la base real (se midió en una copia que se eliminó al cerrar).
- No hay prueba E2E de la búsqueda con la bandera encendida (la base `_dev` no tiene contenido); se verificó a mano en el navegador sobre la copia.
- Siguen pendientes la 9B-2 (asistente de IA y búsqueda semántica, con Ollama local) y el lote 9C.

## Fase 9B-2 — Asistente de IA en el servidor y búsqueda semántica (cerrada)

Plan: `docs/superpowers/plans/2026-12-07-fase-9b2-asistente-y-busqueda-semantica.md`. Informe con cifras: `INFORME_ASISTENTE_Y_SEMANTICA_FASE_9B2.md`. Todo con bandera en `.env`; apagadas, la app responde como al cierre de la 9B-1.

| Tema | Cambio |
|---|---|
| Proveedor (T1) | Interfaz `ProveedorIa` con `OllamaProveedor` (y `ProveedorFalso` para pruebas); `config/ia.php`. Cualquier fallo del proveedor es un 503 sin filtrar la URL. |
| Asistente (N3) | `ASISTENTE_SERVIDOR`: `POST /api/v1/asistente` (sesión, 20/min por usuario, texto del contenido tomado de la base y delimitado como dato, historial acotado, respuesta NDJSON). El botón de la página de contenido aparece solo si `GET /api/v1/sesion` trae `asistente: true`. Se retiró el camino directo navegador → Ollama. |
| Búsqueda semántica (N4) | `BUSQUEDA_SEMANTICA`: `busqueda:vectorizar` (modelo `IA_MODELO_EMBEDDINGS`, p. ej. `bge-m3`) guarda un vector por contenido; la búsqueda mezcla por rangos las palabras y el significado. Con modelo caído, sin vectores o sin modelo responde como apagada. |
| Medición | `scripts/bench_semantica_real.php`, `scripts/bench_asistente_real.php` (solo bases `_test` / `_copia_test`). |

### Verificación
- `vendor/bin/phpunit`: 422 pruebas OK. `npm run test:js`: 15 OK. `npm run build && npx playwright test`: 23 OK. `composer lint` y `composer analyse`: sin errores.

### Decisiones
- La regla del plan («la semántica solo completa si hay menos de 10 literales») no funcionó con datos reales y se cambió por mezcla por rangos (ver el informe).
- El camino directo a Ollama desde el navegador era código muerto (el botón estaba comentado) y se eliminó en vez de conservarlo como respaldo.
- No se implementó el proveedor de API externa ni el RAG entre contenidos (el asistente responde sobre un solo contenido).

### No verificado / abierto tras la 9B-2
- La meta de p95 < 400 ms con consulta nueva no se cumplió (466 ms, por la llamada a Ollama).
- La calidad se midió con 8 preguntas al asistente y 40 consultas por significado escritas a mano, no con uso real.
- El asistente a veces responde en Markdown en vez de HTML.
- Ni `busqueda:vectorizar` ni el asistente se ejecutaron sobre la base real (se midió en una copia que se eliminó al cerrar).
- Siguen pendientes el lote 9C y la decisión de cuándo retirar el corrector Python (ver 9B-1).

## Fase 9C-1 — Estadísticas de uso, estado con Pinia e i18n (cerrada)

Plan: `docs/superpowers/plans/2026-12-07-fase-9c1-estadisticas-estado-e-i18n.md`. Informe: `INFORME_ESTADISTICAS_ESTADO_I18N_FASE_9C1.md`.

| Tema | Cambio |
|---|---|
| Estadísticas (N12) | `GET /api/v1/estadisticas/uso` (docente y administrador) y pantalla `/estadisticas-uso`: búsquedas sin resultado y frecuentes, contenido más consultado, consultas por curso. Nuevos campos `tipo` y `resultados` en `busquedas_globales` y colección `consultas_contenido` (sin usuario). |
| Estado (N9) | Store Pinia `sesion` (una petición a `/sesion` por carga); TypeScript en `stores/` y `services/` con `npm run tipos` en CI. |
| Textos (N14) | `vue-i18n` con `es.json` y `en.json`; notificaciones, menú de admin, corrector y estadísticas migrados; `scripts/textos_sin_traducir.mjs` mide lo que falta. |

### Verificación
- `vendor/bin/phpunit`: 429 OK. `npm run test:js`: 22 OK. `npm run tipos` OK. `npx playwright test`: 25 OK. `composer lint` y `composer analyse`: sin errores.

### No verificado / abierto tras la 9C-1
- `uso(30)` con 50.000 registros por colección tarda ~395 ms sin caché (meta 200 ms no cumplida).
- «Avance por curso» no existe: se entregan consultas por curso.
- ~800 textos siguen sin migrar a i18n; no hay selector de idioma.
- Falta el lote 9C-2 (N5 tiempo real, N7 PWA, N13 accesibilidad y tokens).


## Fase 9C-2 — Tiempo real, PWA y accesibilidad (cerrada)

| Ítem | Qué se hizo | Pruebas |
|---|---|---|
| N5 — tiempo real | `/novedades` (huella + ETag/304) y `/eventos` (SSE con tope de conexiones y flag); cliente con sondeo adaptativo 10→60 s, pausa en pestaña oculta y respaldo automático; campana, foros y comunidad lo usan; se retiró un `setInterval` muerto en `publicacion.script.js` | `NovedadesTest` (8), `tiempoReal.test.mjs`, `tiemporeal.spec.js` |
| N7 — PWA | Service worker propio generado en el build, solo contenido público; carcasa anónima + `offline.html`; limpieza al cerrar sesión; manifiesto e iconos; apagado por defecto (`PWA`) | `pwa.test.mjs`, `pwa.spec.js` (3) |
| N13 — accesibilidad | Tokens y contraste AA, foco visible, saltar al contenido, nombres accesibles (botones, selects, imágenes, barras de progreso), modo oscuro opcional (`TEMA_OSCURO`), panel de filtros sin desborde en 375 px | `accesibilidad.spec.js` (5), `modo.test.mjs` |

**Medidas.** Campana sin cambios: antes 6 consultas/min (cada 10 s); ahora 10→15→22,5→33,8→50,6→60 s (≈3 en el primer minuto y 1/min en régimen). axe-core, críticas+serias antes → después: inicio 4→0, resultados 4→0, contenido 4→0, login 5→0, estadísticas de uso 4→0, foros del profesor 4→0. `public/sw.js`: 4,6 KB.

### Abierto tras la 9C-2
- Los comentarios de una sola publicación no activan el tiempo real de la comunidad.
- SSE solo es apto con PHP-FPM/Apache (un proceso por conexión).
- Los iconos PWA se escalaron desde una fuente de 142 px (se ven suaves); conviene un logo en alta resolución.
- Unos 796 textos siguen sin migrar a i18n; el modo oscuro cubre las superficies comunes, no cada estilo en línea.

## Fase 9D — Tareas en segundo plano y deuda de 9A–9C (cerrada)

| Ítem | Qué se hizo | Pruebas |
|---|---|---|
| Cola (N6) | Cola propia en MongoDB (`tareas`, reclamo atómico, reintentos, recuperación de tareas abandonadas, purga) y comando `tareas:procesar` programado cada minuto con `TAREAS_SEGUNDO_PLANO`; apagada, todo se ejecuta en línea | `TareasTest` (8) |
| PDF de apuntes (C5) | El PDF pasa de `public/pdfgenerados` (nombre adivinable) a `storage/app/apuntes-pdf` con nombre único; descarga autenticada solo del dueño; `202` + `GET /tareas/{id}` con la cola encendida; purga diaria | `PdfApuntesTest` (5), `apuntes-pdf.spec.js` |
| Vectorización (N6/N4) | `VectorizacionService` (compartido con `busqueda:vectorizar`); guardar contenido encola una sola tarea pendiente si hay segundo plano y modelo | `VectorizacionTest` (5) |
| Tiempo real de comunidad (deuda 9C-2) | `/novedades` suma `actividad` (comentarios y respuestas de otras personas); la comunidad muestra «Hay comentarios nuevos» sin recargar sola | `NovedadesTest`, `tiemporeal.spec.js` |
| E2E en el CI (deuda 9A) | `e2e:sembrar` (solo bases `_dev`/`_test`) y job `e2e` en `ci.yml` | `E2eSembrarTest` (2) |
| i18n (deuda 9C-1) | 5 pantallas migradas (291 textos, claves compartidas en `comun`): 796 → 507 textos sin migrar | `i18n.test.mjs` |

**Medidas** (`ped_biblioteca_test`, 10 muestras): exportar PDF en línea, mediana 31 ms (máx. 134); encolar, 0,7 ms; procesar 10 tareas, ~30 ms cada una y 36 MB de memoria pico.

### Decisiones
- Laravel Queue no se usa (no hay SQL); Sanctum sigue inactivo. Los textos migrados solo tienen inglés para lo común: el resto cae al español.
- El botón de PDF de la UI sigue usando `html2pdf` en el navegador; el PDF de servidor no tiene botón propio (solo API).

### No verificado / abierto tras la 9D
- El job `e2e` del CI no se ejecutó en GitHub; Docker y el flujo de 2FA en navegador siguen sin verificarse (no hay Docker aquí).
- `public/pdfgenerados` conserva PDF viejos accesibles por URL: vaciar a mano. En esta máquina quedó un `storage/app/pdf` bloqueado por Windows (borrado pendiente); no afecta al código.
- Los iconos PWA siguen siendo de 142 px (falta un logo en alta resolución). El p95 de búsqueda y `uso(30)` no se tocaron. Quedan 507 textos por migrar (los 10 archivos con más textos son el siguiente lote).
- Con la cola encendida hace falta que el Scheduler (o `tareas:procesar`) esté corriendo; si no, los PDF quedan pendientes.

## Fase 9E — Panel de estadísticas, estado de la cola y E2E (cerrada)

- **Panel de estadísticas:** `calcularEstadisticas` recorre `busquedas_globales` en una sola pasada con cursor y proyección (antes: toda la colección en memoria y 7 consultas extra). Salida idéntica, fijada por `EstadisticasPanelTest`. Con 50 000 registros: 662 → 611 ms y memoria pico 108 → 28 MB (`scripts/bench_panel.php`).
- **Cola:** `php artisan tareas:estado` (código 1 si atascada o con fallidas) y aviso en el log desde `tareas:procesar`.
- **SSE:** con `php -S` (cli-server) el canal se desactiva solo (`/eventos` 404 y `/sesion` sin `tiempo_real`).

- **Aplazado:** índices de `uso()`, segundo lote de i18n, `busqueda:calentar`, iconos PWA maskable, inglés de textos migrados.

## Rediseño de la portada — fondo 3D y píldora estilo Explora vivo

- **Fondo:** pasillo de biblioteca en 3D (three.js, `resources/js/portada/escena.js`): 5 filas de estantes con libros en `InstancedMesh`, piso de baldosas crema, techo con paneles hexagonales. Texturas generadas en canvas (sin imágenes nuevas). Se carga con `import()` solo en la portada (chunk aparte de ~500 KB); el resto de la SPA no lo descarga. three.js (MIT) vive copiado en `resources/js/vendor/three/`.
- **Intro de ~3,5 s:** la cámara recorre el pasillo, el fondo se desenfoca y aparecen el logo y el buscador. Solo la primera vez por sesión (`sessionStorage`), con botones «Saltar intro» / «Ver intro». El buscador responde aunque la intro no haya terminado.
- **Respaldos:** sin WebGL, con «reducir movimiento» o si la carga falla, se ve la imagen de fondo de siempre y el estado final.
- **Cabecera:** en la portada la barra clásica se convierte en una píldora flotante de vidrio (tokens `--ev-*` y Fredoka de Explora, claro/oscuro) sobre el mismo HTML, así que menús, modal de ingreso, campana, tema y pantalla completa no cambian. `resources/css/portada.css` cuelga de `body.portada` y no toca otras páginas.
- **Logo y buscador** un ~30 % más grandes.
- **Pruebas:** `tests/JS/portada.test.mjs` (decisiones puras) y `tests/E2E/portada.spec.js` (píldora, canvas, intro una vez por sesión, reducir movimiento). E2E 42/42 en local.
- **Pendiente:** extender el estilo Explora al resto de pantallas; medir fps en equipos modestos (el boceto marcó 16–18 fps con render por software).

## Retirada de la verificación en dos pasos (2FA)

- Se quitó la función completa: `DosFactoresController`, `DosFactoresService`, `Totp`, la petición `CodigoDosFactoresRequest`, las rutas `perfil/2fa/*`, el campo de código del modal de ingreso (`sesion.js` y `vue.blade.php`), la bandera `AUTH_2FA` (`config/seguridad.php`, `.env.example`) y su documentación OpenAPI y README.
- Pruebas retiradas con ella: `DosFactoresTest`, `TotpTest` y `tests/E2E/dosfactores.spec.js`; en `playwright.config.js` desaparece el proyecto `dos-factores` y su servidor del puerto +2.
- El login vuelve a ser solo correo y contraseña.
- **Datos viejos:** no se tocó Mongo. Los usuarios que activaron 2FA conservan el campo `dos_factores` (con su secreto) y ya no se usa. `OcultarCredenciales` sigue quitándolo de toda respuesta de la API. Para borrarlo: `db.usuarios.updateMany({}, {$unset: {dos_factores: ""}})` (colección de usuarios de la base real; hazlo tú con respaldo).
- Los informes y planes históricos de fases anteriores conservan la mención como registro de lo que se hizo entonces.

## Retirada del modo oscuro

- Se quitó la función completa: la bandera `TEMA_OSCURO` (`config/app.php`, `.env.example`), el interruptor de la barra y el script de arranque (`vue.blade.php`), `resources/js/tema/modo.js` y su prueba `modo.test.mjs`, las reglas `html[data-tema="oscuro"]` de `tokens.css` y `portada.css`, y las dos pruebas E2E de modo oscuro en `accesibilidad.spec.js`. El servidor E2E principal ya no lleva `TEMA_OSCURO`.
- La interfaz es solo clara. Los tokens de contraste AA, el foco visible y el enlace «Saltar al contenido» (N13) se mantienen.
- Un navegador que guardó `localStorage.tema` conserva esa clave sin efecto.

## Búsqueda dentro de la portada

- **Qué cambia para el usuario:** buscar ya no lleva a otra pantalla. La ruta sigue en `/` y los resultados suben en una hoja de vidrio sobre la portada 3D. La cámara avanza, el logo viaja a la esquina (sigue siendo un botón «Volver a la portada»), tres libros saltan mientras dura la espera y los resultados entran en cascada. Cada tipo tiene su identidad: patrón de iconos en la hoja y tinte de la escena (contenido crema, imágenes/mentefactos verde azulado, videos ámbar). Sin WebGL o con «reducir movimiento» no hay viaje ni libros: la hoja aparece con un fundido corto.
- **URL:** `/?q=<texto>&tipo=<contenido|imagenes|videos|metafactos>&p=<n>&grado=&asignatura=`. Nueva búsqueda y cambio de pestaña añaden historial; página y filtros no. «Atrás/adelante» y volver desde un contenido repintan desde caché sin pedir nada. Las rutas `/resultado-*` redirigen a la nueva URL (el `:tipo` viejo es el tipo real). Esc, ✕ o pulsar el logo cierran la hoja.
- **Rendimiento:** `busqueda`, `busqueda/total` y el corrector salen a la vez (antes en serie: corregir → buscar → total); si el corrector no cambia el texto no se repite nada; las peticiones se cancelan al lanzar otra; caché LRU de 30 entradas con vencimiento de 5 min, vaciada al cambiar de usuario; precarga de los componentes al enfocar el buscador y de la página siguiente; con la hoja abierta la escena se dibuja a ~12 fps.
- **Medido** (`npm run build`, gzip): JS inicial de la portada +≈6,7 kB (app 127,21 → 128,19; `paginaBusqueda` JS 2,57 → 6,34 y CSS 2,13 → 4,09; presupuesto +10 kB); chunk `escena` 127,87 → 128,32. La hoja y las listas son chunks aparte (≈8 kB). Cuadros por segundo de la escena en Chrome headless: portada 165, hoja abierta 12.
- **Piezas:** `portada/busqueda.js` (URL, caché), `portada/decidir.js` (`modoViaje`, `calendarioBusqueda`, `TINTES`), `services/busquedaFlujo.js`, `stores/busqueda.ts`, `components/busqueda/*`, API nueva de la escena (`viajar`, `ambiente`, `reposo`, `adelantada`). Se retiraron `resultadoBusqueda`, `imagenes`, `resultadoVideos`, `resultadoMetafactos`, `tipoBusqueda` y `filtro` (con jQuery y el modal de zoom de la lupa: ahora un diálogo propio).
- **Pruebas:** JS (`busqueda`, `decidir-busqueda`, `busquedaFlujo`, `busqueda-store`) y `tests/E2E/portada-busqueda.spec.js` (25 casos, con la API simulada en `ayudas-busqueda.js`); `busqueda`, `accesibilidad` y `portada` migradas. E2E completo 65/65.
- **Aplazado:** pasillo con estantes por tipo (las estanterías de la escena cambiando de contenido), zoom con lupa en imágenes.

## Fase 10 — Estilo Explora en el resto de pantallas

- **Clase por ruta:** `resources/js/shell/estilo.js` decide `portada` / `ev` / `ev-admin` y el router la aplica al `<body>` en `afterEach` (la portada sigue gestionando sus propias clases `portada*`). `/admin`, `/dashboard`, `/estadisticas-uso`, `/lista-contenido`, `/agregar-contenido`, `/editar-contenido`, `/modulo-3d`, `/foros-profesor` y `/sitioProhibido` son `ev-admin`; el resto, `ev`.
- **Decisiones tomadas** (las tres propuestas del plan, sin objeciones del responsable): (1) administración con estilo reducido (solo tipografía y botones, sin píldora ni fondo crema); (2) cabecera interior = píldora de vidrio fija arriba a la derecha **más** el logo compacto a la izquierda (sobre azul oscuro, porque el logo es blanco); (3) fondo interior crema liso `--ev-crema` (#f6ecd2), sin 3D.
- **CSS nuevo** (se carga en `app.js`, todo cuelga de `body.ev` / `body.ev-admin`; el tema heredado no se edita): `explora-tokens.css` (fuentes Fredoka y Nunito locales y tokens `--ev-*` en `:root`, movidos desde `portada.css`), `explora-cabecera.css` (la píldora de la portada replicada sobre el mismo HTML, con versión móvil en dos filas), `explora-base.css` (tipografía, botones redondos, tarjetas de 16 px, campos, fondo crema; neutraliza los grises `#f5f7fa` propios de cada pantalla; el gris atenuado baja a #4f636f para seguir en AA sobre el crema), `explora-visor.css` (columna de lectura de 72 ch, tablas con desplazamiento propio) y `explora-admin.css`. Mi comunidad conserva su fondo ilustrado.
- **Lo que no hizo falta:** el lote «búsqueda y resultados» del plan ya estaba cubierto por la hoja de la portada (se retiraron esas pantallas), y usuario/comunidad quedaron cubiertos por la base sin archivos propios.
- **Medido:** CSS de la app 1,03 → 2,50 kB gzip (+1,47; el plan permitía 15); el chunk de la escena y la portada no cambian (los tokens solo se movieron de archivo).
- **Pruebas:** `tests/JS/estilo.test.mjs` y `tests/E2E/explora.spec.js` (8 casos: píldora y logo, 320 px sin scroll horizontal y sin tapar el contenido, tipografía/fondo/botones/tarjetas, el estilo no añade violaciones serias de axe en historial y manuales, texto largo, visor, administración reducida, sin clases residuales al volver a la portada). E2E completo 74/74.
- **Deuda anotada:** contraste del teal de marca `#009c9f` en enlaces en línea de historial, manuales y otras (ya fallaba sobre el gris; sobre el crema es algo menor) y `img` sin `alt` en el historial; ninguna entra en los presupuestos de `accesibilidad.spec.js`, que miden otras rutas. Al cargar una pantalla interior por URL directa hay un instante con el estilo anterior hasta que arranca el router.

## Menores diferidos de la búsqueda en portada

Cerrados: texto de más de 100 caracteres (recorte en la lectura de la URL y `maxlength` en el campo, ya no da 422); URL no canónica (`?tipo=foo`, `p` inválido, parámetros de más) se reemplaza por la canónica; fallo de «Mostrar más» ahora muestra un aviso (`errorMas`) sin perder la lista; Esc durante la espera cancela; el logo en la esquina responde a Espacio; el visor de imagen devuelve el foco, atrapa el Tab y la descarga valida el esquema (`urlSegura`); videos navegan con `router-link` (sin recarga); pestaña Imágenes vacía muestra el aviso de «sin resultados»; consultas idénticas en vuelo se comparten (precarga + clic); el tiempo mostrado desde la caché es 0; el resaltado ya no interpreta `$` del texto; los temporizadores se cancelan al desmontar y el resize va con `requestAnimationFrame`; claves de la hoja añadidas a `en.json`.
Pruebas: JS 85, E2E 81/81 (7 casos nuevos en `portada-busqueda.spec.js`), PHPUnit 457, Pint y PHPStan limpios. Las pruebas E2E de esta tanda se escribieron después del cambio en los componentes (la lógica pura sí tuvo RED previo).
Sigue abierto: el comodín del router frente a rutas con `/ ? #` del historial.

## Una sola base permanente (14 dic 2026)

| Aspecto | Cambio |
|---|---|
| Bases | Se borraron `ped_biblioteca_copia_test`, `ped_ci_dev` y `ped_biblioteca_dev`. Queda `ped_biblioteca` (con respaldo `ped_biblioteca-20261214-142641` hecho antes). |
| Base real | `mongo:indices` creó los 16 índices que faltaban y `busqueda:reconstruir` generó `busqueda_texto` (2.657 documentos). No se modificaron datos. |
| E2E | Usan la base efímera `ped_e2e_dev`: `global-setup.js` la limpia (`e2e:limpiar`), la siembra y la indexa; `global-teardown.js` la borra. Las cuentas de prueba ya no viven en ninguna base permanente. |
| Comando nuevo | `e2e:limpiar`: solo borra `ped_e2e…_dev`; se niega con cualquier otro nombre (probado). |
| Pendiente | `busqueda_vectores` sigue vacía: `busqueda:vectorizar` necesita `IA_MODELO_EMBEDDINGS` y Ollama. Los informes 9B1/9B2 citan `ped_biblioteca_copia_test`, que se recrea restaurando un respaldo. |
