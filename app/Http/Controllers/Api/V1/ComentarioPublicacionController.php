<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ComentarioPostRequest;
use App\Services\ComunidadService;
use App\Support\Propiedad;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;

class ComentarioPublicacionController extends Controller
{
    public function __construct(private ComunidadService $comunidad)
    {
    }

    public function comentar(ComentarioPostRequest $request, string $id): JsonResponse
    {
        $this->comunidad->comentar(SesionActual::actor(), (string) Propiedad::oid($id), (string) $request->input('comentarioTexto'));

        return response()->json(['¡Se ha registrado su comentario correctamente!', 1], 201);
    }

    public function editar(ComentarioPostRequest $request, string $id, string $idComentario): JsonResponse
    {
        $this->comunidad->editarComentario(SesionActual::actor(), (string) Propiedad::oid($id), $idComentario, (string) $request->input('comentarioTexto'));

        return response()->json(['Comentario Modificado correctamente.', 1]);
    }

    public function eliminar(string $id, string $idComentario): JsonResponse
    {
        $this->comunidad->eliminarComentario(SesionActual::actor(), (string) Propiedad::oid($id), $idComentario);

        return response()->json(['¡Se ha eliminado su comentario correctamente!', 1]);
    }

    public function meGusta(string $id, string $idComentario): JsonResponse
    {
        $this->comunidad->meGustaComentario(SesionActual::actor(), (string) Propiedad::oid($id), $idComentario);

        return response()->json(['', 1]);
    }

    public function responder(ComentarioPostRequest $request, string $id, string $idComentario): JsonResponse
    {
        $this->comunidad->responder(SesionActual::actor(), (string) Propiedad::oid($id), $idComentario, (string) $request->input('comentarioTexto'));

        return response()->json(['¡Se ha registrado su respuesta correctamente!', 1], 201);
    }

    public function editarRespuesta(ComentarioPostRequest $request, string $id): JsonResponse
    {
        $this->comunidad->editarRespuesta(SesionActual::actor(), (string) Propiedad::oid($id), (string) $request->input('comentarioTexto'));

        return response()->json(['¡Se ha modificado su respuesta correctamente!', 1]);
    }

    public function eliminarRespuesta(string $id): JsonResponse
    {
        $this->comunidad->eliminarRespuesta(SesionActual::actor(), (string) Propiedad::oid($id));

        return response()->json(['¡Se ha eliminado su comentario correctamente!', 1]);
    }
}
