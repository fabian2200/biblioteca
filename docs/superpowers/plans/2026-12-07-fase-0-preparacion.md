# Fase 0 — Preparación Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Dejar un entorno seguro y verificable para mejorar BiblioPED: pruebas que corren contra una base Mongo aislada, configuración de Mongo por `.env`, respaldo comprobado de la base real, `gd` activo y documentación base real.

**Architecture:** La conexión Mongo (`ClaseConexion`, hoy con URL fija) pasa a leer `config/mongo.php`. `phpunit.xml` fuerza `MONGO_DATABASE=ped_biblioteca_test`; un arnés de pruebas (`MongoPrueba`) se niega a operar sobre cualquier base cuyo nombre no termine en `_test`. El respaldo se hace con un servicio PHP propio (`RespaldoMongo`, JSON Lines con BSON extendido) porque `mongodump` no está instalado.

**Tech Stack:** PHP 8.2, Laravel 12, PHPUnit 11, `mongodb/mongodb ^1.21` (servidor MongoDB 9.0.8 local), XAMPP en Windows.

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` (§5, Fase 0)

## Global Constraints

- Nunca ejecutar pruebas ni escrituras contra `ped_biblioteca` (base real, `mongodb://localhost:27017`); la base de prueba es `ped_biblioteca_test`.
- Nunca invocar rutas que escriben o migran (`/api/diccionario`, `limpiar-bd`, `copiar`, `migrar-*`, `insertar-*`) contra la base real (incidente 2026-12-04).
- No tocar `public/js/app.js` (tiene cambios locales de saltos de línea ajenos a este trabajo): `git add` siempre por rutas explícitas, nunca `git add -A`.
- Sin commits automáticos: cada paso «Commit» es una **propuesta**; se ejecuta solo con el OK del responsable. Mensaje en español, estilo `tipo(ámbito): resumen`, terminado con la línea `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`.
- Editar `C:\xampp\php\php.ini` es un cambio de sistema: pedir confirmación antes (Task 4).
- Comportamiento actual de la app intacto: esta fase no cambia respuestas HTTP.
- Datos ya verificados: el administrador se distingue por `tipo_registro == 'administrador'` (sin campo `estado`); docentes y estudiantes llevan `estado: 'Activo'`. La base real tiene 4 usuarios y 85.785 documentos en `diccionario`; `intruso@test.local` ya no existe (nada que borrar).

## Review Focus

- `.env` apuntando a la base real y la suite igual usa `ped_biblioteca_test` (cubierto en Task 2).
- Arnés invocado con una base que no termina en `_test`: debe negarse, no operar (Task 3).
- Login con correo inexistente o sin parámetros: respuesta `200` con código `0`, sin 500 (Task 5).
- Respaldo/restauración conserva tipos BSON (`ObjectId`, `UTCDateTime`) y UTF-8 con tildes y «ñ» (Task 6).
- Respaldar una base sin colecciones o restaurar sobre una base sin sufijo `_test` sin `--forzar`: error claro y sin efectos (Task 6).

---

## File Structure

| Archivo | Responsabilidad |
|---|---|
| `config/mongo.php` (crear) | `uri` y `database` desde `MONGO_URI` / `MONGO_DATABASE` |
| `app/Http/Controllers/conexion.php` (modificar) | `ClaseConexion` lee `config('mongo.*')` |
| `tests/Support/MongoPrueba.php` (crear) | Guardia `_test`, reinicio y siembra de datos de prueba |
| `tests/Concerns/UsaMongoDePrueba.php` (crear) | Trait que reinicia la base de prueba antes de cada test |
| `app/Support/RespaldoMongo.php` (crear) | Respaldo y restauración JSONL de una base |
| `app/Console/Commands/MongoRespaldar.php`, `MongoRestaurar.php` (crear) | Comandos delgados sobre `RespaldoMongo` |
| `tests/Unit/EntornoTest.php`, `tests/Feature/{ConfiguracionMongoTest,MongoPruebaTest,CaracterizacionFlujosTest,RespaldoMongoTest}.php` (crear) | Pruebas |
| `phpunit.xml`, `.env.example`, `README.md` (modificar) | Entorno de pruebas, variables, documentación |

---

### Task 1: Rama y línea base

