<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CodigoDosFactoresRequest;
use App\Services\DosFactoresService;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;

class DosFactoresController extends Controller
{
    public function __construct(private DosFactoresService $dosFactores) {}

    public function activar(): JsonResponse
    {
        return response()->json($this->dosFactores->activar(SesionActual::actor()));
    }

    public function confirmar(CodigoDosFactoresRequest $request): JsonResponse
    {
        $this->dosFactores->confirmar(SesionActual::actor(), (string) $request->validated('codigo'));

        return response()->json(['Verificación en dos pasos activada.', 1]);
    }

    public function desactivar(CodigoDosFactoresRequest $request): JsonResponse
    {
        $this->dosFactores->desactivar(SesionActual::actor(), (string) $request->validated('codigo'));

        return response()->json(['Verificación en dos pasos desactivada.', 1]);
    }
}
