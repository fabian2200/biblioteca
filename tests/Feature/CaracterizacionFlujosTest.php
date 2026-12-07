<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/**
 * Fija el comportamiento actual y legítimo de la app (no sus defectos conocidos)
 * para que las fases de endurecimiento no bloqueen a usuarios legítimos.
 */
class CaracterizacionFlujosTest extends TestCase
{
    use UsaMongoDePrueba;

    public static function roles(): array
    {
        return [
            'estudiante' => ['estudiante'],
            'docente' => ['docente'],
            'administrador' => ['administrador'],
        ];
    }

    #[DataProvider('roles')]
    public function test_login_correcto_por_rol(string $rol): void
    {
        $usuario = MongoPrueba::sembrarUsuarios()[$rol];

        $respuesta = $this->postJson('/api/login', [
            'correo' => $usuario['correo'],
            'password' => $usuario['password'],
        ]);

        $respuesta->assertOk();
        $respuesta->assertExactJson(['Bienvenido Usuario '.$rol, 1, $rol]);
    }

    public function test_login_con_clave_incorrecta(): void
    {
        $usuario = MongoPrueba::sembrarUsuarios()['docente'];

        $json = $this->postJson('/api/login', [
            'correo' => $usuario['correo'],
            'password' => 'clave-equivocada',
        ])->assertOk()->json();

        $this->assertSame(0, $json[1]);
    }

    public function test_login_con_correo_inexistente_o_sin_parametros_no_da_500(): void
    {
        MongoPrueba::sembrarUsuarios();

        $inexistente = $this->postJson('/api/login', ['correo' => 'nadie@prueba.test', 'password' => 'x'])
            ->assertOk()->json();
        $sinParametros = $this->postJson('/api/login', [])->assertOk()->json();

        $this->assertSame(0, $inexistente[1]);
        $this->assertSame(0, $sinParametros[1]);
    }

    public function test_session_data_devuelve_la_sesion(): void
    {
        $datos = [
            'id' => 'x',
            'nombre' => 'Doc',
            'correo' => 'd@prueba.test',
            'imagen' => 'a.png',
            'tipo_registro' => 'docente',
        ];

        $this->withSession($datos)->getJson('/api/session-data')
            ->assertOk()
            ->assertExactJson($datos);

        $this->flushSession();

        $this->getJson('/api/session-data')
            ->assertOk()
            ->assertExactJson(array_fill_keys(array_keys($datos), null));
    }

    public function test_busqueda_de_contenido_valida(): void
    {
        MongoPrueba::sembrarContenido(3);

        // La búsqueda actual distingue tildes ("celula" no encuentra "Célula"):
        // el frontend corrige las tildes antes de llamar. Se fija ese contrato.
        $consulta = http_build_query([
            'textoBusqueda' => 'célula',
            'tipoBusqueda' => 'contenido',
            'pagina' => 1,
            'asignatura' => 'no',
            'grado' => 'no',
        ]);

        $respuesta = $this->getJson('/api/busqueda?'.$consulta);

        $respuesta->assertOk();
        $json = $respuesta->json();
        $this->assertIsArray($json);
        // Hoy un contenido que coincide en título y en texto aparece dos veces
        // (defecto conocido, N1): se exige que estén los 3 distintos, no el total.
        $ids = array_unique(array_map(fn ($r) => $r['contenido_busqueda']['id'], $json));
        $this->assertCount(3, $ids);
        $this->assertArrayHasKey('contenido_busqueda', $json[0]);
        $this->assertArrayHasKey('parrafo', $json[0]);
    }
}
