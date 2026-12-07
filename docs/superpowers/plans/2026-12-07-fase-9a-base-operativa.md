# Fase 9A — Base operativa: plan de implementación

> **Para agentes:** usar superpowers:executing-plans (ledger en `.superpowers/sdd/2026-12-07-fase-9a-base-operativa/progress.md`). Casillas `- [ ]`. Un commit al cerrar la fase con todo verificado (autorización vigente: sin push, nunca `.env`, nunca la base real `ped_biblioteca`).

**Meta:** dejar la operación del sistema sólida y repetible: retirar las rutas de mantenimiento heredadas, salud y logs, respaldos programados con rotación, CI y análisis estático más estricto, y 2FA opcional para docentes/administradores. Todo aditivo, con bandera en `.env` y la app igual con la mejora apagada.

**Arquitectura:** sin cambios de comportamiento para estudiantes. Cada mejora = servicio/comando pequeño + prueba + documentación. La sesión actual (`SesionActual`) se conserva; Sanctum no se activa (ver Ruling previsto en T5).

**Stack:** Laravel 12, MongoDB, scheduler de Laravel, GitHub Actions, Docker Compose, PHPStan/Larastan, TOTP (RFC 6238).

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` §9, lote 9A = N11, N6, N10, N8 + limpieza heredada (rutas de mantenimiento, credencial de Atlas). Lotes 9B (búsqueda e IA: N1–N4) y 9C (experiencia: N5, N7, N9, N12–N14) se planifican aparte.

## Restricciones globales
- Suites en verde en cada tarea: `vendor/bin/phpunit` (315), `npm run test:js` (4), `npm run build && npm run e2e` (21), `composer lint`, `composer analyse`.
- Cada mejora con bandera en `.env`/`.env.example` y comportamiento anterior intacto si está apagada.
- Pruebas solo en `ped_biblioteca_test`; E2E y pruebas manuales en `ped_biblioteca_dev`.
- **No** reescribir el historial de Git ni hacer push; la rotación de la credencial de Atlas es acción del propietario y solo se documenta.
- Fuera de la fase: búsqueda, IA, PWA, tiempo real, estilos (lotes 9B/9C).

## Review Focus
- Retirar una ruta de mantenimiento no deja un enlace del cliente roto ni un 500: las rutas retiradas responden 404 y ningún `resources/js` las llama.
- `/up` y `/api/v1/salud` no exponen versiones, URI de Mongo ni credenciales, y `/salud` falla (503) si Mongo no responde.
- La rotación de respaldos nunca borra el último respaldo ni carpetas que no sigan el patrón `<base>-<fecha>`.
- 2FA apagado: el login es idéntico al actual; 2FA encendido: un código reutilizado o fuera de ventana se rechaza, y un estudiante nunca es obligado a usarlo.
- CI: el flujo no necesita secretos y no apunta a `ped_biblioteca` (solo bases `_test`/`_dev` del servicio Mongo del propio CI).

## Tareas

### T1 — Rutas de mantenimiento heredadas
**Archivos:** `routes/web.php`, `app/Http/Controllers/{Datos,Diccionario,Imagen,PalabrasBD}Controller.php`, `tests/Feature/RutasMantenimientoTest.php`, `README.md` (§Precaución con las rutas de mantenimiento).
- [ ] Inventario: por cada una de las 13 rutas `POST /api/...` del grupo `rol:administrador`, buscar usos en `resources/js` y `resources/views`; registrar en el ledger cuáles se usan. Esperado: ninguna.
- [ ] Prueba roja `test_rutas_de_mantenimiento_retiradas_responden_404` (13 rutas, con sesión de administrador → 404). Verla fallar.
- [ ] Retirar rutas y controladores heredados; `ImagenController` (bajar-peso) solo si el inventario confirma que no se usa, si no se deja y se anota. Eliminar el `Undefined variable $collection` de la baseline de PHPStan al desaparecer `DatosController`.
- [ ] Actualizar `RutasMantenimientoTest` (el contrato «anónimo 401 / estudiante 403» pasa a «404 para todos») y el README; regenerar baseline.
- [ ] Verificación: suites completas.

### T2 — Salud y logs estructurados (N10)
**Archivos:** `bootstrap/app.php`, `app/Http/Controllers/Api/V1/SaludController.php` (nuevo), `routes/api_v1.php`, `config/logging.php`, `docker-compose.yml`, `Dockerfile`, `README.md`.
- [ ] `->withRouting(health: '/up')` en `bootstrap/app.php`. Prueba: `GET /up` → 200.
- [ ] `GET /api/v1/salud` → `{estado:'ok', mongo:'ok'}` (ping a Mongo con timeout 2 s); 503 `{estado:'degradado', mongo:'caido'}` si falla. Sin versiones ni URI. Pruebas: ok, caído (cliente apuntado a puerto cerrado), cuerpo sin la cadena `mongodb://`.
- [ ] Canal de log `json` (una línea JSON por evento) seleccionable con `LOG_CHANNEL=json`; el por defecto no cambia. Prueba: el handler escribe JSON válido con `nivel` y `mensaje`.
- [ ] `docker-compose.yml` (php-fpm/`php artisan serve` + `mongo:7`) y `Dockerfile`; arranque en un comando documentado. Verificación manual: `docker compose up` y `/up` responde (si Docker no está instalado, anotarlo como no verificado).

