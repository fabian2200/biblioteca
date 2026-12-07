<?php

namespace Tests\Feature;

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

        foreach (['/api/listar-docentes', '/api/listar-estudiantes', '/api/listar-usuarios-comunidad'] as $ruta) {
            $respuesta = $this->withSession(MongoPrueba::sesion($admin, 'administrador'))->getJson($ruta)->assertOk();
            $this->assertStringContainsString('@prueba.test', $respuesta->getContent(), $ruta.' debe devolver usuarios');
            $this->assertSinCredenciales($respuesta->getContent());
        }
    }

    public function test_mis_datos_no_devuelve_password(): void
    {
        $docente = MongoPrueba::sembrarUsuarios()['docente'];

        $respuesta = $this->withSession(MongoPrueba::sesion($docente, 'docente'))->getJson('/api/mis-datos')->assertOk();

        $this->assertStringContainsString('docente@prueba.test', $respuesta->getContent());
        $this->assertSinCredenciales($respuesta->getContent());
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

        $this->withSession(MongoPrueba::sesion($usuarios['administrador'], 'administrador'))->postJson('/api/editar-docente', $extra + [
            '_id' => (string) $docente['_id'], 'correo' => 'docente@prueba.test', 'direccion' => 'Calle 1',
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

        $this->withSession(MongoPrueba::sesion($usuarios['administrador'], 'administrador'))->postJson('/api/editar-estudiante', $extra + [
            '_id' => (string) $estudiante['_id'], 'nombre' => 'Estudiante Editado', 'sexo' => 'M', 'grado' => '6',
            'grupo' => 'A', 'jornada' => 'Mañana', 'tipo_registro' => 'estudiante', 'imagen' => 'avatar.png',
            'correo' => 'estudiante@prueba.test', 'estado' => 'Activo',
        ])->assertOk();

        $this->assertSame('Clave-Estudiante-1', $this->passwordGuardada($estudiante['_id']));
    }

    #[DataProvider('sinPassword')]
    public function test_editar_perfil_sin_password_conserva_la_guardada(array $extra): void
    {
        $estudiante = MongoPrueba::sembrarUsuarios()['estudiante'];

        $this->withSession(MongoPrueba::sesion($estudiante, 'estudiante'))
            ->postJson('/api/editar-usuario-estudiante', $extra + [
                'nombre' => 'Estudiante Perfil', 'sexo' => 'M', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'Mañana',
                'tipo_registro' => 'estudiante', 'imagen' => 'avatar.png', 'correo' => 'estudiante@prueba.test',
            ])->assertOk();

        $this->assertSame('Clave-Estudiante-1', $this->passwordGuardada($estudiante['_id']));
    }

    public function test_editar_con_password_nuevo_lo_cambia(): void
    {
        $usuarios = MongoPrueba::sembrarUsuarios();
        $docente = $usuarios['docente'];

        $this->withSession(MongoPrueba::sesion($usuarios['administrador'], 'administrador'))->postJson('/api/editar-docente', [
            '_id' => (string) $docente['_id'], 'correo' => 'docente@prueba.test', 'direccion' => 'Calle 1',
            'identificacion' => '123', 'nombre' => 'Docente Editado', 'password' => 'Otra-Clave-9', 'sexo' => 'F',
            'telefono' => '300', 'estado' => 'Activo', 'imagen' => 'avatar.png',
        ])->assertOk();

        // Desde la Fase 3 la contraseña nueva se guarda con hash.
        $this->assertTrue(\App\Support\Contrasena::verificar('Otra-Clave-9', $this->passwordGuardada($docente['_id'])));
        $this->assertTrue(\App\Support\Contrasena::esHash($this->passwordGuardada($docente['_id'])));
    }
}
