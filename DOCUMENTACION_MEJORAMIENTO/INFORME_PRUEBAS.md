# INFORME DE PRUEBAS REALES — BiblioPED (Fase 11, ronda 1: diagnóstico)

Fecha: 2026-11-18. Estados: **Exitoso** (comportamiento correcto) · **Fallido** (defecto reproducido) · **No ejecutado** · **Bloqueado** · **Pendiente de validación manual**.

## 1. Entorno de prueba (aislado)
| Elemento | Detalle |
|---|---|
| Copia de la aplicación | Copia en el directorio temporal de la sesión, con `vendor/` propio y autoloader regenerado; el repo no se modificó (`git status` idéntico al inicial; `laravel.log` real sin cambios) |
| BD | MongoDB 7.0.14 **independiente** (puerto 27018, carpeta temporal). Se copiaron solo colecciones de contenido (`contenido_busqueda`, `cont_documento*`, `multimedia`, `institucion`, diccionarios) y se crearon 3 usuarios sintéticos (docente, estudiante A y B) con contraseñas de prueba |
| Servidores | PHP `-S` en 127.0.0.1:8001 (6 workers); corrector FastAPI con **las mismas versiones** que tu `venv` (fastapi 0.162.4, uvicorn 0.54.0, spylls 0.1.7) en `venv` nuevo, con tus `server_4.py` y `es_CO.*` copiados, puerto 9000 |
| Cliente | `curl` por rol (anónimo, A, B, docente) y navegador integrado (desktop 1x y móvil 375×812) |
| Para el navegador | el bundle de la copia se reapuntó a 127.0.0.1:8001 / :9000 |

### Incidente durante las pruebas (mío)
La primera copia usaba `vendor/` por enlace simbólico; el autoloader optimizado apuntaba a los controladores **originales**, así que mis primeras peticiones llegaron a tu MongoDB real (27017). Detecté datos reales en una respuesta, detuve todo y verifiqué: **la única escritura fue 1 documento en `usuarios`** (docente `intruso@test.local`, creado por mi prueba de registro anónimo). Las lecturas previas fueron las consultas GET de la tabla T1 sobre datos reales (sin copiar ni guardar datos personales). Después rehice el entorno con `vendor/` propio y confirmé el aislamiento antes de seguir (solo aparecía el docente sintético). **Pendiente: eliminar ese documento con tu autorización.** No se modificó nada más en 27017. (Las lecturas de `busquedas_globales` para evaluar el corrector fueron de solo lectura y solo de texto de consulta.)

## 2. Resultados por área
### 2.1 Funcionamiento normal (lo que sí funciona)
| Prueba | Estado |
|---|---|
| Carga de la SPA, sin errores de consola; sesión del navegador | Exitoso |
| Búsqueda de contenido E2E en UI ("celula eucariota": 8 resultados en 0,57 s, con "Quizás quisiste decir: célula eucariota") | Exitoso |
| Búsqueda contenido/imagen/video: 0,24–0,89 s; paginación | Exitoso |
| Login correcto/incorrecto (3 roles), estado de sesión, guardar publicación, favorito, apunte, foro con ids válidos, comentario de foro, notificación, cambio de contraseña con clave anterior | Exitoso |
| Móvil 375 px: sin desbordamiento horizontal en la portada | Exitoso |
| `php artisan test` (copia): 2 pruebas de ejemplo | Exitoso (sin valor funcional) |
| `route:list` (93 rutas) y compilación de producción (`mix --production`, 1,5 min) | Exitoso |

