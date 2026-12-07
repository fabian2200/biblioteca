<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ErrorDeNegocio;
use App\Http\Controllers\Controller;
use App\Services\CatalogoService;
use App\Support\Entrada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;

/** Consulta pública del catálogo (no exige sesión; si la hay, la búsqueda queda en el historial). */
class BusquedaController extends Controller
{
    public function __construct(private CatalogoService $catalogo) {}

    public function buscar(Request $request): JsonResponse
    {
        [$texto, $tipo, $pagina, $asignatura, $grado] = $this->parametros($request);
        $idUsuario = Session::get('id') ? (string) Session::get('id') : null;

        return response()->json($this->catalogo->buscar($tipo, $texto, $pagina, $asignatura, $grado, $idUsuario));
    }

    /** Imagen de un contenido como archivo (con la búsqueda moderna `imagen` es esta URL, no el base64 incrustado). */
    public function imagen(string $id): Response
    {
        if (! preg_match('/^[0-9]{1,12}$/', $id)) {
            Entrada::rechazar('id', 'El identificador del contenido debe ser un número.');
        }

        $imagen = $this->catalogo->imagen((int) $id) ?? throw new ErrorDeNegocio(404, 'Imagen no encontrada.');

        return response($imagen['bytes'], 200, [
            'Content-Type' => $imagen['mime'],
            'Cache-Control' => 'public, max-age=86400',
            'ETag' => '"'.md5($imagen['bytes']).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function total(Request $request): JsonResponse
    {
        [$texto, $tipo, $pagina, $asignatura, $grado] = $this->parametros($request);

        if (! in_array($tipo, ['contenido', 'videos'], true)) {
            Entrada::rechazar('tipo', 'El campo tipo debe ser contenido o videos.');
        }

        return response()->json($this->catalogo->total($tipo, $texto, $pagina, $asignatura, $grado));
    }

    public function mentefactos(Request $request): JsonResponse
    {
        return response()->json($this->catalogo->mentefactos(Entrada::texto($request, 'asignatura', 50)));
    }

    public function documento(string $tipo, string $id): JsonResponse
    {
        if (! in_array($tipo, ['N', 'T'], true)) {
            Entrada::rechazar('tipo', 'El tipo de contenido debe ser N o T.');
        }
        if (! preg_match('/^[0-9]{1,12}$/', $id)) {
            Entrada::rechazar('id', 'El identificador del contenido debe ser un número.');
        }

        return response()->json(['datos' => $this->catalogo->documento($tipo, (int) $id)]);
    }

    /** @return array{0: string, 1: string, 2: int, 3: string, 4: string} texto, tipo, página, asignatura y grado validados */
    private function parametros(Request $request): array
    {
        $tipo = Entrada::texto($request, 'tipo', 20) ?: 'contenido';

        if (! in_array($tipo, CatalogoService::TIPOS, true)) {
            Entrada::rechazar('tipo', 'El campo tipo debe ser '.implode(', ', CatalogoService::TIPOS).'.');
        }

        return [
            Entrada::texto($request, 'texto'),
            $tipo,
            Entrada::pagina($request),
            Entrada::filtro($request, 'asignatura'),
            Entrada::filtro($request, 'grado'),
        ];
    }
}
