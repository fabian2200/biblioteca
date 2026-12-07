# MATRIZ INTEGRAL DE HALLAZGOS — BiblioPED (Fase 8)

Tipos: **DC** defecto comprobado · **RP** riesgo potencial · **OM** oportunidad de mejora · **PV** pendiente de validación.
Esfuerzo: S (<1 día) · M (1–3 días) · L (>3 días), estimación relativa sin disponibilidad de personal.
Estado de todos: **Abierto** (no se ha modificado código). "Req. autorización" = acción de la lista restringida del §12.3.

## Críticos
| ID | Cat. | Módulo | Descripción (evidencia en la auditoría citada) | Tipo | Prior. | Solución propuesta | Esf. | Dependencias | Criterio de aceptación |
|---|---|---|---|---|---|---|---|---|---|
| SEG-01 | Seguridad | Todos / Admin | Sin autenticación/autorización en servidor | DC | CRÍTICA | Middleware `autenticado` y `rol:docente|admin` en grupos de rutas; 401/403 JSON | M | Confirmar mecanismo de admin (P3) | Petición anónima a rutas protegidas → 401/403 (prueba automática) |
| SEG-02 | Seguridad | Usuarios | Contraseñas en texto plano | DC | CRÍTICA | `Hash::make` en altas/cambios; login con `Hash::check`; **migración de datos existentes (re-hash en el siguiente login o script)** | M | Req. autorización (modifica datos) | Ninguna contraseña en claro en BD; login existente sigue funcionando |
| SEG-03 | Seguridad | Comunidad | Credencial Atlas en comentario versionado | DC | CRÍTICA | Retirar la línea; **rotar la credencial y revisar historial Git** | S | Req. autorización (credenciales) | Sin secretos en repo (grep limpio) y credencial rotada |
| SEG-04 | Seguridad | Migración/Diccionario | Rutas de mantenimiento públicas por GET | DC | CRÍTICA | Moverlas a comandos Artisan o protegerlas (rol admin + POST); eliminar las obsoletas **(req. autorización)** | S–M | SEG-01 | Rutas no accesibles sin rol admin |
## Altas
| ID | Cat. | Módulo | Descripción | Tipo | Prior. | Solución | Esf. | Dep. | Criterio |
|---|---|---|---|---|---|---|---|---|---|
| SEG-05 / FUN-05 | Seguridad | Comunidad, Foros, Apuntes | Falta autorización por objeto (autoría/propiedad) | DC | ALTA | Comprobar propietario/rol antes de editar/eliminar | M | SEG-01 | Usuario B no puede borrar/editar recursos de A |
| SEG-06 | Seguridad | Global | CSRF excluido en 22 POST; borrados por GET | DC | ALTA | Enviar token CSRF desde axios; cambiar GET destructivos a POST/DELETE | M | Cambio coordinado front/back | Sin excepciones CSRF; acciones destructivas solo POST/DELETE |
| SEG-07 | Seguridad | Búsqueda | `$regex` sin escapar; error 500 con array | DC | ALTA | `preg_quote`, validar `string` y longitud; aplicar a 9 puntos | S | — | Entrada `texto[]=x` → 422; caracteres especiales tratados literales |
| SEG-08 | Seguridad | Archivos | Subidas sin validar | DC | ALTA | Reglas `mimes`, tamaño, nombre aleatorio, directorio no ejecutable | M | — | `.php` rechazado; nombres únicos |
| SEG-09 / TEC-07 | Técnica | Todos | Sin validación backend ni manejo de ObjectID inválido | DC | ALTA | Form Requests por endpoint crítico; respuesta de error unificada | L | — | Entradas inválidas → 422 sin 500 |
| SEG-10 | Seguridad | Front | `v-html`/`innerHTML` sin sanear | RP | ALTA | Sanear en servidor (Purifier) y/o DOMPurify en cliente | M | — | Payload `<img onerror>` no ejecuta |
| SEG-13 | Seguridad | Dependencias | Advisories en composer (symfony, commonmark…) y npm (undici…) | DC | ALTA | `composer update` dentro de la serie y `npm audit fix` sin cambios mayores | S–M | Pruebas previas (CAL-01); req. revisión | `composer audit` sin avisos altos |
| COR-01/03 | Seguridad/Disponibilidad | Corrector Python | Escucha solo en loopback bajo systemd (inconsistente con Windows); sin límite de texto (DoS por CPU); ver `AUDITORIA_CORRECTOR_PYTHON.md` | DC/RP | ALTA | Variables de entorno, `max_length`, índice normalizado, CORS restringido (req. autorización: fuera del repo) | S–M | Entorno de producción | Texto >límite → 422; servicio accesible solo desde orígenes permitidos |
| TEC-05 | Técnica | Datos | Conexión Mongo fija en código | DC | ALTA | Mover a `config/` y `.env`; documentar en `.env.example` | S | — | Cambiar BD solo vía `.env` |
| TEC-09 | Técnica | Contenido | Borrado/edición multi-colección sin transacción; tipos de id mixtos | RP | ALTA | Orden compensatorio o transacción (requiere replica set), normalizar ids | M–L | Ver BD real | Sin huérfanos tras borrar |
| CAL-01 | Calidad | Global | Sin pruebas reales | DC | ALTA | Pruebas Feature de auth/autorización y búsqueda con Mongo de prueba | L | BD de prueba aislada | Suite verde en CI local |
| CAL-08 | Calidad | Operación | Sin respaldos/CI documentados | PV | ALTA | Documentar y programar respaldo de Mongo y `public/*` | S | Info de producción | Procedimiento probado |
| REN-01 | Rendimiento | Front | Bundle 10,7 MB sin code-splitting | DC | ALTA | `npm run prod`, imports dinámicos por ruta | M | Compilar frontend | Tamaño inicial medido antes/después |
| REN-03 | Rendimiento | Búsqueda | Regex sin índice | RP | ALTA | Índice de texto o campo normalizado; medir con `explain` | M | Acceso a BD | Medición antes/después |
| FUN-01 | Funcional | Búsqueda | Error 500 en log por `$regex` no-string | DC | ALTA | Resuelto por SEG-07 | S | SEG-07 | Sin nuevas entradas de ese error |
## Medias
| ID | Cat. | Descripción | Tipo | Solución | Esf. |
|---|---|---|---|---|---|
| SEG-11 | Seguridad | `APP_DEBUG=true`/`APP_ENV=local` en el `.env` actual; `session-data` sin sesión | RP | Verificar producción; `APP_DEBUG=false` (req. autorización: config productiva) | S |
| SEG-12 | Seguridad | Sin throttle/recuperación de contraseña | RP | `throttle` en login | S |
| SEG-14 / TEC-15 / FUN-04 | Seguridad/Funcional | PDFs en carpeta pública inexistente, nombre colisionante | DC/PV | Crear carpeta, nombre único, descarga autenticada | S |
| SEG-16 | Seguridad | Código de terceros sin inventario (`modulo3d`, `app-assets`) | PV | Inventario de versiones | M |
| TEC-01, TEC-08 | Técnica | Controladores monolíticos, sin capa de datos | DC | Extraer servicios/repositorio Mongo de forma incremental | L |
| TEC-02, TEC-03 | Técnica | Rutas en `web.php`, nombres duplicados | DC | Reorganizar en grupos y renombrar duplicados | S |
| TEC-06 | Técnica | `baseURL` y hosts fijos | DC | Variables de entorno de Mix (`MIX_*`) | S |
| TEC-10 | Técnica | Índices no definidos | PV | Inventariar y crear índices (req. autorización en producción) | M |
| TEC-14 / REN-04 | Rendimiento | N+1 en bucles | DC | `$in` / agregación `$lookup` | M |
| REN-06, REN-07 | Rendimiento | ping a google síncrono; sin caché | DC/RP | Timeout corto/eliminar; caché de dashboard | S |
| REN-08 | Rendimiento | Imágenes base64 en documentos | RP | Medir; mover a archivos | L |
| UX-01 | UX | Zoom deshabilitado | DC | Quitar `user-scalable=0` | S |
| UX-04, UX-06 | UX | Layout monolítico; `v-html` | DC | Extraer progresivamente | L |
| CAL-02, CAL-03, CAL-04, CAL-05 | Calidad | Sin Pint/PHPStan; README; logs; duplicación | DC | Pint (verificar compatibilidad), README real, manejo de excepciones | M |
| FUN-02 | Funcional | Sin recuperación de contraseña | RP | Definir con el cliente | M |
## Bajas
TEC-04 (código obsoleto), TEC-11 (estructura heredada), TEC-12, TEC-13, REN-02, REN-05, REN-09, UX-02, UX-03, UX-05, UX-07, UX-08, UX-09, SEG-15 (ver COR-04/05), COR-02, COR-04..COR-11, FUN-03, FUN-06, FUN-08, CAL-06, CAL-07. Esfuerzo S–M; no urgentes.

