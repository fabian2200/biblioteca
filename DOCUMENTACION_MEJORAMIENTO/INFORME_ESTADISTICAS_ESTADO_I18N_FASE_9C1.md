# Informe de la Fase 9C-1: estadísticas de uso, estado con Pinia y textos con i18n

Plan: `docs/superpowers/plans/2026-12-07-fase-9c1-estadisticas-estado-e-i18n.md`.

## N12 — Estadísticas de uso para docentes
- Cada búsqueda guarda además `tipo` y `resultados` (cuántos devolvió la página 1); cada apertura de un contenido se cuenta en `consultas_contenido` con asignatura, grado y fecha, **sin usuario**. Si el registro falla, la búsqueda sigue (solo deja un aviso en el log).
- `GET /api/v1/estadisticas/uso?dias=7|30|90` (docente y administrador, 60/min): búsquedas sin resultado, búsquedas más frecuentes, contenido más consultado y consultas por curso (asignatura y grado), 15 elementos cada una. Todo son agregaciones en Mongo con copia de 5 minutos. Pantalla: `/estadisticas-uso` (menú del docente y del administrador).
- Los registros antiguos (sin `resultados`) no cuentan como «sin resultado», pero sí como búsquedas frecuentes. Las cifras empiezan a ser útiles tras unos días de uso.
- **Medición** (`scripts/bench_uso.php`, base `_test`, sin caché): 5.000 registros por colección → 95 ms; 50.000 → ~395 ms (mediana, hasta 555 ms). La meta de 200 ms con 50.000 no se cumple; con la copia de 5 minutos el costo se paga una vez cada 5 minutos. Se probó `$facet` para una sola pasada y fue peor (539 ms), así que se dejó la versión simple.

## N9 — Estado compartido y TypeScript
- Store Pinia `sesion` (`resources/js/stores/sesion.ts`): una sola petición a `/sesion` en vuelo, resultado reutilizado, `cerrar()` lo vacía. Lo usan la guardia de rol del router, el shell (notificaciones y cierre de sesión) y `getSessionData()` de los servicios, por lo que los 6 componentes que leían la sesión no cambiaron.
- Peticiones a `/api/v1/sesion` por carga de página: de unas 3–9 (según la pantalla) a **1** (prueba E2E).
- TypeScript gradual: `tsconfig.json` (`strict`, `allowJs`), `npm run tipos` (vue-tsc, también en CI) y `asistente.ts`, `corrector.ts` y `stores/sesion.ts` con tipos. Node 24 ejecuta los `.ts` directamente en las pruebas (CI pasó a Node 24).

## N14 — Internacionalización
- `vue-i18n` con `resources/js/i18n/es.json` (fuente de verdad: aquí se corrige la ortografía) y `en.json` mínimo; lo que falte en otro idioma cae a español. Idioma por `localStorage.idioma` (sin selector en pantalla todavía).
- Migrados: notificaciones, menú del administrador, «¿Quisiste decir…?» y conteo de resultados, y la pantalla nueva de estadísticas. La prueba `tests/JS/i18n.test.mjs` falla si una clave usada no existe o si `en.json` trae claves ajenas.
- Para agregar un idioma: copiar `es.json` a `<codigo>.json`, traducir, registrarlo en `i18n/index.js`.
- Mapa de lo que falta (`node scripts/textos_sin_traducir.mjs [--detalle]`): 808 textos al empezar → 796 al cerrar, en 49 archivos. Migrar el resto es trabajo continuo, no bloquea.

## Pruebas
phpunit 429 OK (2.438 aserciones), `npm run test:js` 22 OK, `npm run tipos` OK, Playwright 25 OK, `composer lint` y `composer analyse` OK.

## Decisiones
- Sin librería de gráficos nueva: el spec decía Chart.js, pero el proyecto usa amCharts4; el panel usa barras CSS.
- «Avance por curso» no existe como dato (no se registra lo que lee cada estudiante); se entrega «consultas por curso». Registrar lecturas por usuario implicaría privacidad y queda como idea futura.
- Los componentes no se migraron a Pinia directamente: el servicio `getSessionData()` delega en el store (misma forma de respuesta), con el mismo efecto y sin tocar su HTML.
- `header.vue` no tiene texto propio (solo datos del colegio), por eso no se migró.

## Abierto
- `calcularEstadisticas` (panel antiguo del administrador) sigue con cascadas de `switch` y carga todo en memoria.
- Faltan por migrar ~800 textos a i18n y los componentes siguen en JS con Options API.
- No se probó con tráfico real de docentes; no hay selector de idioma.