**Files:** ninguno (solo git)

**Interfaces:**
- Produces: rama `mejoramiento/v2` con el diseño y este plan como único contenido nuevo.

- [ ] **Step 1: Crear la rama** — `git switch -c mejoramiento/v2` desde `main`. Expected: `Switched to a new branch`.
- [ ] **Step 2: Verificar el árbol** — `git status --short`. Expected: `M public/js/app.js` y `?? docs/` y nada más (ese `app.js` no se toca).
- [ ] **Step 3: Commit propuesto** — `git add docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md docs/superpowers/plans/2026-12-07-fase-0-preparacion.md`; mensaje `docs: diseño de mejoramiento v2 y plan de la Fase 0`. Después `git status --short` debe seguir mostrando `M public/js/app.js` sin staged.

---

### Task 2: Mongo por configuración y base de prueba forzada

**Files:**
- Create: `config/mongo.php`, `tests/Feature/ConfiguracionMongoTest.php`
- Modify: `app/Http/Controllers/conexion.php`, `phpunit.xml`, `.env.example`, `.env` (local, no versionado)

**Interfaces:**
- Produces: `config('mongo.uri'): string` (default `mongodb://localhost:27017`), `config('mongo.database'): string` (default `ped_biblioteca`); `ClaseConexion::$mongoDB` apunta a esa base.

- [ ] **Step 1: Escribir la prueba que falla** — `ConfiguracionMongoTest` (hace `require_once app_path('Http/Controllers/conexion.php')`):
  - `test_la_suite_usa_la_base_de_prueba`: `assertSame('ped_biblioteca_test', config('mongo.database'))`.
  - `test_la_conexion_usa_la_configuracion`: tras `new \App\Http\Controllers\ClaseConexion()`, `assertSame(config('mongo.database'), ClaseConexion::$mongoDB->getDatabaseName())`.
- [ ] **Step 2: Ver que falla** — `php artisan test --filter=ConfiguracionMongoTest`. Expected: FAIL (`config('mongo.database')` es `null`).
- [ ] **Step 3: Implementar** — `config/mongo.php` devolviendo `['uri' => env('MONGO_URI', 'mongodb://localhost:27017'), 'database' => env('MONGO_DATABASE', 'ped_biblioteca')]`; en `ClaseConexion::__construct` reemplazar la URL y el nombre fijos por `config('mongo.uri')` y `config('mongo.database')`. En `phpunit.xml` añadir `<env name="MONGO_DATABASE" value="ped_biblioteca_test"/>`.
- [ ] **Step 4: Variables de entorno** — añadir a `.env.example` un bloque `MONGO_URI=mongodb://localhost:27017` y `MONGO_DATABASE=ped_biblioteca`, `APP_NAME=BiblioPED` y `APP_DEBUG=false`; añadir **las dos variables Mongo con los valores reales actuales** al `.env` local (así la prueba demuestra que `phpunit.xml` gana sobre `.env`).
- [ ] **Step 5: Ver que pasa** — `php artisan test --filter=ConfiguracionMongoTest`. Expected: PASS (2 tests). Luego `curl` a `http://127.0.0.1:8000/api/info-colegio` con `php artisan serve` debe seguir respondiendo 200 (la app real sigue leyendo `ped_biblioteca`).
- [ ] **Step 6: Commit propuesto** — `feat(config): conexión Mongo por .env y base de prueba aislada`.

---

### Task 3: Arnés de pruebas seguro

**Files:**
- Create: `tests/Support/MongoPrueba.php`, `tests/Concerns/UsaMongoDePrueba.php`, `tests/Feature/MongoPruebaTest.php`

