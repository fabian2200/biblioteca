<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Las pruebas no compilan el frontend (npm run build): el shell no necesita el manifiesto de Vite.
        $this->withoutVite();
    }
}
