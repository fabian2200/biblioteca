<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** N5: resumen liviano de novedades (con ETag) y canal SSE opcional. */
class NovedadesTest extends TestCase
{
    use UsaMongoDePrueba;

    private array $a;     // estudiante inscrito

    private array $b;     // estudiante ajeno

    private array $d;     // docente dueño del foro

    private ObjectId $foro;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $u = MongoPrueba::sembrarUsuarios();
        $otro = ['_id' => new ObjectId, 'nombre' => 'Otro', 'correo' => 'otro@prueba.test', 'tipo_registro' => 'estudiante', 'password' => 'x'];
        MongoPrueba::base()->selectCollection('usuarios')->insertOne($otro);
        $this->a = MongoPrueba::sesion($u['estudiante'], 'estudiante');
        $this->d = MongoPrueba::sesion($u['docente'], 'docente');
        $this->b = MongoPrueba::sesion($otro, 'estudiante');
        $this->foro = new ObjectId;
        MongoPrueba::base()->selectCollection('foros')->insertOne([
            '_id' => $this->foro, 'id_profesor' => $this->d['id'], 'estudiantes' => [$this->a['id']], 'titulo' => 'Foro', 'estado' => 'Abierto',
            'comentarios' => [['_id' => new ObjectId, 'id_usuario' => $this->a['id'], 'respuesta' => 'hola', 'likes' => 0]],
        ]);
    }

    private function como(array $sesion)
    {
        return $this->withSession($sesion);
    }

    private function col(string $n)
    {
        return MongoPrueba::base()->selectCollection($n);
    }

    private function notificar(string $para, string $estado = 'cerrado'): void
    {
        $this->col('notificaciones')->insertOne(['id_estudiante' => $para, 'estado' => $estado, 'tipo' => 0, 'ruta' => 'r', 'tema' => 't']);
    }

    public function test_resumen_cuenta_solo_las_notificaciones_propias_pendientes(): void
    {
        $this->notificar($this->a['id']);
        $this->notificar($this->a['id']);
        $this->notificar($this->a['id'], 'abierto');
        $this->notificar($this->b['id']);

        $r = $this->como($this->a)->getJson('/api/v1/novedades')->assertOk();

        $this->assertSame(2, $r->json('notificaciones.pendientes'));
        $this->assertNotNull($r->json('notificaciones.ultima'));
        $this->assertNull($r->json('foro'));
        $this->assertSame('"'.$r->json('huella').'"', $r->headers->get('ETag'));
    }

    public function test_la_huella_solo_cambia_cuando_algo_cambia(): void
    {
        $h1 = $this->como($this->a)->getJson('/api/v1/novedades?foro='.$this->foro)->json('huella');
        $h2 = $this->como($this->a)->getJson('/api/v1/novedades?foro='.$this->foro)->json('huella');
        $this->assertSame($h1, $h2);

        $this->notificar($this->a['id']);
        $h3 = $this->como($this->a)->getJson('/api/v1/novedades?foro='.$this->foro)->json('huella');
        $this->assertNotSame($h2, $h3);

        $this->col('publicaciones')->insertOne(['detalle' => 'x', 'id_usuario' => $this->a['id']]);
        $h4 = $this->como($this->a)->getJson('/api/v1/novedades?foro='.$this->foro)->json('huella');
        $this->assertNotSame($h3, $h4);

        $this->col('foros')->updateOne(['_id' => $this->foro], ['$push' => ['comentarios' => ['_id' => new ObjectId, 'id_usuario' => $this->a['id'], 'respuesta' => 'otro', 'likes' => 0]]]);
        $h5 = $this->como($this->a)->getJson('/api/v1/novedades?foro='.$this->foro)->json('huella');
        $this->assertNotSame($h4, $h5);

        $com = $this->col('foros')->findOne(['_id' => $this->foro])->comentarios[0]->_id;
        $this->col('respuestas_comentarios')->insertOne(['id_comentario' => $com, 'id_usuario' => new ObjectId($this->a['id']), 'respuesta' => 'r']);
        $h6 = $this->como($this->a)->getJson('/api/v1/novedades?foro='.$this->foro)->json('huella');
        $this->assertNotSame($h5, $h6);
    }

    public function test_autorizacion_y_validacion(): void
    {
        $this->getJson('/api/v1/novedades')->assertStatus(401);
        $this->como($this->b)->getJson('/api/v1/novedades?foro='.$this->foro)->assertStatus(403);
        $this->como($this->a)->getJson('/api/v1/novedades?foro=no-es-un-id')->assertStatus(422);
        $this->como($this->a)->getJson('/api/v1/novedades?foro='.new ObjectId)->assertStatus(404);
        $this->como($this->d)->getJson('/api/v1/novedades?foro='.$this->foro)->assertOk()->assertJsonPath('foro.id', (string) $this->foro);
    }

    public function test_etag_devuelve_304_sin_cuerpo(): void
    {
        $r = $this->como($this->a)->getJson('/api/v1/novedades');
        $etag = $r->headers->get('ETag');

        $r2 = $this->como($this->a)->withHeaders(['If-None-Match' => $etag])->getJson('/api/v1/novedades');
        $r2->assertStatus(304);
        $this->assertSame('', $r2->getContent());
    }

    public function test_eventos_apagado_responde_404_y_sin_sesion_401(): void
    {
        config(['tiempo_real.sse' => false]);
        $this->como($this->a)->get('/api/v1/eventos')->assertStatus(404);
        config(['tiempo_real.sse' => true]);
        $this->flushSession();
        $this->get('/api/v1/eventos')->assertStatus(401);
    }

    public function test_eventos_envia_el_resumen_y_termina_con_retry(): void
    {
        config(['tiempo_real.sse' => true, 'tiempo_real.ventana' => 0]);
        $this->notificar($this->a['id']);

        $r = $this->como($this->a)->get('/api/v1/eventos');

        $r->assertOk();
        $this->assertStringStartsWith('text/event-stream', (string) $r->headers->get('Content-Type'));
        $cuerpo = $r->streamedContent();
        $this->assertStringContainsString("event: novedades\n", $cuerpo);
        preg_match('/data: (.+)\n/', $cuerpo, $m);
        $this->assertSame(1, json_decode($m[1], true)['notificaciones']['pendientes']);
        $this->assertStringContainsString("retry: 3000\n", $cuerpo);
        $this->assertSame(0, (int) Cache::get('tiempo_real.activos', 0), 'libera el contador al terminar');
    }

    public function test_eventos_con_el_maximo_de_conexiones_responde_503(): void
    {
        config(['tiempo_real.sse' => true, 'tiempo_real.max' => 2]);
        Cache::put('tiempo_real.activos', 2, 60);

        $r = $this->como($this->a)->get('/api/v1/eventos');

        $r->assertStatus(503);
        $this->assertSame('5', $r->headers->get('Retry-After'));
    }

    public function test_sesion_anuncia_tiempo_real_solo_con_bandera_y_sesion(): void
    {
        config(['tiempo_real.sse' => false]);
        $this->assertArrayNotHasKey('tiempo_real', $this->como($this->a)->getJson('/api/v1/sesion')->json());
        $this->flushSession();
        config(['tiempo_real.sse' => true]);
        $this->assertTrue($this->como($this->a)->getJson('/api/v1/sesion')->json('tiempo_real'));
        $this->flushSession();
        $this->assertArrayNotHasKey('tiempo_real', $this->getJson('/api/v1/sesion')->json());
    }

    private function comunidad(array $sesion): array
    {
        $r = $this->como($sesion)->getJson('/api/v1/novedades')->assertOk();

        return [$r->json('actividad'), $r->json('huella')];
    }

    public function test_los_comentarios_y_respuestas_ajenos_cambian_comunidad_y_los_propios_no(): void
    {
        $pub = new ObjectId;
        $this->col('publicaciones')->insertOne(['_id' => $pub, 'id_usuario' => $this->d['id'], 'detalle' => 'x', 'imagen' => '', 'likes' => [], 'comentarios' => []]);
        [$base, $huella] = $this->comunidad($this->a);

        $propio = ['_id' => new ObjectId, 'id_usuario' => new ObjectId($this->a['id']), 'comentarioTexto' => 'mío', 'likes' => []];
        $this->col('publicaciones')->updateOne(['_id' => $pub], ['$push' => ['comentarios' => $propio]]);
        $this->assertSame([$base, $huella], $this->comunidad($this->a), 'mi propio comentario no cambia mi resumen');

        $ajeno = ['_id' => new ObjectId, 'id_usuario' => new ObjectId($this->b['id']), 'comentarioTexto' => 'ajeno', 'likes' => []];
        $this->col('publicaciones')->updateOne(['_id' => $pub], ['$push' => ['comentarios' => $ajeno]]);
        [$n1, $h1] = $this->comunidad($this->a);
        $this->assertSame($base + 1, $n1);
        $this->assertNotSame($huella, $h1);

        $this->col('respuesta_comentario_post')->insertOne(['id_usuario' => new ObjectId($this->b['id']), 'comentarioTexto' => 'r', 'idComentario' => (string) $ajeno['_id'], 'idPublicacion' => (string) $pub]);
        [$n2, $h2] = $this->comunidad($this->a);
        $this->assertSame($n1 + 1, $n2);
        $this->assertNotSame($h1, $h2);

        $this->col('respuesta_comentario_post')->deleteMany([]);
        $this->assertSame($n1, $this->comunidad($this->a)[0], 'borrar también se nota');
    }

    public function test_con_el_servidor_de_desarrollo_de_php_el_canal_sse_se_desactiva_solo(): void
    {
        config(['tiempo_real.sse' => true, 'tiempo_real.sapi' => 'cli-server']);

        $this->como($this->a)->get('/api/v1/eventos')->assertStatus(404);
        $this->assertArrayNotHasKey('tiempo_real', $this->como($this->a)->getJson('/api/v1/sesion')->json(), 'el cliente no debe intentar SSE');

        config(['tiempo_real.sapi' => 'fpm-fcgi']);
        $this->assertTrue($this->como($this->a)->getJson('/api/v1/sesion')->json('tiempo_real'));
    }
}
