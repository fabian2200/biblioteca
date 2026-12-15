<?php

namespace Tests\Feature\V1;

use App\Support\Contrasena;
use Illuminate\Http\UploadedFile;
use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** Docentes, estudiantes, colegio y panel en /api/v1 (solo administrador; el colegio se lee sin sesión). */
class AdministracionTest extends TestCase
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

    private function como(string $rol)
    {
        return $this->withSession(MongoPrueba::sesion($this->u[$rol], $rol));
    }

    private function usuario(string $correo): ?object
    {
        return MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => $correo]);
    }

    private function assertProblema($r, int $estado)
    {
        $r->assertStatus($estado);
        $this->assertStringStartsWith('application/problem+json', (string) $r->headers->get('Content-Type'));

        return $r;
    }

    private function docente(array $extra = []): array
    {
        return $extra + ['nombre' => 'Doc Nuevo', 'correo' => 'docnuevo', 'password' => 'Clave-Doc-9', 'sexo' => 'Masculino',
            'direccion' => 'x', 'identificacion' => '1', 'telefono' => '1'];
    }

    private function estudiante(array $extra = []): array
    {
        return $extra + ['nombre' => 'Est Nuevo', 'correo' => 'estnuevo', 'password' => 'Clave-Est-9', 'sexo' => 'F',
            'grado' => '6', 'grupo' => 'A', 'jornada' => 'Mañana', 'imagen' => 'avatars/a.png'];
    }

    public function test_solo_el_administrador_entra(): void
    {
        $id = (string) $this->u['docente']['_id'];
        $rutas = [['GET', '/api/v1/docentes'], ['POST', '/api/v1/docentes'], ['PUT', "/api/v1/docentes/$id"], ['GET', '/api/v1/estudiantes'],
            ['POST', '/api/v1/estudiantes'], ['PUT', "/api/v1/estudiantes/$id"], ['PUT', '/api/v1/colegio'], ['GET', '/api/v1/dashboard'], ['GET', '/api/v1/estadisticas']];

        foreach ($rutas as [$verbo, $ruta]) {
            $this->flushSession();
            $this->assertProblema($this->json($verbo, $ruta), 401);
            foreach (['estudiante', 'docente'] as $rol) {
                $this->assertProblema($this->como($rol)->json($verbo, $ruta), 403);
            }
        }
    }

    public function test_los_listados_no_exponen_contrasenas(): void
    {
        foreach (['docentes' => 'docente@prueba.test', 'estudiantes' => 'estudiante@prueba.test'] as $ruta => $correo) {
            $r = $this->como('administrador')->getJson("/api/v1/$ruta")->assertOk();
            $this->assertStringContainsString($correo, $r->getContent());
            $this->assertStringNotContainsString('password', $r->getContent());
        }
        $this->assertSame('Activo', $this->como('administrador')->getJson('/api/v1/estudiantes')->json('0.estado'));
    }

    public function test_registrar_docente_y_estudiante_con_hash_y_sin_html(): void
    {
        $this->como('administrador')->postJson('/api/v1/docentes', $this->docente(['nombre' => '<script>x</script>Luis']))
            ->assertCreated()->assertExactJson(['Docente registrado correctamente.', 1, 'docente']);
        $this->como('administrador')->postJson('/api/v1/estudiantes', $this->estudiante(['tipo_registro' => 'administrador']))
            ->assertCreated()->assertExactJson(['Estudiante registrado correctamente.', 1, 'estudiante']);

        $d = $this->usuario('docnuevo');
        $this->assertSame('Luis', $d->nombre);
        $this->assertSame('docente', $d->tipo_registro);
        $this->assertSame('avatars/profesor.png', $d->imagen);
        $this->assertTrue(Contrasena::esHash($d->password));

        $e = $this->usuario('estnuevo');
        $this->assertSame('estudiante', $e->tipo_registro, 'el perfil lo fija el servidor');
        $this->assertTrue(Contrasena::verificar('Clave-Est-9', $e->password));
    }

    public function test_correo_repetido_da_409(): void
    {
        // Un correo ya no es un identificador válido para altas.
        $this->assertProblema($this->como('administrador')->postJson('/api/v1/docentes', $this->docente(['correo' => 'docente@prueba.test'])), 422);
        $this->como('administrador')->postJson('/api/v1/docentes', $this->docente())->assertCreated();
        $this->assertProblema($this->como('administrador')->postJson('/api/v1/docentes', $this->docente()), 409);
        $this->assertProblema($this->como('administrador')->postJson('/api/v1/docentes', $this->docente(['correo' => 'DocNuevo'])), 409);
        $this->assertProblema($this->como('administrador')->putJson('/api/v1/estudiantes/'.$this->u['estudiante']['_id'], $this->estudiante(['correo' => 'docente@prueba.test', 'password' => ''])), 409);
    }

    public function test_validacion_de_formularios(): void
    {
        foreach ([['nombre' => ['x']], ['correo' => 'a'], ['correo' => 'x@prueba.test'], ['password' => null], ['nombre' => str_repeat('a', 300)], ['sexo' => ['$ne' => '']]] as $cambio) {
            $this->assertProblema($this->como('administrador')->postJson('/api/v1/docentes', $cambio + $this->docente()), 422);
        }
        $this->assertProblema($this->como('administrador')->putJson('/api/v1/docentes/zzz', $this->docente()), 422);
        $this->como('administrador')->postJson('/api/v1/docentes', $this->docente(['identificacion' => 123456, 'telefono' => 3001234567]))->assertCreated();
    }

    public function test_editar_conserva_o_cambia_la_contrasena(): void
    {
        $id = (string) $this->u['docente']['_id'];
        $base = $this->docente(['correo' => 'docente@prueba.test', 'estado' => 'Activo']);

        foreach ([['password' => ''], ['password' => null]] as $sin) {
            $this->como('administrador')->putJson("/api/v1/docentes/$id", $sin + $base)->assertOk()->assertExactJson(['Docente modificado correctamente.', 1, 'docente']);
            $this->assertSame('Clave-Docente-1', $this->usuario('docente@prueba.test')->password);
        }

        $this->como('administrador')->putJson("/api/v1/docentes/$id", ['password' => 'Otra-Clave-9'] + $base)->assertOk();
        $this->assertTrue(Contrasena::verificar('Otra-Clave-9', $this->usuario('docente@prueba.test')->password));
        $this->assertSame('Doc Nuevo', $this->usuario('docente@prueba.test')->nombre);
    }

    public function test_no_se_puede_cambiar_el_perfil_ni_editar_a_otro_perfil(): void
    {
        $admin = (string) $this->u['administrador']['_id'];
        $est = (string) $this->u['estudiante']['_id'];

        $this->assertProblema($this->como('administrador')->putJson("/api/v1/docentes/$admin", $this->docente(['correo' => 'nuevo@prueba.test'])), 404);
        $this->assertProblema($this->como('administrador')->putJson("/api/v1/docentes/$est", $this->docente(['correo' => 'nuevo@prueba.test'])), 404);
        $this->assertProblema($this->como('administrador')->putJson('/api/v1/estudiantes/'.new ObjectId, $this->estudiante(['password' => ''])), 404);

        $this->como('administrador')->putJson("/api/v1/estudiantes/$est", $this->estudiante(['correo' => 'estudiante@prueba.test', 'password' => '', 'tipo_registro' => 'administrador']))->assertOk();
        $this->assertSame('estudiante', $this->usuario('estudiante@prueba.test')->tipo_registro);
        $this->assertSame('administrador', $this->usuario('admin@prueba.test')->tipo_registro);
    }

    // ---- Colegio ----

    private function colegio(array $info = []): array
    {
        return ['_method' => 'PUT', 'infoColegio' => json_encode($info + ['nombre' => '<b>Colegio</b> Nuevo', 'sede' => 'Sede 1', 'municipio' => 'Becerril', 'departamento' => 'Cesar'])];
    }

    public function test_el_colegio_se_lee_sin_sesion(): void
    {
        MongoPrueba::base()->selectCollection('institucion')->insertOne(['nombre' => 'Colegio', 'sede' => 'S', 'municipio' => 'M', 'departamento' => 'D']);

        $this->getJson('/api/v1/colegio')->assertOk()->assertJsonPath('nombre', 'Colegio');
    }

    public function test_editar_colegio_guarda_texto_plano_e_imagenes_validas(): void
    {
        MongoPrueba::base()->selectCollection('institucion')->insertOne(['nombre' => 'Colegio', 'sede' => 'S', 'municipio' => 'M', 'departamento' => 'D']);
        $h = ['Accept' => 'application/json'];

        $this->como('administrador')->post('/api/v1/colegio', $this->colegio() + ['logoImagen' => UploadedFile::fake()->image('l.png')], $h)->assertOk()->assertExactJson(['¡La información ficada correctamente!', 1]);

        $c = MongoPrueba::base()->selectCollection('institucion')->findOne([]);
        $this->assertSame('Colegio Nuevo', $c->nombre);
        $this->assertSame('Becerril', $c->municipio);
        $this->assertFileExists($this->publico.'/img/colegio/logo_colegio.png');

        $this->assertProblema($this->como('administrador')->post('/api/v1/colegio', $this->colegio() + ['portadaImagen' => UploadedFile::fake()->create('x.php', 1, 'application/x-php')], $h), 422);
        $this->assertFileDoesNotExist($this->publico.'/img/colegio/portada_colegio.png');
    }

    public function test_colegio_con_datos_malos_o_sin_registro_no_da_500(): void
    {
        $h = ['Accept' => 'application/json'];
        $admin = fn () => $this->como('administrador');

        $this->assertProblema($admin()->post('/api/v1/colegio', ['_method' => 'PUT'], $h), 422);
        $this->assertProblema($admin()->post('/api/v1/colegio', ['_method' => 'PUT', 'infoColegio' => 'no es json'], $h), 422);
        $this->assertProblema($admin()->post('/api/v1/colegio', ['_method' => 'PUT', 'infoColegio' => json_encode(['nombre' => 'x'])], $h), 422);
        $this->assertProblema($admin()->post('/api/v1/colegio', $this->colegio(), $h), 404);
    }

    // ---- Panel ----

    public function test_dashboard_y_estadisticas_responden(): void
    {
        MongoPrueba::base()->selectCollection('busquedas_globales')->insertOne(['texto_busqueda' => 'celula viva', 'dia' => 'lunes, 7 de diciembre del 2026', 'fecha' => '2026-12-07', 'hora' => '10:00:00']);

        $this->como('administrador')->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('numero_estudiantes', 1)->assertJsonPath('numero_docentes', 1)->assertJsonPath('numero_busquedas', 1)->assertJsonPath('data_por_dia.0', 1);
        $this->como('administrador')->getJson('/api/v1/estadisticas')->assertOk();
    }
}
