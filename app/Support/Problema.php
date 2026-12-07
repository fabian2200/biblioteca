<?php

namespace App\Support;

use App\Exceptions\ErrorDeNegocio;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Errores de /api/v1 en formato RFC 9457 (application/problem+json). */
class Problema
{
    private const TITULOS = [
        400 => 'Solicitud incorrecta',
        401 => 'No autenticado',
        403 => 'Prohibido',
        404 => 'No encontrado',
        405 => 'Método no permitido',
        409 => 'Conflicto',
        413 => 'Contenido demasiado grande',
        419 => 'Sesión caducada',
        422 => 'Datos no válidos',
        429 => 'Demasiadas solicitudes',
        500 => 'Error interno',
    ];

    private const DETALLES = [
        401 => 'Inicia sesión para continuar.',
        403 => 'No tienes permiso para esta acción.',
        404 => 'El recurso no existe.',
        405 => 'Este recurso no admite ese método.',
        419 => 'La sesión o el token CSRF caducó; recarga la página.',
        429 => 'Demasiadas solicitudes; espera un momento.',
        500 => 'Ocurrió un error interno.',
    ];

    /** @param array<string, mixed> $extra Extensiones (campo, errores, …) */
    public static function de(int $estado, ?string $detalle = null, array $extra = [], array $cabeceras = []): JsonResponse
    {
        $cuerpo = [
            'type' => 'about:blank',
            'title' => self::TITULOS[$estado] ?? (Response::$statusTexts[$estado] ?? 'Error'),
            'status' => $estado,
            'detail' => $detalle ?: (self::DETALLES[$estado] ?? 'Error.'),
            'instance' => '/'.ltrim((string) request()->path(), '/'),
        ] + $extra;

        return new JsonResponse($cuerpo, $estado, $cabeceras + ['Content-Type' => 'application/problem+json']);
    }

    public static function desdeExcepcion(Throwable $e): JsonResponse
    {
        if ($e instanceof HttpResponseException) {
            return self::desdeRespuesta($e->getResponse());
        }

        if ($e instanceof ErrorDeNegocio) {
            return self::de($e->estado, $e->getMessage(), $e->extra);
        }

        if ($e instanceof ValidationException) {
            $errores = $e->errors();
            $campo = array_key_first($errores);

            return self::de(422, $campo !== null ? $errores[$campo][0] : null, $campo !== null ? ['campo' => $campo, 'errores' => $errores] : []);
        }

        return match (true) {
            $e instanceof AuthenticationException => self::de(401),
            $e instanceof AuthorizationException => self::de(403, $e->getMessage() ?: null),
            $e instanceof TokenMismatchException => self::de(419),
            $e instanceof ThrottleRequestsException => self::de(429, null, [], $e->getHeaders()),
            $e instanceof HttpExceptionInterface => self::de($e->getStatusCode(), self::detalleHttp($e), [], $e->getHeaders()),
            default => self::de(500, config('app.debug') ? $e->getMessage() : null),
        };
    }

    /** Convierte la respuesta JSON de error de un ayudante antiguo ({mensaje, campo, errores}). */
    public static function desdeRespuesta(Response $respuesta): JsonResponse
    {
        $estado = $respuesta->getStatusCode();
        $datos = $respuesta instanceof JsonResponse ? $respuesta->getData(true) : [];
        $datos = is_array($datos) ? $datos : [];

        $extra = array_intersect_key($datos, array_flip(['campo', 'errores']));
        $cabeceras = array_intersect_key($respuesta->headers->all(), array_flip(['retry-after', 'x-ratelimit-limit', 'x-ratelimit-remaining']));
        $cabeceras = array_map(fn ($v) => is_array($v) ? ($v[0] ?? '') : $v, $cabeceras);

        return self::de($estado, is_string($datos['mensaje'] ?? null) ? $datos['mensaje'] : null, $extra, $cabeceras);
    }

    private static function detalleHttp(HttpExceptionInterface $e): ?string
    {
        // Los mensajes por defecto de Symfony/Laravel («The route … could not be found») no son para el usuario.
        return in_array($e->getStatusCode(), [404, 405], true) ? null : ($e->getMessage() ?: null);
    }
}
