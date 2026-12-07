<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompartirContenidoRequest;
use App\Services\CompartirService;
use App\Support\Entrada;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompartirController extends Controller
{
    public function __construct(private CompartirService $compartir)
    {
    }

    /** Estudiantes de un grado, grupo y jornada a quienes recomendar contenido o invitar a un foro. */
    public function estudiantes(Request $request): JsonResponse
    {
        $filtros = [];
        foreach (['grado', 'grupo', 'jornada'] as $campo) {
            $filtros[$campo] = Entrada::texto($request, $campo);
            if ($filtros[$campo] === '') {
                Entrada::rechazar($campo, "El campo {$campo} es obligatorio.");
            }
        }

        return response()->json($this->compartir->estudiantes($filtros['grado'], $filtros['grupo'], $filtros['jornada']));
    }

    public function compartir(CompartirContenidoRequest $request): JsonResponse
    {
        $this->compartir->compartir(SesionActual::actor(), $request->input('ids'), (string) $request->input('titulo'), (string) $request->input('ruta'));

        return response()->json('¡Se compartio correctamente el contenido, con los estudiantes seleccionados!', 201);
    }
}
