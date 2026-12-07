# Mejoramiento de BiblioPED (biblioteca) — Diseño

Fecha: 2026-12-07 · Estado: **alcance cerrado, pendiente de aprobación final del documento** · Nada se ha implementado.

## 1. Intención y por qué
BiblioPED es una biblioteca digital escolar (Laravel 12 / PHP 8.2, MongoDB, Vue 3 con Mix, MySQL sin uso real, corrector
ortográfico FastAPI aparte). Funciona, pero la auditoría de `DOCUMENTACION_MEJORAMIENTO/` (2026-11-18) y la validación
del 2026-12-04 muestran una base **insegura y frágil**: sin autorización en el servidor, contraseñas en texto plano,
ejecución remota de código por subidas, sin validación ni pruebas.

**Nueva versión = una versión mejorada de la app, como la v2.0 de `explora`** (decisión del responsable, 2026-12-07):
primero se endurece y moderniza la base, y sobre ella se **proponen y añaden mejoras nuevas** (funciones, librerías,
tecnología actual) **sin afectar lo que ya existe**. No basta con conservar lo que funciona hoy: si algo se puede
hacer mejor con tecnología actual, se propone. Regla de oro: lo nuevo entra **de forma aditiva** (detrás de bandera o
en paralelo) y solo reemplaza lo viejo cuando está probado.

## 2. Objetivos, no objetivos y antiobjetivos
**Objetivos**
- Ningún dato sensible ni acción de escritura accesible sin autenticación y rol adecuados (verificado por pruebas).
- Contraseñas con hash; ningún secreto en el repo; sin ejecución de código subido.
- Entradas validadas (sin 500 por parámetros mal formados) y errores uniformes.
- Base mantenible: configuración por `.env`, servicios por dominio, pruebas de las rutas críticas, documentación.
- Frontend ordenado y liviano: build moderno (Vite), carga por ruta, componentes y dependencias saneados.

**No objetivos**
- Romper o retirar funciones existentes: toda mejora nueva es aditiva y reversible (ver Fase 9).
- Cambiar de framework base (se mantiene Laravel + Vue + MongoDB) ni saltos mayores de PHP/Laravel. Sí se permiten
  librerías y herramientas nuevas alrededor (Vite, Pinia, Pest, Reverb, etc.).
- Rediseño visual: **abierto como pista opcional** (Fase 9, candidato M); la Fase 6 por sí sola es técnica y de UX mínima.
- Recuperación de contraseña (FUN-02) y módulo 3D (M22): quedan pendientes de definición con el responsable.

**Antiobjetivos (sería un fracaso aunque "funcione")**
- Bloquear a docentes/estudiantes legítimos por un middleware mal configurado.
- Perder o corromper datos de `usuarios` o de contenido.
- Probar o escribir sobre la base real (`ped_biblioteca` en `:27017`) durante el desarrollo.

## 3. Restricciones
- Las acciones de riesgo se autorizan **una a una** antes de ejecutarse: retirar rutas (A2), rotar la credencial de
  Atlas (A3, la rota el responsable), migrar contraseñas (A4), tocar el corrector (B8, fuera del repo), borrar el
  usuario `intruso@test.local` de la base real (pendiente de la auditoría).
- Desarrollo en rama aparte, con `mongodump` previo y base de prueba aislada (`ped_biblioteca_test`).
- Rutas que escriben (`/api/diccionario`, `limpiar-bd`, `copiar`, `migrar-*`, `insertar-*`) **no se invocan** en pruebas
  contra datos reales (incidente del 2026-12-04: dos llamadas duplicaron 171.614 documentos; ya revertido).
- Sin commits automáticos: el responsable decide cuándo se commitea.

## 4. Enfoques considerados
| | Enfoque | Ventaja | Costo |
|---|---|---|---|
| A | Por capas (seguridad → API → frontend → calidad) | Cierra lo más grave de una vez | Cambio transversal; riesgo de romper sin pruebas |
| B | Por módulo (usuarios, búsqueda, foros…) | Cada paso queda estable | Módulos pendientes siguen expuestos |
| C | Convivencia `/api/v1` junto a rutas viejas | La app nunca se rompe | Doble código durante la migración |

