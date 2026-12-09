<?php

namespace Tests\Feature;

use App\Repositories\TareaRepositorio;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** N6: saber si la cola está sana (para monitoreo) y avisar cuando nadie la procesa. */
class TareasEstadoTest extends TestCase
{
    use UsaMongoDePrueba;

    private TareaRepositorio $repo;

    protected function setUp(): void
    {
        parent::setUp();
        config(['tareas.segundo_plano' => true]);
        $this->repo = app(TareaRepositorio::class);
    }

    private function envejecer(string $id, int $segundos): void
    {
        MongoPrueba::base()->selectCollection('tareas')->updateOne(['_id' => new ObjectId($id)], ['$set' => ['creada' => time() - $segundos]]);
    }

    public function test_resumen_cuenta_por_estado_y_da_la_antiguedad_de_la_pendiente_mas_vieja(): void
    {
        $this->assertSame(['pendientes' => 0, 'en_proceso' => 0, 'fallidas' => 0, 'mas_antigua_s' => null], $this->repo->resumen());

        $vieja = $this->repo->crear('x', [], 'u');
        $this->repo->crear('x', [], 'u');
        $this->envejecer($vieja, 120);
        $enProceso = $this->repo->crear('x', [], 'u');
        $this->repo->completar($this->repo->crear('x', [], 'u'), []);
        $f = $this->repo->crear('x', [], 'u');
        $this->repo->fallar($f, 'mal', true);
        MongoPrueba::base()->selectCollection('tareas')->updateOne(['_id' => new ObjectId($enProceso)], ['$set' => ['estado' => 'en_proceso']]);

        $r = $this->repo->resumen();
        $this->assertSame(2, $r['pendientes']);
        $this->assertSame(1, $r['en_proceso']);
        $this->assertSame(1, $r['fallidas']);
        $this->assertGreaterThanOrEqual(120, $r['mas_antigua_s']);
        $this->assertLessThan(130, $r['mas_antigua_s']);
    }

    public function test_estado_sano_devuelve_0(): void
    {
        $this->repo->crear('x', [], 'u');

        $this->assertSame(0, Artisan::call('tareas:estado'));
    }

    public function test_pendiente_vieja_con_la_cola_encendida_devuelve_1(): void
    {
        $this->envejecer($this->repo->crear('x', [], 'u'), 400);

        $this->assertSame(1, Artisan::call('tareas:estado'));
        $this->assertStringContainsString('atascada', Artisan::output());
    }

    public function test_una_fallida_devuelve_1(): void
    {
        $this->repo->fallar($this->repo->crear('x', [], 'u'), 'mal', true);

        $this->assertSame(1, Artisan::call('tareas:estado'));
    }

    public function test_con_la_cola_apagada_no_hay_alarma_aunque_haya_pendientes(): void
    {
        config(['tareas.segundo_plano' => false]);
        $this->envejecer($this->repo->crear('x', [], 'u'), 4000);

        $this->assertSame(0, Artisan::call('tareas:estado'));
        $this->assertStringContainsString('apagada', Artisan::output());
    }

    public function test_el_procesador_avisa_en_el_log_si_encuentra_la_cola_atascada(): void
    {
        $this->envejecer($this->repo->crear('desconocida', [], 'u'), 400);
        Log::spy();

        Artisan::call('tareas:procesar', ['--una' => true]);

        Log::shouldHaveReceived('warning')->withArgs(fn ($m) => str_contains($m, 'Cola atascada'))->once();
    }
}
