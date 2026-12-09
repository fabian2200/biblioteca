<?php

namespace App\Repositories;

use MongoDB\BSON\ObjectId;

class PublicacionRepositorio extends Repositorio
{
    protected string $coleccion = 'publicaciones';

    /** @return array<int, object> la página pedida, de la más reciente a la más antigua (el _id crece con el tiempo) */
    public function pagina(int $pagina, int $porPagina): array
    {
        return $this->buscar([], ['sort' => ['_id' => -1], 'skip' => ($pagina - 1) * $porPagina, 'limit' => $porPagina]);
    }

    public function total(): int
    {
        return $this->col()->countDocuments([]);
    }

    /** Comentarios de todas las publicaciones que no escribió este usuario (para saber si hay actividad nueva sin contar la propia). */
    public function comentariosAjenos(string $idUsuario): int
    {
        $g = $this->col()->aggregate([
            ['$unwind' => '$comentarios'],
            ['$match' => ['comentarios.id_usuario' => ['$nin' => $this->dueno($idUsuario)['$in']]]],
            ['$count' => 'n'],
        ])->toArray()[0] ?? null;

        return (int) ($g->n ?? 0);
    }

    public function crear(string $idUsuario, string $detalle, string $imagen): string
    {
        $ahora = new \DateTime('now', new \DateTimeZone('America/Bogota'));

        return $this->insertar([
            'id_usuario' => new ObjectId($idUsuario),
            'detalle' => $detalle,
            'imagen' => $imagen,
            'comentarios' => [],
            'likes' => [],
            'fecha' => $ahora->format('d/m/Y'),
            'horas' => $ahora->format('H:i:s'),
        ]);
    }

    public function editar(string $id, string $detalle, string $imagen): void
    {
        $ahora = new \DateTime('now', new \DateTimeZone('America/Bogota'));
        $this->actualizar($id, [
            'detalle' => $detalle,
            'imagen' => $imagen,
            'fecha_edicion' => $ahora->format('d/m/Y'),
            'horas_edicion' => $ahora->format('H:i:s'),
            'editado' => true,
        ]);
    }

    /** Alterna el "me gusta" del usuario. @return bool true si quedó marcado */
    public function alternarMeGusta(string $id, string $idUsuario): bool
    {
        $oid = new ObjectId($id);
        $marcado = $this->col()->countDocuments(['_id' => $oid, 'likes' => $idUsuario]) > 0;
        $this->col()->updateOne(['_id' => $oid], $marcado ? ['$pull' => ['likes' => $idUsuario]] : ['$addToSet' => ['likes' => $idUsuario]]);

        return ! $marcado;
    }

    public function agregarComentario(string $id, array $comentario): void
    {
        $this->col()->updateOne(['_id' => new ObjectId($id)], ['$push' => ['comentarios' => $comentario]]);
    }

    /** El comentario (documento embebido) de la publicación, o null. */
    public function comentario(object $publicacion, string $idComentario): ?object
    {
        foreach ($publicacion->comentarios ?? [] as $comentario) {
            if ((string) $comentario['_id'] === $idComentario) {
                return $comentario;
            }
        }

        return null;
    }

    public function reescribirComentario(string $id, ObjectId $idComentario, string $texto): void
    {
        $this->col()->updateOne(['_id' => new ObjectId($id), 'comentarios._id' => $idComentario], ['$set' => ['comentarios.$.comentarioTexto' => $texto]]);
    }

    public function quitarComentario(string $id, ObjectId $idComentario): int
    {
        return $this->col()->updateOne(['_id' => new ObjectId($id)], ['$pull' => ['comentarios' => ['_id' => $idComentario]]])->getModifiedCount();
    }

    /** Alterna el "me gusta" del usuario en un comentario. @return bool true si quedó marcado */
    public function alternarMeGustaComentario(string $id, ObjectId $idComentario, string $idUsuario, bool $marcadoAntes): bool
    {
        $this->col()->updateOne(
            ['_id' => new ObjectId($id)],
            $marcadoAntes ? ['$pull' => ['comentarios.$[c].likes' => $idUsuario]] : ['$addToSet' => ['comentarios.$[c].likes' => $idUsuario]],
            ['arrayFilters' => [['c._id' => $idComentario]]]
        );

        return ! $marcadoAntes;
    }

    /** @return array<string, int> publicaciones por id de usuario (texto) */
    public function conteoPorUsuario(): array
    {
        $conteo = [];
        foreach ($this->col()->aggregate([['$group' => ['_id' => ['$toString' => '$id_usuario'], 'n' => ['$sum' => 1]]]]) as $fila) {
            $conteo[(string) $fila->_id] = (int) $fila->n;
        }

        return $conteo;
    }
}
