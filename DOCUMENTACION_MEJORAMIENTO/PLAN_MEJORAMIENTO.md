# PLAN INTEGRAL DE MEJORAMIENTO — BiblioPED (Fase 9)

Estado: **PROPUESTA, pendiente de autorización (Punto de control 3).** No se ha modificado código.
Base: `MATRIZ_HALLAZGOS.md` y `AUDITORIA_CORRECTOR_PYTHON.md`. Los puntos de rendimiento y de calidad de corrección del corrector (COR-03, COR-06) quedan **pendientes de validación**: no se instaló nada para medirlos.

## 1. Información general
- **Software:** BiblioPED, biblioteca digital escolar. Laravel 12 / PHP 8.2, MongoDB, Vue 3 (Mix), servicio corrector FastAPI aparte.
- **Objetivo:** cerrar las brechas de seguridad e integridad, y mejorar estabilidad y mantenibilidad sin cambiar el stack ni las reglas de negocio.
- **Alcance:** 25 módulos (24 inventariados, M22 pendiente de información).
- **Fuera de alcance:** reemplazo de arquitectura, migración a otro frontend, actualización mayor de Laravel/PHP, rediseño visual completo.

## 2. Diagnóstico resumido
Funciona: arranca en Laravel 12 (93 rutas), estructura de módulos clara, HTMLPurifier en parte del contenido, el frontend degrada si el corrector falla.
Necesita intervención: autorización inexistente en el servidor, contraseñas en claro, secreto en el código, rutas de mantenimiento públicas, sin validación backend, sin pruebas, dependencias con avisos. Totales de la matriz: 4 críticos, 14 altos, ≈19 medios, ≈19 bajos.

## 3. Objetivos medibles
| Objetivo | Indicador | Línea base |
|---|---|---|
| Control de acceso en servidor | % de rutas sensibles con middleware (rol/auth) | ≈0 % (3 verificaciones sueltas) |
| Credenciales protegidas | Contraseñas en claro / secretos en el repo | Todas / 1 |
| Validación de entrada | Endpoints con validación | 0 de 93 |
| Dependencias | Avisos altos en `composer audit` y `npm audit` | por contar con detalle (composer: 7 paquetes con avisos; npm: 8 altos) |
| Pruebas | Pruebas de feature de auth/autorización | 0 |
| Peso inicial del frontend | Tamaño del bundle inicial | 10,7 MB (`app.js`) |
| Errores 500 de búsqueda | Ocurrencias de `$regex has to be a string` | 1 en `laravel.log` |

## 4. Acciones de mejoramiento
Cada acción cita su hallazgo, criterio de aceptación y riesgo. Esfuerzo relativo: S <1 día, M 1–3 días, L >3 días.

### Cambios al plan tras las pruebas reales (2026-11-18)
- **A0 (nuevo, primero de todos):** dejar de devolver el campo `password` en `listar-docentes`, `listar-estudiantes`, `foro` y demás respuestas que devuelven documentos de `usuarios` completos (proyección explícita). Hallazgo SEG-17, comprobado. Esfuerzo S.
- **A7 sube a crítica y se amplía:** validar subidas **y** impedir ejecución de scripts en `public/metafactos|videos|imagenes_comunidad|img/colegio` (SEG-08, RCE comprobado).
- **A6 se amplía:** además de escapar el regex, **limitar y paginar en BD** los resultados de la búsqueda (REN-10, caída del proceso con `.*`).
- **A2 se confirma urgente:** `GET /api/diccionario` duplica datos sin sesión.
- **B3 se acota:** XSS comprobado en foros (`v-html` de `respuesta`/`descripcion`); revisar `contenido`, `apuntes`, `resultadoBusqueda`.
- **B8 se amplía:** el corrector tarda ≈1 s por palabra mal escrita y corrige mal términos reales (Word, Excel…): precalcular el índice normalizado, umbral de confianza y lista de excepciones.
- **C1 con dato medido:** compilación de producción reduce `app.js` de 10,7 MB a 3,09 MiB; además cargar de forma diferida `no_results.gif` (10,7 MB) y los 36 avatares de la portada.
- **Nueva ronda de pruebas** (ver `INFORME_PRUEBAS.md` §2.4) antes de dar la auditoría por completa.

### Grupo A — Indispensables (seguridad e integridad)
| # | Acción | Hallazgos | Esf. | Riesgo | Requiere autorización especial |
|---|---|---|---|---|---|
| A1 | **Middleware de autenticación y rol** (`autenticado`, `rol`) y agrupación de rutas por perfil; 401/403 JSON. El frontend ya maneja `sessionData`/`sitioProhibido`. | SEG-01, FUN-07, M23 | M | Medio (puede bloquear flujos si el rol está mal) | Sí: necesito confirmar cómo se identifica al administrador |
| A2 | **Proteger o retirar rutas de mantenimiento** (`limpiar-bd`, `copiar`, `migrar-*`, `insertar-*`…): requerir rol admin y POST; las migraciones MySQL→Mongo ya ejecutadas, retirar | SEG-04, TEC-04 | S | Bajo | Retirarlas = eliminar funcionalidad: sí |
| A3 | **Quitar el secreto del código y rotar la credencial de Atlas** | SEG-03 | S | Bajo | Sí (credenciales) |
| A4 | **Hash de contraseñas**: `Hash::make` en altas y cambios; login acepta hash o texto antiguo y convierte a hash al ingresar (migración gradual, sin borrar datos) | SEG-02 | M | Alto (datos de usuarios) | Sí (modifica datos productivos) |
| A5 | **Autorización por objeto**: validar autoría/rol en editar/eliminar publicaciones, comentarios, foros, favoritos, apuntes y contenido | SEG-05, FUN-05 | M | Medio | No |
| A6 | **Escapar regex y validar tipos en la búsqueda** (9 puntos) | SEG-07, FUN-01 | S | Bajo | No |
| A7 | **Validación de subidas** (tipo, tamaño, nombre aleatorio) | SEG-08 | M | Bajo–medio | No |

