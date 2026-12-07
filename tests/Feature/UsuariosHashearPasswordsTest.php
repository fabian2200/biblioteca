<?php

namespace Tests\Feature;

use App\Support\Contrasena;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class UsuariosHashearPasswordsTest extends TestCase
{
    use UsaMongoDePrueba;

    private function password(string $correo): mixed
    {
        return MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => $correo])->password ?? null;
    }

    public function test_sin_confirmar_respaldo_no_toca_nada(): void
    {
        MongoPrueba::sembrarUsuarios();

        $this->artisan('usuarios:hashear-passwords')->assertFailed();

        $this->assertSame('Clave-Docente-1', $this->password('docente@prueba.test'));
    }

    public function test_convierte_solo_las_claves_en_claro_y_es_idempotente(): void
    {
        MongoPrueba::sembrarUsuarios();
        $hash = Contrasena::hacer('Ya-Hasheada-1');
        $usuarios = MongoPrueba::base()->selectCollection('usuarios');
        $usuarios->updateOne(['correo' => 'estudiante@prueba.test'], ['$set' => ['password' => $hash]]);
        $usuarios->insertOne(['correo' => 'sin@prueba.test', 'nombre' => 'Sin clave', 'tipo_registro' => 'estudiante']);

        $this->artisan('usuarios:hashear-passwords', ['--confirmo-respaldo' => true])->expectsOutputToContain('Convertidas: 2')->assertSuccessful();

        $this->assertSame($hash, $this->password('estudiante@prueba.test'));
        $this->assertTrue(Contrasena::verificar('Clave-Docente-1', $this->password('docente@prueba.test')));
        $this->assertTrue(Contrasena::verificar('Clave-Admin-1', $this->password('admin@prueba.test')));
        $this->assertNull($this->password('sin@prueba.test'));

        $this->artisan('usuarios:hashear-passwords', ['--confirmo-respaldo' => true])->expectsOutputToContain('Convertidas: 0')->assertSuccessful();
    }
}
