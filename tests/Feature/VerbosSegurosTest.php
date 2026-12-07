<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class VerbosSegurosTest extends TestCase
{
    use UsaMongoDePrueba;

    public function test_una_ruta_api_desconocida_da_404_no_la_pagina_de_la_spa(): void
    {
        $this->getJson('/api/no-existe')->assertStatus(404);
        $this->get('/inicio')->assertOk();
    }

    public function test_ninguna_ruta_get_modifica_datos(): void
    {
        $sospechosas = [];
        foreach (Route::getRoutes() as $ruta) {
            if (! str_starts_with($ruta->uri(), 'api/') || ! in_array('GET', $ruta->methods(), true)) {
                continue;
            }
            if (preg_match('/eliminar|borrar|cambiar|cerrar|guardar|editar|registro|insertar|migrar|copiar|limpiar/i', $ruta->uri())) {
                $sospechosas[] = $ruta->uri();
            }
        }

        $this->assertSame([], $sospechosas, 'Rutas GET que parecen modificar datos: '.implode(', ', $sospechosas));
    }
}
