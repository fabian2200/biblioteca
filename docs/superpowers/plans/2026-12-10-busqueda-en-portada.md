# Búsqueda dentro de la portada — Plan de implementación

> **Para quien ejecute:** SUB-SKILL REQUERIDA: usar superpowers:subagent-driven-development (recomendado) o superpowers:executing-plans, tarea por tarea. Los pasos usan casillas `- [ ]`.

**Meta:** que buscar en BiblioPED muestre los resultados en una hoja de vidrio sobre la propia portada 3D (sin cambiar de pantalla), con animación de viaje de cámara, y más rápido que hoy.

**Arquitectura:** la ruta `/` lee la búsqueda de la URL (`?q&tipo&p&grado&asignatura`); un store Pinia y un servicio de flujo (peticiones en paralelo, cancelación, caché LRU) alimentan componentes de resultados dentro de `HojaResultados.vue`; `paginaBusqueda.vue` orquesta escena, buscador, logo y hoja. Las funciones de decisión son módulos puros probados con `node --test`.

**Stack:** Vue 3, Vue Router, Pinia, Vite, three.js (ya vendorizado), `node --test`, Playwright + axe.

**Spec:** `docs/superpowers/specs/2026-12-10-busqueda-en-portada-design.md` (incluye «Aclaraciones tras la revisión del constructor»; léelo entero).

## Restricciones globales

- Chunk de la escena (`escena-*.js`, ≈ 507 kB / 128 kB gzip) sin crecimiento apreciable; JS inicial de la portada ≤ **+10 kB gzip**.
- Solo tema claro; contraste AA y foco visible de `tokens.css`; todo texto nuevo en `resources/js/i18n/es.json` **y** `en.json`.
- «Reducir movimiento» o sin WebGL: sin viaje de cámara ni libros; la hoja aparece al instante.
- Animaciones nuevas solo con `transform`/`opacity`.
- Se conservan `#speechToText`, `#tipoBusqueda` y el marcador «Ingresa la palabra clave...».
- La API de búsqueda no cambia (`GET /api/v1/busqueda`, `GET /api/v1/busqueda/total` solo `contenido` y `videos`, `POST /api/v1/corregir`). Sin caché del service worker para `/api/v1/busqueda*`.
- Un solo commit al cerrar la fase (Tarea 12), sin `public/js/app.js`, sin push.
- `tests/JS` se ejecutan con `npm run test:js` (hay que añadir cada archivo nuevo a ese script de `package.json`).

## Enfoque de revisión (casos probables que el spec no detalla)

1. **Texto con caracteres especiales** (`a&b=c`, `%`, acentos, espacios al borde, 200 caracteres): la URL ida y vuelta devuelve el mismo texto → Tarea 1.
2. **Respuesta tardía o doble envío** (dos Enter seguidos, buscar mientras otra búsqueda vuela): gana siempre la última; nunca se pisa → Tareas 3 y 6.
3. **Búsqueda vacía o solo espacios:** aviso «¡Debe escribir algo para buscar!», sin cambiar la URL ni animar → Tarea 6.
4. **Cero resultados:** mensaje de vacío dentro de la hoja, sin libros colgando → Tarea 6.
5. **Error de red o 500:** estado de error con «Reintentar», los libros se detienen y la hoja sube igualmente → Tarea 8.

---

## Estructura de archivos

