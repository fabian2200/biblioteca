# Fase 2 — Control de acceso Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans (ejecución nativa elegida por el responsable) para implementar este plan tarea a tarea. Los pasos usan casillas (`- [ ]`).

**Goal:** Que solo quien debe pueda ejecutar cada operación: todas las rutas sensibles exigen sesión y perfil, y nadie edita ni borra recursos ajenos ni se asigna un perfil que no tiene.

**Architecture:** Se reutiliza el middleware `ExigirRol` (Fase 1) con un alias `autenticado`; las rutas de `/api` se agrupan por acceso (pública / autenticada / docente+administrador / administrador). Un helper `Propiedad` centraliza la regla «autor o administrador». Cada endpoint que muta recursos toma la identidad **de la sesión**, nunca del cuerpo de la petición. Una prueba «guardia» recorre todas las rutas y falla si aparece una sin clasificar.

**Tech Stack:** Laravel 12 (Kernel clásico), PHPUnit 11, MongoDB (`ped_biblioteca_test` aislada), arnés `Tests\Support\MongoPrueba` y trait `UsaMongoDePrueba` de la Fase 0.

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` (§5, Fase 2: A1 + A5 + B6). Código en español, respuestas JSON `401 {"mensaje":"No autenticado"}` / `403 {"mensaje":"Sin permiso"}` (formato de `ExigirRol`).

## Global Constraints
- Sin commits por tarea: se pide el OK del responsable al final de la fase (un commit de fase).
- No tocar `public/js/app.js` (modificación local del responsable) ni el código Vue (Fase 6): **la interfaz debe seguir funcionando sin cambios**. Por eso los endpoints conservan método, ruta y forma de respuesta; solo cambia quién puede llamarlos. Rutas GET que mutan datos se mantienen como GET hasta la Fase 4.
- Las pruebas usan solo la base `ped_biblioteca_test`; nunca llamar a rutas de escritura contra la base real.
- Usuarios sembrados: `estudiante@/docente@/admin@prueba.test`; sesión de prueba = `['id' => (string)_id, 'logueado' => 'ok', 'tipo_registro' => <rol>]` (también `nombre`, `correo`, `imagen` cuando el endpoint los lee).
- `Session::get('tipo_registro')` y `Session::get('id')` son la única fuente de identidad.

## Review Focus
- Un estudiante envía `tipo_registro=administrador` al editar su perfil (escalada de privilegios, hoy posible).
- Un usuario autenticado cambia `id_usuario` en el cuerpo (`/me-gusta`) para actuar como otro.
- ID de recurso ajeno u objeto inexistente / mal formado (`id=zzz`) → `403`/`404`/`422`, nunca `500` ni modificación.
- `editar-info-foro` con claves arbitrarias en `info_foro` (cambiar `id_profesor`, `estudiantes`).
- Rutas nuevas añadidas más adelante sin proteger (la guardia las atrapa).

---

### Task 1: Un usuario no puede cambiarse el perfil ni tocar cuentas ajenas (crítico)

**Files:**
- Modify: `app/Http/Controllers/UsuarioController.php` (`editarEstudiante` ≈162-215)
- Test: `tests/Feature/EscaladaPrivilegiosTest.php` (usa `UsaMongoDePrueba`)

**Interfaces:** Produces: `editarEstudiante` ignora `tipo_registro` del cuerpo y conserva el de la sesión; la sesión no se reescribe con datos del cliente que no sean los editables (`nombre, sexo, grado, grupo, jornada, imagen, correo, password`).

- [ ] **Step 1: Escribir las pruebas que fallan** — sesión de estudiante; `postJson('/api/editar-usuario-estudiante', [...datos válidos, 'tipo_registro' => 'administrador'])`:
  - `test_estudiante_no_puede_hacerse_administrador`: tras la llamada el documento en Mongo conserva `tipo_registro = estudiante`, `session('tipo_registro')` sigue `estudiante`, y `GET /api/listar-docentes` responde `403`.
  - `test_edicion_normal_sigue_funcionando`: cambiar `nombre` y `correo` (nuevo) → `200`, Mongo refleja el nombre, `session('nombre')` también.
  - `test_correo_duplicado_se_rechaza_como_hoy`: correo de otro usuario → respuesta `[…, 0]` y sin cambios.
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter=EscaladaPrivilegiosTest`. Expected: FAIL (el primero: el documento queda `administrador`).
- [ ] **Step 3: Implementar** — en `editarEstudiante` quitar `tipo_registro` del `$set` y de la sesión reescrita (usar `Session::get('tipo_registro')`); no cambia ruta ni forma de respuesta.
- [ ] **Step 4: Ver que pasan** — mismo comando y suite completa. Expected: PASS.
- [ ] **Step 5: Commit propuesto** — `fix(seguridad): evitar la escalada de perfil en la edición de usuario`.

