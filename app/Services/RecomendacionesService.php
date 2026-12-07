<?php

namespace App\Services;

use App\Repositories\RecomendacionRepositorio;
use App\Repositories\UsuarioRepositorio;

class RecomendacionesService
{
    public function __construct(private RecomendacionRepositorio $recomendaciones, private UsuarioRepositorio $usuarios)
    {
    }

    public function enviadas(string $idDocente, string $texto): array
    {
        return $this->recomendaciones->enviadas($idDocente, $texto, $this->usuarios);
    }

    public function recibidas(string $idEstudiante, string $texto): array
    {
        return $this->recomendaciones->recibidas($idEstudiante, $texto, $this->usuarios);
    }
}
