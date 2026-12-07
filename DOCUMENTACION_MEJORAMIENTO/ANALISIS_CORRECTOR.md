# Análisis del corrector ortográfico: sustituir el servicio Python por una solución integrada en Laravel (proyecto biblioteca)

Laboratorio: `/private/tmp/claude-501/-Users-angelpenaloza-Documents-GitHub-explora/f7bff556-e24c-49bc-b2e5-3800f8a3f17d/scratchpad/corrector-lab` (en adelante `$LAB`). Todos los scripts, datos y resultados crudos están ahí; no se modificó ningún repositorio ni `/Users/angelpenaloza/corrector`.

Convención: **[M]** = medido en este laboratorio; **[S]** = supuesto/inferido, no medido; **[L]** = leído en el código/documentación (solo lectura).

---

## 0. Resumen ejecutivo

1. **El servicio actual es lento donde importa y mediocre en calidad [M].** Una consulta de 1 palabra mal escrita cuesta ~0,4-1,4 s; una consulta de 1-6 palabras con un error, **p50 997 ms / p95 1.767 ms**; con dos errores, p50 2.003 ms / p95 3.677 ms (6 de 61 pasan de 3 s, que es el timeout del front [L]). El coste es lineal en el número de palabras *desconocidas*, no en el tamaño del texto: una palabra correcta cuesta ~0,1 ms, una incorrecta 0,4-1,4 s. Un texto de 1.000 caracteres con 15 % de errores tarda ~19 s.
2. **La calidad del servicio es mala porque el algoritmo, no el motor, es pobre [M].** Top-1 esperado sobre 1.300 errores sintéticos: **26,6 %** (mejor caso con empates a favor 30,5 %). Tres causas medidas: (a) solo propone *tallos* del `.dic`: el 58,7 % de las palabras objetivo del corpus son formas flexionadas y **el servicio nunca puede devolverlas (0 de 704)**; (b) el 29 % de los errores tienen empate entre varios mejores candidatos y el servicio elige uno **al azar** (depende de `PYTHONHASHSEED`: en 5 procesos, 18 de 60 palabras, el 30 %, dieron salida distinta); (c) la distancia de Levenshtein pura ignora los errores típicos (b/v, tilde, h, ll/y).
3. **Falsos positivos [M].** Sobre 113 consultas de biblioteca correctas, el servicio **altera 18 (15,9 %)**: «El principito» → «El principio», «Romeo y Julieta» → «Romeo y Jaldeta», «Harry Potter» → «Harre Póster», «Julio Verne» → «Julio Cerne», «Ana Frank» → «Ana Arana». Sobre el corpus de párrafos de Explora cambia el 4,9 % de los tipos de palabra distintos (1,16 % de todas las apariciones); el 12,2 % de los tokens de nombres geográficos («Orinoquía» → «Branquia», «Orinoco» → «Ominoso», «Sinú» → «Sino»).
4. **Un reemplazo exacto en PHP es posible y rápido [M].** P2 (lista de formas expandidas + `levenshtein()` nativo, desempate determinista) **reproduce al 100 % el conjunto de mejores candidatos del servicio** (1.707 de 1.707 palabras desconocidas, su top-1 siempre está entre los empates de Python) con **p50 14,5 ms / p95 26 ms** para consultas de 1 error (≈ 69× más rápido que Python en p50) y 331 ms para 1.000 caracteres al 15 % de errores (≈ 57×). La comprobación «¿es válida?» coincide con `Dictionary.lookup` de Spylls en 99,995 % de 222.108 cadenas de prueba.
5. **Pero "igualar al servicio" no es el objetivo correcto [M].** Igualarlo es igualar un 26,6 % de acierto. Dos cosas que sí lo superan por mucho, medidas: **nspell** (JS, navegador) y **pspell/aspell** (PHP, nativo) con ~68 % de top-1, y **una variante propia P2b** (candidatos = formas válidas a distancia 1 con costes por errores de escolar + respaldo a P2) con 85,3 % de top-1 *en muestra* (cifra optimista: los pesos conocen las mismas categorías de error que el generador sintético).
6. **Recomendación (sección 9):** migrar a un corrector **en proceso PHP en Laravel**, con el diccionario expandido en `cdb`/SQLite, candidatos por formas válidas (P2b) con respaldo P2, lista blanca desde el catálogo propio, regla de capitalización, umbrales (no reemplazar con empate ni con distancia ≥ 3) y, sobre todo, **sugerir («¿Quisiste decir…?») en vez de reemplazar en silencio**. Validar con consultas reales de estudiantes antes de retirar el servicio Python; ningún candidato medido está validado con datos reales.

---

## 1. Entorno de medida y método

| Elemento | Valor |
|---|---|
| CPU | `sysctl -n machdep.cpu.brand_string` → **Intel(R) Core(TM) i5-3210M @ 2,50 GHz** (2 núcleos / 4 hilos, año 2012), 16 GB RAM, macOS (Darwin 22.6.0) |
| Python | 3.14.6 (venv propio en `$LAB/venv`); fastapi 0.165.0, uvicorn 0.54.0, starlette 1.10.0, pydantic 2.14.4, spylls 0.1.7 (la auditoría de biblioteca cita fastapi 0.162.4 / pydantic 2.14.3 del venv de Windows: versiones ligeramente distintas) |
| PHP | 8.2.31 CLI NTS; extensiones usadas: intl, mbstring, pspell, dba (cdb), pdo_sqlite (SQLite 3.53.2). **No hay Zend OPcache cargado en este PHP** |
| Node | v24.16.0; nspell 2.1.5 (solo en `$LAB/js/node_modules`) |
| aspell | `/usr/local/bin/aspell` 0.60.8.2, diccionario `es` presente |
| Cargas de apoyo | Las medidas de latencia se hicieron con el equipo sin otras cargas mías en paralelo (las ejecuciones de verdad de referencia, determinismo y construcción de datos se hicieron aparte). Hay `php -S` ajenos en :8000/:8081/:8095 que no se tocaron y pueden añadir ruido. |

Método: calentamiento previo; 30 repeticiones por celda (excepciones señaladas: tope de 240 s por celda en Python, de ahí n=13 en 1.000 c/15 %); `hrtime`/`perf_counter`; se reportan p50, p95 y máximo en ms. Los benchmarks de PHP y Python usan **los mismos textos** (generados con semilla fija desde oraciones reales de Explora, con la tasa pedida de palabras corrompidas que Spylls confirma como no válidas) y **las mismas 280 consultas**. Para los textos de 20 caracteres se garantiza ≥ 1 error cuando la tasa es > 0 (primera pasada sin esa garantía descartada y repetida: `res/py_direct_20.json`).

Limitaciones generales: un solo equipo antiguo (los absolutos en un servidor Linux moderno serán menores, las **razones** entre motores deberían conservarse **[S]**); caché de archivos del SO caliente (no se pudo purgar sin `sudo`: «frío» = proceso nuevo, no disco frío); cliente HTTP = `http.client` de Python con keep-alive (no están `hey`/`wrk`; `ab` existe pero no se usó); no se midió Mongo ni hardware de producción.

