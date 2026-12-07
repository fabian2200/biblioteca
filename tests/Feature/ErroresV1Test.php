<?php

namespace Tests\Feature;

use App\Http\Middleware\ProblemaV1;
use App\Support\Entrada;
use App\Support\Propiedad;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class ErroresV1Test extends TestCase
{
    use UsaMongoDePrueba;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', ProblemaV1::class])->prefix('api/v1/__prueba')->group(function () {
            Route::get('validacion', fn () => throw ValidationException::withMessages(['correo' => ['Falta el correo.']]));
            Route::get('protegida', fn () => 'ok')->middleware('autenticado');
            Route::get('solo-admin', fn () => 'ok')->middleware('rol:administrador');
            Route::get('entrada', fn () => Entrada::rechazar('pagina', 'Página inválida.'));
            Route::get('oid', fn () => Propiedad::oid('zzz', 'id'));
            Route::get('explota', fn () => throw new \RuntimeException('Mongo: password=secreto'));
            Route::get('limitada', fn () => 'ok')->middleware('throttle:1,1');
            Route::post('solo-post', fn () => 'ok');
        });
    }

    private function assertProblema($respuesta, int $estado)
    {
        $respuesta->assertStatus($estado);
        $this->assertStringStartsWith('application/problem+json', (string) $respuesta->headers->get('Content-Type'));
        $respuesta->assertJson(['status' => $estado, 'type' => 'about:blank']);
        $this->assertNotEmpty($respuesta->json('title'));
        $this->assertNotEmpty($respuesta->json('detail'));

        return $respuesta;
    }

    public function test_validacion_422_con_campo_y_errores(): void
    {
        $r = $this->assertProblema($this->getJson('/api/v1/__prueba/validacion'), 422);
        $r->assertJson(['campo' => 'correo', 'errores' => ['correo' => ['Falta el correo.']]]);
    }

    public function test_401_sin_sesion_y_403_con_otro_perfil(): void
    {
        $this->assertProblema($this->getJson('/api/v1/__prueba/protegida'), 401);

        $estudiante = MongoPrueba::sembrarUsuarios()['estudiante'];
        $this->assertProblema($this->withSession(MongoPrueba::sesion($estudiante, 'estudiante'))->getJson('/api/v1/__prueba/solo-admin'), 403);
    }

    public function test_los_ayudantes_de_entrada_y_propiedad_dan_422_problema(): void
    {
        $this->assertProblema($this->getJson('/api/v1/__prueba/entrada'), 422)->assertJson(['campo' => 'pagina']);
        $this->assertProblema($this->getJson('/api/v1/__prueba/oid'), 422);
    }

    public function test_404_y_405(): void
    {
        $this->assertProblema($this->getJson('/api/v1/no-existe'), 404);
        $this->assertProblema($this->getJson('/api/v1/__prueba/solo-post'), 405);
    }

    public function test_419_sin_token_csrf(): void
    {
        $this->app['env'] = 'local';

        $this->assertProblema($this->postJson('/api/v1/__prueba/solo-post', []), 419);
    }

    public function test_429_conserva_retry_after(): void
    {
        $this->getJson('/api/v1/__prueba/limitada')->assertOk();
        $r = $this->assertProblema($this->getJson('/api/v1/__prueba/limitada'), 429);

        $this->assertNotNull($r->headers->get('Retry-After'));
    }

    public function test_500_no_filtra_trazas_ni_mensajes(): void
    {
        config(['app.debug' => false]);

        $r = $this->assertProblema($this->getJson('/api/v1/__prueba/explota'), 500);
        $this->assertStringNotContainsString('secreto', $r->getContent());
        $this->assertStringNotContainsString('trace', $r->getContent());
    }

    public function test_las_rutas_viejas_conservan_su_forma_de_error(): void
    {
        $this->postJson('/api/copiar')->assertStatus(401)->assertExactJson(['mensaje' => 'No autenticado']);
    }
}
