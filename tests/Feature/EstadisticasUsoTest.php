<?php

namespace Tests\Feature;

use App\Services\CatalogoService;
use App\Services\EstadisticasService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** N12: estadísticas de uso para docentes y administradores (sin datos de personas). */
class EstadisticasUsoTest extends TestCase
{
    use UsaMongoDePrueba;

    private array $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->u = MongoPrueba::sembrarUsuarios();
        Cache::flush();
    }

    private function col(string $nombre)
    {
        return MongoPrueba::base()->selectCollection($nombre);
    }

    private function busqueda(string $texto, ?int $resultados, ?string $fecha = null): void
    {
        $fecha ??= Carbon::now('America/Bogota')->format('Y-m-d');
        $doc = ['texto_busqueda' => $texto, 'dia' => 'lunes', 'fecha' => $fecha, 'hora' => '10:00:00'];
        if ($resultados !== null) {
            $doc['resultados'] = $resultados;
        }
        $this->col('busquedas_globales')->insertOne($doc);
    }

    private function indice(int $id, string $titulo, string $asignatura = 'Ciencias', string $grado = '6'): void
    {
        $this->col('contenido_busqueda')->insertOne(['id' => $id, 'id_contenido' => $id, 'tipo_contenido' => 'N', 'titulo' => $titulo,
            'contenido_texto' => "$titulo es un tema importante del curso", 'imagen' => '', 'modulo' => 1, 'grado' => $grado, 'asignatura' => $asignatura]);
    }

    private function servicio(): EstadisticasService
    {
        return $this->app->make(EstadisticasService::class);
    }

    public function test_busqueda_registra_resultados_y_tipo(): void
    {
        $this->indice(1, 'La célula', 'Ciencias');
        $catalogo = $this->app->make(CatalogoService::class);

        $catalogo->buscar('contenido', 'xyzqwerty', 1, 'no', 'no', null);
        $r = $catalogo->buscar('contenido', 'célula', 1, 'no', 'no', null);

        $docs = $this->col('busquedas_globales')->find([], ['sort' => ['_id' => 1]])->toArray();
        $this->assertSame(0, $docs[0]->resultados);
        $this->assertSame('contenido', $docs[0]->tipo);
        $this->assertSame(count($r), $docs[1]->resultados);
        $this->assertGreaterThan(0, $docs[1]->resultados);
    }

    public function test_documento_registra_consulta_sin_usuario(): void
    {
        $this->indice(5, 'Mitosis', 'Ciencias', '7');

        $this->app->make(CatalogoService::class)->documento('N', 5);

        $c = $this->col('consultas_contenido')->findOne([]);
        $this->assertSame('N', $c->tipo);
        $this->assertSame(5, $c->id_contenido);
        $this->assertSame('Ciencias', $c->asignatura);
        $this->assertSame('7', $c->grado);
        $this->assertSame(Carbon::now('America/Bogota')->format('Y-m-d'), $c->fecha);
        $this->assertObjectNotHasProperty('id_usuario', $c);
    }

    public function test_sin_resultado_ordena_normaliza_e_ignora_registros_antiguos(): void
    {
        $this->busqueda('Dinosaurio ', 0);
        $this->busqueda('dinosaurio', 0);
        $this->busqueda('volcan', 0);
        $this->busqueda('celula', 5);
        $this->busqueda('antigua', null);

        $u = $this->servicio()->uso(30);

        $this->assertSame([['texto' => 'dinosaurio', 'veces' => 2], ['texto' => 'volcan', 'veces' => 1]], $u['sin_resultado']);
        $this->assertSame('dinosaurio', $u['mas_buscadas'][0]['texto']);
        $this->assertContains('antigua', array_column($u['mas_buscadas'], 'texto'));
    }

    public function test_mas_consultado_une_titulo_y_por_curso_agrupa(): void
    {
        $this->indice(1, 'La célula', 'Ciencias', '6');
        $this->indice(2, 'Fracciones', 'Matemáticas', '6');
        $hoy = Carbon::now('America/Bogota')->format('Y-m-d');
        foreach ([1, 1, 1, 2] as $id) {
            $asig = $id === 1 ? 'Ciencias' : 'Matemáticas';
            $this->col('consultas_contenido')->insertOne(['tipo' => 'N', 'id_contenido' => $id, 'asignatura' => $asig, 'grado' => '6', 'fecha' => $hoy]);
        }

        $u = $this->servicio()->uso(30);

        $this->assertSame(['tipo' => 'N', 'id' => 1, 'titulo' => 'La célula', 'veces' => 3], $u['mas_consultado'][0]);
        $this->assertSame(['asignatura' => 'Ciencias', 'grado' => '6', 'consultas' => 3], $u['por_curso'][0]);
        $this->assertCount(2, $u['por_curso']);
    }

    public function test_dias_filtra_limita_y_vacio_no_falla(): void
    {
        $this->assertSame(['sin_resultado' => [], 'mas_buscadas' => [], 'mas_consultado' => [], 'por_curso' => []],
            array_diff_key($this->servicio()->uso(30), ['desde' => 1]));

        $vieja = Carbon::now('America/Bogota')->subDays(40)->format('Y-m-d');
        $this->busqueda('antiguo', 0, $vieja);
        for ($i = 0; $i < 20; $i++) {
            $this->busqueda("tema$i", 0);
        }
        Cache::flush();

        $u = $this->servicio()->uso(30);
        $this->assertCount(15, $u['sin_resultado']);
        $this->assertNotContains('antiguo', array_column($u['sin_resultado'], 'texto'));
        Cache::flush();
        $this->assertContains('antiguo', array_column($this->servicio()->uso(90)['sin_resultado'], 'texto'));
    }

    public function test_texto_con_html_y_puntos_se_devuelve_intacto(): void
    {
        $this->busqueda('<b>x</b> a.b $c', 0);

        $this->assertSame('<b>x</b> a.b $c', $this->servicio()->uso(30)['sin_resultado'][0]['texto']);
    }

    public function test_http_roles_y_forma(): void
    {
        $this->busqueda('nada', 0);

        $this->getJson('/api/v1/estadisticas/uso')->assertStatus(401);
        $this->withSession(MongoPrueba::sesion($this->u['estudiante'], 'estudiante'))->getJson('/api/v1/estadisticas/uso')->assertStatus(403);
        $r = $this->withSession(MongoPrueba::sesion($this->u['docente'], 'docente'))->getJson('/api/v1/estadisticas/uso?dias=7');
        $r->assertOk()->assertJsonStructure(['sin_resultado', 'mas_buscadas', 'mas_consultado', 'por_curso', 'desde']);
        $this->assertStringNotContainsString('id_usuario', $r->getContent());
        $this->withSession(MongoPrueba::sesion($this->u['docente'], 'docente'))->getJson('/api/v1/estadisticas/uso?dias=5')->assertStatus(422);
        $this->withSession(MongoPrueba::sesion($this->u['administrador'], 'administrador'))->getJson('/api/v1/estadisticas/uso')->assertOk();
    }
}
