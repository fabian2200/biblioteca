<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\NotificacionesService;
use App\Support\Propiedad;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;

class NotificacionesController extends Controller
{
    public function __construct(private NotificacionesService $notificaciones)
    {
    }

    public function listar(): JsonResponse
    {
        return response()->json($this->notificaciones->recientes(SesionActual::id()));
    }

    public function marcarLeida(string $id): JsonResponse
    {
        $this->notificaciones->marcarLeida(SesionActual::id(), (string) Propiedad::oid($id));

        return response()->json(1);
    }
}
