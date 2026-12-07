<?php

namespace Tests\Feature;

use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class BusquedaPaginacionTest extends TestCase
{
    use UsaMongoDePrueba;

    private function consulta(string $ruta, array $extra = [])
    {
        return $this->getJson($ruta.'?'.http_build_query($extra + [
            'textoBusqueda' => 'célula', 'tipoBusqueda' => 'contenido', 'pagina' => 1, 'asignatura' => 'no', 'grado' => 'no',
        ]));
    }

    public function test_paginas_sin_repetidos(): void
    {
        MongoPrueba::sembrarContenido(25);
        $ids = [];

        foreach ([1 => 10, 2 => 10, 3 => 5, 4 => 0] as $pagina => $esperados) {
            $lista = $this->consulta('/api/busqueda', ['pagina' => $pagina])->assertOk()->json();
            $this->assertCount($esperados, $lista, "página {$pagina}");
            foreach ($lista as $item) {
                $ids[] = $item['contenido_busqueda']['id'];
            }
        }

        $this->assertCount(25, array_unique($ids));
    }

    public function test_total_de_paginacion_es_25(): void
    {
        MongoPrueba::sembrarContenido(25);

        $this->consulta('/api/paginacion')->assertOk()->assertJson([
            'numero_registros' => 25, 'paginas_consulta' => 3, 'pagina_actual' => 1,
        ]);
    }

    public function test_rama_de_pocos_resultados_conserva_imagen(): void
    {
        $coleccion = MongoPrueba::base()->selectCollection('contenido_busqueda');
        foreach ([101, 102] as $id) {
            $coleccion->insertOne([
                'id' => $id, 'id_contenido' => $id, 'tipo_contenido' => 'N', 'titulo' => "Otro tema {$id}",
                'contenido_texto' => 'La mitosis ocurre aqui', 'imagen' => str_repeat('x', 1000),
                'modulo' => 1, 'grado' => '6', 'asignatura' => 'Ciencias',
            ]);
        }

        $lista = $this->consulta('/api/busqueda', ['textoBusqueda' => 'mitosis ocurre'])->assertOk()->json();

        $this->assertCount(2, $lista);
        foreach ($lista as $item) {
            $this->assertSame(1000, strlen($item['contenido_busqueda']['imagen']));
        }
    }

    public function test_paginacion_de_pocos_resultados_cuenta_por_palabras(): void
    {
        $coleccion = MongoPrueba::base()->selectCollection('contenido_busqueda');
        foreach ([101, 102] as $id) {
            $coleccion->insertOne([
                'id' => $id, 'id_contenido' => $id, 'tipo_contenido' => 'N', 'titulo' => "Otro tema {$id}",
                'contenido_texto' => 'La mitosis ocurre aqui', 'imagen' => str_repeat('x', 1000),
                'modulo' => 1, 'grado' => '6', 'asignatura' => 'Ciencias',
            ]);
        }

        $this->consulta('/api/paginacion', ['textoBusqueda' => 'mitosis ocurre'])
            ->assertOk()
            ->assertJson(['numero_registros' => 2, 'paginas_consulta' => 1]);
    }
}