| Archivo | Responsabilidad |
|---|---|
| `resources/js/portada/busqueda.js` (nuevo) | URL ↔ consulta, clave de caché, `CacheBusqueda`, redirecciones de rutas viejas |
| `resources/js/portada/decidir.js` (modifica) | `modoViaje`, `calendarioBusqueda`, `TINTES`, `tinteDe`, `mezclarColor`, `debeRenderizar` |
| `resources/js/services/busqueda.js` (modifica) | Las llamadas aceptan `opciones = {signal}` |
| `resources/js/services/busquedaFlujo.js` (nuevo) | `crearFlujo`: paralelismo, corrector, alias de caché, cancelación |
| `resources/js/stores/busqueda.ts` (nuevo) | Store Pinia `useBusqueda` |
| `resources/js/portada/escena.js` (modifica) | `viajar`, `ambiente`, `reposo`, opción `adelantada` |
| `resources/js/components/busqueda/HojaResultados.vue` (nuevo) | Hoja: pestañas, contador, ✕, esqueleto, error, vacío |
| `resources/js/components/busqueda/{Paginador,FiltrosBusqueda}.vue` (nuevos) | Paginación numérica y filtros de grado/asignatura |
| `resources/js/components/busqueda/Resultados{Contenido,Imagenes,Videos,Mentefactos}.vue` (nuevos) | Lista de cada tipo |
| `resources/js/components/paginaBusqueda.vue` (modifica) | Orquestación |
| `resources/css/portada.css` (modifica) | Hoja, logo en esquina, libros, patrones |
| `resources/js/router.js` (modifica) | Redirecciones; al final se retiran las rutas viejas |
| `tests/JS/{busqueda,decidir-busqueda,busquedaFlujo,busqueda-store}.test.mjs` (nuevos) | Pruebas unitarias |
| `tests/E2E/ayudas-busqueda.js`, `tests/E2E/portada-busqueda.spec.js` (nuevos) | Simulación de la API y pruebas de la hoja |

---

### Tarea 1: Consulta en la URL y caché (`busqueda.js`)

**Archivos:** crear `resources/js/portada/busqueda.js`, `tests/JS/busqueda.test.mjs`; modificar `package.json` (script `test:js`).

**Interfaces — produce:**
```js
export const TIPOS = ['contenido','imagenes','videos','metafactos'];
export const TIPOS_CON_FILTRO = ['contenido','videos'];
// query = objeto de vue-router (valores string|string[]|undefined). Sin q (o solo espacios) → null.
export function leerConsulta(query): { texto: string, tipo: string, pagina: number, grado: string, asignatura: string } | null;
// Inversa: omite p=1, 'no' y filtros si el tipo no los admite.
export function aQuery({ texto, tipo, pagina, grado, asignatura }): Record<string,string>;
export function claveCache({ texto, tipo, pagina, grado, asignatura }): string;
// Rutas viejas → query nueva. `tipo` inválido → 'contenido'.
export function queryDesdeRutaVieja({ texto, tipo, pagina }): Record<string,string>;
export class CacheBusqueda {
  constructor({ max = 30, ttlMs = 300000, ahora = Date.now } = {});
  get(clave): any | undefined; set(clave, valor): void; alias(origen, destino): void; clear(): void; get size(): number;
}
```

- [ ] **Paso 1: pruebas que fallan** en `busqueda.test.mjs`: `leerConsulta({})` es `null`; `leerConsulta({q:'  ',tipo:'videos'})` es `null`; `leerConsulta({q:'células'})` → `tipo:'contenido', pagina:1, grado:'no', asignatura:'no'`; `tipo:'xx'` → `'contenido'`; `p:'-3'` y `p:'abc'` → `1`; ida y vuelta `leerConsulta(aQuery(c))` igual a `c` para textos `a&b=c`, `100% real`, `  espacios `, `ñandú`, y un texto de 200 caracteres; `aQuery` omite `p` cuando es 1 y `grado/asignatura` en `imagenes`; `queryDesdeRutaVieja({texto:'x',tipo:'imagenes',pagina:'3'})` → `{q:'x',tipo:'imagenes',p:'3'}`; `CacheBusqueda`: con `max:2` entra un tercero y sale el menos usado (un `get` lo vuelve «reciente»); con `ahora` simulado, tras `ttlMs` `get` devuelve `undefined`; `alias('a','b')` hace que `get('a')` devuelva el valor de `b` y que, vencida `b`, `get('a')` sea `undefined`; `clear()` vacía.
- [ ] **Paso 2:** `node --test tests/JS/busqueda.test.mjs` → falla (módulo inexistente).
- [ ] **Paso 3:** implementar `busqueda.js` (sin DOM ni Vue). `claveCache` normaliza el texto con `trim()` y minúsculas; `leerConsulta` conserva el texto tal cual (sin minúsculas).
- [ ] **Paso 4:** añadir `tests/JS/busqueda.test.mjs` al script `test:js`; ejecutar `npm run test:js` → todo verde.

