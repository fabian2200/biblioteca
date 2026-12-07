<?php

namespace Tests\Feature\V1;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** Foros y compartir contenido en /api/v1. */
class ForosTest extends TestCase
{
    use UsaMongoDePrueba;

    private const XSS = '<img src=x onerror=alert(1)>';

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
        $otroEst = ['_id' => new ObjectId(), 'nombre' => 'Otro', 'correo' => 'otro@prueba.test', 'tipo_registro' => 'estudiante', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'Mañana', 'password' => 'x'];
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

    private function assertProblema($r, int $estado)
    {
        $r->assertStatus($estado);
        $this->assertStringStartsWith('application/problem+json', (string) $r->headers->get('Content-Type'));

        return $r;
    }

    public function test_todo_el_modulo_exige_sesion_y_los_roles_docentes(): void
    {
        $f = (string) $this->foro;
        $rutas = [
            ['GET', '/api/v1/foros'], ['GET', "/api/v1/foros/$f"], ['GET', "/api/v1/foros/$f/comentarios"], ['POST', "/api/v1/foros/$f/comentarios"],
            ['PUT', "/api/v1/foros/$f/comentarios/{$this->com}"], ['DELETE', "/api/v1/foros/$f/comentarios/{$this->com}"],
            ['POST', "/api/v1/comentarios/{$this->com}/respuestas"], ['DELETE', "/api/v1/respuestas/{$this->res}"],
            ['POST', '/api/v1/foros'], ['PUT', "/api/v1/foros/$f"], ['PATCH', "/api/v1/foros/$f/estado"], ['POST', "/api/v1/foros/$f/estudiantes"],
            ['GET', '/api/v1/compartir/estudiantes'], ['POST', '/api/v1/compartir'],
        ];
        foreach ($rutas as [$verbo, $ruta]) {
            $this->assertProblema($this->json($verbo, $ruta), 401);
        }
        foreach (array_slice($rutas, 8) as [$verbo, $ruta]) {
            $this->assertProblema($this->withSession($this->a)->json($verbo, $ruta), 403);
        }
    }

    // ---- Lectura ----

    public function test_solo_los_participantes_leen_el_foro(): void
    {
        $f = (string) $this->foro;

        foreach (["/api/v1/foros/$f", "/api/v1/foros/$f/comentarios"] as $ruta) {
            $this->assertProblema($this->withSession($this->b)->getJson($ruta), 403);
            $this->withSession($this->a)->getJson($ruta)->assertOk();
            $this->withSession($this->d)->getJson($ruta)->assertOk();
            $this->withSession($this->admin)->getJson($ruta)->assertOk();
        }
    }

    public function test_el_foro_trae_profesor_comentarios_y_respuestas_sin_credenciales(): void
    {
        $r = $this->withSession($this->a)->getJson('/api/v1/foros/'.$this->foro)->assertOk();

        $r->assertJsonPath('profesor.nombre', 'Usuario docente')
            ->assertJsonPath('comentarios.0.usuario.nombre', 'Usuario estudiante')
            ->assertJsonPath('comentarios.0.respuestas.0.respuesta', 'resp')
            ->assertJsonPath('comentarios.0.respuestas.0.usuario.nombre', 'Usuario estudiante');
        $this->assertStringNotContainsString('password', $r->getContent());
        $this->assertStringNotContainsString('@prueba.test', $r->getContent());
    }

    public function test_listar_foros_como_estudiante_y_como_profesor(): void
    {
        $this->withSession($this->a)->getJson('/api/v1/foros?tipo=estudiante')->assertOk()->assertJsonCount(1)->assertJsonPath('0.profesor.nombre', 'Usuario docente');
        $this->withSession($this->b)->getJson('/api/v1/foros?tipo=estudiante')->assertOk()->assertExactJson([]);

        $r = $this->withSession($this->d)->getJson('/api/v1/foros?tipo=docente')->assertOk()->assertJsonCount(1);
        $r->assertJsonPath('0.lista_estudiantes.0.nombre', 'Usuario estudiante');
        $this->assertStringNotContainsString('password', $r->getContent());
        $this->withSession($this->d2)->getJson('/api/v1/foros')->assertOk()->assertExactJson([]);
        $this->assertProblema($this->withSession($this->d)->getJson('/api/v1/foros?tipo[]=x'), 422);
    }

