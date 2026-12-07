<?php

namespace Tests\Feature;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class ForosAutorizacionTest extends TestCase
{
    use UsaMongoDePrueba;

    private array $a;        // estudiante participante
    private array $b;        // estudiante ajeno al foro
    private array $d;        // docente dueño del foro
    private array $d2;       // otro docente
    private array $admin;
    private ObjectId $foro;
    private ObjectId $com;
    private ObjectId $res;

    protected function setUp(): void
    {
        parent::setUp();
        $u = MongoPrueba::sembrarUsuarios();
        $usuarios = MongoPrueba::base()->selectCollection('usuarios');
        $otroEst = ['_id' => new ObjectId(), 'nombre' => 'Otro', 'correo' => 'otro@prueba.test', 'tipo_registro' => 'estudiante'];
        $otroDoc = ['_id' => new ObjectId(), 'nombre' => 'Otro docente', 'correo' => 'otrodoc@prueba.test', 'tipo_registro' => 'docente'];
        $usuarios->insertMany([$otroEst, $otroDoc]);

        $this->a = MongoPrueba::sesion($u['estudiante'], 'estudiante');
        $this->d = MongoPrueba::sesion($u['docente'], 'docente');
        $this->admin = MongoPrueba::sesion($u['administrador'], 'administrador');
        $this->b = MongoPrueba::sesion($otroEst, 'estudiante');
        $this->d2 = MongoPrueba::sesion($otroDoc, 'docente');

        $this->foro = new ObjectId();
        $this->com = new ObjectId();
        $this->res = new ObjectId();
        $base = MongoPrueba::base();
        $base->selectCollection('foros')->insertOne([
            '_id' => $this->foro, 'id_profesor' => $this->d['id'], 'estudiantes' => [$this->a['id']],
            'titulo' => 'Foro', 'descripcion' => 'desc', 'ruta' => 'contenido/1/N', 'estado' => 'Abierto',
            'fecha' => '01/01/2026', 'horas' => '10:00:00',
            'comentarios' => [['_id' => $this->com, 'id_usuario' => $this->a['id'], 'respuesta' => 'mi respuesta', 'likes' => 0,
                'fecha' => '01/01/2026', 'horas' => '10:00:00']],
        ]);
        $base->selectCollection('respuestas_comentarios')->insertOne([
            '_id' => $this->res, 'id_comentario' => $this->com, 'id_usuario' => $this->a['id'], 'respuesta' => 'resp',
            'fecha' => '01/01/2026', 'horas' => '10:00:00',
        ]);
    }

    private function foroDoc(): object
    {
        return MongoPrueba::base()->selectCollection('foros')->findOne(['_id' => $this->foro]);
    }

    private function resp(): ?object
    {
        return MongoPrueba::base()->selectCollection('respuestas_comentarios')->findOne(['_id' => $this->res]);
    }

    public function test_solo_los_participantes_leen_el_foro(): void
    {
        $f = (string) $this->foro;

        foreach (['/api/foro?id='.$f, '/api/comentarios-foro?id='.$f] as $ruta) {
            $this->withSession($this->b)->getJson($ruta)->assertStatus(403);
            $this->withSession($this->a)->getJson($ruta)->assertOk();
            $this->withSession($this->d)->getJson($ruta)->assertOk();
            $this->withSession($this->admin)->getJson($ruta)->assertOk();
        }
    }

    public function test_solo_los_participantes_responden(): void
    {
        $f = (string) $this->foro;

        $this->withSession($this->b)->postJson('/api/guardar-respuesta', ['id_foro' => $f, 'respuesta' => 'intruso'])->assertStatus(403);
        $this->withSession($this->b)->postJson('/api/guardar-respuesta-comentario', ['id_comentario' => (string) $this->com, 'respuesta' => 'intruso'])->assertStatus(403);
        $this->assertCount(1, $this->foroDoc()->comentarios);

        $this->withSession($this->a)->postJson('/api/guardar-respuesta', ['id_foro' => $f, 'respuesta' => 'ok'])->assertOk();
        $this->assertCount(2, $this->foroDoc()->comentarios);
    }