### Tarea 2: Decisiones de animación y tintes (`decidir.js`)

**Archivos:** modificar `resources/js/portada/decidir.js`; crear `tests/JS/decidir-busqueda.test.mjs`; añadir al script `test:js`.

**Interfaces — produce:**
```js
export function modoViaje({ webgl, reducido }): 'viaje' | 'simple';
// origen: 'envio' (el usuario pulsó Buscar), 'directa' (entrada o recarga con ?q=), 'restaurar' (vuelta desde un contenido con caché vigente)
export function calendarioBusqueda({ modo, origen, enCache }): { viaje: boolean, libros: boolean, minMs: number, maxMs: number };
export const TINTES: Record<'contenido'|'imagenes'|'videos'|'metafactos', { fondo: number, luz: number, patron: 'libros'|'fotos'|'cine' }>;
export function tinteDe(tipo: string): { fondo: number, luz: number, patron: string };   // tipo inválido → contenido
export function mezclarColor(a: number, b: number, t: number): number;                    // interpolación RGB, t en 0..1
export function debeRenderizar({ msDesdeUltimo, reposo }): boolean;                       // reposo → solo si msDesdeUltimo >= 80
```

- [ ] **Paso 1: pruebas que fallan:** `modoViaje({webgl:false,reducido:false})` y `({webgl:true,reducido:true})` → `'simple'`, el resto `'viaje'`; `calendarioBusqueda({modo:'viaje',origen:'envio',enCache:false})` → `{viaje:true,libros:true,minMs:900,maxMs:8000}`; con `enCache:true` → `minMs:450`; `modo:'simple'` → `{viaje:false,libros:false,minMs:0,maxMs:8000}`; `origen:'directa'` sin caché → `{viaje:false,libros:false,minMs:450,…}`; `origen:'restaurar'` → `minMs:0`, sin viaje ni libros; `tinteDe('contenido').fondo === 0xf2e4c2` (el crema actual); `tinteDe('metafactos')` igual a `tinteDe('imagenes')`; `tinteDe('xx')` igual a contenido; patrones `libros/fotos/cine`; `mezclarColor(0x000000,0xffffff,.5) === 0x808080`, `t` fuera de rango se acota; `debeRenderizar({msDesdeUltimo:10,reposo:true})` falso, `80` verdadero, `reposo:false` siempre verdadero.
- [ ] **Paso 2:** ejecutar → falla.
- [ ] **Paso 3:** implementar. Valores iniciales de `TINTES` (se ajustan a ojo en la Tarea 9): contenido `fondo 0xf2e4c2, luz 0xfff1d6`; imágenes `fondo 0xdcead9, luz 0xeaf7f0`; videos `fondo 0xf0d6b0, luz 0xffe3c0`.
- [ ] **Paso 4:** `npm run test:js` → verde.

### Tarea 3: Flujo de peticiones (`busquedaFlujo.js`)

**Archivos:** crear `resources/js/services/busquedaFlujo.js`, `tests/JS/busquedaFlujo.test.mjs`; modificar `resources/js/services/busqueda.js` (las funciones `busqueda`, `paginacion`, `paginacionMultimedia` reciben un último parámetro `opciones = {}` y lo pasan a axios como `{ params, ...opciones }` para soportar `signal`).

**Interfaces — consume:** `CacheBusqueda`, `claveCache`, `TIPOS_CON_FILTRO` (Tarea 1).
**Produce:**
```js
// Dependencias inyectadas (en producción: busquedaService.busqueda / paginacion / corregirCadena)
export function crearFlujo({ busqueda, total, corregir, cache, ahora = Date.now }): {
  buscar(consulta: { texto, tipo, pagina, grado, asignatura }, opciones?: { signal?: AbortSignal }): Promise<Resultado>
};
// Resultado = { texto: string, corregido: boolean, sugerido: string, datos: any[],
//               total: { numero_registros: number, paginas_consulta: number } | null, tiempo: number /* s, 2 decimales */, desdeCache: boolean }
// busqueda(texto,tipo,pagina,grado,asignatura,{signal}) → {data: any[]}; total(...) → {data: {...}}; corregir(texto) → {data:{cadena,corregido,sugerido?}}
```
Reglas: el corrector solo se llama con `pagina === 1`; `total` solo se pide con `pagina === 1` y tipo en `TIPOS_CON_FILTRO` (si no, `total: null`); `busqueda`, `total` y `corregir` salen **a la vez**; si `corregir` devuelve `cadena` distinta del texto, se repiten `busqueda` y `total` con `cadena`, se guarda también un alias `clave(original) → clave(corregida)`, y `texto = cadena, corregido = true`; si devuelve `sugerido` (empate) se conservan los resultados del texto original y `sugerido` se propaga; un fallo del corrector se trata como «sin cambios»; una consulta en caché devuelve `desdeCache: true` sin llamar a nada.

