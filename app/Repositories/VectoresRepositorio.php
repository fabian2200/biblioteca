<?php

namespace App\Repositories;

use MongoDB\BSON\Binary;

/** Vectores de significado de los contenidos (colección busqueda_vectores: id, modelo, hash, vector). */
class VectoresRepositorio extends Repositorio
{
    protected string $coleccion = 'busqueda_vectores';

    /** @return array<int, array{modelo: string, hash: string}> lo ya guardado, por id de contenido */
    public function estado(): array
    {
        $estado = [];
        foreach ($this->col()->find([], ['projection' => ['_id' => 0, 'id' => 1, 'modelo' => 1, 'hash' => 1]]) as $d) {
            $estado[(int) $d->id] = ['modelo' => (string) $d->modelo, 'hash' => (string) $d->hash];
        }

        return $estado;
    }

    public function guardar(int $id, string $modelo, string $hash, string $paquete): void
    {
        $this->col()->replaceOne(['id' => $id], ['id' => $id, 'modelo' => $modelo, 'hash' => $hash, 'vector' => new Binary($paquete, Binary::TYPE_GENERIC)], ['upsert' => true]);
    }

    /** @param array<int, int> $ids */
    public function quitar(array $ids): void
    {
        if ($ids !== []) {
            $this->col()->deleteMany(['id' => ['$in' => array_values($ids)]]);
        }
    }

    /** @return iterable<int, string> paquete de cada contenido vectorizado con ese modelo, por id */
    public function todos(string $modelo): iterable
    {
        foreach ($this->col()->find(['modelo' => $modelo], ['projection' => ['_id' => 0, 'id' => 1, 'vector' => 1]]) as $d) {
            yield (int) $d->id => $d->vector->getData();
        }
    }
}
