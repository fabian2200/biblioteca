<?php

namespace Tests\Feature;

use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class CorrectorApiTest extends TestCase
{
    use UsaMongoDePrueba;

    private string $ruta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ruta = sys_get_temp_dir().DIRECTORY_SEPARATOR.'corrector_api_'.bin2hex(random_bytes(4)).'.sqlite';
        config(['busqueda.corrector_indice' => $this->ruta]);
    }

    protected function tearDown(): void
    {
        @unlink($this->ruta);
        parent::tearDown();
    }

    private function construir(): void
    {
        MongoPrueba::base()->selectCollection('palabras')->insertMany([['palabra' => 'célula'], ['palabra' => 'planeta'], ['palabra' => 'sol']]);
        MongoPrueba::base()->selectCollection('contenido_busqueda')->insertOne([
            'id' => 1, 'titulo' => 'La mitosis', 'contenido_texto' => 'La mitosis divide la célula. La mitosis es un proceso.', 'imagen' => '',
        ]);
        $this->artisan('corrector:construir')->expectsOutputToContain('palabras')->assertSuccessful();
    }

    public function test_apagado_responde_404(): void
    {
        config(['busqueda.corrector' => false]);

        $this->postJson('/api/v1/corregir', ['texto' => 'selula'])->assertNotFound();
    }

    public function test_sin_indice_responde_503_como_problem_json(): void
    {
        config(['busqueda.corrector' => true]);

        $r = $this->postJson('/api/v1/corregir', ['texto' => 'selula'])->assertStatus(503);

        $this->assertStringContainsString('application/problem+json', $r->headers->get('Content-Type'));
    }

    public function test_corrige_con_el_indice_construido_desde_mongo(): void
    {
        config(['busqueda.corrector' => true]);
        $this->construir();

        $this->postJson('/api/v1/corregir', ['texto' => 'la selula y la mitosiss'])
            ->assertOk()
            ->assertJsonPath('texto_corregido', 'la célula y la mitosis')
            ->assertJsonPath('cambios.0.original', 'selula')
            ->assertJsonPath('cambios.0.aplicado', true);
    }

    public function test_el_vocabulario_del_catalogo_gana_los_empates(): void
    {
        config(['busqueda.corrector' => true]);
        $this->construir();

        // «mitosis» aparece 3 veces en el catálogo: «mitosos» tiene un único candidato claro.
        $this->postJson('/api/v1/corregir', ['texto' => 'mitosos'])->assertOk()->assertJsonPath('texto_corregido', 'mitosis');
    }

    public function test_reconstruir_es_idempotente(): void
    {
        config(['busqueda.corrector' => true]);
        $this->construir();
        $this->artisan('corrector:construir')->assertSuccessful();

        $this->postJson('/api/v1/corregir', ['texto' => 'selula'])->assertOk()->assertJsonPath('texto_corregido', 'célula');
    }

    public function test_valida_la_entrada(): void
    {
        config(['busqueda.corrector' => true]);
        $this->construir();

        $this->postJson('/api/v1/corregir', [])->assertStatus(422);
        $this->postJson('/api/v1/corregir', ['texto' => ['$ne' => '']])->assertStatus(422);
        $this->postJson('/api/v1/corregir', ['texto' => str_repeat('a', 201)])->assertStatus(422);
        $this->postJson('/api/v1/corregir', ['texto' => implode(' ', array_fill(0, 13, 'casa'))])->assertStatus(422);
        $this->postJson('/api/v1/corregir', ['texto' => implode(' ', array_fill(0, 12, 'casa'))])->assertOk();
    }
}
