# Estilo Explora en el resto de pantallas — Plan de implementación

> **Para quien ejecute:** SUB-SKILL REQUERIDA: usar superpowers:subagent-driven-development (recomendado) o superpowers:executing-plans, tarea por tarea. Los pasos usan casillas `- [ ]`.

**Meta:** llevar el lenguaje visual de la portada (píldora de vidrio, Fredoka/Nunito, botones redondos, superficies crema, tokens `--ev-*`) a las demás pantallas de la SPA sin romper accesibilidad, i18n ni rendimiento.

**Arquitectura:** los tokens `--ev-*` pasan de `body.portada` a `:root` en un CSS compartido. Un módulo puro decide la clase de estilo según la ruta (`portada` | `ev` | `ev-admin`) y el router la pone en `<body>`. Cada lote de pantallas añade reglas bajo `body.ev` en su propio archivo CSS; el tema heredado (Stack/Vuexy) no se edita. El fondo 3D sigue **solo** en la portada.

**Stack:** Vue 3 + Vue Router + Vite, CSS plano, `node --test` (JS), Playwright + axe (E2E).

**Origen:** `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md` → «Rediseño de la portada» (pendiente: «extender el estilo Explora al resto de pantallas»), `resources/css/portada.css`, `resources/css/tokens.css`.

## Restricciones globales

- Solo tema claro: el modo oscuro se retiró (ver «Retirada del modo oscuro»). No reintroducir `data-tema`.
- Contraste AA (4,5:1 en texto normal) y foco visible de `tokens.css` se mantienen; ningún token `--bp-*` se elimina.
- Cada pantalla sigue en español e inglés: los textos nuevos van a `resources/js/i18n/es.json` y `en.json`.
- El fondo 3D y three.js no se cargan fuera de `/`; el chunk de la portada no crece.
- `prefers-reduced-motion` desactiva toda animación nueva.
- Fuentes locales ya existentes: `public/fonts/ev/fredoka-latin-wght-normal.woff2`, `public/fonts/ev/nunito-latin-wght-normal.woff2`. Sin CDN.
- `npm run build`, `npm run test:js`, `npm run e2e`, `composer lint` y `vendor/bin/phpunit` deben quedar en verde al cierre de cada tarea.

## Enfoque de revisión (casos que ninguna tarea cubre por defecto)

- Textos largos o sin espacios en tarjetas (título de contenido de 200 caracteres) no desbordan la píldora ni la tarjeta: pruebas en Tarea 3 y 4.
- Ancho de 320 px: la píldora con logo no tapa el contenido ni genera scroll horizontal: Tarea 2.
- Navegar portada → interior → portada deja `<body>` sin clases residuales (`portada-3d`, `ev`): Tarea 1.
- Rutas con rol (`/admin`, `/dashboard`) usan `ev-admin` y siguen mostrando tablas densas legibles: Tarea 6.
- Zoom al 200 % y teclado: foco visible sobre fondos crema y vidrio: Tarea 2 (axe).

## Decisiones por confirmar con el responsable

1. **Alcance:** se propone cubrir pantallas públicas y de usuario (Tareas 1–5) y dejar administración (Tarea 6) con un estilo reducido (tipografía y botones, sin píldora flotante). ¿Se quiere el rediseño completo también en administración?
2. **Cabecera interior:** se propone píldora flotante fija arriba a la derecha como en la portada **más** un logo compacto a la izquierda (en la portada no hace falta). ¿Se acepta?
3. **Fondo interior:** crema liso (`#efe0bd` aclarado al 60 %), sin 3D. ¿O se prefiere el blanco actual con solo cabecera nueva?

---

## Estructura de archivos

| Archivo | Responsabilidad |
|---|---|
| `resources/css/explora-tokens.css` (nuevo) | `@font-face` Fredoka/Nunito y tokens `--ev-*` en `:root` |
| `resources/css/explora-base.css` (nuevo) | Tipografía, superficies, botones y tarjetas bajo `body.ev` |
| `resources/css/explora-cabecera.css` (nuevo) | Píldora de vidrio de la cabecera bajo `body.ev` |
| `resources/css/explora-{busqueda,visor,usuario,comunidad,admin}.css` (nuevos) | Un archivo por lote de pantallas |
| `resources/css/portada.css` (modifica) | Quita tokens y `@font-face` movidos; conserva lo propio de la portada |
| `resources/js/shell/estilo.js` (nuevo) | `claseDeRuta` y `aplicarClase` |
| `resources/js/router.js` (modifica) | Llama a `aplicarClase` en `afterEach` |
| `tests/JS/estilo.test.mjs`, `tests/E2E/explora.spec.js` (nuevos) | Pruebas |

---

### Tarea 1: Clase de estilo por ruta y tokens compartidos

**Archivos:**
- Crear: `resources/js/shell/estilo.js`, `resources/css/explora-tokens.css`, `tests/JS/estilo.test.mjs`
- Modificar: `resources/js/router.js`, `resources/css/portada.css`, `package.json` (añadir `tests/JS/estilo.test.mjs` al script `test:js`)

