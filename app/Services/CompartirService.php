<?php

namespace App\Services;

use App\Repositories\NotificacionRepositorio;
use App\Repositories\RecomendacionRepositorio;
use App\Repositories\UsuarioRepositorio;
use App\Support\Actor;

/** El docente recomienda un contenido a estudiantes. */
class CompartirService
{
    public function __construct(
        private RecomendacionRepositorio $recomendaciones,
        private NotificacionRepositorio $notificaciones,
        private UsuarioRepositorio $usuarios
    ) {
    }

    public function estudiantes(string $grado, string $grupo, string $jornada): array
    {
        return $this->usuarios->estudiantesDe($grado, $grupo, $jornada);
    }

    /** @param array<int, string> $ids estudiantes destinatarios */
    public function compartir(Actor $actor, array $ids, string $titulo, string $ruta): void
    {
        $this->recomendaciones->crear($actor->id, array_values($ids), $titulo, $ruta);

        foreach ($ids as $idEstudiante) {
            $this->notificaciones->avisarEstudiante($actor->id, $idEstudiante, $ruta, $titulo, 0);
        }
    }
}
