<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\EditarColegioRequest;
use App\Services\AdministracionService;
use Illuminate\Http\JsonResponse;

class ColegioController extends Controller
{
    public function __construct(private AdministracionService $admin)
    {
    }

    /** Pública: la usan la portada y el encabezado. */
    public function ver(): JsonResponse
    {
        return response()->json($this->admin->colegio());
    }

    /** Desde formularios multipart se envía POST con `_method=PUT`. */
    public function editar(EditarColegioRequest $request): JsonResponse
    {
        $this->admin->editarColegio($request->info(), $request->file('logoImagen'), $request->file('portadaImagen'));

        return response()->json(['¡La información ficada correctamente!', 1]);
    }
}
