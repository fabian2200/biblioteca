<?php

namespace Tests\Feature;

use App\Services\EstadisticasService;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class PanelCacheTest extends TestCase
{
    use UsaMongoDePrueba;

    private function busqueda(string $dia, string $fecha, string $texto = 'celula'): void
    {
        MongoPrueba::base()->selectCollection('busquedas_globales')->insertOne(['texto_busqueda' => $texto, 'dia' => $dia, 'fecha' => $fecha, 'hora' => '10:00:00']);
    }

    public function test_dashboard_cuenta_busquedas_y_dias_sin_cargar_los_documentos(): void
    {
        $this->busqueda('lunes, 7 de diciembre del 2026', '2026-12-07');
        $this->busqueda('lunes, 7 de diciembre del 2026', '2026-12-07');
        $this->busqueda('domingo, 6 de diciembre del 2026', '2026-12-06');

        $d = $this->app->make(EstadisticasService::class)->dashboard();

        $this->assertSame(3, $d['numero_busquedas']);
        $this->assertSame([2, 0, 0, 0, 0, 0, 1], $d['data_por_dia']);
        $this->assertSame(['2026-12-06', '2026-12-07'], $d['labels']);
        $this->assertSame([1, 2], $d['dataG']);
    }

    public function test_el_panel_se_cachea_y_se_renueva_al_caducar(): void
    {
        $servicio = $this->app->make(EstadisticasService::class);
        $this->busqueda('lunes, 7 de diciembre del 2026', '2026-12-07');
        $this->assertSame(1, $servicio->dashboard()['numero_busquedas']);

        $this->busqueda('martes, 8 de diciembre del 2026', '2026-12-08');
        $this->assertSame(1, $servicio->dashboard()['numero_busquedas'], 'dentro del TTL se sirve la copia');

        Cache::forget(EstadisticasService::CLAVE_DASHBOARD);
        $this->assertSame(2, $servicio->dashboard()['numero_busquedas'], 'caducada la copia se recalcula');
    }

    public function test_las_estadisticas_se_cachean_aparte(): void
    {
        $servicio = $this->app->make(EstadisticasService::class);
        $this->busqueda('lunes, 7 de diciembre del 2026', '2026-12-07');
        $primera = $servicio->estadisticas();

        $this->busqueda('lunes, 7 de diciembre del 2026', '2026-12-07');
        $this->assertSame($primera['data_por_dia'], $servicio->estadisticas()['data_por_dia']);
        $this->assertSame(EstadisticasService::TTL, 300);
    }
}