- [ ] **Paso 1: pruebas que fallan** (con funciones falsas que registran el orden de inicio y de resolución): (a) `busqueda` y `total` han empezado **antes** de que cualquiera de las dos resuelva; (b) corrector sin cambios → exactamente 1 llamada a `busqueda` y 1 a `total`; (c) corrector con cambio → 2 y 2, la segunda con el texto corregido, `corregido:true`, y una segunda `buscar` con el texto original no hace llamadas (alias); (d) empate con `sugerido` → 1 y 1, `sugerido` propagado, `corregido:false`; (e) `pagina:2` o tipo `imagenes` → no llama a `total` ni al corrector; (f) segunda `buscar` idéntica → `desdeCache:true` y 0 llamadas; (g) con `signal` abortado a mitad, `buscar` rechaza con `AbortError` y no escribe en la caché; (h) si el corrector rechaza, el resultado llega igual con `corregido:false`; (i) `tiempo` se calcula con el `ahora` inyectado.
- [ ] **Paso 2:** ejecutar → falla.
- [ ] **Paso 3:** implementar. El `AbortError` se lanza al detectar `signal.aborted` tras cada `await`.
- [ ] **Paso 4:** `npm run test:js` → verde; `npm run build` compila.

### Tarea 4: Store `useBusqueda`

**Archivos:** crear `resources/js/stores/busqueda.ts`, `tests/JS/busqueda-store.test.mjs`; añadir al script `test:js`.

**Interfaces — consume:** `crearFlujo` (T3), `leerConsulta`/`CacheBusqueda` (T1), `useSesion` de `stores/sesion.ts`.
**Produce:**
```ts
export type EstadoBusqueda = 'inactivo' | 'cargando' | 'listo' | 'error';
export function configurarFlujo(f: ReturnType<typeof crearFlujo> | null): void;   // pruebas; null = flujo real
export const useBusqueda: defineStore('busqueda', {
  state: { texto, tipo, pagina, grado, asignatura, estado: EstadoBusqueda, datos: any[], total: {...}|null,
           sugerido: string, corregido: boolean, tiempo: number, error: string, agotado: boolean, desdeCache: boolean },
  actions: { buscar(c: Consulta): Promise<void>;       // cancela la anterior; ignora respuestas viejas
            masResultados(): Promise<void>;            // imagenes/metafactos: pagina+1, agrega a datos; agotado=true si llega []
            cerrar(): void;                            // estado 'inactivo', vacía datos, NO la caché
            vaciarCache(): void }
});
```
La caché se vacía si el id de usuario de `useSesion().datos?.id?.$oid` es distinto del que había cuando se llenó.

- [ ] **Paso 1: pruebas que fallan** (flujo falso con promesas controlables): `buscar` pasa `inactivo → cargando → listo` y deja los campos del resultado; dos `buscar` seguidas → solo cuenta la segunda aunque la primera resuelva después; el flujo que rechaza deja `estado:'error'` con `error` no vacío; `masResultados` agrega y marca `agotado` con `[]`; `cerrar` deja `inactivo` pero un `buscar` idéntico posterior sale `desdeCache:true`; tras cambiar el id de usuario en `configurarSesion` la caché se vacía.
- [ ] **Paso 2–4:** ejecutar (falla), implementar, `npm run test:js` y `npm run tipos` verdes.

