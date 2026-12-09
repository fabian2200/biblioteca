# Informe Fase 9C-2 — Tiempo real, PWA y accesibilidad

## Resultado
- **N5:** la campana pasó de 6 consultas/min fijas a un sondeo adaptativo (≈1/min en reposo) con ETag/304; SSE opcional (`TIEMPO_REAL_SSE`) con tope de 50 conexiones, verificado con curl contra `php -S`.
- **N7:** service worker propio (4,6 KB) que solo guarda contenido público; la API personal nunca se cachea y se vacía al cerrar sesión. Verificado en navegador real: un contenido ya visitado se lee sin conexión.
- **N13:** axe-core WCAG 2.x A/AA: de 4–5 violaciones críticas/serias por pantalla a 0 en las 6 pantallas medidas; 375 px sin desplazamiento lateral; modo oscuro opcional.

## Verificación
phpunit 437 OK · `npm run test:js` OK (incluye `modo` y `pwa`) · `npm run tipos` OK · Pint y Larastan (baseline) OK · Playwright: ver cierre del commit.

## Decisiones
- Navegación sin red = carcasa anónima en caché (sin HTML con datos de sesión) + `offline.html`.
- Imágenes con red-primero para no servir imágenes viejas.
- Colores de marca intactos (`--bp-marca-*`); solo se oscurece lo necesario para AA.
- E2E fuerza el build (`E2E_SIN_VITE_HOT`) porque un `npm run dev` abierto desviaba las pruebas al servidor de desarrollo.

## Abierto
Comentarios de publicación única sin tiempo real; SSE solo con PHP-FPM/Apache; iconos PWA de baja resolución; ~796 textos sin traducir; HTTPS necesario para PWA fuera de localhost.
