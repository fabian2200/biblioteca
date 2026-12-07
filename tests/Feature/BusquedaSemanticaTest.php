<?php

namespace Tests\Feature;

use App\Exceptions\ErrorDeNegocio;
use App\Services\CatalogoService;
use App\Support\Ia\ProveedorFalso;
use App\Support\Ia\ProveedorIa;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class BusquedaSemanticaTest extends TestCase
{
    use UsaMongoDePrueba;

    private ProveedorFalso $ia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ia = new ProveedorFalso;
        $this->app->instance(ProveedorIa::class, $this->ia);
        config(['ia.modelo_embeddings' => 'falso-1', 'ia.semantica' => false, 'ia.semantica_umbral' => 0.2]);
        Cache::flush();
    }

    private function doc(int $id, string $titulo, string $texto, string $asignatura = 'Ciencias', string $grado = '6'): array
    {
        return ['id' => $id, 'id_contenido' => $id, 'tipo_contenido' => 'N', 'titulo' => $titulo, 'contenido_texto' => $texto, 'imagen' => '', 'asignatura' => $asignatura, 'grado' => $grado];
    }

    private function col()
    {
        return MongoPrueba::base()->selectCollection('contenido_busqueda');
    }

    private function sembrarCatalogo(): void
    {
        $this->col()->insertMany([
            $this->doc(1, 'La fotosíntesis', 'Las plantas fabrican alimento con luz solar y agua.'),
            $this->doc(2, 'Derechos de los niños', 'Todos los niños tienen derecho a la educación.'),
            $this->doc(3, 'Plantas medicinales', 'Algunas plantas sirven como alimento y como remedio.', 'Biología', '7'),
            $this->doc(4, 'Jardín', 'Las plantas del jardín necesitan cuidados constantes.'),
        ]);
        $this->artisan('busqueda:vectorizar')->assertSuccessful();
    }

    /** @return array<int, int> */
    private function buscar(string $texto, int $pagina = 1, string $asignatura = 'no', string $grado = 'no'): array
    {
        $r = $this->app->make(CatalogoService::class)->buscar('contenido', $texto, $pagina, $asignatura, $grado, null);

        return array_map(fn ($x) => $x->contenido_busqueda->id, $r);
    }

    private function total(string $texto, string $asignatura = 'no', string $grado = 'no'): int
    {
        return $this->app->make(CatalogoService::class)->total('contenido', $texto, 1, $asignatura, $grado)['numero_registros'];
    }

    public function test_apagada_responde_como_siempre_y_no_llama_al_modelo(): void
    {
        $this->sembrarCatalogo();
        $antes = $this->ia->embeddings;

        $this->assertSame([], $this->buscar('plantas alimento zzzz xxxx yyyy'));
        $this->assertSame(0, $this->total('plantas alimento zzzz xxxx yyyy'));
        $this->assertSame($antes, $this->ia->embeddings);
    }

    public function test_sin_resultados_literales_devuelve_los_vecinos_por_significado(): void
    {
        $this->sembrarCatalogo();
        config(['ia.semantica' => true]);

        $r = $this->buscar('plantas alimento zzzz xxxx yyyy');

        $this->assertContains(1, $r);
        $this->assertContains(3, $r);
        $this->assertNotContains(2, $r);
        $this->assertSame(count($r), $this->total('plantas alimento zzzz xxxx yyyy'));
    }

    public function test_los_resultados_por_significado_se_mezclan_con_los_literales_y_el_total_cuenta_la_union(): void
    {
        $this->sembrarCatalogo();
        // Literales de «alimento»: 1 y 3 (texto). Por significado, además, 4 comparte «plantas» con la consulta.
        $this->col()->insertOne($this->doc(5, 'Alimento', 'Texto breve.'));
        $this->artisan('busqueda:vectorizar')->assertSuccessful();
        config(['ia.semantica' => true, 'ia.semantica_umbral' => 0.2]);

        $r = $this->buscar('alimento plantas cuidados');

        $this->assertSame(count($r), count(array_unique($r)), 'sin duplicados');
        $this->assertContains(4, $r, 'el vecino por significado entra aunque no coincida literal');
        $this->assertSame(count($r), $this->total('alimento plantas cuidados'));
    }

    public function test_con_muchos_resultados_literales_igual_entran_los_vecinos_por_significado(): void
    {
        $lote = [];
        for ($i = 1; $i <= 12; $i++) {
            $lote[] = $this->doc($i, "Tema {$i}", 'El volcán expulsa lava y ceniza.');
        }
        $lote[] = $this->doc(30, 'Erupción', 'Cráter y magma del interior.'); // sin «volcán», «lava» ni «ceniza»: no es literal
        $this->col()->insertMany($lote);
        $this->artisan('busqueda:vectorizar')->assertSuccessful();
        $consulta = 'volcán lava ceniza erupción';
        $this->assertNotContains(30, array_merge($this->buscar($consulta, 1), $this->buscar($consulta, 2)));

        config(['ia.semantica' => true, 'ia.semantica_umbral' => 0.2]);
        $todos = array_merge($this->buscar($consulta, 1), $this->buscar($consulta, 2));

        $this->assertContains(30, $todos, 'el vecino por significado entra aunque haya diez literales');
        $this->assertSame(count($todos), count(array_unique($todos)));
        $this->assertSame(13, $this->total($consulta));
    }

    public function test_la_paginacion_sigue_estable_sin_repetir_ni_perder_literales(): void
    {
        $lote = [];
        for ($i = 1; $i <= 25; $i++) {
            $lote[] = $this->doc($i, "Volcán {$i}", 'El volcán expulsa lava.');
        }
        $this->col()->insertMany($lote);
        $this->artisan('busqueda:vectorizar')->assertSuccessful();
        $literales = [];
        for ($p = 1; $p <= 3; $p++) {
            $literales = array_merge($literales, $this->buscar('volcán', $p));
        }

        config(['ia.semantica' => true]);
        $todos = [];
        for ($p = 1; $p <= 3; $p++) {
            $todos = array_merge($todos, $this->buscar('volcán', $p));
        }

        $this->assertCount(25, $literales);
        $this->assertSame(count($todos), count(array_unique($todos)), 'sin repetidos entre páginas');
        $this->assertEqualsCanonicalizing($literales, $todos, 'no se pierde ningún literal');
        $this->assertSame(25, $this->total('volcán'));
    }

    public function test_los_filtros_de_asignatura_y_grado_aplican_tambien_a_los_semanticos(): void
    {
        $this->sembrarCatalogo();
        config(['ia.semantica' => true]);

        $this->assertSame([3], $this->buscar('plantas alimento zzzz xxxx yyyy', 1, 'Biología', '7'));
        $this->assertSame(1, $this->total('plantas alimento zzzz xxxx yyyy', 'Biología', '7'));
    }

    public function test_si_el_modelo_falla_la_respuesta_es_la_de_siempre(): void
    {
        $this->sembrarCatalogo();
        $apagada = [$this->buscar('plantas'), $this->total('plantas')];

        config(['ia.semantica' => true]);
        $this->app->instance(ProveedorIa::class, new class extends ProveedorFalso
        {
            public function embeber(array $textos): array
            {
                throw new ErrorDeNegocio(503, 'caído');
            }
        });
        Cache::flush();

        $this->assertSame($apagada, [$this->buscar('plantas'), $this->total('plantas')]);
    }

    public function test_sin_modelo_configurado_o_sin_vectores_la_respuesta_es_la_de_siempre(): void
    {
        $this->col()->insertOne($this->doc(1, 'La fotosíntesis', 'Las plantas fabrican alimento con luz solar y agua.'));
        config(['ia.semantica' => true]); // sin busqueda:vectorizar: no hay vectores

        $this->assertSame([], $this->buscar('plantas alimento zzzz xxxx yyyy'));

        config(['ia.modelo_embeddings' => '']);
        $this->assertSame([], $this->buscar('plantas alimento zzzz xxxx yyyy'));
        $this->assertSame(0, $this->total('plantas alimento zzzz xxxx yyyy'));
    }
}