### Corpus (en `$LAB/corpus`)
| Conjunto | Contenido |
|---|---|
| Párrafos Explora (`oraciones.txt`) | **1.798 oraciones limpias** (6-35 palabras, sin dígitos) muestreadas por estratos de 31 tablas de `explora_test` (solo SELECT), HTML eliminado, semilla fija. 5.572 tipos de palabra distintos (la lista común de evaluación, con pares y consultas, tiene 7.380 palabras únicas) |
| Nombres propios (`nombres_propios.json`) | 385 nombres: 32 departamentos, 27 capitales, 232 sitios, 22 ríos, 34 cordilleras/serranías/páramos, 9 parques, 29 otros (extraídos del contenido por patrón) → **491 tokens** distintos |
| Pares sintéticos (`pares.tsv`) | **1.300 pares** (100 por 13 tipos, semilla 42): omisión, duplicación, transposición, vecina de teclado, b/v, s/c/z, h omitida, h añadida, ll/y, g/j, tilde omitida, tilde mal puesta, mayúscula inicial. Se descartaron los errores que resultan ser otra palabra válida (p. ej. 16 de 116 intentos en «tilde omitida»), porque ningún corrector de diccionario los detecta |
| Consultas de biblioteca (`consultas_base.txt` + `consultas.tsv`) | **113 consultas correctas de 1-6 palabras** escritas a mano (títulos, autores, materias escolares, departamentos; incluye términos fuera de diccionario como «Mongo wifi», «Cortázar», «Harry Potter») + **167 variantes con 1 error (106) o 2 errores (61)**. Son **sintéticas y escritas por el laboratorio, no consultas reales de estudiantes** |

Salvedad de validez: los pares se generan con las mismas categorías que usa P2b para puntuar, y sus palabras objetivo salen del texto de Explora (rico en formas flexionadas). Los porcentajes absolutos de calidad son **orientativos**; las comparaciones relativas entre motores son más fiables.

---

## 2. Cómo funciona el servicio actual

### Flujo (`server_4.py`, 562 líneas) [L]
```
POST /corregir {texto}
  └─ corregir_texto(texto)
       regex PATRON_PALABRAS sobre todo el texto (conserva espacios/puntuación)
       └─ por cada palabra:
            corregir_palabra(w)
              ├─ Dictionary.lookup(w)  (Spylls/Hunspell, Python puro)  ── true → se deja igual  [~0,1 ms]
              └─ false:
                   candidatos_por_distancia(w):
                     L = len(normalizar(w)) ; dmax = 1 (L<=3) | 2 (L<=8) | 3 (L>8)
                     para cada longitud en [L-dmax, L+dmax]:                      (~31.000 a 44.000 entradas)
                        para cada ENTRADA BASE del .dic de esa longitud:
                           normalizar(cand) ; distancia_levenshtein(norm(w), norm(cand), límite=dmax)  ← DP en Python,
                                                                                  normaliza OTRA VEZ a y b dentro
                     (sin expandir afijos: solo los 59.849 tallos únicos)
                   deduplicar por forma normalizada; ordenar por distancia
                   mejor = min por (distancia, ¿norm. idéntica?, |Δlongitud|, longitud)
                           desempate final = orden de iteración de un set() de Python  → NO determinista
                   aplicar mayúsculas del original (isupper→upper, istitle→capitalize)
```
Entradas únicas: **59.849** (el `.dic` declara 62.280 líneas; hay duplicados).

### Complejidad y cuellos de botella
- Por palabra incorrecta: O(C·L²) con C = candidatos en 2·dmax+1 buckets de longitud. Medido: 31.440 candidatos para «celula» (L=6, dmax=2) y 43.991 para «computadro» (L=10, dmax=3) [M].
- Por texto: **lineal en el nº de palabras desconocidas**, sin interacción entre palabras ni caché (si la misma palabra desconocida se repite, se recalcula). No es explosivo, pero es proporcional a la tasa de error.
- Perfil (cProfile, 1 palabra de 10 letras; el perfilado infla el tiempo absoluto, aquí 4,56 s): 43.991 llamadas a `distancia_levenshtein` (1,81 s propio) y **131.992 llamadas a `normalizar_palabra` (1,69 s acumulados ≈ 37 %)**: se normaliza el candidato en `candidatos_por_distancia` y de nuevo dos veces dentro de cada distancia. Esto confirma COR-03 de la auditoría: el índice por longitud se guarda sin normalizar [M].

### Arranque y memoria [M]
| Medida | Valor |
|---|---|
| Importar el módulo (carga Spylls + índice por longitud) | **2,5-2,6 s** (3 repeticiones), RSS pico 110 MB |
| uvicorn sin `reload` listo para responder | ~3,0 s; RSS 114 MB al arrancar y 114 MB tras peticiones |

---

## 3. Latencia del servicio Python

### 3.1 Consultas cortas de biblioteca (métrica principal) — llamada directa, 1 medición por consulta tras calentar
| Grupo | n | p50 (ms) | p95 (ms) | máx (ms) | > 1 s | > 3 s (timeout del front) |
|---|---|---|---|---|---|---|
| Correctas (1-6 palabras) | 113 | 0,43 | 1.355 | 2.013 | 9 | 0 |
| 1 error | 106 | **997** | 1.767 | 2.566 | 52 | 0 |
| 2 errores | 61 | **2.003** | 3.677 | 3.843 | 59 | **6** |

El p95 de las «correctas» es alto porque 13 de ellas contienen términos ausentes del diccionario (nombres de autores y lugares), que el servicio trata como errores y busca candidatos.

### 3.2 Latencia HTTP real (uvicorn sin reload, 127.0.0.1:9100, POST `/corregir`, keep-alive)
| Celda | n | p50 (ms) | p95 (ms) | máx (ms) |
|---|---|---|---|---|
| consulta correcta (sin desconocidas) | 30 | 2,48 | 3,15 | 3,34 |
| consulta 1 error | 30 | 903 | 1.397 | 2.224 |
| consulta 2 errores | 30 | 1.642 | 2.620 | 2.914 |
| texto 20 c, 0 % / 5 % / 15 % | 30 | 2,33 / 780 / 747 | 2,55 / 926 / 875 | 3,12 / 994 / 967 |
| texto 100 c, 0 % / 5 % / 15 % | 30 | 2,68 / 752 / 1.325 | 3,17 / 1.016 / 3.392 | 3,31 / 1.026 / 3.450 |
| texto 300 c, 0 % / 5 % / 15 % | 30 / 30 / 17* | 5,30 / 1.661 / 5.248 | 5,86 / 1.775 / 8.317 | 6,81 / 1.787 / 9.966 |
| texto 1.000 c, 0 % | 30 | 13,6 | 16,7 | 18,0 |

