# Fase 9B-1 — Búsqueda moderna (N1) y corrector integrado (N2): plan de implementación

> **Para agentes:** usar superpowers:executing-plans (ledger en `.superpowers/sdd/2026-12-07-fase-9b1-busqueda-y-corrector/progress.md`). Casillas `- [ ]`. Un commit al cerrar la fase con todo verificado (autorización vigente: sin push, nunca `.env`, nunca la base real `ped_biblioteca`).

**Meta:** que buscar en la biblioteca sea más relevante y mucho más liviano (índice de texto en español, fragmentos resaltados en vez del texto completo) y que corregir lo escrito deje de depender del servicio Python externo (lento, no determinista y con 15,9 % de falsos positivos según `ANALISIS_CORRECTOR.md`). Todo aditivo, detrás de banderas; con ambas apagadas la app responde exactamente igual que hoy.

**Arquitectura:**
- N1: un índice de texto de MongoDB (`default_language: spanish`, insensible a tildes y con raíces) sobre `contenido_busqueda` ordena por relevancia; `CatalogoService` conserva su camino actual y usa el nuevo solo con `BUSQUEDA_MODERNA=true`. El servidor entrega `parrafo` ya recortado y resaltado y deja de enviar `contenido_texto` completo.
- N2: `Corrector` en PHP con un índice SQLite de «borrados» (SymSpell, distancia ≤ 2) construido desde la colección `palabras` y el vocabulario del catálogo; política conservadora (lista blanca, sin reemplazo en empate). Endpoint `POST /api/v1/corregir` activo solo con `CORRECTOR_INTERNO=true`; el cliente lo prefiere y, si responde 404, usa el servicio externo de hoy.

