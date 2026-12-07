<?php

namespace Tests\Feature;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class ContenidoSanearTest extends TestCase
{
    use UsaMongoDePrueba;

    private function sembrarSucio(): void
    {
        $b = MongoPrueba::base();
        $b->selectCollection('usuarios')->insertMany([
            ['correo' => 'a@prueba.test', 'nombre' => '<img src=x onerror=alert(1)>Ana', 'tipo_registro' => 'estudiante'],
            ['correo' => 'b@prueba.test', 'nombre' => "Tom & Jerry's", 'tipo_registro' => 'estudiante'],
        ]);
        $b->selectCollection('foros')->insertOne([
            'titulo' => 'F', 'descripcion' => '<p>ok</p><script>alert(1)</script>',
            'comentarios' => [['_id' => new ObjectId(), 'id_usuario' => 'x', 'respuesta' => '<p>a</p><img src=x onerror=alert(2)>'], ['_id' => new ObjectId(), 'id_usuario' => 'y', 'respuesta' => '<p>limpia</p>']],
        ]);
        $b->selectCollection('publicaciones')->insertOne([
            'detalle' => '<b>hola</b>', 'comentarios' => [['_id' => new ObjectId(), 'comentarioTexto' => '<i>x</i>']],
        ]);
    }

    public function test_por_defecto_solo_informa(): void
    {
        $this->sembrarSucio();

        $this->artisan('contenido:sanear')->expectsOutputToContain('Documentos con HTML a sanear: 3')->assertSuccessful();

        $this->assertStringContainsString('onerror', MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => 'a@prueba.test'])->nombre);
    }

    public function test_aplicar_exige_confirmar_el_respaldo(): void
    {
        $this->sembrarSucio();

        $this->artisan('contenido:sanear', ['--aplicar' => true])->assertFailed();

        $this->assertStringContainsString('onerror', MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => 'a@prueba.test'])->nombre);
    }

    public function test_aplicar_limpia_y_es_idempotente(): void
    {
        $this->sembrarSucio();

        $this->artisan('contenido:sanear', ['--aplicar' => true, '--confirmo-respaldo' => true])
            ->expectsOutputToContain('Sanitizados: 3')->assertSuccessful();

        $b = MongoPrueba::base();
        $this->assertSame('Ana', $b->selectCollection('usuarios')->findOne(['correo' => 'a@prueba.test'])->nombre);
        $this->assertSame("Tom & Jerry's", $b->selectCollection('usuarios')->findOne(['correo' => 'b@prueba.test'])->nombre);

        $foro = $b->selectCollection('foros')->findOne([]);
        $this->assertStringNotContainsString('script', $foro->descripcion);
        $this->assertStringNotContainsString('onerror', $foro->comentarios[0]->respuesta);
        $this->assertSame('<p>limpia</p>', $foro->comentarios[1]->respuesta);

        $pub = $b->selectCollection('publicaciones')->findOne([]);
        $this->assertSame('hola', $pub->detalle);
        $this->assertSame('x', $pub->comentarios[0]->comentarioTexto);

        $this->artisan('contenido:sanear')->expectsOutputToContain('Documentos con HTML a sanear: 0')->assertSuccessful();
    }
}