\*tope de 90 s por celda. La sobrecarga HTTP+JSON+Pydantic es ~2 ms (se ve en las celdas sin errores). No se midieron 1.000 c con 5/15 % por HTTP (ver 3.3, mismo comportamiento esperado).

### 3.3 Llamada directa `corregir_texto` (sin HTTP), por tamaño y tasa de errores
| Caracteres | % mal | n | palabras (media) | mal escritas (media) | p50 (ms) | p95 (ms) | máx (ms) |
|---|---|---|---|---|---|---|---|
| 20 | 0 | 30 | ~3 | 0 | 0,30 | 0,47 | 0,62 |
| 20 | 5 | 30 | ~3 | ≥ 1 | 842 | 1.081 | 1.218 |
| 20 | 15 | 30 | ~3 | ≥ 1 | 855 | 983 | 1.015 |
| 100 | 0 | 30 | 16 | 0 | 1,11 | 1,56 | 1,69 |
| 100 | 5 | 30 | 16 | 1 | 841 | 1.350 | 1.465 |
| 100 | 15 | 30 | 15 | 2,4 | 1.467 | 4.158 | 4.508 |
| 300 | 0 | 30 | 46 | 0 | 3,80 | 4,87 | 5,68 |
| 300 | 5 | 30 | 45 | 2 | 1.716 | 2.144 | 2.320 |
| 300 | 15 | 30 | 46 | 6,8 | 5.670 | 10.649 | 23.470 |
| 1.000 | 0 | 30 | 154 | 0 | 17,2 | 33,1 | 47,4 |
| 1.000 | 5 | 30 | 153 | 7,6 | 7.048 | 14.185 | 16.469 |
| 1.000 | 15 | **13** | 158 | 23,6 | 18.834 | 22.442 | 22.907 |

(El máximo de 23,5 s en 300 c/15 % es un valor atípico de una repetición; el equipo tiene otros procesos ajenos activos; se deja reportado, no se descarta.)

### 3.4 Coste por palabra y escalabilidad [M]
| Tipo de palabra | n | p50 (ms) | p95 (ms) | máx (ms) |
|---|---|---|---|---|
| Correcta (solo `lookup`) | 3.900 | **0,11** | 0,50 | 7,4 |
| Incorrecta 4-5 letras (dmax 2) | 30 | 407 | 509 | 529 |
| Incorrecta 6-8 letras (dmax 2) | 30 | 842 | 1.054 | 1.067 |
| Incorrecta 9-11 letras (dmax 3) | 30 | 1.357 | 1.627 | 1.995 |
| Incorrecta ≥ 12 letras | 30 | 782 | 963 | 1.038 |

Una palabra incorrecta cuesta ~4.000-12.000× una correcta. Escalabilidad en texto largo con 5 % de errores (1 ejecución cada una):

| Caracteres | errores | segundos | s por error |
|---|---|---|---|
| 991 | 8 | 6,8 | 0,85 |
| 1.997 | 16 | 11,7 | 0,73 |
| 3.998 | 31 | 27,4 | 0,88 |
| 8.002 | 61 | 47,4 | 0,78 |

**Lineal en el nº de errores**, no explota, pero sin límite de tamaño. Entradas adversas (sin límite en `TextoRequest`, COR-03): 25 / 50 / 100 palabras desconocidas («bcdfg» repetida; 149 / 299 / 599 caracteres) → 10,1 / 20,4 / 45,0 s: **un cuerpo de 600 bytes bloquea un worker ~45 s** (0,45 s por palabra, sin caché). Una sola palabra desconocida de 200 letras: ~0 s (no hay candidatos en su ventana de longitud). Un worker de uvicorn sin hilos extra queda ocupado y las demás peticiones esperan [S: no se midió concurrencia].

### 3.5 Determinismo [M]
Mismo texto de 60 palabras mal escritas, 5 procesos con `PYTHONHASHSEED=1..5`: **el texto resultante no es el mismo; 18 de 60 palabras (30 %) tienen salidas distintas** entre ejecuciones (entre pares de ejecuciones difieren 10-15 palabras). Ejemplos: «azúsar» → {Azúcar, ahusar, atusar, azular, azúcar}; «vajo» → {Majo, Tajo, bajo, vago, vano}; «huamno» → {huango, humano, huraño}; «interaccion» → {integración, intelección}. Confirmado también por una consulta real contra el servicio: «la cassa» → «la causa» (esperado «casa»). Sobre el conjunto total, 347 de 1.200 errores (29 %) tienen ≥ 2 mejores candidatos empatados (mediana 1, p90 = 4).

---

## 4. Calidad del servicio actual (verdad de referencia)

La «verdad» se calcula con las funciones originales de `server_4.py` y se guarda para cada palabra con el **conjunto de mejores candidatos empatados** (`res/py_truth.json`); como el servicio elige uno al azar entre ellos, el top-1 reportado es el **esperado** (1/|empate| si el correcto está en el empate) y se da también el «mejor caso» (el correcto está en el empate).

### 4.1 Pares sintéticos (1.300; 1.200 errores + 100 mayúsculas)
- Detección (¿Hunspell rechaza la palabra errónea?): 92,3 % = todos los errores de no-palabra (1.200/1.200); las 100 «mayúscula inicial» no se tocan nunca (la palabra en minúscula es válida): **0 %**.
- **Top-1 global esperado: 26,6 %** (mejor caso 30,5 %).
- **El 58,7 % de las palabras objetivo (704 de 1.200) no son entradas base** (formas flexionadas): el servicio solo propone tallos → **0/704** posibles. Entre las 496 cuyo objetivo sí es entrada base, el top-1 esperado es 69,7 %.

### 4.2 Falsos positivos [M]
| Conjunto | Servicio actual |
|---|---|
| Corpus limpio Explora: tipos de palabra distintos cambiados | 271 de 5.572 (**4,86 %**) |
| Corpus limpio: apariciones cambiadas | **1,16 %** de todas las palabras |
| Tokens de nombres propios geográficos cambiados | **60 de 491 (12,2 %)** |
| Consultas correctas de biblioteca alteradas | **18 de 113 (15,9 %)** |

Ejemplos de corpus: Orinoquía→Branquia, Amazonía→Amazona, Orinoco→Ominoso, Zenúes→Denles, Sinú→Sino, Nukak→Nuca/Nupa, piedemonte→pardomonte, y números romanos (XX→AX/EX/XI). Nombres: Tarapoto→Carapato/Haraposo, Mompox→Mompós, Wasi→Casi, Huitoto→Huisitó. Consultas: «El principito»→«El principio», «Romeo y Julieta»→«Romeo y Jaldeta», «Pablo Neruda»→«Pablo Cerusa», «Julio Verne»→«Julio Cerne», «Álgebra de Baldor»→«Álgebra de Baldar», «La Amazonia»→«La Amazona».