---

### Task 2: Alias `autenticado` y clasificación de todas las rutas (A1, B6)

**Files:**
- Modify: `app/Http/Kernel.php` (alias `'autenticado' => ExigirRol::class`), `routes/web.php` (grupos)
- Create: `tests/Feature/RutasProtegidasTest.php`

**Interfaces:**
- Consumes: `ExigirRol` (`rol:` sin argumentos = solo sesión).
- Produces: en `routes/web.php`, el grupo `api` se divide en cuatro bloques:
  - **Públicas** (sin middleware): `check-connection`, `login`, `registrar`, `cerrar-sesion`, `verificarLogin`, `session-data`, `info-colegio`, `busqueda`, `paginacion`, `paginacion-multimedia`, `busqueda-contenido`, `busqueda-apunte`, `listar-mentafactos`, `corregir-cadena`, `buscar-palabra-diccionario` (el sitio permite consultar sin iniciar sesión; el Step 1 lo confirma leyendo `resources/js/router.js`).
  - **Autenticadas** (`autenticado`): historial y favoritos, `mis-datos`, `editar-usuario-estudiante`, `cambiar-password`, notificaciones, foros (lectura y respuestas), comunidad (todo), apuntes, `pdf-apuntes`, `recomendaciones-estudiante`, `guardar-seleccion`.
  - **Docente + administrador** (`rol:docente,administrador`): `guardar-contenido`, `editar-contenido`, `eliminar-contenido`, `listar-contenido-registrado`, `corregir-texto`, `crear-foro`, `editar-foro`, `cambiar-estado`, `editar-info-foro`, `compartir-contenido`, `estudiantes-compartir`, `recomendaciones-docente`.
  - **Administrador** (`rol:administrador`): `registro-docente`, `listar-docentes`, `editar-docente`, `listar-estudiantes`, `registro-estudiante`, `editar-estudiante`, `datosDashboard`, `estadisticaData`, `editar-info-colegio` y las rutas de mantenimiento ya protegidas.
- [ ] **Step 1: Confirmar la clasificación contra el frontend (solo lectura)** — para cada ruta dudosa (`listar-estudiantes`, `estudiantes-compartir`, `info-colegio`, `session-data`, `corregir-cadena`, `listar-mentafactos`) buscar qué componente la llama (`grep` en `resources/js`) y desde qué perfil/pantalla; ajustar la lista de arriba si un perfil legítimo quedaría bloqueado y anotarlo en el ledger.
- [ ] **Step 2: Escribir las pruebas que fallan** en `RutasProtegidasTest`:
  - `test_guardia_toda_ruta_api_esta_clasificada`: recorre `Route::getRoutes()` con prefijo `api/`; cada una está en el arreglo `PUBLICAS` (nombres/URIs de la lista pública) **o** lleva middleware `autenticado` o `rol:*`. Falla listando las rutas sin clasificar.
  - `test_anonimo_recibe_401_en_rutas_no_publicas` (DataProvider generado desde las rutas no públicas, método según la ruta): `401` y cuerpo `{"mensaje":"No autenticado"}`; ninguna ejecuta el controlador.
  - `test_estudiante_recibe_403_en_rutas_de_docente_y_administrador`, `test_docente_recibe_403_en_rutas_de_administrador`: muestra representativa (`guardar-contenido`, `crear-foro`, `listar-docentes`, `datosDashboard`, `editar-info-colegio`).
  - `test_rutas_publicas_siguen_abiertas`: `busqueda`, `info-colegio`, `session-data`, `verificarLogin` → `200` sin sesión.
- [ ] **Step 3: Ver que fallan** — `php artisan test --filter=RutasProtegidasTest`. Expected: FAIL (hoy el anónimo ejecuta casi todo).
- [ ] **Step 4: Implementar** — alias en `Kernel`, reagrupar `routes/web.php` en cuatro `Route::middleware(...)->group` dentro del prefijo `api`, conservando nombres, verbos y la ruta catch-all al final. Las pruebas existentes (`CaracterizacionFlujosTest`, etc.) que llaman rutas ahora protegidas deben abrir sesión (`withSession`); actualizar solo eso.
- [ ] **Step 5: Ver que pasan** — mismo comando y suite completa. Expected: PASS.
- [ ] **Step 6: Commit propuesto** — `feat(seguridad): autenticación y perfiles por grupo de rutas`.

---

### Task 3: Helper de propiedad y comunidad (A5)

