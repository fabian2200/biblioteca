<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige una sesión iniciada y, si se indican, uno de los perfiles dados.
 * Uso: ->middleware('rol:administrador') o ->middleware('rol:docente,administrador').
 */
class ExigirRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (Session::get('logueado') !== 'ok') {
            return response()->json(['mensaje' => 'No autenticado'], 401);
        }

        if ($roles !== [] && ! in_array(Session::get('tipo_registro'), $roles, true)) {
            return response()->json(['mensaje' => 'Sin permiso'], 403);
        }

        return $next($request);
    }
}
