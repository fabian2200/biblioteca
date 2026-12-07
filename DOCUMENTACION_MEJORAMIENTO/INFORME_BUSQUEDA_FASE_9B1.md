# Informe — Búsqueda moderna y corrector integrado (Fase 9B-1)

Mediciones sobre una **copia** restaurada del respaldo (`ped_biblioteca_copia_test`, 2.657 contenidos, 96.080 palabras),
nunca sobre `ped_biblioteca`. Conjunto de referencia: `tests/fixtures/consultas_busqueda.txt` (57 consultas: palabras sueltas,
frases, con y sin tilde, plurales, con errores y una sin sentido). Script: `scripts/bench_busqueda_real.php`.

## Línea base (camino actual, página 1, mejor de 3)
| Medida | Valor |
|---|---|
| Latencia p50 | 66,2 ms |
| Latencia p95 | 309,7 ms |
| Peso medio de la respuesta de una página | 959.698 bytes (~0,94 MB) |
| Consultas sin resultados | 4 de 57 |

## Búsqueda moderna (`BUSQUEDA_MODERNA=true`)
Índice de texto en español sobre una **copia liviana** (`busqueda_texto`: id, título, texto y filtros, sin la imagen). Ordena por
relevancia (título pesa 10 y cuerpo 1), ignora tildes y mayúsculas, encuentra plurales y flexiones, y desempata por `id` para que las
páginas sean estables. Si no devuelve nada, o falta el índice, cae al camino actual. El resultado ya no trae el texto completo: trae un
fragmento de ~240 caracteres (escapado, con `<mark>`) y la imagen como URL `/api/v1/busqueda/imagen/{id}` (caché 24 h).

| Medida (copia, 57 consultas, página 1) | Antes | Después | Cambio |
|---|---|---|---|
| Latencia p50 | 66,2 ms | 11 ms | −83 % |
| Latencia p95 | 309,7 ms | 233,7 ms | −25 % |
| Peso medio de la respuesta | 959.698 bytes | 5.578 bytes | −99,4 % |
| Consultas sin resultados | 4 | 3 | `cuerpo umano` ahora responde |
| Consultas que antes tenían resultados y ahora no | — | **0** | |
| Mismo primer resultado que el camino actual | — | 12 de 53 | el orden cambia (ver límites) |
| Solapamiento medio de la página 1 | — | 61 % | |

Intento descartado: aplicar `$text` directamente sobre `contenido_busqueda` dio p95 553 ms (el índice lee los documentos completos, con
imágenes base64 de hasta 278 KB). De ahí la copia liviana, que `indexar()` y `quitarDelIndice()` mantienen sincronizada y que
`php artisan busqueda:reconstruir` regenera.

## Corrector integrado (`CORRECTOR_INTERNO=true`)
`POST /api/v1/corregir {texto}` (público, `throttle:60,1`; hasta 200 caracteres y 12 palabras). Índice SQLite con la técnica SymSpell
(distancia de Damerau ≤ 2; ≤ 1 en palabras de 5 letras o menos) construido con `php artisan corrector:construir` desde la colección
`palabras` más el vocabulario del catálogo, cuyas apariciones desempatan. Solo reemplaza si hay un candidato claramente mejor; en empate
devuelve sugerencias y el cliente pregunta «¿Quisiste decir…?». No toca palabras conocidas, de menos de 4 letras, con dígitos, siglas ni nombres propios.

| Medida (índice real de la copia) | Valor |
|---|---|
| Índice | 145.316 palabras, 60,4 MB, 41,6 s en construirse |
| Pares de error típicos de escolares (123) | top-1 **91,9 %**, top-3 **95,1 %** |
| Reemplazos automáticos | 109, de los cuales 108 correctos |
| Consultas correctas del catálogo alteradas | **0 de 53** |
| Latencia con 0 / 1 / 2 errores (p50 / p95) | 0,2 / 0,3 ms · 3,8 / 7,4 ms · 8,3 / 25 ms |
| Servicio Python actual (referencia) | ~1 s |

Los fallos de top-1 son sobre todo palabras que existen (`sollar`, `anglo`, `respecto`, `montana`, `ninos`) o formas sin tilde (`gramatica`).

## Límites de estas mediciones
- La calidad del corrector se midió con errores **sintéticos** escritos a mano, no con consultas reales de estudiantes: es optimista.
- El orden por relevancia es distinto al actual (solo coincide el primer resultado en 12 de 53 consultas). Que sea mejor no está medido con
  personas; por eso es una bandera y el camino actual se conserva como respaldo.
- Las latencias vienen de una máquina de desarrollo con la copia de 2.657 contenidos; el p95 de la búsqueda lo marcan las consultas que
  caen al camino actual (3 sin resultados modernos, ~250 ms).
- **El servicio Python no se retira.** `CORRECTOR_INTERNO` permite probar el corrector integrado con riesgo mínimo: si el endpoint
  responde 404, 503 o falla, el cliente usa el servicio externo.
- El índice de texto sobre la base real es la única escritura nueva sobre datos reales y **no se ejecutó**: se documenta en el README
  (hacerlo tras un respaldo).