### 4.3 Calidad por consulta completa (salida exacta == consulta correcta)
Servicio actual: 1 error **50,3 %** esperado (ejecución real con semilla 0: 55/106 = 51,9 %); 2 errores **27,8 %** (16/61 real).

### 4.4 Qué errores nunca corrige / peor corrige (top-1 esperado, %)
| Tipo de error | Python actual |
|---|---|
| mayúscula inicial | 0 (nunca; la palabra es válida) |
| ll/y | 7 |
| omisión de letra | 17 |
| transposición | 20 |
| s/c/z | 22 |
| h omitida | 21 |
| vecina de teclado | 29 |
| h añadida | 30 |
| g/j | 39 |
| duplicación de letra | 42 |
| tilde mal puesta | 42 |
| tilde omitida | 47 |
| b/v | 29 |

Además: 126 palabras desconocidas del conjunto no tienen **ningún** candidato en la ventana de distancia (el servicio las deja igual, pero las marca como errores). Distribución de la distancia del mejor candidato en las 1.707 desconocidas con candidatos: d=0 (solo tilde) 129, d=1 826, d=2 558, d=3 194.

---

## 5. Prototipos en PHP y otros motores: métricas

Todos evalúan la **misma lista de 7.380 palabras** y los mismos textos. Scripts: `$LAB/php/*.php`, `$LAB/js/eval_nspell.js`, `$LAB/py/gen_forms.py`, `$LAB/py/validate_forms.py`, `$LAB/corpus/analisis.py`.

### 5.1 P1 — pspell/aspell (nativo de PHP)
`aspell dump dicts` incluye **`es`**, y `pspell_new('es')` funciona: **no hay nada que instalar localmente**. En un servidor Linux hace falta `php-pspell` + `aspell-es` (o `libaspell`) **[S]**; el diccionario aspell-es **no es `es_CO`** (licencia y variante colombiana a verificar [S]).

| Modo | apertura | RSS (MB) | consulta correcta p50/p95 (ms) | 1 error p50/p95 | 2 errores p50/p95 | 100 c 5 % p50/p95 | 300 c 15 % p50/p95 | 1.000 c 5 % | 1.000 c 15 % |
|---|---|---|---|---|---|---|---|---|---|
| fast | 33 ms | 15,6 | 0,02 / 14,3 | 5,5 / 33,5 | 11,9 / 40,2 | 15,1 / 20,4 | 60,7 / 97,4 | 70,0 / 101,5 | 215 / 225 |
| normal | 37 ms | 15,6 | 0,03 / 14,5 | 5,5 / 33,6 | 13,0 / 42,6 | 15,4 / 20,2 | 62,0 / 127,6 | 89,7 / 110,9 | 219 / 236 |
| bad-spellers | 34 ms | 15,6 | 0,04 / 186,7 | 77,7 / 319,4 | 162 / 457 | 185 / 249 | 730 / 1.033 | (omitido) | (omitido) |

Calidad: top-1 **68,2 %** (normal; fast 68,0 %, bad 61,4 %), detección 92,3 %. **Pero** su diccionario rechaza muchas más palabras válidas del corpus: **9,4-10,1 % de los tipos** cambiados (4,0 % de apariciones), **37-39 % de los tokens de nombres geográficos** y **43-45 % de las consultas correctas** alteradas (Colombia→Colombina, Putumayo→Puteamos, Nariño→Nardino, Guaviare→Guiare).

### 5.2 P2 — «Hunspell exacto por formas expandidas» + `levenshtein()` nativo

**(i) Expansión offline.** `py/gen_forms.py` implementa la expansión de afijos (PFX/SFX con continuación de sufijo y producto cruzado) sobre las estructuras ya leídas por Spylls (no usa su algoritmo de búsqueda). Resultado: **561.159 formas, 6,42 MB (texto), generadas en 11 s**. Validación contra `Dictionary.lookup` (con el manejo de mayúsculas de Hunspell replicado sobre el conjunto): **222.108 cadenas, 222.097 coinciden = 99,995 %**:

| Subconjunto | n | coincide |
|---|---|---|
| formas generadas (minúscula/original) | 60.000 | 60.000 |
| formas Capitalizadas | 20.000 | 20.000 |
| formas en MAYÚSCULAS | 10.000 | 10.000 |
| formas con caso mixto | 10.000 | 10.000 |
| mutaciones de formas (1 edición al azar) | 79.998 | 79.997 |
| cadenas aleatorias | 20.000 | 20.000 |
| palabras del corpus (tal cual / MAYÚS / minús) | 7.370 ×3 | 7.367 / 7.363 / 7.370 |

Las 11 discrepancias son todas **falsos negativos de la lista** (Spylls acepta y la lista no) en letras sueltas o fragmentos en MAYÚSCULAS («C», «F», «V», «W», «S», «ANES», «SEMI»): casos marginales que ninguna consulta textual normal produce; no se investigó su causa en Spylls. En la comparación de 7.380 palabras con el servicio, «¿es correcta?» coincide en 99,95 %.

**(ii) Estructuras para «¿es forma válida?»** (2.000 consultas, 50 % existentes/50 % inexistentes, 3 procesos por estructura; «frío» = proceso nuevo, abrir + primera consulta, caché de SO caliente):

| Estructura | Tamaño en disco | Frío: abrir+1ª consulta (ms) | Caliente p50 / p95 (µs) | RSS proceso (MB) |
|---|---|---|---|---|
| `dba` **cdb** | 19,9 MB | **0,15** | 13,4 / 29,2 | 15 |
| **SQLite** (`WITHOUT ROWID`) | 8,7 MB | 0,8-1,1 | 25,8 / 41,8 | 17,7 |
| Archivo ordenado + búsqueda binaria `fseek` | 6,4 MB | 0,6-1,1 | 524 / 820 (máx. puntual 49 ms) | 15 |
| Cadena en RAM + `strpos` | 6,4 MB | 10-11 | 2.914 / 4.186 | 21 |
| Array PHP (`array_flip(explode)`) | 6,4 MB | **115-124** | 0,4 / 0,7 | 61 |
| Array PHP como archivo `.php` (`require`) | 9,8 MB | **328-335** | 0,4 / 0,7 | 72 |
| `dba` inifile | — | construcción abandonada (>4 min y creciendo; O(n²)) | — | — |

(El RSS base de un PHP vacío es 14,4 MB.) **El array cacheado por opcache no se pudo medir: este PHP no trae Zend OPcache** (`dlopen` falla); el 328 ms de `require` es el coste de *parseo* sin opcache; con opcache y `opcache.preload`/archivo cacheado el array estaría en memoria compartida y la consulta sería ~0,4 µs sin coste de arranque **[S, no medido]**. Conclusión [M]: para PHP-FPM sin estado compartido, **cdb o SQLite** dan arranque ~1 ms y consulta de decenas de µs; los arrays en memoria solo valen en procesos de larga vida (Octane/FrankenPHP) o con opcache.

