<?php

namespace Tests\Feature;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class ComunidadAutorizacionTest extends TestCase
{
    use UsaMongoDePrueba;

    private array $a;      // autora (estudiante)
    private array $b;      // otro usuario (docente)
    private array $admin;
    private ObjectId $pub;
    private ObjectId $com;
    private ObjectId $res;

    protected function setUp(): void
    {
        parent::setUp();
        $u = MongoPrueba::sembrarUsuarios();
        $this->a = MongoPrueba::sesion($u['estudiante'], 'estudiante');
        $this->b = MongoPrueba::sesion($u['docente'], 'docente');
        $this->admin = MongoPrueba::sesion($u['administrador'], 'administrador');

        $this->pub = new ObjectId();
        $this->com = new ObjectId();
        $this->res = new ObjectId();
        $base = MongoPrueba::base();
        $base->selectCollection('publicaciones')->insertOne([
            '_id' => $this->pub, 'id_usuario' => $this->a['id'], 'detalle' => 'original', 'imagen' => '', 'likes' => [],
            'comentarios' => [['_id' => $this->com, 'id_usuario' => $this->a['id'], 'comentarioTexto' => 'comentario', 'likes' => []]],
        ]);
        $base->selectCollection('respuesta_comentario_post')->insertOne([
            '_id' => $this->res, 'id_usuario' => $this->a['id'], 'comentarioTexto' => 'respuesta',
            'idComentario' => (string) $this->com, 'idPublicacion' => (string) $this->pub,
        ]);
    }

    private function publicacion(): ?object
    {
        return MongoPrueba::base()->selectCollection('publicaciones')->findOne(['_id' => $this->pub]);
    }

    private function respuesta(): ?object
    {
        return MongoPrueba::base()->selectCollection('respuesta_comentario_post')->findOne(['_id' => $this->res]);
    }

    /** Cada operación: [método, ruta, datos]. */
    private function operaciones(): array
    {
        $p = (string) $this->pub;
        $c = (string) $this->com;
        $r = (string) $this->res;

        return [
            'eliminar-post' => ['POST', '/api/eliminar-post?id_publicacion='.$p],
            'editar-publicacion' => ['POST', '/api/editar-publicacion', ['id_publicacion' => $p, 'detalle' => 'hackeado']],
            'eliminar-comentario-post' => ['POST', "/api/eliminar-comentario-post?id_publicacion={$p}&id_comentario={$c}"],
            'editar-comentario-post' => ['POST', '/api/editar-comentario-post', ['idPublicacion' => $p, 'idComentario' => $c, 'comentarioTexto' => 'hackeado']],
            'eliminar-respuesta-comentario' => ['POST', '/api/eliminar-respuesta-comentario?id_comentario='.$r],
            'editar-respuesta-comentario-post' => ['POST', '/api/editar-respuesta-comentario-post', ['idComentario' => $r, 'comentarioTexto' => 'hackeado']],
        ];
    }

    private function ejecutar(array $op, array $sesion)
    {
        [$metodo, $ruta, $datos] = $op + [2 => []];

        return $this->withSession($sesion)->json($metodo, $ruta, $datos);
    }

    public function test_otro_usuario_recibe_403_y_nada_cambia(): void
    {
        foreach ($this->operaciones() as $nombre => $op) {
            $this->ejecutar($op, $this->b)->assertStatus(403);
        }

        $pub = $this->publicacion();
        $this->assertNotNull($pub);
        $this->assertSame('original', $pub->detalle);
        $this->assertCount(1, $pub->comentarios);
        $this->assertSame('comentario', $pub->comentarios[0]->comentarioTexto);
        $this->assertSame('respuesta', $this->respuesta()->comentarioTexto);
    }

    public function test_la_autora_puede_editar_y_borrar_lo_suyo(): void
    {
        $ops = $this->operaciones();

        $this->ejecutar($ops['editar-publicacion'], $this->a)->assertOk();
        $this->assertSame('hackeado', $this->publicacion()->detalle);

        $this->ejecutar($ops['editar-comentario-post'], $this->a)->assertOk();
        $this->assertSame('hackeado', $this->publicacion()->comentarios[0]->comentarioTexto);

        $this->ejecutar($ops['editar-respuesta-comentario-post'], $this->a)->assertOk();
        $this->assertSame('hackeado', $this->respuesta()->comentarioTexto);

        $this->ejecutar($ops['eliminar-respuesta-comentario'], $this->a)->assertOk();
        $this->assertNull($this->respuesta());

        $this->ejecutar($ops['eliminar-comentario-post'], $this->a)->assertOk();
        $this->assertCount(0, $this->publicacion()->comentarios);

        $this->ejecutar($ops['eliminar-post'], $this->a)->assertOk();
        $this->assertNull($this->publicacion());
    }

    public function test_el_administrador_puede_moderar_contenido_ajeno(): void
    {
        $ops = $this->operaciones();

        $this->ejecutar($ops['eliminar-respuesta-comentario'], $this->admin)->assertOk();
        $this->assertNull($this->respuesta());

        $this->ejecutar($ops['eliminar-post'], $this->admin)->assertOk();
        $this->assertNull($this->publicacion());
    }

    public function test_ids_mal_formados_dan_422(): void
    {
        $this->withSession($this->a)->postJson('/api/eliminar-post?id_publicacion=zzz')->assertStatus(422);
        $this->withSession($this->a)->postJson('/api/editar-publicacion', ['id_publicacion' => 'zzz', 'detalle' => 'x'])->assertStatus(422);
        $this->withSession($this->a)->postJson('/api/eliminar-comentario-post?id_publicacion=zzz&id_comentario=zzz')->assertStatus(422);
        $this->withSession($this->a)->postJson('/api/eliminar-respuesta-comentario?id_comentario=zzz')->assertStatus(422);
    }

    public function test_recurso_inexistente_responde_como_hoy(): void
    {
        $inexistente = (string) new ObjectId();

        $this->withSession($this->a)->postJson('/api/eliminar-post?id_publicacion='.$inexistente)->assertOk()->assertJsonPath('1', 0);
    }

    public function test_me_gusta_usa_la_sesion_y_no_el_cuerpo(): void
    {
        $this->withSession($this->b)->postJson('/api/me-gusta', [
            'id_publicacion' => (string) $this->pub, 'id_usuario' => $this->a['id'],
        ])->assertOk();

        $likes = array_map('strval', iterator_to_array($this->publicacion()->likes));
        $this->assertSame([$this->b['id']], $likes);
    }
}
