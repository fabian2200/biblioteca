<?php

namespace Tests\Feature\V1;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** Biblioteca personal en /api/v1: favoritos, apuntes, historial, notificaciones y recomendaciones. */
class BibliotecaPersonalTest extends TestCase
{
    use UsaMongoDePrueba;

    private array $a;       // estudiante dueño

    private array $b;       // otro estudiante

    private array $docente;

    private array $admin;

    private array $uA;

    private array $uB;

    private array $uDocente;

    protected function setUp(): void
    {
        parent::setUp();
        $u = MongoPrueba::sembrarUsuarios();
        $otro = ['_id' => new ObjectId, 'nombre' => 'Otro', 'correo' => 'otro@prueba.test', 'tipo_registro' => 'estudiante'];
        MongoPrueba::base()->selectCollection('usuarios')->insertOne($otro);

        $this->uA = $u['estudiante'];
        $this->uB = $otro;
        $this->uDocente = $u['docente'];
        $this->a = MongoPrueba::sesion($u['estudiante'], 'estudiante');
        $this->b = MongoPrueba::sesion($otro, 'estudiante');
        $this->docente = MongoPrueba::sesion($u['docente'], 'docente');
        $this->admin = MongoPrueba::sesion($u['administrador'], 'administrador');
    }

    private function col(string $nombre)
    {
        return MongoPrueba::base()->selectCollection($nombre);
    }

    private function assertProblema($r, int $estado)
    {
        $r->assertStatus($estado);
        $this->assertStringStartsWith('application/problem+json', (string) $r->headers->get('Content-Type'));

        return $r;
    }

    public function test_todo_el_modulo_exige_sesion(): void
    {
        foreach ([
            ['GET', '/api/v1/favoritos'], ['POST', '/api/v1/favoritos'], ['GET', '/api/v1/favoritos/1'], ['DELETE', '/api/v1/favoritos/1'],
            ['DELETE', '/api/v1/favoritos'], ['GET', '/api/v1/apuntes'], ['POST', '/api/v1/apuntes'], ['DELETE', '/api/v1/apuntes/'.new ObjectId],
            ['POST', '/api/v1/apuntes/pdf'], ['GET', '/api/v1/historial'], ['DELETE', '/api/v1/historial'], ['DELETE', '/api/v1/historial/busquedas'],
            ['GET', '/api/v1/notificaciones'], ['POST', '/api/v1/notificaciones/'.new ObjectId.'/leida'],
            ['GET', '/api/v1/recomendaciones/recibidas'], ['GET', '/api/v1/recomendaciones/enviadas'],
        ] as [$verbo, $ruta]) {
            $this->assertProblema($this->json($verbo, $ruta), 401);
        }
    }

    public function test_un_id_de_sesion_con_metacaracteres_no_da_500(): void
    {
        $s = ['id' => 'a.b(', 'logueado' => 'ok', 'tipo_registro' => 'estudiante'];

        foreach (['/api/v1/favoritos', '/api/v1/apuntes', '/api/v1/historial', '/api/v1/notificaciones', '/api/v1/recomendaciones/recibidas?texto=todo'] as $ruta) {
            $this->withSession($s)->getJson($ruta)->assertOk();
        }
    }

    // ---- Favoritos ----