**(iii) Candidatos por Levenshtein nativo sobre las mismas entradas base.** La normalización PHP (`mb_strtolower` + `Normalizer` NFD + quitar `\p{Mn}`) coincide con la de Python en **59.849/59.849 entradas y 7.370/7.370 palabras de prueba** (el único carácter no ASCII residual, U+200E en una entrada, se empaqueta a 1 byte para que `levenshtein()` por bytes cuente caracteres). Mismo criterio de ordenamiento `(distancia, ¿forma normalizada idéntica?, |Δlongitud|, longitud)` con **desempate determinista = orden binario `strcmp` de la forma original**; poda exacta: no se visitan longitudes con |Δlen| > mejor distancia ya hallada (no puede alterar el top-1).

Paridad con el servicio sobre 1.707 palabras desconocidas con candidatos: **el top-1 de P2 está en el conjunto de empates de Python en 1.707/1.707 (100 %)**. Calidad idéntica a la de Python por construcción: top-1 25,1 % (frente al 26,6 % esperado; la diferencia es el desempate: Python elige al azar entre empates, P2 siempre el primero por `strcmp`; ver §6).

Latencia P2 en caliente (comprobación con cdb; en ms; p50 / p95; en proceso, sin HTTP):

| Grupo | p50 | p95 | máx | Python directo p50 | Aceleración (p50) |
|---|---|---|---|---|---|
| consulta correcta | 0,07 | 16,3 | 27,8 | 0,43 | — (la cola son nombres propios desconocidos) |
| consulta 1 error | **14,5** | 26,4 | 45,9 | 997 | **69×** |
| consulta 2 errores | **24,6** | 43,9 | 55,4 | 2.003 | 81× |
| 20 c 5 % | 12,4 | 20,5 | 21,6 | 842 | 68× |
| 100 c 5 % | 12,7 | 19,9 | 21,1 | 841 | 66× |
| 100 c 15 % | 25,5 | 48,1 | 50,2 | 1.467 | 58× |
| 300 c 5 % | 32,1 | 48,2 | 51,0 | 1.716 | 53× |
| 300 c 15 % | 97,0 | 162,6 | 186,4 | 5.670 | 58× |
| 1.000 c 0 % | 3,29 | 4,14 | 4,65 | 17,2 | 5× |
| 1.000 c 5 % | 115 | 143 | 150 | 7.048 | 61× |
| 1.000 c 15 % | **332** | 421 | 422 | 18.834 | 57× |

Coste de arranque por petición (proceso PHP nuevo) con cdb: abrir formas 0,1 ms + **cargar el índice de candidatos 47 ms** (`load_base_pre`: 59.849 líneas → arrays por longitud) + primera consulta 4,1 ms = **~51 ms**; con SQLite ~52 ms; con archivo binario ~55 ms; con array `flip` 181 ms; con `require` de array 391 ms. El índice de candidatos solo es necesario si hay ≥ 1 palabra desconocida: cargarlo de forma perezosa (o guardarlo en SQLite por longitud) deja las consultas correctas en < 2 ms de arranque **[S: la carga perezosa no se midió; el 47 ms sí]**. RSS de un proceso con cdb + índice: ~37 MB (frente a ~114 MB del servicio Python).

Coste de despliegue P2: PHP `intl` (Normalizer), `mbstring`, `dba` con cdb (o `pdo_sqlite`); un archivo de 19,9 MB (cdb) o 8,7 MB (SQLite) + 1,4 MB de índice base; un comando artisan para regenerar. La expansión necesita Python/Spylls **solo offline** (o portarla a PHP y validarla de nuevo). Ninguna de estas extensiones aparece en `composer.json` de biblioteca [L]; **no se pudo verificar qué extensiones tiene el servidor de producción** [S].

### 5.3 P3 — SymSpell en PHP (índice de *deletes*, prefijo 7)
| Parámetro | maxD 2 | maxD 3 |
|---|---|---|
| Claves de delete / referencias | 538.304 / 1.544.036 | 611.853 / 3.233.352 |
| Construcción en memoria (incluye cargar) | 1,3 s | 3,3 s |
| Construcción + volcado SQLite | 2,6 s | 4,1 s |
| Tamaño SQLite | 15,8 MB | 29,2 MB |
| RSS con índice en memoria | 96 MB | 113 MB |
| Arranque (construir al iniciar el proceso) | 1,5 s | 3,5 s |

Latencia (p50 / p95, ms; comprobación de validez con cdb):

| Grupo | mem d=2 | mem d=3 | SQLite d=2 | SQLite d=3 | P2 (lev) |
|---|---|---|---|---|---|
| consulta 1 error | 0,23 / 0,64 | 1,63 / 3,85 | 1,3 / 2,7 | 7,3 / 17,0 | 14,5 / 26,4 |
| consulta 2 errores | 0,38 / 0,89 | 3,07 / 5,64 | 2,4 / 4,5 | 14,8 / 27,2 | 24,6 / 43,9 |
| 100 c 5 % | 0,45 / 0,76 | 1,62 / 2,74 | 1,4 / 2,0 | 7,1 / 8,3 | 12,7 / 19,9 |
| 300 c 15 % | 1,79 / 2,47 | 10,6 / 12,6 | 8,4 / 10,4 | 47,3 / 58,3 | 97 / 163 |
| 1.000 c 5 % | 4,2 / 5,9 | 16,9 / 19,8 | 13,1 / 15,4 | 65,9 / 72,0 | 115 / 143 |
| 1.000 c 15 % | 6,95 / 8,7 | 41,3 / 51,0 | 34,2 / 39,5 | 194 / 213 | 332 / 421 |

Frío con SQLite (proceso nuevo + primera consulta): 3-4 ms (d=2), 11-13 ms (d=3); RSS 16,5-18,6 MB.

Calidad: SymSpell **d=3 reproduce 100 % el conjunto de empates de Python** (1.707/1.707) y tiene exactamente las mismas cifras de calidad que P2; **d=2 solo el 88,6 %** (pierde los candidatos a distancia 3 de palabras de > 8 letras; top-1 25,1 % igual, pero FP 4,18 % y más cambios no cubiertos). Es la opción **más rápida** reproduciendo al servicio: mem d=3 p50 1,6 ms por consulta de 1 error (≈ 600× el servicio) o SQLite d=3 7,3 ms con casi nada en memoria.

Coste de despliegue P3: igual que P2 + un artefacto de 16-30 MB (SQLite) y construcción offline; sin extensiones nuevas si el SQLite se genera offline. Complejidad de código mayor (≈ 100 líneas de PHP, probadas aquí).

