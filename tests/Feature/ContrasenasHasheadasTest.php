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
        return $this->postJson('/api/v1/sesion', ['correo' => $correo, 'password' => $clave])->json('1') === 1;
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
        $this->postJson('/api/v1/registro', [
            'nombre' => 'Nueva', 'sexo' => 'F', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'x',
            'correo' => 'nueva@prueba.test', 'password' => 'Clave-Nueva-1', 'imagen' => '',
        ])->assertCreated();

        $this->assertHash('nueva@prueba.test', 'Clave-Nueva-1');
    }

    public function test_el_administrador_registra_docente_y_estudiante_con_hash(): void
    {
        $s = $this->admin();

        $this->withSession($s)->postJson('/api/v1/docentes', [
            'nombre' => 'Doc Nuevo', 'correo' => 'docnuevo@prueba.test', 'password' => 'Clave-Doc-9', 'sexo' => 'Masculino',
            'direccion' => 'x', 'identificacion' => '1', 'telefono' => '1',
        ])->assertCreated();
        $this->withSession($s)->postJson('/api/v1/estudiantes', [
            'nombre' => 'Est Nuevo', 'correo' => 'estnuevo@prueba.test', 'password' => 'Clave-Est-9', 'sexo' => 'F',
            'grado' => '6', 'grupo' => 'A', 'jornada' => 'x', 'imagen' => '', 'tipo_registro' => 'estudiante',
        ])->assertCreated();

        $this->assertHash('docnuevo@prueba.test', 'Clave-Doc-9');
        $this->assertHash('estnuevo@prueba.test', 'Clave-Est-9');
    }

    public function test_edicion_con_clave_nueva_guarda_hash_y_sin_clave_conserva(): void
    {
        $s = $this->admin();
        $docente = $this->u['docente'];
        $base = ['nombre' => 'Docente', 'correo' => 'docente@prueba.test', 'sexo' => 'Masculino',
            'direccion' => 'x', 'identificacion' => '1', 'telefono' => '1', 'estado' => 'Activo', 'imagen' => ''];

        $this->withSession($s)->putJson('/api/v1/docentes/'.$docente['_id'], $base + ['password' => 'Clave-Cambiada-1'])->assertOk();
        $this->assertHash('docente@prueba.test', 'Clave-Cambiada-1');

        $antes = $this->usuario('docente@prueba.test')->password;
        $this->withSession($s)->putJson('/api/v1/docentes/'.$docente['_id'], $base + ['password' => ''])->assertOk();
        $this->assertSame($antes, $this->usuario('docente@prueba.test')->password);

        $est = $this->u['estudiante'];
        $this->withSession($s)->putJson('/api/v1/estudiantes/'.$est['_id'], [
            'nombre' => 'Est', 'sexo' => 'F', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'x',
            'correo' => 'estudiante@prueba.test', 'password' => 'Clave-Est-Nueva', 'imagen' => '', 'tipo_registro' => 'estudiante', 'estado' => 'Activo',
        ])->assertOk();
        $this->assertHash('estudiante@prueba.test', 'Clave-Est-Nueva');
    }

}
