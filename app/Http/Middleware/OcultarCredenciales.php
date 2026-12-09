<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quita la clave "password" de toda respuesta JSON: los documentos de usuarios
 * se devuelven completos en muchos endpoints y nunca deben exponer la contraseña.
 */
class OcultarCredenciales
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        if ($respuesta instanceof JsonResponse) {
            // La función de verificación en dos pasos se retiró, pero usuarios antiguos pueden conservar el campo dos_factores en Mongo: nunca sale en una respuesta.
            $respuesta->setData(self::quitarClave(self::quitarClave($respuesta->getData(false)), 'dos_factores'));
        }

        return $respuesta;
    }

    /**
     * Recorre arreglos y objetos (stdClass) y elimina la clave indicada a cualquier profundidad.
     */
    public static function quitarClave(mixed $dato, string $clave = 'password'): mixed
    {
        if (is_array($dato)) {
            return array_map(fn ($valor) => self::quitarClave($valor, $clave), $dato);
        }

        if ($dato instanceof \stdClass) {
            foreach (get_object_vars($dato) as $nombre => $valor) {
                // «errores» es el mapa campo → mensajes de una validación 422: sus claves son nombres de campo, no datos.
                if ($nombre === 'errores') {
                    continue;
                }

                if ($nombre === $clave) {
                    unset($dato->$nombre);
                } else {
                    $dato->$nombre = self::quitarClave($valor, $clave);
                }
            }
        }

        return $dato;
    }
}
