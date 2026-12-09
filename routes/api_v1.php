<?php

use App\Http\Controllers\Api\V1\ApuntesController;
use App\Http\Controllers\Api\V1\AsistenteController;
use App\Http\Controllers\Api\V1\BusquedaController;
use App\Http\Controllers\Api\V1\ColegioController;
use App\Http\Controllers\Api\V1\ComentarioForoController;
use App\Http\Controllers\Api\V1\ComentarioPublicacionController;
use App\Http\Controllers\Api\V1\CompartirController;
use App\Http\Controllers\Api\V1\ContenidoController;
use App\Http\Controllers\Api\V1\CorrectorController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DiccionarioController;
use App\Http\Controllers\Api\V1\DosFactoresController;
use App\Http\Controllers\Api\V1\FavoritosController;
use App\Http\Controllers\Api\V1\ForoController;
use App\Http\Controllers\Api\V1\HistorialController;
use App\Http\Controllers\Api\V1\NotificacionesController;
use App\Http\Controllers\Api\V1\NovedadesController;
use App\Http\Controllers\Api\V1\PerfilController;
use App\Http\Controllers\Api\V1\PublicacionController;
use App\Http\Controllers\Api\V1\RecomendacionesController;
use App\Http\Controllers\Api\V1\SaludController;
use App\Http\Controllers\Api\V1\SesionController;
use App\Http\Controllers\Api\V1\TareasController;
use App\Http\Controllers\Api\V1\UsuariosController;
use Illuminate\Support\Facades\Route;

/*
| API versionada. Se carga desde bootstrap/app.php con el grupo `web` (sesión + CSRF), prefijo `api/v1`
| y nombres `v1.<módulo>.<acción>`. Cada módulo se añade aquí al migrarse (ver el plan de la Fase 5).
| Toda ruta nueva se documenta en docs/api/openapi.yaml (ContratoApiTest lo exige).
*/

Route::get('/salud', SaludController::class)->name('salud');

// Sesión y perfil
Route::controller(SesionController::class)->group(function () {
    Route::post('/sesion', 'iniciar')->middleware('throttle:login')->name('sesion.iniciar');
    Route::get('/sesion', 'ver')->name('sesion.ver');
    Route::delete('/sesion', 'cerrar')->name('sesion.cerrar');
    Route::post('/registro', 'registrar')->name('registro.crear');
});

Route::middleware('autenticado')->controller(PerfilController::class)->group(function () {
    Route::get('/perfil', 'ver')->name('perfil.ver');
    Route::put('/perfil', 'actualizar')->name('perfil.actualizar');
    Route::put('/perfil/password', 'cambiarPassword')->name('perfil.password');
});

// Verificación en dos pasos (solo con AUTH_2FA=true; docentes y administradores)
Route::middleware('autenticado')->controller(DosFactoresController::class)->prefix('perfil/2fa')->group(function () {
    Route::post('/activar', 'activar')->name('perfil.2fa.activar');
    Route::post('/confirmar', 'confirmar')->name('perfil.2fa.confirmar');
    Route::post('/desactivar', 'desactivar')->name('perfil.2fa.desactivar');
});

