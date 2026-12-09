<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\TareasService;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;

class TareasController extends Controller
{
    public function __construct(private TareasService $tareas) {}

    /** Estado de una tarea propia en segundo plano (404 si no existe o es de otro usuario). */
    public function mostrar(string $id): JsonResponse
    {
        return response()->json($this->tareas->estado($id, SesionActual::id()));
    }
}