**Elegido (por el responsable): mezcla de A y C.** Contención y red de seguridad primero; seguridad sobre las rutas
actuales sin cambiar URLs; luego `/api/v1` con convivencia módulo a módulo; el frontend se conmuta al final de cada
módulo. Las pruebas de la Fase 0 hacen verificable cada fase siguiente.

## 5. Plan por fases
Cada fase termina en algo verificable. Códigos A*/B*/C*/D* y hallazgos (SEG-, TEC-…) refieren a
`DOCUMENTACION_MEJORAMIENTO/PLAN_MEJORAMIENTO.md` y `MATRIZ_HALLAZGOS.md`. Esfuerzo: S <1 día, M 1–3, L >3.

| Fase | Contenido | Criterio de aceptación | Esf. |
|---|---|---|---|
| **0. Preparación** | Rama de trabajo; `mongodump` completo; base de prueba aislada con usuarios sintéticos por rol; `.env`/`.env.example` reales (Mongo incluido, `APP_DEBUG=false` en ejemplo); instalar `gd`; esqueleto de pruebas (PHPUnit contra la base de prueba); README real; borrar `intruso@test.local` (con autorización) | `php artisan test` corre contra la base de prueba y nunca contra `:27017`/`ped_biblioteca` | M |
| **1. Contención** | A0 dejar de devolver `password` (SEG-17); A2 proteger o retirar rutas de mantenimiento; A3 quitar el secreto (`ComunidadController.php:37`) y rotar; A6 escapar regex, validar tipo/longitud y paginar en BD (SEG-07, REN-10); A7 validar subidas y bloquear ejecución de scripts en `public/metafactos|videos|imagenes_comunidad|img/colegio` (SEG-08, RCE) | Ninguna respuesta contiene `password`; `GET` de mantenimiento → 401/403/404; `textoBusqueda[]=x` y `.*` → 422 / respuesta acotada; `.php` subido rechazado y no ejecutable | M |
| **2. Control de acceso** | A1 middleware `autenticado` y `rol:` por grupos de ruta (401/403 JSON); A5 autorización por objeto (autoría/propiedad) en publicaciones, comentarios, foros, favoritos, apuntes, contenido; pruebas por rol en paralelo (B6) | Anónimo no accede a rutas sensibles; usuario B no edita/borra recursos de A; suite verde | L |
| **3. Credenciales y entradas** | A4 hash gradual (login acepta texto antiguo y convierte a hash; copia previa de `usuarios`); B2 `FormRequest` en endpoints críticos + respuesta de error unificada + ObjectID inválido; B3 saneamiento de HTML en servidor (Purifier); throttle de login (SEG-12) | Ninguna contraseña nueva en claro; entradas inválidas → 422 sin 500; `<img onerror>` no ejecuta | L |
| **4. Cambios coordinados** | B1 CSRF: axios envía token, se quitan las 22 excepciones; borrados GET → POST/DELETE en back y front a la vez; B5 configuración por `.env` y `MIX_*` (adiós `baseURL` fija); CORS restringido | Sin excepciones CSRF; acciones destructivas solo POST/DELETE; cambiar de host solo por `.env` | M |
| **5. API y servicios (modernización backend)** | `/api/v1` con errores uniformes (RFC 9457 como en explora) y OpenAPI; servicios/repositorio Mongo por dominio (TEC-01/08); estructura Laravel 12 (`bootstrap/app.php`, fuera `Kernel.php`); rutas ordenadas y sin nombres duplicados; módulo a módulo con convivencia con las rutas viejas, que se retiran al final de cada módulo | Controladores delgados; contrato documentado; frontend del módulo apunta a `/api/v1` | L |
| **6. Frontend (fase propia)** | Ver §6 | Ver §6 | L |
| **7. Dependencias, rendimiento y calidad** | B4 `composer audit`/`npm audit` dentro de la serie; C2 índices y búsqueda (con `explain` en copia); C3 N+1, caché del dashboard, ping a Google; C4 ids y borrado multi-colección; C5 PDFs; Pint y PHPStan; B7 respaldo y restauración; documentación al estilo explora | Sin avisos altos; mediciones antes/después; informes en `DOCUMENTACION_MEJORAMIENTO/` | M–L |
| **9. Mejoras nuevas (v2.0)** | Catálogo del §9: se elige qué entra; cada ítem es aditivo, con bandera y prueba propia | Cada ítem elegido: funciona, está documentado y se puede apagar sin afectar lo existente | L |
| **10. Cierre** | Pruebas completas (incluye áreas "no ejecutadas" de `INFORME_PRUEBAS.md` §2.4), informe final con limitaciones | Informe final entregado | S–M |

