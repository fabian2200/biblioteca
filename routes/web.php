<?php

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
