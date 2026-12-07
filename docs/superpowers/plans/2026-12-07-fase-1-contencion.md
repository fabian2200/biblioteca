# Fase 1 — Contención Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Reducir la superficie crítica de BiblioPED sin cambiar sus URLs de uso normal: cerrar las rutas de mantenimiento, dejar de exponer contraseñas, tratar la entrada de búsqueda como texto literal y acotado, validar las subidas y retirar el secreto del código.

**Architecture:** Un middleware genérico `rol:` (reutilizable en la Fase 2) protege lo peligroso; un middleware de salida `OcultarCredenciales` quita `password` de toda respuesta `/api/*`; un helper `Entrada` valida y escapa parámetros; un helper `SubidaSegura` valida y renombra archivos; la búsqueda pagina en base de datos. Todo con pruebas sobre la base `ped_biblioteca_test`.

**Tech Stack:** PHP 8.2, Laravel 12, PHPUnit 11, `mongodb/mongodb ^1.21`.

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` (§5, Fase 1) · hallazgos en `DOCUMENTACION_MEJORAMIENTO/MATRIZ_HALLAZGOS.md` (SEG-17, SEG-04, SEG-03, SEG-07, SEG-08, SEG-11, REN-10)

## Global Constraints

- Las pruebas corren solo contra `ped_biblioteca_test` (arnés `Tests\Support\MongoPrueba` y trait `Tests\Concerns\UsaMongoDePrueba` de la Fase 0). Nunca escribir en `ped_biblioteca` (base real).
- No invocar contra datos reales las rutas de mantenimiento (`/api/diccionario`, `limpiar-bd`, `copiar`, `migrar-*`, `insertar-*`).
- No modificar `public/js/app.js` ni el código Vue: la Fase 1 es solo backend (el frontend es la Fase 6). Ninguna URL de uso normal cambia.
- `git add` siempre por rutas explícitas, nunca `-A`; no tocar el `M public/js/app.js` previo del responsable.
- Los pasos «Commit» son **propuestas**: se ejecutan solo con el OK del responsable. Mensaje en español `tipo(ámbito): resumen`, terminado con `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`.
- Acciones que exigen autorización explícita del responsable antes de ejecutarse: retirar rutas (A2), rotar la credencial de Atlas (A3; la rota el responsable), reescribir el historial de Git (no se hace en este plan), editar `.env` local.
- Errores de entrada: respuesta JSON `422` con `{"mensaje": string, "campo": string}`, nunca `500`.
- Sesión actual (no cambia): `Session::get('logueado') === 'ok'` y `Session::get('tipo_registro')` ∈ `estudiante|docente|administrador`.
- Hallazgos verificados: ninguna ruta de mantenimiento la usa el frontend; sí usa `GET /api/corregir-cadena` (no se toca). El panel admin precarga el formulario de edición con el documento del listado (`datosEditar = item`), incluido `password`.

## Review Focus

- Editar un docente/estudiante desde el panel **sin teclear contraseña**, una vez oculto `password` en el listado: no debe borrar ni anular la contraseña guardada (Task 3).
- Búsqueda con texto vacío o solo espacios: devuelve `[]`, no todo el catálogo (Task 5).
- Texto con metacaracteres (`( [ \ + ? .*`) y con tildes: se trata literal, `200` sin `500` (Task 5).
- Archivo `.php`, `.php.png`, contenido PHP con extensión de imagen o nombre con `../`: rechazado o renombrado sin salir de su carpeta (Task 8).
- Paginación: página 0, negativa, no numérica o más allá del final: `422` o `[]`, sin contenidos repetidos entre páginas (Task 7).

---

## File Structure

| Archivo | Responsabilidad |
|---|---|
| `app/Http/Middleware/ExigirRol.php` (crear) | Exige sesión y rol; alias `rol` en `app/Http/Kernel.php` |
| `app/Http/Middleware/OcultarCredenciales.php` (crear) | Quita la clave `password` de las respuestas JSON de `/api/*` |
| `app/Support/Entrada.php` (crear) | Valida/normaliza parámetros y escapa patrones de búsqueda |
| `app/Support/SubidaSegura.php` (crear) | Valida y renombra archivos subidos |
| `routes/web.php`, `public/.htaccess` (modificar) | Grupo protegido de mantenimiento; bloqueo de scripts en carpetas de subida |
| `app/Http/Controllers/{MongoController,FavoritosController,UsuarioController,ForosController,AdminController,ComunidadController}.php` (modificar) | Uso de los helpers |
| `tests/Feature/*`, `tests/Unit/*` (crear) | Una clase de prueba por tarea |

---

### Task 1: Middleware `rol`

**Files:**
- Create: `app/Http/Middleware/ExigirRol.php`, `tests/Feature/ExigirRolTest.php`
- Modify: `app/Http/Kernel.php` (alias `'rol' => \App\Http\Middleware\ExigirRol::class` en `$middlewareAliases`)

**Interfaces:**
- Produces: `ExigirRol::handle(Request $request, Closure $next, string ...$roles): Response`. Uso: `->middleware('rol:administrador')` o `'rol:docente,administrador'`. Sin sesión (`logueado !== 'ok'`) → `401` `{"mensaje":"No autenticado"}`; sesión con rol fuera de la lista → `403` `{"mensaje":"Sin permiso"}`; en otro caso continúa.

- [ ] **Step 1: Escribir las pruebas que fallan** — `ExigirRolTest` registra en cada test `Route::middleware(['web','rol:administrador'])->get('/__prueba-rol', fn () => 'ok')` y comprueba con `withSession([...])`:
  - `test_sin_sesion_da_401`: `getJson` → `401` y JSON `mensaje` = `No autenticado`.
  - `test_con_tipo_pero_sin_logueado_da_401`: sesión `['tipo_registro'=>'administrador']` sin `logueado` → `401`.
  - `test_rol_insuficiente_da_403`: `['logueado'=>'ok','tipo_registro'=>'estudiante']` → `403`, `mensaje` = `Sin permiso`.
  - `test_administrador_pasa`: `['logueado'=>'ok','tipo_registro'=>'administrador']` → `200`.
  - `test_varios_roles`: ruta con `'rol:docente,administrador'`; docente → `200`, estudiante → `403`.
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter=ExigirRolTest`. Expected: FAIL (alias `rol` no existe).
- [ ] **Step 3: Implementar** `ExigirRol` y el alias con la firma de Interfaces.
- [ ] **Step 4: Ver que pasan** — mismo comando. Expected: PASS (5 tests); `php artisan test` completo sigue en verde.
- [ ] **Step 5: Commit propuesto** — `feat(seguridad): middleware rol para exigir sesión y perfil`.

---

### Task 2: Proteger las rutas de mantenimiento (A2, SEG-04)

**Files:**
- Modify: `routes/web.php`
- Create: `tests/Feature/RutasMantenimientoTest.php` (usa `UsaMongoDePrueba`)

**Interfaces:**
- Consumes: alias `rol` (Task 1).
- Produces: las 13 rutas de mantenimiento pasan a **`POST`** dentro de `Route::middleware('rol:administrador')`, con los mismos paths y nombres: `bajar-peso`, `copiar`, `crear-tabla-contenido`, `migrar-videos`, `migrar-metafactos`, `diccionario`, `limpiar-palabras`, `agregar-tildes`, `insertar-palabras`, `insertar-imagenes`, `insertar-palabras-bd`, `limpiar-bd`, `insertar-palabras-tilde-bd`. Fuera del grupo (siguen como están): `corregir-cadena`, `buscar-palabra-diccionario` y el resto.

- [ ] **Step 1: Escribir las pruebas que fallan** — con un `dataProvider` de las 13 rutas:
  - `test_anonimo_recibe_401` (`postJson`) y `test_estudiante_recibe_403` (con sesión estudiante).
  - `test_get_no_ejecuta_el_controlador`: `get('/api/diccionario')` y `get('/api/limpiar-bd')` no escriben: la colección `diccionario` sigue sin documentos (hoy el `GET` sí inserta).
  - `test_administrador_pasa_el_middleware`: con sesión administrador, `postJson('/api/limpiar-palabras')` sobre la base de prueba vacía responde con un código distinto de `401`/`403`/`405` (solo esa ruta; no se ejecutan como admin las que cargan o migran datos).
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter=RutasMantenimientoTest`. Expected: FAIL (hoy responden `200`/`500` a anónimos y el `GET` escribe).
- [ ] **Step 3: Implementar** — mover las 13 rutas a un `Route::middleware('rol:administrador')->group(...)` dentro del prefijo `api`, cambiando `Route::get` por `Route::post`; no tocar nombres.
- [ ] **Step 4: Ver que pasan** — mismo comando. Expected: PASS; luego `php artisan route:list | grep -c "rol:administrador"` ≥ 13.
- [ ] **Step 5: Commit propuesto** — `fix(seguridad): rutas de mantenimiento solo para administrador y por POST`. (No se retira ninguna: eso se pregunta en la Task 10.)

---

### Task 3: Ocultar `password` en las respuestas (A0, SEG-17)

**Files:**
- Create: `app/Http/Middleware/OcultarCredenciales.php`, `tests/Unit/OcultarCredencialesTest.php`, `tests/Feature/CredencialesOcultasTest.php` (usa `UsaMongoDePrueba`)
- Modify: `routes/web.php` (el middleware se añade al grupo `Route::prefix('api')`), `app/Http/Controllers/AdminController.php` (`editarDocente`, `editarEstudiante`), `app/Http/Controllers/UsuarioController.php` (`editarEstudiante`)

**Interfaces:**
- Produces: `OcultarCredenciales::handle(Request $request, Closure $next): Response` y `public static function quitarClave(mixed $dato, string $clave = 'password'): mixed` (recursivo sobre `stdClass` y arrays; conserva objetos vacíos como `{}`, arrays como arrays y las tildes). Solo toca respuestas con `Content-Type` JSON.

- [ ] **Step 1: Escribir las pruebas que fallan** —
  - `OcultarCredencialesTest` (unit, sobre `quitarClave`): quita `password` en raíz, anidado en objetos y en listas de objetos; `{"a":{}}` sigue siendo objeto vacío; `"célula"` no se altera; un dato sin `password` queda idéntico.
  - `CredencialesOcultasTest` (con `sembrarUsuarios()`): `getJson('/api/listar-docentes')`, `'/api/listar-estudiantes'`, `'/api/listar-usuarios-comunidad'` y, con sesión de docente, `'/api/mis-datos'`: el contenido de la respuesta **no contiene** la cadena `"password"` ni los valores `Clave-Docente-1`/`Clave-Estudiante-1`/`Clave-Admin-1`.
  - `test_editar_docente_sin_password_conserva_la_guardada`: `postJson('/api/editar-docente', …)` con los campos que lee `AdminController::editarDocente` (leerlos del método) pero **sin** `password` ni con valor vacío → en Mongo el `password` del docente sigue siendo `Clave-Docente-1`. Igual para `/api/editar-estudiante` (admin) y `/api/editar-usuario-estudiante` (perfil).
  - `test_editar_con_password_nuevo_lo_cambia`: mismo envío con `password` = `Otra-Clave-9` → queda guardado (comportamiento actual hasta la Fase 3).
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter="OcultarCredenciales|CredencialesOcultas"`. Expected: FAIL (la clase no existe; el listado devuelve `password`; la edición sin clave la anula).
- [ ] **Step 3: Implementar** el middleware y registrarlo en el grupo `api`. En las tres funciones `editar*`, incluir `'password'` en el `$set` **solo** si `$request->input('password')` es un string no vacío.
- [ ] **Step 4: Ver que pasan** — mismo comando y `php artisan test` completo. Expected: PASS; las pruebas de login de la Fase 0 siguen verdes.
- [ ] **Step 5: Commit propuesto** — `fix(seguridad): ocultar password en respuestas y no anularla al editar`. (Efecto en el panel: el campo de contraseña del modal de edición aparece vacío; teclearla la cambia.)

---

### Task 4: Helper `Entrada`

**Files:**
- Create: `app/Support/Entrada.php`, `tests/Unit/EntradaTest.php`

**Interfaces:**
- Produces (`App\Support\Entrada`, métodos estáticos):
  - `texto(Request $request, string $clave, int $max = 100): string` — devuelve el valor recortado (`''` si falta); si no es string o excede `$max` caracteres → `rechazar($clave, …)`.
  - `pagina(Request $request, string $clave = 'pagina'): int` — `1` si falta o está vacío; si no es entero ≥ 1 → `rechazar`.
  - `filtro(Request $request, string $clave): string` — `'no'` si falta o está vacío; string de hasta 50 caracteres o `rechazar`.
  - `patron(string $texto): string` — `preg_quote($texto)` (los metacaracteres quedan literales para `$regex` de Mongo).
  - `rechazar(string $campo, string $mensaje): never` — lanza `Illuminate\Http\Exceptions\HttpResponseException` con JSON `422` `{"mensaje": $mensaje, "campo": $campo}`.

- [ ] **Step 1: Escribir las pruebas que fallan** — `EntradaTest` con `Request::create('/', 'GET', [...])`: `texto` devuelve `'célula'` recortado, `''` si falta, y lanza `HttpResponseException` (estado `422`, `campo` = clave) para `['x']` y para una cadena de 101 caracteres; `pagina` → `1` por defecto, `3` para `'3'`, error para `'abc'`, `'0'`, `'-2'`; `filtro` → `'no'` por defecto y error para array; `patron('a.b(c)*')` === `'a\.b\(c\)\*'`.
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter=EntradaTest`. Expected: FAIL (clase no existe).
- [ ] **Step 3: Implementar** `Entrada` con las firmas de Interfaces.
- [ ] **Step 4: Ver que pasan** — Expected: PASS.
- [ ] **Step 5: Commit propuesto** — `feat(seguridad): helper Entrada para validar y escapar parámetros`.

---

### Task 5: Búsqueda de `MongoController` con entrada literal y acotada (A6, SEG-07)

**Files:**
- Modify: `app/Http/Controllers/MongoController.php` — los 14 puntos con `$regex` (líneas ≈ 73, 103, 221, 222, 259, 260, 300, 301, 455, 483, 646, 671, 767, 768) y la lectura de parámetros de `busquedaMongo`, `buscarVideos`, `paginacion`, `historial`, `busquedaApunte`, `paginacion_multimedia`, `eliminar_historial`
- Test: `tests/Feature/BusquedaEntradaTest.php` (usa `UsaMongoDePrueba`; amplía, sin reemplazar, `CaracterizacionFlujosTest`)

**Interfaces:**
- Consumes: `Entrada::texto/pagina/filtro/patron` (Task 4).
- Produces: en los endpoints de **búsqueda** (`busqueda`, `paginacion`, `paginacion-multimedia`, `busqueda-apunte`) el texto se escapa con `Entrada::patron`, se limita a 100 caracteres y un texto vacío o de solo espacios devuelve `[]` (con `200`); en `historial` el filtro `texto` es opcional (vacío = sin filtro) y escapado.

- [ ] **Step 1: Escribir las pruebas que fallan** — tras `sembrarContenido(3)`, sobre `GET /api/busqueda?…&tipoBusqueda=contenido&asignatura=no&grado=no`:
  - `test_arreglo_en_texto_da_422`: `textoBusqueda[]=x` → `422`, `campo` = `textoBusqueda`.
  - `test_pagina_invalida_da_422`: `pagina=abc` y `pagina=0` → `422`.
  - `test_texto_demasiado_largo_da_422`: 101 caracteres.
  - `test_metacaracteres_se_tratan_literales`: `textoBusqueda=(` y `[` y `\` → `200` y `[]`.
  - `test_punto_asterisco_no_coincide_con_todo`: `.*` → `[]`; y `Célula eucariota .` (punto como comodín del «1») → `[]`.
  - `test_texto_vacio_o_espacios_devuelve_lista_vacia`: `textoBusqueda=` y `textoBusqueda=%20%20` → `200` y `[]`.
  - Lo mismo (`422` para arreglo y `200` con `[]` para `(`) sobre `/api/paginacion`, `/api/paginacion-multimedia` y `/api/busqueda-apunte`.
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter=BusquedaEntradaTest`. Expected: FAIL (hoy `500` o devuelve todo).
- [ ] **Step 3: Implementar** — leer los parámetros con `Entrada::*`, envolver cada valor usado en `$regex` con `Entrada::patron` (en los patrones `" ".$v." "` escapar solo `$v`), y devolver `[]` temprano en los endpoints de búsqueda cuando el texto esté vacío.
- [ ] **Step 4: Ver que pasan** — mismo comando y `php artisan test` completo (incluye la caracterización de la Fase 0). Expected: PASS.
- [ ] **Step 5: Commit propuesto** — `fix(busqueda): entrada literal, acotada y validada en MongoController`.

---

### Task 6: Mismo tratamiento en favoritos, apuntes, foros y recomendaciones

**Files:**
- Modify: `app/Http/Controllers/FavoritosController.php:129` (`texto`), `app/Http/Controllers/UsuarioController.php` (≈349, 407 `titulo`; ≈386 `new Regex($idUsuario)`), `app/Http/Controllers/ForosController.php:44` (`new Regex($idUsuario)`)
- Test: `tests/Feature/FiltrosEntradaTest.php` (usa `UsaMongoDePrueba`)

**Interfaces:**
- Consumes: `Entrada::texto/patron` (Task 4).
- Produces: `GET /api/mis-favoritos` sin `texto` ya no da `500` (vacío = todos los favoritos); `texto` con metacaracteres es literal; los `Regex($idUsuario)` escapan el id de sesión.

- [ ] **Step 1: Escribir las pruebas que fallan** — con sesión (`withSession`) y un favorito sembrado: `mis-favoritos` sin `texto` → `200`; `texto=(` → `200` y `[]`; `texto[]=x` → `422`. Para `recomendaciones-docente` y `foros` con sesión: un id de sesión con metacaracteres (`a.b(`) no produce `500`.
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter=FiltrosEntradaTest`. Expected: FAIL (`500`).
- [ ] **Step 3: Implementar** aplicando `Entrada` y `patron` en esos 5 puntos.
- [ ] **Step 4: Ver que pasan** — mismo comando y suite completa. Expected: PASS.
- [ ] **Step 5: Commit propuesto** — `fix(busqueda): entrada literal en favoritos, recomendaciones y foros`.

---

### Task 7: Paginar en la base de datos y evitar duplicados (A6, REN-10)

**Files:**
- Modify: `app/Http/Controllers/MongoController.php` — `busquedaMongo` (rama `contenido`) y `paginacion`
- Test: `tests/Feature/BusquedaPaginacionTest.php` (usa `UsaMongoDePrueba`)

**Interfaces:**
- Consumes: `Entrada::pagina` (Task 4).
- Produces: la página N de `busqueda` devuelve a lo sumo 10 contenidos **distintos**, sin duplicar los que coinciden en título y en texto, y sin traer de la base más de `offset + 10` documentos por agregación; `paginacion` calcula el total en la base (`$count`/solo `id`) sin cargar documentos completos.

Decisiones (equivalencia con la lógica actual): cada agregación lleva `['$limit' => offset + 10]`; la de texto solo se ejecuta si la de título trajo menos de `offset + 10`; el filtro de exclusión usa el campo `id` (hoy mira `contenido_busqueda.id`, que no existe en esa etapa, y por eso se duplica); en la rama de pocos resultados (la que escanea toda la colección filtrando en PHP) la agregación **proyecta fuera `imagen`** y, tras elegir los 10 finales, se recupera `imagen` solo de ellos (el frontend la usa en `resultadoBusqueda.vue`).

- [ ] **Step 1: Escribir las pruebas que fallan** — con `sembrarContenido(25)` y `textoBusqueda=célula`:
  - `test_paginas_sin_repetidos`: páginas 1, 2, 3 devuelven 10, 10 y 5 contenidos; la unión tiene 25 `id` distintos; la página 4 devuelve `[]`.
  - `test_total_de_paginacion_es_25`: `/api/paginacion` refleja 25 (fijar la forma de la respuesta observada).
  - `test_rama_de_pocos_resultados_conserva_imagen`: con 2 documentos que contienen las palabras de la consulta solo en `contenido_texto` y `imagen` = `str_repeat('x', 1000)`, cada resultado devuelto trae `contenido_busqueda.imagen` de 1000 caracteres.
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter=BusquedaPaginacionTest`. Expected: FAIL (hoy los resultados se repiten).
- [ ] **Step 3: Implementar** según las decisiones de arriba.
- [ ] **Step 4: Ver que pasan** — mismo comando y suite completa. Expected: PASS.
- [ ] **Step 5: Commit propuesto** — `fix(busqueda): paginar en la base de datos y evitar duplicados`. (La comprobación a escala real está en la Task 10.)

---

### Task 8: Subidas seguras (A7, SEG-08)

**Files:**
- Create: `app/Support/SubidaSegura.php`, `tests/Feature/SubidasSegurasTest.php` (usa `UsaMongoDePrueba`)
- Modify: `app/Http/Controllers/AdminController.php` (`move(` en ≈146, 171, 417, 446, 1154, 1158), `app/Http/Controllers/ComunidadController.php` (≈51, 399), `public/.htaccess`

**Interfaces:**
- Produces: `SubidaSegura::guardar(\Illuminate\Http\UploadedFile $archivo, string $carpeta, array $extensiones, int $maxKb): string` — mueve el archivo a `public_path($carpeta)` con nombre `<uuid>.<ext>` y devuelve ese nombre; la extensión sale del tipo MIME detectado (`guessExtension()`), nunca del nombre del cliente; si no está en `$extensiones`, excede `$maxKb` o no es válido → `Entrada::rechazar('multimedia', …)` (`422`).
- Listas permitidas (decisión del diseñador, a contrastar en el Step 1): `metafactos` → `png,jpg,jpeg,gif,webp,pdf`; `videos` → `mp4,webm,ogg,mov` (máx. 512 MB); `imagenes_comunidad` → `png,jpg,jpeg,gif,webp` (máx. 10 MB); `img/colegio` → `png,jpg,jpeg,webp` con nombre fijo `logo_colegio.png` / `portada_colegio.png` como hoy.

- [ ] **Step 1: Contrastar las listas con los datos reales (solo lectura)** — listar las extensiones distintas de `multimedia.ruta` en la base real y de `publicaciones` (imagen) con un script de solo lectura; si aparece una extensión legítima que la lista no cubre, añadirla y anotarlo en el ledger.
- [ ] **Step 2: Escribir las pruebas que fallan** — la prueba hace `$this->app->usePublicPath(sys_get_temp_dir().'/publico-'.uniqid())` y limpia al final; sesión de docente, `postJson('/api/guardar-contenido', …)` con `tipo_contenido=metafacto`:
  - `test_php_se_rechaza`: `UploadedFile::fake()->create('evil.php', 1, 'application/x-php')` → `422` y la carpeta `metafactos` queda sin archivos.
  - `test_php_disfrazado_de_imagen_se_rechaza`: archivo `evil.php.png` o `x.png` cuyo contenido es `<?php echo 1;` → `422`.
  - `test_nombre_con_ruta_no_escapa`: nombre `../../evil.png` con un PNG real → se guarda con nombre `uuid.png` dentro de `metafactos` (nada fuera de la carpeta).
  - `test_png_valido_se_guarda_con_nombre_aleatorio`: `UploadedFile::fake()->image('a.png')` → `200`, el archivo existe, su nombre cumple `/^[0-9a-f-]{36}\.png$/` y el campo `ruta` de `multimedia` en Mongo es ese nombre.
  - `test_publicacion_de_comunidad_valida_imagen`: `guardar-publicacion` con `evil.php` → `422`; con PNG → se guarda como UUID.
  - `test_htaccess_bloquea_scripts_en_carpetas_de_subida`: `public/.htaccess` contiene una regla que niega `\.(php\d?|phtml|phar|pht)$` bajo `metafactos|videos|imagenes_comunidad|img/colegio`.
- [ ] **Step 3: Ver que fallan** — `php artisan test --filter=SubidasSegurasTest`. Expected: FAIL (hoy se guarda cualquier archivo con su nombre original).
- [ ] **Step 4: Implementar** `SubidaSegura`, aplicarla en los 8 `move(` y añadir a `public/.htaccess` (dentro del bloque `mod_rewrite`, antes de la regla del front controller) un `RewriteRule` con `[F,L]` para esos scripts.
- [ ] **Step 5: Ver que pasan** — mismo comando y suite completa. Expected: PASS. Nota: el servidor embebido de PHP (`artisan serve`) ignora `.htaccess`; la defensa efectiva allí es la validación.
- [ ] **Step 6: Commit propuesto** — `fix(seguridad): validar y renombrar archivos subidos`.

---

### Task 9: Retirar el secreto del código (A3, SEG-03)

**Files:**
- Modify: `app/Http/Controllers/ComunidadController.php` (borrar las dos líneas comentadas con la URI de Atlas)
- Create: `tests/Unit/SinSecretosTest.php`

**Interfaces:** ninguna.

- [ ] **Step 1: Escribir la prueba que falla** — `SinSecretosTest::test_no_hay_credenciales_de_mongodb_en_el_codigo`: recorre `app/`, `config/`, `routes/`, `resources/` y falla si algún archivo coincide con `#mongodb(\+srv)?://[^\s"']+:[^\s"']+@#` (credenciales en URI), indicando el archivo.
- [ ] **Step 2: Ver que falla** — `php artisan test --filter=SinSecretosTest`. Expected: FAIL señalando `ComunidadController.php`.
- [ ] **Step 3: Implementar** — eliminar esas líneas comentadas. Después, **solo informar** (no actuar): `git log -S"mongodb+srv" --oneline -- app/Http/Controllers/ComunidadController.php` para listar en qué commits sigue la credencial.
- [ ] **Step 4: Ver que pasa** — Expected: PASS.
- [ ] **Step 5: Commit propuesto** — `fix(seguridad): retirar credencial de Atlas del código`. (Rotarla y decidir sobre el historial se pregunta en la Task 10.)

---

### Task 10: Cierre de la fase y verificación a escala real

**Files:**
- Modify: `phpunit.xml` (`<env name="APP_DEBUG" value="false"/>`), `README.md` (nota de estado: qué se cerró), `.env` local (**solo con autorización**: `APP_DEBUG=false`)
- Create: `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md` (entradas de las fases 0 y 1: qué, por qué, hallazgos cerrados y los que siguen abiertos)

**Interfaces:** ninguna.

- [ ] **Step 1: Suite completa** — `php artisan test`. Expected: todas verdes (Fase 0 + Fase 1).
- [ ] **Step 2: Verificación a escala real (REN-10)** — restaurar el respaldo de la Fase 0 en `ped_biblioteca_scale_test` (`php artisan mongo:restaurar <carpeta> --base=ped_biblioteca_scale_test`), levantar `MONGO_DATABASE=ped_biblioteca_scale_test php -d memory_limit=128M artisan serve` y pedir `GET /api/busqueda?textoBusqueda=de&tipoBusqueda=contenido&pagina=1&asignatura=no&grado=no` y la misma con `textoBusqueda=.*`. Expected: `200` en ambas, sin `Allowed memory size` en `storage/logs/laravel.log`, `.*` devuelve `[]`. Después eliminar `ped_biblioteca_scale_test`.
- [ ] **Step 3: Comprobaciones manuales** (servidor apuntando a la base de prueba restaurada, nunca a la real): `GET /api/listar-docentes` sin `password`; `GET /api/diccionario` no escribe; `POST /api/diccionario` anónimo → `401`.
- [ ] **Step 4: Autorización del responsable (preguntar, no ejecutar)** — (a) `APP_DEBUG=false` en el `.env` local; (b) qué rutas de mantenimiento obsoletas retirar del todo (candidatas: `bajar-peso`, `copiar`, `crear-tabla-contenido`, `migrar-videos`, `migrar-metafactos`, `insertar-*`); (c) rotación de la credencial de Atlas y si se limpia el historial de Git (acción destructiva sobre un repositorio compartido; no se hace sin orden expresa). Aplicar solo lo autorizado.
- [ ] **Step 5: Documentar** — escribir `REGISTRO_CAMBIOS.md` y la nota del README.
- [ ] **Step 6: Commit propuesto** — `docs: registro de cambios de las fases 0 y 1`.

---

## Self-review (hecha)
- **Cobertura del diseño (Fase 1):** A0 → T3; A2 → T1+T2 (+ decisión de retiro en T10); A3 → T9 (+ rotación en T10); A6 (regex, validación, paginar en BD) → T4–T7; A7 (validar subidas y bloquear ejecución) → T8; `APP_DEBUG=false` → T10. Criterios del diseño: ninguna respuesta contiene `password` (T3), `GET` de mantenimiento no escribe y anónimo `401` (T2), `textoBusqueda[]=x` y `.*` (T5/T10), `.php` rechazado (T8).
- **Consistencia de tipos:** `Entrada::{texto,pagina,filtro,patron,rechazar}` y `ExigirRol`/alias `rol` se usan con los mismos nombres en T1–T8; `SubidaSegura::guardar` solo en T8.
- **Dependencias:** T2 necesita T1; T5–T8 necesitan T4 (`rechazar` lo usa también T8); T7 necesita T5.
- **Proporción:** el plan fija nombres, listas, valores y pruebas; los cuerpos los escribe quien implementa.
