# Fase 9C-1 — Estadísticas de uso, estado/tipado e i18n: plan de implementación

> **Para agentes:** usar superpowers:executing-plans (ledger en `.superpowers/sdd/2026-12-07-fase-9c1-estadisticas-estado-e-i18n/progress.md`). Casillas `- [ ]`. Un commit al cerrar la fase con todo verificado (autorización vigente: sin push, nunca `.env`, nunca la base real `ped_biblioteca`).

**Meta:** (N12) un panel de uso útil para docentes y administradores, (N9) estado compartido con Pinia y TypeScript gradual, (N14) textos fuera del código con vue-i18n. Todo aditivo; la interfaz se ve igual que hoy.

**Arquitectura:** N12 añade datos al registro de búsquedas y una colección de consultas de contenido, más un servicio de agregaciones Mongo con caché de 300 s; N9 reemplaza la lectura repetida de `/sesion` en 8 componentes por un store `sesion`; N14 centraliza el texto en `resources/js/i18n/es.json` y empieza por los módulos que esta fase toca.

**Stack:** Laravel 12, MongoDB, Vue 3, Pinia, vue-i18n 9, TypeScript + vue-tsc, node `--test` (Node 24 ejecuta `.ts` directo).

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` §9, lote 9C-1 = N12, N9, N14. Queda para 9C-2: N5 (tiempo real: sondeo adaptativo + SSE, decidido con el usuario), N7 (PWA) y N13 (solo tokens CSS, accesibilidad AA y modo oscuro opcional, sin rediseño).

## Restricciones globales
- Suites en verde en cada tarea: `vendor/bin/phpunit` (422), `npm run test:js` (15), `npm run build && npm run e2e` (23), `composer lint`, `composer analyse`.
- Pruebas solo en `ped_biblioteca_test`; E2E y pruebas manuales en `ped_biblioteca_dev`.
- Aditivo: los registros antiguos de `busquedas_globales` (sin `resultados`) siguen siendo válidos; el panel actual del administrador no cambia.
- Sin librería de gráficos nueva: el panel de uso usa tablas y barras CSS (el proyecto usa amCharts4; el spec decía Chart.js, ver Ruling previsto).
- Documentación en `DOCUMENTACION_MEJORAMIENTO/INFORME_ESTADISTICAS_ESTADO_I18N_FASE_9C1.md`, `REGISTRO_CAMBIOS.md` y README; ruta nueva en `docs/api/openapi.yaml` (ContratoApiTest lo exige).
- Fuera de la fase: tiempo real, PWA, estilos (9C-2); reescribir `calcularEstadisticas` (cascadas de `switch`, carga todo en memoria) solo se anota como deuda.

## Review Focus
- La estadística no expone a personas: ninguna respuesta de `/estadisticas/uso` contiene ids, nombres ni correos de usuarios; los textos buscados se agrupan sin autor.
- Textos de búsqueda con HTML o `$`/`.` en la clave (`<script>`, `a.b`) se devuelven escapados/intactos y no rompen la agregación.
- Con `busquedas_globales` vacía o con solo registros antiguos, el panel responde 200 con listas vacías (no 500, no división por cero).
- Un estudiante o visitante recibe 403/401 en `/estadisticas/uso`; el docente la ve completa.
- Registrar la búsqueda no cambia sus resultados ni su latencia apreciable (el conteo sale del resultado ya calculado; si el registro falla, la búsqueda sigue).
- El store de sesión no deja datos de un usuario tras cerrar sesión (`cerrar()` lo vacía) ni hace más de una petición a `/sesion` por carga de página.
- Una clave i18n ausente no muestra la clave cruda al usuario: cae a `es`; la prueba falla si `es.json` carece de una clave usada.

## Tareas

### T1 — Estadísticas de uso para docentes (N12)
**Archivos:** `app/Services/CatalogoService.php` (`buscar`, `documento`), `app/Repositories/BusquedaRepositorio.php`, `app/Repositories/ConsultasRepositorio.php` (nuevo), `app/Services/EstadisticasService.php` (método `uso`), `app/Http/Controllers/Api/V1/DashboardController.php` (acción `uso`), `routes/api_v1.php`, `app/Support/IndicesMongo.php`, `docs/api/openapi.yaml`, `resources/js/components/estadisticasUso.vue` (nuevo), `resources/js/router.js`, `resources/js/services/admin.js`, `resources/js/components/header/header.vue`, pruebas `tests/Feature/EstadisticasUsoTest.php`, E2E en `tests/E2E/componentes.spec.js`.
**Interfaces:** Produce `EstadisticasService::uso(int $dias = 30): array{sin_resultado: list<array{texto: string, veces: int}>, mas_buscadas: list<array{texto: string, veces: int}>, mas_consultado: list<array{tipo: string, id: int, titulo: string, veces: int}>, por_curso: list<array{asignatura: string, grado: string, consultas: int}>, desde: string}` y `GET /api/v1/estadisticas/uso?dias=7|30|90` (middleware `autenticado`, `rol:docente,administrador`, `throttle:60,1`).
- [ ] Prueba roja `test_busqueda_registra_resultados_y_tipo`: tras `buscar('contenido', 'xyzqwerty', …)` el documento en `busquedas_globales` trae `resultados: 0` y `tipo: 'contenido'`; con una búsqueda con hallazgos, `resultados` = cantidad devuelta. Verla fallar.
- [ ] Mover `registrar()` a después de calcular el resultado en `CatalogoService::buscar` (misma firma pública); el campo `resultados` es `count($resultado)` de la página 1 y el registro va dentro de `try/catch` que solo anota con `Log::warning` (la búsqueda nunca falla por el registro).
- [ ] Prueba roja `test_documento_registra_consulta`: `documento('contenido', id)` inserta en `consultas_contenido` `{tipo, id_contenido, asignatura, grado, fecha: Y-m-d}` sin id de usuario. `ConsultasRepositorio::registrar(array $datos): void`; índice `{fecha:1}` y `{tipo:1,id_contenido:1}` en `IndicesMongo`.
- [ ] Pruebas rojas de `uso()` con datos sembrados en `_test`: `sin_resultado` ordena por `veces` desc, ignora registros sin `resultados` (antiguos) y normaliza a minúsculas sin espacios sobrantes; `mas_consultado` une el título desde `contenido_busqueda`; `por_curso` agrupa por `(asignatura, grado)`; el parámetro `dias` filtra por `fecha >= hoy-dias`; límite 15 por lista; todo con agregación Mongo (`$match`, `$group`, `$sort`, `$limit`), sin cargar documentos; caché `estadisticas.uso.<dias>` con `TTL`.
- [ ] Pruebas HTTP: anónimo 401, estudiante 403, docente 200 con las cuatro claves, `dias=5` → 422; vacío → listas vacías; un texto `<b>x</b>` se devuelve tal cual como cadena (la vista lo muestra con `{{ }}`).
- [ ] Pantalla `estadisticasUso.vue` (tablas y barras CSS proporcionales; selector 7/30/90 días; estado vacío «Aún no hay datos») con ruta `/estadisticas-uso` visible para docente y administrador, y enlace en `header.vue`. E2E: docente ve la pantalla; estudiante es redirigido.
- [ ] Verificación: phpunit, lint, análisis, E2E.

### T2 — Estado compartido y TypeScript gradual (N9)
**Archivos:** `package.json`, `tsconfig.json` (nuevo), `resources/js/app.js`, `resources/js/stores/sesion.ts` (nuevo), `resources/js/services/asistente.ts` y `corrector.ts` (renombrados desde `.js`), `vite.config.mjs`, los 8 componentes que leen `sessionData` (`apuntes.vue`, `contenido.script.js`, `contenido.vue`, `contenido_video.script.js`, `contenido_video.vue`, `foros/foro.vue`, `foros/listaForos.vue`, `foros/listaForosProfesor.script.js`), `tests/JS/sesion.test.mjs`, `.github/workflows/ci.yml`.
**Interfaces:** Produce `useSesion()` (Pinia, id `sesion`) con `datos: SesionDatos | null`, `cargada: boolean`, `async cargar(forzar = false): Promise<SesionDatos>` (una sola petición en vuelo; reutiliza el resultado), `esDocente`, `esAdministrador`, `asistente` (booleanos derivados) y `cerrar(): void` que vacía el estado. `SesionDatos = {id: string | null, nombre?: string, tipo_registro?: string, asistente?: boolean, [clave: string]: unknown}`.
- [ ] Inventario: en el ledger, por cada uno de los 8 archivos, cómo obtiene `sessionData` (petición propia o prop). Esperado: la misma petición `GET /api/v1/sesion` repetida.
- [ ] Prueba roja `tests/JS/sesion.test.mjs` (node `--test`, importa `sesion.ts`): dos `cargar()` simultáneos hacen una sola petición; `cargar(true)` hace otra; tras `cerrar()` `datos` es `null` y `esDocente` es `false`; con `{asistente: true}` el derivado `asistente` es `true`. Verla fallar.
- [ ] `npm i pinia` y `npm i -D typescript vue-tsc`; `tsconfig.json` con `allowJs: true`, `checkJs: false`, `strict: true` (solo exige tipos en `.ts`); `vite.config.mjs` añade `.ts` a `resolve.extensions`; script `"tipos": "vue-tsc --noEmit"`; `test:js` incluye `sesion.test.mjs` y los tests existentes apuntan a los `.ts` renombrados. Registrar Pinia en `app.js` antes de montar.
- [ ] Implementar `stores/sesion.ts`; cambiar los 8 componentes para usar `useSesion()` (sin cambiar su HTML ni su comportamiento) y `shell/sesion.js` llama `cerrar()` al cerrar sesión.
- [ ] Renombrar `asistente.js` y `corrector.js` a `.ts` con tipos explícitos en sus funciones exportadas, sin cambiar su lógica (los 15 tests de JS deben seguir pasando).
- [ ] CI: añadir `npm run tipos` antes del build. Ruling previsto: TypeScript se limita a `stores/` y `services/` nuevos o ya probados; los componentes siguen en JS (Options API) y se migran en fases futuras.
- [ ] Verificación: `npm run tipos`, `npm run test:js`, build y E2E completos (la sesión afecta a muchas pantallas).

### T3 — Internacionalización (N14)
**Archivos:** `package.json`, `resources/js/i18n/index.js` (nuevo), `resources/js/i18n/es.json`, `resources/js/i18n/en.json`, `resources/js/app.js`, `resources/js/shell/notificaciones.js`, `resources/js/components/header/header.vue`, `resources/js/components/admin.vue`, `resources/js/components/resultadoBusqueda.vue`, `resources/js/components/estadisticasUso.vue`, `scripts/textos_sin_traducir.mjs` (nuevo), `tests/JS/i18n.test.mjs`.
**Interfaces:** Produce `i18n` (instancia vue-i18n, `legacy: false`, `locale` tomado de `localStorage.idioma` o `es`, `fallbackLocale: 'es'`) y la función `t(clave, params?)` exportada desde `i18n/index.js` para módulos que no son componentes (`shell/*`).
- [ ] Prueba roja `tests/JS/i18n.test.mjs`: (a) toda clave usada como `t('…')`/`$t('…')` en los archivos migrados existe en `es.json`; (b) `en.json` no tiene claves que falten en `es.json`; (c) con `locale: 'en'` una clave solo presente en `es` devuelve el texto en español (fallback), nunca la clave; (d) interpolación `{nombre}` correcta. Verla fallar.
- [ ] `npm i vue-i18n`; `i18n/index.js`; registrar en `app.js`. `en.json` solo con las claves de los módulos migrados (demuestra el mecanismo; la traducción completa no es objetivo).
- [ ] Migrar los textos visibles de `notificaciones.js` (títulos y cuerpo, con `{profesor}` como parámetro y escape intacto), `header.vue`, el menú de `admin.vue`, la línea «¿Quisiste decir…?» de `resultadoBusqueda.vue` y toda `estadisticasUso.vue`. El HTML renderizado debe ser idéntico al actual (E2E de shell y componentes siguen verdes).
- [ ] `scripts/textos_sin_traducir.mjs`: cuenta cadenas en español dentro de `<template>` y literales de `resources/js` fuera de `i18n/`; imprime el total por archivo y no falla. Anotar el total inicial y final en el ledger e informe como mapa de la migración restante (Ruling previsto: migrar los ~200 textos restantes es continuo, no bloquea la fase).
- [ ] Documentar en el informe cómo agregar un idioma y dónde corregir ortografía (un solo archivo).
- [ ] Verificación: `npm run test:js`, build, E2E.

### T4 — Cierre
**Archivos:** `DOCUMENTACION_MEJORAMIENTO/INFORME_ESTADISTICAS_ESTADO_I18N_FASE_9C1.md`, `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`, `README.md`, `.env.example` (sin variables nuevas; confirmar).
- [ ] Medir y anotar: tiempo de `uso(30)` con ~50 mil registros sembrados en una base `_test` (meta < 200 ms sin caché), número de peticiones a `/sesion` por carga de página antes (inventario T2) y después (1), total de textos sin traducir antes/después.
- [ ] Suites completas: `vendor/bin/phpunit`, `composer lint`, `composer analyse` (regenerar baseline solo si hay avisos nuevos justificados), `npm run tipos`, `npm run test:js`, `npm run build && npm run e2e`.
- [ ] Informe con rulings y minors diferidos; commit único `feat(experiencia): Fase 9C-1 de estadisticas de uso, estado con Pinia e i18n` con el trailer de coautoría. Sin push.
- [ ] Ruling previsto: el spec mencionaba «avance por curso», pero no existe registro de avance por estudiante; se entrega «consultas por curso» (asignatura y grado) y el avance real queda como idea futura que exigiría registrar lecturas por usuario (implicación de privacidad).
