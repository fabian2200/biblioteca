# Búsqueda dentro de la portada — diseño

Fecha: 2026-12-10 · Estado: borrador para revisión del responsable

## Intención y por qué

Hoy buscar en BiblioPED saca al usuario de la portada: `paginaBusqueda.vue` hace `router.push` a otra pantalla, la escena 3D se destruye, aparece otro fondo y el resultado llega tras tres peticiones en serie (`POST /api/v1/corregir`, `GET /api/v1/busqueda`, `GET /api/v1/busqueda/total`). El responsable quiere:

1. **No redirigir a otra pantalla:** los resultados aparecen en la propia portada.
2. **Conservar el diseño «vivo» y el 3D** (pasillo de biblioteca, píldora de vidrio, Fredoka).
3. **Una animación al buscar**, para que no sea «tan seco».
4. **Una versión claramente mejor que la actual**, sin perder rendimiento y, si se puede, ganándolo.

## Lo que el responsable decidió (en la conversación)

- Los resultados salen en una **hoja de vidrio que sube desde abajo** sobre el pasillo 3D desenfocado (variante «A»), con lista como hoy.
- **Animación combinada:** al pulsar «Buscar» el buscador «late» y tres libros saltan durante la espera; la cámara 3D avanza hacia los estantes y se desenfoca; la hoja sube y los resultados entran en cascada.
- **El logo no se oculta:** viaja a la esquina superior izquierda y queda visible.
- **Identidad por tipo de búsqueda** (hoy cada tipo tiene su fondo: libros en contenido, fotos en imágenes, cámaras/claquetas en videos; mentefactos reutiliza el de imágenes): se conserva con **dos capas a la vez** — (1) el dibujo de iconos del tipo dentro de la hoja, (2) un tinte leve de ambiente en la escena 3D, con fundido al cambiar de pestaña.
- Los cuatro tipos (contenido, imágenes, videos, mentefactos) se resuelven en la misma hoja, como pestañas.

## Metas, no metas y antimetas

**Metas**
- Buscar y paginar sin salir de `/`, con URL compartible y botón «atrás» funcional.
- Menos tiempo hasta el primer resultado que hoy (ver «Rendimiento»).
- Animación que acompaña la espera y respeta accesibilidad.
- Los cuatro tipos mantienen su identidad visual.

**No metas**
- No se cambia la lógica ni el contrato de la API de búsqueda (`/api/v1/busqueda`, `/busqueda/total`, `/corregir`).
- No se toca la pantalla de contenido (`/contenido/:id/:tipo`): abrir un resultado sigue llevando allí, como hoy.
- No se extiende el estilo Explora al resto de pantallas (eso es la Fase 10, plan aparte).
- No se rediseña el pasillo 3D por tipo (estantes con marcos o cintas): idea de segunda etapa.
- No hay modo oscuro ni banderas de configuración nuevas.

**Antimetas (fracaso aunque «funcione»)**
- Perder la URL compartible o el botón «atrás».
- Que la lectura de resultados vaya a tirones por la escena 3D corriendo detrás.
- Texto ilegible sobre algún tinte (debe mantenerse contraste AA en los cuatro tipos).
- Ver un instante el estilo anterior o un parpadeo al abrir la hoja.
- Romper las pruebas E2E sin reemplazarlas por otras equivalentes.

## Restricciones

- Vue 3 + Vue Router + Pinia + Vite; three.js ya vendorizado en `resources/js/vendor/three/` y cargado solo en la portada (chunk `escena`, ≈ 507 kB, 128 kB gzip). **El chunk de la escena no debe crecer** y el JS inicial de la portada no debe crecer más de ≈ 10 kB gzip.
- Solo tema claro. Contraste AA y foco visible de `tokens.css` se mantienen; i18n en `es.json` y `en.json` para todo texto nuevo.
- «Reducir movimiento» y falta de WebGL: sin viaje de cámara, sin libros saltando; la hoja aparece al instante.
- Las animaciones nuevas usan solo `transform`/`opacity` (nada de animar `top/left/width` en el diseño real; la maqueta lo hacía por simplicidad).
- Se conservan `#speechToText`, `#tipoBusqueda` y el texto del marcador «Ingresa la palabra clave...», de los que dependen las pruebas y el reconocimiento de voz.
- No se añade caché del service worker para `/api/v1/busqueda*`; la caché es solo en memoria.

## Enfoques considerados

