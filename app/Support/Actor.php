<?php

namespace App\Support;

/** Quién hace la petición (sale de la sesión). Los servicios lo reciben en vez de leer la sesión. */
final class Actor
{
    public function __construct(public readonly string $id, public readonly string $rol, public readonly string $nombre = '')
    {
    }

    public function esAdministrador(): bool
    {
        return $this->rol === 'administrador';
    }

    /** El autor del recurso (comparado como texto) o un administrador. */
    public function esAutorOAdmin(mixed $idAutor): bool
    {
        return $this->esAdministrador() || ($this->id !== '' && (string) $idAutor === $this->id);
    }
}
