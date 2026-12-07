<?php

namespace App\Repositories;

use App\Mongo\Conexion;
use App\Support\Propiedad;
use MongoDB\BSON\ObjectId;
use MongoDB\Collection;

/** Acceso a una colección. Los repositorios de dominio lo extienden y añaden sus consultas. */
abstract class Repositorio
{
    /** Nombre de la colección de MongoDB. */
    protected string $coleccion;

    public function __construct(protected Conexion $conexion) {}

    protected function col(): Collection
    {
        return $this->conexion->coleccion($this->coleccion);
    }

    /** Condición de dueño tolerante: los documentos antiguos guardan el id del usuario como ObjectId o como texto. */
    protected function dueno(string $idUsuario): array
    {
        $valores = [$idUsuario];
        if (preg_match('/^[0-9a-f]{24}$/i', $idUsuario)) {
            array_unshift($valores, new ObjectId($idUsuario));
        }

        return ['$in' => $valores];
    }

    /** Id de usuario para guardar en un documento: ObjectId si es un id de Mongo, o el texto tal cual. */
    protected function idUsuario(string $idUsuario): ObjectId|string
    {
        return preg_match('/^[0-9a-f]{24}$/i', $idUsuario) ? new ObjectId($idUsuario) : $idUsuario;
    }

    /** Documento por _id; un id mal formado responde 422 (nunca 500) y uno inexistente devuelve null. */
    public function porId(string $id, string $campo = 'id'): ?object
    {
        return $this->col()->findOne(['_id' => Propiedad::oid($id, $campo)]);
    }

    /** @return array<int, object> */
    public function buscar(array $filtro = [], array $opciones = []): array
    {
        return $this->col()->find($filtro, $opciones)->toArray();
    }

    /** Borra los documentos cuya `ruta` es esta (con o sin «/» inicial: se guardó de las dos formas). */
    public function borrarPorRuta(string $ruta): int
    {
        $ruta = ltrim($ruta, '/');

        return $this->col()->deleteMany(['ruta' => ['$in' => [$ruta, '/'.$ruta]]])->getDeletedCount();
    }

    /** @return string el _id insertado */
    public function insertar(array $documento): string
    {
        return (string) $this->col()->insertOne($documento)->getInsertedId();
    }

    /** @return int documentos modificados */
    public function actualizar(string $id, array $set, string $campo = 'id'): int
    {
        return $this->col()->updateOne(['_id' => Propiedad::oid($id, $campo)], ['$set' => $set])->getModifiedCount();
    }

    /** @return int documentos eliminados */
    public function eliminar(string $id, string $campo = 'id'): int
    {
        return $this->col()->deleteOne(['_id' => Propiedad::oid($id, $campo)])->getDeletedCount();
    }
}
