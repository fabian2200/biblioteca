<?php

namespace Tests\Feature\V1;

use App\Support\Contrasena;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class SesionPerfilTest extends TestCase
{
    use UsaMongoDePrueba;

    private function usuario(string $correo)
    {
        return MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => $correo]);
    }

    private function assertProblema($r, int $estado)
    {
        $r->assertStatus($estado);
        $this->assertStringStartsWith('application/problem+json', (string) $r->headers->get('Content-Type'));

        return $r;
    }

    // ---- Iniciar sesión ----

    public function test_login_correcto_conserva_la_forma_y_abre_la_sesion(): void
    {
        MongoPrueba::sembrarUsuarios();

        $this->postJson('/api/v1/sesion', ['correo' => 'docente@prueba.test', 'password' => 'Clave-Docente-1'])
            ->assertOk()
            ->assertExactJson(['Bienvenido Usuario docente', 1, 'docente']);

        $this->assertSame('ok', session('logueado'));
        $this->assertSame('docente', session('tipo_registro'));
        $this->assertSame('docente@prueba.test', session('correo'));
    }

    public function test_credenciales_incorrectas_dan_401_con_el_mismo_mensaje_exista_o_no_la_cuenta(): void
    {
        MongoPrueba::sembrarUsuarios();

        $existe = $this->assertProblema($this->postJson('/api/v1/sesion', ['correo' => 'docente@prueba.test', 'password' => 'mala']), 401);
        $noExiste = $this->assertProblema($this->postJson('/api/v1/sesion', ['correo' => 'nadie@prueba.test', 'password' => 'mala']), 401);

        $this->assertSame('Usuario y/o contraseña incorrecta', $existe->json('detail'));
        $this->assertSame($existe->json('detail'), $noExiste->json('detail'));
        $this->assertNull(session('logueado'));
    }

    public function test_vacios_o_ausentes_nunca_entran(): void
    {
        MongoPrueba::sembrarUsuarios();

        foreach ([[], ['correo' => 'docente@prueba.test'], ['correo' => 'docente@prueba.test', 'password' => ''], ['correo' => '', 'password' => '']] as $datos) {
            $this->assertProblema($this->postJson('/api/v1/sesion', $datos), 401);
        }
    }

    public function test_cuenta_inactiva_da_403(): void
    {
        MongoPrueba::sembrarUsuarios();
        MongoPrueba::base()->selectCollection('usuarios')->updateOne(['correo' => 'docente@prueba.test'], ['$set' => ['estado' => 'Inactivo']]);

        $r = $this->assertProblema($this->postJson('/api/v1/sesion', ['correo' => 'docente@prueba.test', 'password' => 'Clave-Docente-1']), 403);

        $this->assertStringContainsString('Inactivo', $r->json('detail'));
        $this->assertNull(session('logueado'));
    }

    public static function entradasPeligrosas(): array
    {
        return [
            'objeto en password' => [['correo' => 'docente@prueba.test', 'password' => ['$ne' => '']], 'password'],
            'objeto en correo' => [['correo' => ['$gt' => ''], 'password' => 'x'], 'correo'],
            'arreglo en password' => [['correo' => 'docente@prueba.test', 'password' => ['x']], 'password'],
        ];
    }

    #[DataProvider('entradasPeligrosas')]
    public function test_los_operadores_de_mongo_dan_422(array $datos, string $campo): void
    {
        MongoPrueba::sembrarUsuarios();

        $this->assertProblema($this->postJson('/api/v1/sesion', $datos), 422)->assertJson(['campo' => $campo]);
        $this->assertNull(session('logueado'));
    }

    public function test_el_sexto_intento_da_429_problem_con_retry_after(): void
    {
        MongoPrueba::sembrarUsuarios();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/sesion', ['correo' => 'docente@prueba.test', 'password' => 'mala'])->assertStatus(401);
        }
        $r = $this->assertProblema($this->postJson('/api/v1/sesion', ['correo' => 'DOCENTE@prueba.test', 'password' => 'Clave-Docente-1']), 429);

        $this->assertNotNull($r->headers->get('Retry-After'));
    }

    public function test_la_clave_antigua_en_claro_pasa_a_hash_al_entrar(): void
    {
        MongoPrueba::sembrarUsuarios();

        $this->postJson('/api/v1/sesion', ['correo' => 'estudiante@prueba.test', 'password' => 'Clave-Estudiante-1'])->assertOk();

        $guardada = $this->usuario('estudiante@prueba.test')->password;
        $this->assertTrue(Contrasena::esHash($guardada));
        $this->assertTrue(Contrasena::verificar('Clave-Estudiante-1', $guardada));
    }

    // ---- Sesión actual y cierre ----

    public function test_ver_sesion_devuelve_los_datos_o_nulos(): void
    {
        $this->getJson('/api/v1/sesion')->assertOk()->assertExactJson(['id' => null, 'nombre' => null, 'correo' => null, 'imagen' => null, 'tipo_registro' => null]);

        $e = MongoPrueba::sembrarUsuarios()['estudiante'];
        $this->withSession(MongoPrueba::sesion($e, 'estudiante'))->getJson('/api/v1/sesion')
            ->assertOk()->assertJsonPath('tipo_registro', 'estudiante')->assertJsonPath('correo', 'estudiante@prueba.test');
    }

    public function test_cerrar_sesion_204(): void
    {
        $e = MongoPrueba::sembrarUsuarios()['estudiante'];

        $this->withSession(MongoPrueba::sesion($e, 'estudiante'))->deleteJson('/api/v1/sesion')->assertNoContent();
        $this->assertNull(session('logueado'));
    }

    // ---- Registro ----

    private function datosRegistro(array $extra = []): array
    {
        return $extra + ['nombre' => 'Ana', 'sexo' => 'F', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'x', 'correo' => 'ana', 'password' => 'Clave-Ana-1', 'imagen' => ''];
    }

    public function test_registro_crea_siempre_un_estudiante_con_hash_y_abre_sesion(): void
    {
        $this->postJson('/api/v1/registro', $this->datosRegistro(['tipo_registro' => 'administrador']))
            ->assertCreated()->assertExactJson(['Usuario registrado correctamente.', 1, 'estudiante']);

        $u = $this->usuario('ana');
        $this->assertSame('estudiante', $u->tipo_registro);
        $this->assertTrue(Contrasena::esHash($u->password));
        $this->assertSame('estudiante', session('tipo_registro'));
    }

    public function test_registro_sanea_el_nombre(): void
    {
        $this->postJson('/api/v1/registro', $this->datosRegistro(['nombre' => '<img src=x onerror=alert(1)>Ana']))->assertCreated();

        $this->assertSame('Ana', $this->usuario('ana')->nombre);
    }

    public function test_registro_con_usuario_repetido_da_409(): void
    {
        MongoPrueba::sembrarUsuarios();

        $this->postJson('/api/v1/registro', $this->datosRegistro())->assertCreated();
        $this->assertProblema($this->postJson('/api/v1/registro', $this->datosRegistro()), 409)->assertJson(['campo' => 'correo']);
        // Sin distinguir mayúsculas: `Ana` es el mismo usuario que `ana`.
        $this->assertProblema($this->postJson('/api/v1/registro', $this->datosRegistro(['correo' => 'Ana'])), 409)->assertJson(['campo' => 'correo']);
    }

    public function test_registro_publico_rechaza_un_correo_y_otro_caso_del_mismo_usuario_da_409(): void
    {
        MongoPrueba::sembrarUsuarios();

        $this->assertProblema($this->postJson('/api/v1/registro', $this->datosRegistro(['correo' => 'docente@prueba.test'])), 422)->assertJson(['campo' => 'correo']);
        $this->postJson('/api/v1/registro', $this->datosRegistro(['correo' => 'ana']))->assertCreated();
        $this->assertProblema($this->postJson('/api/v1/registro', $this->datosRegistro(['correo' => 'ANA'])), 409);
    }

    public function test_registro_invalido_da_422(): void
    {
        $this->assertProblema($this->postJson('/api/v1/registro', $this->datosRegistro(['password' => ['x']])), 422);
        $this->assertProblema($this->postJson('/api/v1/registro', ['nombre' => 'A']), 422);
    }

    // ---- Perfil ----

    public function test_perfil_requiere_sesion(): void
    {
        $this->assertProblema($this->getJson('/api/v1/perfil'), 401);
        $this->assertProblema($this->putJson('/api/v1/perfil', []), 401);
        $this->assertProblema($this->putJson('/api/v1/perfil/password', []), 401);
    }

    public function test_ver_perfil_no_devuelve_la_contrasena(): void
    {
        $d = MongoPrueba::sembrarUsuarios()['docente'];

        $r = $this->withSession(MongoPrueba::sesion($d, 'docente'))->getJson('/api/v1/perfil')->assertOk();

        $this->assertStringContainsString('docente@prueba.test', $r->getContent());
        $this->assertStringNotContainsString('password', $r->getContent());
        $this->assertStringNotContainsString('Clave-Docente-1', $r->getContent());
    }

    private function datosPerfil(array $extra = []): array
    {
        return $extra + ['nombre' => 'Nuevo Nombre', 'sexo' => 'M', 'grado' => '7', 'grupo' => 'B', 'jornada' => 'Tarde', 'imagen' => 'otra.png', 'correo' => 'estudiante@prueba.test'];
    }

    public function test_editar_perfil_actualiza_sin_cambiar_el_tipo_ni_la_clave(): void
    {
        $e = MongoPrueba::sembrarUsuarios()['estudiante'];

        $this->withSession(MongoPrueba::sesion($e, 'estudiante'))
            ->putJson('/api/v1/perfil', $this->datosPerfil(['tipo_registro' => 'administrador', 'password' => '']))
            ->assertOk()->assertExactJson(['Usuario editado correctamente.', 1]);

        $u = $this->usuario('estudiante@prueba.test');
        $this->assertSame('Nuevo Nombre', $u->nombre);
        $this->assertSame('estudiante', $u->tipo_registro);
        $this->assertSame('Clave-Estudiante-1', $u->password);
        $this->assertSame('Nuevo Nombre', session('nombre'));
        $this->assertSame('estudiante', session('tipo_registro'));
    }

    public function test_editar_perfil_con_clave_nueva_la_guarda_con_hash(): void
    {
        $e = MongoPrueba::sembrarUsuarios()['estudiante'];

        $this->withSession(MongoPrueba::sesion($e, 'estudiante'))->putJson('/api/v1/perfil', $this->datosPerfil(['password' => 'Otra-Clave-9']))->assertOk();

        $this->assertTrue(Contrasena::esHash($this->usuario('estudiante@prueba.test')->password));
        $this->assertTrue(Contrasena::verificar('Otra-Clave-9', $this->usuario('estudiante@prueba.test')->password));
    }

    public function test_editar_perfil_con_correo_de_otro_da_409(): void
    {
        $e = MongoPrueba::sembrarUsuarios()['estudiante'];

        $this->assertProblema($this->withSession(MongoPrueba::sesion($e, 'estudiante'))->putJson('/api/v1/perfil', $this->datosPerfil(['correo' => 'docente@prueba.test'])), 409);
    }

    public function test_editar_perfil_sanea_el_nombre(): void
    {
        $e = MongoPrueba::sembrarUsuarios()['estudiante'];

        $this->withSession(MongoPrueba::sesion($e, 'estudiante'))->putJson('/api/v1/perfil', $this->datosPerfil(['nombre' => '<script>x</script>Luis']))->assertOk();

        $this->assertSame('Luis', $this->usuario('estudiante@prueba.test')->nombre);
    }

    public function test_cambiar_password(): void
    {
        $e = MongoPrueba::sembrarUsuarios()['estudiante'];
        $sesion = MongoPrueba::sesion($e, 'estudiante');

        $r = $this->assertProblema($this->withSession($sesion)->putJson('/api/v1/perfil/password', ['password_old' => 'incorrecta', 'password_new' => 'Nueva-Clave-1']), 422);
        $r->assertJson(['campo' => 'password_old']);
        $this->assertSame('Clave-Estudiante-1', $this->usuario('estudiante@prueba.test')->password);

        $this->withSession($sesion)->putJson('/api/v1/perfil/password', ['password_old' => 'Clave-Estudiante-1', 'password_new' => 'Nueva-Clave-1'])
            ->assertOk()->assertExactJson(['¡Contraseña actualizada correctamente!', 1]);
        $this->assertTrue(Contrasena::verificar('Nueva-Clave-1', $this->usuario('estudiante@prueba.test')->password));

        $this->assertProblema($this->withSession($sesion)->putJson('/api/v1/perfil/password', ['password_old' => 'x', 'password_new' => 'abc']), 422);
        $this->assertProblema($this->withSession($sesion)->putJson('/api/v1/perfil/password', ['password_old' => ['x'], 'password_new' => 'Nueva-Clave-2']), 422);
    }

    public function test_login_con_clave_ya_hasheada_no_cambia_el_hash(): void
    {
        MongoPrueba::sembrarUsuarios();
        $hash = Contrasena::hacer('Clave-Nueva-1');
        MongoPrueba::base()->selectCollection('usuarios')->updateOne(['correo' => 'estudiante@prueba.test'], ['$set' => ['password' => $hash]]);

        $this->postJson('/api/v1/sesion', ['correo' => 'estudiante@prueba.test', 'password' => 'Clave-Nueva-1'])->assertJsonPath('1', 1);

        $this->assertSame($hash, $this->usuario('estudiante@prueba.test')->password);
    }

    private function assert422(string $verbo, string $uri, ?string $rol, array $cuerpo, string $campo, string $contexto): void
    {
        $antes = MongoPrueba::base()->selectCollection('usuarios')->countDocuments([]);
        $t = $rol === null ? $this : $this->withSession(MongoPrueba::sesion(MongoPrueba::sembrarUsuarios()[$rol], $rol));
        $antes = MongoPrueba::base()->selectCollection('usuarios')->countDocuments([]);

        $r = $this->assertProblema($t->json($verbo, $uri, $cuerpo), 422);

        $this->assertSame($campo, $r->json('campo'), $contexto);
        $this->assertArrayHasKey($campo, $r->json('errores'), $contexto);
        $this->assertSame($antes, MongoPrueba::base()->selectCollection('usuarios')->countDocuments([]), "{$contexto}: no debe modificar usuarios");
    }

    public function test_registro_publico_rechaza_entradas_invalidas(): void
    {
        $r = fn (array $extra) => $this->datosRegistro($extra);

        $this->assert422('POST', '/api/v1/registro', null, $r(['nombre' => ['x']]), 'nombre', 'nombre arreglo');
        $this->assert422('POST', '/api/v1/registro', null, $r(['correo' => ['$gt' => '']]), 'correo', 'correo operador');
        $this->assert422('POST', '/api/v1/registro', null, $r(['correo' => 'ana@prueba.test']), 'correo', 'correo en vez de usuario');
        $this->assert422('POST', '/api/v1/registro', null, $r(['password' => str_repeat('a', 300)]), 'password', 'password larga');
        $this->assert422('POST', '/api/v1/registro', null, ['correo' => 'ana@prueba.test', 'password' => 'x'], 'nombre', 'sin nombre');
    }

    public function test_perfil_y_password_rechazan_entradas_invalidas(): void
    {
        $this->assert422('PUT', '/api/v1/perfil/password', 'estudiante', ['password_old' => ['x'], 'password_new' => 'Nueva-123'], 'password_old', 'old arreglo');
        $this->assert422('PUT', '/api/v1/perfil/password', 'estudiante', ['password_old' => 'Clave-Estudiante-1', 'password_new' => '123'], 'password_new', 'new corta');
        $this->assert422('PUT', '/api/v1/perfil/password', 'estudiante', ['password_old' => 'Clave-Estudiante-1'], 'password_new', 'sin new');

        $this->assert422('PUT', '/api/v1/perfil', 'estudiante', $this->datosRegistro(['nombre' => ['x']]), 'nombre', 'perfil nombre arreglo');
        $this->assert422('PUT', '/api/v1/perfil', 'estudiante', $this->datosRegistro(['correo' => 'tiene espacio']), 'correo', 'perfil correo');
        $this->assert422('PUT', '/api/v1/perfil', 'estudiante', $this->datosRegistro(['password' => ['a']]), 'password', 'perfil password arreglo');
    }

    // ---- Rutas viejas retiradas ----

    public static function rutasViejas(): array
    {
        return [
            ['POST', '/api/login'], ['POST', '/api/registrar'], ['POST', '/api/cerrar-sesion'], ['GET', '/api/session-data'],
            ['GET', '/api/verificarLogin'], ['GET', '/api/mis-datos'], ['POST', '/api/editar-usuario-estudiante'], ['POST', '/api/cambiar-password'],
        ];
    }

    #[DataProvider('rutasViejas')]
    public function test_las_rutas_viejas_ya_no_existen(string $verbo, string $ruta): void
    {
        $this->json($verbo, $ruta)->assertStatus(404);
    }
}
