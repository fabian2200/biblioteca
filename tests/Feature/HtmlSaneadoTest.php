<?php

namespace Tests\Feature;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class HtmlSaneadoTest extends TestCase
{
    use UsaMongoDePrueba;

    private const XSS = '<img src=x onerror=alert(1)>';

    public function test_el_nombre_se_guarda_sin_html(): void
    {
        $this->postJson('/api/registrar', [
            'nombre' => self::XSS.'Ana', 'sexo' => 'F', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'x',
            'correo' => 'ana@prueba.test', 'password' => 'Clave-Ana-1', 'imagen' => '',
        ])->assertOk();

        $this->assertSame('Ana', MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => 'ana@prueba.test'])->nombre);
    }

    public function test_el_administrador_registra_nombres_sin_html(): void
    {
        $u = MongoPrueba::sembrarUsuarios();

        $this->withSession(MongoPrueba::sesion($u['administrador'], 'administrador'))->postJson('/api/registro-docente', [
            'nombre' => '<script>alert(1)</script>Luis', 'correo' => 'luis@prueba.test', 'password' => 'Clave-Luis-1', 'sexo' => 'Masculino',
            'direccion' => 'x', 'identificacion' => '1', 'telefono' => '1',
        ])->assertOk();

        $this->assertSame('Luis', MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => 'luis@prueba.test'])->nombre);
    }

    public function test_foros_descripcion_y_respuestas(): void
    {
        $u = MongoPrueba::sembrarUsuarios();
        $docente = MongoPrueba::sesion($u['docente'], 'docente');
        $est = MongoPrueba::sesion($u['estudiante'], 'estudiante');

        $this->withSession($docente)->postJson('/api/crear-foro', [
            'ids' => [$est['id']], 'titulo' => '<b>Foro</b>', 'descripcion' => '<p><b>Bien</b></p>'.self::XSS,
            'id_contenido' => 1, 'tipo_contenido' => 'N', 'ruta' => 'contenido/1/N',
        ])->assertOk();

        $foro = MongoPrueba::base()->selectCollection('foros')->findOne([]);
        $this->assertSame('Foro', $foro->titulo);
        $this->assertStringContainsString('<b>Bien</b>', $foro->descripcion);
        $this->assertStringNotContainsString('onerror', $foro->descripcion);

        $this->withSession($est)->postJson('/api/guardar-respuesta', [
            'id_foro' => (string) $foro->_id, 'respuesta' => '<p>hola</p><script>alert(1)</script>'.self::XSS,
        ])->assertOk();

        $foro = MongoPrueba::base()->selectCollection('foros')->findOne(['_id' => $foro->_id]);
        $respuesta = $foro->comentarios[0]->respuesta;
        $this->assertStringContainsString('<p>hola</p>', $respuesta);
        $this->assertStringNotContainsString('script', $respuesta);
        $this->assertStringNotContainsString('onerror', $respuesta);
    }

    public function test_publicaciones_y_comentarios_son_texto_plano_con_saltos_de_linea(): void
    {
        $u = MongoPrueba::sembrarUsuarios();
        $est = MongoPrueba::sesion($u['estudiante'], 'estudiante');

        $this->withSession($est)->postJson('/api/guardar-publicacion', ['detalle' => "<b>hola</b>\nmundo".self::XSS])->assertOk();
        $pub = MongoPrueba::base()->selectCollection('publicaciones')->findOne([]);
        $this->assertSame("hola\nmundo", $pub->detalle);

        $this->withSession($est)->postJson('/api/guardar-comentario-post', ['idPost' => (string) $pub->_id, 'comentarioTexto' => '<script>x</script>bien'])->assertOk();
        $pub = MongoPrueba::base()->selectCollection('publicaciones')->findOne(['_id' => $pub->_id]);
        $this->assertSame('bien', $pub->comentarios[0]->comentarioTexto);
    }
}
