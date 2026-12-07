<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use ReflectionProperty;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** PHPUnit salta la verificación CSRF salvo que el entorno deje de ser «testing»; aquí se activa a propósito. */
class CsrfTest extends TestCase
{
    use UsaMongoDePrueba;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
    }

    public function test_el_listado_de_excepciones_esta_vacio(): void
    {
        $propiedad = new ReflectionProperty(VerifyCsrfToken::class, 'except');

        $this->assertSame([], $propiedad->getValue(app(VerifyCsrfToken::class)));
    }

    public function test_todo_post_de_la_api_sin_token_da_419(): void
    {
        $sinToken = [];
        $total = 0;

        foreach (Route::getRoutes() as $ruta) {
            if (! str_starts_with($ruta->uri(), 'api/')) {
                continue;
            }
            foreach (array_intersect($ruta->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) as $verbo) {
                $total++;
                $estado = $this->json($verbo, '/'.$ruta->uri(), [])->getStatusCode();
                if ($estado !== 419) {
                    $sinToken[] = $verbo.' '.$ruta->uri().' → '.$estado;
                }
            }
        }

        $this->assertGreaterThan(20, $total, 'La guardia no recorrió las rutas POST');
        $this->assertSame([], $sinToken, "POST sin token que no dan 419:\n".implode("\n", $sinToken));
    }

    public function test_login_con_token_valido_entra(): void
    {
        $u = MongoPrueba::sembrarUsuarios()['estudiante'];

        $this->withSession(['_token' => 't'])
            ->postJson('/api/v1/sesion', ['correo' => $u['correo'], 'password' => $u['password']], ['X-CSRF-TOKEN' => 't'])
            ->assertOk()
            ->assertJsonPath('1', 1);
    }

    public function test_login_con_token_incorrecto_da_419(): void
    {
        $u = MongoPrueba::sembrarUsuarios()['estudiante'];

        $this->withSession(['_token' => 't'])
            ->postJson('/api/v1/sesion', ['correo' => $u['correo'], 'password' => $u['password']], ['X-CSRF-TOKEN' => 'otro'])
            ->assertStatus(419);
    }

    public function test_registrar_con_token_valido_funciona(): void
    {
        $this->withSession(['_token' => 't'])->postJson('/api/v1/registro', [
            'nombre' => 'Ana', 'sexo' => 'F', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'x',
            'correo' => 'ana@prueba.test', 'password' => 'Clave-Ana-1', 'imagen' => '',
        ], ['X-CSRF-TOKEN' => 't'])->assertCreated();
    }
}
