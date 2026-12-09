<?php

namespace App\Repositories;

use MongoDB\BSON\ObjectId;

/** Respuestas a los comentarios de una publicación (colección respuesta_comentario_post). */
class RespuestaPublicacionRepositorio extends Repositorio
{
    protected string $coleccion = 'respuesta_comentario_post';

    /** Respuestas que no escribió este usuario. */
    public function ajenas(string $idUsuario): int
    {
        return $this->col()->countDocuments(['id_usuario' => ['$nin' => $this->dueno($idUsuario)['$in']]]);
    }

    /** @return array<int, object> */
    public function deComentario(string $idComentario): array
    {
        return $this->buscar(['idComentario' => $idComentario]);
    }

    /**
     * Respuestas de varios comentarios en una sola consulta.
     *
     * @param  array<int, string>  $idsComentario
     * @return array<string, array<int, object>> idComentario => respuestas
     */
    public function deComentarios(array $idsComentario): array
    {
        if ($idsComentario === []) {
            return [];
        }

        $agrupadas = [];
        foreach ($this->buscar(['idComentario' => ['$in' => array_values($idsComentario)]]) as $respuesta) {
            $agrupadas[(string) $respuesta->idComentario][] = $respuesta;
        }

        return $agrupadas;
    }

    public function borrarDeComentario(string $idComentario): int
    {
        return $this->col()->deleteMany(['idComentario' => $idComentario])->getDeletedCount();
    }

    public function borrarDePublicacion(string $idPublicacion): int
    {
        return $this->col()->deleteMany(['idPublicacion' => $idPublicacion])->getDeletedCount();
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
