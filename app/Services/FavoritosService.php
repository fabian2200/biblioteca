<?php

namespace App\Services;

use App\Repositories\FavoritoRepositorio;
use App\Support\HtmlSeguro;
use App\Support\Propiedad;

class FavoritosService
{
    public function __construct(private FavoritoRepositorio $favoritos)
    {
    }

    public function listar(string $idUsuario, string $texto): array
    {
        return $this->favoritos->deUsuario($idUsuario, $texto);
    }

    public function esFavorito(string $idUsuario, int $idContenido): bool
    {
        return $this->favoritos->existe($idUsuario, $idContenido);
    }

    public function agregar(string $idUsuario, int $idContenido, string $titulo, string $ruta): void
    {
        $this->favoritos->agregar($idUsuario, $idContenido, HtmlSeguro::texto($titulo), $ruta);
    }

    public function quitar(string $idUsuario, int $idContenido): void
    {
        $this->favoritos->quitar($idUsuario, $idContenido);
    }

    /** @param array<int, mixed> $ids _id de favoritos (se valida cada uno); solo se borran los del usuario */
    public function quitarSeleccion(string $idUsuario, array $ids): int
    {
        return $this->favoritos->quitarSeleccion($idUsuario, array_map(fn ($id) => Propiedad::oid($id, 'ids_eliminar'), array_values($ids)));
    }

    public function quitarTodos(string $idUsuario): int
    {
        return $this->favoritos->quitarTodos($idUsuario);
    }
}
