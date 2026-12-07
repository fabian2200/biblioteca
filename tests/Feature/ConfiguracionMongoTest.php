<?php

namespace Tests\Feature;

use App\Http\Controllers\ClaseConexion;
use Tests\TestCase;

require_once __DIR__.'/../../app/Http/Controllers/conexion.php';

class ConfiguracionMongoTest extends TestCase
{
    public function test_la_suite_usa_la_base_de_prueba(): void
    {
        $this->assertSame('ped_biblioteca_test', config('mongo.database'));
    }

    public function test_la_conexion_usa_la_configuracion(): void
    {
        new ClaseConexion();

        $this->assertSame(config('mongo.database'), ClaseConexion::$mongoDB->getDatabaseName());
    }
}
