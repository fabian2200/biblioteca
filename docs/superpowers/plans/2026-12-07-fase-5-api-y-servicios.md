# Fase 5 — API v1 y servicios (modernización del backend) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans (ejecución nativa elegida por el responsable) para implementar este plan tarea a tarea. Los pasos usan casillas (`- [ ]`).

**Goal:** Que la API viva en `/api/v1` con errores uniformes (RFC 9457) y contrato documentado (OpenAPI), con controladores delgados que delegan en servicios y repositorios Mongo por dominio, sobre la estructura de Laravel 12 (`bootstrap/app.php`, sin `Kernel.php`), migrando módulo a módulo sin romper la interfaz.

**Architecture:** (1) Se pasa la aplicación a la estructura Laravel 12 sin cambiar comportamiento. (2) `App\Support\Problema` produce `application/problem+json` y se registra en `withExceptions` **solo para `/api/v1/*`**; las rutas viejas conservan su forma de error hasta retirarse. (3) `App\Mongo\Conexion` (singleton del contenedor) sustituye a la `ClaseConexion` estática; cada dominio tiene un repositorio (`App\Repositories\*`, acceso a colecciones) y un servicio (`App\Services\*`, reglas de negocio) inyectados en controladores `App\Http\Controllers\Api\V1\*`. (4) Cada módulo convive con sus rutas viejas hasta que su frontend apunta a `/api/v1`; entonces las viejas se retiran y sus pruebas se portan. Para no tocar componentes Vue en esta fase, el frontend usa un adaptador `compat` que traduce un `4xx problem+json` al formato legado `[detalle, 0]` que los componentes ya esperan (se retira en la Fase 6).

