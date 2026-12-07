<?php

namespace Tests\Feature;

use App\Support\Contrasena;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class CredencialesOcultasTest extends TestCase
{
    use UsaMongoDePrueba;

    private function passwordGuardada(mixed $id): ?string
    {
        $doc = MongoPrueba::base()->selectCollection('usuarios')->findOne(['_id' => $id]);

        return $doc->password ?? null;
    }

    private function assertSinCredenciales(string $contenido): void
    {
        $this->assertStringNotContainsString('"password"', $contenido);
        foreach (['Clave-Docente-1', 'Clave-Estudiante-1', 'Clave-Admin-1'] as $valor) {
            $this->assertStringNotContainsString($valor, $contenido);
        }
    }

    public function test_los_listados_no_devuelven_password(): void
    {
        $admin = MongoPrueba::sembrarUsuarios()['administrador'];

        foreach (['/api/v1/docentes', '/api/v1/estudiantes'] as $ruta) {
            $respuesta = $this->withSession(MongoPrueba::sesion($admin, 'administrador'))->getJson($ruta)->assertOk();
            $this->assertStringContainsString('@prueba.test', $respuesta->getContent(), $ruta.' debe devolver usuarios');
            $this->assertSinCredenciales($respuesta->getContent());
        }
    }

    public static function sinPassword(): array
    {
        return ['ausente' => [[]], 'vacia' => [['password' => '']]];
    }

    #[DataProvider('sinPassword')]
    public function test_editar_docente_sin_password_conserva_la_guardada(array $extra): void
    {
        $usuarios = MongoPrueba::sembrarUsuarios();
        $docente = $usuarios['docente'];

        $this->withSession(MongoPrueba::sesion($usuarios['administrador'], 'administrador'))->putJson('/api/v1/docentes/'.$docente['_id'], $extra + [
            'correo' => 'docente@prueba.test', 'direccion' => 'Calle 1',
            'identificacion' => '123', 'nombre' => 'Docente Editado', 'sexo' => 'F', 'telefono' => '300',
            'estado' => 'Activo', 'imagen' => 'avatar.png',
        ])->assertOk();

        $this->assertSame('Clave-Docente-1', $this->passwordGuardada($docente['_id']));
    }

    #[DataProvider('sinPassword')]
    public function test_editar_estudiante_admin_sin_password_conserva_la_guardada(array $extra): void
    {
        $usuarios = MongoPrueba::sembrarUsuarios();
        $estudiante = $usuarios['estudiante'];

        $this->withSession(MongoPrueba::sesion($usuarios['administrador'], 'administrador'))->putJson('/api/v1/estudiantes/'.$estudiante['_id'], $extra + [
            'nombre' => 'Estudiante Editado', 'sexo' => 'M', 'grado' => '6',
            'grupo' => 'A', 'jornada' => 'Mañana', 'tipo_registro' => 'estudiante', 'imagen' => 'avatar.png',
            'correo' => 'estudiante@prueba.test', 'estado' => 'Activo',
        ])->assertOk();

        $this->assertSame('Clave-Estudiante-1', $this->passwordGuardada($estudiante['_id']));
    }

    public function test_editar_con_password_nuevo_lo_cambia(): void
    {
        $usuarios = MongoPrueba::sembrarUsuarios();
        $docente = $usuarios['docente'];

        $this->withSession(MongoPrueba::sesion($usuarios['administrador'], 'administrador'))->putJson('/api/v1/docentes/'.$docente['_id'], [
            'correo' => 'docente@prueba.test', 'direccion' => 'Calle 1',
            'identificacion' => '123', 'nombre' => 'Docente Editado', 'password' => 'Otra-Clave-9', 'sexo' => 'F',
            'telefono' => '300', 'estado' => 'Activo', 'imagen' => 'avatar.png',
        ])->assertOk();

        // Desde la Fase 3 la contraseña nueva se guarda con hash.
        $this->assertTrue(Contrasena::verificar('Otra-Clave-9', $this->passwordGuardada($docente['_id'])));
        $this->assertTrue(Contrasena::esHash($this->passwordGuardada($docente['_id'])));
    }
}