    public function test_favoritos_agregar_verificar_listar_y_quitar(): void
    {
        $this->withSession($this->a)->getJson('/api/v1/favoritos/7')->assertOk()->assertContent('false');

        $this->withSession($this->a)->postJson('/api/v1/favoritos', ['id' => 7, 'titulo' => 'Célula', 'ruta' => 'contenido/7/N'])
            ->assertCreated()->assertExactJson(['¡Agregado a favoritos correctamente!', 1]);

        $this->withSession($this->a)->getJson('/api/v1/favoritos/7')->assertOk()->assertContent('true');
        $this->withSession($this->b)->getJson('/api/v1/favoritos/7')->assertOk()->assertContent('false');
        $this->withSession($this->a)->getJson('/api/v1/favoritos')->assertOk()->assertJsonCount(1)->assertJsonPath('0.titulo', 'Célula');
        $this->withSession($this->a)->getJson('/api/v1/favoritos?texto=lul')->assertOk()->assertJsonCount(1);
        $this->withSession($this->a)->getJson('/api/v1/favoritos?texto=zzz')->assertOk()->assertExactJson([]);

        $this->assertSame('¡Eliminado de mis favoritos correctamente!', $this->withSession($this->a)->deleteJson('/api/v1/favoritos/7')->assertOk()->json());
        $this->assertSame(0, $this->col('favoritos')->countDocuments([]));
    }

    public function test_agregar_dos_veces_el_mismo_favorito_no_lo_duplica(): void
    {
        foreach ([1, 2] as $_) {
            $this->withSession($this->a)->postJson('/api/v1/favoritos', ['id' => 7, 'titulo' => 'T', 'ruta' => 'r'])->assertCreated();
        }

        $this->assertSame(1, $this->col('favoritos')->countDocuments([]));
    }

    public function test_favoritos_valida_la_entrada(): void
    {
        foreach ([[], ['id' => 'abc', 'titulo' => 't', 'ruta' => 'r'], ['id' => 1, 'titulo' => ['x'], 'ruta' => 'r'], ['id' => 1, 'ruta' => 'r']] as $datos) {
            $this->assertProblema($this->withSession($this->a)->postJson('/api/v1/favoritos', $datos), 422);
        }
        $this->assertProblema($this->withSession($this->a)->getJson('/api/v1/favoritos/abc'), 422);
        $this->assertProblema($this->withSession($this->a)->getJson('/api/v1/favoritos?texto[]=x'), 422);
        $this->assertSame(0, $this->col('favoritos')->countDocuments([]));
    }

    public function test_quitar_un_favorito_ajeno_no_hace_nada(): void
    {
        $this->col('favoritos')->insertOne(['id_usuario' => new ObjectId($this->a['id']), 'id_contenido' => 1, 'titulo' => 'f']);

        $this->withSession($this->b)->deleteJson('/api/v1/favoritos/1')->assertOk();

        $this->assertSame(1, $this->col('favoritos')->countDocuments([]));
    }

    public function test_eliminar_favoritos_en_lote_solo_borra_los_propios_y_valida(): void
    {
        $deA = $this->col('favoritos')->insertOne(['id_usuario' => new ObjectId($this->a['id']), 'id_contenido' => 1, 'titulo' => 'a'])->getInsertedId();
        $deB = $this->col('favoritos')->insertOne(['id_usuario' => new ObjectId($this->b['id']), 'id_contenido' => 2, 'titulo' => 'b'])->getInsertedId();

        // Intentar borrar el favorito de otro por su _id no tiene efecto.
        $this->assertSame('Se eliminaron 0 favoritos.', $this->withSession($this->a)->deleteJson('/api/v1/favoritos', ['ids_eliminar' => [(string) $deB]])
            ->assertOk()->json());
        $this->assertSame(2, $this->col('favoritos')->countDocuments([]));

        $this->assertSame('Se eliminaron 1 favoritos.', $this->withSession($this->a)->deleteJson('/api/v1/favoritos', ['ids_eliminar' => [(string) $deA]])
            ->assertOk()->json());

        $this->assertProblema($this->withSession($this->a)->deleteJson('/api/v1/favoritos', []), 422);
        $this->assertProblema($this->withSession($this->a)->deleteJson('/api/v1/favoritos', ['ids_eliminar' => ['zzz']]), 422);
        $this->assertProblema($this->withSession($this->a)->deleteJson('/api/v1/favoritos', ['ids_eliminar' => 'no-es-lista']), 422);

        $this->withSession($this->b)->deleteJson('/api/v1/favoritos', ['tipo_borrado' => 'todo'])->assertOk();
        $this->assertSame(0, $this->col('favoritos')->countDocuments(['id_usuario' => new ObjectId($this->b['id'])]));
    }