### 2.2 Defectos reproducidos
| ID | Prueba | Resultado | Estado |
|---|---|---|---|
| SEG-01 | Anónimo: `registro-docente`, `registro-estudiante`, `crear-foro`, `cambiar-estado`, `eliminar-contenido`, GET de dashboard/estadísticas/listados | Aceptados (200). Cualquiera crea docentes | **Fallido** |
| **SEG-17 (nuevo)** | Anónimo: `GET /api/listar-docentes` y `/api/listar-estudiantes` | Devuelven todos los usuarios **con su contraseña en texto plano** (2 de 2 y 2 de 2 con campo `password`) | **Fallido – crítico** |
| SEG-02 | Cambio de clave y lectura en BD | Guardada en claro (`Nueva123`) | **Fallido** |
| SEG-08 | Anónimo sube `evil.php` por `guardar-contenido`; `GET /metafactos/evil.php` | Respuesta `EJECUTADO_42`: **ejecución remota de código** (con PHP built-in; con Apache dependerá de la configuración, no probado) | **Fallido – crítico** |
| SEG-04 | Anónimo `GET /api/diccionario` | Duplicó la colección (85.785 → 171.592) y bloqueó el servidor de un solo hilo >40 s. `limpiar-bd` ejecutó sin sesión. `copiar`/`bajar-peso`: 500 (MySQL no configurado = obsoletas) | **Fallido** |
| SEG-05 | B elimina publicación y apunte de A; anónimo cierra/reabre un foro; anónimo genera PDF de apunte ajeno | Todos permitidos | **Fallido** |
| SEG-10 | Respuesta de foro con `<img onerror>` visualizada como docente | **El script se ejecutó** (`window.__xss=1`): XSS almacenado en `foro.vue` (`v-html`). En "Mi Comunidad" la misma carga se mostró como texto (no ejecutó) | **Fallido** (foros) / Exitoso (publicaciones) |
| SEG-07 / FUN-01 | `textoBusqueda=(`, `texto[]=x`, sin parámetros, `pagina=abc`, `eliminar-contenido?oid=zzz` | Todos → 500 | **Fallido** |
| **REN-10 (nuevo)** | `textoBusqueda=.*` | Agotó memoria (128 MB) y **tumbó el proceso PHP**; el controlador carga todos los resultados en memoria antes de paginar | **Fallido** |
| SEG-12 | 40 logins erróneos seguidos | 40/40 procesados, sin límite | **Fallido** |
| SEG-11 | Páginas de error | Muestran rutas absolutas y código (APP_DEBUG=true) | **Fallido** |
| SEG-06 | POST no excluido sin token → 419; excluidos (`cambiar-password`, `crear-foro`…) sin token → aceptados; borrados por GET | Confirmado | **Fallido** |
| FUN-04 | `pdf-apuntes` sin carpeta `pdfgenerados` → 500; con carpeta funciona; el nombre `apunte_usuario{id}.pdf` es descargable sin sesión | Confirmado | **Fallido** |
| TEC-07 | `crear-foro` sin `ids` → 500 **después** de insertar; el foro corrupto hizo fallar la lista del docente (`foros?tipo=profesor` 500) hasta quitarlo | Confirmado | **Fallido** |
| REN-01 | Portada: 92 peticiones, **27,9 MB** transferidos, `app.js` 10,5 MB, `no_results.gif` 10,7 MB (cargado en la portada), 36 avatares cargados de golpe; load 3,3 s en localhost | Medido. Compilación de producción: `app.js` **10,7 MB → 3,09 MiB (−71 %)** | **Fallido** |
| COR-01 | `server_4.py` escucha en 127.0.0.1 | Confirmado (solo local con ese arranque) | **Fallido** |
| COR-03 | Tiempo del corrector | ≈1 s por palabra mal escrita (10 → 10,3 s; 30 → 29,2 s; 60 → 63 s). El front espera 3 s: con ≥3 palabras no reconocidas nunca corrige | **Fallido** |
| COR-04 | `Origin: http://evil.example` | El servicio lo refleja con `allow-credentials: true` | **Fallido** |
| COR-06 | 60 consultas reales de estudiantes (muestra de 146 únicas) | 19 modificadas; correctas: *multiplicacion→multiplicación, celula eucariota→célula eucariota, bogotá→Bogotá*. **Incorrectas**: *Word→Lord*, *excel→ercer*, *Noé→nos*, *Mandela→Manuella*, *afro→afmo*, *celúlas→celular*, *cassa→casca* (el propio ejemplo del código) |  **Fallido** |
| UX-01/02 | Viewport con `user-scalable=0`, `lang="en"` | Confirmado | **Fallido** |

### 2.3 Refutado o ajustado
- **SEG-10 en publicaciones:** no es explotable (se escapa). Solo foros (y por revisar `contenido`, `apuntes`, `resultadoBusqueda`).
- **FUN-03** (favoritos sin sesión): devuelve respuesta vacía 200, impacto bajo.
- **`/api/mis-favoritos` sin parámetro `texto`:** 500 por el mismo patrón regex (el front siempre envía `texto`).
- **`/api/foro`** devolvió 500 con mi dato de prueba (`ruta` mal formada). Evidencia de falta de validación, no un defecto con datos reales.

### 2.4 No ejecutado / bloqueado / pendiente
| Área | Estado | Qué falta |
|---|---|---|
| Alta/edición/baja de contenido por la UI del docente (editor Quill, imágenes) | No ejecutado | Sesión autenticada en navegador y datos de ejemplo |
| Panel admin (`/admin`, dashboard, mapa de calor, gestión de usuarios) | No ejecutado | Saber cómo se identifica al administrador |
| Vídeo, mentefactos, módulo 3D (M22), manuales | No ejecutado | Archivos multimedia (`public/videos`, `metafactos` no existen en el repo) |
| Likes/comentarios/respuestas de comunidad, edición de foros, compartir/recomendaciones, historial con sesión | No ejecutado (solo parcial por API) | Casos de prueba por UI |
| Asistente IA (Ollama) | Bloqueado | No hay Ollama en el equipo |
| Rendimiento con carga concurrente y `explain()` de índices | No ejecutado | Herramientas de carga e índices reales; el `BD` copiada no incluye índices |
| Accesibilidad por teclado/contraste; tablet | Pendiente de validación manual | — |
| Apache/producción (ejecución de `.php` subido, `APP_DEBUG` real, TLS) | No verificable | Acceso al entorno |

## 3. Cobertura honesta
Backend: ≈70 de 93 rutas probadas por HTTP (todas las familias), pero no cada rama de cada método. Frontend: 4 pantallas recorridas (portada, resultados, comunidad, foro) y móvil de la portada. **La auditoría sigue sin poder declararse completa**; las áreas del apartado 2.4 deben ejecutarse en la siguiente ronda.
