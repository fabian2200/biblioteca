<?php

namespace Tests\Feature;

use App\Services\EstadisticasService;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** Caracterización del panel de administración (estadísticas): fija la salida para poder cambiar cómo se calcula. */
class EstadisticasPanelTest extends TestCase
{
    use UsaMongoDePrueba;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function buscar(string $dia, string $hora, string $fecha, string $texto): void
    {
        MongoPrueba::base()->selectCollection('busquedas_globales')->insertOne(['dia' => $dia, 'hora' => $hora, 'fecha' => $fecha, 'texto_busqueda' => $texto]);
    }

    private function sembrar(): void
    {
        $this->buscar('lunes, 7 de diciembre del 2026', '10:05:00', '2026-12-07', 'Célula animal');
        $this->buscar('lunes, 7 de diciembre del 2026', '10:30:00', '2026-12-07', 'animal vegetal');
        $this->buscar('martes, 8 de diciembre del 2026', '23:10:00', '2026-12-08', 'volcan volcan sol');
        $this->buscar('domingo, 3 de enero del 2027', '24:00:00', '2027-01-03', 'planeta');
        $this->buscar('miércoles, 9 de diciembre del 2026', '00:30:00', '2026-12-09', 'animal');
        $this->buscar('sábado, 12 de diciembre del 2026', '13:00:00', '2026-12-12', 'Animal!');
        $this->buscar('viernes, 11 de diciembre del 2026', '09:00:00', '2026-12-11', '');
    }

    private function celda(array $mapa, string $dia, string $hora): int
    {
        foreach ($mapa as $c) {
            if ($c['weekday'] === $dia && $c['hour'] === $hora) {
                return $c['value'];
            }
        }
        $this->fail("sin celda $dia $hora");
    }

    public function test_cuenta_por_dia_de_la_semana_y_por_mes(): void
    {
        $this->sembrar();
        $e = app(EstadisticasService::class)->estadisticas();

        $this->assertSame([2, 1, 1, 0, 1, 1, 1], $e['data_por_dia']);
        $this->assertSame([1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 6], $e['data_por_dmes']);
    }

    public function test_palabras_mas_buscadas_solo_ascii_de_mas_de_tres_letras_en_minusculas(): void
    {
        $this->sembrar();
        $p = app(EstadisticasService::class)->estadisticas()['palabras_mas_buscadas'];

        $this->assertSame([['key' => 'animal', 'count' => 3], ['key' => 'volcan', 'count' => 2], ['key' => 'vegetal', 'count' => 1], ['key' => 'planeta', 'count' => 1]], $p);
    }

    public function test_agrupa_por_dia_ordenado_por_fecha(): void
    {
        $this->sembrar();
        $g = app(EstadisticasService::class)->estadisticas()['busquedas_agrupadas'];

        $this->assertCount(6, $g);
        $this->assertSame('lunes, 7 de diciembre del 2026', $g[0]->_id);
        $this->assertSame(2, $g[0]->cantidad);
    }

    public function test_mapa_de_calor_por_dia_y_hora(): void
    {
        $this->sembrar();
        $m = app(EstadisticasService::class)->estadisticas()['mapaCalor'];

        $this->assertCount(7 * 24, $m);
        $this->assertSame(2, $this->celda($m, 'Lunes', '10 AM'));
        $this->assertSame(1, $this->celda($m, 'Martes', '11 PM'));
        $this->assertSame(1, $this->celda($m, 'Domingo', '12 PM'), 'la hora 24 cae en la última celda');
        $this->assertSame(1, $this->celda($m, 'Sábado', '1 PM'));
        $this->assertSame(1, $this->celda($m, 'viernes', '9 AM'), 'la etiqueta del viernes va en minúscula (así lo espera el gráfico)');
        $this->assertSame(0, array_sum(array_column(array_filter($m, fn ($c) => $c['weekday'] === 'Miércoles'), 'value')), 'la hora 00 no cuenta');
    }

    public function test_con_la_coleccion_vacia_todo_sale_en_ceros(): void
    {
        $e = app(EstadisticasService::class)->estadisticas();

        $this->assertSame([0, 0, 0, 0, 0, 0, 0], $e['data_por_dia']);
        $this->assertSame(array_fill(0, 12, 0), $e['data_por_dmes']);
        $this->assertSame([], $e['palabras_mas_buscadas']);
        $this->assertSame([], $e['busquedas_agrupadas']);
        $this->assertSame(0, array_sum(array_column($e['mapaCalor'], 'value')));
    }
}
