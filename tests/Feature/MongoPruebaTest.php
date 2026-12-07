<?php

namespace Tests\Feature;

use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class MongoPruebaTest extends TestCase
{
    use UsaMongoDePrueba;

    public function test_el_guardia_rechaza_una_base_que_no_termina_en_test(): void
    {
        config(['mongo.database' => 'ped_biblioteca']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('_test');

        MongoPrueba::base();
    }

    public function test_reiniciar_deja_la_base_vacia(): void
    {
        MongoPrueba::base()->selectCollection('muestra')->insertOne(['a' => 1]);

        MongoPrueba::reiniciar();

        $this->assertCount(0, iterator_to_array(MongoPrueba::base()->listCollections()));
    }

    public function test_sembrar_usuarios_crea_uno_por_rol(): void
    {
        $usuarios = MongoPrueba::sembrarUsuarios();

        $this->assertSame(['estudiante', 'docente', 'administrador'], array_keys($usuarios));

        $coleccion = MongoPrueba::base()->selectCollection('usuarios');
        $this->assertSame(3, $coleccion->countDocuments([]));

        foreach ($usuarios as $rol => $datos) {
            $doc = $coleccion->findOne(['correo' => $datos['correo']]);
            $this->assertSame($rol, $doc->tipo_registro);
        }

        $admin = $coleccion->findOne(['tipo_registro' => 'administrador']);
        $this->assertFalse(property_exists($admin, 'estado'));
    }
}
