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

## Fase 2 — Control de acceso (cerrada)

| Hallazgo | Qué se hizo | Pruebas |
|---|---|---|
| Escalada de perfil: `editar-usuario-estudiante` aceptaba `tipo_registro` del cliente (cualquiera se hacía administrador) | El perfil sale siempre de la sesión | `EscaladaPrivilegiosTest` |
| Escalada en el registro público: `registrar` aceptaba `tipo_registro` | El registro público crea siempre `estudiante` | `RutasProtegidasTest` |
| A1 — casi toda la API sin autenticación ni perfiles | Alias `autenticado` y cuatro grupos de rutas (públicas / autenticadas / docente+administrador / administrador); `401` anónimo y `403` por perfil; una prueba «guardia» falla si una ruta nueva queda sin clasificar | `RutasProtegidasTest` |
| A5 — cualquiera editaba o borraba publicaciones, comentarios y respuestas ajenos; `me-gusta` aceptaba `id_usuario` del cuerpo | Helper `Propiedad` (autor o administrador); identidad siempre de la sesión | `PropiedadTest`, `ComunidadAutorizacionTest` |
| A5 — foros: cualquiera leía, respondía, cerraba o reescribía foros ajenos; `editar-info-foro` aceptaba cualquier campo | Participantes leen y responden; solo el profesor dueño o un administrador gestiona; lista blanca de campos | `ForosAutorizacionTest` |
| A5 — apuntes, historial y notificaciones ajenos; guardar un apunte sobrescribía el de otro usuario | Filtros por dueño, ids validados (`422` en vez de `500`) | `RecursosPropiosTest` |
| Ruta demo `GET /api/verificar-conexion` (petición saliente anónima) | Retirada | — |

**Verificación con datos reales** (copia de la base, login por HTTP con CSRF): cada perfil recorre la navegación principal sin `401/403` indebidos; estudiante → `403` en rutas de docente/administrador; otro usuario no borra una publicación ajena y su autora sí; un estudiante que envía `tipo_registro=administrador` sigue sin acceso a `listar-docentes`.

### Abierto tras la Fase 2
- **Contenido** (`editar-contenido`, `eliminar-contenido`): cualquier docente puede modificar el contenido de otro docente, porque es un catálogo institucional compartido. **Decisión pendiente del responsable.**
- CSRF y rutas GET que modifican datos (`eliminar-*`, `cambiar-estado`): Fase 4.
- Contraseñas en texto plano y sin límite de intentos de inicio de sesión: Fase 3.

## Fase 3 — Credenciales y entradas (cerrada)

| Hallazgo | Qué se hizo | Pruebas |
|---|---|---|
| Inyección NoSQL en el login (`{"password":{"$ne":""}}` entraba sin clave) | Entradas tipadas con `LoginRequest`; objeto/arreglo → `422` | `LoginSeguroTest` |
| Contraseñas en texto plano (altas, cambios y edición por administrador) | `Contrasena` (bcrypt); verificación con doble formato y conversión al entrar | `ContrasenaTest`, `ContrasenasHasheadasTest` |
| Sin límite de intentos de login | `RateLimiter` `login`: 5/min por correo+IP → `429` | `LoginSeguroTest` |
| Fijación de sesión | `Session::regenerate()` al iniciar sesión | verificado por HTTP real (el id cambia) |
| XSS almacenado por `nombre`, foros, publicaciones y respuestas | `HtmlSeguro::texto` (quita todo HTML) y `enriquecido` (HTMLPurifier con lista blanca, enlaces `noopener`) al escribir | `HtmlSeguroTest`, `HtmlSaneadoTest` |
| Entradas sin validar y `500` por ids inválidos | 9 `FormRequest` con error unificado `422`; guardia que recorre toda la API con ids `zzz` | `ValidacionEntradasTest`, `IdentificadoresInvalidosTest` |
| El middleware de credenciales borraba `errores.password` | Omite la clave `errores` | `OcultarCredencialesTest` |

**Verificación por HTTP real** (base propia con usuarios de prueba, ya eliminada): la clave en claro del docente pasó a hash tras entrar y volvió a entrar con el hash; `password:{"$ne":""}` → `422`; el 6.º intento fallido → `429`; el nombre `<img onerror>Ana` se guardó como `Ana`; el id de sesión cambió al iniciar sesión.

### Abierto tras la Fase 3
- Las contraseñas antiguas de usuarios que no vuelvan a entrar siguen en claro hasta ejecutar `usuarios:hashear-passwords` (decisión y respaldo del responsable).
- `contenido:sanear --aplicar` sobre los datos reales (idem: respaldo y decisión del responsable).
- DOMPurify en el cliente (Fase 6); CSRF y verbos GET que modifican datos (Fase 4).
- `500` por parámetros obligatorios ausentes, diferidos a la Fase 5 (servicios): `eliminar-favoritos`, `buscar-palabra-diccionario`, `compartir-contenido`, `guardar-contenido`, `editar-contenido`, `editar-info-colegio`.
- La credencial de Atlas sigue en el historial de Git; rutas de mantenimiento obsoletas y decisión sobre ediciones entre docentes: ver Fases 1 y 2.
