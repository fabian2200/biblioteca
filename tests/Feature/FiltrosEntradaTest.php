<?php

namespace Tests\Feature;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class FiltrosEntradaTest extends TestCase
{
    use UsaMongoDePrueba;

    private function sesion(string $rol, string $id): array
    {
        return ['id' => $id, 'logueado' => 'ok', 'tipo_registro' => $rol];
    }

    public function test_mis_favoritos_sin_texto_o_con_metacaracteres_no_da_500(): void
    {
        $u = MongoPrueba::sembrarUsuarios()['estudiante'];
        $id = (string) $u['_id'];
        MongoPrueba::base()->selectCollection('favoritos')->insertOne([
            'id_usuario' => new ObjectId($id), 'id_contenido' => 1, 'titulo' => 'Célula eucariota',
        ]);
        $s = $this->sesion('estudiante', $id);

        $this->withSession($s)->getJson('/api/mis-favoritos')->assertOk()->assertJsonCount(1);
        $this->withSession($s)->getJson('/api/mis-favoritos?texto=(')->assertOk()->assertExactJson([]);
        $this->withSession($s)->getJson('/api/mis-favoritos?texto=C.lula')->assertOk()->assertExactJson([]);
        $this->withSession($s)->getJson('/api/mis-favoritos?texto[]=x')->assertStatus(422);
    }

    public function test_recomendaciones_docente_con_metacaracteres_no_da_500(): void
    {
        $id = (string) MongoPrueba::sembrarUsuarios()['docente']['_id'];
        $s = $this->sesion('docente', $id);

        $this->withSession($s)->getJson('/api/recomendaciones-docente?texto=(')->assertOk();
        $this->withSession($s)->getJson('/api/recomendaciones-docente?texto[]=x')->assertStatus(422);
    }

    public function test_id_de_sesion_con_metacaracteres_no_da_500_en_recomendaciones_y_foros(): void
    {
        $s = $this->sesion('estudiante', 'a.b(');

        $this->withSession($s)->getJson('/api/recomendaciones-estudiante?texto=todo')->assertOk();
        $this->withSession($s)->getJson('/api/foros?tipo=estudiante')->assertOk();
    }
}