**Carril paralelo — corrector Python (B8):** `HOST/PORT` por entorno, sin `reload`, `max_length`, índice normalizado
precalculado, CORS restringido, umbral/lista de excepciones (COR-06), `requirements.txt`, y proxy `/api/corregir` en
Laravel. Está fuera del repo: requiere autorización y decidir dónde vivirá (¿`tools/corrector/`?).

## 6. Fase 6 — Frontend (detalle)
Línea base medida: portada 27,9 MB / 92 peticiones; `app.js` 10,7 MB en desarrollo (3,09 MiB en producción);
`router.js` con 29 imports estáticos y 0 diferidos; 6 componentes de más de 800 líneas (`miComunidad` 1.620,
`contenido` 1.097, `editarContenido` 1.015, `agregarContenido` 923, `publicacion` 901, `contenido_video` 801);
`vue.blade.php` de 1.535 líneas con 16 `<script>`; 29 `console.log`; amCharts y Chart.js a la vez; `public/js/*`
(builds) versionado en Git; `modulo3d` pesa 225 MB; `no_results.gif` 10,7 MB cargado en la portada.

Trabajo, en este orden:
1. **Mix → Vite** (hot reload, build de producción, `.env` con `VITE_*`); dejar de versionar el build compilado.
2. **Carga por ruta** (`import()` en `router.js`) y carga diferida de `no_results.gif` y los 36 avatares.
3. **Dependencias**: elegir una librería de gráficos y retirar la otra; revisar `cheerio` en el cliente, `jquery`
   duplicado (`jquery.3.6.min.js` y `jquery.min.js`) y plugins del layout; quitar `console.log`.
4. **`vue.blade.php`**: extraer el JS inline y los scripts del layout a módulos o parciales; que el shell Blade quede mínimo.
5. **Componentes grandes**: dividir los 6 de más de 800 líneas en subcomponentes y composables, sin cambiar su
   comportamiento ni su aspecto; cada división con prueba E2E del flujo afectado.
6. **Sanear `v-html`** (12 usos) con DOMPurify en cliente además del saneamiento del servidor (Fase 3).
7. **UX mínima (C9)**: quitar `user-scalable=0`, `lang="es"`, título y typos; accesibilidad básica por teclado.
8. **Pruebas E2E** (Playwright, como en explora) de los flujos críticos: búsqueda, login, foro, comunidad, apuntes, admin.

Criterios: portada < 5 MB y < 40 peticiones en carga inicial (medir antes/después); ningún componente > 500 líneas;
un solo `jquery` y una sola librería de gráficos; sin `console.log` en producción; E2E verdes. **Fuera de la fase:**
cambio de estilos, de maquetación o de identidad visual.

## 7. Decisiones tomadas por el diseñador (corregibles)
- La fase de frontend va **después** de `/api/v1` para migrar cada pantalla una sola vez.
- E2E con Playwright y base de prueba; sin pruebas contra datos reales.
- El administrador se identifica leyendo `usuarios` en solo lectura (el mecanismo está sin confirmar, P3 de la auditoría).
- Metas numéricas del §6 son propuestas razonables, ajustables tras medir.