### Tarea 5: API de la escena (`viajar`, `ambiente`, `reposo`)

**Archivos:** modificar `resources/js/portada/escena.js`.

**Interfaces — consume:** `tinteDe`, `mezclarColor`, `debeRenderizar` (T2).
**Produce:** `crearEscena(padre, { modo, alEnfocar, adelantada = false })` devuelve además:
```js
viajar(dentro: boolean): void;   // avanza ~6 unidades de z y sube el desenfoque en ~1,2 s; false = vuelve
ambiente(tipo: string): void;    // transición ~600 ms de S.background, S.fog.color y HemisphereLight hacia tinteDe(tipo)
reposo(activo: boolean): void;   // con activo, frame() solo renderiza si debeRenderizar(...) es verdadero
```
Con `adelantada: true` la escena nace ya avanzada. El contenedor `padre` recibe `data-reposo="1|0"` y `data-cuadros` (cuadros renderizados, actualizado una vez por segundo) para que las pruebas E2E lo lean.

- [ ] **Paso 1:** extraer del código nuevo lo puro a `decidir.js` (ya hecho en T2); `escena.js` solo cablea. Reutilizar el bucle existente: sin objetos nuevos por fotograma.
- [ ] **Paso 2:** el desenfoque lo gobiernan clases del `body` (`portada-buscando`, `portada-resultados`) que `paginaBusqueda.vue` pone; la escena solo mueve la cámara y los colores.
- [ ] **Paso 3:** `npm run build`; en el chunk `escena-*.js` el crecimiento es < 2 kB gzip (comparar con 127,87 kB gzip actuales).

### Tarea 6: Hoja de resultados con contenido, sin animación

**Archivos:** crear `resources/js/components/busqueda/{HojaResultados,Paginador,FiltrosBusqueda,ResultadosContenido}.vue`, `tests/E2E/ayudas-busqueda.js`, `tests/E2E/portada-busqueda.spec.js`; modificar `paginaBusqueda.vue`, `portada.css`, `es.json`, `en.json`.

**Interfaces — produce:**
```js
// ayudas-busqueda.js: intercepta con page.route y registra el orden de las peticiones.
async function simularBusqueda(page, { contenido = [], videos = [], imagenes = [], metafactos = [], total = { numero_registros: 0, paginas_consulta: 1 }, retrasoMs = 0 }): { peticiones: string[] }
```
`HojaResultados.vue` — props: `abierta: Boolean`, `tipo: String`, `estado: String`, `texto: String`, `numero: Number`, `tiempo: Number`, `sugerido: String`, `corregido: Boolean`, `error: String`; emits: `cambiar-tipo(tipo)`, `cerrar`, `reintentar`, `usar-sugerencia`; slot por defecto para la lista. `Paginador.vue` — props `pagina`, `paginas`; emit `ir(pagina)`; misma ventana de ±4 páginas que hoy. `FiltrosBusqueda.vue` — props `grado`, `asignatura`; emit `aplicar({grado, asignatura})` y `limpiar`; conserva las listas fijas de grados y asignaturas de `components/filtro/filtro.vue`. `ResultadosContenido.vue` — props `datos`, `texto`; reutiliza la plantilla de cada resultado de `resultadoBusqueda.vue` (líneas 72–93) y `resaltaPalabra` (330–348).

- [ ] **Paso 1: prueba E2E que falla** (`portada-busqueda.spec.js`, anónimo, API simulada con 3 resultados de contenido): al escribir «células» y pulsar Enter, `page.url()` sigue en la ruta `/` con `?q=c%C3%A9lulas` (no hay navegación a `/resultado-busqueda`); la hoja (`role="region"`, nombre «Resultados») es visible y lista 3 títulos; el contador muestra «3 resultados»; texto vacío o solo espacios → aviso «¡Debe escribir algo para buscar!» y la URL no cambia; respuesta `[]` → mensaje de vacío dentro de la hoja; la paginación aparece con `paginas_consulta: 3` y pulsar «2» cambia a `p=2` (replace, no push).
- [ ] **Paso 2:** `npm run build && npx playwright test tests/E2E/portada-busqueda.spec.js` → falla.
- [ ] **Paso 3:** `paginaBusqueda.vue`: `BuscarConTexto`/`BuscarConAudio` dejan de navegar; hacen `router.push({ path:'/', query: aQuery(...) })` (y `replace` para página y filtros). Un `watch` sobre `$route.query` llama a `useBusqueda().buscar(leerConsulta(query))` o `cerrar()`. La hoja y sus componentes se importan con `defineAsyncComponent` y se precargan en el `focus` del buscador.
- [ ] **Paso 4:** estilos en `portada.css` (hoja de vidrio: `left/right 8%`, `bottom 0`, fondo `rgba(255,255,255,.82)` + `backdrop-filter`, `z-index` por debajo de la píldora). Sin animación todavía: la hoja aparece al instante.
- [ ] **Paso 5:** repetir la prueba → verde. `npm run test:js`, `npm run tipos`.

