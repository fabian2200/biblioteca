<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class SubidasSegurasTest extends TestCase
{
    use UsaMongoDePrueba;

    private string $publico;

    protected function setUp(): void
    {
        parent::setUp();
        $this->publico = sys_get_temp_dir().DIRECTORY_SEPARATOR.'publico-'.uniqid();
        mkdir($this->publico);
        $this->app->usePublicPath($this->publico);
    }

    protected function tearDown(): void
    {
        $this->borrar($this->publico);
        parent::tearDown();
    }

    private function borrar(string $ruta): void
    {
        if (! is_dir($ruta)) {
            return;
        }
        foreach (scandir($ruta) as $e) {
            if ($e !== '.' && $e !== '..') {
                is_dir("$ruta/$e") ? $this->borrar("$ruta/$e") : @unlink("$ruta/$e");
            }
        }
        // En Windows el archivo falso de Laravel conserva su manejador abierto y el borrado puede quedar pendiente.
        @rmdir($ruta);
    }

    private function archivosEn(string $carpeta): array
    {
        $ruta = $this->publico.DIRECTORY_SEPARATOR.$carpeta;

        return is_dir($ruta) ? array_values(array_diff(scandir($ruta), ['.', '..'])) : [];
    }

    private function docente(): array
    {
        $id = (string) MongoPrueba::sembrarUsuarios()['docente']['_id'];

        return ['id' => $id, 'logueado' => 'ok', 'tipo_registro' => 'docente'];
    }

    private function subirMetafacto(UploadedFile $archivo)
    {
        return $this->withSession($this->docente())->post('/api/guardar-contenido', [
            'tipo_contenido' => 'metafacto', 'tipo_subida' => 'N', 'asignatura' => 'Ciencias',
            'grado' => '6', 'tema' => 'Tema', 'multimedia' => $archivo,
        ], ['Accept' => 'application/json']);
    }

    public function test_php_se_rechaza(): void
    {
        $this->subirMetafacto(UploadedFile::fake()->create('evil.php', 1, 'application/x-php'))->assertStatus(422);
        $this->assertSame([], $this->archivosEn('metafactos'));
    }

    public function test_php_disfrazado_de_imagen_se_rechaza(): void
    {
        // UploadedFile::fake() devuelve el MIME según el nombre; aquí hace falta uno real que se detecte por contenido.
        $ruta = tempnam(sys_get_temp_dir(), 'sub');
        file_put_contents($ruta, '<?php echo 1;');
        $falso = new UploadedFile($ruta, 'x.png', 'image/png', null, true);

        $this->subirMetafacto($falso)->assertStatus(422);
        $this->assertSame([], $this->archivosEn('metafactos'));
    }

    public function test_nombre_con_ruta_no_escapa(): void
    {
        $png = UploadedFile::fake()->image('../../evil.png');

        $this->subirMetafacto($png)->assertOk();

        $archivos = $this->archivosEn('metafactos');
        $this->assertCount(1, $archivos);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.png$/', $archivos[0]);
        $this->assertFileDoesNotExist(dirname($this->publico).DIRECTORY_SEPARATOR.'evil.png');
    }

    public function test_png_valido_se_guarda_con_nombre_aleatorio(): void
    {
        $this->subirMetafacto(UploadedFile::fake()->image('a.png'))->assertOk();

        $archivos = $this->archivosEn('metafactos');
        $this->assertCount(1, $archivos);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.png$/', $archivos[0]);

        $doc = MongoPrueba::base()->selectCollection('multimedia')->findOne(['tipo_multimedia' => 'metafacto']);
        $this->assertSame($archivos[0], $doc->ruta);
    }

    public function test_publicacion_de_comunidad_valida_imagen(): void
    {
        $sesion = $this->docente();
        $datos = ['detalle' => 'Hola'];
        $h = ['Accept' => 'application/json'];

        $this->withSession($sesion)->post('/api/guardar-publicacion', $datos + [
            'imagen' => UploadedFile::fake()->create('evil.php', 1, 'application/x-php'),
        ], $h)->assertStatus(422);
        $this->assertSame([], $this->archivosEn('imagenes_comunidad'));

        $this->withSession($sesion)->post('/api/guardar-publicacion', $datos + [
            'imagen' => UploadedFile::fake()->image('b.png'),
        ], $h)->assertOk();
        $archivos = $this->archivosEn('imagenes_comunidad');
        $this->assertCount(1, $archivos);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.png$/', $archivos[0]);
    }

    public function test_htaccess_bloquea_scripts_en_carpetas_de_subida(): void
    {
        $htaccess = file_get_contents(__DIR__.'/../../public/.htaccess');

        $this->assertStringContainsString('metafactos|videos|imagenes_comunidad|img/colegio', $htaccess);
        $this->assertStringContainsString('\.(php\d?|phtml|phar|pht)$', $htaccess);
    }
}
