# AUDITORÍA DE SEGURIDAD — BiblioPED (Fase 4)

Método: revisión estática del código + `composer audit` y `npm audit` (solo lectura). No se ejecutaron pruebas de penetración ni se accedió a datos. Las credenciales halladas **no se reproducen**.
Clasificación: DC = defecto comprobado en código · RP = riesgo potencial · PV = pendiente de validación.

| ID | Hallazgo | Evidencia | Tipo | Prioridad |
|---|---|---|---|---|
| SEG-01 | **Sin control de acceso en el servidor.** Ninguna ruta `/api/*` usa middleware de autenticación/rol; `AdminController` tiene 0 verificaciones de sesión/rol (alta/edición de docentes y estudiantes, borrado de contenido, dashboard). Cualquier cliente anónimo puede invocarlas. | `routes/web.php` (sin `->middleware`); `grep` de `Session::has('logueado')`: solo 3 coincidencias en todo `app/Http` (UsuarioController) | DC | CRÍTICA |
| SEG-02 | **Contraseñas sin hash.** Se guardan y comparan en texto plano: `findOne(['correo'=>…,'password'=>…])`, insert con `'password' => $password`, cambio de contraseña idem. | `UsuarioController.php:39,119,198,227,237`; `AdminController.php:63,115,684,723` | DC | CRÍTICA |
| SEG-03 | **Secreto en código fuente**: URI de MongoDB Atlas con usuario y contraseña en un comentario (versionado en Git). La credencial debe considerarse comprometida. | `ComunidadController.php:37` | DC | CRÍTICA (rotar credencial: requiere autorización) |
| SEG-04 | **Rutas de mantenimiento/migración públicas y por GET**: `/api/limpiar-bd`, `/copiar`, `/migrar-videos`, `/crear-tabla-contenido`, `/insertar-palabras*`, `/bajar-peso`, `/limpiar-palabras`, etc. Cualquiera puede disparar escrituras/borrados masivos. | `routes/web.php` L33-37, L81-91; `PalabrasBDController::limpiarBD` | DC | CRÍTICA |
| SEG-05 | **Autorización por objeto ausente (IDOR)**: `eliminarPost`, `cambiarEstado` (foros), `EliminarFavorito` (parcial), `eliminarContenido`, edición de usuarios, `generateApuntesPDF` operan por id recibido sin verificar propietario ni rol (p. ej. `eliminarPost` no compara con el autor). | `ComunidadController.php:427-445`; `ForosController.php:312`; `ExportarController.php:33` | DC | ALTA |
| SEG-06 | **CSRF desactivado** en 22 rutas POST sensibles (login, registro-docente, cambiar-password, editar-contenido, etc.). Con sesión por cookie y CORS no restringido, permite acciones forzadas. Además, acciones destructivas por **GET** (`eliminar-*`, `cambiar-estado`) eluden CSRF por diseño. | `VerifyCsrfToken.php`; `routes/web.php` | DC | ALTA |
| SEG-07 | **Inyección de expresiones regulares / NoSQL en búsqueda**: el texto del usuario se pasa como `$regex` sin escapar (`preg_quote` ausente); un array en el parámetro produce el error ya registrado en `storage/logs/laravel.log` (`$regex has to be a string`) y un patrón costoso puede causar ReDoS en MongoDB. | `MongoController.php:73,103,221,259,300,455,483` | DC | ALTA |
| SEG-08 | **Subida de archivos sin validación**: se usa `getClientOriginalName()` y `move(public_path(...))` sin comprobar tipo/extensión/tamaño ni renombrar; riesgo de sobrescritura y de subir `.php`/HTML a rutas públicas. | `AdminController.php:145,170,417,446,1154`; `ComunidadController.php:51,399` | DC (falta de validación) / RP (explotabilidad según servidor) | ALTA |
| SEG-09 | **Sin validación del backend**: 0 usos de `validate()`/`Validator`. `ObjectID($id)` con entradas arbitrarias lanza excepción 500; datos no tipados. | `grep` en controladores | DC | ALTA |
| SEG-10 | **XSS potencial**: 12 `v-html` y 31 `innerHTML` en el frontend; HTMLPurifier se usa solo en 2 controladores (config `HTML.Allowed` limitada) — el HTML de comunidad/foros/comentarios puede no estar saneado. | `resources/js/components/*` (foro.vue 4, contenido.vue 3…) | RP | ALTA |
| SEG-11 | **Configuración**: `APP_ENV=local` y `APP_DEBUG=true` en el `.env` actual (entorno de desarrollo; si se despliega así expone trazas). `CorsMiddleware` con `*` existe aunque no está registrado. `session-data` devuelve datos de sesión sin autenticación. | `.env` (solo claves APP_*), `Kernel.php` | RP | MEDIA |
| SEG-12 | **Sesión**: no se regenera con `Session::flush(); Session::start()` correcto (sí se reinicia al iniciar sesión, positivo), pero no hay límite de intentos de login (sin throttle), ni bloqueo, ni recuperación de contraseña. | `UsuarioController.php:32-89` | RP | MEDIA |
| SEG-13 | **Dependencias vulnerables**: `composer audit` reporta advisories en laravel/framework (low), league/commonmark (medium/high), symfony/http-foundation (×5), http-kernel, mime, routing, yaml. `npm audit`: 11 vulnerabilidades (8 altas, 3 moderadas; p. ej. `undici`) en dependencias de compilación. | salida de `composer audit` / `npm audit` | DC | ALTA (actualizar con pruebas; menores dentro de la misma serie) |
| SEG-14 | **Exposición de datos**: `public/pdfgenerados/apunte_usuarioN.pdf` accesible por URL predecible (nombre por id de usuario); el directorio `pdfgenerados` no existe en el repo (posible fallo al guardar). | `ExportarController.php:50-60` | DC / PV | MEDIA |
| SEG-15 | **Servicios internos desde el navegador** (Ollama, corrector) por HTTP sin TLS ni autenticación; la IP del corrector está fija. | `services/ia.js`, `busqueda.js` | RP | BAJA |
| SEG-16 | **Directorios y respaldos**: `public/modulo3d` (223 MB) y `public/app-assets` con código de terceros sin inventario de versiones; no se verificó presencia de archivos sensibles. | du | PV | MEDIA |

## Aspectos correctos
- `.env` está en `.gitignore` y no está versionado.
- Se reinicia la sesión al autenticarse.
- HTMLPurifier presente para parte del contenido.
- Consultas Mongo con arreglos asociativos (no concatenación de strings JSON), salvo los regex citados.

## Limitaciones
No se revisó la configuración real del servidor web ni de MongoDB (autenticación, bind), ni los datos; SEG-03 exige que el propietario verifique si esa credencial sigue activa.
