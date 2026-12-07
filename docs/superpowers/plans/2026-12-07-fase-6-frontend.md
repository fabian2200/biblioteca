# Fase 6 — Frontend: plan de implementación

> **Para agentes:** usar superpowers:executing-plans (ledger en `.superpowers/sdd/2026-12-07-fase-6-frontend/progress.md`). Pasos con casillas `- [ ]`. Sin commit por tarea: un commit al cerrar la fase con todo verificado.

**Meta:** una SPA más liviana y mantenible, que lee los errores de la API v1 sin adaptador, sin cambiar estilos ni maquetación.

**Arquitectura:** Vite en lugar de Mix; rutas con carga diferida; componentes grandes divididos en subcomponentes y composables; `resources/js/services/*.js` sigue siendo el único lugar que conoce las URL; E2E con Playwright contra una base `*_dev`.

**Stack:** Vue 3, vue-router 4, axios, Vite, DOMPurify, Playwright.

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` §6.

## Restricciones globales
- Criterios de la spec: portada < 5 MB y < 40 peticiones; ningún componente > 500 líneas; un solo `jquery` y una sola librería de gráficos; sin `console.log` en producción; E2E verdes.
- Fuera de la fase: estilos, maquetación e identidad visual.
- El servidor de pruebas **debe** usar `ped_biblioteca_dev` (comprobarlo con una lectura antes de escribir nada: `artisan serve` y `php -S` no heredan `MONGO_DATABASE`; usar `-d auto_prepend_file` o un `.env` de pruebas). Nunca la base real.
- Medir antes y después (peticiones, MB de la portada, tamaño de `app.js`) y anotarlo en `REGISTRO_CAMBIOS.md`.

## Review Focus
- Un error 4xx/5xx de la API sin adaptador `compat` no debe dejar la pantalla en blanco ni mostrar `undefined` en un toast.
- Token CSRF caduco (tras cerrar/iniciar sesión sin recargar) → el siguiente POST debe recuperarse solo.
- Abrir un foro ajeno (403) no debe romper el componente (`foro.profesor` indefinido).
- Texto con HTML malicioso en foros, publicaciones y contenido no ejecuta script tras DOMPurify.
- Rutas con carga diferida: recargar una URL profunda (`/contenido/12/N`) sigue abriendo la pantalla correcta.

## Tareas
### T1 — Línea base y arnés E2E
- [ ] Medir portada (peticiones y MB), `app.js`, `console.log` y `v-html`; guardar en el ledger.
- [ ] Playwright + script que levanta la app sobre `ped_biblioteca_dev` con las 3 cuentas; prueba humo: login de cada perfil sin 4xx/5xx inesperados.
### T2 — Errores sin `compat` y CSRF
- [ ] `http_services.js`: interceptor que expone `error.problema` (`detail`, `campo`, `errores`) y un helper `mensajeDe(error)`; retirar `{compat:true}` y las adaptaciones `[detalle,0]`/`conEstado` componente por componente (servicios + componentes que leen `respuesta.data[1]`).
- [ ] Ante `419`, pedir un token nuevo (`GET /api/v1/sesion` o recarga controlada) y reintentar una vez.
- [ ] Arreglar `foro.profesor` indefinido y el toast de `editarInfoForo` que muestra un arreglo. Prueba E2E: foro ajeno y logout→login→POST.
### T3 — Vite y carga diferida
- [ ] Mix → Vite (`vite.config.js`, `@vite` en el shell, `VITE_*` en `.env.example`); dejar de versionar `public/js` y `public/css` compilados.
- [ ] `router.js` con `import()` por ruta; `no_results.gif` y avatares con `loading="lazy"`.
### T4 — Dependencias y limpieza
- [ ] Elegir Chart.js (retirar amCharts) o a la inversa según el uso real; un solo `jquery`; revisar `cheerio` en cliente; quitar `console.log`.
### T5 — Shell Blade mínimo
- [ ] Extraer el JS inline de `vue.blade.php` (diccionario, notificaciones) a módulos; dejar los scripts del layout necesarios.
### T6 — Componentes grandes
- [ ] Dividir `miComunidad`, `contenido`, `editarContenido`, `agregarContenido`, `publicacion`, `contenido_video` (< 500 líneas cada uno) en subcomponentes/composables, uno por vez, con su E2E antes y después.
### T7 — DOMPurify y UX mínima
- [ ] `v-html` (12 usos) con una directiva/ayudante `sanear()` (DOMPurify); prueba con `<img onerror>`.
- [ ] Quitar `user-scalable=0`, `lang="es"`, título y typos; foco y teclado en menús y modales.
### T8 — Cierre
- [ ] Medición final vs. línea base, E2E completos (búsqueda, login, foro, comunidad, apuntes, admin), `REGISTRO_CAMBIOS.md` y `README.md`, commit `feat(frontend): Fase 6`, plan de la Fase 7.

## Hallazgos de la verificación real de la Fase 5 (a incluir en las tareas de frontend)

- Editar/Ver contenido (`listaContenido.vue` → `editarContenido.vue`): pasar el objeto por `params` falla con vue-router 4.6 (se descartan); usar `history.state`, `sessionStorage` o cargar por id con `GET /api/v1/contenido`. Prueba E2E: abrir, editar título y guardar.
- `listaContenido.vue`: tras eliminar, llamar a `listarContenido()` en lugar de `router.push` al mismo nombre.
- Guardias de ruta: `/admin`, `/dashboard`, `/lista-contenido` deben redirigir a `/sitioProhibido` sin rol (hoy solo se ve la carcasa).
- Alta de estudiante: `type="password_"` → `password`.
- 401/403 sin capturar (`AxiosError` en consola) al retirar `compat`: manejarlos en un único interceptor.