// Biblioteca personal: todo es del usuario con sesión (cada consulta se filtra por su id)
Route::middleware('autenticado')->group(function () {
    Route::controller(FavoritosController::class)->group(function () {
        Route::get('/favoritos', 'listar')->name('favoritos.listar');
        Route::post('/favoritos', 'agregar')->name('favoritos.agregar');
        Route::delete('/favoritos', 'quitarVarios')->name('favoritos.quitar_varios');
        Route::get('/favoritos/{idContenido}', 'verificar')->name('favoritos.verificar');
        Route::delete('/favoritos/{idContenido}', 'quitar')->name('favoritos.quitar');
    });

    Route::controller(ApuntesController::class)->group(function () {
        Route::get('/apuntes', 'listar')->name('apuntes.listar');
        Route::get('/apuntes/contenido/{tipo}/{id}', 'deContenido')->name('apuntes.contenido');
        Route::post('/apuntes', 'guardar')->name('apuntes.guardar');
        Route::post('/apuntes/pdf', 'exportarPdf')->name('apuntes.pdf');
        Route::get('/apuntes/pdf/{archivo}', 'descargarPdf')->name('apuntes.pdf.descargar');
        Route::delete('/apuntes/{id}', 'eliminar')->name('apuntes.eliminar');
    });

    Route::get('/tareas/{id}', [TareasController::class, 'mostrar'])->name('tareas.mostrar');

    Route::controller(HistorialController::class)->group(function () {
        Route::get('/historial', 'listar')->name('historial.listar');
        Route::delete('/historial', 'borrarPorPeriodo')->name('historial.borrar_periodo');
        Route::delete('/historial/busquedas', 'borrarSeleccion')->name('historial.borrar_seleccion');
    });

    Route::controller(NotificacionesController::class)->group(function () {
        Route::get('/notificaciones', 'listar')->name('notificaciones.listar');
        Route::post('/notificaciones/{id}/leida', 'marcarLeida')->name('notificaciones.leida');
    });

    Route::get('/recomendaciones/recibidas', [RecomendacionesController::class, 'recibidas'])->name('recomendaciones.recibidas');
    Route::get('/recomendaciones/enviadas', [RecomendacionesController::class, 'enviadas'])
        ->middleware('rol:docente,administrador')->name('recomendaciones.enviadas');
});

// Foros: participan el profesor, los estudiantes inscritos y los administradores (lo decide ForoService)
Route::middleware('autenticado')->group(function () {
    Route::controller(ForoController::class)->group(function () {
        Route::get('/foros', 'listar')->name('foros.listar');
        Route::post('/foros', 'crear')->middleware('rol:docente,administrador')->name('foros.crear');
        Route::get('/foros/{id}', 'ver')->name('foros.ver');
        Route::put('/foros/{id}', 'editar')->middleware('rol:docente,administrador')->name('foros.editar');
        Route::patch('/foros/{id}/estado', 'cambiarEstado')->middleware('rol:docente,administrador')->name('foros.estado');
        Route::post('/foros/{id}/estudiantes', 'agregarEstudiantes')->middleware('rol:docente,administrador')->name('foros.estudiantes');
    });

    Route::controller(ComentarioForoController::class)->group(function () {
        Route::get('/foros/{id}/comentarios', 'listar')->name('foros.comentarios.listar');
        Route::post('/foros/{id}/comentarios', 'responder')->name('foros.comentarios.responder');
        Route::put('/foros/{id}/comentarios/{idComentario}', 'editar')->name('foros.comentarios.editar');
        Route::delete('/foros/{id}/comentarios/{idComentario}', 'eliminar')->name('foros.comentarios.eliminar');
        Route::post('/comentarios/{id}/respuestas', 'responderComentario')->name('comentarios.respuestas.crear');
        Route::delete('/respuestas/{id}', 'eliminarRespuesta')->name('respuestas.eliminar');
    });

    Route::middleware('rol:docente,administrador')->controller(CompartirController::class)->group(function () {
        Route::get('/compartir/estudiantes', 'estudiantes')->name('compartir.estudiantes');
        Route::post('/compartir', 'compartir')->name('compartir.crear');
    });
});

// Comunidad: cualquier usuario con sesión; editar o borrar exige ser el autor (o administrador), lo decide ComunidadService
Route::middleware('autenticado')->group(function () {
    Route::controller(PublicacionController::class)->group(function () {
        Route::get('/publicaciones', 'listar')->name('publicaciones.listar');
        Route::post('/publicaciones', 'crear')->name('publicaciones.crear');
        Route::get('/publicaciones/{id}', 'ver')->name('publicaciones.ver');
        Route::put('/publicaciones/{id}', 'editar')->name('publicaciones.editar');
        Route::delete('/publicaciones/{id}', 'eliminar')->name('publicaciones.eliminar');
        Route::post('/publicaciones/{id}/me-gusta', 'meGusta')->name('publicaciones.me_gusta');
        Route::get('/comunidad/usuarios', 'usuarios')->name('comunidad.usuarios');
        Route::get('/comunidad/total', 'total')->name('comunidad.total');
    });

    Route::controller(ComentarioPublicacionController::class)->group(function () {
        Route::post('/publicaciones/{id}/comentarios', 'comentar')->name('publicaciones.comentarios.crear');
        Route::put('/publicaciones/{id}/comentarios/{idComentario}', 'editar')->name('publicaciones.comentarios.editar');
        Route::delete('/publicaciones/{id}/comentarios/{idComentario}', 'eliminar')->name('publicaciones.comentarios.eliminar');
        Route::post('/publicaciones/{id}/comentarios/{idComentario}/me-gusta', 'meGusta')->name('publicaciones.comentarios.me_gusta');
        Route::post('/publicaciones/{id}/comentarios/{idComentario}/respuestas', 'responder')->name('publicaciones.comentarios.responder');
        Route::put('/comunidad/respuestas/{id}', 'editarRespuesta')->name('comunidad.respuestas.editar');
        Route::delete('/comunidad/respuestas/{id}', 'eliminarRespuesta')->name('comunidad.respuestas.eliminar');
    });
});

