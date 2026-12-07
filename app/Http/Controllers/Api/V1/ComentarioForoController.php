<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ComentarioForoRequest;
use App\Http\Requests\EditarComentarioForoRequest;
use App\Services\ForoService;
use App\Support\Propiedad;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ComentarioForoController extends Controller
{
    public function __construct(private ForoService $foros)
    {
    }

    public function listar(string $id): JsonResponse
    {
        return response()->json($this->foros->comentarios(SesionActual::actor(), (string) Propiedad::oid($id)));
    }

    public function responder(ComentarioForoRequest $request, string $id): JsonResponse
    {
        $this->foros->responder(SesionActual::actor(), (string) Propiedad::oid($id), (string) $request->input('respuesta'));

        return response()->json('¡Se ha registrado su respuesta correctamente!', 201);
    }

    public function editar(EditarComentarioForoRequest $request, string $id, string $idComentario): JsonResponse
    {
        $this->foros->editarComentario(SesionActual::actor(), (string) Propiedad::oid($id), $idComentario, (string) $request->input('comentarioTexto'));

        return response()->json(['Comentario Modificado correctamente.', 1]);
    }

    public function eliminar(string $id, string $idComentario): JsonResponse
    {
        $this->foros->eliminarComentario(SesionActual::actor(), (string) Propiedad::oid($id), $idComentario);

        return response()->json(['¡Se ha eliminado su comentario correctamente!', 1]);
    }

    public function responderComentario(ComentarioForoRequest $request, string $id): Response
    {
        $this->foros->responderComentario(SesionActual::actor(), (string) Propiedad::oid($id), (string) $request->input('respuesta'));

        return response()->noContent(201);
    }

    public function eliminarRespuesta(string $id): Response
    {
        $this->foros->eliminarRespuesta(SesionActual::actor(), (string) Propiedad::oid($id));

        return response()->noContent();
    }
}
