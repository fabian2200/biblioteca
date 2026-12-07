<?php

namespace Tests\Feature;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class HtmlSaneadoTest extends TestCase
{
    use UsaMongoDePrueba;

    private const XSS = '<img src=x onerror=alert(1)>';

    public function test_el_administrador_registra_nombres_sin_html(): void
    {
        $u = MongoPrueba::sembrarUsuarios();

        $this->withSession(MongoPrueba::sesion($u['administrador'], 'administrador'))->postJson('/api/v1/docentes', [
            'nombre' => '<script>alert(1)</script>Luis', 'correo' => 'luis@prueba.test', 'password' => 'Clave-Luis-1', 'sexo' => 'Masculino',
            'direccion' => 'x', 'identificacion' => '1', 'telefono' => '1',
        ])->assertCreated();

        $this->assertSame('Luis', MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => 'luis@prueba.test'])->nombre);
    }

}
