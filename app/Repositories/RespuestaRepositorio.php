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

    /**
     * Cuántas respuestas hay en total y cuál es la última entre varios comentarios (huella barata, sin traerlas).
     *
     * @param  array<int, ObjectId>  $idsComentarios
     * @return array{total: int, ultima: ?string}
     */
    public function huella(array $idsComentarios): array
    {
        if ($idsComentarios === []) {
            return ['total' => 0, 'ultima' => null];
        }
        $g = $this->col()->aggregate([
            ['$match' => ['id_comentario' => ['$in' => array_values($idsComentarios)]]],
            ['$group' => ['_id' => null, 'total' => ['$sum' => 1], 'ultima' => ['$max' => '$_id']]],
        ])->toArray()[0] ?? null;

        return ['total' => (int) ($g->total ?? 0), 'ultima' => isset($g->ultima) ? (string) $g->ultima : null];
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