### Tarea 7: Imágenes, videos y mentefactos, y filtros

**Archivos:** crear `ResultadosImagenes.vue`, `ResultadosVideos.vue`, `ResultadosMentefactos.vue`; modificar `HojaResultados.vue` (pestañas), `paginaBusqueda.vue`; ampliar `portada-busqueda.spec.js`.

**Interfaces:** `ResultadosImagenes` y `ResultadosMentefactos` — props `datos`, `agotado: Boolean`, `cargando: Boolean`; emits `mas`, `abrir({src,titulo})`. Reutilizan la rejilla `.contenedor_imagenes` y el modal de zoom (`#modImagen`, `vue-inner-image-zoom` en mentefactos) de `imagenes.vue` (líneas 69–119) y `resultadoMetafactos.vue` (66–123); el modal pasa a vivir en la propia hoja. `ResultadosVideos` — props `datos`, `texto`; reutiliza las líneas 71–88 de `resultadoVideos.vue` y su `verContenidoVideo` (`location.href = '/contenido-video/…'`). Pestañas con `role="tablist"`, flechas izquierda/derecha; contenido y videos muestran `FiltrosBusqueda`, imágenes y mentefactos no; imágenes y mentefactos usan «Mostrar más…» (`store.masResultados`) y terminan con «Parece que llegaste al final…» (mentefactos).

- [ ] **Paso 1: pruebas E2E que fallan:** con API simulada, cambiar de pestaña a Imágenes pide `tipo=imagenes` y pinta la rejilla, la URL pasa a `tipo=imagenes` (push) y «atrás» vuelve a contenido; Videos con filtros: elegir grado 7 y «Aplicar» pide `grado=7` en `busqueda` **y** en `busqueda/total` y la URL lleva `grado=7`; al pasar de Videos a Imágenes no aparece el control de filtros y la petición no lleva `grado`; «Mostrar más…» pide `pagina=2` y **no** llama a `/api/v1/corregir`; mentefactos agotado muestra «Parece que llegaste al final…».
- [ ] **Paso 2–4:** ejecutar (falla), implementar, verde.

### Tarea 8: Animación de búsqueda y logo en la esquina

**Archivos:** modificar `paginaBusqueda.vue`, `portada.css`, `es.json`, `en.json`; ampliar `portada-busqueda.spec.js`.

**Interfaces — consume:** `calendarioBusqueda`, `modoViaje` (T2); `escena.viajar/reposo` (T5); store (T4).
Estados en `body`: `portada-buscando` (viaje en curso, libros y pulso visibles) → `portada-resultados` (hoja abierta; escena en `reposo(true)`) y de vuelta. Comportamiento exacto del spec («Animación»): pulso del buscador y tres libros dibujados con CSS/SVG (`.portada-libro`, con `aria-hidden="true"`); logo `#img_logo_biblioped` viaja a la esquina superior izquierda con técnica FLIP (solo `transform`); la hoja sube cuando hay datos **y** pasó `minMs`; a `maxMs` sube igual con el estado de error y «Reintentar»; los botones se retiran. Con `origen:'directa'` o `'restaurar'` la escena nace con `adelantada:true` y no se juega la intro (`portada.introVista` se ignora cuando hay `q`).

