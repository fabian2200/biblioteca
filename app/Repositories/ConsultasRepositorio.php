<?php

namespace App\Repositories;

/** Consultas de contenido para las estadísticas de uso (N12). No guarda quién consultó. */
class ConsultasRepositorio extends Repositorio
{
    protected string $coleccion = 'consultas_contenido';

    public function registrar(array $datos): void
    {
        $this->col()->insertOne($datos);
    }
}
