<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ErrorDeNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\CorregirRequest;
use App\Support\Corrector\Corrector;
use App\Support\Corrector\IndiceCorrector;
use Illuminate\Http\JsonResponse;

/** Corrección ortográfica de consultas (pública como la búsqueda; con CORRECTOR_INTERNO=false no existe). */
class CorrectorController extends Controller
{
    public function __invoke(CorregirRequest $request, IndiceCorrector $indice, Corrector $corrector): JsonResponse
    {
        if (! config('busqueda.corrector')) {
            throw new ErrorDeNegocio(404, 'El corrector integrado está desactivado.');
        }
        if (! $indice->existe()) {
            throw new ErrorDeNegocio(503, 'El índice del corrector no está construido (php artisan corrector:construir).');
        }

        return response()->json($corrector->corregir((string) $request->input('texto')));
    }
}
