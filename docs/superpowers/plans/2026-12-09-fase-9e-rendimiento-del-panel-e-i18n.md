# Fase 9E — Panel de estadísticas eficiente, i18n restante y operación de la cola Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Saldar la deuda técnica que queda tras la 9D: el panel de administración carga toda `busquedas_globales` en memoria, `uso(30)` no llega a su meta, quedan 507 textos sin i18n y la cola no avisa cuando nadie la procesa.

**Architecture:** Sin funciones nuevas para el usuario final. (1) `EstadisticasService::calcularEstadisticas` y `mapaCalor` pasan a agregaciones de Mongo con salida idéntica, protegidas por una prueba de caracterización escrita antes del cambio. (2) Se prueba un índice cubriente para `uso()` y solo se conserva si mide mejor. (3) Segundo lote de i18n con el script de migración de plantillas y los literales de los `.script.js`. (4) `tareas:estado` y un aviso en el log del procesador.

**Tech Stack:** Laravel 12, `mongodb/mongodb`, PHPUnit, Vue 3 + vue-i18n, `node --test`, Playwright.

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` §9 (N12, N14, N6) y los «abiertos» de `REGISTRO_CAMBIOS.md` tras las fases 9C-1, 9C-2 y 9D.

## Global Constraints

- Sin cambios visibles: las respuestas de `GET /api/v1/estadisticas` y `GET /api/v1/estadisticas/uso` conservan su forma (`ContratoApiTest` y la pantalla `/estadisticas` siguen en verde).
- Nunca tocar `ped_biblioteca`. Mediciones y pruebas en `ped_biblioteca_test` (`scripts/bench_uso.php` ya se niega en otras bases); E2E en `ped_biblioteca_dev`.
- Pint exige LF (no usar `git stash`); Larastan nivel 6 con baseline sin errores nuevos.
- Una mejora de rendimiento se conserva solo si la medición (mediana de 5 corridas, mismos datos) mejora; si no, se revierte y queda anotada como intento descartado.
- Textos y ortografía en español. Un solo commit al cerrar la fase con `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`; sin push, sin tocar `.env`.

## Review Focus

- Registros de `busquedas_globales` con `dia`, `fecha` o `texto_busqueda` ausentes, vacíos o con un formato distinto (`dia` es «lunes, 7 de diciembre de 2026»): el panel no debe fallar ni contarlos en un día o mes equivocado.
- Mayúsculas, tildes y signos en `texto_busqueda`: «Célula», «célula,» y «celula» no deben contar como la misma palabra si hoy no lo hacen (la salida actual es la referencia).
- Colección vacía: todas las listas salen con ceros y vacías, sin error.
- Una clave nueva de i18n que falte en `es.json` rompe la pantalla; una cadena con `{`, `}` o `@` mal escapada rompe el mensaje de vue-i18n.
- Con la cola apagada `tareas:estado` no debe dar alarma por «tareas pendientes» que nunca se procesarán.

---

## File Structure

- `app/Services/EstadisticasService.php` — `calcularEstadisticas` y `mapaCalor` por agregación (se extraen `porDiaSemana`, `porMes`, `palabrasMasBuscadas`).
- `app/Support/IndicesMongo.php` — posible índice cubriente (solo si mide mejor).
- `app/Console/Commands/TareasEstado.php`, `app/Console/Commands/TareasProcesar.php` — estado y aviso de cola atascada.
- `resources/js/**` y `resources/js/i18n/{es,en}.json` — segundo lote de i18n.
- `scripts/bench_panel.php` — medición antes/después del panel (como `bench_uso.php`).
- Documentación: README, `REGISTRO_CAMBIOS.md`, `INFORME_PANEL_I18N_FASE_9E.md`.

---

### Task 1: Panel de estadísticas por agregación (caracterización primero)

**Files:**
- Modify: `app/Services/EstadisticasService.php`
- Create: `scripts/bench_panel.php`
- Test: `tests/Feature/EstadisticasPanelTest.php`

**Interfaces:**
- Consumes: `Conexion::coleccion('busquedas_globales')`; documentos `{dia: "lunes, 7 de diciembre de 2026", fecha, texto_busqueda, …}`.
- Produces: la misma estructura de hoy en `EstadisticasService::detalle()`: `busquedas_agrupadas` (lista `{_id: dia, fecha, cantidad}` ordenada por `fecha`), `data_por_dia` (7 enteros, lunes→domingo), `data_por_dmes` (12 enteros, enero→diciembre), `palabras_mas_buscadas` (hasta 15 `{key, count}` de palabras de más de 3 letras ASCII, minúsculas, por cantidad descendente) y `mapaCalor` (sin cambios de forma).

- [ ] **Step 1: Write the characterization test** `EstadisticasPanelTest` que siembra en `busquedas_globales` unos 40 registros (todos los días de la semana, todos los meses, textos con tildes, mayúsculas, palabras de 3 letras, repetidas, vacías, y un registro sin `dia`) y afirma, contra la implementación **actual**, la salida completa de `detalle()` con valores calculados a mano para un subconjunto pequeño y legible (`data_por_dia`, `data_por_dmes`, las 3 primeras `palabras_mas_buscadas`, `busquedas_agrupadas` y `mapaCalor`); más `test_con_la_coleccion_vacia_todo_sale_en_ceros`.
- [ ] **Step 2: Run** `vendor/bin/phpunit --filter EstadisticasPanelTest`. Expected: PASS contra el código actual (es una prueba de caracterización; si algún caso falla, el valor esperado estaba mal calculado: corregirlo hasta reflejar lo que hace hoy el código).
- [ ] **Step 3: Medir el estado actual** con `scripts/bench_panel.php` (se niega fuera de bases `_test`; siembra 5.000 y 50.000 registros, mide `detalle()` sin caché, mediana de 5 corridas, y memoria pico). Anotar las cifras.
- [ ] **Step 4: Implement** `calcularEstadisticas` y `mapaCalor` con agregaciones (`$group` por `$dia`; conteos por día de la semana y por mes derivados del texto de `dia` con `$arrayElemAt`/`$split`; palabras con `$split`/`$unwind`/`$match`/`$group`/`$limit`), sin `find()->toArray()` sobre toda la colección; el filtro de palabras (`strlen > 3`, solo `[A-Za-z]`) debe quedar idéntico, aplicado en PHP sobre el resultado agrupado si la regla no se puede expresar fiel en la agregación. Un registro sin `dia` no cuenta en días ni meses.
- [ ] **Step 5: Run** `vendor/bin/phpunit --filter "EstadisticasPanelTest|EstadisticasUsoTest|ContratoApiTest"` y `scripts/bench_panel.php`. Expected: PASS y mediana y memoria mejores que en el paso 3; si no mejoran, revertir y anotar el intento descartado.

---

### Task 2: Índice cubriente para `uso()` (experimento medido)

**Files:**
- Modify: `app/Support/IndicesMongo.php` (solo si mejora), `scripts/bench_uso.php` (opción `--explain` que imprime el plan de las 3 agregaciones)
- Test: `tests/Feature/IndicesMongoTest.php` (si existe; si no, el caso entra en `EstadisticasUsoTest`)

**Interfaces:**
- Produces: si se conserva, `busquedas_globales` gana `fecha_texto` = `[['fecha' => 1, 'texto_busqueda' => 1, 'resultados' => 1]]` y `consultas_contenido` gana `fecha_curso` = `[['fecha' => 1, 'asignatura' => 1, 'grado' => 1, 'tipo' => 1, 'id_contenido' => 1]]`; ambos aparecen en el resultado de `mongo:indices`.

- [ ] **Step 1: Medir la línea base** `MONGO_DATABASE=ped_biblioteca_test php scripts/bench_uso.php 50000` (mediana de 5 corridas) y guardar el `explain` de cada agregación (¿usa `IXSCAN` de `fecha` y luego lee los documentos?).
- [ ] **Step 2: Añadir los índices**, correr `php artisan mongo:indices --base=ped_biblioteca_test` y repetir la medición.
- [ ] **Step 3: Decidir:** si la mediana baja al menos un 25 % se conserva (con su prueba: el índice existe tras `mongo:indices` y es idempotente); si no, revertir `IndicesMongo.php` y anotar «intento descartado» con las cifras. La meta de 200 ms con 50.000 registros se informa como cumplida o no; no se promete.
- [ ] **Step 4: Run** `vendor/bin/phpunit --filter "Indices|EstadisticasUso"`. Expected: PASS.

---

### Task 3: Segundo lote de i18n (plantillas y scripts)

**Files:**
- Modify: los 10 archivos con más textos según `node scripts/textos_sin_traducir.mjs` (hoy `miComunidad.vue`, `editarContenido.vue`, `agregarContenido.vue`, `filtro.vue`, `gestionDocente.vue`, `foro.vue`, `publicacion.vue`, `historial.vue`, `listaContenido.vue` y sus `.script.js`), `resources/js/i18n/es.json`, `resources/js/i18n/en.json`
- Test: `tests/JS/i18n.test.mjs` (existente: toda clave usada existe en `es.json`; `en` sin claves huérfanas)

**Interfaces:**
- Consumes: `$t('ns.clave')` en plantillas y `t('ns.clave')` de `resources/js/i18n/index.js` en scripts; el espacio `comun.*` de la 9D para textos repetidos (Nombre, Cerrar, Grupo N…).
- Produces: un espacio de nombres por pantalla (`comunidad`, `contenidoForm`, `filtro`, `gestionDocente`, `foro`, `historial`); `en.json` con inglés para `comun.*` y los textos de navegación, el resto cae al español.

- [ ] **Step 1: Migrar las plantillas** reutilizando el procedimiento de la 9D (texto entre etiquetas → `{{ $t('ns.clave') }}`, valores sin saltos de línea ni sangrías, omitir los textos con `=`, `&`, comillas o `` ` `` y revisarlos a mano).
- [ ] **Step 2: Migrar los literales de los `.script.js`** (`toastr`, `Swal`, mensajes de validación) a `t('ns.clave')` con parámetros `{n}` donde haya números; las cadenas con `{`, `}`, `@` o `|` se escapan según vue-i18n (`{'{'}`).
- [ ] **Step 3: Run** `npm run test:js`, `npm run tipos`, `npm run build` y `node scripts/textos_sin_traducir.mjs`. Expected: tests y build en verde; el total baja de 507 a 300 o menos (meta ≥ 40 %).
- [ ] **Step 4: Run** `npx playwright test` completo. Expected: PASS (las pruebas E2E recorren las pantallas migradas; una clave faltante se vería como texto crudo `ns.clave`, y `i18n.test.mjs` ya la detecta).

---

### Task 4: Estado de la cola y aviso de cola atascada

**Files:**
- Create: `app/Console/Commands/TareasEstado.php`
- Modify: `app/Repositories/TareaRepositorio.php`, `app/Console/Commands/TareasProcesar.php`
- Test: `tests/Feature/TareasEstadoTest.php`

**Interfaces:**
- Produces: `TareaRepositorio::resumen(): array{pendientes: int, en_proceso: int, fallidas: int, mas_antigua_s: ?int}` (`mas_antigua_s` = antigüedad en segundos de la pendiente más vieja, `null` si no hay); `php artisan tareas:estado` imprime una línea por estado y devuelve código `1` si hay pendientes de más de 300 s con la bandera encendida (cola atascada) o fallidas, `0` si todo está bien; con la bandera apagada imprime «Cola apagada (TAREAS_SEGUNDO_PLANO=false)» y devuelve `0`. `tareas:procesar` escribe un aviso `Log::warning('Cola atascada', …)` si al empezar hay pendientes de más de 300 s.

- [ ] **Step 1: Write the failing tests**: `resumen` con tareas en cada estado y sin tareas; `tareas:estado` devuelve 1 con una pendiente vieja y bandera encendida, 0 con la bandera apagada aunque haya pendientes, 1 con una fallida; el aviso de log se emite una vez por ejecución.
- [ ] **Step 2: Run** `vendor/bin/phpunit --filter TareasEstadoTest`. Expected: FAIL.
- [ ] **Step 3: Implement** `resumen` (conteos con `$group` por `estado` y `min(creada)` de las pendientes), el comando y el aviso.
- [ ] **Step 4: Run** `vendor/bin/phpunit --filter "TareasEstadoTest|TareasTest"`. Expected: PASS.

---

### Task 5: Medidas, documentación y cierre

**Files:**
- Modify: `README.md`, `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`
- Create: `DOCUMENTACION_MEJORAMIENTO/INFORME_PANEL_I18N_FASE_9E.md`

- [ ] **Step 1: Suites completas:** `vendor/bin/phpunit`, `composer lint`, `composer analyse`, `npm run tipos`, `npm run test:js`, `npm run build && npx playwright test`. Expected: todo en verde y sin errores nuevos en la baseline de Larastan.
- [ ] **Step 2: Informe** con las cifras antes/después del panel (mediana y memoria con 5.000 y 50.000 registros), el resultado del experimento de índices (conservado o descartado), los textos migrados (507 → N) y la meta de `uso(30)`.
- [ ] **Step 3: Documentar** `tareas:estado` en el README (usarlo en el monitoreo: código de salida 1 = revisar), la entrada «Fase 9E» en `REGISTRO_CAMBIOS.md` con decisiones y abiertos.
- [ ] **Step 4: Abiertos que se quedan, y por qué:** los iconos PWA de 142 px (**necesitan un logo en alta resolución del cliente**, no se puede inventar), el p95 de la búsqueda semántica con consulta nueva (~300 ms es la llamada a Ollama; las repetidas ya salen de la caché de 1 h), SSE solo con PHP-FPM/Apache, el job `e2e` del CI y Docker sin ejecutar, y el Markdown del asistente (el prompt exige HTML y el saneador ya lo limpia).
- [ ] **Step 5: Autorevisión** del diff completo y commit único `perf(panel): Fase 9E de panel de estadísticas, i18n y estado de la cola` con el trailer; sin push.

---

## Ampliación acordada (2026-12-09) y alcance de esta ejecución

Se suman al plan, como tareas 6–10 (el cierre sigue siendo el último paso):

- **T6 — Guardia de SSE:** con `PHP_SAPI === 'cli-server'` `GET /api/v1/eventos` responde 404 aunque `TIEMPO_REAL_SSE=true` y `/sesion` no anuncia `tiempo_real` (el cliente usa el sondeo). Prueba: con la bandera encendida bajo `cli-server` simulado, `/eventos` da 404 y `/sesion` no trae `tiempo_real`.
- **T7 — E2E contra base vacía (CI en local):** `tests/E2E/servidor.php` y `playwright.config.js` aceptan `E2E_BASE` (por defecto `ped_biblioteca_dev`; debe terminar en `_dev`); se crea `ped_ci_dev`, se corre `e2e:sembrar --base=ped_ci_dev` y `npx playwright test`; lo que falle por datos ausentes se arregla sembrando lo mínimo en la propia prueba o en `e2e:sembrar`.
- **T8 — E2E de 2FA:** tercer servidor `php -S` en el puerto +2 con `AUTH_2FA=true`; el test activa el segundo factor por API, calcula el TOTP en el propio test (RFC 6238, SHA-1, 30 s) e inicia sesión desde el modal con el campo `codigo`.
- **T9 — `busqueda:calentar`**, **T10 — iconos PWA maskable** y el **inglés** de los textos migrados: *aplazados*.

**Se ejecuta ahora** (lo que puede afectar de verdad): T1 (panel), T4 (`tareas:estado`), T6, T7, T8 y el cierre. **Aplazados:** T2 (índices de `uso()`), T3 (segundo lote de i18n), T9, T10 e inglés; quedan descritos aquí para una fase posterior.