**Interfaces:**
- Consumes: `config('mongo.uri')`, `config('mongo.database')` (Task 2).
- Produces (`Tests\Support\MongoPrueba`, métodos estáticos):
  - `base(): \MongoDB\Database` — lanza `\RuntimeException` (mensaje con «_test») si el nombre configurado no termina en `_test`.
  - `reiniciar(): void` — elimina todas las colecciones de la base de prueba.
  - `sembrarUsuarios(): array` — inserta 3 usuarios y devuelve `['estudiante'|'docente'|'administrador' => ['_id'=>ObjectId, 'correo'=>string, 'password'=>string, 'tipo_registro'=>string]]`. Valores fijos: correos `estudiante@prueba.test`, `docente@prueba.test`, `admin@prueba.test`; contraseñas `Clave-Estudiante-1`, `Clave-Docente-1`, `Clave-Admin-1` (texto plano, como el sistema actual); estudiante y docente con `estado: 'Activo'`, administrador **sin** `estado`; todos con `nombre`, `imagen: 'avatar.png'`, `numero_comentarios: 0`.
  - `sembrarContenido(int $n = 3): void` — inserta `$n` documentos en `contenido_busqueda` con `id`/`id_contenido` 1..n, `tipo_contenido: 'N'`, `titulo: "Célula eucariota {i}"`, `titulo_sin_tilde: "Celula eucariota {i}"`, `contenido_texto` y `contenido_texto_sin_tilde` con la frase «La célula eucariota tiene núcleo» (con y sin tilde), `imagen: ''`, `modulo: 1`, `grado: '6'`, `asignatura: 'Ciencias'`.
- Produces (`Tests\Concerns\UsaMongoDePrueba`): `setUpUsaMongoDePrueba(): void` (Laravel lo invoca solo) que llama a `MongoPrueba::reiniciar()`.

- [ ] **Step 1: Escribir las pruebas que fallan** — `MongoPruebaTest`:
  - `test_el_guardia_rechaza_una_base_que_no_termina_en_test`: `config(['mongo.database' => 'ped_biblioteca'])`, `expectException(\RuntimeException::class)`, `MongoPrueba::base()`.
  - `test_reiniciar_deja_la_base_vacia`: insertar un documento en `muestra`, `reiniciar()`, `assertCount(0, iterator_to_array(MongoPrueba::base()->listCollections()))`.
  - `test_sembrar_usuarios_crea_uno_por_rol`: los 3 `tipo_registro` son `estudiante`, `docente`, `administrador` y el administrador no tiene `estado`.
- [ ] **Step 2: Ver que falla** — `php artisan test --filter=MongoPruebaTest`. Expected: FAIL (clase no existe).
- [ ] **Step 3: Implementar** `MongoPrueba` y el trait con las firmas de Interfaces (la guardia se evalúa antes de crear el cliente).
- [ ] **Step 4: Ver que pasa** — `php artisan test --filter=MongoPruebaTest`. Expected: PASS (3 tests). Comprobar que `usuarios` en `ped_biblioteca` sigue en 4.
- [ ] **Step 5: Commit propuesto** — `test: arnés Mongo aislado con guardia de base de prueba`.

---

### Task 4: Entorno — extensión gd y requisitos

**Files:**
- Create: `tests/Unit/EntornoTest.php`
- Modify: `C:\xampp\php\php.ini` (fuera del repo; **pedir confirmación**)

**Interfaces:** ninguna.

- [ ] **Step 1: Escribir la prueba que falla** — `EntornoTest::test_extensiones_requeridas_cargadas`: para cada una de `mongodb`, `gd`, `mbstring`, `fileinfo`, `zip`, `curl`, `openssl`, `assertTrue(extension_loaded($ext), $ext)`.
- [ ] **Step 2: Ver que falla** — `php artisan test --filter=EntornoTest`. Expected: FAIL en `gd`.
- [ ] **Step 3: Activar `gd`** — con confirmación del responsable, cambiar la línea 931 de `C:\xampp\php\php.ini` de `;extension=gd` a `extension=gd` (`php_gd.dll` ya existe en `C:\xampp\php\ext`).
- [ ] **Step 4: Ver que pasa** — `php -m` lista `gd` y `php artisan test --filter=EntornoTest` pasa.
- [ ] **Step 5: Commit propuesto** — `test: comprobación de extensiones PHP requeridas`.

---

### Task 5: Caracterización de los flujos que deben sobrevivir

**Files:**
- Create: `tests/Feature/CaracterizacionFlujosTest.php` (usa `UsaMongoDePrueba`)

**Interfaces:**
- Consumes: `MongoPrueba::sembrarUsuarios()`, `MongoPrueba::sembrarContenido()`, `UsaMongoDePrueba` (Task 3).

