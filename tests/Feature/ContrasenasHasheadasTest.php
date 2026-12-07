<?php

namespace Tests\Feature;

use App\Support\Contrasena;
use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class ContrasenasHasheadasTest extends TestCase
{
    use UsaMongoDePrueba;

    private array $u;

    private function usuario(string $correo): ?object
    {
        return MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => $correo]);
    }

    private function admin(): array
    {
        $this->u = MongoPrueba::sembrarUsuarios();

        return MongoPrueba::sesion($this->u['administrador'], 'administrador');
    }

    private function puedeEntrar(string $correo, string $clave): bool
    {
        return $this->postJson('/api/login', ['correo' => $correo, 'password' => $clave])->json('1') === 1;
    }

    private function assertHash(string $correo, string $clave): void
    {
        $guardada = $this->usuario($correo)->password;
        $this->assertTrue(Contrasena::esHash($guardada), "La contraseña de {$correo} debe estar hasheada");
        $this->assertTrue(Contrasena::verificar($clave, $guardada));
        $this->assertTrue($this->puedeEntrar($correo, $clave));
    }

    public function test_registro_publico_guarda_hash(): void
    {
        $this->postJson('/api/registrar', [
            'nombre' => 'Nueva', 'sexo' => 'F', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'x',
            'correo' => 'nueva@prueba.test', 'password' => 'Clave-Nueva-1', 'imagen' => '',
        ])->assertOk();

        $this->assertHash('nueva@prueba.test', 'Clave-Nueva-1');
    }

    public function test_el_administrador_registra_docente_y_estudiante_con_hash(): void
    {
        $s = $this->admin();

        $this->withSession($s)->postJson('/api/registro-docente', [
            'nombre' => 'Doc Nuevo', 'correo' => 'docnuevo@prueba.test', 'password' => 'Clave-Doc-9', 'sexo' => 'Masculino',
            'direccion' => 'x', 'identificacion' => '1', 'telefono' => '1',
        ])->assertOk();
        $this->withSession($s)->postJson('/api/registro-estudiante', [
            'nombre' => 'Est Nuevo', 'correo' => 'estnuevo@prueba.test', 'password' => 'Clave-Est-9', 'sexo' => 'F',
            'grado' => '6', 'grupo' => 'A', 'jornada' => 'x', 'imagen' => '', 'tipo_registro' => 'estudiante',
        ])->assertOk();

        $this->assertHash('docnuevo@prueba.test', 'Clave-Doc-9');
        $this->assertHash('estnuevo@prueba.test', 'Clave-Est-9');
    }

    public function test_edicion_con_clave_nueva_guarda_hash_y_sin_clave_conserva(): void
    {
        $s = $this->admin();
        $docente = $this->u['docente'];
        $base = ['_id' => (string) $docente['_id'], 'nombre' => 'Docente', 'correo' => 'docente@prueba.test', 'sexo' => 'Masculino',
            'direccion' => 'x', 'identificacion' => '1', 'telefono' => '1', 'estado' => 'Activo', 'imagen' => ''];

        $this->withSession($s)->postJson('/api/editar-docente', $base + ['password' => 'Clave-Cambiada-1'])->assertOk();
        $this->assertHash('docente@prueba.test', 'Clave-Cambiada-1');

        $antes = $this->usuario('docente@prueba.test')->password;
        $this->withSession($s)->postJson('/api/editar-docente', $base + ['password' => ''])->assertOk();
        $this->assertSame($antes, $this->usuario('docente@prueba.test')->password);

        $est = $this->u['estudiante'];
        $this->withSession($s)->postJson('/api/editar-estudiante', [
            '_id' => (string) $est['_id'], 'nombre' => 'Est', 'sexo' => 'F', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'x',
            'correo' => 'estudiante@prueba.test', 'password' => 'Clave-Est-Nueva', 'imagen' => '', 'tipo_registro' => 'estudiante', 'estado' => 'Activo',
        ])->assertOk();
        $this->assertHash('estudiante@prueba.test', 'Clave-Est-Nueva');
    }

    public function test_edicion_de_perfil_propio_con_clave_nueva_guarda_hash(): void
    {
        $u = MongoPrueba::sembrarUsuarios();

        $this->withSession(MongoPrueba::sesion($u['estudiante'], 'estudiante'))->postJson('/api/editar-usuario-estudiante', [
            'nombre' => 'Est', 'sexo' => 'F', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'x',
            'correo' => 'estudiante@prueba.test', 'password' => 'Clave-Propia-2', 'imagen' => '',
        ])->assertOk();

        $this->assertHash('estudiante@prueba.test', 'Clave-Propia-2');
    }

    public function test_cambiar_password_verifica_la_anterior_y_guarda_hash(): void
    {
        $u = MongoPrueba::sembrarUsuarios();
        $s = MongoPrueba::sesion($u['estudiante'], 'estudiante');

        $mal = $this->withSession($s)->postJson('/api/cambiar-password', ['password_old' => 'incorrecta', 'password_new' => 'Nueva-Clave-3'])
            ->assertOk()->json();
        $this->assertSame(0, $mal[1]);
        $this->assertSame('Clave-Estudiante-1', $this->usuario('estudiante@prueba.test')->password);

        // la guardada está en claro (cuenta antigua): también debe poder cambiarse
        $ok = $this->withSession($s)->postJson('/api/cambiar-password', ['password_old' => 'Clave-Estudiante-1', 'password_new' => 'Nueva-Clave-3'])
            ->assertOk()->json();
        $this->assertSame(1, $ok[1]);
        $this->assertHash('estudiante@prueba.test', 'Nueva-Clave-3');
        $this->assertFalse($this->puedeEntrar('estudiante@prueba.test', 'Clave-Estudiante-1'));

        // y ahora con la guardada ya hasheada
        $this->withSession($s)->postJson('/api/cambiar-password', ['password_old' => 'Nueva-Clave-3', 'password_new' => 'Otra-Clave-4'])->assertOk();
        $this->assertHash('estudiante@prueba.test', 'Otra-Clave-4');
    }
}