### 5.4 P4 — Navegador (Node + nspell 2.1.5, `es_CO` del proyecto)
| Medida | Valor |
|---|---|
| Descarga `.aff` + `.dic` | 160.081 + 751.422 = **911.503 bytes brutos**; gzip nivel 9: 25.122 + 225.738 = **250.860 bytes (245 KB)**; brotli: 18.365 + 193.127 = 211.492 bytes (207 KB) |
| Carga de diccionario (nspell) | 1,1-1,5 s por carga (5 mediciones: 1.378, 1.494, 1.344, 1.115, 1.211 ms); RSS de Node 48 → 373 MB (incluye 5 instancias cargadas y no liberadas: la carga de una sola instancia no se aisló) |
| `correct()` por palabra | p50 0,0017 ms, p95 0,0054 ms (n = 7.380) |
| `suggest()` por palabra | p50 4,8 ms, p95 145 ms, máx 1.289 ms (n = 1.837 palabras incorrectas) |
| consulta correcta p50/p95 | 0,01 / 103 ms (cola = nombres propios desconocidos) |
| consulta 1 error p50/p95 | 4,3 / 49,7 ms |
| consulta 2 errores p50/p95 | 7,9 / 12,5 ms |
| 100 c 5 % / 15 % p50 | 3,7 / 7,5 ms |
| 300 c 5 % / 15 % p50 | 6,8 / 27,4 ms |
| 1.000 c 5 % / 15 % p50 (p95) | 27,9 (37,6) / 91,2 (129,5) ms |

Calidad: top-1 **67,7 %**, FP corpus 4,11 % de tipos (0,96 % de apariciones), nombres 11,2 %, consultas correctas alteradas 15,9 %, consulta 1 error exacta **70,8 %**, 2 errores 44,3 %. **Medidas en Node/V8 de este equipo, no en navegador**: la carga y la latencia en Chrome/Firefox de equipos escolares (o en móviles) no se midieron **[S: del mismo orden, más lenta en equipos débiles]**. Ventaja: el texto del niño no sale del navegador y no hay servidor. Desventajas: 245 KB gzip en la primera visita (cacheable), 1-1,5 s de inicialización en un hilo (hay que usar Web Worker), mantener dos implementaciones si el backend también necesita corregir, y los mismos problemas de FP.

### 5.5 FFI + libhunspell
**No medido**: `ls /usr/local/lib` no contiene `libhunspell` y no se instaló nada (PHP tiene FFI). Con `libhunspell` real se tendría la corrección *de referencia* de Hunspell (`suggest` con REP/MAP, mejor que cualquier Levenshtein), pero la dependencia nativa y el despliegue FFI en un servidor Linux no se evaluaron.

### 5.6 Variante experimental P2b — formas válidas a distancia 1 con costes de error típicos
(`php/edits.php`.) Para una palabra desconocida: genera las ediciones de distancia 1 (supresión, inserción, sustitución, transposición) y `ll↔y`; conserva las que son **formas válidas** (cdb); puntúa con costes por tipo (tilde 0,2; b/v, s/c/z, g/j, y/i, h, letra duplicada 0,3-0,5; vecina de teclado 0,6; transposición 0,6; otras 1,0); elige el mínimo con desempate `strcmp`; si no hay candidato a distancia 1, usa P2. **Aviso: pesos escritos para las mismas categorías de error del generador → calidad en muestra, optimista.**

| Medida | P2b |
|---|---|
| Top-1 global (1.300 pares) | **85,3 %** (frente a 26,6 % del servicio y 68 % de aspell/nspell) |
| Por tipo | omisión 45, duplicación 99, transposición 96, vecina 94, b/v 100, s/c/z 98, h omitida 93, h añadida 100, ll/y 99, g/j 100, tilde omitida 100, tilde mal puesta 85, mayúscula 0 |
| Consulta 1 error exacta / 2 errores | 70,8 % / 45,9 % (límite por falsos positivos de nombres, no por ranking) |
| FP corpus (tipos) / nombres / consultas correctas alteradas | 4,90 % / 12,4 % / 15,9 % (igual que el servicio: cambia lo mismo que no conoce) |
| Latencia caliente (cdb, p50/p95 ms) | consulta 1 error 11,1/35,0; 2 errores 22,2/45,2; 100 c 5 % 10,9/20,3; 300 c 15 % 81,4/91,0; 1.000 c 5 % 83,0/99,0; 1.000 c 15 % 260/288; arranque frío ~55 ms |

---

## 6. Resumen comparativo de calidad (1.300 pares, 1.707 desconocidas con candidatos)

Top-1 (%) por tipo de error; el del servicio Python es el esperado (elige al azar entre empates):

| Tipo | Python actual | P2 (lev, = SymSpell d=3) | nspell | aspell normal | P2b (en muestra) |
|---|---|---|---|---|---|
| omisión de letra | 17 | 15 | 50 | 73 | 45 |
| duplicación | 42 | 39 | 100 | 84 | 99 |
| transposición | 20 | 16 | 75 | 92 | 96 |
| vecina de teclado | 29 | 27 | 87 | 72 | 94 |
| b/v | 29 | 31 | 91 | 87 | 100 |
| s/c/z | 22 | 21 | 66 | 53 | 98 |
| h omitida | 21 | 21 | 60 | 56 | 93 |
| h añadida | 30 | 29 | 91 | 90 | 100 |
| ll/y | 7 | 6 | 61 | 29 | 99 |
| g/j | 39 | 37 | 71 | 61 | 100 |
| tilde omitida | 47 | 44 | 65 | 98 | 100 |
| tilde mal puesta | 42 | 40 | 63 | 91 | 85 |
| mayúscula inicial | 0 | 0 | 0 | 0 | 0 |
| **Global** | **26,6** | **25,1** | **67,7** | **68,2** | **85,3** |

| Motor | FP corpus (% tipos / % apariciones) | Nombres geográficos cambiados | Consultas correctas alteradas | Consulta 1 error exacta | 2 errores exacta |
|---|---|---|---|---|---|
| Python actual | 4,86 / 1,16 | 12,2 % | 15,9 % | 50,3 % | 27,8 % |
| P2 (lev) y SymSpell d=3 | 4,90 / 1,16 | 12,4 % | 15,9 % | 51,9 % | 27,9 % |
| SymSpell d=2 | 4,18 / 0,95 | 11,6 % | 15,9 % | 51,9 % | 27,9 % |
| nspell | 4,11 / 0,96 | 11,2 % | 15,9 % | 70,8 % | 44,3 % |
| aspell (normal) | 10,0 / 4,04 | 38,9 % | 45,1 % | 40,6 % | 41,0 % |
| P2b | 4,90 / 1,16 | 12,4 % | 15,9 % | 70,8 % | 45,9 % |

Notas: (a) el 25,1 % de P2 frente al 26,6 % esperado de Python: la diferencia es solo desempate (P2 siempre el `strcmp`-primero, Python al azar entre empates con el correcto presente en el 30,5 % de los casos); (b) la paridad exacta no existe porque el servicio no es reproducible: P2 es **un miembro permitido** de la distribución del servicio; (c) con `coincide_known` 99,95 % P2/SymSpell coinciden con Spylls en qué palabras son válidas.

---

## 7. Mejoras evaluadas para cualquier motor