    public function test_un_id_de_sesion_con_metacaracteres_no_da_500(): void
    {
        $this->withSession(['id' => 'a.b(', 'logueado' => 'ok', 'tipo_registro' => 'estudiante'])->getJson('/api/v1/foros?tipo=estudiante')->assertOk();
    }

    public function test_ids_mal_formados_o_inexistentes(): void
    {
        $this->assertProblema($this->withSession($this->a)->getJson('/api/v1/foros/zzz'), 422);
        $this->assertProblema($this->withSession($this->d)->patchJson('/api/v1/foros/zzz/estado', ['estado_actual' => 'Abierto']), 422);
        $this->assertProblema($this->withSession($this->a)->getJson('/api/v1/foros/'.new ObjectId()), 404);
        $this->assertProblema($this->withSession($this->a)->postJson('/api/v1/comentarios/zzz/respuestas', ['respuesta' => 'x']), 422);
        $this->assertProblema($this->withSession($this->a)->postJson('/api/v1/comentarios/'.new ObjectId().'/respuestas', ['respuesta' => 'x']), 404);
        $this->assertProblema($this->withSession($this->a)->deleteJson('/api/v1/respuestas/zzz'), 422);
        $this->assertProblema($this->withSession($this->a)->deleteJson("/api/v1/foros/{$this->foro}/comentarios/zzz"), 422);
        $this->assertProblema($this->withSession($this->a)->deleteJson("/api/v1/foros/{$this->foro}/comentarios/".new ObjectId()), 404);
    }

    // ---- Crear, responder, sanear ----

    private function datosForo(array $extra = []): array
    {
        return $extra + ['ids' => [$this->a['id']], 'titulo' => 'Nuevo', 'descripcion' => '<p>x</p>', 'id_contenido' => 1, 'tipo_contenido' => 'N', 'ruta' => 'contenido/1/N'];
    }

    public function test_el_docente_crea_el_foro_notifica_y_sanea_el_html(): void
    {
        $this->withSession($this->d)->postJson('/api/v1/foros', $this->datosForo(['titulo' => '<b>Mi foro</b>', 'descripcion' => '<b>Bien</b>'.self::XSS]))
            ->assertCreated();

        $foro = MongoPrueba::base()->selectCollection('foros')->findOne(['titulo' => 'Mi foro']);
        $this->assertNotNull($foro);
        $this->assertStringContainsString('<b>Bien</b>', $foro->descripcion);
        $this->assertStringNotContainsString('onerror', $foro->descripcion);
        $this->assertSame('Abierto', $foro->estado);
        $this->assertSame((string) $this->d['id'], (string) $foro->id_profesor);

        $noti = MongoPrueba::base()->selectCollection('notificaciones')->findOne(['id_estudiante' => $this->a['id']]);
        $this->assertSame(1, $noti->tipo);
        $this->assertSame('foro/'.$foro->_id, $noti->ruta_foro);
    }

    public function test_crear_foro_valida_la_entrada(): void
    {
        foreach ([
            $this->datosForo(['ids' => 'no-lista']), $this->datosForo(['ids' => ['abc']]), $this->datosForo(['titulo' => ['x']]),
            array_diff_key($this->datosForo(), ['descripcion' => 1]), [],
        ] as $datos) {
            $this->assertProblema($this->withSession($this->d)->postJson('/api/v1/foros', $datos), 422);
        }
        $this->assertSame(1, MongoPrueba::base()->selectCollection('foros')->countDocuments([]));
    }