## 9. Fase 9 — Catálogo de mejoras nuevas
**Decisión del responsable (2026-12-07): N1–N14 quedan todas incluidas en el alcance.** Al llegar a esta fase se
confirma una por una (alcance, orden y si se pospone o ajusta) antes de planificarla.
Todas aditivas. Se ordenan por valor para una biblioteca escolar en red local. «Base» = depende de las fases 0–5.
Lo marcado **(validar)** son suposiciones que hay que comprobar antes de comprometerse.

| # | Mejora | Qué aporta y por qué encaja aquí | Tecnología | Esf. |
|---|---|---|---|---|
| N1 | **Búsqueda moderna** | Índice de texto en español (tildes, raíces), «¿quisiste decir…?», resaltado y fragmentos en vez de devolver el texto completo (hoy 1,6 MB por página de 10). Corpus pequeño (≈2.657 contenidos, 2.344 multimedia), así que es barato | Índice de texto MongoDB; normalización propia | M |
| N2 | **Corrector integrado** | Reemplaza el servicio Python externo (lento, ≈1 s por palabra, CORS abierto) usando el diccionario que ya está en Mongo (≈85 mil palabras) y un índice en memoria; un servicio menos que operar | PHP + Mongo, caché | M |
| N3 | **Asistente IA en el servidor** | Hoy el navegador llama a Ollama en `localhost:11434` directo. Pasa a `/api/v1/asistente`: proveedor intercambiable (Ollama local o API), respuestas con citas de la propia biblioteca (RAG) y sin exponer el modelo | Ollama / Claude API; embeddings (validar modelo) | L |
| N4 | **Búsqueda semántica** | Encontrar por significado («fotosíntesis» ↔ «cómo comen las plantas»). Con ≈2,6 mil documentos basta similitud por coseno en la app, sin base vectorial nueva | Embeddings + Mongo; Ollama local (validar) | M–L |
| N5 | **Tiempo real** | Notificaciones, foros y comunidad actualizados sin recargar (**validar** cómo se consultan hoy) | Laravel Reverb | M |
| N6 | **Colas y tareas programadas** | PDFs, cargas masivas y migraciones pasan a trabajos en segundo plano; respaldos programados | Laravel Queue + Scheduler | S–M |
| N7 | **PWA / modo sin conexión** | App instalable y contenido consultado en caché; útil en redes escolares inestables | Vite PWA, service worker | M |
| N8 | **Autenticación moderna** | Sesión SPA con Sanctum (ya instalado), políticas y roles centralizados, 2FA opcional para docentes/admin | Sanctum, Policies | M |
| N9 | **Estado y tipado en el frontend** | Estado compartido ordenado y menos errores en componentes grandes | Pinia, TypeScript gradual | M |
| N10 | **Observabilidad y operación** | Logs estructurados, panel de salud y rendimiento, `/up`, Docker compose con Mongo para arrancar en un comando (como explora) | Pulse/Telescope (validar), Docker | S–M |
| N11 | **Calidad continua** | Pruebas con Pest, E2E Playwright, Larastan, CI en GitHub Actions | Pest, Playwright, GitHub Actions | M |
| N12 | **Estadísticas para docentes** | Panel de uso más útil (búsquedas sin resultado, contenido más consultado, avance por curso) sobre `busquedas_globales` y el dashboard actual | Chart.js (conservado), agregaciones Mongo | M |
| N13 | **Refresco visual y accesibilidad** *(opcional)* | Sistema de diseño con tokens, modo oscuro, responsive real y accesibilidad AA, al estilo «Explora vivo». Es la única mejora que cambia el aspecto | CSS variables, componentes | L |
| N14 | **Internacionalización** | Textos fuera del código para poder traducir y corregir ortografía en un solo lugar | vue-i18n | S–M |

Criterios comunes: bandera de activación por `.env`, prueba propia, documentación en `DOCUMENTACION_MEJORAMIENTO/` y
la app existente sigue funcionando con la mejora apagada.

## 10. Qué queda al constructor
Orden fino dentro de cada fase, nombres de middleware/servicios, y elegir la librería de gráficos conservada (tras ver
cuál cubre más usos). Cada fase se planifica por separado con `writing-plans` justo antes de ejecutarse.
