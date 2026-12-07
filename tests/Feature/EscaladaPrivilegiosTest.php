<?php

namespace Tests\Feature;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class EscaladaPrivilegiosTest extends TestCase
{
    use UsaMongoDePrueba;

    private function sesionEstudiante(): array
    {
        $u = MongoPrueba::sembrarUsuarios()['estudiante'];

        return ['id' => (string) $u['_id'], 'logueado' => 'ok', 'tipo_registro' => 'estudiante',
            'nombre' => 'Estudiante', 'correo' => $u['correo'], 'imagen' => ''];
    }

    private function datos(array $extra = []): array
    {
        return $extra + ['nombre' => 'Nuevo Nombre', 'sexo' => 'M', 'grado' => '6', 'grupo' => 'A',
            'jornada' => 'Mañana', 'correo' => 'estudiante@prueba.test', 'imagen' => ''];
    }

    private function perfil(string $id): ?object
    {
        return MongoPrueba::base()->selectCollection('usuarios')->findOne(['_id' => new ObjectId($id)]);
    }

    public function test_estudiante_no_puede_hacerse_administrador(): void
    {
        $s = $this->sesionEstudiante();

        $this->withSession($s)->postJson('/api/editar-usuario-estudiante', $this->datos(['tipo_registro' => 'administrador']))->assertOk();

        $this->assertSame('estudiante', $this->perfil($s['id'])->tipo_registro);
        $this->assertSame('estudiante', session('tipo_registro'));
    }

    public function test_edicion_normal_sigue_funcionando(): void
    {
        $s = $this->sesionEstudiante();

        $this->withSession($s)->postJson('/api/editar-usuario-estudiante', $this->datos(['correo' => 'nuevo@prueba.test']))->assertOk();

        $this->assertSame('Nuevo Nombre', $this->perfil($s['id'])->nombre);
        $this->assertSame('Nuevo Nombre', session('nombre'));
        $this->assertSame('estudiante', session('tipo_registro'));
    }

    public function test_correo_duplicado_se_rechaza_como_hoy(): void
    {
        $s = $this->sesionEstudiante();

        $this->withSession($s)->postJson('/api/editar-usuario-estudiante', $this->datos(['correo' => 'docente@prueba.test']))
            ->assertOk()->assertJsonPath('1', 0);

        $this->assertNotSame('Nuevo Nombre', $this->perfil($s['id'])->nombre ?? null);
    }
}
