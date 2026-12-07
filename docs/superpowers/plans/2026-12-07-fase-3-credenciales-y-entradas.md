# Fase 3 — Credenciales y entradas Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans (ejecución nativa elegida por el responsable) para implementar este plan tarea a tarea. Los pasos usan casillas (`- [ ]`).

**Goal:** Que ninguna contraseña nueva se guarde en claro, que el inicio de sesión no se pueda eludir ni forzar, que toda entrada inválida termine en un `422` uniforme (nunca en `500`) y que el HTML que escriben los usuarios no pueda ejecutar código.

**Architecture:** Un servicio `Contrasena` (hash `bcrypt` de Laravel) con verificación que acepta el texto antiguo y lo convierte a hash al iniciar sesión (migración gradual, sin forzar cambios a nadie). El login sale de `UsuarioController` hacia reglas propias: entrada tipada, límite de intentos (`RateLimiter`) y regeneración de sesión. Una base `SolicitudApi` (`FormRequest`) unifica los errores `422 {"mensaje","campo","errores"}` en los endpoints críticos. Un servicio `HtmlSeguro` (HTMLPurifier, ya instalado) sanea en el servidor todo texto de usuario que el frontend pinta con `v-html`.

**Tech Stack:** Laravel 12, PHPUnit 11, `Illuminate\Support\Facades\Hash`/`RateLimiter`, `ezyang/htmlpurifier ^4.16` (ya en `composer.json`), MongoDB (`ped_biblioteca_test`), arnés `MongoPrueba`/`UsaMongoDePrueba` (`MongoPrueba::sesion()` desde la Fase 2).

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` (§5, Fase 3: A4 + B2 + B3 + SEG-12).

## Global Constraints
- Sin commits por tarea: se pide el OK del responsable al final de la fase (un commit de fase).
- La interfaz debe seguir funcionando **sin cambios** (no tocar `public/js/app.js` ni Vue): rutas, verbos y forma de las respuestas de éxito se conservan. Los fallos de negocio que hoy responden `200 [mensaje, 0]` (credencial incorrecta, correo repetido) **siguen igual**; solo la entrada malformada pasa a `422` y el exceso de intentos a `429`.
- Nadie queda sin acceso: las contraseñas antiguas en claro siguen sirviendo para entrar hasta que se conviertan (al iniciar sesión o con el comando opt-in de la Task 3).
- Pruebas solo contra `ped_biblioteca_test`; el comando masivo de contraseñas **no se ejecuta contra la base real** dentro de esta fase (lo decide el responsable, con respaldo).
- Mensajes de usuario en español. Una cuenta inexistente y una contraseña incorrecta responden igual (sin enumerar usuarios).

## Review Focus
- `{"correo":"admin@x","password":{"$ne":""}}` o `password[$ne]=` en el login: hoy entra sin clave (inyección NoSQL); debe dar `422`.
- Contraseña antigua en claro que empieza por `$2y$` o con caracteres raros/Unicode: se compara como texto salvo que cumpla el formato exacto de bcrypt.
- Usuario sin campo `password` (o vacío) y contraseña vacía en el login: nunca entra.
- Límite de intentos: variar mayúsculas del correo o la IP no debe permitir esquivarlo; un acierto legítimo no debe quedar bloqueado por intentos de otros correos.
- `<img src=x onerror=…>`, `<script>`, `javascript:` en `nombre`, respuestas de foro, descripción de foro, publicaciones y comentarios.
- Parámetros de otro tipo (`password[]=x`, `correo[$gt]=`) en cualquier formulario crítico → `422`, no `500`.

---

### Task 1: Servicio `Contrasena`

**Files:**
- Create: `app/Support/Contrasena.php`, `tests/Unit/ContrasenaTest.php`

**Interfaces:**
- Produces: `Contrasena::hacer(string $clave): string` (bcrypt vía `Hash::make`); `Contrasena::esHash(mixed $valor): bool` (solo `^\$2y\$\d{2}\$.{53}$`); `Contrasena::verificar(string $clave, mixed $guardada): bool` (si `esHash` → `Hash::check`; si es texto → `hash_equals`; cualquier otra cosa o `''` → `false`); `Contrasena::necesitaActualizar(mixed $guardada): bool` (`true` si no es hash o `Hash::needsRehash`).

- [ ] **Step 1: Escribir las pruebas que fallan** (`ContrasenaTest`): `hacer` produce un hash distinto en cada llamada y `esHash` lo reconoce; `verificar` acierta/falla con hash y con texto antiguo; `verificar('', '')`, `verificar('x', null)`, `verificar('x', ['a'])` → `false`; una clave antigua `'$2y$no-es-un-hash'` se compara como texto (`verificar('$2y$no-es-un-hash', '$2y$no-es-un-hash')` → `true`); `necesitaActualizar` es `true` para texto y `false` para un hash vigente.
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter=ContrasenaTest`. Expected: FAIL (clase inexistente).
- [ ] **Step 3: Implementar** `Contrasena` con las firmas de arriba.
- [ ] **Step 4: Ver que pasan** — mismo comando. Expected: PASS.

