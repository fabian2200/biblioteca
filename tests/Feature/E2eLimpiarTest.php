<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use MongoDB\Client;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class E2eLimpiarTest extends TestCase
{
    use UsaMongoDePrueba;

    private function existe(string $base): bool
    {
        foreach ((new Client(config('mongo.uri')))->listDatabases() as $d) {
            if ($d->getName() === $base) {
                return true;
            }
        }

        return false;
    }

    public function test_solo_borra_la_base_efimera_del_e2e_y_se_niega_con_cualquier_otra(): void
    {
        MongoPrueba::base()->selectCollection('usuarios')->insertOne(['correo' => 'a@prueba.test']);

        foreach (['ped_biblioteca', 'ped_biblioteca_dev', 'ped_biblioteca_test', 'ped_e2e', 'ped_e2e_test', 'produccion'] as $base) {
            $this->assertSame(1, Artisan::call('e2e:limpiar', ['--base' => $base]), $base);
        }
        $this->assertTrue($this->existe('ped_biblioteca_test'), 'la base de pruebas sigue existiendo');
    }

    public function test_borra_la_base_efimera_y_es_idempotente(): void
    {
        $cliente = new Client(config('mongo.uri'));
        $cliente->selectDatabase('ped_e2e_dev')->selectCollection('usuarios')->insertOne(['correo' => 'x@prueba.test']);
        $this->assertTrue($this->existe('ped_e2e_dev'));

        $this->assertSame(0, Artisan::call('e2e:limpiar'));
        $this->assertFalse($this->existe('ped_e2e_dev'));
        $this->assertSame(0, Artisan::call('e2e:limpiar'), 'una segunda vez no falla');
    }
}
