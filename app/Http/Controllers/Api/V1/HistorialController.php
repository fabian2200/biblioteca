<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\HistorialService;
use App\Support\Entrada;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HistorialController extends Controller
{
    public function __construct(private HistorialService $historial)
    {
    }

    public function listar(Request $request): JsonResponse
    {
        return response()->json($this->historial->listar(SesionActual::id(), Entrada::texto($request, 'texto')));
    }

    /** `tipo`: 1 = hoy, 2 = últimos 7 días, 3 = todo. Devuelve cuántas búsquedas se borraron. */
    public function borrarPorPeriodo(Request $request): JsonResponse
    {
        $tipo = Entrada::texto($request, 'tipo');
        if (! in_array($tipo, ['1', '2', '3'], true)) {
            Entrada::rechazar('tipo', 'El campo tipo debe ser 1 (hoy), 2 (últimos 7 días) o 3 (todo).');
        }

        return response()->json($this->historial->borrarPorPeriodo(SesionActual::id(), $tipo));
    }

    public function borrarSeleccion(Request $request): JsonResponse
    {
        $ids = $request->input('ids_eliminar');
        if (! is_array($ids)) {
            Entrada::rechazar('ids_eliminar', 'El campo ids_eliminar debe ser una lista de identificadores.');
        }

        return response()->json($this->historial->borrarSeleccion(SesionActual::id(), $ids));
    }
}
