# Fase 9D — Tareas en segundo plano y deuda de 9A–9C Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Cerrar N6 con una cola de tareas en segundo plano (PDF de apuntes y vectorización de contenido nuevo) y saldar los menores diferidos de 9A–9C.

**Architecture:** No hay base SQL (solo MongoDB), así que el `QUEUE_CONNECTION=database` de Laravel no sirve. Se añade una cola propia mínima sobre una colección `tareas` (reclamo atómico con `findOneAndUpdate`, reintentos, estado consultable), procesada por `php artisan tareas:procesar` (programada cada minuto con el Scheduler). Con `TAREAS_SEGUNDO_PLANO=false` (por defecto) cada tarea se ejecuta en línea y la app se comporta como al cierre de la 9C-2.

**Tech Stack:** Laravel 12, `mongodb/mongodb`, barryvdh/dompdf, Vue 3 + Pinia, PHPUnit, `node --test`, Playwright.

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` §9 (N6) y la decisión del responsable de 2026-12-09: 9D = «Colas + deuda de 9A–9C» (sin Sanctum: se mantiene la decisión de 9A).

## Global Constraints

- Toda mejora es aditiva, con bandera en `.env` y apagada por defecto; con la bandera apagada el comportamiento observable es el de la 9C-2.
- Nunca tocar la base real `ped_biblioteca`. Pruebas: `ped_biblioteca_test`; E2E y manuales: `ped_biblioteca_dev`.
- Pint exige finales de línea LF; no usar `git stash`. Larastan nivel 6 con baseline (no añadir errores).
- Contrato `/api/v1`: toda ruta nueva se documenta en `docs/api/openapi.yaml` (`ContratoApiTest` lo exige) y usa `autenticado`; los errores son problem+json.
- Respuestas y textos en español con ortografía correcta. Sin push, sin tocar `.env`; un solo commit al cerrar la fase, con el trailer `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`.

## Review Focus

- Dos procesos `tareas:procesar` simultáneos no deben ejecutar la misma tarea dos veces (reclamo atómico; probado con dos reclamos seguidos).
- Una tarea que lanza excepción no tumba el procesador ni se pierde: reintenta hasta `TAREAS_INTENTOS` y queda `fallida` con el mensaje (sin trazas ni rutas).
- Un proceso que muere a media tarea la deja `en_proceso`: pasado `TAREAS_CADUCIDAD` segundos vuelve a `pendiente`.
- Un usuario nunca ve ni descarga la tarea o el PDF de otro (404 y no 403, para no revelar existencia).
- El nombre del PDF no es adivinable y nunca puede apuntar fuera de `storage/app/pdf` (`../`, rutas absolutas, otro prefijo de usuario).
- Con la bandera apagada, `POST /apuntes/pdf` sigue respondiendo en línea.

---

## File Structure

- `config/tareas.php` — banderas y límites (`segundo_plano`, `intentos`, `caducidad`, `retencion_pdf`).
- `app/Repositories/TareaRepositorio.php` — colección `tareas`: crear, reclamar atómicamente, completar, fallar, liberar caducadas, purgar.
- `app/Services/TareasService.php` — `encolar`, `estado`, registro de manejadores y `procesarUna()`; ejecuta en línea si la bandera está apagada.
- `app/Console/Commands/TareasProcesar.php` — bucle del procesador (`--una`, `--max=`).
- `app/Tareas/GenerarPdfApunte.php`, `app/Tareas/VectorizarContenido.php` — manejadores (`__invoke(array $datos): array`).
- `app/Http/Controllers/Api/V1/TareasController.php` — `GET /tareas/{id}`.
- `app/Services/VectorizacionService.php` — lógica extraída de `BusquedaVectorizar` para compartirla con el manejador.
- Modificados: `ApuntesService`, `ApuntesController`, `ContenidoService`, `BusquedaVectorizar`, `NovedadesService`, `RespuestaPublicacionRepositorio`, `routes/api_v1.php`, `routes/console.php`, `docs/api/openapi.yaml`, `.env.example`, `resources/js/components/listaApuntes.vue`, `resources/js/services/usuario.js`, `.github/workflows/ci.yml`, README y `DOCUMENTACION_MEJORAMIENTO/`.

---

### Task 1: Cola de tareas en Mongo y procesador

**Files:**
- Create: `config/tareas.php`, `app/Repositories/TareaRepositorio.php`, `app/Services/TareasService.php`, `app/Console/Commands/TareasProcesar.php`
- Modify: `routes/console.php`, `.env.example`
- Test: `tests/Feature/TareasTest.php`

**Interfaces:**
- Produces:
  - `TareaRepositorio::crear(string $tipo, array $datos, string $idUsuario): string` (id), `reclamar(): ?object` (atómico: `pendiente`→`en_proceso`, suma 1 a `intentos`), `completar(string $id, array $resultado): void`, `fallar(string $id, string $mensaje, bool $definitiva): void`, `liberarCaducadas(int $segundos): int`, `purgar(int $dias): int`, `deUsuario(string $id, string $idUsuario): ?object`.
  - `TareasService::registrar(string $tipo, callable $manejador): void`, `encolar(string $tipo, array $datos, string $idUsuario): array{id: string, estado: string, resultado: ?array}`, `estado(string $id, string $idUsuario): array{id: string, tipo: string, estado: string, resultado: ?array, error: ?string}` (lanza `NoEncontrado` si no es del usuario), `procesarUna(): bool` (true si ejecutó una).
  - Estados: `pendiente`, `en_proceso`, `completada`, `fallida`.
  - Config: `tareas.segundo_plano` (`TAREAS_SEGUNDO_PLANO`, false), `tareas.intentos` (`TAREAS_INTENTOS`, 3), `tareas.caducidad` (`TAREAS_CADUCIDAD`, 300), `tareas.retencion_dias` (`TAREAS_RETENCION_DIAS`, 7).
- Consumes: `Repositorio::col()`, `Conexion`, excepción `NoEncontrado` existente.

- [ ] **Step 1: Write the failing tests** in `tests/Feature/TareasTest.php` (usa `UsaMongoDePrueba`): `test_encolar_con_bandera_apagada_ejecuta_en_linea_y_devuelve_completada`; `test_encolar_con_bandera_encendida_deja_pendiente_y_procesarUna_la_completa`; `test_dos_reclamos_seguidos_no_devuelven_la_misma_tarea`; `test_un_manejador_que_falla_reintenta_y_queda_fallida_tras_los_intentos_con_mensaje_sin_traza`; `test_una_tarea_en_proceso_caducada_vuelve_a_pendiente`; `test_estado_de_tarea_ajena_lanza_NoEncontrado`; `test_comando_tareas_procesar_max_procesa_solo_ese_numero`; `test_purgar_borra_solo_completadas_antiguas`.
- [ ] **Step 2: Run** `vendor/bin/phpunit --filter TareasTest`. Expected: FAIL (clases inexistentes).
- [ ] **Step 3: Implement** `config/tareas.php`, `TareaRepositorio` (documento `{tipo, datos, id_usuario, estado, intentos, resultado, error, creada, actualizada}`; `reclamar` con `findOneAndUpdate` ordenado por `creada` y `returnDocument: after`), `TareasService` (manejadores en un arreglo; errores guardan solo `$e->getMessage()` acotado a 200 caracteres) y `TareasProcesar` (`tareas:procesar {--una} {--max=0} {--espera=5}`: libera caducadas, purga y procesa en bucle; sin `--una` duerme `--espera` s cuando no hay trabajo y termina tras 55 s para encajar con el Scheduler).
- [ ] **Step 4: Programar** en `routes/console.php`: si `config('tareas.segundo_plano')`, `Schedule::command('tareas:procesar --una --max=20')->everyMinute()->withoutOverlapping()`. Añadir `TAREAS_*` a `.env.example`.
- [ ] **Step 5: Run** `vendor/bin/phpunit --filter TareasTest`. Expected: PASS.

---

### Task 2: PDF de apuntes privado, con nombre único y en segundo plano opcional

**Files:**
- Create: `app/Tareas/GenerarPdfApunte.php`, `app/Http/Controllers/Api/V1/TareasController.php`
- Modify: `app/Services/ApuntesService.php`, `app/Http/Controllers/Api/V1/ApuntesController.php`, `routes/api_v1.php`, `docs/api/openapi.yaml`, `resources/js/components/listaApuntes.vue`, `resources/js/services/usuario.js`, `routes/console.php`, `tests/Feature/V1/BibliotecaPersonalTest.php`
- Test: `tests/Feature/V1/PdfApuntesTest.php`, `tests/E2E/apuntes-pdf.spec.js`

**Interfaces:**
- Consumes: `TareasService::encolar/estado`, `ApuntesService::propio` (privado: se reutiliza dentro de la misma clase).
- Produces:
  - `POST /api/v1/apuntes/pdf` — bandera apagada: `200` con el nombre del archivo (como hoy, pero único: `apunte_<idUsuario>_<uuid>.pdf`); bandera encendida: `202` con `{id, estado}`.
  - `GET /api/v1/tareas/{id}` — `{id, tipo, estado, resultado, error}`; `404` problem+json si no es del usuario.
  - `GET /api/v1/apuntes/pdf/{archivo}` — descarga `application/pdf` solo del dueño (el nombre debe cumplir `^apunte_<idUsuarioActual>_[0-9a-f-]{36}\.pdf$`); `404` en cualquier otro caso.
  - Los PDFs viven en `storage/app/pdf` (ya no en `public/pdfgenerados`); `ApuntesService::purgarPdf(int $dias): int` los borra pasados `tareas.retencion_dias`, programado a diario.

- [ ] **Step 1: Write the failing tests** en `PdfApuntesTest`: nombre único (dos exportaciones seguidas dan archivos distintos y ambos existen), el archivo no está bajo `public/`, descarga del dueño `200` con `Content-Type: application/pdf`, descarga por otro usuario `404`, `archivo` con `../` o de otro prefijo `404`, anónimo `401`, bandera encendida `202` y tras `tareas:procesar --una` `GET /tareas/{id}` da `completada` con el nombre, tarea ajena `404`, `purgarPdf` borra solo los antiguos. Ajustar `test_exportar_pdf_propio_devuelve_el_nombre_del_archivo` en `BibliotecaPersonalTest` al nuevo nombre y ubicación.
- [ ] **Step 2: Run** `vendor/bin/phpunit --filter PdfApuntesTest`. Expected: FAIL.
- [ ] **Step 3: Implement** `GenerarPdfApunte` (usa `ApuntesService`; devuelve `['archivo' => nombre]`), cambiar `ApuntesService::exportarPdf` a guardar en `storage/app/pdf` con nombre único y a delegar en `TareasService`, `ApuntesController::exportarPdf` (200 o 202) y `descargarPdf`, `TareasController::mostrar`, rutas bajo `autenticado`, y `purgarPdf` en el Scheduler diario. Documentar las 2 rutas nuevas en `openapi.yaml`.
- [ ] **Step 4: Implement el cliente** en `usuario.js` (`estadoTarea(id)`) y `listaApuntes.vue`: con `202` sondea `/tareas/{id}` cada 1,5 s (máx. 60 s, con mensaje «Generando PDF…» ya existente) y muestra el PDF en el `<embed>` desde `/api/v1/apuntes/pdf/<archivo>`; con `200` usa el nombre directamente.
- [ ] **Step 5: E2E** `apuntes-pdf.spec.js`: el estudiante crea un apunte vía API, lo exporta desde la UI y el `<embed>` apunta a `/api/v1/apuntes/pdf/…`; otro perfil recibe `404` al pedir esa URL.
- [ ] **Step 6: Run** `vendor/bin/phpunit --filter "PdfApuntesTest|BibliotecaPersonalTest|ContratoApiTest"` y `npm run build && npx playwright test tests/E2E/apuntes-pdf.spec.js`. Expected: PASS.

---

### Task 3: Vectorizar el contenido nuevo en segundo plano

**Files:**
- Create: `app/Services/VectorizacionService.php`, `app/Tareas/VectorizarContenido.php`
- Modify: `app/Console/Commands/BusquedaVectorizar.php`, `app/Services/ContenidoService.php`, `.env.example`
- Test: `tests/Feature/VectorizacionTest.php`

**Interfaces:**
- Produces: `VectorizacionService::vectorizar(?int $soloId = null): array{hechos: int, omitidos: int, quitados: int}` (misma lógica que hoy: hash `md5(modelo|texto)`, lotes de 32, 1000 caracteres; con `$soloId` toca solo ese contenido); `VectorizarContenido::__invoke(array $datos): array` (`['id' => int]` → resultado de `vectorizar`).
- Consumes: `ProveedorIa`, `VectoresRepositorio`, `ContenidoRepositorio::paraVectorizar`, `TareasService::encolar`.
- Regla: `ContenidoService` encola `vectorizar` tras crear o editar un contenido solo si `config('ia.modelo_embeddings') !== ''` **y** `tareas.segundo_plano` está encendida; con la bandera apagada no hace nada (hoy la vectorización es un comando manual y así sigue). Si Ollama no responde la tarea falla y reintenta sin afectar al guardado del contenido.

- [ ] **Step 1: Write the failing tests**: `VectorizacionService` con un `ProveedorIa` falso (ya existe el patrón en `BuscadorSemanticoTest`): vectoriza solo el contenido pedido, no repite el que ya está al día, quita vectores de contenidos borrados; `ContenidoService::crear` con bandera encendida y modelo definido deja una tarea `vectorizar` pendiente, con bandera apagada no deja ninguna, y con el proveedor caído el guardado del contenido tiene éxito igualmente; el comando `busqueda:vectorizar` conserva su salida actual (pruebas existentes en verde).
- [ ] **Step 2: Run** `vendor/bin/phpunit --filter VectorizacionTest`. Expected: FAIL.
- [ ] **Step 3: Implement** extrayendo el cuerpo de `BusquedaVectorizar::handle` a `VectorizacionService` (el comando queda como envoltorio que imprime el resumen), el manejador y el encolado en `ContenidoService`; registrar los manejadores `generar_pdf` y `vectorizar` en `TareasService` desde `AppServiceProvider`.
- [ ] **Step 4: Run** `vendor/bin/phpunit --filter "VectorizacionTest|BusquedaVectorizar|BuscadorSemantico|TareasTest"`. Expected: PASS.

---

### Task 4: Tiempo real para comentarios de comunidad y E2E en el CI

**Files:**
- Modify: `app/Repositories/RespuestaPublicacionRepositorio.php`, `app/Repositories/PublicacionRepositorio.php`, `app/Services/NovedadesService.php`, `resources/js/components/miComunidad/miComunidad.script.js`, `.github/workflows/ci.yml`, `docs/api/openapi.yaml`, `README.md`
- Create: `app/Console/Commands/E2eSembrar.php`
- Test: `tests/Feature/NovedadesTest.php`, `tests/Feature/E2eSembrarTest.php`

**Interfaces:**
- Produces: `NovedadesService::resumen(...)` sube `comunidad` de `int` (total de publicaciones) a `int` que suma **publicaciones + comentarios + respuestas de comentarios** (`PublicacionRepositorio::totalComentarios(): int` con `$group`/`$sum` sobre `$size` de `comentarios`, y `RespuestaPublicacionRepositorio::total(): int`); el cliente sigue comparando un solo número, así que no cambia de contrato. `php artisan e2e:sembrar {--base=ped_biblioteca_dev}`: crea `estudiante@prueba.test`, `docente@prueba.test` y `admin@prueba.test` con las contraseñas de `tests/E2E/cuentas.js` (hash) reutilizando `Tests\Support\MongoPrueba::sembrarUsuarios` como referencia de forma; **se niega** si `--base` es `ped_biblioteca` o no termina en `_dev`/`_test`.
- Consumes: `NovedadesService`, `Contrasena` (hash), `Conexion`.

- [ ] **Step 1: Write the failing tests**: añadir un comentario o una respuesta cambia `comunidad` (y por tanto la huella); borrarlos también; `e2e:sembrar --base=ped_biblioteca` falla sin escribir nada; `e2e:sembrar --base=<test>` crea las 3 cuentas y es idempotente (ejecutarlo dos veces no duplica).
- [ ] **Step 2: Run** `vendor/bin/phpunit --filter "NovedadesTest|E2eSembrarTest"`. Expected: FAIL.
- [ ] **Step 3: Implement** los dos totales, el comando y el cambio del comentario en `miComunidad.script.js` si compara `comunidad` como «publicaciones» (debe recargar la lista cuando cambia el número).
- [ ] **Step 4: CI**: añadir un job `e2e` en `ci.yml` (Mongo 7 de servicio, PHP 8.2, Node 24, `npm ci`, `npm run build`, `php artisan e2e:sembrar --base=ped_biblioteca_dev`, `npx playwright install chrome`, `E2E_CANAL=chrome npx playwright test`); quitar el comentario «E2E pendiente». Documentar en el README (el YAML se revisa a mano: no se puede ejecutar GitHub Actions aquí).
- [ ] **Step 5: Run** `vendor/bin/phpunit` completo y, en local, `php artisan e2e:sembrar --base=ped_biblioteca_dev` seguido de `npx playwright test tests/E2E/tiemporeal.spec.js`. Expected: PASS.

---

### Task 5: Lote de i18n, medidas, documentación y cierre

**Files:**
- Modify: componentes con textos sin migrar (los de mayor cantidad según `node scripts/textos_sin_traducir.mjs`), `resources/js/i18n/es.json`, `resources/js/i18n/en.json`, `README.md`, `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`
- Create: `DOCUMENTACION_MEJORAMIENTO/INFORME_COLAS_Y_DEUDA_FASE_9D.md`
- Test: `tests/JS/i18n.test.mjs` (existente: paridad de claves es/en)

- [ ] **Step 1: Migrar a i18n** los 5 archivos con más textos del listado (`node scripts/textos_sin_traducir.mjs` ordena por cantidad), con claves en `es.json` y `en.json`; `npm run test:js` debe mantener la paridad. Medir el total antes y después; la meta es bajar de 796 textos al menos un 25 %.
- [ ] **Step 2: Medir** y anotar en el informe: PDF en línea vs en segundo plano (tiempo de respuesta de `POST /apuntes/pdf`, 10 muestras), latencia hasta `completada` con el procesador por minuto, memoria pico de `tareas:procesar`, `public/pdfgenerados` ya sin archivos nuevos.
- [ ] **Step 3: Suites completas**: `vendor/bin/phpunit`, `composer lint`, `composer analyse`, `npm run tipos`, `npm run test:js`, `npm run build && npx playwright test`. Expected: todo en verde, sin errores nuevos en la baseline de Larastan.
- [ ] **Step 4: Documentar**: sección en el README (qué hace cada bandera, cómo arrancar el procesador: `php artisan tareas:procesar` o `schedule:work`/cron `* * * * * php artisan schedule:run`; el PDF ya no es público; E2E en CI), entrada «Fase 9D» en `REGISTRO_CAMBIOS.md` con decisiones («Laravel Queue no se usa: no hay SQL; Sanctum sigue inactivo») y abiertos (iconos PWA siguen de 142 px: requieren un logo en alta resolución del cliente; p95 de búsqueda y `uso(30)` quedan como estaban; CI de E2E sin ejecutar en GitHub; 2FA y `docker compose` sin verificar por falta de Docker).
- [ ] **Step 5: Autorevisión** del diff completo contra el spec y las rulings del ledger, y commit único `feat(operacion): Fase 9D de tareas en segundo plano y deuda` con el trailer; sin push.
