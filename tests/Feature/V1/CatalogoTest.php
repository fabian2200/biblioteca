<?php

namespace Tests\Feature\V1;

use Illuminate\Http\UploadedFile;
use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** Catálogo, contenido registrado y diccionario en /api/v1. La búsqueda de texto la cubren BusquedaEntradaTest y BusquedaPaginacionTest. */
class CatalogoTest extends TestCase
{
    use UsaMongoDePrueba;

    private string $publico;

    private array $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->publico = sys_get_temp_dir().DIRECTORY_SEPARATOR.'publico-'.uniqid();
        mkdir($this->publico);
        $this->app->usePublicPath($this->publico);
        $this->u = MongoPrueba::sembrarUsuarios();
    }

    protected function tearDown(): void
    {
        $this->borrar($this->publico);
        parent::tearDown();
    }

    private function borrar(string $ruta): void
    {
        foreach (glob($ruta.DIRECTORY_SEPARATOR.'*') ?: [] as $f) {
            is_dir($f) ? $this->borrar($f) : @unlink($f);
        }
        @rmdir($ruta);
    }

    private function sesion(string $rol): array
    {
        return MongoPrueba::sesion($this->u[$rol], $rol);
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

    private function archivosEn(string $carpeta): array
    {
        $ruta = $this->publico.DIRECTORY_SEPARATOR.$carpeta;

        return is_dir($ruta) ? array_values(array_diff(scandir($ruta), ['.', '..'])) : [];
    }

    private function normal(string $rol = 'docente', array $extra = [])
    {
        return $this->withSession($this->sesion($rol))->postJson('/api/v1/contenido', $extra + [
            'tipo_subida' => 'asignatura', 'tipo_contenido' => 'normal', 'asignatura' => 'Ciencias', 'grado' => '6',
            'tema' => 'Tema áéí', 'contenido' => '<p><b>Hola</b> mundo</p><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=="><script>x</script>',
        ]);
    }

    private function subir(string $rol, array $datos, UploadedFile $archivo, string $ruta = '/api/v1/contenido')
    {
        return $this->withSession($this->sesion($rol))->post($ruta, $datos + ['multimedia' => $archivo], ['Accept' => 'application/json']);
    }

    // ---- Consulta pública ----

    public function test_la_consulta_es_publica_y_el_resto_exige_sesion(): void
    {
        foreach (['/api/v1/busqueda?texto=x', '/api/v1/busqueda/total?texto=x', '/api/v1/mentefactos?asignatura=Ciencias', '/api/v1/contenido/N/1'] as $ruta) {
            $this->getJson($ruta)->assertOk();
        }

        foreach (['/api/v1/contenido', '/api/v1/diccionario/palabra?palabra=x', '/api/v1/apuntes/contenido/N/1'] as $ruta) {
            $this->assertProblema($this->getJson($ruta), 401);
        }
        $this->assertProblema($this->withSession($this->sesion('estudiante'))->getJson('/api/v1/contenido'), 403);
    }

    public function test_parametros_invalidos_dan_422_no_500(): void
    {
        $this->assertProblema($this->getJson('/api/v1/busqueda?texto=x&tipo=otro'), 422);
        $this->assertProblema($this->getJson('/api/v1/busqueda/total?texto=x&tipo=imagenes'), 422);
        $this->assertProblema($this->getJson('/api/v1/mentefactos?asignatura[$ne]=x'), 422);
        $this->assertProblema($this->getJson('/api/v1/contenido/X/1'), 422);
        $this->assertProblema($this->getJson('/api/v1/contenido/N/abc'), 422);
        $this->assertProblema($this->withSession($this->sesion('estudiante'))->getJson('/api/v1/apuntes/contenido/N/abc'), 422);
        $this->assertProblema($this->withSession($this->sesion('estudiante'))->getJson('/api/v1/diccionario/palabra'), 422);
        $this->assertProblema($this->withSession($this->sesion('estudiante'))->getJson('/api/v1/diccionario/palabra?palabra='.str_repeat('a', 51)), 422);
    }

    public function test_leer_un_contenido_no_expone_quien_lo_registro(): void
    {
        $this->normal()->assertCreated();
        $doc = $this->col('cont_documento')->findOne([]);

        $r = $this->getJson('/api/v1/contenido/N/'.$doc->id)->assertOk();
        $this->assertSame('Tema áéí', $r->json('datos.0.titulo'));
        $this->assertStringNotContainsString('id_usuario_registra', $r->getContent());

        $this->getJson('/api/v1/contenido/T/'.$doc->id)->assertOk()->assertExactJson(['datos' => []]);
        $this->getJson('/api/v1/contenido/N/999999')->assertOk()->assertExactJson(['datos' => []]);
    }

    public function test_buscar_guarda_el_historial_solo_con_sesion_y_en_la_primera_pagina(): void
    {
        MongoPrueba::sembrarContenido(3);

        $this->getJson('/api/v1/busqueda?texto='.urlencode('célula'))->assertOk();
        $this->assertSame(0, $this->col('busquedas')->countDocuments([]));
        $this->assertSame(1, $this->col('busquedas_globales')->countDocuments([]));

        $this->withSession($this->sesion('estudiante'))->getJson('/api/v1/busqueda?texto='.urlencode('célula').'&tipo=contenido')->assertOk();
        $this->withSession($this->sesion('estudiante'))->getJson('/api/v1/busqueda?texto='.urlencode('célula').'&pagina=2')->assertOk();

        $this->assertSame(1, $this->col('busquedas')->countDocuments([]));
        $h = $this->col('busquedas')->findOne([]);
        $this->assertSame('resultado-busqueda/célula/contenido/1', $h->ruta);
        $this->assertSame((string) $this->u['estudiante']['_id'], (string) $h->id_usuario);
        $this->assertSame(3, $this->col('busquedas_globales')->countDocuments([]));
    }

    public function test_imagenes_pagina_de_a_cinco_sin_repetir(): void
    {
        $this->col('cont_documento')->insertOne(['id' => 1, 'cont_documento' => '<img src="a.png">']);
        for ($i = 1; $i <= 12; $i++) {
            $this->col('contenido_busqueda')->insertOne(['id' => $i, 'id_contenido' => 1, 'tipo_contenido' => 'N', 'titulo' => "Mitosis $i", 'imagen' => '']);
        }

        $ids = [];
        foreach ([1 => 5, 2 => 5, 3 => 2, 4 => 0] as $pagina => $esperados) {
            $lista = $this->getJson("/api/v1/busqueda?texto=Mitosis&tipo=imagenes&pagina=$pagina")->assertOk()->json();
            $this->assertCount($esperados, $lista, "página $pagina");
            foreach ($lista as $item) {
                $ids[] = $item['datos']['id'];
                $this->assertSame('<img src="a.png">', $item['datos']['cont_documento']);
            }
        }
        $this->assertCount(12, array_unique($ids));
    }

    public function test_videos_y_mentefactos_se_buscan_y_se_cuentan(): void
    {
        $this->col('cont_documento')->insertOne(['id' => 1, 'contenido' => 7, 'cont_documento' => '<p>Un párrafo suficientemente largo para contar más de diez palabras en total ahora.</p>']);
        for ($i = 1; $i <= 12; $i++) {
            $this->col('multimedia')->insertOne(['tipo_multimedia' => 'video', 'tipo_contenido' => 'asignatura', 'id_contenido' => '7', 'tema' => "Video célula $i", 'tema_sin_tilde' => "Video celula $i", 'asignatura' => 'Ciencias', 'grado' => '6', 'ruta' => 'v.mp4']);
        }
        $this->col('multimedia')->insertOne(['tipo_multimedia' => 'metafacto', 'tema' => 'Mapa célula', 'tema_sin_tilde' => 'Mapa celula', 'asignatura' => 'Ciencias', 'ruta' => 'm.png']);

        $v = $this->getJson('/api/v1/busqueda?texto=celula&tipo=videos&pagina=2')->assertOk()->json();
        $this->assertCount(2, $v);
        $this->assertSame(1, $v[0]['contenido_busqueda']['id_original']);
        $this->assertStringContainsString('párrafo suficientemente', $v[0]['contenido_busqueda']['parrafo']);

        $this->getJson('/api/v1/busqueda/total?texto=celula&tipo=videos')->assertOk()->assertJson(['numero_registros' => 12, 'paginas_consulta' => 2, 'pagina_actual' => 1]);
        $this->getJson('/api/v1/busqueda/total?texto=celula&tipo=videos&asignatura=Historia')->assertOk()->assertJson(['numero_registros' => 0]);

        $this->assertCount(1, $this->getJson('/api/v1/busqueda?texto=celula&tipo=metafactos')->assertOk()->json());
        $this->assertCount(1, $this->getJson('/api/v1/mentefactos?asignatura=Ciencias')->assertOk()->json());
    }

    public function test_un_video_sin_documento_enlazado_no_da_500(): void
    {
        $this->col('multimedia')->insertOne(['tipo_multimedia' => 'video', 'tipo_contenido' => 'asignatura', 'id_contenido' => '99', 'tema' => 'Video huérfano', 'tema_sin_tilde' => 'Video huerfano', 'ruta' => 'v.mp4']);

        $this->getJson('/api/v1/busqueda?texto=huerfano&tipo=videos')->assertOk()->assertJsonPath('0.contenido_busqueda.parrafo', 'No se encontró ningún párrafo largo.');
    }

    // ---- Apunte de un contenido ----

    public function test_apunte_de_un_contenido(): void
    {
        $s = $this->sesion('estudiante');

        $this->withSession($s)->getJson('/api/v1/apuntes/contenido/N/5')->assertOk()->assertExactJson(['data' => null]);

        $this->col('apuntes')->insertOne(['id_usuario' => new ObjectId($s['id']), 'id_contenido' => 5, 'tipo_contenido' => 'N', 'titulo' => 'Mi apunte', 'data' => 'x']);
        $this->withSession($s)->getJson('/api/v1/apuntes/contenido/N/5')->assertOk()->assertJsonPath('titulo', 'Mi apunte');
        $this->withSession($this->sesion('docente'))->getJson('/api/v1/apuntes/contenido/N/5')->assertOk()->assertExactJson(['data' => null]);
    }

    // ---- Registrar contenido ----

    public function test_crear_contenido_normal_lo_indexa_y_numera(): void
    {
        $this->normal()->assertCreated()->assertExactJson(['mensaje' => 'Contenido subido y registrado correctamente', 'estado' => 1]);
        $this->normal('docente', ['tema' => 'Otro'])->assertCreated();

        $docs = $this->col('cont_documento')->find([], ['sort' => ['id' => 1]])->toArray();
        $this->assertSame([1, 2], [$docs[0]->id, $docs[1]->id]);
        $this->assertSame([1, 2], [$docs[0]->contenido, $docs[1]->contenido]);
        $this->assertSame((string) $this->u['docente']['_id'], (string) $docs[0]->id_usuario_registra);

        $i = $this->col('contenido_busqueda')->findOne(['id_contenido' => 1]);
        $this->assertSame('N', $i->tipo_contenido);
        $this->assertSame('data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', $i->imagen);
        $this->assertSame(0, $i->modulo);
        $this->assertStringNotContainsString('<script', $i->contenido_texto);
        $this->assertStringNotContainsString('<img', $i->contenido_texto);
    }

    public function test_un_modulo_va_a_su_coleccion_y_al_indice_como_t(): void
    {
        $this->normal('administrador', ['tipo_subida' => 'modulo transversal'])->assertCreated();

        $this->assertSame(0, $this->col('cont_documento')->countDocuments([]));
        $this->assertSame(1, $this->col('cont_documento_modulos')->countDocuments([]));
        $this->assertSame('T', $this->col('contenido_busqueda')->findOne([])->tipo_contenido);
    }

    public function test_crear_valida_los_campos(): void
    {
        $s = $this->sesion('docente');

        foreach ([
            [], ['tipo_subida' => 'otra'], ['tipo_contenido' => 'otro'], ['tema' => ['x']], ['tema' => str_repeat('a', 201)],
            ['asignatura' => ''], ['grado' => ['$ne' => 1]], ['contenido' => null],
        ] as $cambio) {
            $datos = $cambio + ['tipo_subida' => 'asignatura', 'tipo_contenido' => 'normal', 'asignatura' => 'Ciencias', 'grado' => '6', 'tema' => 'T', 'contenido' => '<p>x</p>'];
            $this->assertProblema($this->withSession($s)->postJson('/api/v1/contenido', $cambio === [] ? [] : $datos), 422);
        }
        $this->assertSame(0, $this->col('cont_documento')->countDocuments([]));
    }

    public function test_crear_en_base_vacia_funciona(): void
    {
        $this->assertSame(0, $this->col('cont_documento')->countDocuments([]));
        $this->normal()->assertCreated();
        $this->assertSame(1, $this->col('contenido_busqueda')->findOne([])->id);
    }

    public function test_subidas_validan_el_archivo_por_su_contenido(): void
    {
        $datos = ['tipo_subida' => 'asignatura', 'asignatura' => 'Ciencias', 'grado' => '6', 'tema' => 'Mapa'];

        $this->subir('docente', $datos + ['tipo_contenido' => 'metafacto'], UploadedFile::fake()->create('evil.php', 1, 'application/x-php'))->assertStatus(422);
        $this->assertSame([], $this->archivosEn('metafactos'));
        $this->assertSame(0, $this->col('multimedia')->countDocuments([]));

        $this->subir('docente', $datos + ['tipo_contenido' => 'metafacto'], UploadedFile::fake()->image('../../a.png'))->assertCreated();
        $archivos = $this->archivosEn('metafactos');
        $this->assertCount(1, $archivos);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.png$/', $archivos[0]);
        $m = $this->col('multimedia')->findOne(['tipo_multimedia' => 'metafacto']);
        $this->assertSame($archivos[0], $m->ruta);
        $this->assertSame('Mapa', $m->tema);
    }

    public function test_sin_archivo_en_un_mentefacto_da_422(): void
    {
        $this->assertProblema($this->withSession($this->sesion('docente'))->postJson('/api/v1/contenido', [
            'tipo_subida' => 'asignatura', 'tipo_contenido' => 'metafacto', 'asignatura' => 'Ciencias', 'grado' => '6', 'tema' => 'Mapa',
        ]), 422);
    }

    public function test_un_video_crea_su_documento_enlazado(): void
    {
        $datos = ['tipo_subida' => 'asignatura', 'tipo_contenido' => 'video', 'asignatura' => 'Ciencias', 'grado' => '6', 'tema' => 'Video 1', 'contenido' => '<p>Descripción</p>'];

        $this->subir('docente', $datos, UploadedFile::fake()->create('v.mp4', 10, 'video/mp4'))->assertCreated();

        $m = $this->col('multimedia')->findOne(['tipo_multimedia' => 'video']);
        $this->assertSame('1', $m->id_contenido);
        $this->assertNotNull($this->col('cont_documento')->findOne(['contenido' => 1]));
        $this->assertSame(0, $this->col('contenido_busqueda')->countDocuments([]));
        $this->assertCount(1, $this->archivosEn('videos'));
    }

    // ---- Listar, editar y borrar ----

    public function test_listar_muestra_solo_lo_propio_y_oculta_el_documento_de_los_videos(): void
    {
        $this->normal('docente')->assertCreated();
        $this->normal('administrador', ['tema' => 'Del admin'])->assertCreated();
        $this->subir('docente', ['tipo_subida' => 'asignatura', 'tipo_contenido' => 'video', 'asignatura' => 'Ciencias', 'grado' => '6', 'tema' => 'Video 1', 'contenido' => '<p>d</p>'], UploadedFile::fake()->create('v.mp4', 10, 'video/mp4'))->assertCreated();

        $lista = $this->withSession($this->sesion('docente'))->getJson('/api/v1/contenido')->assertOk()->json();

        $this->assertCount(2, $lista);
        $porTipo = array_column($lista, null, 'tipo_contenido_registrado');
        $this->assertSame('Tema áéí', $porTipo['Normal']['titulo']);
        $this->assertSame('normal', $porTipo['Normal']['tipo_multimedia']);
        $this->assertSame('<p>d</p>', $porTipo['Multimedia']['cont_documento']);
    }

    public function test_solo_el_autor_o_un_administrador_edita_y_borra(): void
    {
        $this->normal('docente')->assertCreated();
        $oid = (string) $this->col('cont_documento')->findOne([])->_id;
        $otro = array_replace($this->sesion('docente'), ['id' => (string) new ObjectId]);
        $datos = ['_method' => 'PUT', 'tipo_subida' => 'asignatura', 'tipo_contenido' => 'normal', 'asignatura' => 'Ciencias', 'grado' => '6', 'tema' => 'Cambiado', 'contenido' => '<p>nuevo</p>'];

        $this->assertProblema($this->withSession($otro)->postJson('/api/v1/contenido/'.$oid, $datos), 403);
        $this->assertProblema($this->withSession($otro)->deleteJson('/api/v1/contenido/'.$oid), 403);
        $this->assertSame('Tema áéí', $this->col('cont_documento')->findOne([])->titulo);

        $this->withSession($this->sesion('docente'))->postJson('/api/v1/contenido/'.$oid, $datos)->assertOk()->assertExactJson(['mensaje' => 'Contenido modificado correctamente', 'estado' => 1]);
        $doc = $this->col('cont_documento')->findOne([]);
        $this->assertSame('Cambiado', $doc->titulo);
        $this->assertSame(1, $this->col('cont_documento')->countDocuments([]));
        $this->assertSame(1, $this->col('contenido_busqueda')->countDocuments([]));

        $this->withSession($this->sesion('administrador'))->deleteJson('/api/v1/contenido/'.$doc->_id)->assertOk()->assertExactJson(['mensaje' => 'Contenido eliminado correctamente', 'estado' => 1]);
        $this->assertSame(0, $this->col('cont_documento')->countDocuments([]));
        $this->assertSame(0, $this->col('contenido_busqueda')->countDocuments([]));
    }

    public function test_una_edicion_invalida_no_borra_lo_anterior(): void
    {
        $this->normal('docente')->assertCreated();
        $oid = (string) $this->col('cont_documento')->findOne([])->_id;

        $this->assertProblema($this->withSession($this->sesion('docente'))->postJson('/api/v1/contenido/'.$oid, ['_method' => 'PUT', 'tipo_subida' => 'asignatura', 'tipo_contenido' => 'metafacto', 'asignatura' => 'C', 'grado' => '6', 'tema' => 'T']), 422);

        $this->assertSame(1, $this->col('cont_documento')->countDocuments([]));
        $this->assertSame(1, $this->col('contenido_busqueda')->countDocuments([]));
    }

    public function test_borrar_un_video_quita_su_documento_enlazado(): void
    {
        $this->subir('docente', ['tipo_subida' => 'asignatura', 'tipo_contenido' => 'video', 'asignatura' => 'Ciencias', 'grado' => '6', 'tema' => 'Video 1', 'contenido' => '<p>d</p>'], UploadedFile::fake()->create('v.mp4', 10, 'video/mp4'))->assertCreated();
        $oid = (string) $this->col('multimedia')->findOne([])->_id;

        $this->withSession($this->sesion('docente'))->deleteJson('/api/v1/contenido/'.$oid)->assertOk();

        $this->assertSame(0, $this->col('multimedia')->countDocuments([]));
        $this->assertSame(0, $this->col('cont_documento')->countDocuments([]));
    }

    public function test_contenido_antiguo_sin_dueno_solo_lo_modifica_un_administrador(): void
    {
        $this->col('cont_documento')->insertOne(['id' => 1, 'contenido' => 1, 'titulo' => 'Antiguo', 'cont_documento' => '<p>x</p>']);
        $this->col('contenido_busqueda')->insertOne(['id' => 1, 'id_contenido' => 1, 'tipo_contenido' => 'N', 'titulo' => 'Antiguo']);
        $oid = (string) $this->col('cont_documento')->findOne([])->_id;

        $this->assertProblema($this->withSession($this->sesion('docente'))->deleteJson('/api/v1/contenido/'.$oid), 403);
        $this->withSession($this->sesion('administrador'))->deleteJson('/api/v1/contenido/'.$oid)->assertOk();
        $this->assertSame(0, $this->col('contenido_busqueda')->countDocuments([]));
    }

    public function test_ids_malos_o_inexistentes(): void
    {
        $s = $this->sesion('docente');

        $this->assertProblema($this->withSession($s)->deleteJson('/api/v1/contenido/zzz'), 422);
        $this->assertProblema($this->withSession($s)->deleteJson('/api/v1/contenido/'.new ObjectId), 404);
        $this->assertProblema($this->withSession($s)->postJson('/api/v1/contenido/'.new ObjectId, ['_method' => 'PUT', 'tipo_subida' => 'asignatura', 'tipo_contenido' => 'normal', 'asignatura' => 'C', 'grado' => '6', 'tema' => 'T', 'contenido' => 'x']), 404);
    }

    // ---- Diccionario ----

    public function test_definir_una_palabra_y_sugerir_si_esta_mal_escrita(): void
    {
        $this->col('diccionario')->insertOne(['palabra' => 'casa', 'significado' => 'Edificio para vivir', 'imagenes' => ['c.png']]);
        $this->col('palabras')->insertMany([['palabra' => 'casa'], ['palabra' => 'caso'], ['palabra' => 'mesa']]);
        $s = $this->sesion('estudiante');

        $this->withSession($s)->getJson('/api/v1/diccionario/palabra?palabra=CASA')->assertOk()
            ->assertJson(['bandera' => true, 'significado' => 'Edificio para vivir', 'imagenes' => ['c.png'], 'sugerencias' => []]);

        $r = $this->withSession($s)->getJson('/api/v1/diccionario/palabra?palabra=casaa')->assertOk();
        $r->assertJson(['bandera' => true, 'significado' => 'Edificio para vivir']);
        $this->assertStringContainsString('(casa)', $r->json('mensaje_opcional'));
        $this->assertContains('casa', $r->json('sugerencias'));

        $nada = $this->withSession($s)->getJson('/api/v1/diccionario/palabra?palabra='.urlencode('<img src=x onerror=alert(1)>'))->assertOk();
        $this->assertFalse($nada->json('bandera'));
        $this->assertStringNotContainsString('<img', $nada->json('significado'));
    }
}
