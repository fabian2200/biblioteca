# DIAGNÓSTICO FUNCIONAL — BiblioPED (Fase 2)

**Alcance y límite:** auditoría estática. **No se ejecutó la aplicación con datos** (no hay acceso a MongoDB ni a navegador autenticado), por lo que ningún flujo se declara "funciona de extremo a extremo"; se indica "coherente en código" o el defecto hallado.

| Módulo | Estado | Observaciones verificadas |
|---|---|---|
| M01 Búsqueda | Revisado (estático) | Flujo completo en código. Defecto comprobado: error registrado en log por `$regex` no-string (FUN-01). Registra cada búsqueda (`guardarBusqueda`) incluso para consultas anónimas. Paginación manual `limit=10`. |
| M02 Visor contenido | Revisado (estático) | Ver `busquedaContenido`/`busquedaApunte`; mezcla tipos de id. Pendiente ejecución. |
| M03 Autenticación | Revisado | Sesión propia con estados Activo/Inactivo (el estudiante sin campo `estado` se considera activo). Sin recuperación de contraseña ni límite de intentos (FUN-02). El registro de estudiante abre sesión automáticamente (`Session::put` L133). |
| M04 Perfil | Revisado | `cambiarPassword` exige contraseña anterior (en claro). `sessionData` no exige sesión. |
| M05 Historial | Revisado (parcial) | Eliminación por GET. |
| M06 Favoritos | Revisado | Valida `Session::has('id')`, pero el `if` no tiene `else`: sin sesión el método no devuelve respuesta (FUN-03). |
| M07 Apuntes/PDF | Revisado (parcial) | PDF a `public/pdfgenerados/` (carpeta inexistente); nombre por usuario → el PDF de un usuario se sobrescribe y es descargable por otros (FUN-04). |
| M08 Recomendaciones | Revisado (parcial) | `estudiantesCompartir` con N+1. |
| M09 Notificaciones | Revisado (parcial) | Solo `notificaciones` y `cambiarestadoNotificacion` verifican sesión. |
| M10 Foros | Revisado (parcial) | Cambio de estado/edición sin comprobar que el usuario sea el docente creador. |
| M11 Comunidad | Revisado (parcial) | Eliminar publicación/comentario sin comprobar autoría (FUN-05). |
| M12 Mentefactos | Revisado (parcial) | Incongruencia de nombre de ruta: front `listar-mentafactos` vs back `listar-mentefactos` (FUN-06, **pendiente de validar** si el servicio usa uno u otro). |
| M13 Gestión de contenido | Revisado (parcial) | Alta/edición/baja afecta 4 colecciones sin transacción. Sanea HTML con lista blanca mínima (`p,b,a[href],i`) → puede borrar formato (tablas, listas, imágenes) al guardar; **pendiente de validar con contenido real**. |
| M14–M15 Docentes/Estudiantes | Revisado | Sin validación de campos; contraseña en claro; sin comprobación de rol (FUN-07). |
| M16 Dashboard | Revisado (parcial) | Cálculos con `count` y agregaciones sobre `busquedas_globales`; no verificado el rendimiento con datos. |
| M17 Info institucional | Revisado | Logo/portada guardados siempre como `.png` sin validar tipo. |
| M18 Diccionario | Revisado (parcial) | Método `insertarImagenes` vacío; funciones auxiliares de carga por GET. |
| M19 Migración/carga | Revisado | Herramientas puntuales de migración MySQL→Mongo expuestas como rutas públicas; dependen de tablas MySQL inexistentes en las migraciones (obsoletas probables). |
| M20 IA | Revisado (parcial) | Depende de Ollama local en el equipo del usuario; si no existe devuelve error genérico. |
| M21 Manuales | Revisado | Un solo PDF (administrador); no hay manual de estudiante/docente. |
| M22 Módulo 3D | **Pendiente de información** | 223 MB de código de terceros/propio sin documentar. |
| M23 Acceso denegado | Revisado | La restricción de `/admin` es solo de interfaz (el backend no la aplica) → ver SEG-01. |
| M24 Laravel base | Revisado | Sin uso: `/api/user` (Sanctum), `/api/verificar-conexion` (URL de ejemplo `ejemplo.com`). |

## Hallazgos funcionales
- **FUN-01** (DC, ALTA) Error 500 en búsqueda con parámetros no-string (log 2026-11-18 12:14).
- **FUN-02** (RP, MEDIA) No existe recuperación de contraseña ni bloqueo por intentos.
- **FUN-03** (DC, BAJA) `FavoritosController::EliminarFavorito`: el `if (Session::has('id'))` no tiene `else`; sin sesión devuelve respuesta vacía en lugar de 401.
- **FUN-04** (DC, MEDIA) PDF de apuntes: carpeta de destino inexistente y nombre colisionante.
- **FUN-05** (DC, ALTA) Eliminar/editar publicaciones, comentarios y respuestas no valida autoría.
- **FUN-06** (PV, BAJA) Nombre de endpoint de mentefactos inconsistente.
- **FUN-07** (DC, ALTA) Funciones de administración sin verificación de rol (ver SEG-01).
- **FUN-08** (OM, BAJA) Duplicidad `/admin` y `/dashboard`; corrección de texto backend vs externo; manuales incompletos.

## Información/acceso necesarios para completar la auditoría funcional
Copia de MongoDB (o datos de prueba), usuarios de prueba por rol, confirmación del mecanismo de administrador, y servidor de corrección/IA de pruebas.