**Interfaces:**
- Produce: `claseDeRuta(path: string): 'portada' | 'ev' | 'ev-admin'` y `aplicarClase(body: HTMLElement, clase: string): void` (quita `ev` y `ev-admin` previas, añade la nueva; no toca `portada*` porque las gestiona `paginaBusqueda.vue`).
- Rutas `ev-admin`: `/admin`, `/dashboard`, `/sitioProhibido`, `/estadisticas-uso`, `/lista-contenido`, `/agregar-contenido`, `/editar-contenido`, `/modulo-3d`, `/foros-profesor`. `/` es `portada`. Todo lo demás, `ev`.

- [ ] **Paso 1: prueba que falla** en `tests/JS/estilo.test.mjs`: `claseDeRuta('/') === 'portada'`; `claseDeRuta('/historial') === 'ev'`; `claseDeRuta('/admin') === 'ev-admin'`; `claseDeRuta('/contenido/5/documento') === 'ev'`; `aplicarClase` sobre un `<body class="ev ev-admin otra">` con `'ev'` deja `ev otra`.
- [ ] **Paso 2:** `node --test tests/JS/estilo.test.mjs` → falla por módulo inexistente.
- [ ] **Paso 3:** implementar `estilo.js` con una lista de prefijos admin.
- [ ] **Paso 4:** mover a `explora-tokens.css` el `@font-face` de Fredoka, añadir el de Nunito, y declarar `--ev-text`, `--ev-primary`, `--ev-glass-bg`, `--ev-glass-border`, `--ev-tint-hover`, `--ev-tint-press` en `:root` con los valores actuales de `portada.css`; añadir `--ev-crema: #f6ecd2`, `--ev-radio: 16px`. Importar el CSS desde `resources/js/app.js`. Quitar esas declaraciones de `portada.css`.
- [ ] **Paso 5:** en `router.js`, `router.afterEach(to => aplicarClase(document.body, claseDeRuta(to.path)))`.
- [ ] **Paso 6:** `npm run test:js` y `npm run e2e -- tests/E2E/portada.spec.js` → verdes (la portada no cambia).
- [ ] **Paso 7: commit** `feat(estilo): clase de estilo por ruta y tokens Explora compartidos`.

### Tarea 2: Cabecera de píldora en pantallas interiores

**Archivos:**
- Crear: `resources/css/explora-cabecera.css`, `tests/E2E/explora.spec.js`
- Modificar: `resources/js/components/header/header.vue` (solo para añadir el logo compacto con `router-link` a `/` y su `aria-label` traducido), `es.json`, `en.json`

**Interfaces:**
- Consume: clase `ev` de la Tarea 1.
- Produce: selectores `body.ev .header-navbar ul.float-right` y `body.ev .bp-logo-compacto` que las tareas 3–5 no deben redefinir.

- [ ] **Paso 1: prueba E2E que falla** en `explora.spec.js`: en `/historial` con sesión, `getComputedStyle(ul.float-right).borderRadius` es `999px`, `position` es `fixed`, y existe `a.bp-logo-compacto[href="/"]`; a 320 px de ancho `document.documentElement.scrollWidth <= 320`; `axe` sin violaciones serias en esa ruta.
- [ ] **Paso 2:** ejecutar `npm run e2e -- tests/E2E/explora.spec.js` → falla.
- [ ] **Paso 3:** escribir `explora-cabecera.css` replicando las reglas de píldora de `portada.css` (líneas 26–122) bajo `body.ev`, más el logo compacto a la izquierda con `position: fixed; top: 16px; left: 16px`. Reservar `padding-top: 76px` en `.app-content` para que la píldora no tape el contenido.
- [ ] **Paso 4:** añadir el logo compacto en `header.vue`, oculto con `v-if` en la portada.
- [ ] **Paso 5:** repetir la prueba → verde; correr `tests/E2E/accesibilidad.spec.js`.
- [ ] **Paso 6: commit** `feat(estilo): cabecera de píldora en pantallas interiores`.

### Tarea 3: Base visual (tipografía, superficies, botones, tarjetas)

**Archivos:**
- Crear: `resources/css/explora-base.css`
- Modificar: `tests/E2E/explora.spec.js`

- [ ] **Paso 1: prueba que falla:** en `/historial`, `font-family` de `h1, h2, h3` incluye `Fredoka`; la de `body` incluye `Nunito`; `.btn-primary` tiene `border-radius` ≥ 999px; `.card` tiene `border-radius: 16px`; el fondo de `body` es el crema `--ev-crema`.
- [ ] **Paso 2:** implementar bajo `body.ev`, sin `!important` salvo donde `tokens.css` ya lo usa; los botones conservan `--bp-primario-fondo` para el contraste AA.
- [ ] **Paso 3:** prueba de texto largo: un título de 200 caracteres sin espacios dentro de `.card` hace `scrollWidth <= clientWidth` (regla `overflow-wrap: anywhere`).
- [ ] **Paso 4:** `npm run build` y verificar que el CSS nuevo añade menos de 15 KB gzip al bundle inicial (comparar con el tamaño antes).
- [ ] **Paso 5: commit** `feat(estilo): base visual Explora (tipografia, botones, tarjetas)`.

