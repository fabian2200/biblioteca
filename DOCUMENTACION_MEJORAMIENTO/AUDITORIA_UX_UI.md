# AUDITORÍA UX/UI Y FRONTEND — BiblioPED (Fase 5)

**Limitación importante:** revisión estática de Blade/Vue. **No se abrió la aplicación en navegador**, por lo que no se evalúan consistencia visual real, responsive ni contraste medido. Lo no verificado se marca PV.

| ID | Hallazgo | Evidencia | Tipo | Prioridad |
|---|---|---|---|---|
| UX-01 | `<meta viewport … user-scalable=0>` impide el zoom (accesibilidad) | `vue.blade.php:7` | DC | MEDIA |
| UX-02 | `<html lang="en">` en un sitio en español (lectores de pantalla) | `vue.blade.php:2` | DC | BAJA |
| UX-03 | Título y metadescripción genéricos de la plantilla ("Stack admin… PIXINVENT") | `vue.blade.php` | DC | BAJA |
| UX-04 | Layout monolítico de 1.535 líneas con modales y JS inline fuera de Vue (jQuery + Vue mezclados) → difícil de mantener/consistente | `vue.blade.php` | DC | MEDIA |
| UX-05 | Accesibilidad: 161 atributos `alt` para ≈60 `<img>` directos (cobertura aparente buena, no verificada por componente); formularios y etiquetas no verificados | grep | PV | BAJA |
| UX-06 | Contenido HTML mostrado con `v-html` (12 usos) → posible renderizado inconsistente o inseguro (ver SEG-10) | componentes | RP | ALTA (por seguridad) |
| UX-07 | Mensajes de respuesta del servidor con HTML incrustado (`<strong>`) y formato posicional `[mensaje, estado]` → feedback inconsistente | `UsuarioController` | DC | BAJA |
| UX-08 | Errores de typos en mensajes: "corectamente", "ficada correctamente" | `AdminController.php:73,124,1170` | DC | BAJA |
| UX-09 | Documentación al usuario: solo manual de administrador; falta de estudiante/docente | `public/manual` | DC | BAJA |
| UX-10 | Responsive en tablet/móvil, contraste, navegación por teclado, estados de carga | — | PV | — |

Aspectos aparentemente positivos (por confirmar): uso de skeletons de carga (`components/skeleton/*`), SweetAlert para confirmaciones, `vue-loading-overlay`.

**Recomendación:** no rediseñar; corregir UX-01/02/03/08 (bajo riesgo) y validar el resto en una sesión con navegador.
