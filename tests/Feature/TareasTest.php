<?php

namespace Tests\Feature;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\TareaRepositorio;
use App\Services\TareasService;
use Illuminate\Support\Facades\Artisan;
use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** N6: cola de tareas sobre MongoDB (no hay base SQL para la cola de Laravel). */
class TareasTest extends TestCase
{
    use UsaMongoDePrueba;

    private TareasService $tareas;

    private TareaRepositorio $repo;

    protected function setUp(): void
    {
        parent::setUp();
        config(['tareas.segundo_plano' => false, 'tareas.intentos' => 3, 'tareas.caducidad' => 300]);
        $this->tareas = app(TareasService::class);
        $this->repo = app(TareaRepositorio::class);
        $this->tareas->registrar('suma', fn (array $d) => ['total' => $d['a'] + $d['b']]);
    }

    public function test_encolar_con_bandera_apagada_ejecuta_en_linea_y_devuelve_completada(): void
    {
        $r = $this->tareas->encolar('suma', ['a' => 2, 'b' => 3], 'u1');

        $this->assertSame('completada', $r['estado']);
        $this->assertSame(['total' => 5], $r['resultado']);
    }

    public function test_encolar_con_bandera_encendida_deja_pendiente_y_procesar_una_la_completa(): void
    {
        config(['tareas.segundo_plano' => true]);
        $r = $this->tareas->encolar('suma', ['a' => 1, 'b' => 1], 'u1');
        $this->assertSame('pendiente', $r['estado']);
        $this->assertNull($r['resultado']);

        $this->assertTrue($this->tareas->procesarUna());
        $this->assertFalse($this->tareas->procesarUna());
        $e = $this->tareas->estado($r['id'], 'u1');
        $this->assertSame('completada', $e['estado']);
        $this->assertSame(['total' => 2], $e['resultado']);
    }

    public function test_dos_reclamos_seguidos_no_devuelven_la_misma_tarea(): void
    {
        $this->repo->crear('suma', ['a' => 1, 'b' => 1], 'u1');
        $primero = $this->repo->reclamar();
        $segundo = $this->repo->reclamar();

        $this->assertNotNull($primero);
        $this->assertNull($segundo);
        $this->assertSame('en_proceso', $primero->estado);
        $this->assertSame(1, $primero->intentos);
    }

    public function test_un_manejador_que_falla_reintenta_y_queda_fallida_tras_los_intentos_con_mensaje_sin_traza(): void
    {
        config(['tareas.segundo_plano' => true, 'tareas.intentos' => 2]);
        $this->tareas->registrar('rota', fn () => throw new \RuntimeException('no hay modelo'));
        $r = $this->tareas->encolar('rota', [], 'u1');

        $this->tareas->procesarUna();
        $this->assertSame('pendiente', $this->tareas->estado($r['id'], 'u1')['estado'], 'primer fallo: reintenta');
        $this->tareas->procesarUna();
        $e = $this->tareas->estado($r['id'], 'u1');
        $this->assertSame('fallida', $e['estado']);
        $this->assertSame('no hay modelo', $e['error']);
        $this->assertStringNotContainsString('.php', (string) $e['error']);
    }

    public function test_una_tarea_en_proceso_caducada_vuelve_a_pendiente(): void
    {
        $id = $this->repo->crear('suma', ['a' => 1, 'b' => 1], 'u1');
        $this->repo->reclamar();
        $this->assertSame(0, $this->repo->liberarCaducadas(300));

        MongoPrueba::base()->selectCollection('tareas')->updateOne([], ['$set' => ['actualizada' => time() - 1000]]);
        $this->assertSame(1, $this->repo->liberarCaducadas(300));
        $this->assertSame('pendiente', $this->repo->deUsuario($id, 'u1')->estado);
    }

    public function test_estado_de_tarea_ajena_lanza_404(): void
    {
        $id = $this->tareas->encolar('suma', ['a' => 1, 'b' => 1], 'u1')['id'];

        try {
            $this->tareas->estado($id, 'u2');
            $this->fail('debía lanzar');
        } catch (ErrorDeNegocio $e) {
            $this->assertSame(404, $e->estado);
        }
        $this->expectException(ErrorDeNegocio::class);
        $this->tareas->estado('zzz', 'u1');
    }

    public function test_comando_tareas_procesar_max_procesa_solo_ese_numero(): void
    {
        config(['tareas.segundo_plano' => true]);
        $this->app->forgetInstance(TareasService::class);
        $svc = app(TareasService::class);
        $svc->registrar('suma', fn (array $d) => ['total' => 0]);
        foreach ([1, 2, 3] as $i) {
            $svc->encolar('suma', ['a' => $i, 'b' => 0], 'u1');
        }

        Artisan::call('tareas:procesar', ['--una' => true, '--max' => 2]);

        $col = MongoPrueba::base()->selectCollection('tareas');
        $this->assertSame(2, $col->countDocuments(['estado' => 'completada']));
        $this->assertSame(1, $col->countDocuments(['estado' => 'pendiente']));
    }

    public function test_purgar_borra_solo_completadas_antiguas(): void
    {
        $vieja = $this->repo->crear('suma', [], 'u1');
        $nueva = $this->repo->crear('suma', [], 'u1');
        $pend = $this->repo->crear('suma', [], 'u1');
        $this->repo->completar($vieja, []);
        $this->repo->completar($nueva, []);
        $col = MongoPrueba::base()->selectCollection('tareas');
        $col->updateOne(['_id' => new ObjectId($vieja)], ['$set' => ['actualizada' => time() - 10 * 86400]]);
        $col->updateOne(['_id' => new ObjectId($pend)], ['$set' => ['actualizada' => time() - 10 * 86400]]);

        $this->assertSame(1, $this->repo->purgar(7));
        $this->assertSame(2, $col->countDocuments());
    }
}
