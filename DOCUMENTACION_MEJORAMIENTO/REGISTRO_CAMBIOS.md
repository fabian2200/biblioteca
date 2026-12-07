# Registro de cambios — mejoramiento v2

Rama `mejoramiento/v2`. Cada entrada dice qué se hizo, por qué y qué sigue abierto.

## Fase 0 — Preparación (cerrada)
- Conexión a MongoDB por `.env` (`config/mongo.php`) y base de prueba aislada `ped_biblioteca_test` (forzada en `phpunit.xml`).
- Arnés de pruebas (`Tests\Support\MongoPrueba`, trait `UsaMongoDePrueba`) y pruebas de caracterización de los flujos existentes.
- Respaldo y restauración (`mongo:respaldar`, `mongo:restaurar`); la restauración se niega sobre colecciones no vacías.
- README real del proyecto.

## Fase 1 — Contención (cerrada, a falta de las decisiones del responsable)

| Hallazgo | Qué se hizo | Pruebas |
|---|---|---|
| A2 — rutas de mantenimiento públicas y por GET (algunas escribían/borraban) | 13 rutas pasan a POST con middleware `rol:administrador` (nuevo `ExigirRol`); anónimo `401`, otro rol `403` | `ExigirRolTest`, `RutasMantenimientoTest` |
| A0 — contraseñas en respuestas JSON | `OcultarCredenciales` las quita de toda respuesta de `/api`; la edición de usuarios ya no anula la contraseña si llega vacía | `OcultarCredencialesTest`, `CredencialesOcultasTest` |
| A6 — regex sin escapar, parámetros sin validar, duplicados y escaneo completo | Helper `Entrada` (texto, página, filtro, UTF-8, `patron` con `preg_quote`) aplicado a búsqueda, paginación, historial, favoritos, recomendaciones y foros; paginación en la base con `$limit`; el total se cuenta en la base; el escaneo de la rama de pocos resultados excluye `imagen` y la recupera solo de los 10 finales; ya no se repiten resultados | `EntradaTest`, `BusquedaEntradaTest`, `FiltrosEntradaTest`, `BusquedaPaginacionTest` |
| A7 — subidas sin control | `SubidaSegura`: nombre UUID, extensión por MIME detectado y lista permitida, tamaño máximo; `.htaccess` bloquea scripts en las carpetas de subida | `SubidasSegurasTest` |
| A3 — credencial de Atlas en el código | Líneas comentadas retiradas | `SinSecretosTest` |

**Verificación a escala real** (copia de la base real, `memory_limit=128M`): `busqueda` de «de» responde `200` en 0,2–0,6 s sin agotar memoria; `.*` devuelve `[]`; `paginacion` cuenta 2623 contenidos en la base. Un cliente que enviaba Latin-1 provocaba `500`; ahora es `422`.

### Abierto tras la Fase 1
- La credencial de Atlas **sigue en el historial de Git** (commit `148ce59`): hay que rotarla; limpiar el historial es destructivo y requiere orden expresa.
- `POST /api/diccionario` anónimo da `419` por HTTP real (CSRF) en vez de `401`; el `401` está probado con CSRF desactivado. Se resuelve en la Fase 4.
- `APP_DEBUG=false` en el `.env` local pendiente de autorización.
- Rutas de mantenimiento obsoletas pendientes de retirar del todo (`bajar-peso`, `copiar`, `crear-tabla-contenido`, `migrar-videos`, `migrar-metafactos`, `insertar-*`).
- Contraseñas aún en texto plano en la base (Fase 3); búsqueda sensible a tildes (mejora posterior).
