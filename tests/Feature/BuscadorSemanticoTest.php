<?php

namespace Tests\Feature;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\ContenidoRepositorio;
use App\Services\BuscadorSemantico;
use App\Support\Ia\ProveedorFalso;
use App\Support\Ia\ProveedorIa;
use Illuminate\Support\Facades\Cache;
use MongoDB\BSON\Binary;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class BuscadorSemanticoTest extends TestCase
{
    use UsaMongoDePrueba;

    private ProveedorFalso $ia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ia = new ProveedorFalso;
        $this->app->instance(ProveedorIa::class, $this->ia);
        config(['ia.modelo_embeddings' => 'falso-1']);
        Cache::flush();
    }

    private function doc(int $id, string $titulo, string $texto): array
    {
        return ['id' => $id, 'id_contenido' => $id, 'tipo_contenido' => 'N', 'titulo' => $titulo, 'contenido_texto' => $texto, 'imagen' => '', 'asignatura' => 'Ciencias', 'grado' => '6'];
    }

    private function sembrar(): void
    {
        MongoPrueba::base()->selectCollection('contenido_busqueda')->insertMany([
            $this->doc(1, 'La fotosíntesis', 'Las plantas fabrican alimento con luz solar y agua.'),
            $this->doc(2, 'Derechos de los niños', 'Todos los niños tienen derecho a la educación y la salud.'),
            $this->doc(3, 'El sistema solar', 'Los planetas giran alrededor del sol en órbitas.'),
        ]);
    }

    private function vectorizar(): void
    {
        $this->artisan('busqueda:vectorizar')->assertSuccessful();
    }

    private function vectores()
    {
        return MongoPrueba::base()->selectCollection('busqueda_vectores');
    }

    public function test_vectorizar_crea_un_vector_por_contenido_sin_tocar_el_indice(): void
    {
        $this->sembrar();

        $this->artisan('busqueda:vectorizar')->expectsOutputToContain('3 vectorizados')->assertSuccessful();

        $this->assertSame(3, $this->vectores()->countDocuments([]));
        $v = $this->vectores()->findOne(['id' => 1]);
        $this->assertSame('falso-1', $v->modelo);
        $this->assertSame(4 * ProveedorFalso::DIMENSIONES, strlen($v->vector->getData()));
        $this->assertSame(3, MongoPrueba::base()->selectCollection('contenido_busqueda')->countDocuments([]));
    }

    public function test_vectorizar_es_idempotente_y_solo_rehace_lo_que_cambio(): void
    {
        $this->sembrar();
        $this->vectorizar();
        $this->assertSame(3, $this->ia->embeddings);

        $this->artisan('busqueda:vectorizar')->expectsOutputToContain('0 vectorizados')->assertSuccessful();
        $this->assertSame(3, $this->ia->embeddings, 'la segunda corrida no debe llamar al modelo');

        MongoPrueba::base()->selectCollection('contenido_busqueda')->updateOne(['id' => 2], ['$set' => ['contenido_texto' => 'Texto nuevo sobre los derechos.']]);
        $this->artisan('busqueda:vectorizar')->expectsOutputToContain('1 vectorizados')->assertSuccessful();
        $this->assertSame(4, $this->ia->embeddings);

        config(['ia.modelo_embeddings' => 'falso-2']);
        $this->artisan('busqueda:vectorizar')->expectsOutputToContain('3 vectorizados')->assertSuccessful();
        $this->assertSame(7, $this->ia->embeddings);
        $this->assertSame(3, $this->vectores()->countDocuments([]), 'se reemplaza, no se acumula');
    }

    public function test_vectorizar_procesa_en_lotes_de_32_y_retira_los_vectores_huerfanos(): void
    {
        $lote = [];
        for ($i = 1; $i <= 70; $i++) {
            $lote[] = $this->doc($i, "Tema {$i}", "Texto numero {$i}");
        }
        MongoPrueba::base()->selectCollection('contenido_busqueda')->insertMany($lote);
        $this->vectores()->insertOne(['id' => 999, 'modelo' => 'falso-1', 'hash' => 'x', 'vector' => new Binary('abcd', Binary::TYPE_GENERIC)]);

        $this->artisan('busqueda:vectorizar')->expectsOutputToContain('70 vectorizados')->assertSuccessful();

        $this->assertSame(3, $this->ia->lotes); // 32 + 32 + 6
        $this->assertSame(70, $this->vectores()->countDocuments([]));
        $this->assertSame(0, $this->vectores()->countDocuments(['id' => 999]));
    }

    public function test_buscar_devuelve_primero_el_documento_mas_cercano(): void
    {
        $this->sembrar();
        $this->vectorizar();
        $b = $this->app->make(BuscadorSemantico::class);

        $r = $b->buscar('plantas luz solar alimento', 3);

        $this->assertSame(1, $r[0]['id']);
        $this->assertGreaterThan($r[1]['puntaje'], $r[0]['puntaje']);
        $this->assertSame(2, $b->buscar('derecho a la educación', 1)[0]['id']);
    }

    public function test_buscar_respeta_k_umbral_y_orden_estable(): void
    {
        $this->sembrar();
        $this->vectorizar();
        $b = $this->app->make(BuscadorSemantico::class);

        $this->assertCount(1, $b->buscar('plantas luz solar alimento', 1));
        $this->assertSame([], $b->buscar('palabras que no existen en ninguna parte', 5, 0.5));
        $this->assertSame($b->buscar('planetas sol', 3), $b->buscar('planetas sol', 3));
    }

    public function test_buscar_ignora_vectores_de_otro_modelo_y_guarda_el_vector_de_la_consulta_en_cache(): void
    {
        $this->sembrar();
        $this->vectorizar();
        $b = $this->app->make(BuscadorSemantico::class);
        $antes = $this->ia->embeddings;

        $b->buscar('Plantas  LUZ', 3);
        $b->buscar('plantas luz', 3);
        $this->assertSame($antes + 1, $this->ia->embeddings, 'la misma consulta normalizada no vuelve a llamar al modelo');

        config(['ia.modelo_embeddings' => 'otro-modelo']);
        $this->assertSame([], $b->buscar('plantas luz', 3));
    }

    public function test_buscar_sin_modelo_configurado_lanza_503(): void
    {
        config(['ia.modelo_embeddings' => '']);

        $this->expectException(ErrorDeNegocio::class);
        $this->app->make(BuscadorSemantico::class)->buscar('plantas', 3);
    }

    public function test_quitar_del_indice_borra_tambien_el_vector(): void
    {
        $this->sembrar();
        $this->vectorizar();

        $this->app->make(ContenidoRepositorio::class)->quitarDelIndice(2, 'N');

        $this->assertSame(0, $this->vectores()->countDocuments(['id' => 2]));
        $this->assertSame(2, $this->vectores()->countDocuments([]));
    }
}
