# AUDITORÍA DE CALIDAD Y MANTENIBILIDAD — BiblioPED (Fase 7)

| ID | Hallazgo | Evidencia | Tipo | Prioridad |
|---|---|---|---|---|
| CAL-01 | **Sin pruebas reales**: solo `ExampleTest` (Feature y Unit); cobertura efectiva 0 % de la lógica de negocio. No se ejecutaron en esta fase. | `tests/` | DC | ALTA |
| CAL-02 | Sin herramientas de calidad estática (Pint, PHPStan/Larastan); `allow-plugins` cita Pest que no está instalado. PHPUnit 11 está disponible. | `composer.json` | DC | MEDIA |
| CAL-03 | **README es el de Laravel**; sin instrucciones de instalación, requisitos (MongoDB, ext-mongodb), variables ni despliegue. `.env.example` no coincide con la configuración real (faltan variables de Mongo y URLs de servicios). | README, `.env.example` | DC | MEDIA |
| CAL-04 | **Logging/monitoreo**: solo `laravel.log` por defecto; los errores de Mongo no se capturan ni se convierten en respuestas controladas (se ve en el log 2026-11-18). | `storage/logs/laravel.log` | DC | MEDIA |
| CAL-05 | Duplicación: el patrón de conexión Mongo se repite en cada controlador; `removeAccents`/`convertirHtmlATexto` repetidos entre Admin, Datos, PalabrasBD, Diccionario. | código | DC | MEDIA |
| CAL-06 | Estilo no uniforme (nombres de método `PascalCase`/`camelCase`/snake mezclados; funciones sin `public`); `.styleci.yml` existe pero no hay Pint. | controladores | DC | BAJA |
| CAL-07 | Árbol de trabajo con cambios sin confirmar y bundles compilados versionados (ruido en diffs). Un solo mantenedor visible en 5 commits. | `git status` | DC | BAJA |
| CAL-08 | Sin CI/CD, sin respaldo documentado de MongoDB ni de `public/videos|metafactos|imagenes_comunidad`. | repo | PV | ALTA |

**Prerrequisitos para pruebas:** una instancia MongoDB de prueba aislada (no producción). No se instalarán herramientas hasta recibir autorización (Punto de control 3).
