<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use MongoDB\BSON\ObjectId;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class VerbosSegurosTest extends TestCase
{
    use UsaMongoDePrueba;

    public static function accionesDestructivas(): array
    {
        return array_map(fn ($r) => [$r], [
            '/api/eliminar-historial', '/api/cambiarestadoNotificacion', '/api/eliminar-apunte', '/api/eliminar-favorito',
            '/api/eliminar-respuesta', '/api/eliminar-respuesta-foro', '/api/eliminar-comentario-post', '/api/eliminar-post',
            '/api/eliminar-respuesta-comentario', '/api/cambiar-estado', '/api/cerrar-sesion',
        ]);
    }

    #[DataProvider('accionesDestructivas')]
    public function test_las_acciones_destructivas_ya_no_aceptan_get(string $ruta): void
    {
        $admin = MongoPrueba::sembrarUsuarios()['administrador'];

        $this->withSession(MongoPrueba::sesion($admin, 'administrador'))->getJson($ruta.'?id=1&id_publicacion=1&id_comentario=1')->assertStatus(405);
    }

    public function test_get_no_borra_y_post_si(): void
    {
        $u = MongoPrueba::sembrarUsuarios();
        $sesion = MongoPrueba::sesion($u['estudiante'], 'estudiante');
        $apunte = new ObjectId();
        $post = new ObjectId();
        MongoPrueba::base()->selectCollection('apuntes')->insertOne(['_id' => $apunte, 'id_usuario' => $sesion['id'], 'id_contenido' => '1', 'tipo_contenido' => 'N', 'titulo' => 't']);
        MongoPrueba::base()->selectCollection('publicaciones')->insertOne(['_id' => $post, 'id_usuario' => $sesion['id'], 'detalle' => 'x', 'comentarios' => []]);

        $this->withSession($sesion)->getJson('/api/eliminar-apunte?id='.$apunte)->assertStatus(405);
        $this->withSession($sesion)->getJson('/api/eliminar-post?id_publicacion='.$post)->assertStatus(405);
        $this->assertNotNull(MongoPrueba::base()->selectCollection('apuntes')->findOne(['_id' => $apunte]));
        $this->assertNotNull(MongoPrueba::base()->selectCollection('publicaciones')->findOne(['_id' => $post]));

        $this->withSession($sesion)->postJson('/api/eliminar-apunte?id='.$apunte)->assertOk();
        $this->withSession($sesion)->postJson('/api/eliminar-post', ['id_publicacion' => (string) $post])->assertOk();
        $this->assertNull(MongoPrueba::base()->selectCollection('apuntes')->findOne(['_id' => $apunte]));
        $this->assertNull(MongoPrueba::base()->selectCollection('publicaciones')->findOne(['_id' => $post]));
    }

    public function test_cerrar_sesion_solo_por_post(): void
    {
        $sesion = MongoPrueba::sesion(MongoPrueba::sembrarUsuarios()['estudiante'], 'estudiante');

        $this->withSession($sesion)->getJson('/api/cerrar-sesion')->assertStatus(405);
        $this->assertSame('ok', session('logueado'));

        $this->withSession($sesion)->postJson('/api/cerrar-sesion')->assertOk();
        $this->assertNull(session('logueado'));
    }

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
