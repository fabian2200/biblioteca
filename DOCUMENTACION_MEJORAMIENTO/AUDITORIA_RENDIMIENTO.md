# AUDITORÍA DE RENDIMIENTO — BiblioPED (Fase 6)

**Limitación:** sin mediciones reales (no hay datos ni servidor en ejecución). No se afirman porcentajes de mejora. Todo lo siguiente es evidencia estática o de tamaños de archivo.

| ID | Hallazgo | Evidencia | Tipo | Prioridad |
|---|---|---|---|---|
| REN-01 | **Bundle principal de 10,7 MB** (`public/js/app.js`, tamaño sugiere compilación sin minificar (PV); sin code-splitting, router con imports estáticos de 27 componentes). pdfmake 3,7 MB, xlsx 1 MB y canvg 0,8 MB cargados además como scripts. | `ls -la public/js` | DC | ALTA (compilar con `npm run prod`, carga diferida por ruta) |
| REN-02 | Dos copias de jQuery (3.6 y 3.7+) más la del módulo 3D | `public/js`, npm | DC | BAJA |
| REN-03 | Búsquedas con `$regex` sin ancla ni índices; la segunda búsqueda usa `" "+texto+" "` sobre `contenido_texto` (texto completo) → escaneo completo de colección | `MongoController.php:73,103` | RP (medir) | ALTA |
| REN-04 | Consultas en bucle (`findOne` por elemento) | `UsuarioController::estudiantesCompartir`, `ForosController` | DC | MEDIA |
| REN-05 | Cada búsqueda escribe en 2 colecciones en la misma petición síncrona (`guardarBusqueda`) | `MongoController::busquedaMongo` | DC | BAJA |
| REN-06 | `check-connection` hace un GET a google.com por petición, sin timeout configurado | `web.php` | DC | MEDIA |
| REN-07 | Sin caché de aplicación (Mongo agregaciones del dashboard recalculadas en cada visita); `CACHE_DRIVER=file`; cola `sync` | `AdminController::datosDashboard` | RP | MEDIA |
| REN-08 | Contenido con imágenes en base64 dentro de documentos (existe un script para reducirlas) → documentos pesados | `ImagenController::reducirImagenesBase64` | RP | MEDIA |
| REN-09 | `public/modulo3d` 223 MB y `app-assets` 85 MB en repositorio/servidor | `du` | DC (tamaño) | BAJA |

**Medición pendiente:** tiempo de respuesta de `/api/busqueda`, tamaño real de colecciones, `explain()` de agregaciones y Lighthouse de la SPA. Se necesita copia de BD y un servidor de pruebas.
