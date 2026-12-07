<?php

namespace Tests\Concerns;

use Tests\Support\MongoPrueba;

/**
 * Deja la base de pruebas vacía antes de cada test (Laravel invoca
 * setUp<NombreDelTrait> automáticamente).
 */
trait UsaMongoDePrueba
{
    protected function setUpUsaMongoDePrueba(): void
    {
        MongoPrueba::reiniciar();
    }
}
