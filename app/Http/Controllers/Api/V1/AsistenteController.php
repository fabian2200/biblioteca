<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ErrorDeNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\AsistenteRequest;
use App\Services\AsistenteService;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Asistente de IA sobre un contenido. Respuesta NDJSON: {"texto"} … y {"fin":true} o {"error"}. */
class AsistenteController extends Controller
{
    public function __invoke(AsistenteRequest $request, AsistenteService $asistente): StreamedResponse
    {
        if (! config('ia.asistente')) {
            throw new ErrorDeNegocio(404, 'El asistente del servidor está desactivado.');
        }

        $mensajes = $asistente->mensajes(
            (string) $request->input('tipo'),
            (int) $request->input('id'),
            trim((string) $request->input('mensaje')),
            array_map(fn ($t) => ['role' => (string) $t['role'], 'content' => (string) $t['content']], (array) $request->input('historial', [])),
        );

        // Se pide el primer trozo antes de responder: si el modelo no está, sale un 503 normal y no un flujo roto.
        $flujo = $asistente->responder($mensajes);
        $flujo->current();

        return new StreamedResponse(function () use ($flujo) {
            $linea = function (array $evento) {
                echo json_encode($evento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
                flush();
            };

            try {
                foreach ($flujo as $trozo) {
                    $linea(['texto' => $trozo]);
                }
                $linea(['fin' => true]);
            } catch (Throwable) {
                $linea(['error' => 'El asistente dejó de responder. Inténtalo de nuevo.']);
            }
        }, 200, ['Content-Type' => 'application/x-ndjson; charset=utf-8', 'Cache-Control' => 'no-store', 'X-Accel-Buffering' => 'no']);
    }
}