- **A · Misma ruta `/` con la búsqueda en la URL (elegida).** La portada nunca se desmonta; los resultados viven en componentes compartidos dentro de la hoja; las URLs viejas redirigen. Es el cambio más grande, pero el único que cumple los cuatro puntos sin concesiones.
- **B · Incrustar los componentes actuales tal cual.** Rápido, pero cada uno trae cabecera, migas y fondo propios, y el filtro usa jQuery; no mejora el rendimiento y es frágil.
- **C · Hoja superpuesta sin cambiar la URL.** Simple, pero se pierde compartir enlaces y «atrás», y rompe las pruebas actuales.

La opción A la recomendé yo; el responsable pidió ver primero cómo se vería y siguió afinando sobre ella (animación, logo, fondo por tipo) sin objetar. **Pendiente de confirmación explícita al aprobar este documento.**

## Diseño (A)

### URL y navegación

- Una sola ruta `/` (`name: paginaBusqueda`) que lee `?q=<texto>&tipo=<contenido|imagenes|videos|metafactos>&p=<n>&grado=<g>&asignatura=<a>`. Sin `q` = portada vacía.
- Nueva búsqueda y cambio de pestaña hacen `router.push` (atrás vuelve a lo anterior). Cambio de página y de filtros hacen `router.replace` para no llenar el historial. *(Decisión mía.)*
- Redirecciones (el responsable verá que enlaces antiguos siguen sirviendo):
  `/resultado-busqueda/:texto/:tipo/:pagina` → `/?q=…&tipo=contenido&p=…`;
  `/resultado-imagenes/:texto/:tipo` → `tipo=imagenes`;
  `/resultado-videos/:texto/:tipo/:pagina` → `tipo=videos&p=…`;
  `/resultado-metafactos/:texto/:tipo/:pagina` → `tipo=metafactos&p=…`.
- Abrir un resultado navega a `/contenido/:id/:tipo` como hoy. Al volver, la portada se vuelve a montar, lee `?q=` y repinta desde la caché en memoria **sin repetir la animación** (modo «restaurar»).
- Cerrar la hoja (botón ✕, tecla Esc o pulsar el logo de la esquina) quita `q` de la URL y devuelve el pasillo sin desenfoque; la escena vuelve a velocidad normal.

### Estados

`portada` → `buscando` → `resultados` (y `error`). Con la hoja abierta, un cambio de pestaña o de página pasa por `cargando` dentro de la hoja (esqueleto), sin repetir el viaje de cámara.

### Componentes y módulos (nuevos salvo indicación)

| Pieza | Responsabilidad |
|---|---|
| `resources/js/portada/busqueda.js` | Funciones puras: leer/escribir la URL (`leerConsulta`, `aQuery`), `claveCache`, caché LRU con vencimiento. Probadas con `node --test`. |
| `resources/js/stores/busqueda.ts` (Pinia) | Estado de la búsqueda activa (texto, tipo, página, filtros, datos, total, sugerido, tiempo, estado) y la caché; sobrevive a la navegación a un contenido. |
| `resources/js/services/busquedaFlujo.js` | Orquesta las peticiones con `AbortController` (ver «Rendimiento»). |
| `components/busqueda/HojaResultados.vue` | Hoja de vidrio: pestañas (`role="tablist"`), contador, ✕, filtros, esqueleto, error con «Reintentar», región con `aria-live`. |
| `components/busqueda/Resultados{Contenido,Imagenes,Videos,Mentefactos}.vue` | Lista de cada tipo, sin cabecera, migas ni fondo propios; reutilizan la lógica de los componentes actuales. |
| `components/busqueda/Paginador.vue` | Paginación única (hoy está copiada en cada componente). |
| `components/busqueda/FiltrosBusqueda.vue` | Grado y asignatura en la propia hoja; reemplaza al panel lateral con jQuery. |
| `components/paginaBusqueda.vue` (modifica) | Orquesta escena, buscador, logo y hoja; el buscador y el logo se reubican con CSS (técnica FLIP). |
| `resources/js/portada/escena.js` (modifica) | API nueva: `viajar(dentro)`, `ambiente(tipo)`, `reposo(activo)`. |
| `resources/js/portada/decidir.js` (modifica) | `modoViaje({webgl, reducido})` → `'viaje' | 'simple'`. |
| `resources/css/portada.css` (modifica) | Estados de hoja, logo en esquina, libros, patrones por tipo. |

