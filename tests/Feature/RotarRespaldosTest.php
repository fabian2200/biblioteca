<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class RotarRespaldosTest extends TestCase
{
    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carpeta = sys_get_temp_dir().'/respaldos-'.uniqid();
        mkdir($this->carpeta);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->carpeta.'/*') ?: [] as $d) {
            @rmdir($d);
        }
        @rmdir($this->carpeta);
        parent::tearDown();
    }

    private function crear(string ...$nombres): void
    {
        foreach ($nombres as $n) {
            mkdir($this->carpeta.'/'.$n);
        }
    }

    private function quedan(): array
    {
        return array_map('basename', glob($this->carpeta.'/*'));
    }

    public function test_conserva_las_n_ultimas_de_cada_base(): void
    {
        $this->crear('a-20261101-020000', 'a-20261108-020000', 'a-20261115-020000', 'a-20261122-020000', 'a-20261129-020000', 'b-20261129-020000');

        $this->artisan('mongo:rotar-respaldos', ['--carpeta' => $this->carpeta, '--conservar' => 2, '--mensuales' => 0])->assertSuccessful();

        $this->assertEqualsCanonicalizing(['a-20261122-020000', 'a-20261129-020000', 'b-20261129-020000'], $this->quedan());
    }

    public function test_conserva_el_ultimo_de_cada_mes_reciente(): void
    {
        $this->crear('a-20260901-020000', 'a-20260928-020000', 'a-20261015-020000', 'a-20261129-020000', 'a-20261130-020000');

        $this->artisan('mongo:rotar-respaldos', ['--carpeta' => $this->carpeta, '--conservar' => 1, '--mensuales' => 2])->assertSuccessful();

        // Última semanal + el último de los 2 meses anteriores (octubre y septiembre, mes a mes).
        $this->assertEqualsCanonicalizing(['a-20261130-020000', 'a-20261015-020000', 'a-20260928-020000'], $this->quedan());
    }

    public function test_ignora_carpetas_con_otro_nombre_y_nunca_borra_la_mas_reciente(): void
    {
        $this->crear('a-20261101-020000', 'a-20261129-020000', 'notas', 'a-2026-11-29');

        $this->artisan('mongo:rotar-respaldos', ['--carpeta' => $this->carpeta, '--conservar' => 0, '--mensuales' => 0])->assertSuccessful();

        $this->assertEqualsCanonicalizing(['a-20261129-020000', 'notas', 'a-2026-11-29'], $this->quedan());
    }

    public function test_dry_run_no_borra(): void
    {
        $this->crear('a-20261101-020000', 'a-20261129-020000');

        $this->artisan('mongo:rotar-respaldos', ['--carpeta' => $this->carpeta, '--conservar' => 1, '--mensuales' => 0, '--dry-run' => true])->assertSuccessful();

        $this->assertCount(2, $this->quedan());
    }

    public function test_sin_bandera_no_hay_respaldo_programado(): void
    {
        $comandos = collect($this->app->make(Schedule::class)->events())->map(fn ($e) => $e->command)->implode(' ');

        $this->assertStringNotContainsString('mongo:respaldar', $comandos);
    }

    public function test_con_bandera_se_programan_respaldo_y_rotacion(): void
    {
        $this->app['config']->set('respaldos.programado', true);
        require base_path('routes/console.php');

        $comandos = collect($this->app->make(Schedule::class)->events())->map(fn ($e) => $e->command)->implode(' | ');

        $this->assertStringContainsString('mongo:respaldar', $comandos);
        $this->assertStringContainsString('mongo:rotar-respaldos', $comandos);
    }
}
