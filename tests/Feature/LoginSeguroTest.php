<?php

namespace Tests\Feature;

use App\Support\Contrasena;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class LoginSeguroTest extends TestCase
{
    use UsaMongoDePrueba;

    private function entrar(array $datos)
    {
        return $this->postJson('/api/login', $datos);
    }

    private function usuario(string $correo): ?object
    {
        return MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => $correo]);
    }

    public function test_inyeccion_en_password_o_correo_da_422_y_no_entra(): void
    {
        MongoPrueba::sembrarUsuarios();

        $this->entrar(['correo' => 'docente@prueba.test', 'password' => ['$ne' => '']])
            ->assertStatus(422)->assertJson(['campo' => 'password']);
        $this->entrar(['correo' => ['$ne' => ''], 'password' => 'Clave-Docente-1'])
            ->assertStatus(422)->assertJson(['campo' => 'correo']);

        $this->assertNull(session('logueado'));
    }

    public function test_login_correcto_con_clave_antigua_la_convierte_a_hash(): void
    {
        MongoPrueba::sembrarUsuarios();

        $this->entrar(['correo' => 'docente@prueba.test', 'password' => 'Clave-Docente-1'])
            ->assertOk()->assertJsonPath('1', 1)->assertJsonPath('2', 'docente');

        $guardada = $this->usuario('docente@prueba.test')->password;
        $this->assertTrue(Contrasena::esHash($guardada));
        $this->assertTrue(Contrasena::verificar('Clave-Docente-1', $guardada));
        $this->assertSame('ok', session('logueado'));

        $this->entrar(['correo' => 'docente@prueba.test', 'password' => 'Clave-Docente-1'])->assertJsonPath('1', 1);
    }

    public function test_login_con_clave_ya_hasheada_no_cambia_el_hash(): void
    {
        MongoPrueba::sembrarUsuarios();
        $hash = Contrasena::hacer('Clave-Nueva-1');
        MongoPrueba::base()->selectCollection('usuarios')->updateOne(['correo' => 'estudiante@prueba.test'], ['$set' => ['password' => $hash]]);

        $this->entrar(['correo' => 'estudiante@prueba.test', 'password' => 'Clave-Nueva-1'])->assertJsonPath('1', 1);

        $this->assertSame($hash, $this->usuario('estudiante@prueba.test')->password);
    }

    public function test_clave_incorrecta_y_cuenta_inexistente_responden_igual(): void
    {
        MongoPrueba::sembrarUsuarios();

        $mala = $this->entrar(['correo' => 'docente@prueba.test', 'password' => 'mal'])->assertOk()->json();
        $noExiste = $this->entrar(['correo' => 'nadie@prueba.test', 'password' => 'mal'])->assertOk()->json();

        $this->assertSame(['Usuario y/o contraseña incorrecta', 0], $mala);
        $this->assertSame($mala, $noExiste);
        $this->assertNull(session('logueado'));
    }

    public function test_clave_vacia_nunca_entra(): void
    {
        MongoPrueba::sembrarUsuarios();
        MongoPrueba::base()->selectCollection('usuarios')->updateOne(['correo' => 'estudiante@prueba.test'], ['$unset' => ['password' => '']]);

        $this->entrar(['correo' => 'estudiante@prueba.test', 'password' => ''])->assertJsonPath('1', 0);
        $this->entrar(['correo' => 'estudiante@prueba.test', 'password' => 'algo'])->assertJsonPath('1', 0);
        $this->assertNull(session('logueado'));
    }

    public function test_docente_inactivo_conserva_su_mensaje(): void
    {
        MongoPrueba::sembrarUsuarios();
        MongoPrueba::base()->selectCollection('usuarios')->updateOne(['correo' => 'docente@prueba.test'], ['$set' => ['estado' => 'Inactivo']]);

        $r = $this->entrar(['correo' => 'docente@prueba.test', 'password' => 'Clave-Docente-1'])->assertOk()->json();

        $this->assertSame(0, $r[1]);
        $this->assertStringContainsString('Inactivo', $r[0]);
        $this->assertNull(session('logueado'));
    }

    public function test_login_inicia_la_sesion_con_su_perfil(): void
    {
        MongoPrueba::sembrarUsuarios();

        $this->entrar(['correo' => 'admin@prueba.test', 'password' => 'Clave-Admin-1'])->assertJsonPath('1', 1);

        $this->assertSame('administrador', session('tipo_registro'));
        $this->assertSame('ok', session('logueado'));
    }

    public function test_limite_de_intentos(): void
    {
        MongoPrueba::sembrarUsuarios();

        for ($i = 0; $i < 5; $i++) {
            $this->entrar(['correo' => 'docente@prueba.test', 'password' => 'mal'])->assertOk();
        }

        $this->entrar(['correo' => 'docente@prueba.test', 'password' => 'Clave-Docente-1'])
            ->assertStatus(429)->assertHeader('Retry-After')->assertJson(['mensaje' => 'Demasiados intentos. Espera un minuto.']);
        $this->entrar(['correo' => 'DOCENTE@prueba.test', 'password' => 'mal'])->assertStatus(429);
        $this->entrar(['correo' => 'estudiante@prueba.test', 'password' => 'Clave-Estudiante-1'])->assertOk()->assertJsonPath('1', 1);
    }
}