    public function test_solo_los_participantes_responden_y_la_respuesta_se_sanea(): void
    {
        $f = (string) $this->foro;

        $this->assertProblema($this->withSession($this->b)->postJson("/api/v1/foros/$f/comentarios", ['respuesta' => 'intruso']), 403);
        $this->assertProblema($this->withSession($this->b)->postJson("/api/v1/comentarios/{$this->com}/respuestas", ['respuesta' => 'intruso']), 403);
        $this->assertCount(1, $this->foroDoc()->comentarios);

        $this->withSession($this->a)->postJson("/api/v1/foros/$f/comentarios", ['respuesta' => '<p>hola</p><script>alert(1)</script>'.self::XSS])->assertCreated();
        $nuevo = $this->foroDoc()->comentarios[1]->respuesta;
        $this->assertStringContainsString('<p>hola</p>', $nuevo);
        $this->assertStringNotContainsString('script', $nuevo);
        $this->assertStringNotContainsString('onerror', $nuevo);

        $this->assertSame(20, MongoPrueba::base()->selectCollection('notificaciones')->findOne(['id_usuario' => $this->d['id']])->tipo);

        $this->withSession($this->a)->postJson("/api/v1/comentarios/{$this->com}/respuestas", ['respuesta' => '<p>ok</p>'.self::XSS])->assertNoContent(201);
        $r = MongoPrueba::base()->selectCollection('respuestas_comentarios')->find(['respuesta' => ['$regex' => 'ok']])->toArray();
        $this->assertCount(1, $r);
        $this->assertStringNotContainsString('onerror', $r[0]->respuesta);
    }

    public function test_responder_valida_la_entrada(): void
    {
        $f = (string) $this->foro;
        $this->assertProblema($this->withSession($this->a)->postJson("/api/v1/foros/$f/comentarios", ['respuesta' => ['x']]), 422);
        $this->assertProblema($this->withSession($this->a)->postJson("/api/v1/foros/$f/comentarios", []), 422);
        $this->assertProblema($this->withSession($this->a)->postJson("/api/v1/comentarios/{$this->com}/respuestas", ['respuesta' => ['x']]), 422);
    }

    // ---- Gestión del foro ----

    public function test_solo_el_profesor_dueno_gestiona_el_foro(): void
    {
        $f = (string) $this->foro;

        $this->assertProblema($this->withSession($this->d2)->patchJson("/api/v1/foros/$f/estado", ['estado_actual' => 'Abierto']), 403);
        $this->assertProblema($this->withSession($this->d2)->putJson("/api/v1/foros/$f", ['titulo' => 'hack']), 403);
        $this->assertProblema($this->withSession($this->d2)->postJson("/api/v1/foros/$f/estudiantes", ['ids' => [['id' => $this->b['id'], 'nombre' => 'B']]]), 403);
        $this->assertSame('Abierto', $this->foroDoc()->estado);
        $this->assertSame('Foro', $this->foroDoc()->titulo);
        $this->assertCount(1, $this->foroDoc()->estudiantes);

        $this->assertSame('Estado cambiado a (<strong> Cerrado </strong>) correctamente', $this->withSession($this->d)->patchJson("/api/v1/foros/$f/estado", ['estado_actual' => 'Abierto'])->assertOk()->json());
        $this->assertSame('Cerrado', $this->foroDoc()->estado);
        $this->withSession($this->d)->patchJson("/api/v1/foros/$f/estado", ['estado_actual' => 'Cerrado'])->assertOk();
        $this->assertSame('Abierto', $this->foroDoc()->estado);
        $this->assertProblema($this->withSession($this->d)->patchJson("/api/v1/foros/$f/estado", []), 422);
    }

