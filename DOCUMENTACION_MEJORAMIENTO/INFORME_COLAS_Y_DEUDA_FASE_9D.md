# Informe Fase 9D — Tareas en segundo plano y deuda de 9A–9C

## Resultado
- **Cola de tareas (N6):** colección `tareas` en MongoDB con reclamo atómico (dos procesadores no ejecutan la misma tarea), reintentos, recuperación de tareas abandonadas y purga. Apagada por defecto: la app se comporta como al cierre de la 9C-2.
- **PDF de apuntes:** ya no es público ni adivinable (`apunte_<usuario>_<uuid>.pdf` en `storage/app/apuntes-pdf`); solo lo descarga su dueño; con la cola encendida la petición responde en 0,7 ms (mediana) en vez de 31 ms y el PDF se genera aparte.
- **Vectorización:** guardar contenido deja una sola tarea pendiente; un proveedor de IA caído no afecta al guardado.
- **Deuda:** comentarios y respuestas de otras personas avisan en la comunidad; `e2e:sembrar` + job `e2e` en el CI; 291 textos migrados a i18n (796 → 507).

## Verificación
phpunit 458 OK · `npm run test:js` 37 OK · `npm run tipos` OK · Pint y Larastan OK · Playwright 38/38.

## Decisiones
Cola propia (no hay SQL para la de Laravel); `comunidad` sigue siendo el total de publicaciones y `actividad` cuenta lo ajeno para no avisar de lo que uno mismo hace; carpeta `apuntes-pdf` en lugar de `pdf` (bloqueo de Windows); la E2E del PDF va por API HTTP porque la UI usa `html2pdf` en el navegador.

## Abierto
Job `e2e` sin ejecutar en GitHub; PDF viejos en `public/pdfgenerados`; iconos PWA de baja resolución; 507 textos por migrar; el Scheduler debe estar activo con la cola encendida.