**Files:**
- Create: `app/Support/Propiedad.php`, `tests/Unit/PropiedadTest.php`, `tests/Feature/ComunidadAutorizacionTest.php`
- Modify: `app/Http/Controllers/ComunidadController.php` (`eliminarPost`, `editarPublicacion`, `eliminarComentarioPost`, `editarComentarioPost`, `eliminarRespuestaComentario`, `editarRespuestaComentarioPost`, `meGusta`, `meGustaComentario`)

**Interfaces:**
- Produces: `Propiedad::esAdministrador(): bool`; `Propiedad::esAutorOAdmin(mixed $idAutor): bool` (compara `(string)$idAutor` con `(string)Session::get('id')` o perfil administrador); `Propiedad::exigir(mixed $idAutor): void` (si no, lanza `HttpResponseException` `403 {"mensaje":"Sin permiso"}`); `Propiedad::oid(mixed $valor): \MongoDB\BSON\ObjectId` (si el texto no es un ObjectId válido → `Entrada::rechazar('id', …)`, 422).
- Consumes: `Entrada::rechazar` (Fase 1).

- [ ] **Step 1: Pruebas unitarias de `Propiedad`** (`PropiedadTest`): autor sí, otro no, administrador sí; `oid('zzz')` → 422; `oid` válido devuelve `ObjectId`.
- [ ] **Step 2: Pruebas de comunidad que fallan** — sembrar con helper de test una publicación de A con comentario de A y respuesta de A (colecciones `publicaciones`, `respuesta_comentario_post`); sesiones de A, B (estudiantes) y administrador:
  - B no puede `eliminar-post`, `editar-publicacion`, `eliminar-comentario-post`, `editar-comentario-post`, `eliminar-respuesta-comentario`, `editar-respuesta-comentario-post` sobre lo de A → `403`, y el dato sigue intacto en Mongo; A sí puede (flujo feliz → `200` y el cambio aplicado); el administrador puede borrar contenido ajeno.
  - `test_me_gusta_usa_la_sesion`: B envía `id_usuario = <A>`; el `likes` resultante contiene el id de B, nunca el de A.
  - id mal formado (`id_publicacion=zzz`) → `422`, no `500`.
- [ ] **Step 3: Ver que fallan** — `php artisan test --filter="PropiedadTest|ComunidadAutorizacionTest"`. Expected: FAIL.
- [ ] **Step 4: Implementar** `Propiedad` y aplicarlo: cargar el recurso, `Propiedad::exigir($recurso->id_usuario)` antes de mutar (para comentarios incrustados, buscar el comentario dentro de la publicación; para las acciones sobre un comentario ajeno, autor del comentario o administrador), y en `meGusta` ignorar `id_usuario` del cuerpo. Mantener respuestas de éxito idénticas.
- [ ] **Step 5: Ver que pasan** — mismo comando y suite completa. Expected: PASS.
- [ ] **Step 6: Commit propuesto** — `fix(seguridad): solo el autor o el administrador modifica la comunidad`.

---

### Task 4: Foros (A5)

**Files:**
- Modify: `app/Http/Controllers/ForosController.php` (`eliminarRespuesta`, `eliminarRespuestaForo`, `editarRespuestaForo`, `editarForo`, `cambiarEstado`, `editarInfoForo`, `guardarRespuesta*`, `foro`, `comentariosForo`)
- Test: `tests/Feature/ForosAutorizacionTest.php` (usa `UsaMongoDePrueba`)

**Interfaces:**
- Consumes: `Propiedad` (Task 3). Reglas: el **docente dueño del foro** (`id_profesor`) o el administrador gestionan el foro (`editar-foro`, `cambiar-estado`, `editar-info-foro`); el autor de una respuesta o el administrador la editan/borran; solo participan (leer y responder) el profesor del foro, los ids en `estudiantes` y el administrador.
- Produces: `editar-info-foro` solo admite las claves `titulo`, `descripcion`, `ruta` de `info_foro` (cualquier otra se ignora).

