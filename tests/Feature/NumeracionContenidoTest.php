<?php

namespace Tests\Feature;

use App\Repositories\ContenidoRepositorio;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class NumeracionContenidoTest extends TestCase
{
    use UsaMongoDePrueba;

    private function repo(): ContenidoRepositorio
    {
        return $this->app->make(ContenidoRepositorio::class);
    }

    public function test_primer_numero_es_uno_en_una_base_vacia(): void
    {
        $this->assertSame([1, 1], $this->repo()->siguientesNumeros('asignatura'));
        $this->assertSame(1, $this->repo()->siguienteIdIndice());
    }

    public function test_continua_despues_del_mayor_existente(): void
    {
        MongoPrueba::sembrarContenido(4); // índice con id 1..4
        MongoPrueba::base()->selectCollection('cont_documento')->insertOne(['id' => 7, 'contenido' => 9]);

        $this->assertSame(5, $this->repo()->siguienteIdIndice());
        $this->assertSame([8, 10], $this->repo()->siguientesNumeros('asignatura'));
    }

    public function test_dos_altas_seguidas_sin_guardar_entre_medias_no_repiten_numero(): void
    {
        // Antes: «último + 1» daba el mismo número a dos peticiones que leían antes de que la otra guardara.
        $a = $this->repo()->siguientesNumeros('asignatura');
        $b = $this->repo()->siguientesNumeros('asignatura');
        $this->assertNotSame($a, $b);
        $this->assertSame($a[0] + 1, $b[0]);
        $this->assertSame($a[1] + 1, $b[1]);
    }

    public function test_los_numeros_de_asignatura_y_modulo_son_independientes(): void
    {
        $this->assertSame([1, 1], $this->repo()->siguientesNumeros('asignatura'));
        $this->assertSame([1, 1], $this->repo()->siguientesNumeros('modulo'));
        $this->assertSame([2, 2], $this->repo()->siguientesNumeros('asignatura'));
    }

    public function test_no_se_reutiliza_un_numero_borrado(): void
    {
        $col = MongoPrueba::base()->selectCollection('cont_documento');
        [$id, $contenido] = $this->repo()->siguientesNumeros('asignatura');
        $col->insertOne(['id' => $id, 'contenido' => $contenido]);
        $col->deleteOne(['id' => $id]);

        $this->assertSame([$id + 1, $contenido + 1], $this->repo()->siguientesNumeros('asignatura'));
    }
}
