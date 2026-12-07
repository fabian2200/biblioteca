<?php

namespace App\Services\Concerns;

/** Datos públicos de un usuario consultados una sola vez por petición (listados con muchos comentarios del mismo autor). */
trait MemorizaAutores
{
    /** @var array<string, ?object> */
    private array $autores = [];

    private function autor(mixed $id): ?object
    {
        $clave = (string) $id;

        return array_key_exists($clave, $this->autores) ? $this->autores[$clave] : ($this->autores[$clave] = $this->usuarios->publico($id));
    }
}
