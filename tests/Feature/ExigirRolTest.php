<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ExigirRolTest extends TestCase
{
    private function rutaProtegida(string $roles): void
    {
        // POST: el catch-all GET /{any} de la SPA se registra antes y se tragaría una ruta GET de prueba.
        Route::middleware(['web', 'rol:'.$roles])->post('/__prueba-rol', fn () => 'ok');
    }

    public function test_sin_sesion_da_401(): void
    {
        $this->rutaProtegida('administrador');

        $this->postJson('/__prueba-rol')
            ->assertStatus(401)
            ->assertJson(['mensaje' => 'No autenticado']);
    }

    public function test_con_tipo_pero_sin_logueado_da_401(): void
    {
        $this->rutaProtegida('administrador');

        $this->withSession(['tipo_registro' => 'administrador'])
            ->postJson('/__prueba-rol')
            ->assertStatus(401);
    }

    public function test_rol_insuficiente_da_403(): void
    {
        $this->rutaProtegida('administrador');

        $this->withSession(['logueado' => 'ok', 'tipo_registro' => 'estudiante'])
            ->postJson('/__prueba-rol')
            ->assertStatus(403)
            ->assertJson(['mensaje' => 'Sin permiso']);
    }

    public function test_administrador_pasa(): void
    {
        $this->rutaProtegida('administrador');

        $this->withSession(['logueado' => 'ok', 'tipo_registro' => 'administrador'])
            ->postJson('/__prueba-rol')
            ->assertOk();
    }

    public function test_varios_roles(): void
    {
        $this->rutaProtegida('docente,administrador');

        $this->withSession(['logueado' => 'ok', 'tipo_registro' => 'docente'])
            ->postJson('/__prueba-rol')
            ->assertOk();

        $this->withSession(['logueado' => 'ok', 'tipo_registro' => 'estudiante'])
            ->postJson('/__prueba-rol')
            ->assertStatus(403);
    }
}