- [ ] **Paso 1: pruebas E2E que fallan:** tras buscar con `retrasoMs: 1500`, durante la espera existen 3 `.portada-libro` visibles y el `body` tiene `portada-buscando`; al llegar los datos desaparecen los libros, el `body` tiene `portada-resultados` y el logo (`#img_logo_biblioped`) sigue visible con su `getBoundingClientRect().left < 200` y `top < 120`; `data-reposo="1"` en `.portada-escena` con la hoja abierta; con `emulateMedia({reducedMotion:'reduce'})` no hay `.portada-libro` ni clase `portada-buscando` y la hoja aparece sin esperar; respuesta 500 → la hoja muestra el error y «Reintentar» (al pulsarlo se repite la petición) y no quedan libros; dos Enter seguidos generan una sola búsqueda efectiva (se cuentan las peticiones); `page.goto('/?q=celulas')` (entrada directa) no muestra los libros y abre la hoja en menos de ≈ 1 s.
- [ ] **Paso 2–4:** ejecutar (falla), implementar, verde.

### Tarea 9: Identidad por tipo (dibujo + tinte)

**Archivos:** modificar `portada.css`, `paginaBusqueda.vue`; ampliar `portada-busqueda.spec.js`.

La hoja lleva una clase `hoja-libros | hoja-fotos | hoja-cine` según `tinteDe(tipo).patron`, con dos capas `::before`/`::after` y fundido cruzado de ≈ 400 ms al cambiar de pestaña; reutiliza `/img/fondo_resultados.png`, `/img/fondo_imagen.png`, `/img/fondo_video.png` con opacidad baja (`mix-blend-mode: multiply`, ajustar a ojo). Cada cambio de tipo llama a `escena.ambiente(tipo)`.

- [ ] **Paso 1: pruebas E2E que fallan:** la hoja tiene `hoja-libros` en contenido, `hoja-fotos` en imágenes y en mentefactos, `hoja-cine` en videos; `.portada-escena` expone `data-tinte="<tipo>"` (lo escribe `paginaBusqueda.vue` al llamar a `ambiente`); axe sin violaciones serias en la hoja de **cada** tipo.
- [ ] **Paso 2:** ejecutar (falla), implementar, verde. Ajustar visualmente `TINTES` (T2) con capturas de pantalla de los tres tipos.

### Tarea 10: URL, historial, cierre y accesibilidad

**Archivos:** modificar `router.js`, `paginaBusqueda.vue`, `HojaResultados.vue`; ampliar `portada-busqueda.spec.js`.

`router.js`: añadir redirecciones `/resultado-busqueda/:texto/:tipo/:pagina`, `/resultado-imagenes/:texto/:tipo`, `/resultado-videos/:texto/:tipo/:pagina`, `/resultado-metafactos/:texto/:tipo/:pagina` → `{ path:'/', query: queryDesdeRutaVieja(...) }` (las rutas con nombre `ResultadoBusqueda`, etc., se retiran en la Tarea 11). Cierre de la hoja: botón ✕ («Cerrar resultados»), tecla Esc y clic en el logo (botón con nombre «Volver a la portada») quitan `q` de la URL (push), devuelven el foco al buscador y la escena sale de `reposo`. Al llegar resultados el foco pasa al encabezado de la hoja y una región `aria-live="polite"` anuncia «N resultados».

- [ ] **Paso 1: pruebas E2E que fallan:** `goto('/resultado-busqueda/mitosis/contenido/2')` termina en `/?q=mitosis&p=2`; `goto('/resultado-videos/x/videos/1')` en `tipo=videos`; Esc, ✕ y el logo cierran la hoja y dejan la URL en `/`; «atrás» tras buscar vuelve a la portada vacía y «adelante» reabre la hoja sin pedir de nuevo (se cuentan las peticiones); abrir un resultado (`/contenido/…`) y volver con «atrás» repinta la hoja desde caché con **0** peticiones nuevas a `/api/v1/busqueda`; una búsqueda repetida con la hoja abierta no genera peticiones; a 320 px de ancho `scrollWidth <= 320` con la hoja abierta; el anuncio `aria-live` contiene «resultados».
- [ ] **Paso 2–4:** ejecutar (falla), implementar, verde.

