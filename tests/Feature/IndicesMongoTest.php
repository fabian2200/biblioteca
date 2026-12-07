<?php

namespace Tests\Feature;

use App\Support\IndicesMongo;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class IndicesMongoTest extends TestCase
{
    use UsaMongoDePrueba;

    private function nombres(string $coleccion): array
    {
        $n = [];
        foreach (MongoPrueba::base()->selectCollection($coleccion)->listIndexes() as $i) {
            $n[] = $i->getName();
        }

        return $n;
    }

    public function test_el_comando_crea_los_indices_y_es_idempotente(): void
    {
        $this->artisan('mongo:indices')->assertExitCode(0);
        $this->artisan('mongo:indices')->assertExitCode(0);

        foreach (IndicesMongo::LISTA as $coleccion => $indices) {
            foreach (array_keys($indices) as $nombre) {
                $this->assertContains($nombre, $this->nombres($coleccion), "Falta $coleccion.$nombre");
            }
        }
    }

    public function test_la_busqueda_por_titulo_con_filtros_usa_el_indice(): void
    {
        MongoPrueba::sembrarContenido(5);
        $this->artisan('mongo:indices')->assertExitCode(0);

        $plan = MongoPrueba::base()->selectCollection('contenido_busqueda')->aggregate(
            [['$match' => ['titulo' => ['$regex' => 'a', '$options' => 'i'], '$and' => [['asignatura' => 'Ciencias'], ['grado' => '6']]]]],
            ['explain' => true]
        )->toArray();

        $this->assertStringContainsString('IXSCAN', json_encode($plan));
    }
}
