<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\NotificacionRepositorio;
use App\Repositories\UsuarioRepositorio;

class NotificacionesService
{
    public function __construct(private NotificacionRepositorio $notificaciones, private UsuarioRepositorio $usuarios)
    {
    }

    public function recientes(string $idUsuario): array
    {
        return $this->notificaciones->recientes($idUsuario, $this->usuarios);
    }

    public function marcarLeida(string $idUsuario, string $idNotificacion): void
    {
        $notificacion = $this->notificaciones->porId($idNotificacion);
        if ($notificacion === null) {
            throw new ErrorDeNegocio(404, 'Notificación no encontrada');
        }
        if (! $this->notificaciones->esDestinatario($notificacion, $idUsuario)) {
            throw new ErrorDeNegocio(403, 'Sin permiso');
        }

        $this->notificaciones->marcarLeida($notificacion);
    }
}
