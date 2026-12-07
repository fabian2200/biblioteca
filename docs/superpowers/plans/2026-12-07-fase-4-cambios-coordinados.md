# Fase 4 — Cambios coordinados (CSRF, verbos y configuración) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans (ejecución nativa elegida por el responsable) para implementar este plan tarea a tarea. Los pasos usan casillas (`- [ ]`).

**Goal:** Que toda petición que modifica datos exija el token CSRF (sin excepciones), que ninguna acción destructiva viaje por `GET`, y que el host de la API y de los servicios externos se configure por `.env` en vez de estar escrito en el código.

**Architecture:** Backend y frontend cambian a la vez. Back: `$except` de `VerifyCsrfToken` queda vacío; las 10 rutas `GET` que borran o cambian estado (más `cerrar-sesion`) pasan a `POST` conservando nombres de parámetros. Front (`resources/js/services`): esas llamadas pasan a `http().post(...)`; axios ya envía `X-XSRF-TOKEN` desde la cookie `XSRF-TOKEN` cuando la petición es del mismo origen, así que el cambio clave es que `baseURL` deje de ser un host fijo (`MIX_API_URL`, vacío = mismo origen). CORS se restringe por `.env`.

**Tech Stack:** Laravel 12 (`VerifyCsrfToken`, `config/cors.php`), PHPUnit 11, axios + Laravel Mix 6 (`npm run dev/prod`), arnés `MongoPrueba`/`UsaMongoDePrueba`.

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` (§5, Fase 4: B1 + B5 + CORS).

## Global Constraints
- Un commit al cerrar la fase, hecho por mí cuando todo esté confirmado (autorización del responsable del 2026-12-07); `public/js/app.js` entra en el commit **solo** si el responsable aprueba la reconstrucción (ver Task 3).
- Los nombres y la forma de los parámetros y de las respuestas de éxito se conservan; solo cambia el verbo (`GET` → `POST`) de las acciones listadas. Los fallos de negocio `200 [mensaje, 0]` siguen igual.
- Las pruebas de CSRF deben ejecutarse con la verificación real activa (PHPUnit la desactiva por defecto): dentro de la prueba, `$this->app['env'] = 'local'` hace que `VerifyCsrfToken` deje de saltarse; el resto de la suite sigue como está.
- Pruebas solo contra `ped_biblioteca_test`; la comprobación manual usa una base propia (`ped_biblioteca_dev`), nunca la real.
- Mensajes en español. Rama `mejoramiento/v2`, sin push.

## Review Focus
- Un `POST` a una ruta antes exenta (`/api/login`, `/api/registrar`, `/api/crear-foro`, …) sin token → `419`; con `X-CSRF-TOKEN`/`X-XSRF-TOKEN` válido → pasa. Login y registro son los más sensibles: un fallo aquí bloquea toda la app.
- Una ruta destructiva antigua llamada por `GET` → `405`, no ejecuta el borrado (un `<img src=".../api/eliminar-post?id=…">` en una página ajena ya no borra nada).
- `cerrar-sesion` por `GET` ya no cierra la sesión; por `POST` con token sí.
- Cambiar el host: `MIX_API_URL` vacío → la SPA llama a rutas relativas y funciona abierta como `localhost:8000` o `127.0.0.1:8000` (hoy el `baseURL` fijo a `127.0.0.1` hace que `localhost` sea otro origen y rompería CSRF).
- Sesión caducada → `419` en un `POST`: la SPA debe poder recuperarse recargando (no queda en blanco).

---

### Task 1: CSRF sin excepciones (B1, backend)

**Files:**
- Modify: `app/Http/Middleware/VerifyCsrfToken.php` (`$except = []`)
- Create: `tests/Feature/CsrfTest.php`

**Interfaces:**
- Produces: toda ruta `POST` de `/api` exige token; el token viaja en la cabecera `X-CSRF-TOKEN` o `X-XSRF-TOKEN` (cookie `XSRF-TOKEN` que Laravel ya emite).

- [ ] **Step 1: Escribir las pruebas** en `CsrfTest` (cada una con `$this->app['env'] = 'local'` al inicio, `UsaMongoDePrueba`):
  - `test_post_sin_token_da_419` para las 22 rutas hoy exentas (`DataProvider` con la lista de `VerifyCsrfToken::$except` leída del propio middleware, más `/api/login`): sin token → `419`.
  - `test_login_con_token_valido_entra`: `withSession(['_token' => 't'])->postJson('/api/login', [...], ['X-CSRF-TOKEN' => 't'])` con credenciales sembradas → `200` y `[..., 1, 'estudiante']`.
  - `test_registrar_con_token_valido_funciona` (mismo patrón).
  - `test_el_listado_de_excepciones_esta_vacio`: `(new VerifyCsrfToken(app(), app('encrypter')))` sin rutas exentas (propiedad `except` reflejada = `[]`).
- [ ] **Step 2: Ver que falla** — `php artisan test --filter=CsrfTest`. Expected: FAIL (las rutas exentas responden `200/401/403`, no `419`).
- [ ] **Step 3: Vaciar `$except`** en `VerifyCsrfToken` (conservar la clase y el comentario).
- [ ] **Step 4: Suite completa.** Las pruebas existentes no deben cambiar (CSRF sigue desactivado en tests). Expected: todas verdes.

### Task 2: Acciones destructivas por `POST` (B1, backend)

**Files:**
- Modify: `routes/web.php` (11 rutas), pruebas existentes que las llaman por `GET`
- Modify: `tests/Feature/RutasProtegidasTest.php` (guardia nueva)
- Create: `tests/Feature/VerbosSegurosTest.php`

**Interfaces:**
- Produces: `POST` en lugar de `GET` para `eliminar-historial`, `cambiarestadoNotificacion`, `eliminar-apunte`, `eliminar-favorito`, `eliminar-respuesta`, `eliminar-respuesta-foro`, `eliminar-comentario-post`, `eliminar-post`, `eliminar-respuesta-comentario`, `cambiar-estado`, `cerrar-sesion`. Parámetros siguen en query o cuerpo (los controladores usan `$request->input`, que lee ambos); mismos nombres y mismo grupo de middleware.

- [ ] **Step 1: Escribir las pruebas** en `VerbosSegurosTest`:
  - `test_las_acciones_destructivas_ya_no_aceptan_get` (`DataProvider` con las 11 rutas): como administrador, `getJson(ruta)` → `405` y el dato no cambia (para `eliminar-post`/`eliminar-favorito`/`eliminar-apunte` sembrar el recurso y comprobar que sigue existiendo).
  - `test_post_ejecuta_la_accion`: `eliminar-post`, `eliminar-favorito`, `eliminar-apunte` por `POST` con los mismos parámetros → borran (reutilizar la siembra de `ComunidadAutorizacionTest`/`RecursosPropiosTest`).
  - `test_cerrar_sesion_solo_por_post`: `GET` → `405` y la sesión sigue; `POST` → `200` y `Session::get('logueado')` vacío.
  - Guardia general `test_ninguna_ruta_get_modifica_datos`: ninguna ruta `GET` de `/api` cuyo URI contenga `eliminar`, `borrar`, `cambiar`, `cerrar`, `guardar`, `editar`, `registro`, `insertar`, `migrar` (excepto `cambiar-password` si fuese `POST`, que ya lo es).
- [ ] **Step 2: Ver que falla** — `php artisan test --filter=VerbosSeguros`. Expected: FAIL (las rutas siguen aceptando `GET`).
- [ ] **Step 3: Cambiar `Route::get` → `Route::post`** en esas 11 rutas de `routes/web.php`, sin tocar nombres ni grupos.
- [ ] **Step 4: Actualizar las pruebas existentes** que llaman esas rutas por `GET` (`grep -rn "eliminar-\|cambiar-estado\|cambiarestadoNotificacion\|cerrar-sesion" tests/`): pasan a `postJson(ruta, parametros)`. La guardia de `RutasProtegidasTest` indexa por verbo+URI: ajustar sus listas.
- [ ] **Step 5: Suite completa.** Expected: todas verdes. Anotar en el ledger que `eliminar-recomendacion` (llamada desde `usuario.js:89`) no tiene ruta en el backend: llamada muerta, se corrige en la Task 3.

### Task 3: Frontend y configuración por `.env` (B1 front + B5)

**Files:**
- Modify: `resources/js/services/{usuario,foros,comunidad}.js` (10 llamadas + cerrar sesión), `resources/js/services/http_services.js`, `resources/js/services/ia.js`, `.env.example`, `README.md`
- Rebuild (decisión del responsable): `public/js/app.js` y `public/mix-manifest.json`

**Interfaces:**
- Consumes: Task 2 (verbos `POST`).
- Produces: `http()` con `baseURL: process.env.MIX_API_URL || ''`; `ia.js` con `process.env.MIX_IA_URL || 'http://localhost:11434'`; llamadas destructivas con `http().post(ruta, null, { params: {...} })` (misma query que antes).

- [ ] **Step 1: Inventario** — `grep -rn "http()\.get(.*\(eliminar\|cambiar\|cerrar\)" resources/js` y confirmar que la lista coincide con las 11 rutas de la Task 2; buscar también llamadas fuera de `services/` (componentes que usen `axios` directo) y hosts escritos a mano (`grep -rn "http://\|https://" resources/js --include=*.js --include=*.vue`, excluyendo enlaces externos de contenido).
- [ ] **Step 2: Cambiar las llamadas** a `POST` (forma indicada arriba) y quitar la llamada muerta `eliminar-recomendacion` si ningún componente depende de su resultado (si lo hace, dejarla y anotarlo).
- [ ] **Step 3: `baseURL` por entorno** en `http_services.js` y `ia.js`; añadir `MIX_API_URL=` y `MIX_IA_URL=http://localhost:11434` a `.env.example` con una línea de explicación; documentar en `README.md` (sección Configuración).
- [ ] **Step 4: Reconstruir el bundle** — solo si el responsable lo aprobó al aprobar este plan: `npm run dev` (el modo que usan los commits previos del repo; comprobar con `git log -p --stat -- public/js/app.js | head`). Sin reconstrucción, el commit de la fase **no** puede incluir el backend de la Task 2 sin dejar la app rota; en ese caso detenerse y preguntar.
- [ ] **Step 5: Comprobación real en el navegador integrado** con la base `ped_biblioteca_dev` (`MONGO_DATABASE=ped_biblioteca_dev php -S 127.0.0.1:8000 -t public vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`): abrir como `127.0.0.1:8000` **y** como `localhost:8000`; iniciar sesión, registrar un estudiante, guardar y quitar un favorito, publicar y borrar un comentario, cerrar sesión. Expected: ninguna petición `419/405` en la pestaña de red.