### Tarea 4: Búsqueda y resultados

**Archivos:**
- Crear: `resources/css/explora-busqueda.css`
- Modificar: `tests/E2E/explora.spec.js`
- Cubre: `resultadoBusqueda.vue`, `imagenes.vue`, `resultadoVideos.vue`, `resultadoMetafactos.vue`, `tipoBusqueda.vue`, `components/filtro/*`

- [ ] **Paso 1: prueba que falla:** en `/resultado-busqueda/ciencia/todos/1` el campo de búsqueda superior y el filtro tienen radio ≥ 12 px, las tarjetas de resultado usan el radio `--ev-radio`, y `axe` no reporta violaciones serias.
- [ ] **Paso 2:** implementar el CSS del lote; el panel de filtros deslizable conserva las reglas móviles de `tokens.css` (líneas 90–97).
- [ ] **Paso 3:** prueba a 320 px sin scroll horizontal con el panel de filtros abierto.
- [ ] **Paso 4: commit** `feat(estilo): Explora en busqueda y resultados`.

### Tarea 5: Visor, usuario y comunidad

**Archivos:**
- Crear: `resources/css/explora-visor.css`, `explora-usuario.css`, `explora-comunidad.css`
- Modificar: `tests/E2E/explora.spec.js`
- Cubre: `contenido.vue`, `contenido_video.vue`, `apuntes.vue`, `historial.vue`, `misFavoritos.vue`, `miPerfil.vue`, `recomendaciones*.vue`, `listaApuntes.vue`, `manuales.vue`, `mentefactos.vue`, `foros/*`, `miComunidad/*`

- [ ] **Paso 1: prueba que falla** por cada grupo (visor, usuario, comunidad): una ruta representativa con fuente Fredoka en títulos, tarjeta con radio 16 px y `axe` sin violaciones serias. Rutas: `/contenido/<id>/documento`, `/mis-favoritos`, `/foros`.
- [ ] **Paso 2:** implementar los tres CSS. El HTML saneado de contenido (`$sanear`) no se toca; solo se estiliza su contenedor `#content` (ancho de lectura máximo 72 ch, `line-height` 1.6).
- [ ] **Paso 3:** prueba de contenido con tabla ancha: el visor desplaza solo la tabla, no la página.
- [ ] **Paso 4: commit** por grupo, p. ej. `feat(estilo): Explora en visor de contenido`.

### Tarea 6: Administración con estilo reducido

**Archivos:**
- Crear: `resources/css/explora-admin.css`
- Modificar: `tests/E2E/explora.spec.js`
- Cubre: rutas `ev-admin` de la Tarea 1

- [ ] **Paso 1: prueba que falla:** en `/admin`, el `body` tiene la clase `ev-admin` (no `ev`), la fuente de títulos es Fredoka, **no** hay píldora flotante (`ul.float-right` con `position` distinto de `fixed`) y las tablas mantienen `font-size` ≥ 14 px.
- [ ] **Paso 2:** implementar el CSS (solo tipografía, botones y colores; sin píldora ni fondo crema).
- [ ] **Paso 3:** correr `tests/E2E/accesibilidad.spec.js` y las pruebas del panel.
- [ ] **Paso 4: commit** `feat(estilo): Explora reducido en administracion`.
  *(Se omite esta tarea si el responsable decide no tocar administración, ver decisión 1.)*

### Tarea 7: Rendimiento, documentación y cierre

**Archivos:**
- Modificar: `DOCUMENTACION_MEJORAMIENTO/REGISTRO_CAMBIOS.md`, `README.md`

- [ ] **Paso 1:** medir con `npm run build` el tamaño de CSS e inicial antes y después; anotar los números.
- [ ] **Paso 2:** medir los fps de la portada en un equipo modesto o con CPU limitada (DevTools, 4× slowdown) y anotar el resultado; si bajan de 24 fps, abrir un hallazgo (no corregirlo aquí).
- [ ] **Paso 3:** registrar la fase en `REGISTRO_CAMBIOS.md` (qué se cambió, qué se aplazó, números medidos) y actualizar el README.
- [ ] **Paso 4:** suite completa: `vendor/bin/phpunit`, `composer lint`, `composer analyse`, `npm run test:js`, `npm run tipos`, `npm run build`, `npm run e2e`. Todo verde.
- [ ] **Paso 5: commit** `docs: cierre de la Fase 10 (estilo Explora)`.

---

## Autorrevisión

- **Cobertura:** el único pendiente documentado («extender Explora») está en las Tareas 1–6; la medición de fps, en la 7.
- **Consistencia:** `claseDeRuta`/`aplicarClase` (Tarea 1) son los nombres usados en `router.js`; los selectores de cabecera se definen solo en la Tarea 2.
- **Riesgo conocido:** el tema heredado fuerza estilos con `!important` y `tokens.css` también; puede hacer falta mayor especificidad (`body.ev body.ev`) en algunos componentes. No se ha probado en navegador, por eso cada tarea empieza con una prueba E2E.
