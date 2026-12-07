<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\TestCase;

/** Las rutas de mantenimiento heredadas se retiraron en la Fase 9A: ya no existen para nadie. */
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
    public function test_ruta_retirada_responde_404_al_administrador(string $ruta): void
    {
        $this->withSession(['logueado' => 'ok', 'tipo_registro' => 'administrador'])->postJson($ruta)->assertNotFound();
    }

    #[DataProvider('rutas')]
    public function test_ruta_retirada_responde_404_al_anonimo(string $ruta): void
    {
        $this->postJson($ruta)->assertNotFound();
    }
}
