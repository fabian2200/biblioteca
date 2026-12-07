<?php

namespace Tests\Feature;

use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

/** Borrar contenido o publicaciones no deja favoritos, recomendaciones, notificaciones ni respuestas huérfanas. */
class BorradoSinHuerfanosTest extends TestCase
{
    use UsaMongoDePrueba;

    private array $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->u = MongoPrueba::sembrarUsuarios();
    }

    private function col(string $n)
    {
        return MongoPrueba::base()->selectCollection($n);
    }

    private function sesion(string $rol): array
    {
        return MongoPrueba::sesion($this->u[$rol], $rol);
    }

    public function test_eliminar_contenido_limpia_favoritos_recomendaciones_y_notificaciones_de_ese_contenido(): void
    {
        $docente = (string) $this->u['docente']['_id'];
        $estudiante = (string) $this->u['estudiante']['_id'];
        $oid = new ObjectId;
        $this->col('cont_documento')->insertOne(['_id' => $oid, 'id' => 5, 'contenido' => 5, 'titulo' => 'Mitosis', 'id_usuario_registra' => new ObjectId($docente)]);
        $this->col('contenido_busqueda')->insertOne(['id' => 1, 'id_contenido' => 5, 'tipo_contenido' => 'N', 'titulo' => 'Mitosis', 'modulo' => 0]);

        // Del contenido borrado (con y sin «/» inicial) y de otro contenido que NO debe tocarse.
        $this->col('favoritos')->insertMany([
            ['id_usuario' => new ObjectId($estudiante), 'id_contenido' => 5, 'ruta' => 'contenido/5/N'],
            ['id_usuario' => new ObjectId($estudiante), 'id_contenido' => 5, 'ruta' => '/contenido/5/N'],
            ['id_usuario' => new ObjectId($estudiante), 'id_contenido' => 5, 'ruta' => 'contenido/5/T'],
            ['id_usuario' => new ObjectId($estudiante), 'id_contenido' => 6, 'ruta' => 'contenido/6/N'],
        ]);
        $this->col('recomendaciones')->insertMany([['ruta' => 'contenido/5/N', 'titulo' => 'x'], ['ruta' => 'contenido/6/N', 'titulo' => 'y']]);
        $this->col('notificaciones')->insertMany([['ruta' => 'contenido/5/N', 'tipo' => 0], ['ruta' => 'contenido/6/N', 'tipo' => 0]]);

        $this->withSession($this->sesion('docente'))->deleteJson('/api/v1/contenido/'.$oid)->assertOk();

        $this->assertSame(2, $this->col('favoritos')->countDocuments([]), 'quedan el de otro tipo (T) y el de otro contenido');
        $this->assertSame(0, $this->col('favoritos')->countDocuments(['ruta' => ['$in' => ['contenido/5/N', '/contenido/5/N']]]));
        $this->assertSame(1, $this->col('recomendaciones')->countDocuments([]));
        $this->assertSame(1, $this->col('notificaciones')->countDocuments([]));
    }

    public function test_editar_contenido_no_borra_los_favoritos(): void
    {
        $docente = (string) $this->u['docente']['_id'];
        $oid = new ObjectId;
        $this->col('cont_documento')->insertOne(['_id' => $oid, 'id' => 5, 'contenido' => 5, 'titulo' => 'Mitosis', 'id_usuario_registra' => new ObjectId($docente)]);
        $this->col('contenido_busqueda')->insertOne(['id' => 1, 'id_contenido' => 5, 'tipo_contenido' => 'N', 'titulo' => 'Mitosis', 'modulo' => 0]);
        $this->col('favoritos')->insertOne(['id_usuario' => new ObjectId((string) $this->u['estudiante']['_id']), 'id_contenido' => 5, 'ruta' => 'contenido/5/N']);

        $datos = ['_method' => 'PUT', 'tipo_subida' => 'asignatura', 'tipo_contenido' => 'normal', 'asignatura' => 'Ciencias', 'grado' => '6', 'tema' => 'Cambiado', 'contenido' => '<p>nuevo</p>'];
        $this->withSession($this->sesion('docente'))->postJson('/api/v1/contenido/'.$oid, $datos)->assertOk();

        $this->assertSame(1, $this->col('favoritos')->countDocuments([]));
    }

    public function test_eliminar_publicacion_borra_sus_respuestas_y_notificaciones(): void
    {
        $autor = (string) $this->u['estudiante']['_id'];
        $pub = new ObjectId;
        $com = new ObjectId;
        $this->col('publicaciones')->insertMany([
            ['_id' => $pub, 'id_usuario' => $autor, 'detalle' => 'a', 'imagen' => '', 'likes' => [], 'fecha' => '01/01/2026', 'horas' => '10:00:00',
                'comentarios' => [['_id' => $com, 'id_usuario' => $autor, 'comentarioTexto' => 'c', 'likes' => [], 'fecha' => '01/01/2026', 'horas' => '10:01:00']]],
            ['id_usuario' => $autor, 'detalle' => 'otra', 'imagen' => '', 'likes' => [], 'fecha' => '01/01/2026', 'horas' => '10:00:00', 'comentarios' => []],
        ]);
        $this->col('respuesta_comentario_post')->insertMany([
            ['idComentario' => (string) $com, 'idPublicacion' => (string) $pub, 'id_usuario' => $autor, 'comentarioTexto' => 'r1'],
            ['idComentario' => 'otro', 'idPublicacion' => 'otra', 'id_usuario' => $autor, 'comentarioTexto' => 'r2'],
        ]);
        $this->col('notificaciones')->insertMany([['ruta' => 'publicacion/'.$pub, 'id_usuario' => $autor], ['ruta' => 'publicacion/otra', 'id_usuario' => $autor]]);

        $this->withSession($this->sesion('estudiante'))->deleteJson('/api/v1/publicaciones/'.$pub)->assertOk();

        $this->assertSame(1, $this->col('respuesta_comentario_post')->countDocuments([]));
        $this->assertSame(1, $this->col('notificaciones')->countDocuments([]));
        $this->assertSame(1, $this->col('publicaciones')->countDocuments([]));
    }

    public function test_eliminar_un_comentario_borra_sus_respuestas(): void
    {
        $autor = (string) $this->u['estudiante']['_id'];
        $pub = new ObjectId;
        $com = new ObjectId;
        $this->col('publicaciones')->insertOne(['_id' => $pub, 'id_usuario' => $autor, 'detalle' => 'a', 'imagen' => '', 'likes' => [], 'fecha' => '01/01/2026', 'horas' => '10:00:00',
            'comentarios' => [['_id' => $com, 'id_usuario' => $autor, 'comentarioTexto' => 'c', 'likes' => [], 'fecha' => '01/01/2026', 'horas' => '10:01:00']]]);
        $this->col('respuesta_comentario_post')->insertMany([
            ['idComentario' => (string) $com, 'idPublicacion' => (string) $pub, 'id_usuario' => $autor, 'comentarioTexto' => 'r1'],
            ['idComentario' => 'otro', 'idPublicacion' => (string) $pub, 'id_usuario' => $autor, 'comentarioTexto' => 'r2'],
        ]);

        $this->withSession($this->sesion('estudiante'))->deleteJson("/api/v1/publicaciones/$pub/comentarios/$com")->assertOk();

        $this->assertSame(1, $this->col('respuesta_comentario_post')->countDocuments([]));
    }
}
