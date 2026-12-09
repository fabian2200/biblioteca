# BiblioPED

Biblioteca digital escolar: búsqueda de contenido, imágenes, vídeos y mentefactos; foros y comunidad; apuntes con
exportación a PDF; favoritos; panel de administración y asistente con IA.

- **Backend:** Laravel 12 · PHP 8.2 · MongoDB (`ped_biblioteca`)
- **Frontend:** Vue 3 (SPA con `vue-router`) compilada con Laravel Mix
- **Servicios aparte:** corrector ortográfico (FastAPI) y Ollama para el asistente IA

> **Estado:** la app está en proceso de mejoramiento (versión 2.0). Todavía tiene brechas de seguridad conocidas
> (rutas sin autenticación, contraseñas en texto plano, subidas sin validar). **No exponerla a Internet** hasta
> completar las fases 1 a 4 del plan. Detalle en [`DOCUMENTACION_MEJORAMIENTO/`](DOCUMENTACION_MEJORAMIENTO/) y en el
> [diseño de mejoramiento](docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md).

## Requisitos

- PHP ≥ 8.2 con las extensiones `mongodb`, `gd`, `mbstring`, `fileinfo`, `zip`, `curl`, `openssl`
- Composer 2
- MongoDB en `localhost:27017` (probado con 9.0)
- Node.js y npm

## Puesta en marcha

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run dev          # Vite con recarga en caliente (http://localhost:5173) junto a `php artisan serve`
npm run build        # compilación de producción en public/build (hay que repetirla en cada despliegue)
php artisan serve    # http://127.0.0.1:8000
```

## Configuración (`.env`)

| Variable | Qué es | Por defecto |
|---|---|---|
| `MONGO_URI` | Servidor MongoDB | `mongodb://localhost:27017` |
| `MONGO_DATABASE` | Base de la aplicación | `ped_biblioteca` |
| `CORS_ALLOWED_ORIGINS` | Orígenes que pueden llamar a la API desde otro dominio (separados por comas) | `APP_URL` |
| `VITE_API_URL` | Host de la API para el frontend; vacío = mismo origen que la página | vacío |
| `VITE_IA_URL` | Servicio de IA local (Ollama) | `http://localhost:11434` |
| `VITE_CORRECTOR_URL` | Servicio corrector de texto | `http://192.168.1.80:9000` |
| `BUSQUEDA_MODERNA` | Búsqueda por relevancia con índice de texto (ver «Búsqueda y corrector») | `false` |
| `CORRECTOR_INTERNO` | Corrector ortográfico integrado `POST /api/v1/corregir` | `false` |
| `ASISTENTE_SERVIDOR` | Asistente de IA en el servidor `POST /api/v1/asistente` (ver «Asistente de IA y búsqueda por significado») | `false` |
| `BUSQUEDA_SEMANTICA` | Mezcla la búsqueda por palabras con la de significado | `false` |
| `IA_URL`, `IA_MODELO_CHAT`, `IA_MODELO_EMBEDDINGS`, `IA_TIMEOUT`, `IA_SEMANTICA_UMBRAL` | Ollama en el servidor, modelos (`qwen3.5:4b`, `bge-m3`), tiempo de espera (s) y similitud mínima (0,5) | ver `.env.example` |

El `.env` no se versiona. Las variables `VITE_*` se aplican al **reconstruir el frontend** (`npm run dev` o
`npm run build`); el resultado de producción es `public/build/` (no se versiona).

**CSRF:** todas las peticiones `POST` exigen token. La SPA (axios) lo envía sola desde la cookie `XSRF-TOKEN`
siempre que `VITE_API_URL` esté vacío o sea del mismo origen; el shell de `vue.blade.php` (login, registro, notificaciones, diccionario) vive en `resources/js/shell/` y usa el
mismo cliente, que además recupera solo un token caduco (419). Las acciones que borran o cambian estado van por `POST` (nunca `GET`), incluido
`cerrar-sesion`.

## Pruebas

```bash
php artisan test          # PHPUnit contra ped_biblioteca_test
npm run test:js           # pruebas unitarias del cliente (DOMPurify, con jsdom)
composer lint              # Pint (estilo) sobre app, tests, routes y scripts; `composer lint:fix` corrige
composer analyse           # PHPStan/Larastan nivel 6 sobre app/ (deuda conocida en phpstan-baseline.neon)
npm run build && npm run e2e   # Playwright contra ped_biblioteca_dev (ver abajo)
```

