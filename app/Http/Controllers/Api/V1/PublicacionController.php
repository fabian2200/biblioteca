<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicacionRequest;
use App\Services\ComunidadService;
use App\Support\Entrada;
use App\Support\Propiedad;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicacionController extends Controller
{
    public function __construct(private ComunidadService $comunidad)
    {
    }

    public function listar(Request $request): JsonResponse
    {
        return response()->json($this->comunidad->listar(SesionActual::actor(), Entrada::pagina($request)));
    }

    public function ver(string $id): JsonResponse
    {
        return response()->json($this->comunidad->ver(SesionActual::actor(), (string) Propiedad::oid($id)));
    }

    public function crear(PublicacionRequest $request): JsonResponse
    {
        $this->comunidad->crear(SesionActual::actor(), (string) $request->input('detalle'), $request->file('imagen'));

        return response()->json(['¡Su publicación fue publicada correctamente!', 1], 201);
    }

    /** multipart/form-data: el navegador envía POST con `_method=PUT` (PHP no lee cuerpos multipart en PUT). */
    public function editar(PublicacionRequest $request, string $id): JsonResponse
    {
        $this->comunidad->editar(SesionActual::actor(), (string) Propiedad::oid($id), (string) $request->input('detalle'), $request->file('imagen'));

        return response()->json(['¡Su publicación fue editada correctamente!', 1]);
    }

    public function eliminar(string $id): JsonResponse
    {
        $this->comunidad->eliminar(SesionActual::actor(), (string) Propiedad::oid($id));

        return response()->json(['¡Se ha eliminado su publicación correctamente!', 1]);
    }

    public function meGusta(string $id): JsonResponse
    {
        $this->comunidad->meGusta(SesionActual::actor(), (string) Propiedad::oid($id));

        return response()->json(['', 1]);
    }

    public function usuarios(): JsonResponse
    {
        return response()->json($this->comunidad->masActivos());
    }

    public function total(): JsonResponse
    {
        return response()->json($this->comunidad->total());
    }
}
