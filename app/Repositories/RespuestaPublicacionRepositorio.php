<?php

namespace App\Repositories;

use MongoDB\BSON\ObjectId;

/** Respuestas a los comentarios de una publicación (colección respuesta_comentario_post). */
class RespuestaPublicacionRepositorio extends Repositorio
{
    protected string $coleccion = 'respuesta_comentario_post';

    /** @return array<int, object> */
    public function deComentario(string $idComentario): array
    {
        return $this->buscar(['idComentario' => $idComentario]);
    }

    public function crear(string $idUsuario, string $idComentario, string $idPublicacion, string $texto): void
    {
        $ahora = new \DateTime('now', new \DateTimeZone('America/Bogota'));

        $this->insertar([
            'id_usuario' => new ObjectId($idUsuario),
            'comentarioTexto' => $texto,
            'idComentario' => $idComentario,
            'idPublicacion' => $idPublicacion,
            'fecha' => $ahora->format('d/m/Y'),
            'horas' => $ahora->format('H:i:s'),
        ]);
    }

    public function reescribir(string $id, string $texto): void
    {
        $this->actualizar($id, ['comentarioTexto' => $texto]);
    }
}
