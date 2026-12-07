<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class BusquedaEntradaTest extends TestCase
{
    use UsaMongoDePrueba;

    private const BASE = ['tipo' => 'contenido', 'pagina' => 1, 'asignatura' => 'no', 'grado' => 'no'];

    private function buscar(string $ruta, array $parametros)
    {
        return $this->getJson($ruta.'?'.http_build_query($parametros + self::BASE));
    }

    public static function rutasConTexto(): array
    {
        return [
            'busqueda' => ['/api/v1/busqueda'],
            'total' => ['/api/v1/busqueda/total'],
        ];
    }

    public static function metacaracteres(): array
    {
        return ['(' => ['('], '[' => ['['], 'barra' => ['\\'], '+' => ['+'], '?' => ['?']];
    }

    #[DataProvider('rutasConTexto')]
    public function test_arreglo_en_texto_da_422(string $ruta): void
    {
        $this->buscar($ruta, ['texto' => ['x']])
            ->assertStatus(422)
            ->assertJson(['campo' => 'texto']);
    }

    public function test_pagina_invalida_da_422(): void
    {
        MongoPrueba::sembrarContenido(3);

        foreach (['abc', '0'] as $pagina) {
            $this->buscar('/api/v1/busqueda', ['texto' => 'célula', 'pagina' => $pagina])
                ->assertStatus(422)
                ->assertJson(['campo' => 'pagina']);
        }
    }

    public function test_texto_demasiado_largo_da_422(): void
    {
        $this->buscar('/api/v1/busqueda', ['texto' => str_repeat('a', 101)])->assertStatus(422);
    }

    #[DataProvider('metacaracteres')]
    public function test_metacaracteres_se_tratan_literales(string $texto): void
    {
        MongoPrueba::sembrarContenido(3);

        $this->buscar('/api/v1/busqueda', ['texto' => $texto])->assertOk()->assertExactJson([]);

        $this->buscar('/api/v1/busqueda/total', ['texto' => $texto])->assertOk()->assertJson(['numero_registros' => 0]);
        $this->buscar('/api/v1/busqueda/total', ['texto' => $texto, 'tipo' => 'videos'])->assertOk()->assertJson(['numero_registros' => 0]);
    }

    public function test_los_otros_tipos_de_busqueda_tratan_el_texto_como_literal(): void
    {
        foreach (['imagenes', 'videos', 'metafactos'] as $tipo) {
            $this->buscar('/api/v1/busqueda', ['texto' => '(', 'tipo' => $tipo])
                ->assertOk()
                ->assertExactJson([]);
        }
    }

    public function test_punto_asterisco_no_coincide_con_todo(): void
    {
        MongoPrueba::sembrarContenido(3);

        $this->buscar('/api/v1/busqueda', ['texto' => '.*'])->assertOk()->assertExactJson([]);
    }

    public function test_el_punto_no_es_comodin(): void
    {
        MongoPrueba::sembrarContenido(3);

        // Si "." fuera comodín, "Célul." coincidiría con los títulos "Célula eucariota N".
        $this->buscar('/api/v1/busqueda', ['texto' => 'Célul.'])->assertOk()->assertExactJson([]);
    }

    public function test_texto_vacio_o_espacios_devuelve_lista_vacia(): void
    {
        MongoPrueba::sembrarContenido(3);

        foreach (['', '   '] as $texto) {
            $this->buscar('/api/v1/busqueda', ['texto' => $texto])->assertOk()->assertExactJson([]);
            $this->buscar('/api/v1/busqueda/total', ['texto' => $texto])->assertOk()->assertJson(['numero_registros' => 0]);
        }
    }

}