## Trazabilidad por módulo
| Módulo | Estado | Hallazgos |
|---|---|---|
| M01 Búsqueda | Revisado (estático) | SEG-07, FUN-01, REN-03/05 |
| M02 Visor | Revisado (parcial) | TEC-09 |
| M03 Auth | Revisado | SEG-01/02/06/12, FUN-02 |
| M04 Perfil | Revisado | SEG-02, SEG-11 |
| M05 Historial | Revisado (parcial) | SEG-06 |
| M06 Favoritos | Revisado | FUN-03, SEG-05 |
| M07 Apuntes | Revisado (parcial) | SEG-14, FUN-04 |
| M08 Recomendaciones | Revisado (parcial) | TEC-14 |
| M09 Notificaciones | Revisado (parcial) | — |
| M10 Foros | Revisado (parcial) | SEG-05, SEG-10 |
| M11 Comunidad | Revisado (parcial) | SEG-03, SEG-05, SEG-08, SEG-10, FUN-05 |
| M12 Mentefactos | Revisado (parcial) | FUN-06 |
| M13 Contenido | Revisado (parcial) | SEG-01/08, TEC-09 |
| M14–M15 Usuarios | Revisado | SEG-01/02/09 |
| M16 Dashboard | Revisado (parcial) | REN-07 |
| M17 Institución | Revisado | SEG-08 |
| M18–M19 Diccionario/Migración | Revisado | SEG-04, TEC-04 |
| M20 IA + Corrector Python | Revisado (corrector: estático) | SEG-15, COR-01..COR-11 |
| M21 Manuales | Revisado | UX-09 |
| M22 Módulo 3D | **Pendiente de información** | SEG-16 |
| M23 Acceso denegado | Revisado | SEG-01 |
| M24 Laravel base | Revisado | TEC-11 |
| Frontend/transversal | Revisado (parcial, sin navegador) | UX-*, REN-01/02 |

