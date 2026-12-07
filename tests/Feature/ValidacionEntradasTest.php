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

        $r = $t->postJson($uri, $cuerpo)->assertStatus(422)->assertJsonStructure(['mensaje', 'campo', 'errores']);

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

    public function test_registro_publico_rechaza_entradas_invalidas(): void
    {
        $this->assert422('/api/registrar', 'anonimo', $this->registro(['nombre' => ['x']]), 'nombre', 'nombre arreglo');
        $this->assert422('/api/registrar', 'anonimo', $this->registro(['correo' => ['$gt' => '']]), 'correo', 'correo operador');
        $this->assert422('/api/registrar', 'anonimo', $this->registro(['correo' => 'no-es-correo']), 'correo', 'correo mal formado');
        $this->assert422('/api/registrar', 'anonimo', $this->registro(['password' => str_repeat('a', 300)]), 'password', 'password larga');
        $this->assert422('/api/registrar', 'anonimo', ['correo' => 'ana@prueba.test', 'password' => 'x'], 'nombre', 'sin nombre');
    }

    public function test_cambiar_password_y_perfil_propio(): void
    {
        $this->assert422('/api/cambiar-password', 'estudiante', ['password_old' => ['x'], 'password_new' => 'Nueva-123'], 'password_old', 'old arreglo');
        $this->assert422('/api/cambiar-password', 'estudiante', ['password_old' => 'Clave-Estudiante-1', 'password_new' => '123'], 'password_new', 'new corta');
        $this->assert422('/api/cambiar-password', 'estudiante', ['password_old' => 'Clave-Estudiante-1'], 'password_new', 'sin new');

        $this->assert422('/api/editar-usuario-estudiante', 'estudiante', $this->registro(['nombre' => ['x']]), 'nombre', 'perfil nombre arreglo');
        $this->assert422('/api/editar-usuario-estudiante', 'estudiante', $this->registro(['correo' => 'mal']), 'correo', 'perfil correo');
        $this->assert422('/api/editar-usuario-estudiante', 'estudiante', $this->registro(['password' => ['a']]), 'password', 'perfil password arreglo');
    }

    public function test_formularios_de_administracion(): void
    {
        $docente = ['nombre' => 'Doc', 'correo' => 'nuevo@prueba.test', 'password' => 'Clave-Doc-1', 'sexo' => 'Masculino',
            'direccion' => 'x', 'identificacion' => 123, 'telefono' => 300];

        $this->assert422('/api/registro-docente', 'administrador', ['nombre' => ['x']] + $docente, 'nombre', 'docente nombre');
        $this->assert422('/api/registro-docente', 'administrador', ['correo' => 'mal'] + $docente, 'correo', 'docente correo');
        $this->assert422('/api/registro-docente', 'administrador', array_diff_key($docente, ['password' => 1]), 'password', 'docente sin clave');
        $this->assert422('/api/registro-estudiante', 'administrador', $this->registro(['nombre' => str_repeat('a', 300), 'tipo_registro' => 'estudiante']), 'nombre', 'estudiante nombre largo');
        $this->assert422('/api/editar-docente', 'administrador', ['_id' => ['x']] + $docente + ['estado' => 'Activo'], '_id', 'editar docente _id');
        $this->assert422('/api/editar-estudiante', 'administrador', ['correo' => ['$ne' => '']] + $this->registro(['_id' => (string) new ObjectId()]), 'correo', 'editar estudiante correo');
    }

    public function test_numeros_json_en_campos_de_texto_siguen_valiendo(): void
    {
        $this->withSession($this->sesion('administrador'))->postJson('/api/registro-docente', [
            'nombre' => 'Doc', 'correo' => 'num@prueba.test', 'password' => 'Clave-Doc-1', 'sexo' => 'Femenino',
            'direccion' => 'x', 'identificacion' => 123456, 'telefono' => 3001234567,
        ])->assertOk()->assertJsonPath('1', 1);
    }

    public function test_publicaciones_foros_y_respuestas(): void
    {
        $this->assert422('/api/guardar-publicacion', 'estudiante', ['detalle' => ['x']], 'detalle', 'publicacion arreglo');
        $this->assert422('/api/guardar-publicacion', 'estudiante', ['detalle' => str_repeat('a', 5001)], 'detalle', 'publicacion larga');
        $this->assert422('/api/guardar-publicacion', 'estudiante', [], 'detalle', 'publicacion vacia');

        $foro = ['ids' => ['abc'], 'titulo' => 'T', 'descripcion' => '<p>x</p>', 'id_contenido' => 1, 'tipo_contenido' => 'N', 'ruta' => 'contenido/1/N'];
        $this->assert422('/api/crear-foro', 'docente', ['ids' => 'no-lista'] + $foro, 'ids', 'foro ids no lista');
        $this->assert422('/api/crear-foro', 'docente', ['titulo' => ['x']] + $foro, 'titulo', 'foro titulo arreglo');
        $this->assert422('/api/crear-foro', 'docente', array_diff_key($foro, ['descripcion' => 1]), 'descripcion', 'foro sin descripcion');

        $this->assert422('/api/guardar-respuesta', 'estudiante', ['id_foro' => (string) new ObjectId(), 'respuesta' => ['x']], 'respuesta', 'respuesta arreglo');
        $this->assert422('/api/guardar-respuesta', 'estudiante', ['respuesta' => 'hola'], 'id_foro', 'respuesta sin foro');
        $this->assert422('/api/guardar-respuesta-comentario', 'estudiante', ['id_comentario' => ['x'], 'respuesta' => 'hola'], 'id_comentario', 'respuesta comentario arreglo');
    }

    public function test_el_login_responde_con_la_misma_forma_de_error(): void
    {
        $this->postJson('/api/login', ['correo' => 'docente@prueba.test', 'password' => ['$ne' => '']])
            ->assertStatus(422)->assertJsonStructure(['mensaje', 'campo', 'errores'])->assertJson(['campo' => 'password']);
    }
}