**Tech Stack:** Laravel 12 (`Application::configure`), PHPUnit 11, `symfony/yaml` (ya instalado, para validar el contrato), mongodb/mongodb, axios.

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` (§5, Fase 5; criterio: controladores delgados, contrato documentado, frontend del módulo apuntando a `/api/v1`).

## Global Constraints
- Un commit al cerrar la fase, hecho por mí con todo confirmado (autorización del responsable del 2026-12-07); sin push; `public/js/app.js` se reconstruye con `npm run dev` y entra en el commit.
- Convivencia: mientras un módulo no esté migrado, sus rutas viejas siguen funcionando **idénticas**; al migrarlo se retiran las viejas y sus pruebas pasan a `/api/v1` (una prueba por módulo comprueba que la ruta vieja ya no existe → `404`).
- La forma de **éxito** de cada endpoint se conserva (los componentes Vue no cambian de lógica); solo los fallos pasan a `problem+json` con su estado HTTP real. Sin `200 [mensaje, 0]` nuevo en `/api/v1`.
- Seguridad de las Fases 1–4 intacta: mismos grupos (`autenticado`, `rol:`), CSRF activo, `Propiedad`/`Entrada`/`HtmlSeguro`/`Contrasena`, `FormRequest`. Ninguna ruta `/api/v1` sin clasificar.
- Fuera de alcance (decisión del responsable pendiente): rutas de mantenimiento obsoletas (`bajar-peso`, `copiar`, `crear-tabla-contenido`, `migrar-*`, `diccionario`, `limpiar-*`, `insertar-*`, `agregar-tildes`) siguen en el grupo viejo de administrador y no se migran.
- Pruebas solo contra `ped_biblioteca_test`; comprobación manual con `ped_biblioteca_dev`; rama `mejoramiento/v2`.

## Review Focus
- Tras migrar un módulo, la ruta vieja → `404` y ninguna pantalla del frontend queda llamándola (`grep` de `resources/js` y `vue.blade.php` por cada URL retirada).
- Cada error de `/api/v1` (validación, `401`, `403`, `404`, `405`, `419`, `429`, `500`) responde `application/problem+json` con `type`, `title`, `status`, `detail`; el `500` nunca filtra trazas ni mensajes de Mongo cuando `APP_DEBUG=false`.
- El adaptador `compat` solo convierte `4xx` con `problem+json`; un `5xx` o una caída de red no se disfraza de `[detalle, 0]`.
- Cambio de estructura (Task 1): alias de middleware, grupos `web`, `throttle:login`, CSRF y `TrimStrings`/`ConvertEmptyStringsToNull` siguen activos (la suite entera es la prueba).
- Nombres de ruta duplicados hoy (`palabraAproximada`, `palabras_tilde`, `editarEstudiante`): en `/api/v1` cada ruta tiene un nombre único `v1.<módulo>.<acción>`.

---

### Task 1: Estructura Laravel 12

**Files:**
- Modify: `bootstrap/app.php` (a `Application::configure(basePath: dirname(__DIR__))->withRouting(web:…, commands:…, then: carga de `routes/api_v1.php` con el grupo `web` y prefijo `api/v1`)->withMiddleware(…)->withExceptions(…)->create()`)
- Delete: `app/Http/Kernel.php`, `app/Console/Kernel.php`, `app/Exceptions/Handler.php`
- Create: `routes/api_v1.php` (vacío con comentario), `tests/Feature/EstructuraTest.php`

**Interfaces:**
- Produces: mismos alias (`rol`, `autenticado`, `throttle`), mismos grupos y middleware globales que el `Kernel` actual; `routes/api_v1.php` cargado con `middleware('web')` y prefijo `api/v1`; punto único `->withExceptions(function (Exceptions $exceptions) {…})` que usarán las Tasks 2+.

- [ ] **Step 1: Prueba de estructura** (`EstructuraTest`): `class_exists(\App\Http\Kernel::class)` falso; el alias `rol` y `autenticado` resuelven a `ExigirRol`; `TrimStrings` y `ConvertEmptyStringsToNull` en el middleware global; una ruta `GET /api/v1/__salud` registrada de forma temporal por la prueba responde con sesión y cabeceras `web` (cookie `XSRF-TOKEN`). Expected: FAIL.
- [ ] **Step 2: Migrar** copiando middleware global, grupos y alias del `Kernel.php` actual; `Console\Kernel` → `withCommands()` + `routes/console.php`; registrar los comandos de `app/Console/Commands`. Mantener `EncryptCookies`, `VerifyCsrfToken` (clase propia) y `PreventRequestsDuringMaintenance` propios (usar `$middleware->web(replace: […])` si hace falta).
- [ ] **Step 3: Suite completa** — `php artisan test` y `php artisan route:list --json | jq length` igual que antes (91 rutas web + las de `api.php`). Expected: PASS y mismo número de rutas.

### Task 2: Errores RFC 9457 en `/api/v1`

**Files:**
- Create: `app/Support/Problema.php`, `tests/Unit/ProblemaTest.php`, `tests/Feature/ErroresV1Test.php`
- Modify: `bootstrap/app.php` (`withExceptions`), `app/Http/Middleware/ExigirRol.php`, `app/Support/Entrada.php`/`Propiedad.php` (que ya lanzan `HttpResponseException`: delegan en `Problema` cuando la ruta es `api/v1/*`)

**Interfaces:**
- Produces: `Problema::de(int $estado, string $detalle, array $extra = []): JsonResponse` con `Content-Type: application/problem+json` y cuerpo `{type: "about:blank", title: <frase HTTP>, status, detail, instance: <ruta>}` + extensiones `campo` y `errores` para validación. `Problema::desdeExcepcion(Throwable, Request): JsonResponse` mapea `ValidationException`→422, `AuthenticationException`/sin sesión→401, `AuthorizationException`/rol→403, `ModelNotFound`/`NotFoundHttpException`→404, `MethodNotAllowedHttpException`→405, `TokenMismatchException`→419, `ThrottleRequestsException`→429 (conserva `Retry-After`), cualquier otra→500 con `detail` genérico si `APP_DEBUG=false`.

- [ ] **Step 1: Pruebas** `ProblemaTest` (forma del cuerpo y cabecera por cada estado) y `ErroresV1Test` sobre rutas temporales `/api/v1/__prueba/{caso}` registradas en `setUp` que lanzan cada excepción: assert `application/problem+json`, `status` coincide con el HTTP, `500` sin `trace` ni texto de la excepción con `APP_DEBUG=false`, y que una ruta **vieja** (`/api/login` con entrada inválida) sigue devolviendo su `422 {mensaje,campo,errores}` actual. Expected: FAIL.
- [ ] **Step 2: Implementar** `Problema` y registrarlo en `withExceptions` con `shouldRenderJsonWhen(fn ($r) => $r->is('api/*'))` y `render` solo para `api/v1/*`; `ExigirRol`/`Entrada`/`Propiedad` usan `Problema` si `$request->is('api/v1/*')`, y su respuesta actual si no.
- [ ] **Step 3: Suite completa.** Expected: PASS.

### Task 3: Conexión, repositorio base, plantilla de módulo y contrato

**Files:**
- Create: `app/Mongo/Conexion.php`, `app/Repositories/Repositorio.php`, `docs/api/openapi.yaml`, `tests/Feature/ContratoApiTest.php`, `tests/Unit/RepositorioTest.php`
- Modify: `app/Providers/AppServiceProvider.php` (singleton), `tests/Support/MongoPrueba.php` (si usa la conexión)

**Interfaces:**
- Produces: `Conexion::base(): MongoDB\Database` y `::coleccion(string): MongoDB\Collection` (singleton; usa `config('mongo.*')`, así las pruebas siguen aisladas). `Repositorio` abstracto: `protected string $coleccion`, `porId(string $id): ?object` (usa `Propiedad::oid` → `422` en id inválido), `buscar(array $filtro, array $opciones = []): array`, `insertar(array): string`, `actualizar(string $id, array $set): int`, `eliminar(string $id): int`.
- Contrato: `docs/api/openapi.yaml` (OpenAPI 3.1, escrito a mano) describe cada ruta `/api/v1` con verbo, parámetros, perfiles requeridos y la respuesta de éxito y `application/problem+json`.

- [ ] **Step 1: Pruebas** `RepositorioTest` (CRUD contra `ped_biblioteca_test`; id inválido → `422`); `ContratoApiTest` con tres guardias: (a) toda ruta `api/v1/*` aparece en `openapi.yaml` con el mismo verbo y viceversa (`Symfony\Component\Yaml\Yaml::parseFile`); (b) los nombres de ruta de `/api/v1` son únicos y siguen `v1.<módulo>.<acción>`; (c) toda ruta `/api/v1` pertenece a un grupo `autenticado`, `rol:` o está en la lista pública explícita. Expected: FAIL.
- [ ] **Step 2: Implementar** `Conexion`, `Repositorio` y el esqueleto de `openapi.yaml` (info, servers, componentes `Problema`, esquema de seguridad por cookie de sesión).
- [ ] **Step 3: Documentar la plantilla de módulo** en el ledger (la usan las Tasks 4–9): _contrato primero_ (rutas en `routes/api_v1.php` con nombre único y grupo + entrada en `openapi.yaml`) → _repositorio + servicio_ (reglas movidas del controlador, sin `Request` ni `Session` dentro del servicio: reciben `idUsuario`, `rol` y datos tipados) → _controlador `Api\V1\<Modulo>Controller` ≤ 15 líneas por acción_ → _pruebas portadas_ (las del módulo, apuntando a `/api/v1`, más una por cada fallo de negocio que antes era `200 [msg,0]` y ahora es `4xx problem+json`) → _frontend_ (`services/<modulo>.js` apunta a `/api/v1`, con `compat: true` en las llamadas cuyos componentes leen `[detalle, 0]`) → _retirar rutas viejas y su código_ + prueba `404` → _suite completa y recorrido en navegador_.
- [ ] **Step 4: Suite completa.** Expected: PASS.

### Task 4: Módulo piloto «Sesión y perfil» + adaptador `compat`

**Files:**
- Create: `app/Services/SesionService.php`, `app/Services/PerfilService.php`, `app/Repositories/UsuarioRepositorio.php`, `app/Http/Controllers/Api/V1/{Sesion,Perfil}Controller.php`, `tests/Feature/V1/SesionPerfilTest.php`
- Modify: `routes/api_v1.php`, `docs/api/openapi.yaml`, `resources/js/services/{http_services,usuario}.js`, `resources/views/vue.blade.php` (login/registro/logout/notificaciones jQuery), `UsuarioController.php` (se vacía de estas acciones), `routes/web.php`, pruebas existentes (`LoginSeguroTest`, `ContrasenasHasheadasTest`, `CsrfTest`, `VerbosSegurosTest`, `ValidacionEntradasTest`, `CredencialesOcultasTest`, …)

**Interfaces:**
- Produces: `POST /api/v1/sesion` (login), `DELETE /api/v1/sesion` (cierra), `GET /api/v1/sesion` (`session-data`+`verificarLogin`), `POST /api/v1/estudiantes` (registro), `GET /api/v1/perfil`, `PUT /api/v1/perfil`, `PUT /api/v1/perfil/password`; servicios con firma `SesionService::iniciar(string $correo, string $clave): array|Problema` (excepción de dominio `CredencialesInvalidas`→`401` con el mensaje genérico de hoy), `PerfilService::actualizar(string $idUsuario, array $datos)`, `::cambiarPassword(string $idUsuario, string $actual, string $nueva)` (clave actual incorrecta → `422` con `campo=password`). Éxito conserva la forma de hoy (`["Bienvenido …", 1, "<rol>"]`).
- Frontend: `http({compat: true})` instala un interceptor de respuesta que, ante `4xx` con `Content-Type` `application/problem+json`, resuelve `{ data: [problem.detail, 0], status }`; en cualquier otro caso rechaza como siempre.

- [ ] **Step 1: Pruebas** `SesionPerfilTest` (contrato de las 7 rutas: éxito con la forma actual; credencial mala → `401 problem+json`; `password` como objeto → `422`; 6.º intento → `429 problem+json` con `Retry-After`; perfil ajeno imposible: el `id` sale siempre de la sesión) y la prueba «ruta vieja → `404`». Expected: FAIL.
- [ ] **Step 2: Implementar** repositorio, servicios y controladores moviendo la lógica de `UsuarioController` (login con `Contrasena`, regeneración de sesión, límite `throttle:login` en la ruta v1, registro forzado a `estudiante`, `HtmlSeguro::texto` en `nombre`).
- [ ] **Step 3: Frontend**: adaptador `compat`, `usuario.js` (login/registro/perfil/password/sesión) y los `$.ajax` de `vue.blade.php` apuntan a `/api/v1` (verbos nuevos; el token CSRF ya viaja). `grep -rn` de cada URL vieja en `resources/` debe quedar vacío.
- [ ] **Step 4: Retirar** las rutas y métodos viejos; portar las pruebas existentes a las rutas v1 (mapa vieja→nueva en el ledger).
- [ ] **Step 5: Suite completa + navegador** (`npm run dev`, base `ped_biblioteca_dev`, abrir como `localhost:8000`): registrarse, iniciar sesión, editar perfil, cambiar contraseña, cerrar sesión; red sin `4xx/5xx` inesperados. Expected: PASS.

### Task 5: Módulo «Biblioteca personal» (favoritos, apuntes, historial, notificaciones, recomendaciones)
**Files:** `app/Services/{Favoritos,Apuntes,Historial,Notificaciones,Recomendaciones}Service.php` (o los que el dominio justifique), repositorios, `Api\V1\*Controller`, `tests/Feature/V1/BibliotecaPersonalTest.php`, `resources/js/services/usuario.js`, `vue.blade.php` (notificaciones), pruebas `RecursosPropiosTest`/`VerbosSegurosTest` portadas, `routes/web.php`, `FavoritosController.php`/partes de `UsuarioController.php`/`MongoController.php` (historial).
**Interfaces:** recursos REST bajo `/api/v1/favoritos`, `/api/v1/apuntes` (incluye `POST /apuntes/pdf`), `/api/v1/historial`, `/api/v1/notificaciones/{id}/leida`, `/api/v1/recomendaciones`; propiedad siempre por `Propiedad`; ids inválidos → `422`.
- [ ] Seguir la plantilla de la Task 3 (pasos: contrato → servicio/repositorio → controlador → pruebas portadas → frontend → retirar viejas → suite + navegador: guardar/quitar favorito, crear/borrar apunte, exportar PDF, borrar historial, marcar notificación). Incluye el defecto previo `eliminar-recomendacion` (sin ruta): decidir con el frontend si se implementa en v1 o se elimina la llamada y el botón, y ledgerarlo.

### Task 6: Módulo «Foros»
**Files:** `app/Services/ForoService.php`, `ForoRepositorio.php`, `Api\V1\ForoController.php`, `tests/Feature/V1/ForosTest.php`, `resources/js/services/foros.js`, `ForosController.php` y las acciones de foro de `UsuarioController` (`crearForo`, `compartirContenido`, `estudiantesCompartir`), pruebas `ForosAutorizacionTest`/`ValidacionEntradasTest`/`HtmlSaneadoTest` portadas.
**Interfaces:** `/api/v1/foros` (listar, crear, `GET/PUT {id}`, `PATCH {id}/estado`), `/api/v1/foros/{id}/comentarios`, `/api/v1/comentarios/{id}/respuestas`; autorización (`exigirProfesor`/`exigirParticipante`) se mueve a `ForoService` con la misma semántica.
- [ ] Plantilla de la Task 3; comprobar en el navegador: docente crea foro y lo comparte, estudiante responde, docente cierra/reabre y borra una respuesta. Corregir aquí los `500` por parámetro ausente del módulo (`compartir-contenido`).

### Task 7: Módulo «Comunidad»
**Files:** `ComunidadService.php`, `PublicacionRepositorio.php`, `Api\V1\ComunidadController.php`, `tests/Feature/V1/ComunidadTest.php`, `resources/js/services/comunidad.js`, `ComunidadController.php`, pruebas `ComunidadAutorizacionTest`/`HtmlSaneadoTest` portadas.
**Interfaces:** `/api/v1/publicaciones` (CRUD + `POST {id}/me-gusta`), `/api/v1/publicaciones/{id}/comentarios` (+ me-gusta, respuestas), `GET /api/v1/comunidad/usuarios`, `GET /api/v1/comunidad/total`; subida con `SubidaSegura` dentro del servicio.
- [ ] Plantilla de la Task 3; navegador: publicar con imagen, comentar, responder, me gusta, editar/borrar lo propio y comprobar que lo ajeno da `403`. Corregir los `500` del módulo (`me-gusta`, `info-post`, comentarios).

### Task 8: Módulo «Catálogo, búsqueda y contenido»
**Files:** `CatalogoService.php`, `ContenidoRepositorio.php`, `Api\V1\{Busqueda,Contenido}Controller.php`, `tests/Feature/V1/CatalogoTest.php`, `resources/js/services/{busqueda,admin,mentefactos}.js`, `MongoController.php`, partes de `AdminController.php` (contenido, `corregir-texto`) y de `DiccionarioController.php` (`buscar-palabra-diccionario`, `corregir-cadena`), pruebas `BusquedaEntradaTest`/`SubidasSegurasTest` portadas.
**Interfaces:** públicas `GET /api/v1/busqueda`, `/busqueda/total`, `/mentefactos`; docente/administrador `GET/POST/PUT/DELETE /api/v1/contenido`, `POST /api/v1/contenido/corregir`; reglas A6/A7 de la Fase 1 intactas (regex literal, paginación en BD, subidas por MIME).
- [ ] Plantilla de la Task 3; navegador: buscar (contenido, imágenes, videos, mentefactos), paginar, ver un contenido, crear/editar/borrar contenido con archivo. Corregir los `500` por parámetro ausente (`guardar-contenido`, `editar-contenido`, `buscar-palabra-diccionario`).

### Task 9: Módulo «Administración»
**Files:** `AdministracionService.php`, `ColegioRepositorio.php`, `Api\V1\{Usuarios,Colegio,Dashboard}Controller.php`, `tests/Feature/V1/AdministracionTest.php`, `resources/js/services/admin.js`, `AdminController.php`, pruebas `CredencialesOcultasTest`/`EscaladaPrivilegiosTest` portadas.
**Interfaces:** administrador: `/api/v1/docentes`, `/api/v1/estudiantes` (listar, crear, `PUT {id}`), `GET/PUT /api/v1/colegio` (lectura pública de `info-colegio` se conserva), `GET /api/v1/dashboard`, `GET /api/v1/estadisticas`; contraseñas con `Contrasena`, `HtmlSeguro::texto`.
- [ ] Plantilla de la Task 3; navegador como administrador: alta/edición de docente y estudiante, información del colegio, dashboard. Corregir el `500` de `editar-info-colegio`. Aquí `AdminController` debe quedar solo con lo diferido (mantenimiento).

### Task 10: Cierre de la fase

**Files:** `routes/web.php` (solo SPA, comodín y mantenimiento diferido), `docs/api/openapi.yaml`, `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`, `README.md`.

- [ ] **Step 1: Guardias finales** — `ContratoApiTest` verde con todas las rutas; `test_no_quedan_rutas_api_sin_version` (toda ruta `api/*` no versionada pertenece a la lista explícita de mantenimiento diferido); suite completa (`php artisan test`) y `IdentificadoresInvalidosTest` apuntando a `/api/v1` sin exclusiones.
- [ ] **Step 2: Comprobación de extremo a extremo** en el navegador con los tres perfiles de `ped_biblioteca_dev`, recorriendo la navegación principal sin `4xx/5xx` inesperados en la red; `npm run dev` final.
- [ ] **Step 3: Documentar** en `REGISTRO_CAMBIOS.md` (cerrados: estructura Laravel 12, errores RFC 9457, capa de servicios, contrato OpenAPI, rutas y nombres ordenados, `500` por parámetro ausente; abiertos: adaptador `compat` hasta la Fase 6, rutas de mantenimiento diferidas, índices/N+1 en la Fase 7) y en `README.md` (estructura de carpetas, cómo añadir un módulo, dónde está el contrato).
- [ ] **Step 4: Commit de fase** (sin push): `feat(api): Fase 5 de API v1 y servicios`; después, plan de la Fase 6.

---

## Self-review (hecha)
- **Cobertura del diseño (Fase 5):** `/api/v1` + RFC 9457 → T2/T4–T9; OpenAPI → T3 (guardia de contrato) y T10; servicios/repositorio por dominio → T3–T9; estructura Laravel 12 → T1; rutas ordenadas y sin nombres duplicados → T3 (guardia b) y T10; módulo a módulo con convivencia y retirada de las viejas → plantilla T3 y T4–T9. Criterios: «controladores delgados» (≤ 15 líneas por acción en el paso 3 de la plantilla; `AdminController`/`UsuarioController` se vacían), «contrato documentado» (guardia a), «frontend apunta a `/api/v1`» (paso de frontend + `grep`).
- **Consistencia:** `Problema` (T2) lo usan `ExigirRol`, `Entrada` y `Propiedad` y todos los módulos; `Repositorio`/`Conexion` (T3) los extienden los repositorios de T4–T9; el adaptador `compat` se define en T4 y lo reutilizan T5–T9; mapa vieja→nueva de rutas se mantiene en el ledger.
- **Dependencias:** T1 → T2 → T3 → T4 (piloto, fija la plantilla) → T5…T9 (independientes entre sí; secuenciales para no pisarse archivos como `routes/web.php`, `vue.blade.php`) → T10.
- **Riesgos:** (1) estructura Laravel 12 cambia el orden de middleware → la suite completa y la guardia de la T1; (2) migrar un módulo deja una pantalla llamando una ruta retirada → `grep` + recorrido en navegador por módulo; (3) frontend sin componentes tocados pero con respuestas de error nuevas → adaptador `compat` acotado a `4xx problem+json`; (4) fase muy larga → cada módulo cierra con la suite verde y puede detenerse ahí sin dejar la app rota (convivencia).
