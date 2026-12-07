<?php

namespace Tests\Feature\V1;

use Illuminate\Http\UploadedFile;
use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** Comunidad en /api/v1: publicaciones, comentarios, respuestas y "me gusta". */
class ComunidadTest extends TestCase
{
    use UsaMongoDePrueba;

    private const XSS = '<img src=x onerror=alert(1)>';

    private array $a;      // autora (estudiante)
    private array $b;      // otro usuario (docente)
    private array $admin;
    private ObjectId $pub;
    private ObjectId $com;
    private ObjectId $res;
    private string $publico;

    protected function setUp(): void
    {
        parent::setUp();
        $this->publico = sys_get_temp_dir().DIRECTORY_SEPARATOR.'publico-'.uniqid();
        mkdir($this->publico);
        $this->app->usePublicPath($this->publico);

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
            'fecha' => '01/01/2026', 'horas' => '10:00:00',
            'comentarios' => [['_id' => $this->com, 'id_usuario' => $this->a['id'], 'comentarioTexto' => 'comentario', 'likes' => [], 'fecha' => '01/01/2026', 'horas' => '10:05:00']],
        ]);
        $base->selectCollection('respuesta_comentario_post')->insertOne([
            '_id' => $this->res, 'id_usuario' => $this->a['id'], 'comentarioTexto' => 'respuesta',
            'idComentario' => (string) $this->com, 'idPublicacion' => (string) $this->pub, 'fecha' => '01/01/2026', 'horas' => '10:06:00',
        ]);
    }

    protected function tearDown(): void
    {
        $this->borrar($this->publico);
        parent::tearDown();
    }

    private function borrar(string $ruta): void
    {
        foreach (glob($ruta.DIRECTORY_SEPARATOR.'*') ?: [] as $f) {
            is_dir($f) ? $this->borrar($f) : unlink($f);
        }
        @rmdir($ruta);
    }

    private function publicacion(): ?object
    {
        return MongoPrueba::base()->selectCollection('publicaciones')->findOne(['_id' => $this->pub]);
    }

    private function respuesta(): ?object
    {
        return MongoPrueba::base()->selectCollection('respuesta_comentario_post')->findOne(['_id' => $this->res]);
    }

    private function assertProblema($r, int $estado)
    {
        $r->assertStatus($estado);
        $this->assertStringStartsWith('application/problem+json', (string) $r->headers->get('Content-Type'));

        return $r;
    }

    public function test_todo_el_modulo_exige_sesion(): void
    {
        $p = (string) $this->pub;
        $c = (string) $this->com;
        foreach ([
            ['GET', '/api/v1/publicaciones'], ['POST', '/api/v1/publicaciones'], ['GET', "/api/v1/publicaciones/$p"], ['PUT', "/api/v1/publicaciones/$p"],
            ['DELETE', "/api/v1/publicaciones/$p"], ['POST', "/api/v1/publicaciones/$p/me-gusta"], ['POST', "/api/v1/publicaciones/$p/comentarios"],
            ['PUT', "/api/v1/publicaciones/$p/comentarios/$c"], ['DELETE', "/api/v1/publicaciones/$p/comentarios/$c"],
            ['POST', "/api/v1/publicaciones/$p/comentarios/$c/me-gusta"], ['POST', "/api/v1/publicaciones/$p/comentarios/$c/respuestas"],
            ['PUT', "/api/v1/comunidad/respuestas/{$this->res}"], ['DELETE', "/api/v1/comunidad/respuestas/{$this->res}"],
            ['GET', '/api/v1/comunidad/usuarios'], ['GET', '/api/v1/comunidad/total'],
        ] as [$verbo, $ruta]) {
            $this->assertProblema($this->json($verbo, $ruta), 401);
        }
    }

    // ---- Publicar y leer ----

    public function test_publicar_sanea_el_texto_y_conserva_saltos_de_linea(): void
    {
        $this->withSession($this->a)->postJson('/api/v1/publicaciones', ['detalle' => "<b>hola</b>\nmundo".self::XSS])
            ->assertCreated()->assertExactJson(['¡Su publicación fue publicada correctamente!', 1]);

        $nueva = MongoPrueba::base()->selectCollection('publicaciones')->findOne(['detalle' => "hola\nmundo"]);
        $this->assertNotNull($nueva);
        $this->assertSame('', $nueva->imagen);
        $this->assertSame($this->a['id'], (string) $nueva->id_usuario);
    }

    public function test_publicar_valida_detalle_e_imagen(): void
    {
        $h = ['Accept' => 'application/json'];
        foreach ([['detalle' => ['x']], ['detalle' => str_repeat('a', 5001)], []] as $datos) {
            $this->assertProblema($this->withSession($this->a)->postJson('/api/v1/publicaciones', $datos), 422);
        }

        $this->assertProblema($this->withSession($this->a)->post('/api/v1/publicaciones', ['detalle' => 'Hola', 'imagen' => UploadedFile::fake()->create('evil.php', 1, 'application/x-php')], $h), 422);
        $this->assertSame([], glob($this->publico.'/imagenes_comunidad/*') ?: []);

        $this->withSession($this->a)->post('/api/v1/publicaciones', ['detalle' => 'Hola', 'imagen' => UploadedFile::fake()->image('b.png')], $h)->assertCreated();
        $archivos = glob($this->publico.'/imagenes_comunidad/*');
        $this->assertCount(1, $archivos);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.png$/', basename($archivos[0]));
        $this->assertSame(basename($archivos[0]), MongoPrueba::base()->selectCollection('publicaciones')->findOne(['detalle' => 'Hola'])->imagen);
    }

    public function test_listar_trae_autor_comentarios_y_respuestas_sin_datos_privados(): void
    {
        $r = $this->withSession($this->b)->getJson('/api/v1/publicaciones')->assertOk()->assertJsonCount(1);

        $r->assertJsonPath('0.usuario.nombre', 'Usuario estudiante')
            ->assertJsonPath('0.like', false)
            ->assertJsonPath('0.comentarios.0.usuario.nombre', 'Usuario estudiante')
            ->assertJsonPath('0.comentarios.0.like_usuario', 0)
            ->assertJsonPath('0.comentarios.0.respuestas_comentario.0.comentarioTexto', 'respuesta')
            ->assertJsonPath('0.comentarios.0.respuestas_comentario.0.usuario.nombre', 'Usuario estudiante');
        $this->assertStringNotContainsString('password', $r->getContent());
        $this->assertStringNotContainsString('@prueba.test', $r->getContent());
    }

    public function test_listar_pagina_de_a_cinco_la_mas_reciente_primero(): void
    {
        $col = MongoPrueba::base()->selectCollection('publicaciones');
        for ($i = 1; $i <= 6; $i++) {
            $col->insertOne(['id_usuario' => $this->a['id'], 'detalle' => "p$i", 'imagen' => '', 'likes' => [], 'comentarios' => [], 'fecha' => '02/01/2026', 'horas' => '10:00:00']);
        }

        $p1 = $this->withSession($this->a)->getJson('/api/v1/publicaciones')->assertOk()->assertJsonCount(5);
        $p1->assertJsonPath('0.detalle', 'p6');
        $this->withSession($this->a)->getJson('/api/v1/publicaciones?pagina=2')->assertOk()->assertJsonCount(2)->assertJsonPath('1.detalle', 'original');
        $this->assertProblema($this->withSession($this->a)->getJson('/api/v1/publicaciones?pagina=abc'), 422);
        $this->assertSame(7, $this->withSession($this->a)->getJson('/api/v1/comunidad/total')->assertOk()->json());
    }

    public function test_ver_una_publicacion_y_sus_errores(): void
    {
        $this->withSession($this->a)->getJson('/api/v1/publicaciones/'.$this->pub)->assertOk()->assertJsonPath('detalle', 'original');
        $this->assertProblema($this->withSession($this->a)->getJson('/api/v1/publicaciones/zzz'), 422);
        $this->assertProblema($this->withSession($this->a)->getJson('/api/v1/publicaciones/'.new ObjectId()), 404);
    }

    public function test_los_miembros_mas_activos_solo_exponen_datos_publicos(): void
    {
        $r = $this->withSession($this->a)->getJson('/api/v1/comunidad/usuarios')->assertOk();

        $this->assertStringNotContainsString('password', $r->getContent());
        $this->assertStringNotContainsString('@prueba.test', $r->getContent());
        $this->assertSame('Usuario estudiante', $r->json('0.nombre'));
        $this->assertSame(1, $r->json('0.numeroIteraciones'));
    }

    // ---- Autoría ----

    public function test_otro_usuario_recibe_403_y_nada_cambia(): void
    {
        $p = (string) $this->pub;
        $c = (string) $this->com;
        $r = (string) $this->res;

        $this->assertProblema($this->withSession($this->b)->deleteJson("/api/v1/publicaciones/$p"), 403);
        $this->assertProblema($this->withSession($this->b)->putJson("/api/v1/publicaciones/$p", ['detalle' => 'hackeado']), 403);
        $this->assertProblema($this->withSession($this->b)->putJson("/api/v1/publicaciones/$p/comentarios/$c", ['comentarioTexto' => 'hackeado']), 403);
        $this->assertProblema($this->withSession($this->b)->deleteJson("/api/v1/publicaciones/$p/comentarios/$c"), 403);
        $this->assertProblema($this->withSession($this->b)->putJson('/api/v1/comunidad/respuestas/'.$r, ['comentarioTexto' => 'hackeado']), 403);
        $this->assertProblema($this->withSession($this->b)->deleteJson('/api/v1/comunidad/respuestas/'.$r), 403);

        $pub = $this->publicacion();
        $this->assertSame('original', $pub->detalle);
        $this->assertCount(1, $pub->comentarios);
        $this->assertSame('comentario', $pub->comentarios[0]->comentarioTexto);
        $this->assertSame('respuesta', $this->respuesta()->comentarioTexto);
    }

    public function test_la_autora_puede_editar_y_borrar_lo_suyo(): void
    {
        $p = (string) $this->pub;
        $c = (string) $this->com;
        $r = (string) $this->res;

        $this->withSession($this->a)->post("/api/v1/publicaciones/$p", ['_method' => 'PUT', 'detalle' => '<b>editado</b>'], ['Accept' => 'application/json'])
            ->assertOk()->assertExactJson(['¡Su publicación fue editada correctamente!', 1]);
        $this->assertSame('editado', $this->publicacion()->detalle);
        $this->assertTrue($this->publicacion()->editado);

        $this->withSession($this->a)->putJson("/api/v1/publicaciones/$p/comentarios/$c", ['comentarioTexto' => '<i>nuevo</i>'])->assertOk();
        $this->assertSame('nuevo', $this->publicacion()->comentarios[0]->comentarioTexto);

        $this->withSession($this->a)->putJson('/api/v1/comunidad/respuestas/'.$r, ['comentarioTexto' => 'nueva resp'])->assertOk();
        $this->assertSame('nueva resp', $this->respuesta()->comentarioTexto);

        $this->withSession($this->a)->deleteJson('/api/v1/comunidad/respuestas/'.$r)->assertOk();
        $this->assertNull($this->respuesta());

        $this->withSession($this->a)->deleteJson("/api/v1/publicaciones/$p/comentarios/$c")->assertOk();
        $this->assertCount(0, $this->publicacion()->comentarios);

        $this->withSession($this->a)->deleteJson("/api/v1/publicaciones/$p")->assertOk()->assertExactJson(['¡Se ha eliminado su publicación correctamente!', 1]);
        $this->assertNull($this->publicacion());
    }

    public function test_el_administrador_modera_y_el_dueno_de_la_publicacion_quita_comentarios_ajenos(): void
    {
        $p = (string) $this->pub;
        $c = (string) $this->com;

        // un tercero comenta y responde en la publicación de A; A (dueña) puede quitar ambos
        $this->withSession($this->b)->postJson("/api/v1/publicaciones/$p/comentarios", ['comentarioTexto' => 'de B'])->assertCreated();
        $idB = (string) $this->publicacion()->comentarios[1]['_id'];
        $this->withSession($this->b)->postJson("/api/v1/publicaciones/$p/comentarios/$c/respuestas", ['comentarioTexto' => 'resp B'])->assertCreated();
        $respB = MongoPrueba::base()->selectCollection('respuesta_comentario_post')->findOne(['comentarioTexto' => 'resp B']);

        $this->withSession($this->a)->deleteJson('/api/v1/comunidad/respuestas/'.$respB->_id)->assertOk();
        $this->withSession($this->a)->deleteJson("/api/v1/publicaciones/$p/comentarios/$idB")->assertOk();
        $this->assertCount(1, $this->publicacion()->comentarios);

        $this->withSession($this->admin)->deleteJson('/api/v1/comunidad/respuestas/'.$this->res)->assertOk();
        $this->withSession($this->admin)->deleteJson("/api/v1/publicaciones/$p")->assertOk();
        $this->assertNull($this->publicacion());
    }

    public function test_ids_mal_formados_dan_422_e_inexistentes_404(): void
    {
        $p = (string) $this->pub;
        $nuevo = (string) new ObjectId();

        foreach ([
            ['DELETE', '/api/v1/publicaciones/zzz'], ['PUT', '/api/v1/publicaciones/zzz', ['detalle' => 'x']], ['POST', '/api/v1/publicaciones/zzz/me-gusta'],
            ['DELETE', '/api/v1/publicaciones/zzz/comentarios/zzz'], ['DELETE', "/api/v1/publicaciones/$p/comentarios/zzz"], ['POST', "/api/v1/publicaciones/$p/comentarios/zzz/me-gusta"],
            ['DELETE', '/api/v1/comunidad/respuestas/zzz'], ['POST', '/api/v1/publicaciones/zzz/comentarios', ['comentarioTexto' => 'x']],
            ['POST', "/api/v1/publicaciones/$p/comentarios/zzz/respuestas", ['comentarioTexto' => 'x']],
        ] as $op) {
            $this->assertProblema($this->withSession($this->a)->json($op[0], $op[1], $op[2] ?? []), 422);
        }

        foreach ([
            ['DELETE', "/api/v1/publicaciones/$nuevo"], ['POST', "/api/v1/publicaciones/$nuevo/me-gusta"], ['DELETE', "/api/v1/publicaciones/$p/comentarios/$nuevo"],
            ['POST', "/api/v1/publicaciones/$p/comentarios/$nuevo/me-gusta"], ['DELETE', '/api/v1/comunidad/respuestas/'.$nuevo], ['POST', "/api/v1/publicaciones/$nuevo/comentarios", ['comentarioTexto' => 'x']],
        ] as $op) {
            $this->assertProblema($this->withSession($this->a)->json($op[0], $op[1], $op[2] ?? []), 404);
        }
    }

    // ---- Comentarios, respuestas y me gusta ----

    public function test_comentar_sanea_cuenta_y_avisa_al_autor(): void
    {
        $p = (string) $this->pub;

        $this->withSession($this->b)->postJson("/api/v1/publicaciones/$p/comentarios", ['comentarioTexto' => '<script>x</script>bien'])
            ->assertCreated()->assertExactJson(['¡Se ha registrado su comentario correctamente!', 1]);

        $this->assertSame('bien', $this->publicacion()->comentarios[1]->comentarioTexto);
        $this->assertSame(1, MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => 'docente@prueba.test'])->numero_comentarios);
        $noti = MongoPrueba::base()->selectCollection('notificaciones')->findOne(['id_usuario' => $this->a['id']]);
        $this->assertSame(3, $noti->tipo);
        $this->assertSame('publicacion/'.$p, $noti->ruta);

        $this->withSession($this->b)->deleteJson("/api/v1/publicaciones/$p/comentarios/".$this->publicacion()->comentarios[1]['_id'])->assertOk();
        $this->assertSame(0, MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => 'docente@prueba.test'])->numero_comentarios);

        foreach ([['comentarioTexto' => ['x']], [], ['comentarioTexto' => str_repeat('a', 5001)]] as $datos) {
            $this->assertProblema($this->withSession($this->b)->postJson("/api/v1/publicaciones/$p/comentarios", $datos), 422);
        }
    }

    public function test_responder_sanea_y_avisa(): void
    {
        $this->withSession($this->b)->postJson("/api/v1/publicaciones/{$this->pub}/comentarios/{$this->com}/respuestas", ['comentarioTexto' => '<b>hola</b>'])->assertCreated();

        $r = MongoPrueba::base()->selectCollection('respuesta_comentario_post')->findOne(['comentarioTexto' => 'hola']);
        $this->assertSame((string) $this->com, $r->idComentario);
        $this->assertSame((string) $this->pub, $r->idPublicacion);
        $this->assertSame(1, MongoPrueba::base()->selectCollection('notificaciones')->countDocuments(['id_usuario' => $this->a['id'], 'tipo' => 3]));
    }

    public function test_me_gusta_usa_la_sesion_alterna_y_avisa_una_vez(): void
    {
        $p = (string) $this->pub;

        $this->withSession($this->b)->postJson("/api/v1/publicaciones/$p/me-gusta", ['id_usuario' => $this->a['id']])->assertOk()->assertExactJson(['', 1]);
        $this->assertSame([$this->b['id']], array_map('strval', iterator_to_array($this->publicacion()->likes)));
        $this->assertSame(1, MongoPrueba::base()->selectCollection('notificaciones')->countDocuments(['id_usuario' => $this->a['id'], 'tipo' => 2]));

        $vista = $this->withSession($this->b)->getJson("/api/v1/publicaciones/$p")->assertOk();
        $vista->assertJsonPath('like', true);
        $this->assertStringContainsString('Usuario docente', $vista->json('usuarios_likes'));

        $this->withSession($this->b)->postJson("/api/v1/publicaciones/$p/me-gusta")->assertOk();
        $this->assertCount(0, $this->publicacion()->likes);
        $this->assertSame(1, MongoPrueba::base()->selectCollection('notificaciones')->countDocuments(['tipo' => 2]));
    }

    public function test_me_gusta_en_comentario_alterna(): void
    {
        $url = "/api/v1/publicaciones/{$this->pub}/comentarios/{$this->com}/me-gusta";

        $this->withSession($this->b)->postJson($url)->assertOk();
        $this->assertSame([$this->b['id']], array_map('strval', iterator_to_array($this->publicacion()->comentarios[0]->likes)));
        $this->withSession($this->b)->getJson('/api/v1/publicaciones')->assertJsonPath('0.comentarios.0.like_usuario', 1);

        $this->withSession($this->b)->postJson($url)->assertOk();
        $this->assertCount(0, $this->publicacion()->comentarios[0]->likes);
    }

    public function test_publicacion_sin_fecha_o_con_autor_inexistente_no_da_500(): void
    {
        MongoPrueba::base()->selectCollection('publicaciones')->insertOne(['id_usuario' => 'x.y(', 'detalle' => 'rara', 'likes' => ['zzz'], 'comentarios' => [['_id' => new ObjectId(), 'id_usuario' => 'zz', 'comentarioTexto' => 'c']]]);

        $this->withSession($this->a)->getJson('/api/v1/publicaciones')->assertOk();
    }

    public function test_get_en_rutas_de_escritura_da_405_y_no_borra(): void
    {
        $p = (string) $this->pub;

        $this->assertProblema($this->withSession($this->a)->getJson("/api/v1/publicaciones/$p/me-gusta"), 405);
        $this->assertProblema($this->withSession($this->a)->getJson("/api/v1/publicaciones/$p/comentarios"), 405);
        $this->assertNotNull($this->publicacion());
    }
}