**E2E (Playwright):** necesitan Google Chrome instalado, `npm run build` hecho y las tres cuentas de `ped_biblioteca_dev`
(`tests/E2E/cuentas.js`). `playwright.config.js` levanta `php -S` con `tests/E2E/servidor.php`, que **fuerza la base
`ped_biblioteca_dev`**; nunca apuntes las pruebas a la base real. Inician sesión una vez y guardan las cookies en
`tests/E2E/.sesiones/` (ignorado) por el límite de 5 logins por minuto.

Las pruebas **nunca** tocan la base real: `phpunit.xml` fuerza `MONGO_DATABASE=ped_biblioteca_test` y el arnés
(`tests/Support/MongoPrueba.php`) se niega a operar sobre cualquier base cuyo nombre no termine en `_test`.

## Integración continua

`.github/workflows/ci.yml` (GitHub Actions) ejecuta, en cada push y pull request: `composer lint`, `composer analyse`, `vendor/bin/phpunit` (con un MongoDB 7 propio del flujo; las pruebas usan `ped_biblioteca_test`), `npm run test:js` y `npm run build`. No usa secretos ni toca la base real. Los E2E (Playwright) siguen siendo locales: necesitan sembrar las cuentas de `ped_biblioteca_dev`.

## Rendimiento

- `npm run build` empaqueta antes el CSS/JS del tema (`scripts/empaquetar-tema.mjs` → `public/tema/`, no se versiona) y luego ejecuta Vite.
- `php artisan mongo:indices [--base=<base>]` crea los índices de MongoDB (es idempotente). Ejecútalo tras cada despliegue y, la primera vez, después de un respaldo.
- `php scripts/bench_busqueda.php sembrar|medir|indices|quitar` mide la búsqueda sobre una base sintética `ped_biblioteca_perf` (nunca la real).
- Las cifras del panel de administración se cachean 5 minutos.

## Búsqueda y corrector

- **`BUSQUEDA_MODERNA=true`**: ordena por relevancia con un índice de texto en español (ignora tildes, encuentra plurales), devuelve un fragmento con `<mark>` y sirve la imagen por `/api/v1/busqueda/imagen/{id}`. Antes, en cada base: `php artisan mongo:indices` (crea el índice de texto; **en la base real puede tardar: ejecútalo tras un respaldo**) y `php artisan busqueda:reconstruir` (llena la copia liviana `busqueda_texto`; repetirlo si se cargó contenido sin pasar por la aplicación). Si el índice falta o no hay resultados, responde como siempre.
- **`CORRECTOR_INTERNO=true`**: habilita `POST /api/v1/corregir`. Antes: `php artisan corrector:construir` (lee `palabras` y el catálogo y escribe `storage/app/corrector/indice.sqlite`, ~1 min y ~60 MB; **reconstruir tras cargar contenido o palabras nuevas**). Sin el archivo responde `503`; apagado, `404`; en ambos casos el cliente usa el servicio externo de `VITE_CORRECTOR_URL`.
- Mediciones: `scripts/bench_busqueda_real.php` y `scripts/bench_corrector_real.php` (solo sobre bases `_test` o `_copia_test`). Cifras en `DOCUMENTACION_MEJORAMIENTO/INFORME_BUSQUEDA_FASE_9B1.md`.

## Asistente de IA y búsqueda por significado

Requieren **Ollama en el servidor** (el navegador ya no habla con él). Modelos: `ollama pull qwen3.5:4b` (chat) y `ollama pull bge-m3` (significado, ~1,2 GB); `IA_URL` apunta a Ollama.

- **`ASISTENTE_SERVIDOR=true`**: los usuarios con sesión ven el botón del asistente en la página de un contenido. Límite de 20 preguntas por minuto por usuario. El texto sale de la base (no del navegador) y la respuesta se sanea en el cliente. Con Ollama caído responde 503.
- **`BUSQUEDA_SEMANTICA=true`** (con `IA_MODELO_EMBEDDINGS=bge-m3`): antes, `php artisan busqueda:vectorizar` (solo calcula lo nuevo o cambiado; ~2,5 min para 2.600 contenidos; **repetir tras cargar contenido**; en la base real ejecútalo tras un respaldo). Sin modelo, sin vectores o con Ollama caído la búsqueda responde como siempre.
- `php -S` (un solo hilo) bloquea otras peticiones mientras responde el asistente: en producción usa PHP-FPM o Apache.
- Mediciones: `scripts/bench_semantica_real.php` y `scripts/bench_asistente_real.php` (solo bases `_test` o `_copia_test`). Cifras en `DOCUMENTACION_MEJORAMIENTO/INFORME_ASISTENTE_Y_SEMANTICA_FASE_9B2.md`.

