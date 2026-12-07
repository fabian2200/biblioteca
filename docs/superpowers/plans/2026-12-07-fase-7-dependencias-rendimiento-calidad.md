# Fase 7 — Dependencias, rendimiento y calidad: plan de implementación

> **Para agentes:** usar superpowers:executing-plans (ledger en `.superpowers/sdd/2026-12-07-fase-7-dependencias-rendimiento-calidad/progress.md`). Casillas `- [ ]`. Un commit al cerrar la fase, con todo verificado (autorización del 2026-12-07; sin push).

**Meta:** cerrar los avisos de dependencias, medir y acelerar lo que más pesa (búsqueda, dashboard, portada), fijar estándares de calidad (Pint, PHPStan) y dejar respaldo/restauración probados, con mediciones antes/después en `DOCUMENTACION_MEJORAMIENTO/`.

**Arquitectura:** sin cambios de comportamiento visibles; cada mejora con su medición (`explain`, tiempo de respuesta, peticiones) y su prueba. Las pruebas PHP siguen en `ped_biblioteca_test`; las E2E en `ped_biblioteca_dev` (`npm run build && npm run e2e`); nada contra la base real sin copia previa.

**Stack:** Composer/npm audit, MongoDB (`explain`, índices), Laravel Cache, Laravel Pint, PHPStan/Larastan, Vite, Playwright.

**Spec:** `docs/superpowers/specs/2026-12-07-mejoramiento-biblioteca-design.md` §5, Fase 7 (criterio: sin avisos altos; mediciones antes/después; informes en `DOCUMENTACION_MEJORAMIENTO/`).

## Restricciones globales
- Suite en verde en cada tarea: `vendor/bin/phpunit` (294), `npm run test:js` (4), `npm run e2e` (21).
- `composer update`/`npm audit fix` solo **dentro de la serie actual** (sin saltos mayores); probar antes y después.
- Índices y `explain` primero en una **copia** de la base (`mongo:respaldar` → restaurar con otro nombre); nunca crear índices en `ped_biblioteca` sin autorización.
- Los criterios de la Fase 6 que quedaron abiertos entran aquí: **portada < 40 peticiones** (hoy 52).
- Fuera de la fase: estilos y maquetación; mejoras nuevas (Fase 9).

## Review Focus
- Un índice nuevo no cambia el orden ni el contenido de los resultados de búsqueda (misma prueba antes y después con datos sembrados).
- La caché del dashboard se invalida o caduca: un alta de estudiante/docente se ve en el dashboard en ≤ el TTL documentado y nunca muestra datos de otro rol.
- Empaquetar el CSS/JS del tema no cambia el orden de carga ni rompe `url()` relativas (fuentes e imágenes); comparar capturas de portada, `/admin`, `/mi-comunidad`.
- Borrado de usuario/contenido: no deja huérfanos en favoritos, foros, comunidad ni notificaciones (comprobar en copia).
- Restaurar un respaldo sobre una base con nombre distinto no toca `ped_biblioteca`.

## Tareas
### T1 — Dependencias (B4)
- [ ] `composer audit` y `npm audit`: listar avisos altos (hoy npm: 3 moderados + 4 altos; composer con avisos de Symfony) y la serie permitida de cada paquete.
- [ ] `composer update` / `npm audit fix` sin saltos mayores; suites completas antes y después; registrar lo que quedó sin arreglo y por qué.
### T2 — Portada < 40 peticiones
- [ ] Empaquetar con Vite los CSS y JS del tema de `vue.blade.php` (35 etiquetas): conservar el orden y la resolución de `url()`; cargar `app-email.css` (0,9 MB) solo en `historial`; `datatables`/`sparkline` bajo demanda en las pantallas que los usan.
- [ ] Medir con `scratchpad`/script Playwright (peticiones, MB) y comparar capturas de 3 pantallas. Meta: < 40 peticiones y ≤ 4 MB.
### T3 — Búsqueda e índices (C2)
- [ ] Medir con `explain` (en copia) la búsqueda por palabras que hoy recorre el índice en PHP; proponer índices (`texto`/prefijos) y mover el filtrado a MongoDB; prueba de equivalencia de resultados con datos sembrados.
- [ ] Numeración de contenido: reemplazar «último + 1» por un contador atómico (`findOneAndUpdate` con `$inc`); prueba con dos altas simultáneas.
### T4 — Dashboard, N+1 y ping (C3)
- [ ] `AdminController::datosDashboard`/servicio de estadísticas: caché con TTL (p. ej. 5 min) y prueba de invalidación; revisar N+1 en foros y comunidad (consultas por elemento).
- [ ] El ping a Google de `/api/check-connection`: sustituir por una comprobación local o con tiempo máximo corto; prueba.
### T5 — Ids y borrado multi-colección (C4)
- [ ] Borrar usuario/contenido/foro limpia favoritos, historial, notificaciones y comentarios relacionados (servicio + prueba por colección); ids como `ObjectId` en una sola función.
### T6 — PDFs (C5) y contenido HTML
- [ ] Revisar la exportación a PDF (hoy `html2pdf` en cliente, escala 3): medir tiempo/peso y ajustar; sanear en servidor el HTML de `contenido` que hoy solo purifica al guardar (comprobar cada ruta de escritura).
### T7 — Calidad (Pint y PHPStan)
- [ ] Laravel Pint con el preset de Laravel y PHPStan/Larastan nivel 5 sobre `app/`; arreglar lo automático, registrar el resto en una línea base (`phpstan-baseline.neon`); scripts `composer lint` y `composer analyse`; pruebas verdes.
### T8 — Respaldo y restauración (B7)
- [ ] `mongo:respaldar` + `mongo:restaurar` probados de punta a punta hacia una base con otro nombre (conteos por colección iguales); documentar en README la rotación y dónde guardar los respaldos.
### T9 — Cierre
- [ ] Mediciones antes/después en `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md` y un informe `INFORME_RENDIMIENTO_FASE_7.md`; README; suites completas; commit `feat(calidad): Fase 7`; plan de la Fase 9/10 según lo que decida el responsable.

## Pendiente heredado (decidir en esta fase o la siguiente)
- Credencial de Atlas en el historial de Git (reescribir historial requiere autorización expresa).
- Rutas de mantenimiento diferidas en `routes/web.php` (`bajar-peso`, `copiar`, `crear-tabla-contenido`, `migrar-*`, `diccionario`, `limpiar-*`, `insertar-*`, `agregar-tildes`): retirar o moverlas a comandos artisan.
- Líneas `MIX_*` del `.env` local (inofensivas).
