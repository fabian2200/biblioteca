<?php

namespace App\Repositories;

/** Datos de la institución (un solo documento). */
class ColegioRepositorio extends Repositorio
{
    protected string $coleccion = 'institucion';

    public function datos(): ?object
    {
        return $this->col()->findOne();
    }

    /** Actualiza el documento de la institución; false si no existe. */
    public function fijar(array $set): bool
    {
        $doc = $this->datos();
        if ($doc === null) {
            return false;
        }
        $this->col()->updateOne(['_id' => $doc->_id], ['$set' => $set]);

        return true;
    }
}
