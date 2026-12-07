<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarContenidoRequest;
use App\Services\ContenidoService;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;

/** Contenido que registran docentes y administradores. */
class ContenidoController extends Controller
{
    public function __construct(private ContenidoService $contenido)
    {
    }

    public function listar(): JsonResponse
    {
        return response()->json($this->contenido->registrados(SesionActual::actor()));
    }

    public function crear(GuardarContenidoRequest $request): JsonResponse
    {
        $this->contenido->crear(SesionActual::actor(), $request->validated(), $request->file('multimedia'));

        return response()->json(['mensaje' => 'Contenido subido y registrado correctamente', 'estado' => 1], 201);
    }

    /** Desde formularios multipart se envía POST con `_method=PUT`. */
    public function editar(GuardarContenidoRequest $request, string $id): JsonResponse
    {
        $this->contenido->editar(SesionActual::actor(), $id, $request->validated(), $request->file('multimedia'));

        return response()->json(['mensaje' => 'Contenido modificado correctamente', 'estado' => 1]);
    }

    public function eliminar(string $id): JsonResponse
    {
        $this->contenido->eliminar(SesionActual::actor(), $id);

        return response()->json(['mensaje' => 'Contenido eliminado correctamente', 'estado' => 1]);
    }
}