---

### Task 2: Inicio de sesión seguro (A4, SEG-12)

**Files:**
- Modify: `app/Http/Controllers/UsuarioController.php` (`loginUsuario` ≈33-92), `app/Providers/RouteServiceProvider.php` (limitador `login`), `routes/web.php` (`login` con `->middleware('throttle:login')`)
- Test: `tests/Feature/LoginSeguroTest.php` (usa `UsaMongoDePrueba`; los usuarios sembrados tienen contraseña en claro)

**Interfaces:**
- Consumes: `Contrasena` (Task 1), `Entrada::rechazar` (Fase 1).
- Produces: `POST /api/login` con la misma respuesta de éxito `["Bienvenido …", 1, <tipo>]` y de fallo `["Usuario y/o contraseña incorrecta", 0]`; localiza al usuario **solo por `correo`** (string) y verifica con `Contrasena::verificar`; si la contraseña guardada era texto la reemplaza por su hash (`Contrasena::hacer`) tras un acierto; regenera el id de sesión (`Session::regenerate()` tras `flush`) al iniciar; limitador `login` = 5 intentos por minuto por `strtolower(correo)|ip`, respuesta `429 {"mensaje":"Demasiados intentos. Espera un minuto."}` con `Retry-After`.

- [ ] **Step 1: Escribir las pruebas que fallan** (`LoginSeguroTest`, `RateLimiter::clear` en `setUp`):
  - `test_inyeccion_en_password_da_422_y_no_entra`: `postJson('/api/login', ['correo' => 'docente@prueba.test', 'password' => ['$ne' => '']])` → `422`, `campo = password`, y `session('logueado')` es `null`; igual con `correo = ['$ne' => '']`.
  - `test_login_correcto_con_clave_antigua_la_convierte_a_hash`: tras entrar, el documento en Mongo tiene `password` que `Contrasena::esHash` y `Contrasena::verificar('Clave-Docente-1', …)`; un segundo login con la misma clave funciona.
  - `test_login_con_clave_ya_hasheada`: sembrar el usuario con `Contrasena::hacer(...)` → entra y el hash no cambia.
  - `test_clave_incorrecta_y_cuenta_inexistente_responden_igual`: ambas `200 ["Usuario y/o contraseña incorrecta", 0]`.
  - `test_clave_vacia_nunca_entra`: usuario sin campo `password` y `password = ''` → fallo normal, no sesión.
  - `test_docente_inactivo_conserva_su_mensaje` (caracterización del flujo `estado != Activo`).
  - `test_sesion_se_regenera_al_entrar`: el id de sesión cambia tras el login correcto.
  - `test_limite_de_intentos`: 5 fallos con el mismo correo → el sexto `429`; con el correo en mayúsculas también `429`; otro correo distinto sigue respondiendo `200`.
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter=LoginSeguroTest`. Expected: FAIL (hoy entra con `{"$ne":""}`).
- [ ] **Step 3: Implementar** — leer `correo` y `password` como texto (si no son `string` → `Entrada::rechazar`), `findOne(['correo' => $correo])`, verificar, actualizar a hash, regenerar sesión, conservar las ramas por perfil/estado existentes. Registrar el limitador en `RouteServiceProvider::configureRateLimiting`.
- [ ] **Step 4: Ver que pasan** — mismo comando y suite completa. Expected: PASS.

---

### Task 3: Toda escritura de contraseña guarda hash (A4)

**Files:**
- Modify: `app/Http/Controllers/UsuarioController.php` (`registroUsuarioEstudiante`, `editarEstudiante`, `cambiarPassword`), `app/Http/Controllers/AdminController.php` (`RegistroDocente`, `editarDocente`, `registroEstudiante`, `editarEstudiante`)
- Create: `app/Console/Commands/UsuariosHashearPasswords.php`, `tests/Feature/ContrasenasHasheadasTest.php`, `tests/Feature/UsuariosHashearPasswordsTest.php`

**Interfaces:**
- Consumes: `Contrasena::{hacer, verificar, esHash}`.
- Produces: ninguna escritura deja `password` en claro; `cambiarPassword` verifica `password_old` con `Contrasena::verificar` contra el documento del usuario de la sesión (ya no busca por `password` en la consulta); comando `php artisan usuarios:hashear-passwords {--confirmo-respaldo}` que convierte **solo** las contraseñas en claro, informa cuántas convirtió y se niega a ejecutarse sin `--confirmo-respaldo` y sobre una base que no sea de prueba salvo `--forzar` (mismo criterio que `mongo:restaurar`).

- [ ] **Step 1: Escribir las pruebas que fallan** (`ContrasenasHasheadasTest`): registro público, registro de docente y de estudiante por el administrador → el documento guardado tiene `password` hasheado y el usuario puede iniciar sesión con la clave original; edición con clave nueva (propia y de administrador) → hash; edición sin clave conserva la guardada (ya cubierto en Fase 1: se mantiene verde); `cambiar-password` con clave anterior correcta → hash nuevo y el login con la nueva funciona; con anterior incorrecta → `200 [..., 0]` sin cambios; funciona también si la guardada estaba en claro (migración).
  `UsuariosHashearPasswordsTest`: sin `--confirmo-respaldo` → falla sin tocar nada; con él convierte solo las claves en claro y deja intactos los hashes y los usuarios sin `password`; idempotente (segunda ejecución convierte 0).
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter="ContrasenasHasheadasTest|UsuariosHashearPasswordsTest"`. Expected: FAIL.
- [ ] **Step 3: Implementar** las 7 escrituras con `Contrasena::hacer` y el comando (usa `config('mongo.uri')` como `mongo:restaurar`).
- [ ] **Step 4: Ver que pasan** — mismo comando y suite completa. Expected: PASS.

