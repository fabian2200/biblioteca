<?php

namespace App\Services;

use App\Repositories\BusquedaRepositorio;
use App\Support\Propiedad;

class HistorialService
{
    public function __construct(private BusquedaRepositorio $busquedas)
    {
    }

    public function listar(string $idUsuario, string $texto): array
    {
        return $this->busquedas->porDia($idUsuario, $texto);
    }

    /** @param string $tipo 1 = hoy, 2 = últimos 7 días, 3 = todo el historial */
    public function borrarPorPeriodo(string $idUsuario, string $tipo): int
    {
        $desde = match ($tipo) {
            '1' => date('Y-m-d'),
            '2' => date('Y-m-d', strtotime('-7 days')),
            default => null,
        };

        return $this->busquedas->borrarDesde($idUsuario, $desde);
    }

    /** @param array<int, mixed> $ids */
    public function borrarSeleccion(string $idUsuario, array $ids): int
    {
        return $this->busquedas->borrarSeleccion($idUsuario, array_map(fn ($id) => Propiedad::oid($id, 'ids_eliminar'), array_values($ids)));
    }
}