### Tarea 11: Migrar pruebas viejas y retirar lo reemplazado

**Archivos:** modificar `tests/E2E/busqueda.spec.js`, `tests/E2E/accesibilidad.spec.js`, `tests/E2E/portada.spec.js`, `router.js`; borrar `components/{resultadoBusqueda,imagenes,resultadoVideos,resultadoMetafactos,tipoBusqueda}.vue` y `components/filtro/filtro.vue`.

- [ ] **Paso 1:** adaptar las pruebas existentes: en `busqueda.spec.js` la espera `toHaveURL(/resultado-busqueda\/mitosis/)` pasa a `toHaveURL(/\?q=mitosis/)`, y el caso «¿Quisiste decir…?» entra por `/?q=suello` y sigue comprobando `#sugerencia-ortografica` (el id se conserva en `HojaResultados.vue`) y que se consulte `sello`; `accesibilidad.spec.js` analiza `/?q=mitosis` en lugar de `/resultado-busqueda/mitosis/contenido/1`; `portada.spec.js` línea 19 acepta la nueva URL.
- [ ] **Paso 2:** retirar del router las rutas con nombre viejas (quedan solo las redirecciones) y borrar los componentes listados; `grep -rn "ResultadoBusqueda\|ResultadoImagenes\|ResultadoVideos\|ResultadoMetafactos\|tipoBusqueda\|filtro/filtro" resources/js` no devuelve nada.
- [ ] **Paso 3:** `npm run build && npm run e2e` → todo verde.

### Tarea 12: Medición, documentación y cierre

**Archivos:** modificar `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`, `README.md`.

- [ ] **Paso 1:** medir y anotar antes/después: (a) orden de peticiones (E2E: `busqueda` y `busqueda/total` salen sin esperarse; el corrector no añade una ida y vuelta cuando no corrige); (b) tamaños de `npm run build`: JS inicial de la portada (≤ +10 kB gzip) y chunk `escena-*` (≈ 127,87 kB gzip antes); (c) cuadros por segundo con la hoja abierta frente a la portada (`data-cuadros`), idealmente con CPU limitada ×4 en DevTools.
- [ ] **Paso 2:** registrar la fase en `REGISTRO_CAMBIOS.md` (qué cambió, qué se aplazó —pasillo con estantes por tipo—, números medidos) y actualizar el README (URL de búsqueda, redirecciones).
- [ ] **Paso 3:** suite completa: `vendor/bin/phpunit`, `composer lint`, `composer analyse`, `npm run test:js`, `npm run tipos`, `npm run build`, `npm run e2e`; todo verde.
- [ ] **Paso 4: commit** (único de la fase, sin `public/js/app.js`, sin push): `feat(busqueda): resultados dentro de la portada con viaje de camara y fondo por tipo`.

---

## Autorrevisión

- **Cobertura del spec:** URL y redirecciones (T1, T10); estados y animación (T2, T8); identidad por tipo (T2, T9); rendimiento: paralelo, corrector, cancelación, caché, precarga, reposo (T3, T4, T5, T6, T12); accesibilidad (T7, T10); pruebas (T1–T4, T6–T11); aclaraciones del revisor: filtros solo en contenido/videos (T3, T7), valor de `:tipo` (T1, T10), «Mostrar más» sin corrector (T3, T7), tiempos desde el envío (T2, T8), entrada directa (T8), caché y sesión (T4).
- **Consistencia de nombres:** `leerConsulta`, `aQuery`, `claveCache`, `CacheBusqueda`, `queryDesdeRutaVieja` (T1) se usan igual en T3, T4, T6 y T10; `calendarioBusqueda`, `modoViaje`, `tinteDe`, `mezclarColor`, `debeRenderizar` (T2) en T5, T8 y T9; `crearFlujo` (T3) en T4; `useBusqueda` (T4) en T6–T10.
- **Riesgo conocido:** los componentes de imágenes, videos y mentefactos (≈ 280–410 líneas) se portan por plantilla; si alguno trae comportamiento propio no listado aquí, la prueba E2E de la Tarea 7 debe fallar antes de darlo por bueno.
