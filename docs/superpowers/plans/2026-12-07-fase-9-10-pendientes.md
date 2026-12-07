# Fases 9/10 — pendientes heredados (borrador)

Candidatos, en orden de riesgo; confirmar alcance antes de planificar en detalle.

1. **Rutas de mantenimiento** (`routes/web.php`, `DatosController`, `DiccionarioController`, `PalabrasBDController`, `ImagenController`): decidir si se retiran o se pasan a comandos artisan. Hay un `Undefined variable $collection` real en `DatosController` (baseline de PHPStan).
2. **Credencial de Atlas en el historial de Git**: rotarla en Atlas (acción del propietario) y, solo si se decide, reescribir historial (destructivo: requiere aprobación expresa).
3. **Búsqueda**: índice de tokens para la búsqueda por palabras (hoy recorre en PHP); `app-email.css` (0,9 MB) cargado en todas las páginas.
4. **Frontend**: pasar componentes de Options API a Composition API de forma gradual; estilos `scoped`.
5. **Calidad**: subir PHPStan a nivel 6 y vaciar la baseline; CI que ejecute `composer lint`, `composer analyse`, phpunit, `test:js` y E2E.
6. **Operación**: programar el respaldo semanal con copia externa; ejecutar `contenido:sanear --aplicar` en la base real tras un respaldo.
