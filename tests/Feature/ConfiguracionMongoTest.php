<?php

namespace Tests\Feature;

use App\Mongo\Conexion;
use Tests\TestCase;

class ConfiguracionMongoTest extends TestCase
{
    public function test_la_suite_usa_la_base_de_prueba(): void
    {
        $this->assertSame('ped_biblioteca_test', config('mongo.database'));
    }

    public function test_la_conexion_usa_la_configuracion(): void
    {
        $this->assertSame(config('mongo.database'), $this->app->make(Conexion::class)->base()->getDatabaseName());
    }
}
