<?php

namespace Tests\Feature;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class RecursosPropiosTest extends TestCase
{
    use UsaMongoDePrueba;

    private array $a;   // dueña
    private array $b;   // otro usuario
    private array $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $u = MongoPrueba::sembrarUsuarios();
        $otro = ['_id' => new ObjectId(), 'nombre' => 'Otro', 'correo' => 'otro@prueba.test', 'tipo_registro' => 'estudiante'];
        MongoPrueba::base()->selectCollection('usuarios')->insertOne($otro);

        $this->a = MongoPrueba::sesion($u['estudiante'], 'estudiante');
        $this->b = MongoPrueba::sesion($otro, 'estudiante');
        $this->admin = MongoPrueba::sesion($u['administrador'], 'administrador');
    }

    private function col(string $nombre)
    {
        return MongoPrueba::base()->selectCollection($nombre);
    }

    public function test_apuntes_solo_los_borra_su_dueno(): void
    {
        $id = new ObjectId();
        $this->col('apuntes')->insertOne(['_id' => $id, 'id_usuario' => $this->a['id'], 'id_contenido' => '1', 'tipo_contenido' => 'N', 'titulo' => 't']);

        $this->withSession($this->b)->postJson('/api/eliminar-apunte?id='.$id)->assertStatus(403);
        $this->assertNotNull($this->col('apuntes')->findOne(['_id' => $id]));
        $this->withSession($this->admin)->postJson('/api/eliminar-apunte?id='.$id)->assertStatus(403);

        $this->withSession($this->a)->postJson('/api/eliminar-apunte?id='.$id)->assertOk();
        $this->assertNull($this->col('apuntes')->findOne(['_id' => $id]));

        $this->withSession($this->a)->postJson('/api/eliminar-apunte?id=zzz')->assertStatus(422);
    }

    public function test_guardar_seleccion_no_secuestra_el_apunte_de_otro(): void
    {
        $this->col('apuntes')->insertOne(['id_usuario' => $this->a['id'], 'id_contenido' => '1', 'tipo_contenido' => 'N', 'titulo' => 'de A', 'data' => 'a']);

        $this->withSession($this->b)->postJson('/api/guardar-seleccion', [
            'id_contenido' => '1', 'tipo_contenido' => 'N', 'titulo' => 'de B', 'data' => 'b', 'ruta' => 'r',
        ])->assertOk();

        $deA = $this->col('apuntes')->findOne(['id_usuario' => $this->a['id']]);
        $this->assertSame('de A', $deA->titulo);
        $this->assertSame('a', $deA->data);
        $this->assertNotNull($this->col('apuntes')->findOne(['id_usuario' => $this->b['id']]));
    }

    public function test_historial_solo_borra_busquedas_propias(): void
    {
        $deA = $this->col('busquedas')->insertOne(['id_usuario' => $this->a['id'], 'texto_busqueda' => 'x', 'fecha' => date('Y-m-d')])->getInsertedId();
        $deB = $this->col('busquedas')->insertOne(['id_usuario' => $this->b['id'], 'texto_busqueda' => 'y', 'fecha' => date('Y-m-d')])->getInsertedId();

        $this->withSession($this->b)->postJson('/api/borrar-busquedas-seleccionadas', ['ids_eliminar' => [(string) $deA, (string) $deB]])
            ->assertOk()->assertExactJson([1]);

        $this->assertNotNull($this->col('busquedas')->findOne(['_id' => $deA]));
        $this->assertNull($this->col('busquedas')->findOne(['_id' => $deB]));

        $this->withSession($this->b)->postJson('/api/borrar-busquedas-seleccionadas', ['ids_eliminar' => ['zzz']])->assertStatus(422);
        $this->withSession($this->b)->postJson('/api/borrar-busquedas-seleccionadas', ['ids_eliminar' => 'no-es-lista'])->assertStatus(422);
    }

    public function test_notificaciones_solo_las_marca_su_destinatario(): void
    {
        $id = $this->col('notificaciones')->insertOne(['id_estudiante' => $this->a['id'], 'estado' => 'cerrado', 'tipo' => 5])->getInsertedId();

        $this->withSession($this->b)->postJson('/api/cambiarestadoNotificacion?id='.$id)->assertStatus(403);
        $this->assertSame('cerrado', $this->col('notificaciones')->findOne(['_id' => $id])->estado);

        $this->withSession($this->a)->postJson('/api/cambiarestadoNotificacion?id='.$id)->assertOk();
        $this->assertSame('abierto', $this->col('notificaciones')->findOne(['_id' => $id])->estado);

        $this->withSession($this->a)->postJson('/api/cambiarestadoNotificacion?id=zzz')->assertStatus(422);
    }

    public function test_favoritos_de_otro_no_se_eliminan(): void
    {
        $this->col('favoritos')->insertOne(['id_usuario' => new ObjectId($this->a['id']), 'id_contenido' => 1, 'titulo' => 'f']);

        $this->withSession($this->b)->postJson('/api/eliminar-favorito?id=1')->assertOk();

        $this->assertSame(1, $this->col('favoritos')->countDocuments([]));
    }
}