---

### Task 4: `SolicitudApi` y validación en los endpoints críticos (B2)

**Files:**
- Create: `app/Http/Requests/SolicitudApi.php`, `app/Http/Requests/{Login,RegistroEstudiante,CambiarPassword,EditarPerfil,UsuarioAdmin,Publicacion,CrearForo,Respuesta}Request.php`, `tests/Feature/ValidacionEntradasTest.php`
- Modify: los controladores que reciben esas peticiones (tipar el parámetro en lugar de `Request`).

**Interfaces:**
- Produces: `SolicitudApi` (abstracta, `authorize()` → `true`; `failedValidation` lanza `HttpResponseException` `422 {"mensaje": <primer error>, "campo": <primer campo>, "errores": {campo: [mensajes]}}`; mensajes en español). Reglas **permisivas** (solo tipo y longitud, para no romper formularios existentes): todos los campos de texto `string|max:255` (`detalle`, `comentarioTexto`, `respuesta`, `descripcion` hasta 5000); `correo` `email|max:255`; `login`: `correo` y `password` `required|string`; `registrar`/`registro-*`: `nombre`, `correo`, `password` `required` (en `editar-*` la contraseña es `nullable`); `cambiar-password`: `password_old`, `password_new` `required|string|min:6|max:255`; `guardar-publicacion`: `detalle` `required|string|max:5000`, `imagen` `nullable|file`; `crear-foro`: `titulo` `required|string|max:255`, `descripcion` `required|string|max:5000`, `ids` `required|array`; `guardar-respuesta`: `id_foro` `required|string`, `respuesta` `required|string|max:5000`.
- Mapa de requests a rutas: `Login` → `login`; `RegistroEstudiante` → `registrar`; `CambiarPassword` → `cambiar-password`; `EditarPerfil` → `editar-usuario-estudiante`; `UsuarioAdmin` → `registro-docente`, `registro-estudiante`, `editar-docente`, `editar-estudiante`; `Publicacion` → `guardar-publicacion`, `editar-publicacion`; `CrearForo` → `crear-foro`; `Respuesta` → `guardar-respuesta`, `guardar-respuesta-comentario`.

