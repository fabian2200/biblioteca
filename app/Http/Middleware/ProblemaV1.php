<?php

namespace App\Http\Middleware;

use App\Support\Problema;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En /api/v1 convierte las respuestas JSON de error que construyen los ayudantes (Entrada, Propiedad,
 * FormRequest, ExigirRol, limitadores) a application/problem+json. Las excepciones las convierte
 * bootstrap/app.php; este middleware cubre las que Laravel devuelve sin pasar por el manejador
 * (HttpResponseException la resuelve la propia ruta).
 */
class ProblemaV1
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        if ($respuesta instanceof JsonResponse
            && $respuesta->getStatusCode() >= 400
            && ! str_starts_with((string) $respuesta->headers->get('Content-Type'), 'application/problem+json')) {
            return Problema::desdeRespuesta($respuesta);
        }

        return $respuesta;
    }
}
