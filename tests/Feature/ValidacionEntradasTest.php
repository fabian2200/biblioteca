<?php

namespace Tests\Feature;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class ValidacionEntradasTest extends TestCase
{
    use UsaMongoDePrueba;

    private array $u;

    private function sesion(string $rol): array
    {
        return MongoPrueba::sesion($this->u[$rol], $rol);
    }

    private function usuarios(): int
    {
        return MongoPrueba::base()->selectCollection('usuarios')->countDocuments([]);
    }

    private function assert422(string $uri, string $rol, array $cuerpo, string $campo, string $contexto): void
    {
        $antes = $this->usuarios();
        $t = $rol === 'anonimo' ? $this : $this->withSession($this->sesion($rol));

        $r = $t->postJson($uri, $cuerpo)->assertStatus(422)->assertJsonStructure(['detail', 'campo', 'errores']);

        $this->assertSame($campo, $r->json('campo'), $contexto);
        $this->assertArrayHasKey($campo, $r->json('errores'), $contexto);
        $this->assertSame($antes, $this->usuarios(), "{$contexto}: no debe modificar usuarios");
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->u = MongoPrueba::sembrarUsuarios();
    }

    private function registro(array $extra = []): array
    {
        return $extra + ['nombre' => 'Ana', 'sexo' => 'F', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'x',
            'correo' => 'ana@prueba.test', 'password' => 'Clave-Ana-1', 'imagen' => ''];
    }

    public function test_formularios_de_administracion(): void
    {
        $docente = ['nombre' => 'Doc', 'correo' => 'nuevo@prueba.test', 'password' => 'Clave-Doc-1', 'sexo' => 'Masculino',
            'direccion' => 'x', 'identificacion' => 123, 'telefono' => 300];

        $this->assert422('/api/v1/docentes', 'administrador', ['nombre' => ['x']] + $docente, 'nombre', 'docente nombre');
        $this->assert422('/api/v1/docentes', 'administrador', ['correo' => 'mal'] + $docente, 'correo', 'docente correo');
        $this->assert422('/api/v1/docentes', 'administrador', array_diff_key($docente, ['password' => 1]), 'password', 'docente sin clave');
        $this->assert422('/api/v1/estudiantes', 'administrador', $this->registro(['nombre' => str_repeat('a', 300), 'tipo_registro' => 'estudiante']), 'nombre', 'estudiante nombre largo');
    }

    public function test_numeros_json_en_campos_de_texto_siguen_valiendo(): void
    {
        $this->withSession($this->sesion('administrador'))->postJson('/api/v1/docentes', [
            'nombre' => 'Doc', 'correo' => 'num@prueba.test', 'password' => 'Clave-Doc-1', 'sexo' => 'Femenino',
            'direccion' => 'x', 'identificacion' => 123456, 'telefono' => 3001234567,
        ])->assertCreated()->assertJsonPath('1', 1);
    }

}