Fijan el comportamiento **actual y legítimo** (no los defectos conocidos) para que las fases 1–5 no bloqueen a usuarios legítimos. Se ejecutan primero y deben pasar sin cambiar código; si la forma real de una respuesta difiere de la descrita, fijar lo observado.

- [ ] **Step 1: Escribir las pruebas** —
  - `test_login_correcto_por_rol` (3 casos: estudiante, docente, administrador): `postJson('/api/login', ['correo'=>…, 'password'=>…])` → `200`, el JSON es `[ "Bienvenido <nombre>", 1, "<tipo_registro>" ]`.
  - `test_login_con_clave_incorrecta`: segundo elemento del JSON es `0`.
  - `test_login_con_correo_inexistente_o_sin_parametros_no_da_500`: ambos `200` con segundo elemento `0`.
  - `test_session_data_devuelve_la_sesion`: con `withSession(['id'=>'x','nombre'=>'Doc','correo'=>'d@prueba.test','imagen'=>'a.png','tipo_registro'=>'docente'])`, `getJson('/api/session-data')` devuelve esas cinco claves; sin sesión, todas `null`.
  - `test_busqueda_de_contenido_valida`: tras `sembrarContenido(3)`, `getJson('/api/busqueda?textoBusqueda=celula&tipoBusqueda=contenido&pagina=1&asignatura=no&grado=no')` → `200`, el JSON es una lista cuyo primer elemento tiene la clave `contenido_busqueda`.
- [ ] **Step 2: Ejecutar** — `php artisan test --filter=CaracterizacionFlujosTest`. Expected: PASS (7 casos: 3 roles de login + 4 pruebas más) sin tocar código de la app.
- [ ] **Step 3: Commit propuesto** — `test: caracterización de login, sesión y búsqueda`.

---

### Task 6: Respaldo y restauración de Mongo

**Files:**
- Create: `app/Support/RespaldoMongo.php`, `app/Console/Commands/MongoRespaldar.php`, `app/Console/Commands/MongoRestaurar.php`, `tests/Feature/RespaldoMongoTest.php` (usa `UsaMongoDePrueba`)

**Interfaces:**
- Produces (`App\Support\RespaldoMongo`):
  - `respaldar(\MongoDB\Database $base, string $destino): array` — escribe `<destino>/<colección>.jsonl` (un documento por línea, BSON extendido canónico, leyendo con cursor para no cargar todo en memoria) y `<destino>/manifiesto.json` `{base, fecha, colecciones:{nombre:conteo}}`; devuelve el mapa `nombre => conteo`; lanza `\RuntimeException` sin crear la carpeta si la base no tiene colecciones.
  - `restaurar(string $carpeta, \MongoDB\Database $base): array` — inserta por lotes de 1000; lanza `\RuntimeException` si falta el manifiesto o si algún conteo final no coincide; devuelve `nombre => conteo`.
- Produces (comandos): `mongo:respaldar {--base=} {--destino=}` (base por defecto `config('mongo.database')`; destino por defecto `storage/app/respaldos/<base>-<Ymd-His>`; imprime ruta y conteos; código de salida 1 con el mensaje de la excepción) y `mongo:restaurar {carpeta} {--base=} {--forzar}` (`--base` obligatorio; si no termina en `_test` y no hay `--forzar`, sale con código 1 **antes de conectarse**).

- [ ] **Step 1: Escribir las pruebas que fallan** —
  - `test_ida_y_vuelta_conserva_tipos_y_utf8`: en `muestra` insertar `{_id: ObjectId, fecha: UTCDateTime, n: 7, texto: "Ñandú – célula eucariota", anidado: {lista:[1,2]}}`; `respaldar` a una carpeta temporal; `restaurar` en la base `ped_biblioteca_restore_test` (eliminarla en `tearDown`); el documento restaurado tiene `_id` `ObjectId` igual, `fecha` `UTCDateTime` igual, `n === 7`, el mismo `texto`.
  - `test_coleccion_vacia_se_respalda_con_conteo_cero`: con `createCollection('vacia')`, el mapa devuelto trae `'vacia' => 0`.
  - `test_base_sin_colecciones_falla_y_no_crea_carpeta`: `RuntimeException` y `assertDirectoryDoesNotExist($destino)`.
  - `test_restaurar_exige_sufijo_test_sin_forzar`: `$this->artisan('mongo:restaurar', ['carpeta'=>sys_get_temp_dir(), '--base'=>'ped_biblioteca'])->assertExitCode(1)`.