Evaluadas sobre los errores sintéticos (1.200, sin «mayúscula») y sobre falsos positivos (corpus por apariciones y consultas correctas). La «lista blanca» se construyó con los nombres propios del propio contenido de Explora, así que su efecto en el corpus es de **muestra (optimista)**; en biblioteca habría que construirla desde el catálogo (autores, títulos, materias) **[no medido]**. «Capitalizada fuera de inicio» = no corregir una palabra con inicial mayúscula que no esté al comienzo de la oración/consulta. En el servicio actual:

| Regla | Reemplazos | Precisión | Cobertura | FP corpus (% apariciones) | Consultas correctas alteradas |
|---|---|---|---|---|---|
| Base | 1.153 | 30,0 % | 28,8 % | 1,16 | 18 |
| + candidato por tilde (c) | 1.153 | 35,6 % | 34,2 % | 1,16 | 18 |
| No reemplazar con empate (b) | 806 | 39,0 % | 26,2 % | 0,74 | 8 |
| No reemplazar si distancia ≥ 3 (b) | 1.006 | 34,4 % | 28,8 % | 0,95 | 18 |
| No reemplazar si distancia ≥ 2 y palabra ≤ 5 letras (b) | 1.141 | 30,3 % | 28,8 % | 1,09 | 16 |
| Umbral completo (empate + d≥3 + corta) | 693 | 45,3 % | 26,2 % | 0,55 | 8 |
| Lista blanca + capitalizada fuera de inicio (a) | 1.153 | 30,0 % | 28,8 % | 0,50 | 5 |
| **Todo combinado** | 721 | **53,3 %** | 32,0 % | **0,26** | **3** |

(Precisión = reemplazos correctos / reemplazos hechos; cobertura = reemplazos correctos / errores. Cobertura baja por construcción: el servicio solo ve tallos.) Misma batería sobre otros motores (todo combinado): nspell 77,4 % precisión / 76,9 % cobertura / FP 0,39 %; aspell 76,6 % / 73,6 % / 0,88 % (consultas alteradas 12 de 113); P2b 96,8 % / 89,6 % / 0,26 % (consultas alteradas 5, la regla de mayúscula del primer término). Observaciones:

- **(a) Lista blanca + capitalizadas:** reduce los FP de corpus de 1,16 % a 0,50 % (y de 18 a 5 consultas alteradas) sin coste en cobertura; es la mejora de mayor relación beneficio/coste para texto con nombres propios. Costo: no corrige errores en palabras capitalizadas (p. ej. «Cundimarca» no se corrige).
- **(b) Umbrales:** «no reemplazar con empate» sube la precisión del servicio de 30 % a 39 % a cambio de ~2,6 puntos de cobertura; la regla de distancia ≥ 3 es casi inocua en cobertura. Cuando el motor ya ordena bien (nspell, P2b) los umbrales ganan poco.
- **(c) Truco de la tilde** (misma palabra sin tildes/ñ/ü que sea forma válida, preferida si es única): +5,6 puntos de precisión y cobertura en el servicio actual, +4,3 en nspell. Funciona porque comprueba formas **expandidas** (el servicio solo mira tallos); con 561 mil formas se resuelve con consultas exactas a cdb (≤ 2^k variantes) sin mapa en memoria.
- **Para búsqueda de biblioteca la mejora más importante no es de ranking sino de política:** mostrar «¿Quisiste decir…?» en vez de reemplazar en silencio (COR-06 [L]) elimina el daño de los FP (15,9 % de consultas correctas alteradas) y deja el top-1 de 26-85 % como propuesta, no como decisión.

Curva precisión/cobertura (servicio actual, de menos a más estricto): Base (30,0 / 28,8) → + tilde (35,6 / 34,2) → umbral completo (45,3 / 26,2) → todo (53,3 / 32,0). Para P2b: Base (92,4 / 92,4) → no_empate (95,7 / 90,6) → umbral completo (95,8 / 88,5) → todo (96,8 / 89,6).

---

## 8. El corrector PHP existente y cómo lo usa el front (biblioteca) [L]

- Front: `resources/js/services/busqueda.js::corregirCadena(texto)` hace `POST http://192.168.1.80:9000/corregir {texto}` con `timeout: 3000` ms y, si falla, devuelve el texto original (`corregido:false`). La llamada alternativa al backend (`GET /api/corregir-cadena`) está **comentada**. Se invoca desde `resultadoBusqueda.vue` (en `mounted` y en la búsqueda) e `imagenes.vue` (2 sitios): es decir, **antes de cada búsqueda**. Entrada: cadena de búsqueda de pocas palabras, no párrafos.
- `DiccionarioController::palabraAproximada` (ruta `GET /api/corregir-cadena`) y `palabraAproximadaDiccionario`: corrigen tildes con consultas Mongo por palabra (`verificarTildes2`: un `findOne` con regex insensible a mayúsculas por palabra), y para cada palabra no encontrada **cargan toda la colección `palabras` (`$collection->find()`) y calculan `levenshtein()` contra todos los documentos**, quedándose con la menor distancia (sin umbral: siempre reemplaza por la más cercana, aunque esté lejos; solo salta palabras de ≤ 2 letras); caché solo dentro de la petición. **No se midió contra Mongo** (no se accedió a esa base). Una **cota inferior solo de CPU** de ese bucle, con las 59.849 entradas ya en memoria PHP (sin red, sin hidratar BSON): **27,3-27,6 ms de mediana por palabra desconocida** (mín. ~20, máx. ~35; `php/bench_scan_actual.php`). Con el coste de recorrer un cursor de Mongo por cada palabra, el real es **[S]** mayor.
- Software declarado: PHP `^8.2`, Laravel 12, `mongodb/mongodb ^1.21.4`; `composer.json` **no declara extensiones** (`ext-intl`, `ext-mbstring`, `ext-dba`, `ext-pdo_sqlite`, `ext-pspell`) [L]; despliegue Linux con systemd [L, auditoría]. **No se verificó qué extensiones tiene el servidor de producción.**
- Del front se desprende que el corrector se usa en una **ruta de latencia crítica** (cada búsqueda), por lo que los 1-2 s por error del servicio actual se suman a cada búsqueda con falta de ortografía (y con 2 errores, el 10 % de las consultas supera el timeout de 3 s y se pierde la corrección; ver §3.1).

---

## 9. Defectos del servicio actual, con evidencia