### Grupo B — Alta prioridad
| # | Acción | Hallazgos | Esf. | Riesgo |
|---|---|---|---|---|
| B1 | **CSRF**: enviar `X-XSRF-TOKEN` desde axios, quitar las 22 excepciones; mover borrados GET a POST/DELETE (cambio coordinado back/front) | SEG-06 | M | Medio |
| B2 | **Form Requests** en endpoints críticos (usuarios, contenido, foros, comunidad) y respuesta de error unificada; capturar `ObjectID` inválido | SEG-09, TEC-07 | L | Medio |
| B3 | **Saneamiento de HTML** en publicaciones/foros/comentarios (servidor) y revisión de los 12 `v-html` | SEG-10, UX-06 | M | Medio |
| B4 | **Dependencias**: `composer update` dentro de las series actuales (sin salto mayor) y `npm audit fix`, con pruebas antes y después | SEG-13 | S–M | Medio |
| B5 | **Configuración externa**: Mongo por `.env`/`config`, URLs (API, corrector, juegos) por variables `MIX_*`; actualizar `.env.example` | TEC-05, TEC-06, CAL-03 | S | Bajo |
| B6 | **Pruebas de feature** sobre BD Mongo de prueba aislada: auth, autorización, búsqueda | CAL-01 | L | Bajo |
| B7 | **Respaldo y procedimiento de restauración** documentados | CAL-08 | S | Bajo |
| B8 | **Corrector Python**: HOST/PORT por entorno, quitar `reload`, límite de texto, CORS restringido, `requirements.txt` | COR-01..04, COR-07 | S–M | Bajo (carpeta fuera del repo: requiere autorización) |

### Grupo C — Mejoras recomendadas
| # | Acción | Hallazgos |
|---|---|---|
| C1 | Compilación de producción y carga diferida por ruta (`npm run prod`, imports dinámicos), con medición antes/después | REN-01, REN-02 |
| C2 | Índices y búsqueda eficiente (medir con `explain` en copia de BD) | REN-03, TEC-10 |
| C3 | Consolidar N+1 (`$in`/`$lookup`), caché del dashboard, timeout del ping a Google | TEC-14, REN-04, REN-06/07 |
| C4 | Normalizar tipos de id y borrado multi-colección con orden compensatorio | TEC-09 |
| C5 | PDF: carpeta, nombre único, descarga autenticada | SEG-14, FUN-04 |
| C6 | Throttle de login; definir recuperación de contraseña con el cliente | SEG-12, FUN-02 |
| C7 | Renombrar rutas duplicadas, ordenar `web.php` por grupos | TEC-02, TEC-03 |
| C8 | Pint y PHPStan (verificar compatibilidad antes de instalar), README real | CAL-02, CAL-03 |
| C9 | Correcciones UX de bajo riesgo: zoom, `lang="es"`, título, typos | UX-01/02/03/08 |

### Grupo D — Opcionales
Extraer servicios/repositorio Mongo de los controladores grandes (TEC-01, TEC-08), dividir `vue.blade.php` (UX-04), imágenes base64 a archivos (REN-08), inventario de `modulo3d` (SEG-16), `.env` de producción con `APP_DEBUG=false` (SEG-11, config productiva).

## 5. Priorización
Indispensables = A1–A7 · Alta = B1–B8 · Recomendadas = C1–C9 · Opcionales = D. Orden guiado por impacto, riesgo y dependencias (A1 antes de A5 y B1; B6 acompaña a A1–A7).

## 6. Riesgos y mitigación
| Riesgo | Mitigación |
|---|---|
| Bloquear a usuarios legítimos al activar A1 | Activar por grupos de ruta; pruebas por rol; rama aparte con punto de recuperación |
| Perder acceso por A4 | Migración gradual en el login, sin tocar los datos existentes; copia previa de la colección `usuarios` |
| Romper el frontend con B1 (CSRF/POST) | Cambio coordinado y probado en un entorno de prueba |
| Actualizar dependencias | Solo versiones dentro de la serie, con pruebas antes y después |
| No poder probar con datos reales | Usar BD Mongo de prueba aislada; **nunca** producción |
| Credencial de Atlas ya expuesta | Rotarla de inmediato (A3), revisar historial Git |
| Cambios sin commit de otro desarrollador en el árbol | No tocar esos archivos; trabajar en rama separada |

## 7. Qué necesito para empezar
1. Autorización general del plan y cuáles grupos ejecutar.
2. Cómo se identifica al administrador en `usuarios`.
3. Autorización específica para A2 (retirar rutas), A3 (rotar credencial), A4 (migrar contraseñas) y B8 (tocar el corrector).
4. Una BD Mongo de prueba (o permiso para crear una local) y datos de ejemplo por rol.
5. Confirmar si el entorno de producción usa Linux o Windows para el corrector.

## 8. Limitaciones
Auditoría estática sin datos ni navegador; UX, responsive y rendimiento sin medir; M22 sin información; los esfuerzos son relativos, no hay fechas ni disponibilidad de personal.
