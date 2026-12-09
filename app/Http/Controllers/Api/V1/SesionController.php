<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegistroEstudianteRequest;
use App\Services\DosFactoresService;
use App\Services\SesionService;
use App\Support\SesionActual;
use App\Support\TiempoReal;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Session;

class SesionController extends Controller
{
    public function __construct(private SesionService $sesion, private DosFactoresService $dosFactores) {}

    public function iniciar(LoginRequest $request): JsonResponse
    {
        $usuario = $this->sesion->autenticar((string) $request->input('correo'), (string) $request->input('password'));
        $this->dosFactores->exigirEnLogin($usuario, $request->input('codigo') === null ? null : (string) $request->input('codigo'));
        SesionActual::abrir($usuario);

        return response()->json(['Bienvenido '.$usuario->nombre, 1, $usuario->tipo_registro]);
    }

    public function registrar(RegistroEstudianteRequest $request): JsonResponse
    {
        $usuario = $this->sesion->registrar($request->validated());
        SesionActual::abrir($usuario);

        return response()->json(['Usuario registrado correctamente.', 1, 'estudiante'], 201);
    }

    public function ver(): JsonResponse
    {
        $datos = SesionActual::datos();
        // Con el asistente del servidor encendido y sesión abierta, la interfaz muestra su botón.
        if (config('ia.asistente') && Session::get('logueado') === 'ok') {
            $datos['asistente'] = true;
        }
        if (TiempoReal::sse() && Session::get('logueado') === 'ok') {
            $datos['tiempo_real'] = true;
        }

        return response()->json($datos);
    }

    public function cerrar(): JsonResponse
    {
        SesionActual::cerrar();

        return response()->json(null, 204);
    }
}
