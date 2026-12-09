<?php

namespace App\Services;

use App\Repositories\NotificacionRepositorio;
use App\Repositories\PublicacionRepositorio;
use App\Support\Actor;

/** Resumen liviano de lo que puede haber cambiado para un usuario: sirve al sondeo con ETag y al canal SSE. */
class NovedadesService
{
    public function __construct(
        private NotificacionRepositorio $notificaciones,
        private PublicacionRepositorio $publicaciones,
        private ForoService $foros,
    ) {}

    /**
     * `huella` cambia solo si cambia algo del resumen. Con `$idForo` exige poder ver ese foro (403/404/422 como en /foros/{id}).
     *
     * @return array{notificaciones: array{pendientes: int, ultima: ?string}, comunidad: int, foro: ?array{id: string, huella: string}, huella: string}
     */
    public function resumen(Actor $actor, ?string $idForo = null): array
    {
        $resumen = [
            'notificaciones' => $this->notificaciones->resumen($actor->id),
            'comunidad' => $this->publicaciones->total(),
            'foro' => $idForo === null ? null : ['id' => $idForo, 'huella' => $this->foros->huella($actor, $idForo)],
        ];
        $resumen['huella'] = md5(json_encode($resumen));

        return $resumen;
    }
}
