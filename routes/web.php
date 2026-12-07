<?php

use App\Http\Controllers\DatosController;
use App\Http\Controllers\DiccionarioController;
use App\Http\Controllers\ImagenController;
use App\Http\Controllers\PalabrasBDController;
use App\Http\Middleware\OcultarCredenciales;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// routes/web.php
// Rutas de la API
Route::prefix('api')->middleware(OcultarCredenciales::class)->group(function () {
    Route::get('/check-connection', function () {
        return response()->json(checkInternetConnection());
    });

    // Solo administrador (incluye mantenimiento)
    Route::middleware('rol:administrador')->group(function () {
        Route::post('/bajar-peso', [ImagenController::class, 'ConvertirImagen'])->name('convertirImagen');
        Route::post('/copiar', [DatosController::class, 'migrartablasCont'])->name('migrartablasCont');
        Route::post('/crear-tabla-contenido', [DatosController::class, 'crearContenidoBusqueda'])->name('crear_tabla_contenido');
        Route::post('/migrar-videos', [DatosController::class, 'migrarVideos'])->name('migrarVideos');
        Route::post('/migrar-metafactos', [DatosController::class, 'migrarMetafactos'])->name('migrarMetafactos');
        Route::post('/diccionario', [DiccionarioController::class, 'leerDiccionario'])->name('palabras_tilde');
        Route::post('/limpiar-palabras', [DiccionarioController::class, 'limpiar_palabras'])->name('palabraAproximada');
        Route::post('/agregar-tildes', [DiccionarioController::class, 'palabras_tilde'])->name('palabraAproximada');
        Route::post('/insertar-palabras', [DiccionarioController::class, 'insertarPalabras'])->name('insertarPalabras');
        Route::post('/insertar-imagenes', [DiccionarioController::class, 'insertarImagenes'])->name('insertarImagenes');
        Route::post('/insertar-palabras-bd', [PalabrasBDController::class, 'procesarArchivoTxt'])->name('procesarArchivoTxt');
        Route::post('/limpiar-bd', [PalabrasBDController::class, 'limpiarBD'])->name('limpiarBD');
        Route::post('/insertar-palabras-tilde-bd', [PalabrasBDController::class, 'palabras_tilde'])->name('palabras_tilde');
    });
});

Route::get('/{any}', function () {
    $url_juegos = 'http://192.168.68.111/juegos';

    return view('vue', compact('url_juegos'));
})->where('any', '^(?!api/).*'); // /api/* desconocido responde 404, no la página de la SPA

if (! function_exists('checkInternetConnection')) {
    function checkInternetConnection()
    {
        try {
            // Se consulta como mucho una vez por minuto y con tiempo máximo corto: antes cada visita esperaba hasta 30 s.
            return Cache::remember('conexion.internet', 60, function () {
                try {
                    return Http::timeout(2)->connectTimeout(2)->get('https://www.google.com')->successful();
                } catch (Exception $e) {
                    return false;
                }
            });
        } catch (Exception $e) {
            return false;
        }
    }
}