// Tiempo real (N5): resumen de novedades con ETag y canal SSE opcional (apagado: 404)
Route::middleware('autenticado')->controller(NovedadesController::class)->group(function () {
    Route::get('/novedades', 'resumen')->name('novedades');
    Route::get('/eventos', 'eventos')->name('eventos');
});

// Catálogo: consulta pública (sin sesión)
Route::controller(BusquedaController::class)->group(function () {
    Route::get('/busqueda', 'buscar')->name('busqueda.buscar');
    Route::get('/busqueda/total', 'total')->name('busqueda.total');
    Route::get('/busqueda/imagen/{id}', 'imagen')->name('busqueda.imagen');
    Route::get('/mentefactos', 'mentefactos')->name('mentefactos.listar');
    Route::get('/contenido/{tipo}/{id}', 'documento')->name('contenido.ver');
});

// Asistente de IA sobre un contenido (con sesión; apagado con ASISTENTE_SERVIDOR=false: responde 404)
Route::post('/asistente', AsistenteController::class)->middleware(['autenticado', 'throttle:asistente'])->name('asistente');

// Corrector ortográfico integrado (apagado con CORRECTOR_INTERNO=false: responde 404)
Route::post('/corregir', CorrectorController::class)->middleware('throttle:60,1')->name('corregir');

// Diccionario: cualquier usuario con sesión
Route::get('/diccionario/palabra', [DiccionarioController::class, 'palabra'])->middleware('autenticado')->name('diccionario.palabra');

// Contenido registrado: docentes y administradores; editar o borrar exige ser su autor (o administrador), lo decide ContenidoService
Route::middleware(['autenticado', 'rol:docente,administrador'])->controller(ContenidoController::class)->group(function () {
    Route::get('/contenido', 'listar')->name('contenido.listar');
    Route::post('/contenido', 'crear')->name('contenido.crear');
    Route::put('/contenido/{id}', 'editar')->name('contenido.editar');
    Route::delete('/contenido/{id}', 'eliminar')->name('contenido.eliminar');
});

// Información del colegio: lectura pública, edición solo del administrador
Route::get('/colegio', [ColegioController::class, 'ver'])->name('colegio.ver');

// Estadísticas de uso (N12): docentes y administradores; solo cifras agregadas, sin datos de personas
Route::get('/estadisticas/uso', [DashboardController::class, 'uso'])
    ->middleware(['autenticado', 'rol:docente,administrador', 'throttle:60,1'])->name('estadisticas.uso');

// Administración: solo administrador
Route::middleware(['autenticado', 'rol:administrador'])->group(function () {
    Route::put('/colegio', [ColegioController::class, 'editar'])->name('colegio.editar');

    Route::controller(UsuariosController::class)->group(function () {
        Route::get('/docentes', 'docentes')->name('docentes.listar');
        Route::post('/docentes', 'crearDocente')->name('docentes.crear');
        Route::put('/docentes/{id}', 'editarDocente')->name('docentes.editar');
        Route::get('/estudiantes', 'estudiantes')->name('estudiantes.listar');
        Route::post('/estudiantes', 'crearEstudiante')->name('estudiantes.crear');
        Route::put('/estudiantes/{id}', 'editarEstudiante')->name('estudiantes.editar');
    });

    Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard.ver');
    Route::get('/estadisticas', [DashboardController::class, 'estadisticas'])->name('estadisticas.ver');
});
