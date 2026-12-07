<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class RutasMantenimientoTest extends TestCase
{
    use UsaMongoDePrueba;

    public static function rutas(): array
    {
        $rutas = [
            'bajar-peso', 'copiar', 'crear-tabla-contenido', 'migrar-videos', 'migrar-metafactos',
            'diccionario', 'limpiar-palabras', 'agregar-tildes', 'insertar-palabras', 'insertar-imagenes',
            'insertar-palabras-bd', 'limpiar-bd', 'insertar-palabras-tilde-bd',
        ];

        return array_combine($rutas, array_map(fn ($r) => ['/api/'.$r], $rutas));
    }

    #[DataProvider('rutas')]
    public function test_anonimo_recibe_401(string $ruta): void
    {
        $this->postJson($ruta)->assertStatus(401);
    }

    #[DataProvider('rutas')]
    public function test_estudiante_recibe_403(string $ruta): void
    {
        $this->withSession(['logueado' => 'ok', 'tipo_registro' => 'estudiante'])
            ->postJson($ruta)
            ->assertStatus(403);
    }

    public function test_get_no_ejecuta_el_controlador(): void
    {
        $this->get('/api/diccionario');
        $this->get('/api/limpiar-bd');

        $this->assertSame(0, MongoPrueba::base()->selectCollection('diccionario')->countDocuments([]));
    }

    public function test_administrador_pasa_el_middleware(): void
    {
        $estado = $this->withSession(['logueado' => 'ok', 'tipo_registro' => 'administrador'])
            ->postJson('/api/limpiar-palabras')
            ->getStatusCode();

        $this->assertNotContains($estado, [401, 403, 405]);
    }
}