    public function test_agregar_estudiantes_los_inscribe_una_vez_avisa_y_escapa_los_nombres(): void
    {
        $f = (string) $this->foro;

        $r = $this->withSession($this->d)->postJson("/api/v1/foros/$f/estudiantes", ['ids' => [
            ['id' => $this->b['id'], 'nombre' => '<i>B</i>'], ['id' => $this->a['id'], 'nombre' => 'A'],
        ]])->assertOk();

        $this->assertCount(2, $this->foroDoc()->estudiantes);
        $this->assertStringContainsString('fue agregado', $r->json());
        $this->assertStringContainsString('esta registrado', $r->json());
        $this->assertStringNotContainsString('<i>B', $r->json());
        $this->assertSame(1, MongoPrueba::base()->selectCollection('notificaciones')->countDocuments(['id_estudiante' => $this->b['id'], 'tipo' => 1]));

        foreach ([[], ['ids' => []], ['ids' => [['id' => 'zzz', 'nombre' => 'x']]], ['ids' => [['id' => $this->b['id']]]]] as $datos) {
            $this->assertProblema($this->withSession($this->d)->postJson("/api/v1/foros/$f/estudiantes", $datos), 422);
        }
    }

    public function test_editar_foro_ignora_claves_no_permitidas_y_sanea(): void
    {
        $this->withSession($this->d)->putJson('/api/v1/foros/'.$this->foro, [
            'titulo' => '<b>Nuevo título</b>', 'descripcion' => '<p>d</p>'.self::XSS, 'id_profesor' => $this->d2['id'], 'estado' => 'Cerrado', 'comentarios' => [],
        ])->assertOk()->assertExactJson(['La información del foro ha sido modificada correctamente', 1]);

        $foro = $this->foroDoc();
        $this->assertSame('Nuevo título', $foro->titulo);
        $this->assertStringNotContainsString('onerror', $foro->descripcion);
        $this->assertSame($this->d['id'], $foro->id_profesor);
        $this->assertSame('Abierto', $foro->estado);
        $this->assertCount(1, $foro->comentarios);

        $this->assertProblema($this->withSession($this->d)->putJson('/api/v1/foros/'.$this->foro, ['estado' => 'Cerrado']), 422);
        $this->assertProblema($this->withSession($this->d)->putJson('/api/v1/foros/'.$this->foro, ['estudiantes' => ['zzz']]), 422);
        $this->assertProblema($this->withSession($this->d)->putJson('/api/v1/foros/'.$this->foro, ['estudiantes' => $this->b['id']]), 422);
    }

    // ---- Comentarios y respuestas ajenos ----

    public function test_respuestas_ajenas_no_se_tocan(): void
    {
        $f = (string) $this->foro;
        $c = (string) $this->com;
        $r = (string) $this->res;

        $this->assertProblema($this->withSession($this->b)->deleteJson("/api/v1/foros/$f/comentarios/$c"), 403);
        $this->assertProblema($this->withSession($this->b)->putJson("/api/v1/foros/$f/comentarios/$c", ['comentarioTexto' => 'hack']), 403);
        $this->assertProblema($this->withSession($this->b)->deleteJson('/api/v1/respuestas/'.$r), 403);
        // el profesor puede moderar (borrar) pero no reescribir lo que dijo otra persona
        $this->assertProblema($this->withSession($this->d)->putJson("/api/v1/foros/$f/comentarios/$c", ['comentarioTexto' => 'hack']), 403);
        $this->assertSame('mi respuesta', $this->foroDoc()->comentarios[0]->respuesta);
        $this->assertNotNull(MongoPrueba::base()->selectCollection('respuestas_comentarios')->findOne(['_id' => $this->res]));

        $this->withSession($this->a)->putJson("/api/v1/foros/$f/comentarios/$c", ['comentarioTexto' => '<p>editada</p>'.self::XSS])
            ->assertOk()->assertExactJson(['Comentario Modificado correctamente.', 1]);
        $this->assertStringContainsString('editada', $this->foroDoc()->comentarios[0]->respuesta);
        $this->assertStringNotContainsString('onerror', $this->foroDoc()->comentarios[0]->respuesta);

        $this->withSession($this->d)->deleteJson('/api/v1/respuestas/'.$r)->assertNoContent();
        $this->assertNull(MongoPrueba::base()->selectCollection('respuestas_comentarios')->findOne(['_id' => $this->res]));

        $this->withSession($this->d)->deleteJson("/api/v1/foros/$f/comentarios/$c")->assertOk()->assertExactJson(['¡Se ha eliminado su comentario correctamente!', 1]);
        $this->assertCount(0, $this->foroDoc()->comentarios);
    }