Se eliminan al final (tras migrar y con las redirecciones activas): `resultadoBusqueda.vue`, `imagenes.vue`, `resultadoVideos.vue`, `resultadoMetafactos.vue`, `tipoBusqueda.vue`, `filtro/filtro.vue`.

### Animación (secuencia del responsable)

1. Se pulsa «Buscar» / Enter / micrófono con texto: el botón se hunde; el buscador late (aro verde); tres libros (📕📗📘 o sus equivalentes dibujados) saltan en bucle **mientras dure la espera**; los botones se retiran.
2. En paralelo, `escena.viajar(true)`: la cámara avanza ≈ 6 unidades y el desenfoque sube; el logo viaja a la esquina superior izquierda encogiéndose (queda visible y pulsable).
3. La hoja sube cuando hay datos **y** pasó un mínimo de ≈ 900 ms (para que no parpadee); con respuesta en caché la secuencia se acorta a ≈ 450 ms. Los resultados entran en cascada (≈ 120 ms entre filas, máximo 8 filas animadas).
4. Si la respuesta tarda más de lo razonable (≈ 8 s) o falla, la hoja sube igualmente con el estado de error y «Reintentar»; los libros se detienen.
5. «Reducir movimiento» o sin WebGL: sin cámara ni libros; la hoja aparece al instante con un fundido corto.

### Identidad por tipo

- **Capa 1 (dibujo):** dentro de la hoja, el patrón de iconos del tipo con fundido cruzado al cambiar de pestaña, reutilizando `fondo_resultados.png` (contenido), `fondo_imagen.png` (imágenes y mentefactos, como hoy) y `fondo_video.png` (videos). Opacidad baja para no competir con el texto.
- **Capa 2 (tinte):** `escena.ambiente(tipo)` cambia con una transición de ≈ 600 ms el color de fondo/niebla y de la luz hemisférica de la escena. Contenido = el crema actual; imágenes = verde azulado claro; videos = ámbar más cálido y profundo. **Los valores exactos los fija quien construya**, con la condición de que el texto sobre la hoja mantenga contraste AA (la hoja usa vidrio con opacidad ≥ 0,8, así que el texto no depende del tinte).
- Con la hoja abierta, la escena pasa a `reposo(true)`: se renderiza a ≈ 12–15 fps o solo cuando cambia algo (ratón, tinte), y vuelve a su ritmo al cerrar.

### Rendimiento (qué se mide y cuándo se considera logrado)

- **Peticiones en paralelo.** `busqueda` y `total` salen a la vez (hoy `total` espera a `busqueda`). El corrector corre al mismo tiempo que la búsqueda con el texto original; si devuelve el mismo texto (lo habitual) se aprovechan esos resultados, y si lo corrige se repite la búsqueda con el texto corregido (comportamiento actual, incluido el caso de «¿Quisiste decir…?» con empate, en el que se busca el texto original). Meta: en el caso habitual, **una ida y vuelta menos que hoy**, comprobada en E2E por el orden de las peticiones.
- **Cancelación.** Cada búsqueda nueva aborta la anterior (`AbortController`); una respuesta tardía nunca pisa a una más reciente.
- **Caché en memoria** (LRU de ≈ 30 entradas, vencimiento ≈ 5 min, vaciada al cambiar de sesión): repetir una búsqueda, paginar hacia páginas ya vistas y volver con «atrás» no genera peticiones.
- **Precarga.** Al enfocar el buscador se descargan los componentes de resultados y, al ver la página 1, se precarga la 2.
- **Escena.** Reposo mientras se leen resultados; el viaje de cámara reutiliza el bucle existente, sin crear objetos nuevos.
- **Presupuesto de bundle:** JS inicial de la portada ≤ +10 kB gzip; chunk de la escena sin crecimiento apreciable.
- Los números antes/después se anotan en `REGISTRO_CAMBIOS.md`.

### Accesibilidad

- La hoja es una región con nombre; al llegar los resultados el foco pasa al encabezado de la hoja y un `aria-live="polite"` anuncia «N resultados». Esc cierra y devuelve el foco al buscador.
- Las pestañas siguen el patrón `tablist` (flechas izquierda/derecha).
- El logo de la esquina es un botón/enlace con nombre accesible («Volver a la portada»).
- Contraste AA en los cuatro tipos y foco visible; sin animación con «reducir movimiento».

### Pruebas