    // ---- Apuntes ----

    private function apunte(array $extra = []): array
    {
        return $extra + ['id_contenido' => 1, 'tipo_contenido' => 'N', 'titulo' => 'Mi apunte', 'data' => '<p>x</p>', 'ruta' => 'contenido/1/N'];
    }

    public function test_apuntes_guardar_listar_y_actualizar_sin_duplicar(): void
    {
        $this->withSession($this->a)->postJson('/api/v1/apuntes', $this->apunte())
            ->assertOk()->assertExactJson(['mensaje' => '¡Tus apuntes se han guardado correctamente!', 'estado' => 1]);
        $this->withSession($this->a)->postJson('/api/v1/apuntes', $this->apunte(['titulo' => 'Nuevo título']))->assertOk();

        $lista = $this->withSession($this->a)->getJson('/api/v1/apuntes')->assertOk()->assertJsonCount(1);
        $lista->assertJsonPath('0.titulo', 'Nuevo título');
        $this->withSession($this->b)->getJson('/api/v1/apuntes')->assertOk()->assertExactJson([]);
    }

    public function test_guardar_apunte_no_secuestra_el_de_otro(): void
    {
        $this->col('apuntes')->insertOne(['id_usuario' => $this->a['id'], 'id_contenido' => 1, 'tipo_contenido' => 'N', 'titulo' => 'de A', 'data' => 'a']);

        $this->withSession($this->b)->postJson('/api/v1/apuntes', $this->apunte(['titulo' => 'de B', 'data' => 'b']))->assertOk();

        $this->assertSame('de A', $this->col('apuntes')->findOne(['id_usuario' => $this->a['id']])->titulo);
        $this->assertNotNull($this->col('apuntes')->findOne(['id_usuario' => new ObjectId($this->b['id'])]) ?? $this->col('apuntes')->findOne(['id_usuario' => $this->b['id']]));
    }

    public function test_el_limite_de_diez_apuntes_da_409_y_no_bloquea_actualizar(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->withSession($this->a)->postJson('/api/v1/apuntes', $this->apunte(['id_contenido' => $i]))->assertOk();
        }

