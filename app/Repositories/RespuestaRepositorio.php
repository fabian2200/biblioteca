<?php

namespace App\Repositories;

use MongoDB\BSON\ObjectId;

/** Respuestas a los comentarios de un foro (colección respuestas_comentarios). */
class RespuestaRepositorio extends Repositorio
{
    protected string $coleccion = 'respuestas_comentarios';

    /** @return array<int, object> */
    public function deComentario(ObjectId $idComentario): array
    {
        return $this->buscar(['id_comentario' => $idComentario]);
    }

    public function crear(ObjectId $idComentario, string $idUsuario, string $respuesta): void
    {
        $this->insertar([
            'id_comentario' => $idComentario,
            'id_usuario' => new ObjectId($idUsuario),
            'respuesta' => $respuesta,
            'fecha' => date('d/m/Y'),
            'horas' => date('H:i:s'),
        ]);
    }
}
