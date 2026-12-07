<?php

namespace Tests\Unit;

use App\Support\Entrada;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Tests\TestCase;

class EntradaTest extends TestCase
{
    private function peticion(array $datos): Request
    {
        return Request::create('/', 'GET', $datos);
    }

    /** Ejecuta $accion, exige un 422 JSON y devuelve su cuerpo. */
    private function rechazo(callable $accion): array
    {
        try {
            $accion();
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());

            return json_decode($e->getResponse()->getContent(), true);
        }

        $this->fail('Debió rechazar la entrada con un 422');
    }

    public function test_texto_recorta_y_devuelve_vacio_si_falta(): void
    {
        $this->assertSame('célula', Entrada::texto($this->peticion(['q' => '  célula ']), 'q'));
        $this->assertSame('', Entrada::texto($this->peticion([]), 'q'));
    }

    public function test_texto_rechaza_arreglos_y_exceso_de_longitud(): void
    {
        $cuerpo = $this->rechazo(fn () => Entrada::texto($this->peticion(['q' => ['x']]), 'q'));
        $this->assertSame('q', $cuerpo['campo']);
        $this->assertArrayHasKey('mensaje', $cuerpo);

        $this->rechazo(fn () => Entrada::texto($this->peticion(['q' => str_repeat('a', 101)]), 'q'));
        $this->assertSame(str_repeat('á', 100), Entrada::texto($this->peticion(['q' => str_repeat('á', 100)]), 'q'));
    }

    public function test_texto_rechaza_utf8_invalido(): void
    {
        $cuerpo = $this->rechazo(fn () => Entrada::texto($this->peticion(['q' => "c\xE9lula"]), 'q'));
        $this->assertSame('q', $cuerpo['campo']);

        $this->rechazo(fn () => Entrada::filtro($this->peticion(['grado' => "\xE9"]), 'grado'));
    }

    public function test_pagina_por_defecto_y_validas(): void
    {
        $this->assertSame(1, Entrada::pagina($this->peticion([])));
        $this->assertSame(1, Entrada::pagina($this->peticion(['pagina' => ''])));
        $this->assertSame(3, Entrada::pagina($this->peticion(['pagina' => '3'])));
    }

    public function test_pagina_rechaza_valores_invalidos(): void
    {
        foreach (['abc', '0', '-2', '1.5', ['1']] as $valor) {
            $cuerpo = $this->rechazo(fn () => Entrada::pagina($this->peticion(['pagina' => $valor])));
            $this->assertSame('pagina', $cuerpo['campo']);
        }
    }

    public function test_filtro(): void
    {
        $this->assertSame('no', Entrada::filtro($this->peticion([]), 'grado'));
        $this->assertSame('Ciencias', Entrada::filtro($this->peticion(['asignatura' => 'Ciencias']), 'asignatura'));
        $this->rechazo(fn () => Entrada::filtro($this->peticion(['grado' => ['6']]), 'grado'));
        $this->rechazo(fn () => Entrada::filtro($this->peticion(['grado' => str_repeat('a', 51)]), 'grado'));
    }

    public function test_patron_escapa_metacaracteres_y_respeta_tildes(): void
    {
        $this->assertSame('a\.b\(c\)\*', Entrada::patron('a.b(c)*'));
        $this->assertSame('célula', Entrada::patron('célula'));
    }

    public function test_rechazar_siempre_lanza_422_con_mensaje_y_campo(): void
    {
        $cuerpo = $this->rechazo(fn () => Entrada::rechazar('multimedia', 'Archivo no permitido'));

        $this->assertSame(['mensaje' => 'Archivo no permitido', 'campo' => 'multimedia'], $cuerpo);
    }
}
