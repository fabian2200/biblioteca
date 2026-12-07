<?php

namespace App\Exceptions;

use RuntimeException;

/** Fallo de negocio esperado (credenciales, duplicado, permiso…): /api/v1 lo responde como problem+json con su estado. */
class ErrorDeNegocio extends RuntimeException
{
    /** @param array<string, mixed> $extra Extensiones del problema (campo, errores…) */
    public function __construct(public readonly int $estado, string $detalle, public readonly array $extra = [])
    {
        parent::__construct($detalle);
    }
}
