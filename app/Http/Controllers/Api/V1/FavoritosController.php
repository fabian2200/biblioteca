<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarFavoritoRequest;
use App\Services\FavoritosService;
use App\Support\Entrada;
use App\Support\SesionActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoritosController extends Controller
{
    public function __construct(private FavoritosService $favoritos)
    {
    }

    public function listar(Request $request): JsonResponse
    {
        return response()->json($this->favoritos->listar(SesionActual::id(), Entrada::texto($request, 'texto')));
    }

    public function agregar(GuardarFavoritoRequest $request): JsonResponse
    {
        $this->favoritos->agregar(SesionActual::id(), (int) $request->input('id'), (string) $request->input('titulo'), (string) $request->input('ruta'));

        return response()->json(['¡Agregado a favoritos correctamente!', 1], 201);
    }

    public function verificar(string $idContenido): JsonResponse
    {
        return response()->json($this->favoritos->esFavorito(SesionActual::id(), self::numero($idContenido)));
    }

    public function quitar(string $idContenido): JsonResponse
    {
        $this->favoritos->quitar(SesionActual::id(), self::numero($idContenido));

        return response()->json('¡Eliminado de mis favoritos correctamente!');
    }

    /** Borra todos los favoritos (`tipo_borrado: "todo"`) o los indicados en `ids_eliminar`. */
    public function quitarVarios(Request $request): JsonResponse
    {
        $idUsuario = SesionActual::id();

        if ($request->input('tipo_borrado') === 'todo') {
            $this->favoritos->quitarTodos($idUsuario);

            return response()->json('¡Todos los registros de favoritos fueron eliminados correctamente!');
        }

        $ids = $request->input('ids_eliminar');
        if (! is_array($ids)) {
            Entrada::rechazar('ids_eliminar', 'Indique tipo_borrado "todo" o una lista ids_eliminar de identificadores.');
        }

        return response()->json('Se eliminaron '.$this->favoritos->quitarSeleccion($idUsuario, $ids).' favoritos.');
    }

    private static function numero(string $valor): int
    {
        if (! preg_match('/^[0-9]{1,12}$/', $valor)) {
            Entrada::rechazar('id', 'El campo id debe ser un número de contenido.');
        }

        return (int) $valor;
    }
}