### T3 — Respaldos programados y rotación (N6)
**Archivos:** `app/Console/Commands/MongoRotarRespaldos.php` (nuevo), `routes/console.php`, `tests/Feature/RotarRespaldosTest.php`, `README.md`.
- [ ] `mongo:rotar-respaldos {--conservar=4} {--mensuales=1} {--dry-run}`: ordena carpetas `^<base>-\d{8}-\d{6}$` de `storage/app/respaldos`, conserva las N últimas (más una por mes), borra el resto. Pruebas con carpetas falsas en un directorio temporal: conserva N; ignora carpetas con otro nombre; nunca borra la más reciente aunque `--conservar=0`; `--dry-run` no borra.
- [ ] Programación en `routes/console.php`: `Schedule::command('mongo:respaldar')->weeklyOn(0, '02:00')` seguido de la rotación, solo si `RESPALDO_PROGRAMADO=true`. Prueba: con la bandera apagada no hay eventos; encendida, aparecen los dos (`Schedule::events()`).
- [ ] README: cómo activar `php artisan schedule:run` (Programador de tareas de Windows / cron) y dónde copiar fuera del equipo.
- [ ] Ruling previsto: las colas (`QUEUE_CONNECTION`) no se activan; hoy no hay trabajos en servidor (el PDF corre en el cliente). Se crea la cola cuando 9B (embeddings) lo necesite.

### T4 — Calidad continua (N11)
**Archivos:** `.github/workflows/ci.yml`, `phpstan.neon`, `phpstan-baseline.neon`, `README.md`.
- [ ] `ci.yml`: servicio `mongo:7`; pasos `composer install`, `composer lint`, `composer analyse`, `vendor/bin/phpunit`, `npm ci`, `npm run test:js`, `npm run build`, Playwright con las cuentas sembradas de la base `_dev` del servicio. Sin secretos. Validar la sintaxis localmente (`npx --yes @action-validator/cli` o revisión manual) y marcar «no ejecutado en GitHub» en el ledger.
- [ ] Subir PHPStan a nivel 6 corrigiendo (no ocultando) los avisos nuevos; la baseline debe quedar con menos entradas que las 15 actuales o sin crecer, con cada entrada justificada.
- [ ] Ruling previsto: **no migrar a Pest** (315 pruebas PHPUnit en verde; reescribirlas no aporta); queda como opción futura.
- [ ] Verificación: `composer lint && composer analyse` y suites.