    public function test_el_autor_y_el_administrador_pueden_borrar_lo_suyo(): void
    {
        $this->withSession($this->a)->deleteJson('/api/v1/respuestas/'.$this->res)->assertNoContent();
        $this->withSession($this->admin)->deleteJson("/api/v1/foros/{$this->foro}/comentarios/{$this->com}")->assertOk();
        $this->assertCount(0, $this->foroDoc()->comentarios);
    }

    // ---- Compartir ----

    public function test_estudiantes_para_compartir_filtra_y_no_expone_credenciales(): void
    {
        $r = $this->withSession($this->d)->getJson('/api/v1/compartir/estudiantes?grado=6&grupo=A&jornada=Mañana')->assertOk()->assertJsonCount(1);
        $r->assertJsonPath('0.nombre', 'Otro');
        $this->assertStringNotContainsString('password', $r->getContent());
        $this->assertStringNotContainsString('@prueba.test', $r->getContent());

        $this->withSession($this->d)->getJson('/api/v1/compartir/estudiantes?grado=7&grupo=A&jornada=Mañana')->assertOk()->assertExactJson([]);
        foreach (['', '?grado=6', '?grado[]=6&grupo=A&jornada=x'] as $consulta) {
            $this->assertProblema($this->withSession($this->d)->getJson('/api/v1/compartir/estudiantes'.$consulta), 422);
        }
    }

    public function test_compartir_contenido_crea_la_recomendacion_y_avisa(): void
    {
        $this->withSession($this->d)->postJson('/api/v1/compartir', ['ids' => [$this->a['id'], $this->b['id']], 'titulo' => 'Lectura', 'ruta' => 'contenido/1/N'])->assertCreated();

        $rec = MongoPrueba::base()->selectCollection('recomendaciones')->findOne([]);
        $this->assertSame('Lectura', $rec->titulo);
        $this->assertSame($this->d['id'], (string) $rec->id_profesor);
        $this->assertSame(2, MongoPrueba::base()->selectCollection('notificaciones')->countDocuments(['tipo' => 0]));

        // recibida por el estudiante y enviada por el docente
        $this->withSession($this->a)->getJson('/api/v1/recomendaciones/recibidas')->assertOk()->assertJsonCount(1)->assertJsonPath('0.profesor.nombre', 'Usuario docente');
        $this->withSession($this->d)->getJson('/api/v1/recomendaciones/enviadas')->assertOk()->assertJsonCount(1);
    }

    public function test_compartir_contenido_sin_parametros_da_422_no_500(): void
    {
        foreach ([[], ['ids' => [$this->a['id']]], ['ids' => [], 'titulo' => 't', 'ruta' => 'r'], ['ids' => ['zzz'], 'titulo' => 't', 'ruta' => 'r'], ['ids' => $this->a['id'], 'titulo' => 't', 'ruta' => 'r']] as $datos) {
            $this->assertProblema($this->withSession($this->d)->postJson('/api/v1/compartir', $datos), 422);
        }
        $this->assertSame(0, MongoPrueba::base()->selectCollection('recomendaciones')->countDocuments([]));
        $this->assertStringContainsString('identificador de estudiante', $this->withSession($this->d)->postJson('/api/v1/compartir', ['ids' => ['zzz'], 'titulo' => 't', 'ruta' => 'r'])->json('detail'));
    }
}