        $this->assertProblema($this->withSession($this->a)->postJson('/api/v1/apuntes', $this->apunte(['id_contenido' => 11])), 409)
            ->assertJsonPath('detail', '¡La cantidad maxima de apuntes que puedes guardar es (10)!');
        $this->withSession($this->a)->postJson('/api/v1/apuntes', $this->apunte(['id_contenido' => 3, 'titulo' => 'editado']))->assertOk();
    }

    public function test_guardar_apunte_valida_la_entrada(): void
    {
        foreach ([[], $this->apunte(['id_contenido' => 'x']), $this->apunte(['titulo' => ['a']]), $this->apunte(['data' => ['a']]), $this->apunte(['tipo_contenido' => ''])] as $datos) {
            $this->assertProblema($this->withSession($this->a)->postJson('/api/v1/apuntes', $datos), 422);
        }
        $this->assertSame(0, $this->col('apuntes')->countDocuments([]));
    }

    public function test_apuntes_solo_los_borra_su_dueno(): void
    {
        $id = new ObjectId;
        $this->col('apuntes')->insertOne(['_id' => $id, 'id_usuario' => $this->a['id'], 'id_contenido' => 1, 'tipo_contenido' => 'N', 'titulo' => 't']);

        $this->withSession($this->a)->getJson('/api/v1/apuntes/'.$id)->assertStatus(405);   // GET nunca borra
        $this->assertProblema($this->withSession($this->b)->deleteJson('/api/v1/apuntes/'.$id), 403);
        $this->assertProblema($this->withSession($this->admin)->deleteJson('/api/v1/apuntes/'.$id), 403);   // ni el administrador
        $this->assertNotNull($this->col('apuntes')->findOne(['_id' => $id]));

        $this->withSession($this->a)->deleteJson('/api/v1/apuntes/'.$id)->assertNoContent();
        $this->assertNull($this->col('apuntes')->findOne(['_id' => $id]));

        $this->assertProblema($this->withSession($this->a)->deleteJson('/api/v1/apuntes/zzz'), 422);
        $this->assertProblema($this->withSession($this->a)->deleteJson('/api/v1/apuntes/'.new ObjectId), 404);
    }

    public function test_exportar_pdf_de_apunte_ajeno_o_inexistente_se_rechaza(): void
    {
        $id = new ObjectId;
        $this->col('apuntes')->insertOne(['_id' => $id, 'id_usuario' => $this->a['id'], 'id_contenido' => 1, 'tipo_contenido' => 'N', 'titulo' => 't', 'data' => '<p>x</p>']);

        $this->assertProblema($this->withSession($this->b)->postJson('/api/v1/apuntes/pdf', ['id' => (string) $id, 'titulo' => 't']), 403);
        $this->assertProblema($this->withSession($this->a)->postJson('/api/v1/apuntes/pdf', ['id' => (string) new ObjectId, 'titulo' => 't']), 404);
        $this->assertProblema($this->withSession($this->a)->postJson('/api/v1/apuntes/pdf', ['id' => 'zzz', 'titulo' => 't']), 422);
        $this->assertProblema($this->withSession($this->a)->postJson('/api/v1/apuntes/pdf', ['titulo' => 't']), 422);
    }

    public function test_exportar_pdf_propio_devuelve_el_nombre_del_archivo(): void
    {
        $id = new ObjectId;
        $this->col('apuntes')->insertOne(['_id' => $id, 'id_usuario' => $this->a['id'], 'id_contenido' => 1, 'tipo_contenido' => 'N', 'titulo' => 't', 'data' => '<p>x</p>']);

        $r = $this->withSession($this->a)->postJson('/api/v1/apuntes/pdf', ['id' => (string) $id, 'titulo' => 'Mi PDF'])->assertOk();

        $archivo = storage_path('app/apuntes-pdf/'.$r->json());
        $this->assertMatchesRegularExpression('/^apunte_'.$this->a['id'].'_[0-9a-f-]{36}\.pdf$/', $r->json());
        $this->assertFileExists($archivo);
        @unlink($archivo);
    }

    // ---- Historial ----

    private function busqueda(array $usuario, string $texto, string $fecha, string $dia = 'lunes'): ObjectId
    {
        return $this->col('busquedas')->insertOne([
            'id_usuario' => new ObjectId($usuario['id']), 'texto_busqueda' => $texto, 'ruta' => 'r', 'dia' => $dia, 'fecha' => $fecha, 'hora' => '10:00:00',
        ])->getInsertedId();
    }

    public function test_historial_agrupa_por_dia_filtra_y_trata_el_texto_como_literal(): void
    {
        $hoy = date('Y-m-d');
        $this->busqueda($this->a, 'célula', $hoy, 'hoy');
        $this->busqueda($this->a, 'átomo', $hoy, 'hoy');
        $this->busqueda($this->b, 'ajena', $hoy, 'hoy');

        $r = $this->withSession($this->a)->getJson('/api/v1/historial')->assertOk()->assertJsonCount(1);
        $r->assertJsonPath('0.cantidad', 2)->assertJsonCount(2, '0.busquedas_dia');

        $this->withSession($this->a)->getJson('/api/v1/historial?texto=lul')->assertOk()->assertJsonPath('0.cantidad', 1);
        $this->withSession($this->a)->getJson('/api/v1/historial?texto=(')->assertOk()->assertExactJson([]);
        $this->assertProblema($this->withSession($this->a)->getJson('/api/v1/historial?texto[]=x'), 422);
    }

    public function test_borrar_historial_por_periodo_solo_toca_lo_propio(): void
    {
        $hoy = date('Y-m-d');
        $hace3 = date('Y-m-d', strtotime('-3 days'));
        $hace30 = date('Y-m-d', strtotime('-30 days'));
        $this->busqueda($this->a, 'hoy', $hoy);
        $this->busqueda($this->a, 'tres', $hace3);
        $this->busqueda($this->a, 'treinta', $hace30);
        $this->busqueda($this->b, 'ajena', $hoy);

        $this->assertSame(1, $this->withSession($this->a)->deleteJson('/api/v1/historial?tipo=1')->assertOk()->json());
        $this->assertSame(1, $this->withSession($this->a)->deleteJson('/api/v1/historial?tipo=2')->assertOk()->json());
        $this->assertSame(1, $this->col('busquedas')->countDocuments(['id_usuario' => new ObjectId($this->a['id'])]));
        $this->assertSame(1, $this->withSession($this->a)->deleteJson('/api/v1/historial?tipo=3')->assertOk()->json());
        $this->assertSame(1, $this->col('busquedas')->countDocuments([]));
    }

    public function test_borrar_historial_exige_un_tipo_valido(): void
    {
        $this->busqueda($this->a, 'x', date('Y-m-d'));

        foreach (['', '0', '9', 'todo'] as $tipo) {
            $this->assertProblema($this->withSession($this->a)->deleteJson('/api/v1/historial?tipo='.$tipo), 422);
        }
        $this->assertProblema($this->withSession($this->a)->deleteJson('/api/v1/historial'), 422);
        $this->assertSame(1, $this->col('busquedas')->countDocuments([]));
    }

    public function test_historial_solo_borra_busquedas_seleccionadas_propias(): void
    {
        $deA = $this->busqueda($this->a, 'x', date('Y-m-d'));
        $deB = $this->busqueda($this->b, 'y', date('Y-m-d'));

        $this->assertSame(1, $this->withSession($this->b)->deleteJson('/api/v1/historial/busquedas', ['ids_eliminar' => [(string) $deA, (string) $deB]])
            ->assertOk()->json());

        $this->assertNotNull($this->col('busquedas')->findOne(['_id' => $deA]));
        $this->assertNull($this->col('busquedas')->findOne(['_id' => $deB]));

        $this->assertProblema($this->withSession($this->b)->deleteJson('/api/v1/historial/busquedas', ['ids_eliminar' => ['zzz']]), 422);
        $this->assertProblema($this->withSession($this->b)->deleteJson('/api/v1/historial/busquedas', ['ids_eliminar' => 'no-es-lista']), 422);
        $this->assertProblema($this->withSession($this->b)->deleteJson('/api/v1/historial/busquedas', []), 422);
    }

    // ---- Notificaciones ----

    public function test_notificaciones_lista_solo_las_propias_y_no_filtra_datos_del_docente(): void
    {
        $this->col('notificaciones')->insertOne(['id_profesor' => new ObjectId($this->docente['id']), 'id_estudiante' => $this->a['id'], 'ruta' => 'r', 'tema' => 't', 'estado' => 'cerrado', 'tipo' => 0]);
        $this->col('notificaciones')->insertOne(['id_profesor' => new ObjectId($this->docente['id']), 'id_estudiante' => $this->b['id'], 'ruta' => 'r', 'tema' => 't', 'estado' => 'cerrado', 'tipo' => 0]);

        $r = $this->withSession($this->a)->getJson('/api/v1/notificaciones')->assertOk()->assertJsonCount(1);
        $r->assertJsonPath('0.profesor.nombre', 'Usuario docente');
        $this->assertArrayNotHasKey('password', $r->json('0.profesor'));
        $this->assertArrayNotHasKey('correo', $r->json('0.profesor'));
    }

    public function test_notificaciones_devuelve_como_maximo_diez(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->col('notificaciones')->insertOne(['id_profesor' => new ObjectId($this->docente['id']), 'id_estudiante' => $this->a['id'], 'ruta' => 'r', 'estado' => 'cerrado', 'tipo' => 0]);
        }

        $this->withSession($this->a)->getJson('/api/v1/notificaciones')->assertOk()->assertJsonCount(10);
    }

    public function test_notificaciones_solo_las_marca_su_destinatario(): void
    {
        $id = $this->col('notificaciones')->insertOne(['id_estudiante' => $this->a['id'], 'estado' => 'cerrado', 'tipo' => 5])->getInsertedId();

        $this->assertProblema($this->withSession($this->b)->postJson('/api/v1/notificaciones/'.$id.'/leida'), 403);
        $this->assertSame('cerrado', $this->col('notificaciones')->findOne(['_id' => $id])->estado);

        $this->assertSame(1, $this->withSession($this->a)->postJson('/api/v1/notificaciones/'.$id.'/leida')->assertOk()->json());
        $this->assertSame('abierto', $this->col('notificaciones')->findOne(['_id' => $id])->estado);

        $this->assertProblema($this->withSession($this->a)->postJson('/api/v1/notificaciones/zzz/leida'), 422);
        $this->assertProblema($this->withSession($this->a)->postJson('/api/v1/notificaciones/'.new ObjectId.'/leida'), 404);
    }

    // ---- Recomendaciones ----

    private function recomendacion(array $estudiantes, string $titulo = 'Lectura'): void
    {
        $this->col('recomendaciones')->insertOne([
            'estudiantes' => $estudiantes, 'id_profesor' => $this->docente['id'], 'titulo' => $titulo, 'ruta' => 'contenido/1/N',
            'fecha' => '07/12/2026', 'horas' => '10:00:00',
        ]);
    }

    public function test_recomendaciones_recibidas_solo_las_dirigidas_al_estudiante_con_el_docente_sin_credenciales(): void
    {
        $this->recomendacion([$this->a['id']], 'Para A');
        $this->recomendacion([$this->b['id']], 'Para B');

        $r = $this->withSession($this->a)->getJson('/api/v1/recomendaciones/recibidas')->assertOk()->assertJsonCount(1);
        $r->assertJsonPath('0.titulo', 'Para A')->assertJsonPath('0.profesor.nombre', 'Usuario docente');
        $this->assertArrayNotHasKey('password', $r->json('0.profesor'));

        $this->withSession($this->a)->getJson('/api/v1/recomendaciones/recibidas?texto=Para B')->assertOk()->assertExactJson([]);
        $this->withSession($this->a)->getJson('/api/v1/recomendaciones/recibidas?texto=(')->assertOk()->assertExactJson([]);
        $this->assertProblema($this->withSession($this->a)->getJson('/api/v1/recomendaciones/recibidas?texto[]=x'), 422);
    }

    public function test_recomendaciones_enviadas_son_del_docente_y_no_exponen_contrasenas_de_alumnos(): void
    {
        $this->recomendacion([$this->a['id']], 'Para A');

        $r = $this->withSession($this->docente)->getJson('/api/v1/recomendaciones/enviadas')->assertOk()->assertJsonCount(1);
        $r->assertJsonPath('0.alumnos_recomendados.0.nombre', 'Usuario estudiante');
        $this->assertArrayNotHasKey('password', $r->json('0.alumnos_recomendados.0'));

        $this->withSession($this->docente)->getJson('/api/v1/recomendaciones/enviadas?texto=nada')->assertOk()->assertExactJson([]);
        $this->withSession($this->docente)->getJson('/api/v1/recomendaciones/enviadas?texto=(')->assertOk();

        $this->assertProblema($this->withSession($this->a)->getJson('/api/v1/recomendaciones/enviadas'), 403);
    }
}
