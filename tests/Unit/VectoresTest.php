<?php

namespace Tests\Unit;

use App\Support\Ia\Vectores;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class VectoresTest extends TestCase
{
    public function test_empaquetar_normaliza_y_desempaquetar_devuelve_el_mismo_vector(): void
    {
        $original = [3.0, 4.0, 0.0, -12.0];

        $v = Vectores::desempaquetar(Vectores::empaquetar($original));

        $this->assertCount(4, $v);
        $this->assertEqualsWithDelta(1.0, sqrt(array_sum(array_map(fn ($x) => $x * $x, $v))), 1e-6);
        $this->assertEqualsWithDelta(3 / 13, $v[0], 1e-6);
        $this->assertEqualsWithDelta(-12 / 13, $v[3], 1e-6);
    }

    public function test_el_paquete_ocupa_cuatro_bytes_por_dimension(): void
    {
        $this->assertSame(4 * 1024, strlen(Vectores::empaquetar(array_fill(0, 1024, 0.5))));
    }

    public function test_vector_nulo_o_vacio_se_rechaza(): void
    {
        foreach ([[0.0, 0.0], []] as $malo) {
            try {
                Vectores::empaquetar($malo);
                $this->fail('Debía rechazar el vector');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_punto_de_vectores_normalizados_es_el_coseno(): void
    {
        $a = Vectores::desempaquetar(Vectores::empaquetar([1.0, 0.0]));
        $b = Vectores::desempaquetar(Vectores::empaquetar([1.0, 1.0]));
        $c = Vectores::desempaquetar(Vectores::empaquetar([0.0, 1.0]));

        $this->assertEqualsWithDelta(1.0, Vectores::punto($a, $a), 1e-6);
        $this->assertEqualsWithDelta(sqrt(2) / 2, Vectores::punto($a, $b), 1e-6);
        $this->assertEqualsWithDelta(0.0, Vectores::punto($a, $c), 1e-6);
    }

    public function test_punto_de_dimensiones_distintas_se_rechaza(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Vectores::punto([1.0, 0.0], [1.0]);
    }
}