| # | Defecto | Evidencia |
|---|---|---|
| 1 | Latencia por palabra incorrecta de 0,4-1,4 s | §3.4 (p50 407-1.357 ms según longitud) |
| 2 | Coste lineal sin tope; DoS con cuerpo de ~600 bytes (45 s), sin `max_length`, sin caché | §3.4 |
| 3 | **No determinista**: 30 % de las palabras erróneas cambian de salida entre ejecuciones; 29 % de errores con empate | §3.5 |
| 4 | Solo tallos del `.dic`: el 58,7 % de las formas objetivo es inalcanzable (0/704) | §4.1 |
| 5 | Calidad: top-1 26,6 % (ll/y 7 %, omisión 17 %, transposición 20 %) | §4.1, §4.4 |
| 6 | Falsos positivos: 15,9 % de las consultas correctas alteradas; 12,2 % de nombres geográficos; ejemplos en §4.2 | §4.2 |
| 7 | Normalización repetida (37 % del tiempo en perfil); índice sin normalizar | §2 |
| 8 | `reload=True` en `uvicorn.run` (en `__main__`) [L]; no se midió su impacto, solo que el servicio medido se lanzó sin él | `server_4.py` L557-562 |
| 9 | Mayúscula inicial en minúscula nunca detectada (0 %) | §4.4 |
| 10 | Timeout de 3 s del front < latencia p95 de consultas con 2 errores (3,7 s) en este equipo | §3.1 |

---

## 10. Recomendación

**Honestidad primero:** ningún candidato medido es un «sustituto exacto del servicio» que además sea bueno, porque el servicio *es* de baja calidad. Lo que sí se midió:

| Candidato | ¿Reproduce el servicio? | Velocidad (consulta de 1 error, p50) | Calidad (top-1) | Veredicto |
|---|---|---|---|---|
| P2 (formas + lev nativo) | Sí, 100 % del conjunto de empates | 14,5 ms (69×) | 25,1 % (igual de mala) | Sirve como **puente de migración** y para validar paridad, no como destino |
| P3 SymSpell d=3 | Sí, 100 % | 1,6 ms en memoria; 7,3 ms con SQLite | 25,1 % | Mejor opción si se quiere **exactamente** el comportamiento actual, a más velocidad y menos memoria |
| P1 pspell/aspell | No (otro diccionario) | 5,5 ms | 68 % | Mejor ranking, pero **10 % de FP** y 45 % de consultas correctas alteradas: solo viable como *sugeridor* con lista blanca fuerte |
| P4 nspell (navegador) | Casi (mismo `es_CO`, otro ranking) | ~4 ms (Node) | 68 % | Buena calidad y privacidad; coste: 245 KB gzip + 1,1-1,5 s de carga; no medido en navegador real |
| P2b (formas válidas a distancia 1, pesos de escolar) | No (mejor) | 11 ms | **85 %** (en muestra, optimista) | **Mejor candidato**, pero hay que validarlo con consultas reales |

**Recomendación razonada:**
1. **Sustituir el servicio Python por un servicio PHP en el propio Laravel** (el cliente ya podría llamar a una ruta `/api/corregir` propia, lo que además elimina la IP y el CORS abierto de COR-01/04/05). Base: diccionario expandido (561.159 formas) en **cdb o SQLite** (arranque ~1 ms por petición, 20 MB en disco) y candidatos de **P2b con respaldo P2/SymSpell d=3**. Latencia esperada del orden de 10-25 ms por consulta con errores y < 2 ms sin errores (si el índice de candidatos se carga de forma perezosa o se guarda en SQLite; en este equipo antiguo, en PHP-FPM sin caché compartida el arranque de P2 es ~51 ms por petición con errores).
2. **Cambiar la política de producto antes que el motor**: no reemplazar en silencio; devolver «¿Quisiste decir …?» con la lista de sugerencias, y aplicar: lista blanca (autores/títulos/materias/lugares del catálogo en Mongo), no corregir capitalizadas fuera de inicio, no reemplazar con empate ni distancia ≥ 3. Con esto, en el experimento, los FP de corpus caen de 1,16 % a 0,26 % y las consultas correctas alteradas de 18 a 3-5 de 113.
3. **No retirar el servicio Python hasta validar con consultas reales de estudiantes** (hay que registrar —con consentimiento y de forma anónima— una muestra de cadenas de búsqueda y qué elige el usuario). Todo lo medido aquí usa errores sintéticos y consultas escritas por el laboratorio.
4. Si se prefiere «el texto del niño nunca sale del navegador» (privacidad), nspell es viable y se midió; añade un manejo de Web Worker y un caché del `.dic`; su calidad (68 %) es inferior a P2b (85 % en muestra) y habría que replicar la lista blanca en el front.
5. Si se prefiere cero código propio: pspell/aspell funciona hoy en este PHP, con 68 % de top-1, pero con diccionario distinto de `es_CO` y demasiados falsos positivos como para reemplazar automáticamente; solo como sugeridor.
6. Retirar el corrector Mongo-PHP existente (COR-09) **después** de comprobar que ningún otro módulo lo usa (validar), porque su coste es de ≥ 27 ms de CPU por palabra desconocida más el recorrido completo de la colección, y sin umbral.

### Qué no se pudo medir / límites
- Consultas reales de estudiantes; hardware y extensiones PHP de producción; Mongo del proyecto; carga concurrente (HTTP de un solo cliente); disco frío; opcache/APCu (ausentes en este PHP); libhunspell vía FFI (ausente); nspell en navegadores reales; FPM/Octane reales; calidad de P2b fuera de muestra; 1.000 c con 5/15 % por HTTP (solo directo); `dba` inifile (inviable).
- Cifras de la columna «n=13» y tope de 240 s en Python (1.000 c/15 %) y 90 s por celda en HTTP: n menor a 30 por el coste (señalado en las tablas).
- Las 11 discrepancias de la lista de formas frente a Spylls (letras sueltas/fragmentos en mayúsculas) no se investigaron.

## 11. Archivos del laboratorio (`$LAB`)
- Servicio y mediciones Python: `py/` (`server_4.py` copiado, `bench_direct.py`, `bench_queries.py`, `bench_http.py`, `perword.py`, `scaling.py`, `determinismo.py`, `truth.py`, `gen_forms.py`, `validate_forms.py`), resultados en `res/` (`py_direct.json`, `py_direct_20.json`, `py_http.json`, `py_queries.json`, `py_perword.json`, `py_truth.json`, `det_*.json`, `*.log`).
- Corpus: `corpus/` (`oraciones.txt`, `nombres_propios.json`, `pares.tsv`, `consultas_base.txt`, `consultas.tsv`, `words_all.txt`, `textos_bench.json`, `build_corpus.py`, `gen_pairs.py`, `make_queries.py`, `analisis.py`). Los datos de `explora_test` están solo en `corpus/raw.json` (no se copiaron fuera de `$LAB`).
- Prototipos PHP: `php/` (`lib.php`, `structs.php`, `build_stores.php`, `bench_struct_one.php`, `bench_engine.php`, `symspell.php`, `bench_sym.php`, `bench_aspell.php`, `edits.php`, `eval_engine.php`, `bench_scan_actual.php`, `test_norm.php`); artefactos en `stores/` y `forms/formas.txt`.
- JS: `js/eval_nspell.js` (+ `node_modules` local).
- Resultados de calidad: `res/analysis.json`, `res/*_words.json`.
