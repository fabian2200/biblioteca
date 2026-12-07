<?php

namespace App\Providers;

use App\Mongo\Conexion;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Conexion::class);
    }

    public function boot(): void
    {
        $this->configurarLimitadores();
    }

    private function configurarLimitadores(): void
    {
        // Inicio de sesión: 5 intentos por minuto por correo (sin distinguir mayúsculas) e IP.
        RateLimiter::for('login', function (Request $request) {
            $correo = $request->input('correo');
            $clave = mb_strtolower(is_string($correo) ? $correo : '').'|'.$request->ip();

            return Limit::perMinute(5)->by($clave)->response(function (Request $request, array $cabeceras) {
                return response()->json(['mensaje' => 'Demasiados intentos. Espera un minuto.'], 429, $cabeceras);
            });
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip());
        });
    }
}
