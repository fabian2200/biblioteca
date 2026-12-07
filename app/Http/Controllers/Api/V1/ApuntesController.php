<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExportarApunteRequest;
use App\Http\Requests\GuardarApunteRequest;
use App\Services\ApuntesService;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ApuntesController extends Controller
{
    public function __construct(private ApuntesService $apuntes)
    {
    }

    public function listar(): JsonResponse
    {
        return response()->json($this->apuntes->listar(SesionActual::id()));
    }

    /** El apunte propio de un contenido (`{"data": null}` si no hay). */
    public function deContenido(string $tipo, string $id): JsonResponse
    {
        if (! in_array($tipo, ['N', 'T'], true)) {
            \App\Support\Entrada::rechazar('tipo', 'El tipo de contenido debe ser N o T.');
        }
        if (! preg_match('/^[0-9]{1,12}$/', $id)) {
            \App\Support\Entrada::rechazar('id', 'El identificador del contenido debe ser un número.');
        }

        return response()->json($this->apuntes->delContenido(SesionActual::id(), (int) $id, $tipo) ?? ['data' => null]);
    }

    public function guardar(GuardarApunteRequest $request): JsonResponse
    {
        $this->apuntes->guardar(
            SesionActual::id(),
            (int) $request->input('id_contenido'),
            (string) $request->input('tipo_contenido'),
            (string) $request->input('titulo'),
            (string) $request->input('data'),
            (string) $request->input('ruta')
        );

        return response()->json(['mensaje' => '¡Tus apuntes se han guardado correctamente!', 'estado' => 1]);
    }

    public function eliminar(string $id): Response
    {
        $this->apuntes->eliminar(SesionActual::id(), \App\Support\Propiedad::oid($id)->__toString());

        return response()->noContent();
    }

    public function exportarPdf(ExportarApunteRequest $request): JsonResponse
    {
        $id = \App\Support\Propiedad::oid($request->input('id'))->__toString();

        return response()->json($this->apuntes->exportarPdf(SesionActual::id(), $id, (string) $request->input('titulo', '')));
    }
}
