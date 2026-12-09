<?php

namespace Tests\Feature\V1;

use App\Services\ApuntesService;
use Illuminate\Support\Facades\Artisan;
use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** N6/C5: el PDF del apunte es privado (storage), con nombre único, descarga solo del dueño y generación opcional en segundo plano. */
class PdfApuntesTest extends TestCase
{
    use UsaMongoDePrueba;

    private array $a;

    private array $b;

    private ObjectId $apunte;

    protected function setUp(): void
    {
        parent::setUp();
        $this->limpiarPdf();
        config(['tareas.segundo_plano' => false]);
        $u = MongoPrueba::sembrarUsuarios();
        $otro = ['_id' => new ObjectId, 'nombre' => 'Otro', 'correo' => 'otro@prueba.test', 'tipo_registro' => 'estudiante'];
        MongoPrueba::base()->selectCollection('usuarios')->insertOne($otro);
        $this->a = MongoPrueba::sesion($u['estudiante'], 'estudiante');
        $this->b = MongoPrueba::sesion($otro, 'estudiante');
        $this->apunte = new ObjectId;
        MongoPrueba::base()->selectCollection('apuntes')->insertOne(['_id' => $this->apunte, 'id_usuario' => $this->a['id'], 'id_contenido' => 1, 'tipo_contenido' => 'N', 'titulo' => 't', 'data' => '<p>x</p>']);
    }

    protected function tearDown(): void
    {
        $this->limpiarPdf();
        parent::tearDown();
    }

    /** Solo borra los archivos: en Windows, borrar y recrear el directorio enseguida puede fallar (borrado pendiente). */
    private function limpiarPdf(): void
    {
        foreach (glob(storage_path('app/apuntes-pdf/*')) ?: [] as $f) {
            @unlink($f);
        }
    }

    private function exportar(): string
    {
        return $this->withSession($this->a)->postJson('/api/v1/apuntes/pdf', ['id' => (string) $this->apunte, 'titulo' => 'Mi PDF'])->assertOk()->json();
    }

    public function test_cada_exportacion_da_un_nombre_unico_y_el_archivo_no_esta_en_public(): void
    {
        $uno = $this->exportar();
        $dos = $this->exportar();

        $this->assertNotSame($uno, $dos);
        $this->assertMatchesRegularExpression('/^apunte_'.$this->a['id'].'_[0-9a-f-]{36}\.pdf$/', $uno);
        $this->assertFileExists(storage_path('app/apuntes-pdf/'.$uno));
        $this->assertFileExists(storage_path('app/apuntes-pdf/'.$dos));
        $this->assertFileDoesNotExist(public_path('pdfgenerados/'.$uno));
    }

    public function test_el_dueno_descarga_el_pdf(): void
    {
        $archivo = $this->exportar();

        $r = $this->withSession($this->a)->get('/api/v1/apuntes/pdf/'.$archivo)->assertOk();
        $this->assertStringContainsString('application/pdf', $r->headers->get('Content-Type'));
    }

    public function test_otro_usuario_o_un_nombre_raro_reciben_404_y_el_anonimo_401(): void
    {
        $archivo = $this->exportar();

        $this->withSession($this->b)->getJson('/api/v1/apuntes/pdf/'.$archivo)->assertNotFound();
        $this->withSession($this->a)->getJson('/api/v1/apuntes/pdf/..%2F..%2F.env')->assertNotFound();
        $this->withSession($this->a)->getJson('/api/v1/apuntes/pdf/apunte_otro_'.str_repeat('a', 36).'.pdf')->assertNotFound();
        $this->withSession($this->a)->getJson('/api/v1/apuntes/pdf/apunte_'.$this->a['id'].'_'.str_repeat('a', 36).'.pdf')->assertNotFound();
        $this->flushSession();
        $this->getJson('/api/v1/apuntes/pdf/'.$archivo)->assertStatus(401);
    }

    public function test_con_segundo_plano_responde_202_y_la_tarea_se_completa_al_procesar(): void
    {
        config(['tareas.segundo_plano' => true]);
        $r = $this->withSession($this->a)->postJson('/api/v1/apuntes/pdf', ['id' => (string) $this->apunte, 'titulo' => 'Mi PDF'])->assertStatus(202);
        $id = $r->json('id');
        $this->assertSame('pendiente', $r->json('estado'));
        $this->withSession($this->a)->getJson('/api/v1/tareas/'.$id)->assertOk()->assertJsonPath('estado', 'pendiente');

        Artisan::call('tareas:procesar', ['--una' => true]);

        $t = $this->withSession($this->a)->getJson('/api/v1/tareas/'.$id)->assertOk()->assertJsonPath('estado', 'completada');
        $this->assertFileExists(storage_path('app/apuntes-pdf/'.$t->json('resultado.archivo')));
        $this->withSession($this->b)->getJson('/api/v1/tareas/'.$id)->assertNotFound();
    }

    public function test_purgar_borra_solo_los_pdf_antiguos(): void
    {
        $nuevo = $this->exportar();
        $viejo = 'apunte_'.$this->a['id'].'_'.str_repeat('b', 36).'.pdf';
        file_put_contents(storage_path('app/apuntes-pdf/'.$viejo), 'x');
        touch(storage_path('app/apuntes-pdf/'.$viejo), time() - 10 * 86400);

        $this->assertSame(1, app(ApuntesService::class)->purgarPdf(7));
        $this->assertFileExists(storage_path('app/apuntes-pdf/'.$nuevo));
        $this->assertFileDoesNotExist(storage_path('app/apuntes-pdf/'.$viejo));
    }
}