## Estadísticas de uso, estado e i18n

- Docentes y administradores ven `/estadisticas-uso` (menú «Estadísticas de uso»): búsquedas sin resultado, más frecuentes, contenido más consultado y consultas por curso, sin datos de personas. Las cifras se refrescan cada 5 minutos. Medición: `MONGO_DATABASE=ped_biblioteca_test php scripts/bench_uso.php`.
- Frontend: la sesión se comparte con Pinia (`resources/js/stores/sesion.ts`); `npm run tipos` revisa los `.ts` (necesita Node 22.18 o superior para `npm run test:js`).
- Textos: `resources/js/i18n/es.json` (corregir ortografía aquí) y `en.json`; `node scripts/textos_sin_traducir.mjs` cuenta lo que falta migrar.

## Operación y monitoreo

- `GET /up`: la aplicación responde (comprobación de Laravel). `GET /api/v1/salud`: además hace ping a MongoDB (espera máx. 2 s) y responde `503` si no contesta; nunca devuelve versiones ni la URI.
- Logs en JSON (una línea por evento): `LOG_CHANNEL=json` escribe en `storage/logs/laravel.json.log`. Por defecto no cambia nada.
- `docker compose up --build` levanta la app y un MongoDB 7 vacío (`ped_biblioteca_dev`) en http://localhost:8000. Es para desarrollo; no apunta a la base real.

## Verificación en dos pasos (opcional)

Con `AUTH_2FA=true` en `.env`, los **docentes y administradores** pueden activar un segundo factor TOTP (Google Authenticator, Aegis, etc.): `POST /api/v1/perfil/2fa/activar` devuelve el secreto y la URI `otpauth://` (una sola vez), `.../confirmar` con un código lo activa y `.../desactivar` exige un código válido. Con el 2FA activo, `POST /api/v1/sesion` responde `401` con `requiere_2fa: true` hasta recibir `codigo`; un código no se reutiliza y solo vale ±30 s. Los estudiantes nunca lo necesitan. Con `AUTH_2FA=false` (por defecto) todo funciona como antes y esas rutas responden `404`. **No hay recuperación automática:** si un docente pierde el teléfono, un administrador debe quitar `dos_factores` de su documento en `usuarios`. El secreto se guarda en `usuarios.dos_factores` y nunca sale en una respuesta.

## Respaldo y restauración de MongoDB

```bash
php artisan mongo:respaldar                                   # respalda la base configurada
php artisan mongo:restaurar <carpeta> --base=<base>_test      # restaura (solo en bases *_test salvo --forzar)
```

El respaldo se guarda en `storage/app/respaldos/<base>-<fecha>/` (un `.jsonl` por colección más un
`manifiesto.json` con los conteos). Esa carpeta no se versiona: **cópiala fuera del equipo**.
El respaldo completo ocupa unos 2,4 GB.

**Comprobado de extremo a extremo (Fase 7):** respaldar `ped_biblioteca_dev` y restaurar en `ped_biblioteca_restaura_test` dejó las 15 colecciones y los 173 documentos idénticos; restaurar nunca escribe en la base de origen.

Rotación recomendada:

- Respaldo **semanal** y antes de cada `contenido:sanear --aplicar`, `usuarios:hashear-passwords` o actualización de dependencias.
- Conservar los **4 últimos semanales** y 1 mensual; borrar el resto de `storage/app/respaldos/`.
- Copiar cada respaldo **fuera del equipo** (disco externo o almacenamiento de la institución), nunca solo en esta máquina.
- Probar una restauración en una base `*_test` al menos una vez por trimestre: un respaldo sin probar no cuenta.

**Programarlo (opcional):** con `RESPALDO_PROGRAMADO=true` en `.env`, cada domingo a las 02:00 se ejecuta `mongo:respaldar` y a las 03:00 `mongo:rotar-respaldos` (conserva los 4 últimos y el último de 1 mes anterior; `--conservar`, `--mensuales`, `--dry-run`; nunca borra el más reciente ni carpetas con otro nombre). Hay que ejecutar `php artisan schedule:run` **cada minuto** (cron en Linux; en Windows, una tarea del Programador de tareas). La copia fuera del equipo sigue siendo manual.

## Estructura

