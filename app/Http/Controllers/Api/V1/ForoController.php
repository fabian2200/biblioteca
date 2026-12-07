<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AgregarEstudiantesForoRequest;
use App\Http\Requests\CrearForoRequest;
use App\Http\Requests\EstadoForoRequest;
use App\Services\ForoService;
use App\Support\Entrada;
use App\Support\Propiedad;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ForoController extends Controller
{
    public function __construct(private ForoService $foros)
    {
    }

    public function listar(Request $request): JsonResponse
    {
        return response()->json($this->foros->listar(SesionActual::actor(), Entrada::texto($request, 'tipo')));
    }

    public function crear(CrearForoRequest $request): JsonResponse
    {
        $this->foros->crear(
            SesionActual::actor(),
            $request->input('ids'),
            (string) $request->input('titulo'),
            (string) $request->input('descripcion'),
            $request->input('ruta'),
            $request->input('id_contenido'),
            $request->input('tipo_contenido')
        );

        return response()->json('¡Se ha creado el foro correctamente!', 201);
    }

    public function ver(string $id): JsonResponse
    {
        return response()->json($this->foros->ver(SesionActual::actor(), (string) Propiedad::oid($id)));
    }

    /** Cuerpo: los campos a cambiar (titulo, descripcion, ruta, id_contenido, tipo_contenido, estudiantes). */
    public function editar(Request $request, string $id): JsonResponse
    {
        $this->foros->editarInfo(SesionActual::actor(), (string) Propiedad::oid($id), $request->json()->all());

        return response()->json(['La información del foro ha sido modificada correctamente', 1]);
    }

    public function cambiarEstado(EstadoForoRequest $request, string $id): JsonResponse
    {
        $nuevo = $this->foros->cambiarEstado(SesionActual::actor(), (string) Propiedad::oid($id), (string) $request->input('estado_actual'));

        return response()->json("Estado cambiado a (<strong> {$nuevo} </strong>) correctamente");
    }

    public function agregarEstudiantes(AgregarEstudiantesForoRequest $request, string $id): JsonResponse
    {
        return response()->json($this->foros->agregarEstudiantes(SesionActual::actor(), (string) Propiedad::oid($id), $request->input('ids')));
    }
}
