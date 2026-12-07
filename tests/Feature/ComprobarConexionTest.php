<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ComprobarConexionTest extends TestCase
{
    private function conexion(): mixed
    {
        return json_decode($this->getJson('/api/check-connection')->assertOk()->getContent(), true);
    }

    public function test_responde_true_si_hay_internet(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);

        $this->assertTrue($this->conexion());
    }

    public function test_sin_internet_responde_false_sin_error(): void
    {
        Http::fake(fn () => throw new ConnectionException('sin red'));

        $this->assertFalse($this->conexion());
    }

    public function test_el_resultado_se_cachea_y_no_consulta_en_cada_visita(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);

        $this->conexion();
        $this->conexion();
        $this->conexion();

        Http::assertSentCount(1);
    }
}
