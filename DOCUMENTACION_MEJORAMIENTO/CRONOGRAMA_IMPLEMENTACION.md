# CRONOGRAMA DE IMPLEMENTACIÓN — BiblioPED

Por fases y dependencias, **sin fechas de inicio ni disponibilidad de personal** (no se conocen). Duraciones relativas según el esfuerzo de `PLAN_MEJORAMIENTO.md`.

| Fase | Contenido | Dependencias | Duración relativa | Hito / resultado |
|---|---|---|---|---|
| 0. Preparación | Rama de trabajo, punto de recuperación, BD Mongo de prueba, copia de `usuarios`, dejar fuera los 7 archivos sin commit | Autorización del plan; datos de prueba | S | Entorno aislado listo |
| 1. Contención | A3 (secreto y rotación), A2 (rutas de mantenimiento), A6 (regex) | Fase 0 | S | Superficie crítica reducida |
| 2. Control de acceso | A1 (middleware), A5 (autorización por objeto), B6 (pruebas de auth/autorización en paralelo) | Fase 1; identificación del administrador | M–L | Rutas sensibles solo con rol; pruebas verdes |
| 3. Credenciales y entradas | A4 (hash gradual), A7 (subidas), B2 (Form Requests), B3 (HTML) | Fase 2 | L | Contraseñas con hash; validación en endpoints críticos |
| 4. Cambios coordinados | B1 (CSRF + POST/DELETE en front y back), B5 (configuración externa) | Fase 3 | M | Sin excepciones CSRF; configuración por `.env` |
| 5. Dependencias y operación | B4 (actualizaciones), B7 (respaldo), B8 (corrector) | Pruebas de fases 2–4 | M | `composer audit`/`npm audit` sin avisos altos; respaldo documentado |
| 6. Rendimiento y calidad | C1–C5, C7–C9 con mediciones antes/después | Acceso a datos de prueba | M–L | Bundle y consultas medidos; UX menor corregida |
| 7. Cierre | Pruebas completas, `INFORME_PRUEBAS.md`, `INFORME_FINAL.md`, revisión de pendientes | Fases 1–6 | S–M | Informe final con limitaciones |

**Puntos de control:** al final de las fases 2, 4 y 7 se presenta el avance y se espera validación. Las acciones de riesgo alto (A4, retirada de rutas, rotación de credencial, tocar el corrector) se autorizan una a una antes de ejecutarse.

**Indicadores de seguimiento:** % de hallazgos corregidos por prioridad, rutas con middleware, pruebas exitosas, avisos pendientes de `composer`/`npm audit`, tamaño de bundle, errores 500 en `laravel.log`.