## Totales
Críticos 4 · Altos 14 · Medios ≈19 · Bajos ≈19. Defectos comprobados predominan en seguridad y validación. **Auditoría NO completa:** 0 módulos ejecutados, M22 sin información, UX/rendimiento sin mediciones, y varios módulos "Revisado (parcial)".

## ACTUALIZACIÓN tras pruebas reales (ver `INFORME_PRUEBAS.md`)
| ID | Cambio | Prioridad resultante |
|---|---|---|
| SEG-17 (nuevo) | `listar-docentes`/`listar-estudiantes` anónimos devuelven contraseñas en texto plano de todos los usuarios — **comprobado en ejecución** | CRÍTICA |
| SEG-08 | Subida anónima de `.php` y ejecución (`EJECUTADO_42`) = **ejecución remota de código**, comprobado | sube de ALTA a **CRÍTICA** |
| SEG-01 | Confirmado en ejecución: anónimo crea docentes, estudiantes y foros, cierra foros, elimina contenido | CRÍTICA (comprobado) |
| SEG-04 | Confirmado: `GET /api/diccionario` duplicó 85.785 documentos y bloqueó el servidor; rutas MySQL obsoletas fallan con 500 | CRÍTICA (comprobado) |
| SEG-10 | Confirmado **solo en foros** (XSS ejecutado). En publicaciones no es explotable | ALTA (acotado a foros y `v-html` restantes sin probar) |
| REN-10 (nuevo) | `textoBusqueda=.*` agota memoria y tumba PHP (resultados sin paginar en BD) — DoS comprobado | ALTA |
| SEG-12 | 40/40 intentos de login sin límite, comprobado | MEDIA→ALTA (con SEG-02/17) |
| SEG-05, SEG-06, SEG-07, SEG-09, SEG-11, FUN-01, FUN-04, TEC-07 | Comprobados en ejecución | sin cambio |
| REN-01 | Medido: portada 27,9 MB / 92 peticiones; build de producción 10,7→3,09 MiB (−71 %) | ALTA (medido) |
| COR-03 | Medido: ≈1 s por palabra mal escrita; con ≥3 el front (timeout 3 s) no corrige | ALTA (medido) |
| COR-06 | 7 correcciones erróneas con consultas reales (Word→Lord, excel→ercer, …) | MEDIA→ALTA |
| COR-04 | CORS refleja cualquier origen con credenciales, comprobado | MEDIA |
| FUN-03 | Impacto bajo confirmado | BAJA |
**Totales actualizados:** críticos 6 (SEG-01, 02, 03, 04, 08, 17), altos ≈17. Auditoría **no completa**: ver §2.4 del informe de pruebas.