### Task 4: CORS restringido (B5)

**Files:**
- Modify: `config/cors.php`, `.env.example`
- Create: `tests/Feature/CorsTest.php`

- [ ] **Step 1: Escribir la prueba** `test_cors_solo_permite_los_origenes_configurados`: con `config(['cors.allowed_origins' => ['http://127.0.0.1:8000']])`, una petición `OPTIONS /api/login` con `Origin: http://evil.test` no devuelve `Access-Control-Allow-Origin`, y con `Origin: http://127.0.0.1:8000` sí. Expected primero: FAIL (hoy `*`).
- [ ] **Step 2: Implementar** `allowed_origins` desde `env('CORS_ALLOWED_ORIGINS')` (lista separada por comas, por defecto `APP_URL`); `.env.example` documenta `CORS_ALLOWED_ORIGINS`.
- [ ] **Step 3: Suite completa.** Expected: verde.

### Task 5: Cierre de la fase

**Files:** Modify: `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`, `README.md`.

- [ ] **Step 1: Suite completa** — `php artisan test`. Expected: todas verdes (Fases 0–4).
- [ ] **Step 2: Documentar** en `REGISTRO_CAMBIOS.md`: cerrados (B1 CSRF sin excepciones, borrados por `GET`, `baseURL` fija, CORS `*`, `cerrar-sesion` por `GET`) y abiertos (sesión caducada → `419` sin recuperación elegante, Fase 6; rutas de mantenimiento obsoletas; decisiones pendientes de fases previas). README: cómo reconstruir el frontend (`npm run dev`) y las variables `MIX_*`.
- [ ] **Step 3: Commit de fase** (sin push) con el mensaje `feat(seguridad): Fase 4 de cambios coordinados`, incluyendo `public/js/app.js` solo si fue reconstruido con aprobación; después seguir con el plan de la Fase 5.

---

## Self-review (hecha)
- **Cobertura del diseño (Fase 4):** B1 CSRF + quitar excepciones → T1; borrados GET → POST en back y front a la vez → T2 y T3; B5 `.env`/`MIX_*` → T3; CORS → T4. Criterios: «sin excepciones CSRF» (T1), «acciones destructivas solo POST/DELETE» (T2), «cambiar de host solo por `.env`» (T3 Step 5).
- **Consistencia:** lista de 11 rutas idéntica en T2 y T3; `MIX_API_URL`/`MIX_IA_URL` definidas en T3 y documentadas en T5.
- **Dependencias:** T1 y T4 independientes; T2 antes de T3; T5 al final.
- **Riesgos:** (1) frontend sin reconstruir → app rota tras T2 (mitigado: T3 Step 4 obliga a decidir antes del commit); (2) `127.0.0.1` vs `localhost` y CSRF → `baseURL` relativo; (3) `DELETE` verbal descartado: `POST` basta y evita CORS preflight extra.