- [ ] **Step 2: Ver que fallan** — `php artisan test --filter=RespaldoMongoTest`. Expected: FAIL (clases no existen).
- [ ] **Step 3: Implementar `RespaldoMongo` y los dos comandos** con las firmas de Interfaces. Enfoque: escribir con `MongoDB\BSON\toCanonicalExtendedJSON(MongoDB\BSON\fromPHP($doc))` y leer con `MongoDB\BSON\toPHP(MongoDB\BSON\fromJSON($linea))`; los comandos solo traducen opciones y excepciones (`app/Console/Commands/` aún no existe: crearla; el `Kernel` ya la carga).
- [ ] **Step 4: Ver que pasan** — `php artisan test --filter=RespaldoMongoTest`. Expected: PASS (4 tests).
- [ ] **Step 5: Respaldo real (solo lectura sobre `ped_biblioteca`)** — comprobar espacio libre en disco (la base puede ocupar cerca de 1 GB, sobre todo `contenido_busqueda` por las imágenes embebidas); ejecutar `php artisan mongo:respaldar` (sin `--base`: usa la real vía `.env`). Expected: carpeta en `storage/app/respaldos/ped_biblioteca-<fecha>/` con un `manifiesto.json` donde `usuarios` = 4, `diccionario` = 85785 y todas las colecciones listadas; es lectura pura. Pedir al responsable que **copie esa carpeta fuera de este equipo**.
- [ ] **Step 6: Commit propuesto** — `feat(respaldo): comandos mongo:respaldar y mongo:restaurar`. (`storage/app/respaldos` ya queda fuera de Git por `storage/app/.gitignore`.)

---

### Task 7: README real y verificación final de la fase

**Files:**
- Modify: `README.md` (reemplazar el texto genérico de Laravel)

**Interfaces:** ninguna.

- [ ] **Step 1: Escribir el README** en español con: qué es BiblioPED; requisitos (PHP ≥ 8.2 con extensiones `mongodb`, `gd`, `mbstring`; MongoDB; Node/npm); puesta en marcha (`composer install`, `cp .env.example .env`, `php artisan key:generate`, `npm install`, `npm run dev`, `php artisan serve`); variables `MONGO_URI`/`MONGO_DATABASE`; pruebas (`php artisan test` corre contra `ped_biblioteca_test`, nunca contra la real); respaldo (`mongo:respaldar`, `mongo:restaurar`); avisos de seguridad vigentes y enlace a `DOCUMENTACION_MEJORAMIENTO/` y a `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md`.
- [ ] **Step 2: Verificar el README** — `grep -c "Laravel Sponsors" README.md`. Expected: `0`.
- [ ] **Step 3: Verificación de la fase** — (a) `php artisan test`: todas verdes (2 de ejemplo + las nuevas); (b) conteos reales intactos: `usuarios` = 4 y `diccionario` = 85785 en `ped_biblioteca`; (c) `git status --short`: solo archivos de esta fase más el `M public/js/app.js` previo; (d) la app arranca con `php artisan serve` y `/` responde 200.
- [ ] **Step 4: Commit propuesto** — `docs: README real de BiblioPED y cierre de la Fase 0`.

---

## Self-review (hecha)
- **Cobertura del diseño (Fase 0):** rama (T1), `mongodump`/respaldo (T6), base de prueba aislada con usuarios por rol (T2–T3), `.env`/`.env.example` (T2), `gd` (T4), esqueleto de pruebas y caracterización (T3, T5), README (T7); borrar `intruso@test.local`: ya no aplica (verificado, 0 coincidencias).
- **Consistencia de tipos:** `MongoPrueba::base()/reiniciar()/sembrarUsuarios()/sembrarContenido()`, `UsaMongoDePrueba`, `RespaldoMongo::respaldar()/restaurar()` y `config('mongo.*')` usan los mismos nombres en todas las tareas.
- **Proporción:** el plan decide nombres, valores y pruebas; los cuerpos de código los escribe quien implementa.
