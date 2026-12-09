<?php

namespace App\Providers;

use App\Mongo\Conexion;
use App\Services\ApuntesService;
use App\Services\TareasService;
use App\Services\VectorizacionService;
use App\Support\Ia\OllamaProveedor;
use App\Support\Ia\ProveedorIa;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Conexion::class);
        $this->app->singleton(TareasService::class);
        $this->callAfterResolving(TareasService::class, function (TareasService $t) {
            $t->registrar('generar_pdf', fn (array $d) => ['archivo' => app(ApuntesService::class)->generarPdf((string) $d['id_usuario'], (string) $d['id'], (string) $d['titulo'])]);
            $t->registrar('vectorizar', fn (array $d) => app(VectorizacionService::class)->vectorizar());
        });
        $this->app->bind(ProveedorIa::class, fn () => new OllamaProveedor(
            (string) config('ia.url'),
            (string) config('ia.modelo_chat'),
            (string) config('ia.modelo_embeddings'),
            (int) config('ia.timeout'),
        ));
    }

    public function boot(): void
    {
        $this->configurarLimitadores();

        // Pruebas E2E: usar siempre el build (lo que reciben los usuarios) aunque haya un `npm run dev` abierto con public/hot.
        if (config('app.e2e_sin_vite_hot')) {
            Vite::useHotFile(storage_path('framework/sin-vite-hot'));
        }
    }

    private function configurarLimitadores(): void
    {
        // Inicio de sesión: 5 intentos por minuto por correo (sin distinguir mayúsculas) e IP.
        RateLimiter::for('login', function (Request $request) {
            $correo = $request->input('correo');
            $clave = mb_strtolower(is_string($correo) ? $correo : '').'|'.$request->ip();

            return Limit::perMinute(max(1, (int) config('seguridad.login_por_minuto')))->by($clave)->response(function (Request $request, array $cabeceras) {
                return response()->json(['mensaje' => 'Demasiados intentos. Espera un minuto.'], 429, $cabeceras);
            });
        });

        // Asistente de IA: 20 preguntas por minuto por usuario (cada una ocupa el modelo varios segundos).
        RateLimiter::for('asistente', function (Request $request) {
            return Limit::perMinute(20)->by((string) ($request->session()->get('id') ?: $request->ip()));
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip());
        });
    }
}
