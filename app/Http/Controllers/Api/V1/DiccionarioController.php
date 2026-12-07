<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\DiccionarioService;
use App\Support\Entrada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiccionarioController extends Controller
{
    public function __construct(private DiccionarioService $diccionario)
    {
    }

    public function palabra(Request $request): JsonResponse
    {
        $palabra = Entrada::texto($request, 'palabra', 50);

        if ($palabra === '') {
            Entrada::rechazar('palabra', 'El campo palabra es obligatorio.');
        }

        return response()->json($this->diccionario->definir($palabra));
    }
}
