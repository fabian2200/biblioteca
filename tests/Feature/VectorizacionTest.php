<?php

namespace Tests\Feature;

use App\Exceptions\ErrorDeNegocio;
use App\Services\VectorizacionService;
use App\Support\Ia\ProveedorFalso;
use App\Support\Ia\ProveedorIa;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** N6: la vectorización pasa a un servicio compartido y se encola al guardar contenido (solo con segundo plano y modelo definido). */
class VectorizacionTest extends TestCase
{
    use UsaMongoDePrueba;

    private ProveedorFalso $ia;

    private array $docente;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ia.modelo_embeddings' => 'bge-m3', 'tareas.segundo_plano' => true, 'tareas.intentos' => 1]);
        $this->ia = new ProveedorFalso;
        $this->app->instance(ProveedorIa::class, $this->ia);
        $u = MongoPrueba::sembrarUsuarios();
        $this->docente = MongoPrueba::sesion($u['docente'], 'docente');
    }

    private function indice(int $id, string $titulo, string $texto): void
    {
        MongoPrueba::base()->selectCollection('contenido_busqueda')->insertOne(['id' => $id, 'id_contenido' => $id, 'tipo_contenido' => 'N', 'titulo' => $titulo, 'contenido_texto' => $texto]);
    }

    private function crear(string $tema = 'Mitosis'): void
    {
        $this->withSession($this->docente)->postJson('/api/v1/contenido', ['tipo_subida' => 'asignatura', 'tipo_contenido' => 'normal', 'asignatura' => 'BIOLOGÍA', 'grado' => '6', 'tema' => $tema, 'contenido' => '<p>Texto de '.$tema.'</p>'])->assertStatus(201);
    }

    private function tareas(array $filtro = [])
    {
        return MongoPrueba::base()->selectCollection('tareas')->countDocuments($filtro + ['tipo' => 'vectorizar']);
    }

    public function test_el_servicio_vectoriza_lo_nuevo_no_repite_lo_que_esta_al_dia_y_retira_huerfanos(): void
    {
        $this->indice(1, 'Célula', 'unidad básica');
        $this->indice(2, 'Átomo', 'materia');
        $svc = app(VectorizacionService::class);

        $this->assertSame(['hechos' => 2, 'retirados' => 0], $svc->vectorizar());
        $this->assertSame(['hechos' => 0, 'retirados' => 0], $svc->vectorizar());

        MongoPrueba::base()->selectCollection('contenido_busqueda')->deleteOne(['id' => 2]);
        $this->assertSame(['hechos' => 0, 'retirados' => 1], $svc->vectorizar());
    }

    public function test_guardar_contenido_encola_una_sola_tarea_pendiente(): void
    {
        $this->crear('Uno');
        $this->crear('Dos');

        $this->assertSame(1, $this->tareas(['estado' => 'pendiente']));
    }

    public function test_procesar_la_tarea_vectoriza_el_contenido_nuevo(): void
    {
        $this->crear('Fotosíntesis');
        Artisan::call('tareas:procesar', ['--una' => true]);

        $this->assertSame(1, $this->tareas(['estado' => 'completada']));
        $this->assertSame(1, MongoPrueba::base()->selectCollection('busqueda_vectores')->countDocuments());
    }

    public function test_sin_segundo_plano_o_sin_modelo_no_se_encola_nada(): void
    {
        config(['tareas.segundo_plano' => false]);
        $this->crear('A');
        config(['tareas.segundo_plano' => true, 'ia.modelo_embeddings' => '']);
        $this->crear('B');

        $this->assertSame(0, $this->tareas());
    }

    public function test_si_el_proveedor_falla_el_guardado_tiene_exito_y_la_tarea_queda_fallida(): void
    {
        $roto = new class extends ProveedorFalso
        {
            public function embeber(array $textos): array
            {
                throw new ErrorDeNegocio(503, 'Ollama no responde');
            }
        };
        $this->app->instance(ProveedorIa::class, $roto);

        $this->crear('Resiliente');
        Artisan::call('tareas:procesar', ['--una' => true]);

        $this->assertSame(1, MongoPrueba::base()->selectCollection('contenido_busqueda')->countDocuments());
        $this->assertSame(1, $this->tareas(['estado' => 'fallida']));
    }
}
