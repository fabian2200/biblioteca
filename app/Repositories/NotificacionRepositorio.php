<?php

namespace App\Repositories;

use MongoDB\BSON\ObjectId;

class NotificacionRepositorio extends Repositorio
{
    protected string $coleccion = 'notificaciones';

    /** Las 10 más recientes dirigidas al usuario, con los datos públicos del docente que las originó. */
    public function recientes(string $idUsuario, UsuarioRepositorio $usuarios): array
    {
        $notificaciones = $this->col()->find(
            ['$or' => [['id_estudiante' => $idUsuario], ['id_usuario' => $idUsuario]]],
            ['sort' => ['_id' => -1], 'limit' => 10]
        )->toArray();

        foreach ($notificaciones as $n) {
            if (in_array($n->tipo ?? null, [0, 1], true) && isset($n->id_profesor)) {
                $n->profesor = $usuarios->publico($n->id_profesor);
            }
        }

        return $notificaciones;
    }

    /**
     * Cuántas notificaciones del usuario siguen sin abrir y cuál es la última (para detectar novedades sin traer los documentos).
     *
     * @return array{pendientes: int, ultima: ?string}
     */
    public function resumen(string $idUsuario): array
    {
        $filtro = ['$or' => [['id_estudiante' => $idUsuario], ['id_usuario' => $idUsuario]]];
        $ultima = null;
        foreach ($this->col()->find($filtro, ['sort' => ['_id' => -1], 'limit' => 1, 'projection' => ['_id' => 1]])->toArray() as $n) {
            $ultima = (string) $n->_id;
        }

        return ['pendientes' => $this->col()->countDocuments($filtro + ['estado' => 'cerrado']), 'ultima' => $ultima];
    }

    /** Avisa a un estudiante (tipo 0 = recomendación, 1 = invitación a foro). */
    public function avisarEstudiante(string $idDocente, string $idEstudiante, string $ruta, string $tema, int $tipo, ?string $rutaForo = null): void
    {
        $this->insertar([
            'id_profesor' => new ObjectId($idDocente),
            'id_estudiante' => $idEstudiante,
            'ruta' => $ruta,
            'tema' => $tema,
            'fecha' => date('d/m/Y'),
            'horas' => date('H:i:s'),
            'estado' => 'cerrado',
            'tipo' => $tipo,
        ] + ($rutaForo !== null ? ['ruta_foro' => $rutaForo] : []));
    }

    /** Avisa al profesor de que alguien respondió en su foro (tipo 20). */
    public function avisarRespuesta(mixed $idProfesor, string $tema, string $rutaForo): void
    {
        $zona = new \DateTimeZone('America/Bogota');
        $ahora = new \DateTime('now', $zona);

        $this->insertar([
            'id_profesor' => $idProfesor,
            'id_usuario' => (string) $idProfesor,
            'ruta' => '',
            'tema' => $tema,
            'fecha' => $ahora->format('d/m/Y'),
            'horas' => $ahora->format('H:i:s'),
            'estado' => 'cerrado',
            'tipo' => 20,
            'ruta_foro' => $rutaForo,
        ]);
    }

    /** Avisa a un usuario de actividad en la comunidad (tipo 2 = me gusta, 3 = comentario o respuesta). */
    public function avisarUsuario(string $idDestino, string $ruta, string $tema, int $tipo): void
    {
        $this->insertar([
            'id_usuario' => $idDestino,
            'ruta' => $ruta,
            'tema' => $tema,
            'fecha' => date('d/m/Y'),
            'horas' => date('H:i:s'),
            'estado' => 'cerrado',
            'tipo' => $tipo,
        ]);
    }

    /** ¿La notificación va dirigida a este usuario? */
    public function esDestinatario(object $notificacion, string $idUsuario): bool
    {
        return $idUsuario !== '' && in_array($idUsuario, [(string) ($notificacion->id_estudiante ?? ''), (string) ($notificacion->id_usuario ?? '')], true);
    }

    public function marcarLeida(object $notificacion): void
    {
        $this->col()->updateOne(['_id' => $notificacion->_id], ['$set' => ['estado' => 'abierto']]);
    }
}