- [ ] **Step 1: Leer los formularios (solo lectura)** — para cada ruta anterior, abrir el componente Vue que la llama y anotar en el ledger qué campos envía y si valida antes de enviar; relajar la regla correspondiente si un caso legítimo (p. ej. descripción vacía) se rechazaría.
- [ ] **Step 2: Escribir las pruebas que fallan** (`ValidacionEntradasTest`): para cada ruta, un cuerpo con un campo como arreglo (`nombre[]=x`, `correo[$gt]=`) o con longitud excesiva → `422` con la forma `{mensaje, campo, errores}` y sin cambios en Mongo; correo mal formado → `422 campo=correo`; el cuerpo legítimo de cada ruta sigue dando su respuesta de éxito (caracterización con los datos de las pruebas existentes).
- [ ] **Step 3: Ver que fallan** — `php artisan test --filter=ValidacionEntradasTest`. Expected: FAIL.
- [ ] **Step 4: Implementar** `SolicitudApi` y los requests; las reglas viven en cada request; los controladores usan `$request->validated()`/`input()` como hasta ahora.
- [ ] **Step 5: Ver que pasan** — mismo comando y suite completa (las pruebas de fases anteriores no deben necesitar cambios, salvo cuerpos de prueba incompletos que se completan). Expected: PASS.

---

### Task 5: Saneamiento de HTML en el servidor (B3)

**Files:**
- Create: `app/Support/HtmlSeguro.php`, `app/Console/Commands/ContenidoSanear.php`, `tests/Unit/HtmlSeguroTest.php`, `tests/Feature/HtmlSaneadoTest.php`, `tests/Feature/ContenidoSanearTest.php`
- Modify: `ForosController` (`crearForo` en `UsuarioController`, `guardarRespuesta`, `guardarRespuestaComentario`, `editarRespuestaForo`, `editarInfoForo` → `descripcion`), `UsuarioController` (`registroUsuarioEstudiante`, `editarEstudiante`: `nombre`), `AdminController` (`nombre` de docente/estudiante), `ComunidadController` (`detalle`, `comentarioTexto`)

**Interfaces:**
- Produces: `HtmlSeguro::texto(string $s): string` (quita **todo** el HTML y normaliza espacios; para `nombre`, `titulo`, `detalle`, `comentarioTexto`); `HtmlSeguro::enriquecido(string $s): string` (HTMLPurifier con lista permitida `p,br,b,strong,i,em,u,ul,ol,li,a[href],blockquote,h1,h2,h3,span`, esquemas `http,https,mailto`, `target` forzado a `_blank` con `rel=noopener`; para la descripción del foro y las respuestas de foro, que el frontend pinta con `v-html`); comando `php artisan contenido:sanear {--aplicar} {--confirmo-respaldo}` que **por defecto solo informa** cuántos documentos contendrían HTML peligroso (`usuarios.nombre`, `foros.descripcion`, `foros.comentarios.respuesta`, `respuestas_comentarios.respuesta`, `publicaciones.detalle/comentarios`) y con `--aplicar --confirmo-respaldo` los reescribe; igual que los demás comandos, solo en bases de prueba salvo `--forzar`.