**Stack:** MongoDB `$text`, PHP 8.2 + `pdo_sqlite`, Laravel 12, Vue 3, PHPUnit, Playwright.

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` §9 (N1, N2); datos y recomendación de `DOCUMENTACION_MEJORAMIENTO/ANALISIS_CORRECTOR.md` §10. Alcance confirmado por el responsable: **N1 + N2 ahora; N3 (asistente) y N4 (semántica) en un 9B-2 con Ollama local como proveedor base**.

## Restricciones globales
- Suites en verde en cada tarea: `vendor/bin/phpunit` (342), `npm run test:js` (4), `npm run build && npx playwright test` (21), `composer lint`, `composer analyse`.
- Banderas en `.env`/`.env.example`: `BUSQUEDA_MODERNA=false`, `CORRECTOR_INTERNO=false`. Apagadas = respuestas idénticas a las actuales (prueba de regresión por consulta).
- Mediciones y pruebas con datos reales **solo sobre una copia**: restaurar el respaldo ya existente `storage/app/respaldos/ped_biblioteca-20261207-140728` en `ped_biblioteca_copia_test` (`mongo:restaurar … --base=ped_biblioteca_copia_test`); jamás leer ni escribir `ped_biblioteca`. La copia se elimina al cerrar.
- Todo texto del corrector/búsqueda llega como dato: sin interpretar HTML ni regex del usuario; fragmentos escapados antes de resaltar.
- Fuera de la fase: asistente IA, búsqueda semántica, cambios visuales.

## Review Focus
- El índice de texto no pierde resultados que hoy sí aparecen: toda consulta del conjunto de referencia (`tests/fixtures/consultas_busqueda.txt`) que hoy devuelve resultados sigue devolviendo al menos uno con la bandera encendida.
- Buscar sin tildes o con otra flexión (`celula`/`célula`, `plantas`/`planta`) encuentra lo mismo, y los filtros asignatura/grado y la paginación siguen siendo exactos (sin duplicados entre páginas, total coherente).
- El fragmento resaltado nunca ejecuta HTML del contenido: `<script>`/`<img onerror>` guardados en `contenido_texto` salen escapados; el resaltado solo añade `<mark>`.
- El corrector no altera consultas correctas del catálogo (títulos, autores, lugares, nombres propios, siglas) y es **determinista**: la misma entrada da siempre la misma salida; un texto enorme o con miles de palabras se rechaza/acota (nada de coste lineal sin tope).
- Con `CORRECTOR_INTERNO` apagada el cliente se comporta exactamente como hoy (servicio externo), y si el índice SQLite no existe el endpoint responde `503` claro, no `500`.

## Tareas

### T1 — Línea base sobre una copia
**Archivos:** `tests/fixtures/consultas_busqueda.txt` (nuevo, ~40 consultas), `scripts/bench_busqueda_real.php` (nuevo), `DOCUMENTACION_MEJORAMIENTO/INFORME_BUSQUEDA_FASE_9B1.md` (nuevo).
- [ ] Restaurar el respaldo `ped_biblioteca-20261207-140728` en `ped_biblioteca_copia_test`; comprobar conteos del `manifiesto.json` (contenido_busqueda 2.657, palabras 96.080).
- [ ] Escribir el conjunto de consultas de referencia (una por línea: palabras sueltas, frases, con y sin tilde, plurales, con errores, nombres propios, una sin resultados).
- [ ] `scripts/bench_busqueda_real.php`: con `MONGO_DATABASE=ped_biblioteca_copia_test`, ejecuta cada consulta por `CatalogoService::buscar(...)` y guarda `storage/app/bench/base-9b1.json` (ids de resultados en orden, bytes de la respuesta serializada, ms). Se niega a correr si la base no termina en `_copia_test` o `_test`.
- [ ] Registrar en el informe: p50/p95 de latencia, bytes por página de 10 y cuántas consultas devuelven 0 resultados hoy.

### T2 — Índice de texto y búsqueda por relevancia (N1)
**Archivos:** `app/Support/IndicesMongo.php`, `app/Repositories/ContenidoRepositorio.php`, `app/Services/CatalogoService.php`, `config/busqueda.php` (nuevo), `.env.example`, `tests/Feature/BusquedaModernaTest.php` (nuevo), `tests/Feature/IndicesMongoTest.php`.
- [ ] `IndicesMongo::LISTA['contenido_busqueda']['texto'] = [['titulo' => 'text', 'contenido_texto' => 'text'], ['weights' => ['titulo' => 10, 'contenido_texto' => 1], 'default_language' => 'spanish', 'name' => 'texto']]`; `IndicesMongo::crear()` ya acepta opciones. Prueba: `mongo:indices` crea `texto` y es idempotente.
- [ ] `ContenidoRepositorio::porRelevancia(string $texto, string $asignatura, string $grado, int $saltar, int $limite): array` — `$text: {$search}` + filtros de `filtros()`, orden `{score: {$meta: 'textScore'}, id: 1}` (el `id` desempata y da paginación estable), proyección sin `imagen` ni `contenido_texto`, y `contarPorRelevancia(...)` con el mismo filtro. Devuelve cada resultado envuelto en `contenido_busqueda` como hoy.
- [ ] `CatalogoService::buscarContenido`: si `config('busqueda.moderna')` → usa `porRelevancia`; si da 0 resultados cae al camino actual (`buscarPorPalabras`) para no perder nada; apagada → camino actual intacto. `total()` análogo.
- [ ] Pruebas (datos sembrados con `MongoPrueba`): título pesa más que cuerpo; `celula` encuentra «Célula»; `plantas` encuentra «planta»; filtros asignatura/grado; dos páginas consecutivas no repiten ids y su unión = primeras 20 de una sola consulta; bandera apagada = resultados idénticos a los de antes (comparar con el camino antiguo sobre los mismos datos); entrada con operadores de `$text` (`"frase" -excluir`) se trata como texto literal (se escapan comillas y guiones).
- [ ] Medición sobre la copia: `mongo:indices --base=ped_biblioteca_copia_test`, repetir el benchmark con la bandera encendida; **cobertura**: toda consulta con resultados en la línea base los mantiene (≥ 1 resultado). Anotar diferencias de orden en el informe.

### T3 — Fragmentos resaltados y respuesta liviana (N1)
**Archivos:** `app/Support/Fragmento.php` (nuevo), `app/Services/CatalogoService.php`, `resources/js/components/resultadoBusqueda.vue`, `docs/api/openapi.yaml`, `tests/Unit/FragmentoTest.php` (nuevo), `tests/Feature/BusquedaModernaTest.php`.
- [ ] `Fragmento::de(string $texto, string $consulta, int $largo = 240): string` — HTML seguro: busca el primer término (sin tildes, sin mayúsculas) en `$texto`, recorta ~`$largo` caracteres alrededor sin cortar palabras (añade `…`), **escapa con `e()`** y luego envuelve las coincidencias en `<mark>…</mark>`. Pruebas: recorte alrededor del término; coincidencia sin tilde resalta la palabra con tilde; `<script>alert(1)</script>` y `<img src=x onerror=…>` salen como texto escapado; texto vacío → cadena vacía; ningún término → primeros `$largo` caracteres.
- [ ] Con la bandera encendida cada resultado trae `parrafo` = `Fragmento::de(...)` y `contenido_busqueda` **sin** `contenido_texto`. Nota: el servidor necesita el texto para armar el fragmento, así que lo lee de Mongo pero no lo serializa. Prueba: la respuesta no contiene `contenido_texto` y pesa ≤ 15 % de la de la línea base en la copia.
- [ ] Cliente: `resultadoBusqueda.vue` deja de recortar/resaltar `parrafo` por su cuenta cuando ya viene `<mark>` (conservar el camino actual si no hay `<mark>`); sigue usando `$sanear` (DOMPurify permite `mark`). `openapi.yaml`: documentar `parrafo` y la ausencia de `contenido_texto` con la bandera.
- [ ] E2E: la búsqueda del humo (`tests/E2E/busqueda.spec.js`) sigue verde con la bandera apagada; añadir un caso con la bandera encendida que compruebe un `<mark>` visible (el servidor E2E se lanza con `BUSQUEDA_MODERNA=true` mediante variable de entorno de la prueba).

### T4 — Corrector integrado (N2)
**Archivos:** `app/Support/Corrector/IndiceCorrector.php`, `app/Support/Corrector/Corrector.php`, `app/Console/Commands/CorrectorConstruir.php`, `app/Http/Controllers/Api/V1/CorrectorController.php`, `app/Http/Requests/CorregirRequest.php`, `routes/api_v1.php`, `config/busqueda.php`, `docs/api/openapi.yaml`, pruebas `tests/Unit/CorrectorTest.php`, `tests/Feature/CorrectorApiTest.php`, `tests/Fixtures/corrector_pares.tsv`.
- [ ] `php artisan corrector:construir {--base=}`: lee la colección `palabras` (campo `palabra`), añade el vocabulario del catálogo (palabras de `titulo` y `contenido_texto` de `contenido_busqueda`, con su frecuencia) y la lista blanca (palabras con mayúscula inicial en títulos, `tema`, lugares) y escribe `storage/app/corrector/indice.sqlite` con tablas `palabras(palabra TEXT PRIMARY KEY, frecuencia INTEGER, protegida INTEGER)` y `borrados(borrado TEXT, palabra TEXT)` + índice sobre `borrado` (SymSpell, distancia 2, solo palabras de 4+ letras). Idempotente (reconstruye el archivo de forma atómica: escribe a `.tmp` y renombra). Prueba con un puñado de palabras sembradas.
- [ ] `Corrector::__construct(IndiceCorrector $indice)`; `Corrector::corregir(string $texto): array{texto_corregido: string, cambios: array<int, array{original: string, sugerencias: array<int, string>, aplicado: bool}>}`. Reglas, cada una con prueba: (1) palabra conocida, protegida, de menos de 4 letras, con dígitos o con mayúscula fuera de inicio de frase → intacta; (2) candidatos a distancia Damerau ≤ 2 (≤ 1 si la palabra tiene ≤ 5 letras), ordenados por distancia, luego frecuencia, luego orden alfabético (determinista); (3) `aplicado = true` y reemplazo solo si hay un único mejor candidato a distancia 1 o uno claramente más frecuente; en empate no se reemplaza y se devuelven hasta 5 `sugerencias`; (4) se conserva espacios, puntuación y mayúscula inicial; (5) tope: ≤ 200 caracteres y ≤ 12 palabras, si no `422`.
- [ ] Prueba de calidad con `tests/Fixtures/corrector_pares.tsv` (~100 errores típicos de escolares: omisión, duplicación, transposición, b/v, s/c/z, h, ll/y, tildes; objetivo en `palabras` sembrada): top-1 ≥ 70 %, top-3 ≥ 85 %, y **ninguna** de 50 consultas correctas del catálogo (`consultas_busqueda.txt`) alterada con `aplicado = true`. Determinismo: 20 ejecuciones idénticas.
- [ ] `POST /api/v1/corregir {texto}` (público como la búsqueda; `throttle:60,1`): `404` si `CORRECTOR_INTERNO=false`, `503` problem+json si no existe `indice.sqlite`, `200 {texto_corregido, cambios}`. Documentar en `openapi.yaml`; clasificar en `ContratoApiTest` como pública.
- [ ] Medición sobre la copia: construir el índice real de la copia, latencia p50/p95 de 1–6 palabras con 0, 1 y 2 errores (meta: p95 < 50 ms; el servicio Python tarda ~1 s), tamaño del archivo, tiempo de construcción.

### T5 — «¿Quisiste decir…?» en el cliente
**Archivos:** `resources/js/services/busqueda.js`, `resources/js/components/resultadoBusqueda.vue`, `resources/js/components/imagenes.vue`, `tests/E2E/busqueda.spec.js`, `resources/js/services/busqueda.test.js` (nuevo, `npm run test:js`).
- [ ] `corregirCadena(texto)`: primero `POST /api/v1/corregir`; si responde `404` (bandera apagada) o falla la red, usa el servicio externo actual sin cambios. Con la respuesta interna devuelve la misma forma de hoy (`{data: {cadena, corregido, success}}`) y además `sugerencias`.
- [ ] Interfaz: cuando hay `cambios` sin `aplicado` (empate) o cuando la búsqueda no devuelve nada y existen sugerencias, mostrar «¿Quisiste decir **x**?» como enlace que repite la búsqueda; el reemplazo automático solo ocurre con `aplicado = true`. Sin cambios visuales fuera de esa línea.
- [ ] Pruebas JS con `axios` simulado: interno 200 aplicado; interno 404 → externo; interno de red caída → externo; texto igual → `corregido: false`.
- [ ] E2E (servidor con ambas banderas encendidas y el índice construido en `ped_biblioteca_dev` por el `globalSetup`, o prueba omitida con `test.skip` si no existe el índice): escribir una palabra mal escrita y ver la sugerencia.

### T6 — Cierre
**Archivos:** `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`, `DOCUMENTACION_MEJORAMIENTO/INFORME_BUSQUEDA_FASE_9B1.md`, `README.md`.
- [ ] Informe con tablas antes/después (latencia, bytes por página, resultados perdidos = 0, calidad del corrector, latencia del corrector) y los límites: calidad medida con errores sintéticos, no con consultas reales de estudiantes; **el servicio Python no se retira** hasta validar con uso real (la bandera `CORRECTOR_INTERNO` permite probar sin riesgo).
- [ ] README: banderas, `mongo:indices` (índice de texto, **tarda en construirse en la base real: ejecutarlo tras un respaldo**), `corrector:construir` (cuándo reconstruir: tras cargar contenido o palabras nuevas).
- [ ] Eliminar `ped_biblioteca_copia_test` y los archivos de `storage/app/bench`. Suites completas, lint y análisis; commit `feat(busqueda): Fase 9B-1` con el trailer; ledger final con «Rulings I made» y «Deferred minors».

## Autorrevisión
- Cobertura: N1 → T2/T3 (índice de texto en español, tildes/raíces, fragmentos); «¿quisiste decir?» → T4/T5; N2 → T4/T5; retirada del Python queda explícitamente fuera hasta validar con uso real (recomendación 3 del análisis).
- Firmas consumidas entre tareas: T3 usa `ContenidoRepositorio::porRelevancia` de T2; T5 usa `POST /api/v1/corregir` de T4; T4 y T2 comparten el conjunto `consultas_busqueda.txt` de T1.
- Riesgos: (1) el índice de texto en la base real es la única operación de escritura sobre datos reales y queda **fuera** de la ejecución del plan (solo se documenta); (2) `$text` solo admite un índice por colección y no hace subcadenas: por eso se conserva el camino actual como respaldo cuando da 0 resultados; (3) la calidad del corrector medida en laboratorio es optimista: de ahí la bandera y el respaldo al servicio actual.