### T5 — Autenticación: políticas y 2FA opcional (N8)
**Archivos:** `app/Support/Totp.php` (nuevo), `app/Services/SesionService.php`, `app/Http/Controllers/Api/V1/SesionController.php`, `app/Http/Controllers/Api/V1/PerfilController.php`, `app/Http/Requests/*`, `resources/js/components/` (pantalla de activación y paso de código), pruebas `tests/Unit/TotpTest.php`, `tests/Feature/V1/DosFactoresTest.php`, E2E.
- [ ] `Totp::codigo(string $secretoBase32, int $momento): string` y `Totp::verificar(string $secreto, string $codigo, int $momento, int $ventana = 1): bool` (RFC 6238, SHA-1, 30 s, 6 dígitos). Prueba con los vectores del RFC 6238 (p. ej. `94287082` a T=59 con secreto `12345678901234567890`, truncado a 6 dígitos → `287082`).
- [ ] Bandera `AUTH_2FA=false` por defecto. Con ella apagada el login es idéntico (prueba de regresión: el test de login actual no cambia).
- [ ] Endpoints `POST /api/v1/perfil/2fa/activar` (devuelve secreto y URI `otpauth://`), `POST .../2fa/confirmar {codigo}`, `POST .../2fa/desactivar {codigo}` y paso extra en `POST /api/v1/sesion` si el usuario tiene 2FA (respuesta 401 problem+json `requiere_2fa`; reintento con `codigo`). Solo docentes y administradores; estudiante → 403. Secreto guardado en `usuarios.dos_factores.secreto`; `OcultarCredenciales` debe ocultarlo en toda respuesta.
- [ ] Rechazar código reutilizado dentro de la ventana (guardar `ultimo_paso`), y fuera de ventana. Limitar intentos (reutilizar el limitador de login existente).
- [ ] Políticas centralizadas: reemplazar los `exigirAutorOAdmin`/`exigirAutoria` repetidos en servicios por una clase `app/Support/Politicas.php` con métodos puros (`puedeEditar(Actor, ?string $idAutor): bool`); pruebas de tabla rol × autoría. Sin cambiar respuestas existentes (las suites actuales deben seguir verdes sin tocarlas).
- [ ] E2E: login con 2FA activado en `ped_biblioteca_dev` (código calculado en la prueba con el mismo algoritmo).
- [ ] Ruling previsto: **no activar Sanctum SPA/tokens**; la sesión de servidor ya cubre el caso, y añadir un segundo mecanismo ampliaría la superficie sin necesidad. Sanctum queda instalado pero inactivo.

### T6 — Credencial de Atlas y cierre
**Archivos:** `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`, `DOCUMENTACION_MEJORAMIENTO/RUNBOOK_CREDENCIALES.md` (nuevo), `README.md`.
- [ ] Runbook: pasos para que el propietario **rote** la credencial de Atlas (crear usuario nuevo, actualizar `.env`, revocar el anterior) y cómo comprobar que ya no sirve; explícito que el historial no se reescribe y por qué (invalidar la clave basta).
- [ ] Registro de cambios «Fase 9A» con tabla de lo cambiado; README con `/up`, `/api/v1/salud`, scheduler, CI, 2FA, Docker.
- [ ] Suites completas y `composer lint`/`analyse`; commit `feat(operacion): Fase 9A` con el trailer; ledger final con «Rulings I made» y «Deferred minors».

## Autorrevisión
- Cobertura del spec: N11 → T4, N6 → T3, N10 → T2, N8 → T5, heredado → T1/T6. Pest y colas quedan como rulings explícitos, no omisiones.
- Las firmas de T5 (`Totp::codigo`, `Totp::verificar`, `Politicas::puedeEditar`) son las únicas que otras tareas consumen; T4 solo depende de que T1 haya retirado la entrada de la baseline.
- Riesgo mayor: T5 (toca el login). Va última de código y con prueba de regresión de login antes de cambiar nada.