- **JS (`node --test`)**: `busqueda.js` (leer/escribir URL, clave de caché, LRU y vencimiento), `modoViaje`.
- **E2E (Playwright)**: se actualiza `busqueda.spec.js` (la URL ya no es `/resultado-busqueda/...`) y `accesibilidad.spec.js`; nuevo `portada-busqueda.spec.js` con: la ruta sigue en `/` tras buscar; la hoja aparece; las pestañas cambian de tipo y de patrón; «atrás» restaura; las URLs antiguas redirigen; «reducir movimiento» no muestra libros; axe sin violaciones en cada tipo; 320 px sin desplazamiento horizontal; `busqueda` y `total` salen sin esperarse entre sí; una búsqueda repetida no hace peticiones; Esc, ✕ y el logo cierran la hoja; el caso «¿Quisiste decir…?» sigue funcionando.
- PHPUnit: sin cambios (la API no cambia).

## Aclaraciones tras la revisión del constructor

Hechos comprobados en el código:

- **Filtros (grado y asignatura):** solo existen en **contenido y videos**; imágenes y mentefactos no los tienen. La búsqueda filtrada usa el **mismo** `GET /api/v1/busqueda` con `grado` y `asignatura` (no hay endpoint aparte), y el total filtrado el mismo `GET /busqueda/total`. `total` solo acepta `contenido` y `videos`.
- **Valor de `:tipo`:** en las rutas viejas es el `tipo` real que recibe la API (`contenido`, `imagenes`, `videos`, `metafactos`; el servidor valida contra `CatalogoService::TIPOS`). Las redirecciones lo conservan; si falta o es inválido se usa `contenido`.
- **Imágenes y mentefactos no tienen paginador numérico:** avanzan por «cargar más» (`AumentarPaginaImagen` y equivalente), y hoy cada «cargar más» vuelve a llamar al corrector. Esas pestañas usan un botón «Ver más» y llaman a `busqueda` sin repetir el corrector.
- **`GET /busqueda/imagen/{id}`:** el frontend actual no lo usa; no se toca.

Decisiones mías (el responsable puede cambiarlas al revisar):

1. **Filtros:** la hoja muestra los filtros solo en contenido y videos. Al pasar de contenido a videos (o al revés) se conservan; en imágenes y mentefactos se ignoran y no se muestran. `grado` y `asignatura` van en la URL solo cuando aplican, y forman parte de la clave de caché.
2. **Texto corregido:** igual que hoy, si el corrector cambia el texto, `q` pasa a ser el texto corregido (con `router.replace`) y se muestra «Quizás querías…». Si hay empate, se busca el texto original y se muestra «¿Quisiste decir…?» (comportamiento actual). La caché guarda también un alias «texto original → texto corregido», así repetir la búsqueda original no genera peticiones.
3. **Tiempos:** el mínimo de ≈ 900 ms y el máximo de ≈ 8 s se cuentan desde que el usuario pulsa «Buscar» y cubren **toda la cadena** (corrector y búsqueda repetida incluidos).
4. **Entrada directa o recarga con `?q=` (o caché vencida):** no se repite el viaje de cámara ni la intro de la portada. La escena arranca ya «adelantada y desenfocada» con la hoja abierta, y los resultados aparecen tras una animación corta (≈ 450 ms). Con caché vigente al volver de un contenido, la hoja aparece sin animación.
5. **Intro de la portada (`portada.introVista`):** con `?q=` se omite; con `/` sin `q` funciona como hoy.
6. **Caché y sesión:** la caché se vacía cuando cambia el usuario de la sesión (lo detecta el store `sesion` al iniciar o cerrar sesión), para que nunca se muestren resultados de un usuario al siguiente.
7. **`tipo` ausente o inválido junto a `q`:** se usa `contenido` y se reemplaza la URL.

## Qué queda a criterio de quien construya

Valores exactos de duración y curvas, colores de los tintes, cómo dibujar los libros (emoji o SVG), detalles de la técnica FLIP del logo y del buscador, estructura interna de los componentes de resultados, y cómo exponer métricas de fps/peticiones a las pruebas.

## Riesgos conocidos

- Los tres componentes de imágenes, videos y mentefactos (≈ 280–410 líneas cada uno) no se han revisado línea a línea; pueden traer comportamiento propio (p. ej. `GET /busqueda/imagen/{id}`) que hay que conservar.
- La escena corre en software a 16–18 fps en equipos modestos; el reposo debe comprobarse en uno.
- El panel de filtros actual usa jQuery y listas fijas de grados y asignaturas; se reescribe en Vue conservando esas listas.
