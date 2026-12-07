<?php

namespace App\Mongo;

use MongoDB\Client;
use MongoDB\Collection;
use MongoDB\Database;

/** Acceso a MongoDB como servicio del contenedor (sustituye a la ClaseConexion estática). */
class Conexion
{
    private ?Client $cliente = null;

    public function cliente(): Client
    {
        return $this->cliente ??= new Client((string) config('mongo.uri'));
    }

    public function base(): Database
    {
        return $this->cliente()->selectDatabase((string) config('mongo.database'));
    }

    public function coleccion(string $nombre): Collection
    {
        return $this->base()->selectCollection($nombre);
    }
}