    public function test_solo_el_profesor_dueno_gestiona_el_foro(): void
    {
        $f = (string) $this->foro;

        $this->withSession($this->d2)->postJson("/api/cambiar-estado?id={$f}&estado_actual=Abierto")->assertStatus(403);
        $this->withSession($this->d2)->postJson('/api/editar-info-foro', ['id_foro_editar' => $f, 'info_foro' => ['titulo' => 'hack']])->assertStatus(403);
        $this->withSession($this->d2)->postJson('/api/editar-foro', ['id_foro' => $f, 'ids' => [['id' => $this->b['id'], 'nombre' => 'B']]])->assertStatus(403);
        $this->assertSame('Abierto', $this->foroDoc()->estado);
        $this->assertSame('Foro', $this->foroDoc()->titulo);
        $this->assertCount(1, $this->foroDoc()->estudiantes);

        $this->withSession($this->d)->postJson("/api/cambiar-estado?id={$f}&estado_actual=Abierto")->assertOk();
        $this->assertSame('Cerrado', $this->foroDoc()->estado);

        $this->withSession($this->d)->postJson('/api/editar-foro', ['id_foro' => $f, 'ids' => [['id' => $this->b['id'], 'nombre' => 'B']]])->assertOk();
        $this->assertCount(2, $this->foroDoc()->estudiantes);
    }

    public function test_info_foro_ignora_claves_no_permitidas(): void
    {
        $this->withSession($this->d)->postJson('/api/editar-info-foro', [
            'id_foro_editar' => (string) $this->foro,
            'info_foro' => ['titulo' => 'Nuevo título', 'id_profesor' => $this->d2['id'], 'estado' => 'Cerrado', 'comentarios' => []],
        ])->assertOk();

        $foro = $this->foroDoc();
        $this->assertSame('Nuevo título', $foro->titulo);
        $this->assertSame($this->d['id'], $foro->id_profesor);
        $this->assertSame('Abierto', $foro->estado);
        $this->assertCount(1, $foro->comentarios);
    }

    public function test_respuestas_ajenas_no_se_tocan(): void
    {
        $f = (string) $this->foro;
        $c = (string) $this->com;
        $r = (string) $this->res;

        $this->withSession($this->b)->postJson("/api/eliminar-respuesta-foro?id_foro={$f}&id={$c}")->assertStatus(403);
        $this->withSession($this->b)->postJson('/api/editar-respuesta-foro', ['id_foro' => $f, 'id' => $c, 'comentarioTexto' => 'hack'])->assertStatus(403);
        $this->withSession($this->b)->postJson('/api/eliminar-respuesta?id='.$r)->assertStatus(403);
        // el profesor puede moderar (borrar) pero no reescribir lo que dijo otra persona
        $this->withSession($this->d)->postJson('/api/editar-respuesta-foro', ['id_foro' => $f, 'id' => $c, 'comentarioTexto' => 'hack'])->assertStatus(403);

        $this->assertSame('mi respuesta', $this->foroDoc()->comentarios[0]->respuesta);
        $this->assertNotNull($this->resp());

        $this->withSession($this->a)->postJson('/api/editar-respuesta-foro', ['id_foro' => $f, 'id' => $c, 'comentarioTexto' => 'editada'])->assertOk();
        $this->assertSame('editada', $this->foroDoc()->comentarios[0]->respuesta);

        $this->withSession($this->d)->postJson('/api/eliminar-respuesta?id='.$r)->assertOk();
        $this->assertNull($this->resp());

        $this->withSession($this->d)->postJson("/api/eliminar-respuesta-foro?id_foro={$f}&id={$c}")->assertOk();
        $this->assertCount(0, $this->foroDoc()->comentarios);
    }

    public function test_ids_mal_formados_o_inexistentes(): void
    {
        $this->withSession($this->a)->getJson('/api/foro?id=zzz')->assertStatus(422);
        $this->withSession($this->d)->postJson('/api/cambiar-estado?id=zzz&estado_actual=Abierto')->assertStatus(422);
        $this->withSession($this->a)->getJson('/api/foro?id='.(new ObjectId()))->assertStatus(404);
    }
}
