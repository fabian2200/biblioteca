<?php

namespace Tests\Feature;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** Cuenta las consultas reales a MongoDB (opcounters) de una pantalla de comunidad con muchos comentarios del mismo autor. */
class ComunidadConsultasTest extends TestCase
{
    use UsaMongoDePrueba;

    private function consultas(): int
    {
        $c = MongoPrueba::base()->command(['serverStatus' => 1])->toArray()[0]->opcounters;

        return (int) $c->query + (int) $c->getmore;
    }

    public function test_el_listado_no_hace_una_consulta_por_comentario_ni_por_autor_repetido(): void
    {
        $u = MongoPrueba::sembrarUsuarios();
        $autor = (string) $u['estudiante']['_id'];
        $base = MongoPrueba::base();
        $comentarios = [];
        $respuestas = [];
        for ($i = 0; $i < 6; $i++) {
            $id = new ObjectId;
            $comentarios[] = ['_id' => $id, 'id_usuario' => $autor, 'comentarioTexto' => "c$i", 'likes' => [], 'fecha' => '01/01/2026', 'horas' => '10:0'.$i.':00'];
            $respuestas[] = ['id_usuario' => $autor, 'comentarioTexto' => "r$i", 'idComentario' => (string) $id, 'idPublicacion' => 'x', 'fecha' => '01/01/2026', 'horas' => '10:0'.$i.':30'];
        }
        $base->selectCollection('publicaciones')->insertOne([
            'id_usuario' => $autor, 'detalle' => 'p', 'imagen' => '', 'likes' => [$autor, $autor, $autor],
            'fecha' => '01/01/2026', 'horas' => '10:00:00', 'comentarios' => $comentarios,
        ]);
        $base->selectCollection('respuesta_comentario_post')->insertMany($respuestas);

        $antes = $this->consultas();
        $r = $this->withSession(MongoPrueba::sesion($u['docente'], 'docente'))->getJson('/api/v1/publicaciones')->assertOk();
        $hechas = $this->consultas() - $antes;

        $this->assertCount(6, $r->json('0.comentarios'));
        $this->assertCount(1, $r->json('0.comentarios.0.respuestas_comentario'));
        // Antes: 1 (página) + 1 (autor) + 6 (autores de comentarios) + 6 (respuestas) + 6 (autores de respuestas) + 3 (likes) = 23+ consultas
        $this->assertLessThanOrEqual(8, $hechas, "consultas en el listado: $hechas");
    }
}