- [ ] **Step 1: Escribir las pruebas que fallan**: `HtmlSeguroTest` — `texto('<b>Ana</b><script>alert(1)</script>')` → `Ana`; `enriquecido('<img src=x onerror=alert(1)>')` → sin `onerror` ni `<img`; `<a href="javascript:alert(1)">x</a>` → sin `javascript:`; `<p>hola <b>mundo</b></p>` se conserva; `<a href="https://x.test">` conserva `href` y añade `rel`. `HtmlSaneadoTest` — registro con `nombre = '<img src=x onerror=alert(1)>Ana'` → Mongo guarda `Ana`; respuesta de foro con `<script>` → guardada sin `<script>`; descripción de foro con HTML válido (`<p><b>x</b></p>`) se conserva; `ContenidoSanearTest` — sin `--aplicar` informa N y no cambia nada; con `--aplicar` sin `--confirmo-respaldo` se niega; con ambos limpia y una segunda ejecución informa 0.
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter="HtmlSeguroTest|HtmlSaneadoTest|ContenidoSanearTest"`. Expected: FAIL.
- [ ] **Step 3: Implementar** `HtmlSeguro` (cache de configuración de HTMLPurifier en `storage/app/purifier`, creado si falta), aplicarlo en cada punto de escritura de la lista y el comando.
- [ ] **Step 4: Ver que pasan** — mismo comando y suite completa. Expected: PASS.

---

### Task 6: Identificadores inválidos nunca dan 500 (B2)

**Files:**
- Modify: los controladores que construyen `new \MongoDB\BSON\ObjectID(<entrada>)` sin validar (inventario: `grep -n "ObjectID(\$" app/Http/Controllers/*.php`, descartando los que usan el id de sesión)
- Create: `tests/Feature/IdentificadoresInvalidosTest.php`

**Interfaces:** Consumes: `Propiedad::oid($valor, $campo)` (Fase 2) → `422`. Produces: ninguna ruta de `/api` responde `500` cuando un parámetro de identificador llega mal formado.

- [ ] **Step 1: Escribir la prueba «guardia»** `test_ids_mal_formados_no_dan_500`: sembrar usuarios, iniciar sesión como **administrador** y, para cada ruta de `/api` salvo las públicas de búsqueda, `login`, `registrar`, `cerrar-sesion` y las de mantenimiento, enviar (query o JSON según el verbo) todos los parámetros de id conocidos con el valor `zzz`: `id, id_foro, id_publicacion, id_comentario, id_foro_editar, id_contenido, id_usuario, idPost, idPublicacion, idComentario, id_respuesta, oid`. Assert: el estado no es `500`. Falla listando `VERBO ruta → 500` por cada ruta que aún falle.
- [ ] **Step 2: Ver que falla** — `php artisan test --filter=IdentificadoresInvalidosTest`. Expected: FAIL con la lista de rutas pendientes.
- [ ] **Step 3: Clasificar** cada fallo en el ledger: (a) por id mal formado → corregir con `Propiedad::oid` (devuelve `422`); (b) por otro motivo (parámetro obligatorio ausente, documento inexistente) → se corrige si es de una línea (respuesta `404`/`422`), si no se anota como «diferido a la Fase 5 (servicios)» y se excluye explícitamente en la prueba con un comentario y el motivo.
- [ ] **Step 4: Implementar** las correcciones de (a) y las de (b) triviales.
- [ ] **Step 5: Ver que pasa** — mismo comando y suite completa. Expected: PASS.

---

### Task 7: Cierre de la fase

**Files:** Modify: `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`, `README.md` (sección «Contraseñas y comandos de datos»).

- [ ] **Step 1: Suite completa** — `php artisan test`. Expected: todas verdes (Fases 0–3).
- [ ] **Step 2: Comprobación manual a escala real** sobre una copia restaurada de la base (nunca la real; usuarios de prueba propios): iniciar sesión por HTTP (con CSRF) como estudiante, docente y administrador y confirmar que la contraseña en claro de una cuenta antigua pasa a hash tras entrar; `{"password":{"$ne":""}}` → `422`; seis intentos fallidos → `429`; registrar `<img onerror>` como nombre → guardado sin etiqueta; recorrer la navegación principal sin errores nuevos. Eliminar la copia.
- [ ] **Step 3: Documentar** en `REGISTRO_CAMBIOS.md`: hallazgos cerrados (inyección NoSQL en el login, contraseñas en claro para altas y cambios nuevos, falta de límite de intentos, fijación de sesión, XSS almacenado por `nombre`/foros, errores `500` por ids inválidos) y abiertos: las contraseñas antiguas de usuarios que no vuelvan a entrar siguen en claro hasta ejecutar `usuarios:hashear-passwords` (decisión y respaldo del responsable); `contenido:sanear --aplicar` sobre los datos reales (idem); DOMPurify en el cliente (Fase 6); CSRF y verbos GET (Fase 4); `500` diferidos a la Fase 5 (lista del ledger).
- [ ] **Step 4: Commit propuesto** — `docs: cierre de la Fase 3`.

---

## Self-review (hecha)
- **Cobertura del diseño (Fase 3):** A4 hash gradual → T1–T3 (+ comando opt-in); B2 `FormRequest` + error unificado + ObjectID inválido → T4 y T6; B3 saneamiento en servidor → T5; throttle de login (SEG-12) → T2. Criterios: «ninguna contraseña nueva en claro» (T3), «entradas inválidas → 422 sin 500» (T4, T6), «`<img onerror>` no ejecuta» (T5). Hallazgos añadidos por prioridad: inyección NoSQL en el login y fijación de sesión (T2).
- **Consistencia de tipos:** `Contrasena::{hacer, esHash, verificar, necesitaActualizar}` definidos en T1 y usados en T2–T3; `HtmlSeguro::{texto, enriquecido}` definidos y usados en T5; `Propiedad::oid` (Fase 2) en T6; `SolicitudApi` y los 8 requests solo en T4.
- **Dependencias:** T1 → T2 → T3; T4 independiente pero va después de T2–T3 (ajusta sus cuerpos de prueba); T5 y T6 independientes; T7 al final.
- **Riesgos:** (1) que una validación nueva rechace un formulario legítimo → reglas permisivas y T4 Step 1; (2) que el hash rompa a alguien con la clave antigua → verificación con doble formato y conversión solo tras acierto; (3) comandos de datos sobre la base real → siempre opt-in, con respaldo y fuera de esta fase.