```
routes/api_v1.php            API versionada (/api/v1), nombres v1.<modulo>.<accion>; la carga bootstrap/app.php
routes/web.php              SPA (comodín) y /api/check-connection
app/Http/Controllers/Api/V1/ Controladores delgados: validan (FormRequest), llaman al servicio y responden
app/Services/                Reglas de negocio por dominio; reciben un Actor (id, rol), nunca Request ni Session
app/Repositories/            Acceso a MongoDB por colección (extienden Repositorio; usan app/Mongo/Conexion)
app/Support/                 Entrada, Propiedad, HtmlSeguro, SubidaSegura, Problema (RFC 9457), Actor, SesionActual…
app/Exceptions/              ErrorDeNegocio (estado + detalle) y su conversión a problem+json
app/Console/Commands/        Comandos artisan (mongo:respaldar, mongo:restaurar, usuarios:hashear-passwords…)
docs/api/openapi.yaml        Contrato de la API v1 (ContratoApiTest exige que coincida con las rutas)
resources/js/               SPA Vue 3 (Vite); services/*.js son el único lugar que conoce las URL; shell/ = JS del layout Blade;
                            mixins/ y utils/ (sanear con DOMPurify); componentes grandes = .vue + .script.js + .css
tests/E2E/ y tests/JS/       Playwright (flujos reales) y pruebas unitarias del cliente
tests/Feature/V1/            Pruebas por módulo de la API v1; tests/Support = arnés de MongoDB de prueba
docs/superpowers/            Diseños y planes de implementación
DOCUMENTACION_MEJORAMIENTO/  Auditorías, matriz de hallazgos y plan de mejoramiento
```

### Añadir un módulo a la API

1. Repositorio en `app/Repositories` (una colección), servicio en `app/Services` y controlador en `Api/V1`.
2. Ruta en `routes/api_v1.php` con nombre `v1.<modulo>.<accion>` y su middleware (`autenticado`, `rol:…`; o pública, y entonces
   se declara en `ContratoApiTest::PUBLICAS`).
3. Documentarla en `docs/api/openapi.yaml` (rutas relativas a `/api/v1`) y escribir la prueba en `tests/Feature/V1`.
4. Los errores se responden como `application/problem+json` (RFC 9457): lanza `ErrorDeNegocio` o usa `Entrada::rechazar`.

## Rutas de mantenimiento retiradas

Las rutas de mantenimiento heredadas (`/api/diccionario`, `limpiar-bd`, `insertar-*`, `copiar`, `migrar-*`, `bajar-peso`…) y sus
controladores **se eliminaron en la Fase 9A**: responden `404` para todos (el cliente no las usaba). Detalle de lo cerrado y lo pendiente en
[`DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`](DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md).

## Acceso por perfil

Las rutas de `/api/v1` se agrupan en `routes/api_v1.php`: **públicas** (consulta del catálogo, sesión, registro de
estudiantes), **autenticadas** (`autenticado`), **docente y administrador** (`rol:docente,administrador`) y
**solo administrador** (`rol:administrador`). Sin sesión responden `401`; con otro perfil, `403`. Además, solo el
autor (o un administrador) modifica publicaciones, comentarios y respuestas; los foros los gestiona su profesor y
solo los participantes los leen; los apuntes, el historial y las notificaciones son personales. La prueba
`RutasProtegidasTest` falla si se añade una ruta sin clasificar.

## Contraseñas y comandos de datos

Las contraseñas nuevas y los cambios se guardan con hash (bcrypt). Las cuentas antiguas con la clave en texto plano
siguen entrando y se convierten solas al iniciar sesión. El inicio de sesión admite 5 intentos por minuto por
correo e IP (después `429`). Dos comandos **opt-in** actúan sobre datos ya guardados; ambos exigen
`--confirmo-respaldo` y, fuera de bases `*_test`, `--forzar`; haz antes `php artisan mongo:respaldar`:

```powershell
php artisan usuarios:hashear-passwords --confirmo-respaldo   # convierte las claves que sigan en texto plano
php artisan contenido:sanear                                  # solo informa qué HTML se limpiaría
php artisan contenido:sanear --aplicar --confirmo-respaldo    # limpia nombres, foros, publicaciones y respuestas
```

Las entradas se validan con `FormRequest` (`app/Http/Requests`): un dato inválido responde `422` con
`{mensaje, campo, errores}` y un identificador mal formado nunca produce `500`. Los textos con HTML (nombres, foros,
publicaciones) se sanean en el servidor con `App\Support\HtmlSeguro`.

## Tiempo real, PWA y accesibilidad

