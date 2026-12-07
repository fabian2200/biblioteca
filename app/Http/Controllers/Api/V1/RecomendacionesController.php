<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\RecomendacionesService;
use App\Support\Entrada;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecomendacionesController extends Controller
{
    public function __construct(private RecomendacionesService $recomendaciones)
    {
    }

    /** Las que envió el docente (o administrador), con sus alumnos. */
    public function enviadas(Request $request): JsonResponse
    {
        return response()->json($this->recomendaciones->enviadas(SesionActual::id(), Entrada::texto($request, 'texto')));
    }

    /** Las dirigidas al usuario autenticado. */
    public function recibidas(Request $request): JsonResponse
    {
        return response()->json($this->recomendaciones->recibidas(SesionActual::id(), Entrada::texto($request, 'texto')));
    }
}
