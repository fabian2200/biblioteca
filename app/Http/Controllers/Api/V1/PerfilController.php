<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CambiarPasswordRequest;
use App\Http\Requests\EditarPerfilRequest;
use App\Services\PerfilService;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;

class PerfilController extends Controller
{
    public function __construct(private PerfilService $perfil)
    {
    }

    public function ver(): JsonResponse
    {
        return response()->json($this->perfil->ficha(SesionActual::id()));
    }

    public function actualizar(EditarPerfilRequest $request): JsonResponse
    {
        $guardado = $this->perfil->actualizar(SesionActual::id(), $request->validated());
        SesionActual::refrescar($guardado['nombre'], $guardado['correo'], $guardado['imagen']);

        return response()->json(['Usuario editado correctamente.', 1]);
    }

    public function cambiarPassword(CambiarPasswordRequest $request): JsonResponse
    {
        $this->perfil->cambiarPassword(SesionActual::id(), (string) $request->input('password_old'), (string) $request->input('password_new'));

        return response()->json(['¡Contraseña actualizada correctamente!', 1]);
    }
}
