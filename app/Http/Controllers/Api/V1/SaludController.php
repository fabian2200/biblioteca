<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use MongoDB\Client;
use Throwable;

/** Estado del servicio para monitoreo: sin versiones, URI ni credenciales. */
class SaludController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            // Cliente propio con espera corta: un Mongo caído no debe colgar la comprobación.
            (new Client((string) config('mongo.uri'), [], ['serverSelectionTimeoutMS' => 2000, 'connectTimeoutMS' => 2000]))
                ->selectDatabase('admin')->command(['ping' => 1]);
        } catch (Throwable) {
            return response()->json(['estado' => 'degradado', 'mongo' => 'caido'], 503);
        }

        return response()->json(['estado' => 'ok', 'mongo' => 'ok']);
    }
}
