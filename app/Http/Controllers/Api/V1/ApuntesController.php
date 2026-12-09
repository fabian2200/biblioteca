<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ErrorDeNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExportarApunteRequest;
use App\Http\Requests\GuardarApunteRequest;
use App\Services\ApuntesService;
use App\Support\Entrada;
use App\Support\Propiedad;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ApuntesController extends Controller
{
    public function __construct(private ApuntesService $apuntes) {}

    public function listar(): JsonResponse
    {
        return response()->json($this->apuntes->listar(SesionActual::id()));
    }

    /** El apunte propio de un contenido (`{"data": null}` si no hay). */
    public function deContenido(string $tipo, string $id): JsonResponse
    {
        if (! in_array($tipo, ['N', 'T'], true)) {
            Entrada::rechazar('tipo', 'El tipo de contenido debe ser N o T.');
        }
        if (! preg_match('/^[0-9]{1,12}$/', $id)) {
            Entrada::rechazar('id', 'El identificador del contenido debe ser un número.');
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
        $this->apuntes->eliminar(SesionActual::id(), Propiedad::oid($id)->__toString());

        return response()->noContent();
    }

    /** 200 con el nombre del archivo (en línea) o 202 con la tarea (en segundo plano). */
    public function exportarPdf(ExportarApunteRequest $request): JsonResponse
    {
        $id = Propiedad::oid($request->input('id'))->__toString();
        $t = $this->apuntes->exportarPdf(SesionActual::id(), $id, (string) $request->input('titulo', ''));

        return match ($t['estado']) {
            'completada' => response()->json($t['resultado']['archivo']),
            'fallida' => throw new ErrorDeNegocio(500, 'No se pudo generar el PDF.'),
            default => response()->json(['id' => $t['id'], 'estado' => $t['estado']], 202),
        };
    }

    public function descargarPdf(string $archivo): BinaryFileResponse
    {
        return response()->file($this->apuntes->rutaPdf(SesionActual::id(), $archivo), ['Content-Type' => 'application/pdf']);
    }
}