- [ ] **Step 1: Escribir las pruebas que fallan** — sembrar un foro del docente D con estudiantes [A], un comentario de A y una respuesta de A:
  - docente D2 (otro) y estudiante B → `403` en `editar-foro`, `cambiar-estado`, `editar-info-foro`; D → `200` con efecto.
  - B no lee `foro`/`comentarios-foro` (`403`); A sí.
  - B no borra ni edita el comentario/respuesta de A (`eliminar-respuesta`, `eliminar-respuesta-foro`, `editar-respuesta-foro`); A sí; D (profesor) puede borrar comentarios de su foro.
  - `test_info_foro_ignora_claves_no_permitidas`: `info_foro` con `id_profesor` ajeno no cambia `id_profesor` en Mongo.
  - id mal formado → `422`.
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter=ForosAutorizacionTest`. Expected: FAIL.
- [ ] **Step 3: Implementar** las comprobaciones y la lista blanca, sin cambiar rutas ni respuestas de éxito.
- [ ] **Step 4: Ver que pasan** — mismo comando y suite completa. Expected: PASS.
- [ ] **Step 5: Commit propuesto** — `fix(seguridad): autorización por objeto en foros`.

---

### Task 5: Apuntes, historial, notificaciones y favoritos propios (A5)

**Files:**
- Modify: `app/Http/Controllers/UsuarioController.php` (`eliminarApunte`, `listarApuntes`, `cambiarestadoNotificacion`, `compartirContenido`, `crearForo` si usa ids del cliente), `app/Http/Controllers/MongoController.php` (`borrarBusquedasSeleccionadas`, `eliminar_historial`), `app/Http/Controllers/FavoritosController.php` (verificar)
- Test: `tests/Feature/RecursosPropiosTest.php` (usa `UsaMongoDePrueba`)

**Interfaces:** Consumes: `Propiedad`. Produces: cada recurso personal (apunte, búsqueda del historial, notificación, favorito) solo lo modifica su dueño; las consultas ya filtradas por el id de sesión se dejan como están.

- [ ] **Step 1: Leer cada función** y anotar en el ledger el campo que identifica al dueño (`id_usuario`/`id_estudiante`/…); si un documento no guarda dueño, anotar un ruling (no se inventan datos: se filtra por el dueño disponible o se deja la función como pendiente documentada).
- [ ] **Step 2: Escribir las pruebas que fallan** — A y B: B no elimina el apunte de A (`eliminar-apunte`), no borra búsquedas de A (`borrar-busquedas-seleccionadas` con ids de A → solo cuentan las de B), no marca como abierta una notificación de A; A sí; favoritos: B no elimina favoritos de A (ya filtrado por sesión: prueba de caracterización).
- [ ] **Step 3: Ver que fallan** — `php artisan test --filter=RecursosPropiosTest`. Expected: FAIL (salvo favoritos).
- [ ] **Step 4: Implementar** agregando el filtro de dueño a cada `deleteOne/updateOne/deleteMany` y `Propiedad::oid` para ids mal formados.
- [ ] **Step 5: Ver que pasan** — mismo comando y suite completa. Expected: PASS.
- [ ] **Step 6: Commit propuesto** — `fix(seguridad): los recursos personales solo los modifica su dueño`.

---

### Task 6: Cierre de la fase

**Files:** Modify: `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`, `README.md` (sección de acceso por perfil).

- [ ] **Step 1: Suite completa** — `php artisan test`. Expected: todas verdes (Fases 0–2).
- [ ] **Step 2: Comprobación manual contra una base de prueba restaurada** (`ped_biblioteca_scale_test`, nunca la real): iniciar sesión como docente y como estudiante con `artisan serve` y recorrer la navegación principal (inicio, búsqueda, favoritos, comunidad, foros, apuntes, panel de administrador) confirmando que ningún flujo legítimo recibe `401/403`. Anotar cualquier pantalla bloqueada y rectificar la clasificación de la Task 2. Después eliminar esa base.
- [ ] **Step 3: Documentar** en `REGISTRO_CAMBIOS.md`: hallazgos cerrados (escalada de perfil, rutas sin autenticar, IDOR en comunidad/foros/apuntes) y los abiertos: contenido (docentes pueden editar contenido de otros docentes: catálogo institucional compartido, **decisión pendiente del responsable**), CSRF y verbos GET que mutan (Fase 4), contraseñas en texto plano y límite de intentos de login (Fase 3).
- [ ] **Step 4: Commit propuesto** — `docs: cierre de la Fase 2`.

---

## Self-review (hecha)
- **Cobertura del diseño (Fase 2):** A1 → T2; A5 → T3–T5 (publicaciones, comentarios, foros, favoritos, apuntes); contenido queda como decisión explícita (T6); B6 (pruebas por rol en paralelo) → guardia y matrices de T2–T5. Hallazgo nuevo de T1 (escalada de perfil) añadido por prioridad.
- **Consistencia:** `Propiedad::{esAdministrador, esAutorOAdmin, exigir, oid}` se define en T3 y solo se consume en T4–T5; alias `autenticado` definido y usado en T2.
- **Dependencias:** T2 antes que T3–T5 (sesión garantizada); T3 antes que T4–T5; T1 es independiente y va primero por gravedad.
- **Riesgo conocido:** bloquear un flujo legítimo del frontend; se mitiga en T2 Step 1 y T6 Step 2.
