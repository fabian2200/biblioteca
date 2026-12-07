<?php

namespace Tests\Feature;

use App\Repositories\ContenidoRepositorio;
use App\Services\CatalogoService;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class BusquedaModernaTest extends TestCase
{
    use UsaMongoDePrueba;

    private function col()
    {
        return MongoPrueba::base()->selectCollection('contenido_busqueda');
    }

    private function doc(int $id, string $titulo, string $texto, string $asignatura = 'Ciencias', string $grado = '6'): array
    {
        return ['id' => $id, 'id_contenido' => $id, 'tipo_contenido' => 'N', 'titulo' => $titulo, 'contenido_texto' => $texto,
            'imagen' => '', 'modulo' => 1, 'grado' => $grado, 'asignatura' => $asignatura];
    }

    private function buscar(string $texto, int $pagina = 1, string $asignatura = 'no', string $grado = 'no'): array
    {
        return $this->app->make(CatalogoService::class)->buscar('contenido', $texto, $pagina, $asignatura, $grado, null);
    }

    private function ids(array $r): array
    {
        return array_map(fn ($x) => $x->contenido_busqueda->id, $r);
    }

    private function moderna(bool $on = true): void
    {
        config(['busqueda.moderna' => $on]);
        $this->artisan('mongo:indices')->assertExitCode(0);
        $this->artisan('busqueda:reconstruir')->assertExitCode(0);
    }

    public function test_indexar_y_quitar_mantienen_la_copia_liviana(): void
    {
        $repo = $this->app->make(ContenidoRepositorio::class);
        $repo->indexar(array_merge($this->doc(7, 'La mitosis', 'Proceso.'), ['imagen' => str_repeat('A', 1000)]));

        $liviano = MongoPrueba::base()->selectCollection('busqueda_texto')->findOne(['id' => 7]);
        $this->assertSame('La mitosis', $liviano->titulo);
        $this->assertObjectNotHasProperty('imagen', $liviano);

        $repo->quitarDelIndice(7, 'N');

        $this->assertSame(0, MongoPrueba::base()->selectCollection('busqueda_texto')->countDocuments([]));
        $this->assertSame(0, $this->col()->countDocuments([]));
    }

    public function test_reconstruir_copia_todo_sin_imagen(): void
    {
        $this->col()->insertMany([array_merge($this->doc(1, 'Uno', 'a'), ['imagen' => 'XXXX']), $this->doc(2, 'Dos', 'b')]);

        $this->artisan('busqueda:reconstruir')->expectsOutputToContain('2 documentos')->assertSuccessful();

        $this->assertSame(2, MongoPrueba::base()->selectCollection('busqueda_texto')->countDocuments([]));
    }

    public function test_con_la_bandera_el_resultado_trae_fragmento_escapado_y_sin_texto_completo(): void
    {
        $largo = str_repeat('Relleno sin importancia. ', 80);
        $this->col()->insertMany([
            $this->doc(1, 'Biología', $largo.'La mitosis divide la célula <script>alert(1)</script>. '.$largo),
        ]);
        $this->moderna();

        $r = $this->buscar('mitosis');

        $this->assertStringContainsString('<mark>mitosis</mark>', $r[0]->parrafo);
        $this->assertStringNotContainsString('<script', $r[0]->parrafo);
        $this->assertObjectNotHasProperty('contenido_texto', $r[0]->contenido_busqueda);
        $this->assertLessThan(600, strlen(json_encode($r)));
    }

    public function test_apagada_la_respuesta_conserva_el_texto_completo(): void
    {
        $this->col()->insertMany([
            $this->doc(1, 'Uno', 'La mitosis aquí.'),
            $this->doc(2, 'Dos', 'La mitosis allá.'),
            $this->doc(3, 'Tres', 'La mitosis acullá.'),
        ]);
        config(['busqueda.moderna' => false]);

        $r = $this->buscar('mitosis');

        $this->assertCount(3, $r);
        $this->assertSame('La mitosis aquí.', $r[0]->contenido_busqueda->contenido_texto);
    }

    public function test_la_imagen_sale_como_url_y_el_endpoint_la_sirve_con_cache(): void
    {
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
        $this->col()->insertMany([
            array_merge($this->doc(1, 'Con imagen', 'La mitosis.'), ['imagen' => $png]),
            array_merge($this->doc(2, 'Sin imagen', 'La mitosis.'), ['imagen' => '']),
        ]);
        $this->moderna();

        $r = $this->buscar('mitosis');
        $porId = [];
        foreach ($r as $x) {
            $porId[$x->contenido_busqueda->id] = $x->contenido_busqueda->imagen;
        }
        $this->assertSame('/api/v1/busqueda/imagen/1', $porId[1]);
        $this->assertSame('', $porId[2]);

        $respuesta = $this->get('/api/v1/busqueda/imagen/1')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('max-age=86400', $respuesta->headers->get('Cache-Control'));
        $this->assertSame(base64_decode(substr($png, strlen('data:image/png;base64,'))), $respuesta->getContent());
    }

    public function test_endpoint_de_imagen_valida_el_id_y_rechaza_lo_que_no_es_imagen(): void
    {
        $this->col()->insertMany([
            array_merge($this->doc(1, 'Sin imagen', 'x'), ['imagen' => '']),
            array_merge($this->doc(2, 'No es imagen', 'x'), ['imagen' => 'data:image/png;base64,'.base64_encode('<script>alert(1)</script>')]),
        ]);

        $this->getJson('/api/v1/busqueda/imagen/abc')->assertStatus(422);
        $this->getJson('/api/v1/busqueda/imagen/1')->assertNotFound();
        $this->getJson('/api/v1/busqueda/imagen/2')->assertNotFound();
        $this->getJson('/api/v1/busqueda/imagen/999')->assertNotFound();
    }

    public function test_el_titulo_pesa_mas_que_el_cuerpo(): void
    {
        $this->col()->insertMany([
            $this->doc(1, 'Los seres vivos', 'La mitosis es la división de la célula y la mitosis ocurre siempre.'),
            $this->doc(2, 'La mitosis', 'Proceso celular.'),
            $this->doc(3, 'Otro tema', 'Nada relacionado aquí con ese asunto.'),
        ]);
        $this->moderna();

        $this->assertSame([2, 1], $this->ids($this->buscar('mitosis')));
    }

    public function test_ignora_tildes_y_encuentra_otras_flexiones(): void
    {
        $this->col()->insertMany([
            $this->doc(1, 'Célula eucariota', 'Tiene núcleo.'),
            $this->doc(2, 'Las plantas', 'La planta produce oxígeno.'),
        ]);
        $this->moderna();

        $this->assertSame([1], $this->ids($this->buscar('celula')));
        $this->assertSame([1], $this->ids($this->buscar('CÉLULA')));
        $this->assertContains(2, $this->ids($this->buscar('planta')));
        $this->assertContains(2, $this->ids($this->buscar('plantas')));
    }

    public function test_respeta_filtros_de_asignatura_y_grado(): void
    {
        $this->col()->insertMany([
            $this->doc(1, 'Energía', 'x', 'Física', '10'),
            $this->doc(2, 'Energía', 'x', 'Química', '10'),
            $this->doc(3, 'Energía', 'x', 'Física', '11'),
        ]);
        $this->moderna();

        $this->assertSame([1], $this->ids($this->buscar('energía', 1, 'Física', '10')));
        $this->assertEqualsCanonicalizing([1, 3], $this->ids($this->buscar('energía', 1, 'Física', 'no')));
    }

    public function test_paginas_consecutivas_no_repiten_y_su_union_es_estable(): void
    {
        $lote = [];
        for ($i = 1; $i <= 25; $i++) {
            $lote[] = $this->doc($i, 'Volcán '.$i, 'El volcán expulsa lava.');
        }
        $this->col()->insertMany($lote);
        $this->moderna();

        $p1 = $this->ids($this->buscar('volcán', 1));
        $p2 = $this->ids($this->buscar('volcán', 2));
        $p3 = $this->ids($this->buscar('volcán', 3));

        $this->assertCount(10, $p1);
        $this->assertCount(10, $p2);
        $this->assertCount(5, $p3);
        $todos = array_merge($p1, $p2, $p3);
        $this->assertCount(25, array_unique($todos));
        $this->assertSame($p1, $this->ids($this->buscar('volcán', 1))); // mismo orden en cada consulta
    }

    public function test_el_total_coincide_con_lo_que_devuelven_las_paginas(): void
    {
        $lote = [];
        for ($i = 1; $i <= 12; $i++) {
            $lote[] = $this->doc($i, 'Río '.$i, 'El río desemboca en el mar.');
        }
        $this->col()->insertMany($lote);
        $this->moderna();

        $total = $this->app->make(CatalogoService::class)->total('contenido', 'río', 1, 'no', 'no');

        $this->assertSame(12, $total['numero_registros']);
        $this->assertSame(2, $total['paginas_consulta']);
    }

    public function test_operadores_de_text_se_tratan_como_texto_literal(): void
    {
        $this->col()->insertMany([
            $this->doc(1, 'Selva amazónica', 'Muchos árboles.'),
            $this->doc(2, 'Selva tropical', 'Lluvia constante.'),
        ]);
        $this->moderna();

        // «-tropical» y las comillas no excluyen ni exigen frases: se busca «selva tropical» como palabras.
        $this->assertEqualsCanonicalizing([1, 2], $this->ids($this->buscar('selva -tropical')));
        $this->assertNotEmpty($this->buscar('"selva" "amazónica"'));
    }

    public function test_sin_resultados_modernos_cae_al_camino_actual(): void
    {
        // «con» es palabra vacía en español: el índice de texto la ignora y no devuelve nada, pero el camino actual la encuentra.
        $this->col()->insertMany([
            $this->doc(1, 'Uno', 'Juego con pelota.'),
            $this->doc(2, 'Dos', 'Trabajo con material.'),
            $this->doc(3, 'Tres', 'Dibujo con colores.'),
        ]);
        $this->moderna();

        $this->assertCount(3, $this->buscar('con'));
    }

    public function test_sin_el_indice_de_texto_la_busqueda_no_falla(): void
    {
        $this->col()->insertMany([
            $this->doc(1, 'La mitosis', 'Proceso.'),
            $this->doc(2, 'Otra', 'La mitosis divide.'),
            $this->doc(3, 'Otra más', 'Sin mitosis no hay vida.'),
        ]);
        config(['busqueda.moderna' => true]); // sin mongo:indices: $text lanzaría error

        $this->assertCount(3, $this->buscar('mitosis'));
    }

    public function test_bandera_apagada_da_los_mismos_resultados_que_el_camino_actual(): void
    {
        $this->col()->insertMany([
            $this->doc(1, 'La mitosis', 'Proceso celular.'),
            $this->doc(2, 'Seres vivos', 'La mitosis divide la célula.'),
            $this->doc(3, 'La mitosis celular', 'Otro texto.'),
        ]);
        $this->artisan('mongo:indices')->assertExitCode(0);

        config(['busqueda.moderna' => false]);

        $this->assertSame([1, 3, 2], $this->ids($this->buscar('mitosis'))); // títulos primero, luego texto: orden de siempre
    }
}
