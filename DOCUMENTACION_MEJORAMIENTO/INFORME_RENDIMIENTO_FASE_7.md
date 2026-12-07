# Informe de rendimiento — Fase 7

Mediciones antes/después. Las de base de datos se hicieron sobre una copia **sintética** (`ped_biblioteca_perf`, ya eliminada),
nunca sobre `ped_biblioteca`. Reproducibles con `php scripts/bench_busqueda.php sembrar|medir|indices|quitar` (la base se
llama siempre `ped_biblioteca_perf`).

| Medida | Antes | Después | Cómo |
|---|---|---|---|
| Peticiones de la portada | 52 | 20 | tema empaquetado (`scripts/empaquetar-tema.mjs`) + tsparticles bajo demanda |
| Peso de la portada | 4,11 MB | 3,98 MB | idem |
| Búsqueda por título (20.000 docs, con filtros) | 2,3 ms, COLLSCAN | 0,8 ms, IXSCAN | índice `asignatura+grado` |
| Siguiente id del índice | 24 ms | 0,3 ms | índice `id` + contador atómico |
| Panel del administrador (50.000 búsquedas) | 133,6 ms | 25,2 ms (y 0 ms en caché 5 min) | `countDocuments`, días desde el `$group`, `Cache::remember` |
| Listado de la comunidad | ~23 consultas | ~3 | autores memorizados, respuestas por lote |
| Comprobación de internet (`/api/check-connection`) | hasta 30 s por visita | ≤ 2 s, 1 vez por minuto | `Http::timeout(2)` + caché 60 s |
| Dependencias | avisos de `composer audit`/`npm audit` | 0 / 0 | `composer update`, `npm audit fix` (misma serie) |

## Lo que no mejoró (y por qué)
- **Búsqueda por palabras sueltas:** se probó filtrar con `$regex` en MongoDB; el recorrido en PHP resultó más rápido y da los
  mismos resultados, así que se dejó. Un índice de tokens es diseño futuro.
- **Exportación a PDF:** `html2pdf` corre en el navegador; se bajó `scale` de 3 a 2 y la calidad JPEG de 0,98 a 0,92 (≈ 2,2 veces
  menos píxeles). **No se midió tiempo/peso real** en navegador: si el PDF pierde nitidez, subir a 2,5.
- **Peso de la portada** apenas baja: lo dominan fuentes e imágenes del tema, y `app-email.css` (0,9 MB) sigue cargándose en todas las páginas.

## Comportamientos cambiados a propósito
- Numeración de contenido por contador atómico (`contadores`): dos altas simultáneas ya no reciben el mismo número y **un número
  borrado no se reutiliza**.
- Al borrar contenido o publicaciones se borran sus favoritos, recomendaciones, avisos y respuestas (antes quedaban huérfanos).
  Editar contenido **no** limpia favoritos (la edición recrea el contenido y esas referencias son del usuario).
- El HTML del contenido se sanea en servidor (`HtmlSeguro::contenido`); una imagen `data:` corrupta se descarta.
