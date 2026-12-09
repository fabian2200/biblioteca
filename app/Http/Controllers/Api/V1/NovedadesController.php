<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ErrorDeNegocio;
use App\Http\Controllers\Controller;
use App\Services\NovedadesService;
use App\Support\Entrada;
use App\Support\SesionActual;
use App\Support\TiempoReal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** N5: novedades para el navegador, por sondeo con ETag (`/novedades`) o empujadas por SSE (`/eventos`). */
class NovedadesController extends Controller
{
    private const CONTADOR = 'tiempo_real.activos';

    public function __construct(private NovedadesService $novedades) {}

    public function resumen(Request $request): JsonResponse|Response
    {
        $resumen = $this->novedades->resumen(SesionActual::actor(), $this->foro($request));
        $etag = '"'.$resumen['huella'].'"';

        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, ['ETag' => $etag]);
        }

        return response()->json($resumen, 200, ['ETag' => $etag, 'Cache-Control' => 'no-cache, private']);
    }

    public function eventos(Request $request): StreamedResponse|JsonResponse
    {
        if (! TiempoReal::sse()) {
            throw new ErrorDeNegocio(404, 'El canal de eventos está desactivado.');
        }

        $actor = SesionActual::actor();
        $idForo = $this->foro($request);
        $this->novedades->resumen($actor, $idForo); // valida el foro y el permiso antes de abrir el flujo

        $ventana = max(0, (int) config('tiempo_real.ventana'));
        // La clave caduca sola por si un proceso muere sin liberar su lugar.
        Cache::add(self::CONTADOR, 0, $ventana + 60);
        if (Cache::increment(self::CONTADOR) > (int) config('tiempo_real.max')) {
            Cache::decrement(self::CONTADOR);

            return response()->json(['mensaje' => 'Demasiadas conexiones en tiempo real; se usará el sondeo.'], 503, ['Retry-After' => '5']);
        }

        $revision = max(1, (int) config('tiempo_real.revision'));
        $servicio = $this->novedades;

        return new StreamedResponse(function () use ($servicio, $actor, $idForo, $ventana, $revision) {
            $inicio = time();
            $ultimaHuella = null;
            $ultimoLatido = time();
            try {
                ignore_user_abort(false);
                set_time_limit($ventana + 30);
                do {
                    $resumen = $servicio->resumen($actor, $idForo);
                    if ($resumen['huella'] !== $ultimaHuella) {
                        $ultimaHuella = $resumen['huella'];
                        echo "event: novedades\ndata: ".json_encode($resumen, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\n";
                        $ultimoLatido = time();
                    } elseif (time() - $ultimoLatido >= 10) {
                        echo ":keep\n\n";
                        $ultimoLatido = time();
                    }
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();
                    if (time() - $inicio >= $ventana || connection_aborted()) {
                        break;
                    }
                    sleep($revision);
                } while (! connection_aborted());
                echo "retry: 3000\n\n";
            } finally {
                Cache::decrement(self::CONTADOR);
            }
        }, 200, ['Content-Type' => 'text/event-stream; charset=utf-8', 'Cache-Control' => 'no-cache, no-store', 'X-Accel-Buffering' => 'no']);
    }

    private function foro(Request $request): ?string
    {
        $foro = Entrada::texto($request, 'foro', 24);

        return $foro === '' ? null : $foro;
    }
}