- **Tiempo real (N5):** la campana y los foros ya no consultan cada 10 s. `GET /api/v1/novedades` devuelve un resumen con `huella` y ETag (304 si nada cambió); el cliente (`resources/js/services/tiempoReal.ts`) sondea 10 s y espacia ×1,5 hasta 60 s sin cambios, se pausa con la pestaña oculta y se detiene ante 401/403/404/422. Con `TIEMPO_REAL_SSE=true` prefiere `GET /api/v1/eventos` (SSE, ventana de 25 s, máximo `TIEMPO_REAL_MAX` conexiones; 503 con `Retry-After` al pasarse) y cae al sondeo tras 2 errores seguidos. **Cada conexión SSE ocupa un proceso PHP**: úsalo con PHP-FPM/Apache; con `php -S` el canal se desactiva solo y se usa el sondeo.
- **PWA (N7):** con `PWA=true` se sirve el manifiesto y se registra `public/sw.js` (generado en `npm run build` por `scripts/generar-sw.mjs`, ignorado por Git). Solo guarda contenido público (assets, catálogo, imágenes) y una carcasa anónima; la API personal nunca se cachea y al cerrar sesión se vacían los datos guardados. **Requiere HTTPS o `localhost`** (en `http://IP-de-la-red` el navegador no lo registra). Para apagarlo: `PWA=false` y recargar; para limpiar en un navegador, «Borrar datos del sitio».
- **Accesibilidad y tema (N13):** `resources/css/tokens.css` (variables `--bp-*`, contraste AA, foco visible, enlace «Saltar al contenido», `prefers-reduced-motion`). Modo oscuro opcional con `TEMA_OSCURO=true` (interruptor en la barra superior; sigue al sistema hasta que el usuario elige). `tests/E2E/accesibilidad.spec.js` corre axe-core (0 críticas y 0 serias en 6 pantallas) y comprueba 375 px sin desplazamiento lateral.
- Las pruebas E2E levantan además un servidor con `PWA=true` en el puerto siguiente (`pwa.spec.js`) y siempre usan el build aunque haya `npm run dev` abierto.

## Tareas en segundo plano (N6)

- **Cola propia sobre MongoDB** (colección `tareas`): la app no tiene base SQL, así que no usa la cola de Laravel. Con `TAREAS_SEGUNDO_PLANO=false` (por defecto) cada tarea se ejecuta en línea, igual que antes. Con `true`, `POST /api/v1/apuntes/pdf` responde `202` con `{id, estado}` y la tarea se consulta en `GET /api/v1/tareas/{id}`; cada contenido nuevo deja pendiente (una sola vez) la vectorización si hay `IA_MODELO_EMBEDDINGS`.
- **Estado:** `php artisan tareas:estado` muestra pendientes/en proceso/fallidas y sale con código 1 si la cola está atascada (pendiente de más de 5 min) o hay fallidas: úsalo en el monitoreo. `tareas:procesar` también deja un `Log::warning('Cola atascada…')`.
- **E2E:** `E2E_BASE=ped_ci_dev` (cualquier `ped_*_dev`) corre Playwright contra otra base, p. ej. una vacía sembrada con `php artisan e2e:sembrar --base=ped_ci_dev` (igual que el CI). `LOGIN_POR_MINUTO` (por defecto 5) solo se sube en los servidores E2E.
- **Procesador:** `php artisan tareas:procesar` (bucle de ~55 s) o, programado, `* * * * * php artisan schedule:run` (o `php artisan schedule:work` en desarrollo): el Scheduler lo lanza cada minuto cuando la bandera está encendida. Reintenta hasta `TAREAS_INTENTOS`, recupera tareas abandonadas tras `TAREAS_CADUCIDAD` s y purga las completadas a los `TAREAS_RETENCION_DIAS` días.
- **PDF de apuntes privado:** ahora se guarda en `storage/app/apuntes-pdf` con nombre único y se descarga en `GET /api/v1/apuntes/pdf/{archivo}` solo el dueño (otro caso: 404). Antes iba a `public/pdfgenerados/apunte_usuario<id>.pdf`, legible por cualquiera que adivinara el id: **conviene vaciar `public/pdfgenerados`** de los PDF viejos (ya no se usan; la carpeta sigue ignorada por Git).
- **E2E en el CI:** `php artisan e2e:sembrar --base=ped_biblioteca_dev` crea las 3 cuentas de `tests/E2E/cuentas.js` (se niega si la base no termina en `_dev` o `_test`). El job `e2e` de `.github/workflows/ci.yml` no se pudo ejecutar en GitHub desde aquí, por eso es `continue-on-error` hasta que pase una vez.
